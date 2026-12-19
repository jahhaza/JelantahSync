<?php

use App\Models\Card;
use App\Models\User;
use App\Models\Vendor;
use App\Services\CardService;
use Illuminate\Validation\ValidationException;

require_once __DIR__.'/helpers.php';

beforeEach(function () {
    $this->seed();
});

it('menormalisasi UID, menyimpan hash, dan mencegah kartu ganda', function () {
    $vendor = Vendor::query()->orderBy('code')->firstOrFail();
    $service = app(CardService::class);

    $card = $service->register('0a:1b 2c-3d', 'vendor', $vendor->id);

    expect($card->uid)->toBe('0A1B2C3D')
        ->and($card->uid_hash)->toBe(Card::hashUid('0A1B2C3D'))
        ->and($card->holder_type)->toBe('vendor')
        ->and($card->holder_id)->toBe($vendor->id)
        ->and($card->is_active)->toBeTrue();

    // Format berbeda, UID sama -> ditolak.
    expect(fn () => $service->register('0a1b2c3d', 'vendor', $vendor->id))
        ->toThrow(ValidationException::class);
});

it('menolak UID bukan hex dan pemegang kartu yang tidak ada', function () {
    $vendor = Vendor::query()->orderBy('code')->firstOrFail();
    $service = app(CardService::class);

    expect(fn () => $service->register('ZZZZ', 'vendor', $vendor->id))
        ->toThrow(ValidationException::class);

    expect(fn () => $service->register('0A1B2C3E', 'vendor', 999999))
        ->toThrow(ValidationException::class);
});

it('menonaktifkan kartu sehingga hilang dari whitelist config berikutnya', function () {
    $collector = User::query()->where('role', 'collector')->firstOrFail();
    $service = app(CardService::class);

    $card = $service->register('0F0F0F0F', 'collector', $collector->id);
    $service->deactivate($card);

    expect($card->refresh()->is_active)->toBeFalse()
        ->and(Card::query()->active()->whereKey($card->id)->exists())->toBeFalse();
});
