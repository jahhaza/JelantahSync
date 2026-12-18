<?php

use App\Models\Card;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
});

function adminUser(): User
{
    $user = User::where('email', 'admin@jelantahsync.test')->first();
    $user->update(['email_verified_at' => now()]);
    return $user;
}

it('mengnormalisasi UID dan menyimpan kartu', function () {
    $vendor = \App\Models\Vendor::first();
    Livewire::actingAs(adminUser())
        ->test(\App\Livewire\Pages\CardForm::class)
        ->set('uid', '04a1 9999')
        ->set('vendor_id', $vendor->id)
        ->set('is_active', true)
        ->call('save');

    expect(Card::where('uid', '04A19999')->exists())->toBe(true);
    expect(Card::where('uid', '04A19999')->value('uid_hash'))->toBe('sha256:'.hash('sha256', '04A19999'));
});

it('menolak UID bukan heksadesimal', function () {
    $vendor = \App\Models\Vendor::first();
    Livewire::actingAs(adminUser())
        ->test(\App\Livewire\Pages\CardForm::class)
        ->set('uid', 'GHI')
        ->set('vendor_id', $vendor->id)
        ->set('is_active', true)
        ->call('save')
        ->assertHasErrors('uid');
});

it('menolak UID duplikat (sudah ada di seeder)', function () {
    $vendor = \App\Models\Vendor::first();
    Livewire::actingAs(adminUser())
        ->test(\App\Livewire\Pages\CardForm::class)
        ->set('uid', '04A10001')
        ->set('vendor_id', $vendor->id)
        ->set('is_active', true)
        ->call('save')
        ->assertHasErrors('uid');
});
