<?php

use Illuminate\Support\Facades\DB;
use App\Models\Device;
use App\Models\Prediction;
use App\Models\Telemetry;
use App\Services\RoutePlanService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();
});

function jsDeviceByCode(string $code): Device
{
    return Device::query()->where('code', $code)->firstOrFail();
}

it('menyimpan urutan hasil analytics, load_l, dan hanya mesin >= ambang 70%', function () {
    $d1 = jsDevice();
    $d2 = jsDeviceByCode('JS-SWK-002');
    $d3 = jsDeviceByCode('JS-SWK-003');

    $now = Carbon::now();
    jsTelemetryRows($d1, [[$now->copy()->subHour()->toIso8601ZuluString(), 85.0]]);
    jsTelemetryRows($d2, [[$now->copy()->subHour()->toIso8601ZuluString(), 75.0]]);
    jsTelemetryRows($d3, [[$now->copy()->subHour()->toIso8601ZuluString(), 50.0]]);

    // Penuh dalam 24 jam -> ikut walau level masih rendah.
    Prediction::create(['device_id' => $d1->id, 'full_at' => $now->copy()->addHours(2), 'rate' => 0.4, 'method' => 'holt', 'n_points' => 48]);
    // full_at null + level rendah -> tidak ikut daftar penuh 24 jam.
    Prediction::create(['device_id' => $d3->id, 'full_at' => null, 'rate' => null, 'method' => 'insufficient', 'n_points' => 0]);

    Http::fake([
        '*/routes/optimize' => Http::response([
            'order' => [$d2->id, $d1->id],
            'distance_m' => 12000,
            'baseline_distance_m' => 20000,
            'saving_pct' => 40.0,
            'matrix_source' => 'osrm',
        ]),
    ]);

    $route = app(RoutePlanService::class)->plan();

    $stops = $route->stops;

    expect($route->status)->toBe('planned')
        ->and($route->matrix_source)->toBe('osrm')
        ->and($route->total_distance_m)->toBe(12000)
        ->and((float) $route->saving_pct)->toBe(40.0)
        ->and($stops)->toHaveCount(2)
        ->and($stops[0]->device_id)->toBe($d2->id)
        ->and($stops[0]->sequence)->toBe(1)
        ->and((float) $stops[0]->load_l)->toBe(45.0) // 75% x 60 L
        ->and($stops[1]->device_id)->toBe($d1->id)
        ->and((float) $stops[1]->load_l)->toBe(51.0) // 85% x 60 L
        ->and($stops->pluck('device_id'))->not->toContain($d3->id);

    Http::assertSent(function ($request) {
        $body = $request->data();

        return $body['vehicle_capacity_l'] === 200
            && $body['baseline'] === 'sequential'
            && (float) $body['depot']['lat'] === -7.2575
            && count($body['stops']) === 2;
    });
});

it('memakai nearest-neighbor lokal dan flag warnings saat analytics gagal', function () {
    $d1 = jsDevice();
    $d2 = jsDeviceByCode('JS-SWK-002');

    $now = Carbon::now();
    jsTelemetryRows($d1, [[$now->copy()->subHour()->toIso8601ZuluString(), 90.0]]);
    jsTelemetryRows($d2, [[$now->copy()->subHour()->toIso8601ZuluString(), 80.0]]);

    Http::fake(['*' => Http::response(['code' => 'DOWN'], 500)]);

    $route = app(RoutePlanService::class)->plan();

    expect($route->matrix_source)->toBe('fallback')
        ->and($route->warnings)->not->toBeEmpty()
        ->and($route->stops)->toHaveCount(2)
        ->and($route->total_distance_m)->toBeGreaterThan(0)
        ->and($route->baseline_distance_m)->toBeGreaterThanOrEqual($route->total_distance_m)
        ->and((float) $route->saving_pct)->toBeGreaterThanOrEqual(0);
});

it('tidak memasukkan mesin yang level terakhirnya di bawah ambang dan tanpa prediksi penuh', function () {
    $d1 = jsDevice();
    jsTelemetryRows($d1, [[Carbon::now()->subHour()->toIso8601ZuluString(), 69.0]]);

    Http::fake();

    $route = app(RoutePlanService::class)->plan();

    expect($route->stops)->toHaveCount(0);
    Http::assertNothingSent();
});

it('memilih kandidat dengan satu query, berapa pun jumlah mesinnya', function () {
    DB::enableQueryLog();
    app(RoutePlanService::class)->candidates();

    expect(DB::getQueryLog())->toHaveCount(1);
});
