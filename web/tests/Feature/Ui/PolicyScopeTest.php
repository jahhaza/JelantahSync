<?php

use App\Models\Card;
use App\Models\Device;
use App\Models\Swk;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
});

function scopeUser(string $email): User
{
    $user = User::where('email', $email)->first();
    $user->update(['email_verified_at' => now()]);

    return $user;
}

it('operator hanya melihat mesin dan pedagang pada SWK miliknya', function () {
    $op = scopeUser('operator@jelantahsync.test');
    $own = Device::query()->visibleTo($op)->firstOrFail();
    $other = Device::whereNotIn('swk_id', $op->swks->pluck('id'))->firstOrFail();
    $ownVendor = Vendor::whereIn('swk_id', $op->swks->pluck('id'))->firstOrFail();

    actingAs($op)->get('/devices')->assertStatus(200)->assertSee($own->code)->assertDontSee($other->code);
    actingAs($op)->get('/vendors')->assertStatus(200)->assertSee($ownVendor->code);
});

it('collector ditolak 403 dari master data dan tercatat di audit log', function () {
    $collector = scopeUser('collector@jelantahsync.test');

    foreach (['/swk', '/devices', '/vendors', '/cards'] as $path) {
        actingAs($collector)->get($path)->assertStatus(403);
    }

    expect(\App\Models\AuditLog::where('action', 'access.denied')->where('user_id', $collector->id)->count())->toBe(4);
});

it('operator tidak bisa menghapus master data milik SWK-nya sendiri', function () {
    $op = scopeUser('operator@jelantahsync.test');
    $device = Device::query()->visibleTo($op)->firstOrFail();
    $vendor = Vendor::whereIn('swk_id', $op->swks->pluck('id'))->firstOrFail();

    \Livewire\Livewire::actingAs($op)
        ->test(\App\Livewire\Pages\DeviceIndex::class)
        ->call('destroy', $device->id)
        ->assertForbidden();

    \Livewire\Livewire::actingAs($op)
        ->test(\App\Livewire\Pages\VendorIndex::class)
        ->call('destroy', $vendor->id)
        ->assertForbidden();

    expect(Device::find($device->id))->not->toBeNull();
    expect(Vendor::find($vendor->id))->not->toBeNull();
});

it('admin tetap bisa melihat semua master data', function () {
    $admin = scopeUser('admin@jelantahsync.test');

    actingAs($admin)->get('/swk')->assertStatus(200)->assertSee(Swk::firstOrFail()->code);
    actingAs($admin)->get('/devices')->assertStatus(200)->assertSee(Device::firstOrFail()->code);
    actingAs($admin)->get('/cards')->assertStatus(200)->assertSee(Card::firstOrFail()->uid);
});

it('menu navigasi disembunyikan sesuai peran', function () {
    $admin = scopeUser('admin@jelantahsync.test');
    $collector = scopeUser('collector@jelantahsync.test');

    actingAs($admin)->get('/dashboard')
        ->assertSee('Anomali')
        ->assertSee('Batch')
        ->assertSee('Metrik SWK')
        ->assertSee('Rekomendasi Kebijakan');

    actingAs($collector)->get('/dashboard')
        ->assertSee('Rencana Angkut')
        ->assertDontSee('Anomali')
        ->assertDontSee('Batch')
        ->assertDontSee('Metrik SWK');
});

it('operator dapat mendaftar dan mengubah pedagang serta kartu pada SWK miliknya', function () {
    $op = scopeUser('operator@jelantahsync.test');
    $ownSwk = $op->swks->firstOrFail();
    $otherSwk = Swk::whereNotIn('id', $op->swks->pluck('id'))->firstOrFail();

    actingAs($op)->get('/dashboard')->assertSee('Pedagang')->assertSee('Kartu');
    actingAs($op)->get('/vendors/create')->assertStatus(200);
    actingAs($op)->get('/cards/create')->assertStatus(200);

    \Livewire\Livewire::actingAs($op)
        ->test(\App\Livewire\Pages\VendorForm::class)
        ->set('swk_id', (string) $ownSwk->id)
        ->set('code', 'V-OP-001')
        ->call('save')
        ->assertHasNoErrors();
    expect(Vendor::where('code', 'V-OP-001')->where('swk_id', $ownSwk->id)->exists())->toBeTrue();

    \Livewire\Livewire::actingAs($op)
        ->test(\App\Livewire\Pages\VendorForm::class)
        ->set('swk_id', (string) $otherSwk->id)
        ->set('code', 'V-OP-002')
        ->call('save')
        ->assertHasErrors('swk_id');

    $vendor = Vendor::where('code', 'V-OP-001')->firstOrFail();
    \Livewire\Livewire::actingAs($op)
        ->test(\App\Livewire\Pages\CardForm::class)
        ->set('vendor_id', (string) $vendor->id)
        ->set('uid', '04A1ABCD')
        ->call('save')
        ->assertHasNoErrors();
    expect(Card::where('uid', '04A1ABCD')->exists())->toBeTrue();

    $otherVendor = Vendor::where('swk_id', $otherSwk->id)->firstOrFail();
    \Livewire\Livewire::actingAs($op)
        ->test(\App\Livewire\Pages\CardForm::class)
        ->set('vendor_id', (string) $otherVendor->id)
        ->set('uid', '04A1DCBA')
        ->call('save')
        ->assertHasErrors('vendor_id');
});

it('operator hanya melihat kartu pedagang SWK miliknya di /cards', function () {
    $op = scopeUser('operator@jelantahsync.test');
    $own = Card::where('holder_type', 'vendor')->whereIn('holder_id', Vendor::whereIn('swk_id', $op->swks->pluck('id'))->select('id'))->first();
    if ($own === null) {
        $vendor = Vendor::whereIn('swk_id', $op->swks->pluck('id'))->firstOrFail();
        $own = Card::create(['uid' => '04A1EE01', 'uid_hash' => \App\Models\Card::hashUid('04A1EE01'), 'holder_type' => 'vendor', 'holder_id' => $vendor->id, 'is_active' => true]);
    }
    $other = Card::where('holder_type', 'vendor')->whereNotIn('holder_id', Vendor::whereIn('swk_id', $op->swks->pluck('id'))->select('id'))->first();

    actingAs($op)->get('/cards')->assertStatus(200)->assertSee($own->uid);
    if ($other) {
        actingAs($op)->get('/cards')->assertDontSee($other->uid);
    }
    actingAs($op)->get('/cards/'.$own->id.'/edit')->assertStatus(200);
});
