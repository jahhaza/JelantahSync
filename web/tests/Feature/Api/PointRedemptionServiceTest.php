<?php

use App\Models\AuditLog;
use App\Models\PointsLedger;
use App\Models\User;
use App\Models\Vendor;
use App\Services\PointRedemptionService;
use Illuminate\Validation\ValidationException;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();
});

function jsRedeemDeposit()
{
    $body = jsSyncBody([jsDeposit(1)]);

    return test()->call('POST', '/api/v1/devices/JS-SWK-001/sync', [], [], [], jsHeaders($body), $body);
}

it('mencatat penukaran poin dengan delta negatif, saldo aman, dan audit', function () {
    jsRedeemDeposit()->assertOk();

    $operator = User::query()->where('role', 'operator')->firstOrFail();
    $vendor = Vendor::query()->where('code', 'PDG-SWK-001')->firstOrFail();
    $service = app(PointRedemptionService::class);

    expect($service->balance($vendor))->toBe(10);

    $ledger = $service->redeem($vendor, 4, 'RDM-001', $operator, 'tukar minyak');

    expect($ledger->delta)->toBe(-4)
        ->and($ledger->reason)->toBe('redemption')
        ->and($ledger->ref)->toBe('RDM-001')
        ->and($service->balance($vendor))->toBe(6);

    $audit = AuditLog::query()->where('action', 'points.redeemed')->firstOrFail();
    expect($audit->user_id)->toBe($operator->id)
        ->and($audit->subject_id)->toBe($vendor->id)
        ->and($audit->detail['points'])->toBe(4)
        ->and($audit->detail['balance_after'])->toBe(6);
});

it('menolak saldo tidak cukup, jumlah tidak valid, dan ref ganda', function () {
    jsRedeemDeposit()->assertOk();

    $vendor = Vendor::query()->where('code', 'PDG-SWK-001')->firstOrFail();
    $service = app(PointRedemptionService::class);

    expect(fn () => $service->redeem($vendor, 11, 'RDM-BIG'))
        ->toThrow(ValidationException::class);
    expect(fn () => $service->redeem($vendor, 0, 'RDM-ZERO'))
        ->toThrow(ValidationException::class);
    expect(fn () => $service->redeem($vendor, 2, '  '))
        ->toThrow(ValidationException::class);

    $service->redeem($vendor, 2, 'RDM-OK');

    expect(fn () => $service->redeem($vendor, 1, 'RDM-OK'))
        ->toThrow(ValidationException::class)
        ->and($service->balance($vendor))->toBe(8)
        ->and(PointsLedger::query()->where('reason', 'redemption')->count())->toBe(1);
});

it('membatasi hak tukar poin: operator hanya SWK-nya, collector ditolak', function () {
    $operator = User::query()->where('role', 'operator')->firstOrFail();
    $collector = User::query()->where('role', 'collector')->firstOrFail();
    $admin = User::query()->where('role', 'admin')->firstOrFail();

    $own = Vendor::query()->where('code', 'PDG-SWK-001')->firstOrFail();
    $other = Vendor::query()->where('code', 'PDG-SWK-010')->firstOrFail();

    expect($admin->can('redeem', $own))->toBeTrue()
        ->and($operator->can('redeem', $own))->toBeTrue()
        ->and($operator->can('redeem', $other))->toBeFalse()
        ->and($collector->can('redeem', $own))->toBeFalse();
});
