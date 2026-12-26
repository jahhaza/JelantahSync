<?php

use App\Domain\Anomalies\AnomalyService;
use App\Models\Anomaly;
use App\Models\Device;
use App\Models\Swk;
use Illuminate\Support\Carbon;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();
});

function jsAnomalies(): AnomalyService
{
    return app(AnomalyService::class);
}

it('membuat WATER_REJECT_REPEAT setelah 3 penolakan air dalam 7 hari (dedupe)', function () {
    $reject = fn (int $seq) => jsDeposit($seq, [
        'accepted' => false,
        'water_detected' => true,
        'reject_reason' => 'WATER',
    ]);

    jsSend([$reject(1), $reject(2)])->assertOk();
    expect(Anomaly::query()->where('code', 'WATER_REJECT_REPEAT')->count())->toBe(0);

    jsSend([$reject(3)])->assertOk();
    jsSend([$reject(4)])->assertOk();

    $anomalies = Anomaly::query()->where('code', 'WATER_REJECT_REPEAT')->get();

    expect($anomalies)->toHaveCount(1)
        ->and($anomalies->first()->severity)->toBe('high')
        ->and($anomalies->first()->status)->toBe('terbuka')
        ->and($anomalies->first()->detail['count'])->toBe(4);
});

it('membuat DEPOSIT_OUTLIER hanya saat z-score > 3 dengan minimal 10 sampel', function () {
    // 10 sampel accepted dengan sebaran volume wajar (500..1400 ml).
    $samples = [];
    for ($i = 1; $i <= 10; $i++) {
        $samples[] = jsDeposit($i, ['volume_ml' => 400 + $i * 100]);
    }
    jsSend($samples)->assertOk();

    // Sampel ke-11 masih wajar -> tidak ada anomali.
    jsSend([jsDeposit(11, ['volume_ml' => 1100])])->assertOk();
    expect(Anomaly::query()->where('code', 'DEPOSIT_OUTLIER')->count())->toBe(0);

    jsSend([jsDeposit(12, ['volume_ml' => 5000])])->assertOk();

    $anomaly = Anomaly::query()->where('code', 'DEPOSIT_OUTLIER')->firstOrFail();

    expect($anomaly->severity)->toBe('medium')
        ->and((float) $anomaly->detail['volume_ml'])->toBe(5000.0)
        ->and($anomaly->detail['z'])->toBeGreaterThan(3);
});

it('membuat DEPOSIT_OUTLIER tidak dipicu bila sampel kurang dari 10', function () {
    jsSend([jsDeposit(1), jsDeposit(2), jsDeposit(3, ['volume_ml' => 9000])])->assertOk();

    expect(Anomaly::query()->where('code', 'DEPOSIT_OUTLIER')->count())->toBe(0);
});

it('membuat DRAIN_NO_LEVEL_DROP saat drain tidak menurunkan level', function () {
    jsSend([jsDrain(1)])->assertOk(); // 90% -> 20%, penurunan 70%
    expect(Anomaly::query()->where('code', 'DRAIN_NO_LEVEL_DROP')->count())->toBe(0);

    jsSend([jsDrain(2, ['level_before_cm' => 15, 'level_after_cm' => 15.5])])->assertOk();

    $anomaly = Anomaly::query()->where('code', 'DRAIN_NO_LEVEL_DROP')->firstOrFail();
    expect($anomaly->severity)->toBe('medium')
        ->and($anomaly->detail['drop_pct'])->toBeLessThan(20.0);
});

it('membuat LEVEL_DROP_NO_DRAIN saat level turun >= 15% tanpa drain', function () {
    // Turun kecil -> aman.
    jsSend([
        jsTelemetry(1, ['ts' => '2026-12-20T10:00:00+07:00', 'level_cm' => 3]),
        jsTelemetry(2, ['ts' => '2026-12-20T11:00:00+07:00', 'level_cm' => 3.75]),
    ])->assertOk();
    expect(Anomaly::query()->where('code', 'LEVEL_DROP_NO_DRAIN')->count())->toBe(0);

    // Turun 90% -> 20% tanpa drain -> anomali.
    jsSend([
        jsTelemetry(3, ['ts' => '2026-12-20T12:00:00+07:00', 'level_cm' => 3]),
        jsTelemetry(4, ['ts' => '2026-12-20T13:00:00+07:00', 'level_cm' => 24]),
    ])->assertOk();

    $anomaly = Anomaly::query()->where('code', 'LEVEL_DROP_NO_DRAIN')->firstOrFail();
    expect($anomaly->severity)->toBe('high')
        ->and($anomaly->detail['drop_pct'])->toBeGreaterThanOrEqual(15.0);
});

it('tidak membuat LEVEL_DROP_NO_DRAIN bila ada event drain di antaranya', function () {
    jsSend([
        jsTelemetry(1, ['ts' => '2026-12-20T10:00:00+07:00', 'level_cm' => 3]),
        jsDrain(2, ['ts' => '2026-12-20T10:30:00+07:00']),
        jsTelemetry(3, ['ts' => '2026-12-20T11:00:00+07:00', 'level_cm' => 24]),
    ])->assertOk();

    expect(Anomaly::query()->where('code', 'LEVEL_DROP_NO_DRAIN')->count())->toBe(0)
        ->and(Anomaly::query()->where('code', 'DRAIN_NO_LEVEL_DROP')->count())->toBe(0);
});

it('mengurutkan pengurasan menurut seq, bukan jam, untuk LEVEL_DROP_NO_DRAIN', function () {
    $ada = fn () => Anomaly::query()->where('code', 'LEVEL_DROP_NO_DRAIN')->count();

    // Dikuras pada menit yang sama dengan laporan level sebelumnya: sah.
    jsSend([
        jsTelemetry(1, ['ts' => '2026-12-20T19:30:00+07:00', 'level_cm' => 4.65]),
        jsDrain(2, ['ts' => '2026-12-20T19:30:00+07:00', 'level_before_cm' => 4.65, 'level_after_cm' => 19.305]),
        jsTelemetry(3, ['ts' => '2026-12-20T20:00:00+07:00', 'level_cm' => 18.305]),
    ])->assertOk();
    expect($ada())->toBe(0);

    // Diambil liar pada menit yang sama, sesudah pengurasan sah: tetap terdeteksi.
    jsSend([
        jsDrain(4, ['ts' => '2026-12-20T20:30:00+07:00', 'level_before_cm' => 18.305, 'level_after_cm' => 20]),
        jsTelemetry(5, ['ts' => '2026-12-20T20:30:00+07:00', 'level_cm' => 20]),
        jsTelemetry(6, ['ts' => '2026-12-20T20:30:00+07:00', 'level_cm' => 26]),
    ])->assertOk();
    expect($ada())->toBe(1);
});

it('membuat DEVICE_OFFLINE dalam jam operasional dan dedupe saat job diulang', function () {
    $this->travelTo(Carbon::parse('2026-12-19 21:00', config('jelantahsync.timezone.display')));

    $device = jsDevice();
    $device->swk->update(['open_hours' => '16:00-23:00']);
    $device->update(['last_seen_at' => now()->subHours(8)]);

    expect(jsAnomalies()->detectOfflineDevices())->toBeGreaterThanOrEqual(1);
    jsAnomalies()->detectOfflineDevices();

    $anomalies = Anomaly::query()->where('code', 'DEVICE_OFFLINE')->where('device_id', $device->id)->get();

    expect($anomalies)->toHaveCount(1)
        ->and($anomalies->first()->severity)->toBe('high')
        ->and($anomalies->first()->detail['hours'])->toBe(6);
});

it('tidak membuat DEVICE_OFFLINE di luar jam operasional', function () {
    $this->travelTo(Carbon::parse('2026-12-19 22:00', config('jelantahsync.timezone.display')));

    /** @var Device $device */
    $device = jsDevice();
    $device->swk->update(['open_hours' => '08:00-10:00']);
    $device->update(['last_seen_at' => now()->subHours(8)]);

    jsAnomalies()->detectOfflineDevices();

    expect(Anomaly::query()->where('code', 'DEVICE_OFFLINE')->where('device_id', $device->id)->count())->toBe(0);
});

it('mendukung jam operasional yang melewati tengah malam', function () {
    $device = jsDevice();
    $device->swk->update(['open_hours' => '20:00-02:00']);

    $this->travelTo(Carbon::parse('2026-12-19 23:30', config('jelantahsync.timezone.display')));
    $device->update(['last_seen_at' => now()->subHours(8)]);
    jsAnomalies()->detectOfflineDevices();

    expect(Anomaly::query()->where('code', 'DEVICE_OFFLINE')->where('device_id', $device->id)->count())->toBe(1);

    // Siang hari di luar rentang -> tidak ada anomali baru untuk device lain.
    Anomaly::query()->delete();
    $this->travelTo(Carbon::parse('2026-12-19 12:00', config('jelantahsync.timezone.display')));
    $device->update(['last_seen_at' => now()->subHours(8)]);
    jsAnomalies()->detectOfflineDevices();

    expect(Anomaly::query()->where('code', 'DEVICE_OFFLINE')->where('device_id', $device->id)->count())->toBe(0);
})->group('openhours');

// Review PR #1 F11: skor-z memakai riwayat pedagang itu sendiri (PRD 5.9).
it('DEPOSIT_OUTLIER tidak memakai riwayat pedagang lain', function () {
    $samples = [];
    for ($i = 1; $i <= 10; $i++) {
        $samples[] = jsDeposit($i, ['volume_ml' => 400 + $i * 100]); // pedagang A (04A10001)
    }
    jsSend($samples)->assertOk();

    // Pedagang B baru punya satu setoran: belum cukup data walau mesinnya sama.
    jsSend([jsDeposit(11, ['card_uid' => '04A10002', 'volume_ml' => 5000])])->assertOk();

    expect(Anomaly::query()->where('code', 'DEPOSIT_OUTLIER')->count())->toBe(0);
});

it('WATER_REJECT_REPEAT tetap terdeteksi untuk data offline yang dikirim terlambat', function () {
    $reject = fn (int $seq, string $ts) => jsDeposit($seq, [
        'ts' => $ts, 'accepted' => false, 'water_detected' => true, 'reject_reason' => 'WATER',
    ]);

    // Tiga penolakan dalam 7 hari, tetapi baru terkirim sebulan kemudian.
    jsSend([$reject(1, '2026-11-01T10:00:00+07:00'), $reject(2, '2026-11-03T10:00:00+07:00'), $reject(3, '2026-11-05T10:00:00+07:00')])->assertOk();

    expect(Anomaly::query()->where('code', 'WATER_REJECT_REPEAT')->count())->toBe(1);
});
