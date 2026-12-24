<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Prediction;
use App\Models\Route;
use App\Models\RouteStop;
use App\Models\Telemetry;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * FR-60: rencana angkut harian. Memilih mesin yang penuh >= ambang, meminta
 * optimasi urutan ke layanan analitik, dan fallback nearest-neighbor lokal.
 */
class RoutePlanService
{
    /** @return Collection<int, array{device: Device, level_pct: float, load_l: float}> */
    public function candidates(): Collection
    {
        $now = Carbon::now();
        $threshold = (float) config('jelantahsync.routes.pickup_threshold_pct');
        $horizon = $now->copy()->addDay();

        $devices = Device::query()
            ->where('devices.status', 'active')
            ->join('swk', 'swk.id', '=', 'devices.swk_id')
            ->select('devices.*')
            ->selectRaw('ST_Y(swk.location::geometry) as lat, ST_X(swk.location::geometry) as lng')
            ->addSelect([
                'level_now' => Telemetry::query()->select('level_pct')->whereColumn('device_id', 'devices.id')->orderByDesc('device_ts')->orderByDesc('id')->limit(1),
                'full_at' => Prediction::query()->select('full_at')->whereColumn('device_id', 'devices.id')->orderByDesc('id')->limit(1),
            ])
            ->orderBy('devices.id')
            ->get();

        return $devices->map(function (Device $device) use ($now, $threshold, $horizon) {
            $level = (float) $device->level_now;

            // full_at null tidak masuk daftar "penuh dalam 24 jam".
            $fullSoon = $device->full_at !== null
                && Carbon::parse($device->full_at)->between($now, $horizon);

            if (! $fullSoon && $level < $threshold) {
                return null;
            }

            return [
                'device' => $device,
                'level_pct' => $level,
                'load_l' => round($level / 100 * (float) $device->tank_capacity_l, 2),
            ];
        })->filter()->values();
    }

    public function plan(?Carbon $date = null, ?int $createdBy = null): Route
    {
        $date ??= Carbon::now();
        $candidates = $this->candidates();

        $payload = [
            'depot' => config('jelantahsync.routes.depot'),
            'vehicle_capacity_l' => (int) config('jelantahsync.routes.vehicle_capacity_l'),
            'stops' => $candidates->map(fn ($stop) => [
                'id' => $stop['device']->id,
                'lat' => (float) $stop['device']->lat,
                'lng' => (float) $stop['device']->lng,
                'load_l' => $stop['load_l'],
            ])->all(),
            'baseline' => 'sequential',
        ];

        $plan = $payload['stops'] === [] ? $this->fallback($payload, 'Tidak ada mesin yang memenuhi ambang angkut.') : $this->optimize($payload);

        return DB::transaction(function () use ($date, $createdBy, $candidates, $plan) {
            $route = Route::create([
                'date' => $date->copy()->timezone(config('jelantahsync.timezone.display'))->toDateString(),
                'status' => 'planned',
                'total_distance_m' => $plan['total_distance_m'],
                'baseline_distance_m' => $plan['baseline_distance_m'],
                'saving_pct' => $plan['saving_pct'],
                'matrix_source' => $plan['matrix_source'],
                'warnings' => $plan['warnings'],
                'created_by' => $createdBy,
            ]);

            $ordered = collect($plan['order'])->map(fn ($id) => $candidates->firstWhere('device.id', (int) $id))->filter();

            foreach ($ordered->values() as $i => $stop) {
                RouteStop::create([
                    'route_id' => $route->id,
                    'device_id' => $stop['device']->id,
                    'sequence' => $i + 1,
                    'predicted_level_pct' => $stop['level_pct'],
                    'load_l' => $stop['load_l'],
                    'status' => 'planned',
                ]);
            }

            return $route->refresh();
        });
    }

    /** @return array<string, mixed> */
    private function optimize(array $payload): array
    {
        try {
            $response = Http::timeout((int) config('jelantahsync.analytics.timeout'))
                ->acceptJson()
                ->post(rtrim((string) config('jelantahsync.analytics.base_url'), '/').'/routes/optimize', $payload);

            if ($response->successful()) {
                $order = $response->json('order');

                if (is_array($order) && $order !== []) {
                    return [
                        'order' => array_map('intval', $order),
                        'total_distance_m' => (int) ($response->json('distance_m') ?? 0),
                        'baseline_distance_m' => (int) ($response->json('baseline_distance_m') ?? 0),
                        'saving_pct' => (float) ($response->json('saving_pct') ?? 0),
                        'matrix_source' => (string) ($response->json('matrix_source') ?? 'osrm'),
                        'warnings' => [],
                    ];
                }
            }
        } catch (Throwable) {
            // Lanjut ke fallback lokal.
        }

        return $this->fallback($payload, 'Layanan analitik tidak tersedia; urutan memakai nearest-neighbor lokal.');
    }

    /** Nearest-neighbor sederhana dari depot (fallback bila analytics gagal). */
    private function fallback(array $payload, string $warning): array
    {
        $depot = $payload['depot'];
        $remaining = $payload['stops'];
        $order = [];
        $distance = 0.0;
        $lat = (float) $depot['lat'];
        $lng = (float) $depot['lng'];

        while ($remaining !== []) {
            $best = null;
            $bestDistance = INF;

            foreach ($remaining as $index => $stop) {
                $d = self::haversine($lat, $lng, (float) $stop['lat'], (float) $stop['lng']);

                if ($d < $bestDistance) {
                    $bestDistance = $d;
                    $best = $index;
                }
            }

            $stop = $remaining[$best];
            $distance += $bestDistance;
            $lat = (float) $stop['lat'];
            $lng = (float) $stop['lng'];
            $order[] = (int) $stop['id'];
            unset($remaining[$best]);
        }

        $baseline = 0.0;
        $lat = (float) $depot['lat'];
        $lng = (float) $depot['lng'];
        foreach ($payload['stops'] as $stop) {
            $baseline += self::haversine($lat, $lng, (float) $stop['lat'], (float) $stop['lng']);
            $lat = (float) $stop['lat'];
            $lng = (float) $stop['lng'];
        }

        return [
            'order' => $order,
            'total_distance_m' => (int) round($distance),
            'baseline_distance_m' => (int) round($baseline),
            'saving_pct' => $baseline > 0 ? round(($baseline - $distance) / $baseline * 100, 2) : 0.0,
            'matrix_source' => 'fallback',
            'warnings' => [$warning],
        ];
    }

    public static function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earth = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earth * 2 * asin(min(1, sqrt($a)));
    }
}
