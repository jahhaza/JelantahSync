<?php

namespace App\Services;

use App\Models\Anomaly;
use App\Models\Deposit;
use App\Models\Device;
use App\Models\Prediction;
use App\Models\Telemetry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * FR-32: ringkasan dashboard. Filter "sertakan data simulasi" memakai
 * `devices.source` + `device_events.is_simulated`, BUKAN `swk.data_source`
 * (kolom CSV ASUMSI).
 */
class DashboardSummaryService
{
    /** @return array{total_liters_month: float, red_devices: int, offline_devices: int, open_anomalies: int} */
    public function summary(bool $includeSimulated = false): array
    {
        $monthStart = Carbon::now()->timezone(config('jelantahsync.timezone.display'))->startOfMonth()->utc();

        $visible = $this->devicesQuery($includeSimulated)->pluck('id');

        $total = (float) Deposit::query()
            ->join('device_events', 'device_events.id', '=', 'deposits.event_id')
            ->whereIn('deposits.device_id', $visible)
            ->where('deposits.accepted', true)
            ->where('deposits.device_ts', '>=', $monthStart)
            ->when(! $includeSimulated, fn ($query) => $query->where('device_events.is_simulated', false))
            ->sum('deposits.volume_ml') / 1000;

        $latest = $this->latestLevels($visible);
        $red = $latest->filter(fn ($row) => (float) $row->level_pct >= (float) config('jelantahsync.thresholds.yellow_max'))->count();

        $offlineBefore = Carbon::now()->subHours((int) config('jelantahsync.thresholds.offline_hours'));

        $offline = $this->devicesQuery($includeSimulated)->get()
            ->filter(fn (Device $device) => ($device->last_seen_at ?? $device->created_at)?->lt($offlineBefore))
            ->count();

        $anomalies = Anomaly::query()
            ->where('status', 'terbuka')
            ->where(function ($query) use ($visible) {
                $query->whereNull('device_id')->orWhereIn('device_id', $visible);
            })
            ->count();

        return [
            'total_liters_month' => round($total, 2),
            'red_devices' => $red,
            'offline_devices' => $offline,
            'open_anomalies' => $anomalies,
        ];
    }

    /**
     * Marker peta (FR-30/31): level terakhir, liter, sync terakhir, prediksi.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function devices(bool $includeSimulated = false): Collection
    {
        $devices = $this->devicesQuery($includeSimulated)
            ->with('swk:id,code,name')
            ->withCoordinates()
            ->orderBy('devices.id')
            ->get();

        $levels = $this->latestLevels($devices->pluck('id'));

        $predictions = Prediction::query()
            ->whereIn('device_id', $devices->pluck('id'))
            ->orderBy('id')
            ->get()
            ->keyBy('device_id');

        $offlineBefore = Carbon::now()->subHours((int) config('jelantahsync.thresholds.offline_hours'));

        return $devices->map(function (Device $device) use ($levels, $predictions, $offlineBefore) {
            $level = (float) ($levels[$device->id]->level_pct ?? 0);
            $lastSync = $levels[$device->id]->device_ts ?? null;

            return [
                'id' => $device->id,
                'code' => $device->code,
                'swk_code' => $device->swk?->code,
                'swk_name' => $device->swk?->name,
                'lat' => $device->lat,
                'lng' => $device->lng,
                'level_pct' => round($level, 2),
                'level_l' => round($level / 100 * (float) $device->tank_capacity_l, 2),
                'last_sync_at' => $lastSync?->toIso8601ZuluString(),
                'is_offline' => ($device->last_seen_at ?? $device->created_at)?->lt($offlineBefore) ?? true,
                'full_at' => ($predictions[$device->id] ?? null)?->full_at?->toIso8601ZuluString(),
                'source' => $device->source,
            ];
        })->values();
    }

    /**
     * Isi view `swk_metrics_weekly` (FR-116/DSS-02) untuk tabel metrik SWK.
     * View sudah agregat dari semua setoran; filter simulasi tidak diterapkan
     * di sini (view tidak menyimpan flag simulasi per baris).
     *
     * @return Collection<int, object>
     */
    public function swkMetricsWeekly(): Collection
    {
        return DB::table('swk_metrics_weekly as m')
            ->join('swk', 'swk.id', '=', 'm.swk_id')
            ->select('swk.code as swk_code', 'swk.name as swk_name', 'm.*')
            ->orderByDesc('m.week')
            ->orderBy('swk.code')
            ->get();
    }

    private function devicesQuery(bool $includeSimulated)
    {
        return Device::query()
            ->when(! $includeSimulated, fn ($query) => $query->where('devices.source', '!=', 'simulator'));
    }

    /** @param Collection<int, int> $deviceIds */
    private function latestLevels(Collection $deviceIds): Collection
    {
        // DISTINCT ON (Postgres) = satu baris terbaru per device.
        return Telemetry::query()
            ->whereIn('device_id', $deviceIds)
            ->selectRaw('DISTINCT ON (device_id) device_id, level_pct, device_ts')
            ->orderBy('device_id')
            ->orderByDesc('device_ts')
            ->orderByDesc('id')
            ->get()
            ->keyBy('device_id');
    }
}
