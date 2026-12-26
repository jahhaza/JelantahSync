<?php

use App\Models\Anomaly;
use App\Models\Deposit;
use App\Models\Device;
use App\Models\DeviceEvent;
use App\Models\Swk;
use App\Models\Telemetry;
use App\Models\User;
use App\Services\DashboardSummaryService;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();
});

it('menghitung ringkasan dashboard sama dengan query manual', function () {
    $this->seed(DemoSeeder::class);

    $service = app(DashboardSummaryService::class);
    $summary = $service->summary(includeSimulated: true);

    $monthStart = Carbon::now()->timezone(config('jelantahsync.timezone.display'))->startOfMonth()->utc();
    $manualLiters = (float) Deposit::query()
        ->join('device_events', 'device_events.id', '=', 'deposits.event_id')
        ->where('deposits.accepted', true)
        ->where('deposits.device_ts', '>=', $monthStart)
        ->sum('deposits.volume_ml') / 1000;

    $latest = DB::table('telemetry')
        ->selectRaw('distinct on (device_id) device_id, level_pct')
        ->orderBy('device_id')->orderByDesc('device_ts')->get();

    expect($summary['total_liters_month'])->toBe(round($manualLiters, 2))
        ->and($summary['red_devices'])->toBe($latest->where('level_pct', '>=', 80)->count())
        ->and($summary['offline_devices'])->toBe(1)
        ->and($summary['open_anomalies'])->toBe(Anomaly::query()->where('status', 'terbuka')->count())
        ->and($summary['open_anomalies'])->toBe(4);
});

it('menyaring data simulasi lewat device.source dan device_events.is_simulated', function () {
    $this->seed(DemoSeeder::class);

    // Device fisik + setoran non-simulasi.
    $swk = Swk::query()->orderBy('id')->firstOrFail();
    $physical = Device::create([
        'code' => 'JS-FISIK-001',
        'swk_id' => $swk->id,
        'source' => 'physical',
        'protocol' => 'esp-node-v1',
        'tank_capacity_l' => 60,
        'tank_height_cm' => 30,
        'secret_encrypted' => 'secret-fisik',
        'status' => 'active',
        'config_version' => 1,
        'last_seen_at' => now(),
    ]);

    $event = DeviceEvent::create([
        'device_id' => $physical->id,
        'seq' => 1,
        'type' => 'deposit',
        'device_ts' => now(),
        'received_at' => now(),
        'payload' => ['demo' => true],
        'source' => 'physical',
        'is_simulated' => false,
        'ingest_status' => 'accepted',
    ]);

    Deposit::create([
        'event_id' => $event->id,
        'device_id' => $physical->id,
        'device_ts' => now(),
        'weight_g' => 1000,
        'volume_ml' => 1000,
        'accepted' => true,
        'points' => 10,
    ]);

    Telemetry::create([
        'device_id' => $physical->id,
        'device_ts' => now(),
        'level_cm' => 1.5,
        'level_pct' => 95,
        'rssi' => -60,
        'door_open' => false,
    ]);

    $service = app(DashboardSummaryService::class);
    $filtered = $service->summary();
    $all = $service->summary(includeSimulated: true);

    expect($filtered['total_liters_month'])->toBe(1.0)
        ->and($filtered['red_devices'])->toBe(1)
        ->and($filtered['open_anomalies'])->toBe(0)
        ->and($all['total_liters_month'])->toBeGreaterThan($filtered['total_liters_month'])
        ->and($all['red_devices'])->toBeGreaterThanOrEqual($filtered['red_devices']);

    expect($service->devices())->toHaveCount(1)
        ->and($service->devices(includeSimulated: true))->toHaveCount(49);

    $marker = $service->devices()->first();
    expect($marker['code'])->toBe('JS-FISIK-001')
        ->and($marker['level_pct'])->toBe(95.0)
        ->and($marker['level_l'])->toBe(57.0)
        ->and($marker['is_offline'])->toBeFalse();
});

it('mengembalikan isi view swk_metrics_weekly sesuai agregat manual', function () {
    $this->seed(DemoSeeder::class);

    $rows = app(DashboardSummaryService::class)->swkMetricsWeekly();

    expect($rows)->not->toBeEmpty();

    $row = $rows->first();
    $week = $row->week;

    $manual = DB::table('deposits')
        ->join('devices', 'devices.id', '=', 'deposits.device_id')
        ->where('devices.swk_id', $row->swk_id)
        ->whereRaw("date_trunc('week', deposits.device_ts AT TIME ZONE 'Asia/Jakarta')::date = ?", [$week])
        ->selectRaw('coalesce(sum(volume_ml) filter (where accepted), 0) / 1000.0 as volume_l')
        ->selectRaw('count(distinct vendor_id) filter (where vendor_id is not null) as active_vendors')
        ->selectRaw('count(*) filter (where not accepted) as rejected')
        ->selectRaw('count(*) as total')
        ->first();

    expect((float) $row->volume_l)->toBe(round((float) $manual->volume_l, 10))
        ->and((int) $row->active_vendors)->toBe((int) $manual->active_vendors)
        ->and((float) $row->reject_rate)->toBe(round($manual->rejected / $manual->total, 10));
});

it('membatasi SWK dan mesin operator ke penugasan, admin melihat semua', function () {
    $operator = User::query()->where('role', 'operator')->firstOrFail();
    $admin = User::query()->where('role', 'admin')->firstOrFail();

    expect(Swk::query()->visibleTo($operator)->count())->toBe(5)
        ->and(Swk::query()->visibleTo($admin)->count())->toBe(48)
        ->and(Device::query()->visibleTo($operator)->count())->toBe(5)
        ->and(Device::query()->visibleTo($admin)->count())->toBe(48);
});

it('menghitung minggu anomali menurut WIB: Minggu 18.00 UTC sudah Senin di Surabaya', function () {
    $deviceId = DB::table('devices')->where('code', 'JS-SWK-001')->value('id');
    DB::table('deposits')->insert(['device_id' => $deviceId, 'device_ts' => '2026-12-22 05:00:00+00', 'weight_g' => 900, 'volume_ml' => 1000, 'accepted' => true]);
    DB::table('anomalies')->insert(['code' => 'AUTH_FAIL', 'device_id' => $deviceId, 'status' => 'terbuka', 'created_at' => '2026-12-20 18:00:00']);

    expect((int) DB::table('swk_metrics_weekly')->where('week', '2026-12-21')->value('anomaly_count'))->toBe(1);
});
