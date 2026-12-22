<?php

namespace App\Domain\Anomalies;

use App\Models\Anomaly;
use App\Models\Deposit;
use App\Models\Device;
use App\Models\Vendor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Aturan anomali PRD 5.9. Satu anomali terbuka per device+vendor+kode:
 * kejadian berulang hanya memperbarui detail, tidak membuat baris baru.
 */
class AnomalyService
{
    /** @param array<string, mixed> $detail */
    public function open(string $code, string $severity, ?int $deviceId, ?int $vendorId, array $detail): Anomaly
    {
        $anomaly = Anomaly::query()
            ->where('code', $code)
            ->where('status', 'terbuka')
            ->where('device_id', $deviceId)
            ->where('vendor_id', $vendorId)
            ->first();

        if ($anomaly) {
            $anomaly->update(['severity' => $severity, 'detail' => $detail]);

            return $anomaly;
        }

        return Anomaly::create([
            'code' => $code,
            'severity' => $severity,
            'device_id' => $deviceId,
            'vendor_id' => $vendorId,
            'detail' => $detail,
            'status' => 'terbuka',
        ]);
    }

    /** ≥ N penolakan WATER dalam 7 hari per device+pedagang. */
    public function waterRejectRepeat(Device $device, ?Vendor $vendor, ?\DateTimeInterface $at = null): void
    {
        // Jendela dihitung dari waktu setoran, supaya data offline yang terlambat tetap terdeteksi.
        $until = Carbon::parse($at ?? Carbon::now());
        $since = $until->copy()->subDays((int) config('jelantahsync.anomaly.water_reject_days'));

        $count = Deposit::query()
            ->where('device_id', $device->id)
            ->where('vendor_id', $vendor?->id)
            ->where('reject_reason', 'WATER')
            ->whereBetween('device_ts', [$since, $until])
            ->count();

        if ($count >= (int) config('jelantahsync.anomaly.water_reject_repeat')) {
            $this->open('WATER_REJECT_REPEAT', 'high', $device->id, $vendor?->id, [
                'count' => $count,
                'days' => (int) config('jelantahsync.anomaly.water_reject_days'),
            ]);
        }
    }

    /** Volume setoran accepted dengan z-score > ambang (min sampel di config). */
    public function depositOutlier(Device $device, ?Vendor $vendor, Deposit $deposit): void
    {
        $minSamples = (int) config('jelantahsync.anomaly.deposit_outlier_min_samples');

        // PRD 5.9: skor-z terhadap riwayat pedagang, bukan seluruh mesin.
        if ($vendor === null) {
            return;
        }

        // shortcut: hanya 100 setoran terakhir agar ingest tidak melambat; naikkan bila pedagang jarang setor.
        $history = Deposit::query()
            ->where('vendor_id', $vendor->id)
            ->where('accepted', true)
            ->whereKeyNot($deposit->id)
            ->latest('device_ts')
            ->limit(100)
            ->pluck('volume_ml')
            ->map(fn ($v) => (float) $v);

        if ($history->count() < $minSamples) {
            return;
        }

        $mean = $history->avg();
        $variance = $history->sum(fn ($v) => ($v - $mean) ** 2) / $history->count();
        $std = sqrt($variance);

        if ($std <= 0) {
            return;
        }

        $z = ((float) $deposit->volume_ml - $mean) / $std;

        if (abs($z) > (float) config('jelantahsync.anomaly.deposit_outlier_z')) {
            $this->open('DEPOSIT_OUTLIER', 'medium', $device->id, $vendor?->id, [
                'z' => round($z, 2),
                'volume_ml' => (float) $deposit->volume_ml,
                'mean_ml' => round($mean, 2),
            ]);
        }
    }

    /** Event drain yang tidak menurunkan level minimal ambang config. */
    public function drainNoLevelDrop(Device $device, float $before, float $after): void
    {
        $drop = $before - $after;

        if ($drop < (float) config('jelantahsync.anomaly.drain_min_drop_pct')) {
            $this->open('DRAIN_NO_LEVEL_DROP', 'medium', $device->id, null, [
                'level_before_pct' => $before,
                'level_after_pct' => $after,
                'drop_pct' => round($drop, 2),
            ]);
        }
    }

    /** Level turun signifikan tanpa event drain di antaranya (indikasi ambil liar). */
    public function levelDropNoDrain(Device $device, float $before, float $after, $beforeTs, $afterTs): void
    {
        $drop = $before - $after;

        if ($drop < (float) config('jelantahsync.anomaly.level_drop_no_drain_pct')) {
            return;
        }

        $hasDrain = DB::table('device_events')
            ->where('device_id', $device->id)
            ->where('type', 'drain')
            ->where('device_ts', '>', $beforeTs)
            ->where('device_ts', '<=', $afterTs)
            ->exists();

        if ($hasDrain) {
            return;
        }

        $this->open('LEVEL_DROP_NO_DRAIN', 'high', $device->id, null, [
            'level_before_pct' => $before,
            'level_after_pct' => $after,
            'drop_pct' => round($drop, 2),
        ]);
    }

    /** Device tidak sync > offline_hours saat SWK sedang buka (jam WIB). */
    public function detectOfflineDevices(?Carbon $now = null): int
    {
        $now ??= Carbon::now();
        $thresholdHours = (int) config('jelantahsync.thresholds.offline_hours');
        $opened = 0;

        Device::query()->where('status', 'active')->with('swk')->chunkById(100, function ($devices) use ($now, $thresholdHours, &$opened) {
            foreach ($devices as $device) {
                if (! OpenHours::contains($device->swk?->open_hours, $now)) {
                    continue;
                }

                $lastSeen = $device->last_seen_at ?? $device->created_at;

                if ($lastSeen === null || $lastSeen->gt($now->copy()->subHours($thresholdHours))) {
                    continue;
                }

                $this->open('DEVICE_OFFLINE', 'high', $device->id, null, [
                    'last_seen_at' => $lastSeen->toIso8601ZuluString(),
                    'hours' => $thresholdHours,
                ]);

                $opened++;
            }
        });

        return $opened;
    }
}
