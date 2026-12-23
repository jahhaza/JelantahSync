<?php

namespace App\Livewire\Pages;

use App\Models\Device;
use App\Models\Route;
use App\Models\Swk;
use App\Models\Telemetry;
use App\Services\RecommendationService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    public bool $includeSimulation = true;

    /** SWK + device terbaru (array polos), difilter per peran dan opsi simulasi. */
    public function swks(): array
    {
        abort_unless(auth()->check(), 403);

        $query = Swk::withCoordinates()->where('is_active', true)->orderBy('code');
        if (! auth()->user()->isAdmin()) {
            $query->whereIn('swk.id', auth()->user()->swks->pluck('id'));
        }
        $swks = $query->get();

        $deviceIds = $swks->flatMap->devices->pluck('id')->unique()->values()->all();
        $latest = $this->latestTelemetry($deviceIds);

        $out = [];
        foreach ($swks as $swk) {
            foreach ($swk->devices as $device) {
                $telemetry = $latest[$device->id] ?? null;
                // FR-26: simulasi ditandai dari device.source / event is_simulated,
                // bukan dari swk.data_source (CSV ASUMSI untuk semua SWK).
                $simulasi = $telemetry?->is_simulated ?? in_array($device->source, ['simulator', 'wokwi'], true);
                if (! $this->includeSimulation && $simulasi) {
                    continue;
                }
                $offline = $this->isOffline($device);
                $out[] = [
                    'swk' => [
                        'id' => $swk->id,
                        'code' => e($swk->code),
                        'name' => e($swk->name),
                        'lat' => $swk->lat,
                        'lng' => $swk->lng,
                    ],
                    'device' => [
                        'id' => $device->id,
                        'code' => e($device->code),
                        'lat' => $device->lat,
                        'lng' => $device->lng,
                    ],
                    'level_pct' => $telemetry?->level_pct,
                    'status' => e($this->status($device, $telemetry, $offline)),
                    'offline' => $offline,
                    'simulasi' => $simulasi,
                ];
            }
        }

        return $out;
    }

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

    public function summary(?array $rows = null): array
    {
        $rows = $rows ?? $this->swks();
        $counts = ['green' => 0, 'yellow' => 0, 'red' => 0, 'offline' => 0];
        foreach ($rows as $row) {
            $counts[$row['status']] = ($counts[$row['status']] ?? 0) + 1;
        }
        return $counts;
    }

    /** FR-110 dibatasi ke mesin yang terlihat oleh peran (operator = SWK sendiri). */
    protected function recommendations(): array
    {
        $daily = app(RecommendationService::class)->daily();
        if (auth()->user()->isAdmin()) {
            return $daily;
        }

        $devices = Device::query()->visibleTo(auth()->user())->get(['id', 'code']);
        $ids = $devices->pluck('id')->all();
        $codes = $devices->pluck('code')->all();

        return [
            'pickup_today' => array_values(array_filter($daily['pickup_today'], fn ($r) => in_array($r['device_id'], $ids, true))),
            'high_anomalies' => array_values(array_filter($daily['high_anomalies'], fn ($r) => in_array($r['device_code'], $codes, true))),
            'full_in_24h' => array_values(array_filter($daily['full_in_24h'], fn ($r) => in_array($r['device_id'], $ids, true))),
        ];
    }

    public function render()
    {
        if (auth()->user()->role === 'collector') {
            return view('livewire.pages.collector.home', [
                'route' => Route::with('stops.device.swk')
                    ->whereDate('date', now()->timezone(config('jelantahsync.timezone.display'))->toDateString())
                    ->orderByDesc('id')
                    ->first(),
            ])->title('Beranda');
        }
        $rows = $this->swks();
        return view('livewire.pages.dashboard', [
            'rows' => $rows,
            'summary' => $this->summary($rows),
            'recommendations' => $this->recommendations(),
        ])->title('Dashboard');
    }
}
