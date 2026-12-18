<?php

namespace App\Services;

use App\Models\Device;
use App\Models\Pickup;
use App\Models\Prediction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * FR-41: prediksi waktu penuh dari layanan analitik, dengan fallback regresi
 * linear lokal bila ANALYTICS_URL gagal/timeout (tidak boleh membuat job crash).
 */
class PredictionService
{
    public function refresh(): int
    {
        $machines = [];
        $insufficient = 0;

        Device::query()->where('status', 'active')->chunkById(100, function ($devices) use (&$machines, &$insufficient) {
            foreach ($devices as $device) {
                $series = $this->series($device);

                if (count($series) < 2) {
                    $this->store($device, null, null, count($series), 'insufficient');
                    $insufficient++;
                    continue;
                }

                $machines[] = [
                    'device' => $device,
                    'payload' => [
                        'id' => $device->id,
                        'capacity_l' => (float) $device->tank_capacity_l,
                        'series' => $series,
                    ],
                    'series' => $series,
                ];
            }
        });

        if ($machines === []) {
            return 0;
        }

        $predictions = $this->requestAnalytics($machines);

        foreach ($machines as $machine) {
            $device = $machine['device'];
            $result = $predictions[$device->id] ?? null;

            if ($result === null) {
                $this->store($device, ...$this->linear($device, $machine['series']));

                continue;
            }

            $this->store(
                $device,
                isset($result['full_at']) ? Carbon::parse($result['full_at'])->utc() : null,
                isset($result['rate_l_per_h']) ? (float) $result['rate_l_per_h'] : null,
                (int) ($result['n_points'] ?? count($machine['series'])),
                (string) ($result['method'] ?? 'holt'),
            );
        }

        return count($machines);
    }

    /**
     * @param  list<array{device: Device, payload: array<string, mixed>, series: list<array{ts: string, level_pct: float}>}>  $machines
     * @return array<int, array<string, mixed>> prediksi per device id
     */
    private function requestAnalytics(array $machines): array
    {
        try {
            $response = Http::timeout((int) config('jelantahsync.analytics.timeout'))
                ->acceptJson()
                ->post(rtrim((string) config('jelantahsync.analytics.base_url'), '/').'/predict/fill', [
                    'machines' => array_map(fn ($m) => $m['payload'], $machines),
                    'horizon_hours' => (int) config('jelantahsync.analytics.horizon_hours'),
                ]);

            if (! $response->successful()) {
                return [];
            }

            $byDevice = [];
            foreach ($response->json('predictions', []) as $prediction) {
                if (isset($prediction['id'])) {
                    $byDevice[(int) $prediction['id']] = $prediction;
                }
            }

            return $byDevice;
        } catch (Throwable) {
            // Layanan analitik mati -> seluruh device memakai fallback linear.
            return [];
        }
    }

    /**
     * Resample 1 jam, maksimal 336 titik, hanya sesudah drain terakhir.
     *
     * @return list<array{ts: string, level_pct: float}>
     */
    public function series(Device $device): array
    {
        $since = Carbon::now()->subDays((int) config('jelantahsync.analytics.series_days'));
        $lastDrain = Pickup::query()->where('device_id', $device->id)->max('drained_at');

        if ($lastDrain !== null) {
            $since = Carbon::parse($lastDrain)->utc();
        }

        // shortcut: resample di PHP (data <= 14 hari/device); pindah ke SQL bila volume membesar.
        $rows = DB::table('telemetry')
            ->where('device_id', $device->id)
            ->where('device_ts', '>', $since)
            ->orderBy('device_ts')
            ->get(['device_ts', 'level_pct']);

        $bucket = [];
        foreach ($rows as $row) {
            $ts = Carbon::parse($row->device_ts)->utc();
            $bucket[$ts->format('Y-m-d H')] = [
                'ts' => $ts->toIso8601ZuluString(),
                'level_pct' => (float) $row->level_pct,
            ];
        }

        return array_slice(array_values($bucket), -336);
    }

    /**
     * Regresi linear lokal (fallback): rate liter/jam + perkiraan waktu penuh.
     *
     * @param  list<array{ts: string, level_pct: float}>  $series
     * @return array{0: ?Carbon, 1: ?float, 2: int, 3: string}
     */
    private function linear(Device $device, array $series): array
    {
        $n = count($series);
        $first = Carbon::parse($series[0]['ts']);
        $xs = [];
        $ys = [];

        foreach ($series as $point) {
            $xs[] = $first->diffInMinutes(Carbon::parse($point['ts'])) / 60;
            $ys[] = $point['level_pct'];
        }

        $meanX = array_sum($xs) / $n;
        $meanY = array_sum($ys) / $n;
        $num = 0.0;
        $den = 0.0;

        foreach ($xs as $i => $x) {
            $num += ($x - $meanX) * ($ys[$i] - $meanY);
            $den += ($x - $meanX) ** 2;
        }

        $slope = $den > 0 ? $num / $den : 0.0; // persen/jam
        $rate = $slope / 100 * (float) $device->tank_capacity_l; // liter/jam

        $lastPct = end($ys);
        $fullAt = null;

        if ($slope > 0 && $lastPct < 100) {
            $fullAt = Carbon::parse($series[$n - 1]['ts'])->addMinutes((int) round((100 - $lastPct) / $slope * 60));
        }

        return [$fullAt, round($rate, 4), $n, 'linear'];
    }

    private function store(Device $device, ?Carbon $fullAt, ?float $rate, int $nPoints, string $method): void
    {
        // Simpan satu snapshot terbaru per device (panel membaca baris terakhir).
        Prediction::query()->where('device_id', $device->id)->delete();

        Prediction::create([
            'device_id' => $device->id,
            'full_at' => $fullAt,
            'rate' => $rate,
            'method' => $method,
            'n_points' => $nPoints,
        ]);
    }
}
