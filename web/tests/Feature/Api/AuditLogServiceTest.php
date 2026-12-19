<?php

use App\Models\AuditLog;
use App\Models\Card;
use App\Models\Swk;
use App\Models\User;
use App\Models\Vendor;
use App\Services\AuditLogService;
use App\Services\CardService;
use Illuminate\Support\Carbon;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();
});

it('mencari audit log dengan filter dan hasil sama dengan query manual', function () {
    $service = app(AuditLogService::class);
    $admin = User::query()->where('role', 'admin')->firstOrFail();
    $operator = User::query()->where('role', 'operator')->firstOrFail();
    $swk = Swk::query()->firstOrFail();
    $vendor = Vendor::query()->firstOrFail();
    $tz = config('jelantahsync.timezone.display');

    $this->travelTo(Carbon::parse('2026-12-18 09:00', $tz));
    $first = $service->record($admin, 'swk.updated', $swk, ['note' => 'ubah nama']);

    $this->travelTo(Carbon::parse('2026-12-19 09:00', $tz));
    $second = $service->record($operator, 'points.redeemed', $vendor, ['note' => 'alpha']);

    $this->travelBack();

    expect($service->search(['action' => 'swk.updated'])->pluck('id')->all())->toBe([$first->id])
        ->and($service->search(['user_id' => $operator->id])->pluck('id')->all())->toBe([$second->id])
        ->and($service->search(['q' => 'alpha'])->pluck('id')->all())->toBe([$second->id])
        ->and($service->search(['subject_type' => Swk::class, 'subject_id' => $swk->id])->pluck('id')->all())->toBe([$first->id])
        ->and($service->search(['from' => '2026-12-19', 'to' => '2026-12-19'])->pluck('id')->all())->toBe([$second->id])
        ->and($service->search(['from' => '2026-12-18', 'to' => '2026-12-18'])->pluck('id')->all())->toBe([$first->id]);

    $manual = AuditLog::query()->where('user_id', $admin->id)->where('action', 'swk.updated')->count();
    expect($service->search(['user_id' => $admin->id, 'action' => 'swk.updated'])->total())->toBe($manual)
        ->and($service->actions()->all())->toContain('swk.updated', 'points.redeemed');
});

it('mencatat perubahan master data oleh pengguna login tanpa membocorkan field sensitif', function () {
    $admin = User::query()->where('role', 'admin')->firstOrFail();
    $this->actingAs($admin);

    $swk = Swk::query()->firstOrFail();
    $before = $swk->name;
    $swk->update(['name' => 'SWK Nama Baru']);

    $audit = app(AuditLogService::class);
    $log = AuditLog::query()->where('action', 'swk.updated')->latest('id')->firstOrFail();

    expect($log->user_id)->toBe($admin->id)
        ->and($log->subject_type)->toBe(Swk::class)
        ->and($log->subject_id)->toBe($swk->id)
        ->and($log->detail['changes']['name']['from'])->toBe($before)
        ->and($log->detail['changes']['name']['to'])->toBe('SWK Nama Baru');

    $device = jsDevice();
    $device->forceFill(['secret_encrypted' => 'rahasia-baru-sekali', 'rssi_last' => -41])->save();

    $deviceLog = AuditLog::query()->where('action', 'device.updated')->latest('id')->firstOrFail();
    expect($deviceLog->detail['changes'])->toHaveKey('rssi_last')
        ->and($deviceLog->detail['changes'])->not->toHaveKey('secret_encrypted')
        ->and(json_encode($deviceLog->detail))->not->toContain('rahasia-baru-sekali');

    $vendor = Vendor::query()->firstOrFail();
    app(CardService::class)->register('0A1B2C3D', 'vendor', $vendor->id);

    $cardLog = AuditLog::query()->where('action', 'card.created')->latest('id')->firstOrFail();
    expect($cardLog->detail['attributes'])->not->toHaveKey('uid')
        ->and($cardLog->detail['attributes'])->not->toHaveKey('uid_hash')
        ->and($cardLog->detail['attributes']['holder_id'])->toBe($vendor->id);
});

it('tidak mencatat perubahan tanpa pengguna login dan membatasi halaman audit', function () {
    Swk::query()->firstOrFail()->update(['name' => 'Tanpa Login']);

    expect(AuditLog::query()->where('action', 'swk.updated')->count())->toBe(0);

    $admin = User::query()->where('role', 'admin')->firstOrFail();
    $operator = User::query()->where('role', 'operator')->firstOrFail();
    $collector = User::query()->where('role', 'collector')->firstOrFail();

    expect($admin->can('viewAny', AuditLog::class))->toBeTrue()
        ->and($operator->can('viewAny', AuditLog::class))->toBeFalse()
        ->and($collector->can('viewAny', AuditLog::class))->toBeFalse();

    $ownDevice = jsDevice();
    $other = \App\Models\Device::query()->where('code', 'JS-SWK-010')->firstOrFail();
    expect($admin->can('viewLog', $ownDevice))->toBeTrue()
        ->and($operator->can('viewLog', $ownDevice))->toBeTrue()
        ->and($operator->can('viewLog', $other))->toBeFalse()
        ->and($collector->can('viewLog', $ownDevice))->toBeFalse();
});
