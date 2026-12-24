<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\ReadsMachineState;
use App\Models\Anomaly;
use App\Models\Deposit;
use App\Models\Device;
use App\Models\Route;
use App\Models\Swk;
use App\Services\RecommendationService;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class Dashboard extends Component
{
    use ReadsMachineState;

    public bool $includeSimulation = true;

    /** SWK + device terbaru (array polos), difilter per peran dan opsi simulasi. */
    public function swks(): array
    {
        abort_unless(auth()->check(), 403);

        $query = Swk::withCoordinates()->with('devices')->where('is_active', true)->orderBy('code');
        if (! auth()->user()->isAdmin()) {
            $query->whereIn('swk.id', auth()->user()->swks->pluck('id'));
        }
        $swks = $query->get();

        $deviceIds = $swks->flatMap->devices->pluck('id')->unique()->values()->all();
        $latest = $this->latestTelemetry($deviceIds);
        $predictions = $this->latestPredictions($deviceIds);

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
                    'baca' => array_map(e(...), $this->readings($device, $telemetry, $predictions[$device->id] ?? null)),
                ];
            }
        }

        return $out;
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

    /** Angka bilah atas, hanya dari mesin yang terlihat di peta. */
    protected function stats(array $rows, array $summary): array
    {
        $ids = array_column(array_column($rows, 'device'), 'id');
        $monthStart = now()->timezone(config('jelantahsync.timezone.display'))->startOfMonth()->utc();

        return [
            'liters' => Deposit::query()
                ->join('device_events', 'device_events.id', '=', 'deposits.event_id')
                ->whereIn('deposits.device_id', $ids)
                ->where('deposits.accepted', true)
                ->where('deposits.device_ts', '>=', $monthStart)
                ->when(! $this->includeSimulation, fn ($q) => $q->where('device_events.is_simulated', false))
                ->sum('deposits.volume_ml') / 1000,
            'red' => $summary['red'],
            'offline' => $summary['offline'],
            'anomalies' => Anomaly::query()->where('status', 'terbuka')
                ->where(fn ($q) => $q->whereIn('device_id', $ids)
                    ->when(auth()->user()->isAdmin(), fn ($q) => $q->orWhereNull('device_id')))
                ->count(),
        ];
    }

    /** FR-110 dibatasi ke mesin yang terlihat oleh peran (operator = SWK sendiri) dan filter simulasi. */
    protected function recommendations(array $rows): array
    {
        $daily = app(RecommendationService::class)->daily();
        if (auth()->user()->isAdmin() && $this->includeSimulation) {
            return $daily;
        }

        $devices = Device::query()->visibleTo(auth()->user())
            ->when(! $this->includeSimulation, fn ($q) => $q->whereIn('id', array_column(array_column($rows, 'device'), 'id')))
            ->get(['id', 'code']);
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
            'summary' => $summary = $this->summary($rows),
            'stats' => $this->stats($rows, $summary),
            'recommendations' => $this->recommendations($rows),
        ])->title('Dashboard');
    }
}
