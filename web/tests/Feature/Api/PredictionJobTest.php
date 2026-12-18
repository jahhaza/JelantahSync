<?php

use App\Models\Device;
use App\Models\Pickup;
use App\Models\Prediction;
use App\Services\PredictionService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();
});

/** @param list<array{0: string, 1: float}> $points */
function jsTelemetryRows(Device $device, array $points): void
{
    foreach ($points as [$ts, $levelPct]) {
        DB::table('telemetry')->insert([
            'device_id' => $device->id,
            'device_ts' => Carbon::parse($ts),
            'level_cm' => round(60 * (1 - $levelPct / 100), 2),
            'level_pct' => $levelPct,
            'rssi' => -70,
            'door_open' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

it('mengirim series sesudah drain terakhir ke analytics dan menyimpan prediksi', function () {
    $device = jsDevice();
    $drainAt = Carbon::now()->subDays(2);

    Pickup::create([
        'device_id' => $device->id,
        'drained_at' => $drainAt,
        'volume_l' => 30,
        'confirmed_by' => 'device',
    ]);

    // 3 titik sebelum drain (tidak boleh ikut) + 24 titik sesudah (harian tak teratur -> resample 1 jam).
    $points = [];
    for ($h = 0; $h < 3; $h++) {
        $points[] = [$drainAt->copy()->subHours(3 - $h)->toIso8601ZuluString(), 90.0];
    }
    for ($h = 0; $h < 24; $h++) {
        $points[] = [$drainAt->copy()->addHours($h + 1)->toIso8601ZuluString(), 20.0 + $h];
    }
    jsTelemetryRows($device, $points);

    Http::fake([
        '*/predict/fill' => Http::response([
            'predictions' => [
                ['id' => $device->id, 'full_at' => '2026-12-22T09:00:00Z', 'rate_l_per_h' => 0.42, 'n_points' => 24, 'method' => 'holt'],
            ],
        ]),
    ]);

    $handled = app(PredictionService::class)->refresh();

    expect($handled)->toBe(1);

    $prediction = Prediction::query()->where('device_id', $device->id)->firstOrFail();

    expect($prediction->method)->toBe('holt')
        ->and((float) $prediction->rate)->toBe(0.42)
        ->and($prediction->n_points)->toBe(24)
        ->and($prediction->full_at->utc()->toDateTimeString())->toBe('2026-12-22 09:00:00');

    // Device tanpa data -> insufficient tanpa memanggil analytics.
    expect(Prediction::query()->where('method', 'insufficient')->count())->toBe(47);

    Http::assertSent(function ($request) use ($device, $drainAt) {
        $body = $request->data();

        if ($body['horizon_hours'] !== 168 || count($body['machines']) !== 1) {
            return false;
        }

        $machine = $body['machines'][0];
        $series = $machine['series'];

        return $machine['id'] === $device->id
            && (float) $machine['capacity_l'] === 40.0
            && count($series) <= 336
            && count($series) === 24
            && collect($series)->every(fn ($p) => Carbon::parse($p['ts'])->gt($drainAt));
    });
});

it('memakai fallback regresi linear saat analytics gagal', function () {
    $device = jsDevice();
    $start = Carbon::now()->subHours(10);

    $points = [];
    for ($h = 0; $h < 10; $h++) {
        $points[] = [$start->copy()->addHours($h)->toIso8601ZuluString(), 10.0 + $h * 5];
    }
    jsTelemetryRows($device, $points);

    Http::fake(['*' => Http::response(['code' => 'BOOM'], 500)]);

    app(PredictionService::class)->refresh();

    $prediction = Prediction::query()->where('device_id', $device->id)->firstOrFail();

    expect($prediction->method)->toBe('linear')
        ->and((float) $prediction->rate)->toBeGreaterThan(0)
        ->and($prediction->n_points)->toBe(10)
        ->and($prediction->full_at)->not->toBeNull();
});

it('memakai fallback linear juga saat koneksi analytics timeout', function () {
    $device = jsDevice();
    $start = Carbon::now()->subHours(5);

    jsTelemetryRows($device, [
        [$start->toIso8601ZuluString(), 30.0],
        [$start->copy()->addHour()->toIso8601ZuluString(), 33.0],
        [$start->copy()->addHours(2)->toIso8601ZuluString(), 36.0],
    ]);

    Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout'));

    app(PredictionService::class)->refresh();

    $prediction = Prediction::query()->where('device_id', $device->id)->firstOrFail();

    expect($prediction->method)->toBe('linear')
        ->and($prediction->full_at)->not->toBeNull();
});

it('menyimpan insufficient tanpa memanggil analytics bila series kurang dari 2 titik', function () {
    $device = jsDevice();

    jsTelemetryRows($device, [[Carbon::now()->subHour()->toIso8601ZuluString(), 50.0]]);

    Http::fake();

    app(PredictionService::class)->refresh();

    $prediction = Prediction::query()->where('device_id', $device->id)->firstOrFail();

    expect($prediction->method)->toBe('insufficient')
        ->and($prediction->n_points)->toBe(1)
        ->and($prediction->full_at)->toBeNull()
        ->and($prediction->rate)->toBeNull();

    Http::assertNothingSent();
});
