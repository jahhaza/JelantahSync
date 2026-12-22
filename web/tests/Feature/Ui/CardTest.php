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

// Review PR #1 F7: UID ganda dengan format lain ditolak sebagai validasi, bukan error 500.
it('menolak UID yang sudah terdaftar walau ditulis dengan format lain', function () {
    $vendor = \App\Models\Vendor::first();
    Livewire::actingAs(adminUser())
        ->test(\App\Livewire\Pages\CardForm::class)
        ->set('uid', '04:a1:00:01') // seeder: 04A10001
        ->set('vendor_id', $vendor->id)
        ->call('save')
        ->assertHasErrors(['uid']);
});

// Review PR #1 F9: admin bisa mendaftarkan kartu collector; operator tidak.
it('admin mendaftarkan kartu collector', function () {
    $collector = User::where('role', 'collector')->firstOrFail();
    Livewire::actingAs(adminUser())
        ->test(\App\Livewire\Pages\CardForm::class)
        ->set('uid', '04CC0001')
        ->set('holder_type', 'collector')
        ->set('collector_id', $collector->id)
        ->call('save')
        ->assertHasNoErrors();

    expect(Card::where('uid', '04CC0001')->first())
        ->holder_type->toBe('collector')
        ->holder_id->toBe($collector->id);
});

it('operator tidak bisa mendaftarkan kartu collector', function () {
    $operator = User::where('role', 'operator')->firstOrFail();
    $operator->update(['email_verified_at' => now()]);
    Livewire::actingAs($operator)
        ->test(\App\Livewire\Pages\CardForm::class)
        ->set('uid', '04CC0002')
        ->set('holder_type', 'collector')
        ->set('collector_id', User::where('role', 'collector')->value('id'))
        ->call('save')
        ->assertHasErrors(['holder_type']);

    expect(Card::where('uid', '04CC0002')->exists())->toBeFalse();
});
