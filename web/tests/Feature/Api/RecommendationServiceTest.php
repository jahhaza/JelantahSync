<?php

use App\Models\Anomaly;
use App\Models\Device;
use App\Models\Prediction;
use App\Models\Telemetry;
use App\Services\RecommendationService;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();
});

it('menyusun rekomendasi harian sama dengan query manual', function () {
    $this->seed(DemoSeeder::class);

    $daily = app(RecommendationService::class)->daily();

    $now = Carbon::now();
    $levels = DB::table('telemetry')
        ->selectRaw('distinct on (device_id) device_id, level_pct, device_ts')
        ->orderBy('device_id')->orderByDesc('device_ts')->get()->keyBy('device_id');

    $predictions = Prediction::query()->orderBy('id')->get()->keyBy('device_id');
    $threshold = (float) config('jelantahsync.routes.pickup_threshold_pct');

    $expectedPickup = Device::query()->where('status', 'active')->get()
        ->filter(function (Device $device) use ($levels, $predictions, $now, $threshold) {
            $level = (float) ($levels[$device->id]->level_pct ?? 0);
            $fullAt = $predictions[$device->id]?->full_at;

            return $level >= $threshold
                || ($fullAt !== null && Carbon::parse($fullAt)->between($now, $now->copy()->addDay()));
        })
        ->pluck('id')->sort()->values()->all();

    expect(collect($daily['pickup_today'])->pluck('device_id')->sort()->values()->all())->toBe($expectedPickup)
        ->and($daily['high_anomalies'])->toHaveCount(Anomaly::query()->where('status', 'terbuka')->where('severity', 'high')->count())
        ->and($daily['high_anomalies'])->toHaveCount(2);

    $expectedFull = Prediction::query()
        ->whereNotNull('full_at')
        ->whereBetween('full_at', [$now, $now->copy()->addDay()])
        ->pluck('device_id')->sort()->values()->all();

    expect(collect($daily['full_in_24h'])->pluck('device_id')->sort()->values()->all())->toBe($expectedFull)
        ->and($daily['pickup_today'][0]['url'])->toStartWith('/devices/');

    // Level di rekomendasi penuh = level telemetri terakhir.
    foreach ($daily['full_in_24h'] as $item) {
        expect($item['level_pct'])->toBe((float) $levels[$item['device_id']]->level_pct);
    }
});

it('mengubah stub DSS 501 menjadi placeholder, bukan error', function () {
    Http::fake([
        '*/dss/swk-priority' => Http::response(['code' => 'NOT_IMPLEMENTED', 'ref' => 'DSS-02'], 501),
        '*/dss/placement' => Http::response(['ranking' => [1, 2, 3]]),
    ]);

    $service = app(RecommendationService::class);

    $policy = $service->policy('swk-priority');

    expect($policy['available'])->toBeFalse()
        ->and($policy['code'])->toBe('NOT_IMPLEMENTED')
        ->and($policy['ref'])->toBe('DSS-02')
        ->and($policy['message'])->toContain('data pilot');

    $placement = $service->policy('placement');
    expect($placement['available'])->toBeTrue()
        ->and($placement['data']['ranking'])->toBe([1, 2, 3]);
});

it('menangani layanan analitik yang mati sebagai placeholder', function () {
    Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('down'));

    $policy = app(RecommendationService::class)->policy();

    expect($policy['available'])->toBeFalse()
        ->and($policy['code'])->toBe('ANALYTICS_UNAVAILABLE');
});
