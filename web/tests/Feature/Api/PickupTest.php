<?php

use App\Models\Anomaly;
use App\Models\Pickup;
use App\Models\Route;
use App\Models\RouteStop;
use App\Models\User;
use App\Services\PickupService;
use Illuminate\Support\Carbon;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();
});

function jsRouteWithStop(string $date, int $deviceId, int $sequence = 1): RouteStop
{
    $route = Route::create([
        'date' => $date,
        'status' => 'planned',
        'total_distance_m' => 1000,
        'baseline_distance_m' => 1500,
        'saving_pct' => 33.3,
        'matrix_source' => 'osrm',
    ]);

    return RouteStop::create([
        'route_id' => $route->id,
        'device_id' => $deviceId,
        'sequence' => $sequence,
        'predicted_level_pct' => 80,
        'load_l' => 48,
        'status' => 'planned',
    ]);
}

it('mencocokkan drain ke route_stop hari yang sama dan menandai picked_up', function () {
    $stop = jsRouteWithStop('2026-12-20', jsDevice()->id);

    jsSend([jsDrain(1)])->assertOk();

    $pickup = Pickup::query()->firstOrFail();

    expect($pickup->route_stop_id)->toBe($stop->id)
        ->and($stop->refresh()->status)->toBe('picked_up')
        ->and($pickup->confirmed_by)->toBe('device')
        ->and((float) $pickup->volume_l)->toBe(42.0);
});

it('tidak mencocokkan drain ke stop di tanggal lain', function () {
    jsRouteWithStop('2026-12-19', jsDevice()->id);

    jsSend([jsDrain(1)])->assertOk();

    expect(Pickup::query()->firstOrFail()->route_stop_id)->toBeNull();
});

it('mengonfirmasi pengangkutan manual dengan estimasi volume dan anomali MANUAL_DRAIN', function () {
    $device = jsDevice();
    $stop = jsRouteWithStop(Carbon::now()->timezone(config('jelantahsync.timezone.display'))->toDateString(), $device->id);
    $collector = User::query()->where('role', 'collector')->firstOrFail();

    jsTelemetryRows($device, [[Carbon::now()->subHour()->toIso8601ZuluString(), 50.0]]);

    $pickup = app(PickupService::class)->confirmManual($device, null, $collector);

    expect($pickup->confirmed_by)->toBe('manual')
        ->and($pickup->collector_id)->toBe($collector->id)
        ->and($pickup->route_stop_id)->toBe($stop->id)
        ->and((float) $pickup->volume_l)->toBe(30.0) // 50% x 60 L
        ->and($stop->refresh()->status)->toBe('picked_up');

    $anomaly = Anomaly::query()->where('code', 'MANUAL_DRAIN')->firstOrFail();
    expect($anomaly->severity)->toBe('low')
        ->and($anomaly->status)->toBe('terbuka')
        ->and($anomaly->detail['pickup_id'])->toBe($pickup->id);
});

it('memakai volume input pada konfirmasi manual', function () {
    $device = jsDevice();

    $pickup = app(PickupService::class)->confirmManual($device, 12.5);

    expect((float) $pickup->volume_l)->toBe(12.5)
        ->and($pickup->route_stop_id)->toBeNull();
});

it('konfirmasi manual kedua pada titik yang sama tidak membuat pengangkutan baru', function () {
    $stop = jsRouteWithStop(Carbon::now('Asia/Jakarta')->toDateString(), jsDevice()->id);
    $service = app(PickupService::class);

    $first = $service->confirmManual(jsDevice(), 12.5, null, $stop);
    $second = $service->confirmManual(jsDevice(), 12.5, null, $stop); // $stop masih berstatus planned di memori, seperti tab kedua

    expect($second->id)->toBe($first->id)->and(Pickup::query()->count())->toBe(1);
});
