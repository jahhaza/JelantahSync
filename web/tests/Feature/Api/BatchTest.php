<?php

use App\Models\Batch;
use App\Models\Pickup;
use App\Services\BatchService;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();
});

it('membuat batch dari pickup yang belum masuk batch dengan volume jumlah pickup', function () {
    jsSend([jsDrain(1, ['ts' => '2026-12-20T18:00:00+07:00'])])->assertOk();
    jsSend([jsDrain(2, ['ts' => '2026-12-20T20:00:00+07:00'])])->assertOk();

    expect(Pickup::query()->count())->toBe(2);

    $batch = app(BatchService::class)->createFromUnbatched();

    expect((float) $batch->volume_l)->toBe(56.0) // 28 L + 28 L
        ->and($batch->pickups)->toHaveCount(2)
        ->and($batch->status)->toBe('open');

    // Pickup yang sudah masuk batch tidak ikut batch berikutnya.
    $second = app(BatchService::class)->createFromUnbatched();

    expect($second->pickups)->toHaveCount(0)
        ->and((float) $second->volume_l)->toBe(0.0);
});

it('menampilkan rantai batch -> pickup -> mesin/SWK -> setoran -> kode pedagang', function () {
    // Drain pertama sebagai batas bawah rantai.
    jsSend([jsDrain(1, ['ts' => '2026-12-20T18:00:00+07:00'])])->assertOk();
    // Setoran accepted di antara dua drain.
    jsSend([jsDeposit(2, ['ts' => '2026-12-20T19:00:00+07:00'])])->assertOk();
    // Setoran ditolak tidak boleh masuk rantai.
    jsSend([jsDeposit(3, [
        'ts' => '2026-12-20T19:30:00+07:00',
        'accepted' => false,
        'water_detected' => true,
        'reject_reason' => 'WATER',
    ])])->assertOk();
    // Drain kedua = drain yang diangkut.
    jsSend([jsDrain(4, ['ts' => '2026-12-20T20:00:00+07:00'])])->assertOk();

    $batch = app(BatchService::class)->createFromUnbatched();
    $chain = collect(app(BatchService::class)->chain($batch));

    $last = $chain->firstWhere('drained_at', '2026-12-20T13:00:00Z'); // 20:00 WIB

    expect($chain)->toHaveCount(2)
        ->and($last)->not->toBeNull()
        ->and($last['device_code'])->toBe('JS-SWK-001')
        ->and($last['swk_code'])->toBe('SWK-001')
        ->and($last['deposits_count'])->toBe(1)
        ->and($last['vendor_codes'])->toBe(['PDG-SWK-001'])
        ->and($last['volume_l'])->toBe(28.0);

    // Rantai drain pertama tidak memuat setoran 19:00 (di luar rentangnya).
    $first = $chain->firstWhere('drained_at', '2026-12-20T11:00:00Z'); // 18:00 WIB
    expect($first['deposits_count'])->toBe(0);
});
