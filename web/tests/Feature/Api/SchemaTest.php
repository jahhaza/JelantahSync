<?php

use App\Models\Anomaly;
use App\Models\Batch;
use App\Models\Device;
use App\Models\Prediction;
use App\Models\Route;
use App\Models\Swk;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('mengisi 48 SWK berkoordinat dan seeder aman diulang', function () {
    $this->seed();
    $this->seed(); // idempoten: tidak menggandakan data

    expect(Swk::query()->count())->toBe(48)
        ->and(Swk::query()->whereNull('location')->count())->toBe(0)
        ->and(Device::query()->count())->toBe(48);

    $swk = Swk::query()->withCoordinates()->first();

    expect($swk->lat)->toBeFloat()
        ->and($swk->lng)->toBeFloat();
});

it('menolak seq ganda per device lewat unique(device_id, seq)', function () {
    $this->seed();
    $device = Device::query()->firstOrFail();

    $event = [
        'device_id' => $device->id,
        'seq' => 1,
        'type' => 'telemetry',
        'device_ts' => now(),
        'received_at' => now(),
        'payload' => json_encode(['seq' => 1]),
        'source' => 'simulator',
        'is_simulated' => true,
        'ingest_status' => 'accepted',
        'created_at' => now(),
        'updated_at' => now(),
    ];

    DB::table('device_events')->insert($event);

    expect(fn () => DB::table('device_events')->insert($event))
        ->toThrow(QueryException::class);
});

it('menyediakan view swk_metrics_weekly dan data demo yang lengkap', function () {
    $this->seed();
    $this->seed(DemoSeeder::class);

    $metrics = DB::table('swk_metrics_weekly')->get();

    expect($metrics)->not->toBeEmpty()
        ->and($metrics->first()->volume_l)->toBeGreaterThan(0);

    expect(Anomaly::query()->where('status', 'terbuka')->count())->toBe(4)
        ->and(Route::query()->firstOrFail()->stops)->toHaveCount(3)
        ->and(Batch::query()->firstOrFail()->pickups)->toHaveCount(1)
        ->and(Prediction::query()->where('method', 'insufficient')->count())->toBe(1)
        ->and(Device::query()->where('last_seen_at', '<', now()->subHours(6))->count())->toBe(1);
});

it('mengekspor 48 kunci device dengan header device_code,secret', function () {
    $this->seed();

    $path = sys_get_temp_dir().'/js-device-keys-'.uniqid().'.csv';

    $this->artisan('devices:export-keys', ['--output' => $path])->assertSuccessful();

    $lines = file($path, FILE_IGNORE_NEW_LINES);

    expect($lines)->toHaveCount(49)
        ->and($lines[0])->toBe('device_code,secret')
        ->and($lines)->toContain('JS-SWK-001,test-secret-JS-SWK-001');

    unlink($path);
});
