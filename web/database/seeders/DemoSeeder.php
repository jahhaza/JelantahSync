<?php

namespace Database\Seeders;

use App\Models\Anomaly;
use App\Models\Batch;
use App\Models\Device;
use App\Models\Pickup;
use App\Models\Prediction;
use App\Models\Route;
use App\Models\RouteStop;
use App\Models\Swk;
use App\Models\Telemetry;
use App\Models\User;
use App\Models\Vendor;
use App\Services\RoutePlanService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data demo untuk UI/Playwright: telemetri & setoran 7 hari, rencana angkut,
 * pickup + batch, anomali terbuka, 1 device offline. Dipanggil terpisah:
 * `php artisan db:seed --class=DemoSeeder`.
 *
 * Semua baris tetap berlabel source=simulator / is_simulated=true.
 */
class DemoSeeder extends Seeder
{
    private const HOURS = 168; // 7 hari

    public function run(): void
    {
        if (! Swk::query()->exists()) {
            $this->call(DatabaseSeeder::class);
        }

        if (Telemetry::query()->exists()) {
            return;
        }

        $devices = Device::query()->orderBy('id')->get();
        $vendors = Vendor::query()->get()->keyBy('swk_id');
        $collector = User::query()->where('role', 'collector')->firstOrFail();
        $admin = User::query()->where('role', 'admin')->firstOrFail();
        $perKg = (float) config('jelantahsync.points.per_kg');

        $rows = [];
        $now = now();

        foreach ($devices as $device) {
            $index = $device->id;
            $endPct = 20 + (($index * 37) % 75);
            $startPct = max(2, $endPct - 35);

            for ($h = 0; $h < self::HOURS; $h++) {
                $pct = $startPct + ($endPct - $startPct) * $h / (self::HOURS - 1);
                $pct += sin($h / 24 * 2 * M_PI) * 2;
                $pct = max(0, min(100, $pct));
                $levelCm = round($device->tank_height_cm * (1 - $pct / 100), 2);
                $ts = $now->copy()->subHours(self::HOURS - 1 - $h);

                $rows[] = [
                    'event_id' => null,
                    'device_id' => $device->id,
                    'device_ts' => $ts,
                    'level_cm' => $levelCm,
                    'level_pct' => round($pct, 2),
                    'rssi' => -55 - ($index % 35),
                    'temperature_c' => 31.5,
                    'power_source' => 'grid',
                    'battery_v' => null,
                    'door_open' => false,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('telemetry')->insert($chunk);
        }

        // Setoran 7 hari, 1 per pedagang per hari, dengan event mentah.
        for ($day = 6; $day >= 0; $day--) {
            foreach ($devices->values() as $pos => $device) {
                $vendor = $vendors->get($device->swk_id);
                if (! $vendor) {
                    continue;
                }

                $rejected = ($pos === 4 && $day === 3);
                $weight = 900 + (($device->id * 13 + $day * 7) % 800);
                $deviceTs = $now->copy()->subDays($day)
                    ->setTimezone(config('jelantahsync.timezone.display'))
                    ->setTime(17, 0)
                    ->utc();

                $eventId = DB::table('device_events')->insertGetId([
                    'device_id' => $device->id,
                    'seq' => 100000 + $device->id * 100 + $day,
                    'type' => 'deposit',
                    'device_ts' => $deviceTs,
                    'received_at' => $deviceTs->copy()->addMinutes(1),
                    'payload' => json_encode(['seq' => 100000 + $device->id * 100 + $day, 'type' => 'deposit', 'demo' => true]),
                    'source' => 'simulator',
                    'is_simulated' => true,
                    'ingest_status' => 'accepted',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('deposits')->insert([
                    'event_id' => $eventId,
                    'device_id' => $device->id,
                    'vendor_id' => $vendor->id,
                    'device_ts' => $deviceTs,
                    'weight_g' => $weight,
                    'volume_ml' => round($weight / 0.915, 2),
                    'density' => 0.915,
                    'water_detected' => $rejected,
                    'accepted' => ! $rejected,
                    'reject_reason' => $rejected ? 'WATER' : null,
                    'points' => $rejected ? 0 : (int) round($perKg * $weight / 1000),
                    'device_points' => $rejected ? 0 : (int) round($perKg * $weight / 1000),
                    'quality_grade' => null,
                    'sensor_flags' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Jarak garis lurus sungguhan: keliling dari depot ke tiga titik hanya punya tiga bentuk, dipilih yang terpendek.
        $titik = DB::table('swk')->selectRaw('id, ST_Y(location::geometry) as lat, ST_X(location::geometry) as lng')->get()->keyBy('id');
        $depot = (object) config('jelantahsync.routes.depot');
        $jarak = function (array $urutan) use ($devices, $titik, $depot): float {
            $jalur = [$depot, ...array_map(fn ($i) => $titik[$devices[$i]->swk_id], $urutan), $depot];

            return array_sum(array_map(fn ($a, $b) => RoutePlanService::haversine($a->lat, $a->lng, $b->lat, $b->lng), array_slice($jalur, 0, -1), array_slice($jalur, 1)));
        };
        $urutan = collect([[0, 1, 2], [1, 0, 2], [0, 2, 1]])->sortBy($jarak)->first();
        [$total, $awal] = [$jarak($urutan), $jarak([0, 1, 2])];

        $pickupDevices = collect($urutan)->map(fn ($i) => $devices[$i]);
        $route = Route::create([
            'date' => $now->copy()->addDay()->toDateString(),
            'status' => 'planned',
            'total_distance_m' => (int) round($total),
            'baseline_distance_m' => (int) round($awal),
            'saving_pct' => round(($awal - $total) / $awal * 100, 2),
            'matrix_source' => 'haversine',
            'warnings' => [],
            'created_by' => $admin->id,
        ]);

        $stops = [];
        foreach ($pickupDevices as $i => $device) {
            $pct = 20 + (($device->id * 37) % 75);
            $stops[] = RouteStop::create([
                'route_id' => $route->id,
                'device_id' => $device->id,
                'sequence' => $i + 1,
                'predicted_level_pct' => $pct,
                'load_l' => round($pct / 100 * $device->tank_capacity_l, 2),
                'status' => 'planned',
            ]);
        }

        $pickup = Pickup::create([
            'event_id' => null,
            'device_id' => $pickupDevices[0]->id,
            'collector_id' => $collector->id,
            'route_stop_id' => $stops[0]->id,
            'drained_at' => $now->copy()->subDay(),
            'volume_l' => 12.5,
            'confirmed_by' => 'device',
        ]);

        Batch::create([
            'code' => 'BATCH-2026-001',
            'volume_l' => 12.5,
            'status' => 'open',
        ])->pickups()->attach($pickup->id);

        $list = $devices->values();
        $anomalies = [
            ['WATER_REJECT_REPEAT', 'high', $list[4]->id, ['kali' => 3, 'hari' => 7]],
            ['DEPOSIT_OUTLIER', 'medium', $list[1]->id, ['z' => 4.2]],
            ['SEQ_GAP', 'low', $list[2]->id, ['from' => 1040, 'to' => 1042]],
            ['DEVICE_OFFLINE', 'high', $list->last()->id, ['jam' => 8]],
        ];

        foreach ($anomalies as [$code, $severity, $deviceId, $detail]) {
            Anomaly::create([
                'code' => $code,
                'severity' => $severity,
                'device_id' => $deviceId,
                'detail' => $detail,
                'status' => 'terbuka',
            ]);
        }

        foreach ($devices as $device) {
            $pct = 20 + (($device->id * 37) % 75);
            $insufficient = $device->id === $devices->last()->id;

            Prediction::create([
                'device_id' => $device->id,
                'full_at' => $insufficient ? null : $now->copy()->addHours((int) max(2, (100 - $pct) * 3)),
                'rate' => $insufficient ? null : 0.42,
                'method' => $insufficient ? 'insufficient' : 'holt',
                'n_points' => $insufficient ? 0 : 168,
            ]);
        }

        // Semua device punya last_seen_at; hanya device terakhir yang offline.
        foreach ($devices as $device) {
            $device->update([
                'last_seen_at' => $now->copy()->subMinutes($device->id % 30),
                'last_queue_len' => 0,
                'firmware_version' => '0.1.0',
            ]);
        }

        $offline = $devices->last();
        $offline->update([
            'last_seen_at' => $now->copy()->subHours(8),
            'last_queue_len' => 12,
        ]);

        $this->command?->info(sprintf(
            'Demo seed: %d telemetri, %d setoran, %d device offline.',
            self::HOURS * $devices->count(),
            $devices->count() * 7,
            1,
        ));
    }
}
