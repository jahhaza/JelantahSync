<?php

namespace App\Livewire\Concerns;

use App\Models\Prediction;
use App\Models\Telemetry;
use Carbon\CarbonInterface;

/** Kondisi mesin dari telemetri dan prediksi terakhir, dipakai dashboard dan daftar mesin. */
trait ReadsMachineState
{
    protected function latestTelemetry(array $deviceIds): array
    {
        if (empty($deviceIds)) {
            return [];
        }
        $sub = Telemetry::whereIn('device_id', $deviceIds)
            ->selectRaw('device_id, MAX(device_ts) as max_ts')
            ->groupBy('device_id');

        return Telemetry::whereIn('telemetry.device_id', $deviceIds)
            ->joinSub($sub, 'm', function ($join) {
                $join->on('telemetry.device_id', '=', 'm.device_id')
                    ->on('telemetry.device_ts', '=', 'm.max_ts');
            })
            ->leftJoin('device_events as e', 'telemetry.event_id', '=', 'e.id')
            ->select('telemetry.*', 'e.is_simulated')
            ->get()
            ->keyBy('device_id')
            ->all();
    }

    protected function isOffline($device): bool
    {
        if (! $device->last_seen_at) {
            return true;
        }
        $offlineHours = (int) config('jelantahsync.thresholds.offline_hours', 6);

        return $device->last_seen_at->diffInHours() > $offlineHours;
    }

    public function status($device, $telemetry, bool $offline): string
    {
        if ($offline) {
            return 'offline';
        }
        $pct = $telemetry?->level_pct ?? 0;
        if ($pct <= (int) config('jelantahsync.thresholds.green_max', 50)) {
            return 'green';
        }
        if ($pct <= (int) config('jelantahsync.thresholds.yellow_max', 80)) {
            return 'yellow';
        }

        return 'red';
    }

    /** Teks tampilan isi, sync, dan prediksi penuh (WIB). */
    protected function readings($device, $telemetry, ?Prediction $prediction): array
    {
        $pct = $telemetry?->level_pct;

        return [
            'pct' => $pct === null ? '-' : number_format((float) $pct, 0).'%',
            'liter' => $pct === null ? '-' : number_format($pct / 100 * $device->tank_capacity_l, 1, ',', '.').' L',
            'sync' => $this->wib($device->last_seen_at) ?? __('Belum pernah'),
            'penuh' => match (true) {
                ! $prediction?->full_at => __('Belum ada'),
                $prediction->full_at->isPast() => __('Sudah lewat'),
                default => $this->wib($prediction->full_at),
            },
        ];
    }

    /** @return array<int, Prediction> prediksi terbaru per mesin */
    protected function latestPredictions(array $deviceIds): array
    {
        return Prediction::query()
            ->whereIn('device_id', $deviceIds)
            ->selectRaw('DISTINCT ON (device_id) *')
            ->orderBy('device_id')
            ->orderByDesc('id')
            ->get()
            ->keyBy('device_id')
            ->all();
    }

    private function wib(?CarbonInterface $time): ?string
    {
        return $time?->copy()->timezone(config('jelantahsync.timezone.display'))->translatedFormat('j M H.i');
    }
}
