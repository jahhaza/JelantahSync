<?php

use App\Models\Anomaly;
use App\Models\Card;
use App\Models\Deposit;
use App\Models\Device;
use App\Models\Pickup;
use App\Models\PointsLedger;
use App\Models\PointsRule;
use App\Models\Telemetry;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();
});

function jsSend(array $events, array $extra = [])
{
    $body = jsSyncBody($events, $extra);

    return test()->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body), $body);
}

it('menyimpan deposit accepted dengan poin server dan ledger', function () {
    jsSend([jsDeposit(1)])->assertOk()->assertJsonPath('ack', [1]);

    $deposit = Deposit::query()->firstOrFail();
    $vendor = $deposit->vendor;

    expect($deposit->accepted)->toBeTrue()
        ->and($deposit->points)->toBe(10)
        ->and((float) $deposit->weight_g)->toBe(1000.0)
        ->and($deposit->device_ts->utc()->toDateTimeString())->toBe('2026-12-20 11:21:05')
        ->and($vendor)->not->toBeNull()
        ->and(PointsLedger::query()->where('vendor_id', $vendor->id)->value('delta'))->toBe(10);

    // device_points sama dengan server -> tidak ada anomali.
    expect(Anomaly::query()->where('code', 'POINT_MISMATCH')->count())->toBe(0);
});

it('menyimpan deposit ditolak dengan poin 0 dan tanpa ledger', function () {
    jsSend([jsDeposit(1, [
        'accepted' => false,
        'water_detected' => true,
        'reject_reason' => 'WATER',
    ])])->assertOk();

    $deposit = Deposit::query()->firstOrFail();

    expect($deposit->accepted)->toBeFalse()
        ->and($deposit->points)->toBe(0)
        ->and($deposit->reject_reason)->toBe('WATER')
        ->and(PointsLedger::query()->count())->toBe(0);
});

it('memakai points_rules yang berlaku pada device_ts (valid_to eksklusif)', function () {
    PointsRule::create([
        'per_kg' => 20,
        'valid_from' => '2026-01-01 00:00:00+00',
        'valid_to' => '2026-06-01 00:00:00+00',
        'notes' => 'aturan lama',
    ]);

    // Di dalam interval 2026-01-01..2026-06-01 -> 20/kg.
    jsSend([jsDeposit(1, ['ts' => '2026-03-01T12:00:00+07:00'])])->assertOk();
    // Tepat di valid_to -> aturan dasar 10/kg.
    jsSend([jsDeposit(2, ['ts' => '2026-06-01T00:00:00+00:00'])])->assertOk();

    $points = Deposit::query()->orderBy('device_ts')->pluck('points')->all();

    expect($points)->toBe([20, 10]);
});

it('membuat POINT_MISMATCH hanya bila device_points beda dengan poin server', function () {
    jsSend([
        jsDeposit(1, ['device_points' => 99]),
        jsDeposit(2, ['device_points' => 10]),
    ])->assertOk();

    $anomalies = Anomaly::query()->where('code', 'POINT_MISMATCH')->get();

    expect($anomalies)->toHaveCount(1)
        ->and($anomalies->first()->severity)->toBe('low')
        ->and($anomalies->first()->detail['seq'])->toBe(1)
        ->and($anomalies->first()->detail['device_points'])->toBe(99)
        ->and($anomalies->first()->detail['server_points'])->toBe(10)
        // Poin server otoritatif.
        ->and(Deposit::query()->orderBy('id')->value('points'))->toBe(10);
});

it('menyimpan deposit dengan kartu tak dikenal tanpa vendor dan tanpa crash', function () {
    jsSend([jsDeposit(1, ['card_uid' => '04DEADBEEF'])])->assertOk();

    $deposit = Deposit::query()->firstOrFail();

    expect($deposit->vendor_id)->toBeNull()
        ->and($deposit->points)->toBe(10)
        ->and(PointsLedger::query()->count())->toBe(0);
});

it('menghitung level_pct telemetry dengan clamp 0..100', function () {
    jsSend([
        jsTelemetry(1, ['level_cm' => 58.4]),
        jsTelemetry(2, ['level_cm' => 80]),   // di bawah dasar tangki -> 0
        jsTelemetry(3, ['level_cm' => -5]),   // di atas tangki -> 100
    ])->assertOk();

    $pcts = Telemetry::query()->orderBy('id')->pluck('level_pct')->map(fn ($p) => (float) $p)->all();

    expect($pcts)->toBe([2.67, 0.0, 100.0]);
});

it('menghitung volume drain dari selisih level dan kartu collector', function () {
    jsSend([
        jsDrain(1),
        // Selisih negatif (level naik) -> volume 0.
        jsDrain(2, ['level_before_cm' => 48, 'level_after_cm' => 6]),
    ])->assertOk();

    $pickups = Pickup::query()->orderBy('id')->get();
    $collector = Card::query()->where('uid_hash', Card::hashUid('04FF0011'))->firstOrFail();

    expect($pickups)->toHaveCount(2)
        // 70% dari 40 L = 28 L.
        ->and((float) $pickups[0]->volume_l)->toBe(28.0)
        ->and((float) $pickups[1]->volume_l)->toBe(0.0)
        ->and($pickups[0]->collector_id)->toBe($collector->holder_id)
        ->and($pickups[0]->confirmed_by)->toBe('device');
});

it('idempoten: kirim ulang batch tidak menambah baris domain, ledger, atau anomali', function () {
    $events = [
        jsDeposit(1, ['device_points' => 99]),
        jsTelemetry(2),
        jsDrain(3),
    ];

    jsSend($events)->assertOk()->assertJsonPath('ack', [1, 2, 3]);
    jsSend($events)->assertOk()->assertJsonPath('duplicate', [1, 2, 3]);

    expect(Deposit::query()->count())->toBe(1)
        ->and(Telemetry::query()->count())->toBe(1)
        ->and(Pickup::query()->count())->toBe(1)
        ->and(PointsLedger::query()->count())->toBe(1)
        ->and(Anomaly::query()->where('code', 'POINT_MISMATCH')->count())->toBe(1);
});

it('hanya memproses event accepted; event rejected tetap tersimpan tanpa baris domain', function () {
    jsSend([
        jsDeposit(1),
        ['seq' => 2, 'type' => 'deposit', 'ts' => '2026-12-20T18:21:05+07:00', 'card_uid' => '04A10001'],
    ])->assertOk()
        ->assertJsonPath('ack', [1])
        ->assertJsonPath('rejected', [['seq' => 2, 'code' => 'INVALID_EVENT']]);

    expect(Deposit::query()->count())->toBe(1)
        ->and(DB::table('device_events')->where('ingest_status', 'rejected')->count())->toBe(1)
        ->and(Device::query()->where('code', 'JS-SWK-001')->firstOrFail()->last_seen_at)->not->toBeNull();
});

// Review PR #1 F2: validasi silang kartu collector + tombol drain.
it('tidak mencatat pickup bila drain tanpa kartu collector aktif atau tanpa tombol', function (array $override) {
    jsSend([jsDrain(1, $override)])->assertOk()->assertJsonPath('ack', [1]);

    expect(Pickup::query()->count())->toBe(0)
        ->and(Anomaly::query()->where('code', 'DRAIN_UNAUTHORIZED')->count())->toBe(1);
})->with([
    'kartu pedagang' => [['card_uid' => '04A10001']],
    'kartu tak dikenal' => [['card_uid' => 'DEADBEEF']],
    'tombol tidak ditekan' => [['button_pressed' => false]],
    'tombol tidak dikirim' => [['button_pressed' => null]],
]);

it('tidak mencatat pickup bila kartu collector dinonaktifkan', function () {
    Card::query()->where('uid_hash', Card::hashUid('04FF0011'))->update(['is_active' => false]);

    jsSend([jsDrain(1)])->assertOk();

    expect(Pickup::query()->count())->toBe(0)
        ->and(Anomaly::query()->where('code', 'DRAIN_UNAUTHORIZED')->exists())->toBeTrue();
});

// Review PR #1 F4: nilai fisik negatif ditolak di batas API (tidak menghasilkan poin negatif).
it('menolak nilai fisik negatif', function (array $event) {
    jsSend([$event])->assertOk()->assertJsonPath('rejected.0.seq', 1);

    expect(Deposit::query()->count())->toBe(0)
        ->and(Pickup::query()->count())->toBe(0)
        ->and(PointsLedger::query()->count())->toBe(0);
})->with([
    'berat negatif' => [jsDeposit(1, ['weight_g' => -1000, 'volume_ml' => -1092.9, 'device_points' => -10])],
    'level drain negatif' => [jsDrain(1, ['level_after_cm' => -5])],
]);
