<?php

use App\Models\Device;
use App\Models\Swk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
});

function keyUser(string $email): User
{
    $user = User::where('email', $email)->first();
    $user->update(['email_verified_at' => now()]);

    return $user;
}

it('kunci perangkat tampil SEKALI setelah dibuat lalu hilang setelah reload', function () {
    $admin = keyUser('admin@jelantahsync.test');
    $swk = Swk::firstOrFail();

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Pages\DeviceForm::class)
        ->set('swk_id', (string) $swk->id)
        ->set('code', 'JS-TEST-KEY')
        ->set('source', 'physical')
        ->set('protocol', 'esp-node-v1')
        ->set('tank_capacity_l', 40)
        ->set('tank_height_cm', 60)
        ->set('status', 'active')
        ->call('save')
        ->assertRedirect();

    $device = Device::where('code', 'JS-TEST-KEY')->firstOrFail();
    $secret = app(\App\Services\DeviceKeyService::class)->current($device);
    expect($secret)->not->toBe('');

    // Pertama kali buka detail: kunci tampil (flash dari sesi).
    $first = actingAs($admin)->get('/devices/'.$device->id)
        ->assertStatus(200)
        ->assertSee('Kunci perangkat (hanya ditampilkan sekali)')
        ->assertSee($secret);

    // Reload: kunci tidak tampil lagi.
    actingAs($admin)->get('/devices/'.$device->id)
        ->assertStatus(200)
        ->assertDontSee('Kunci perangkat (hanya ditampilkan sekali)')
        ->assertDontSee($secret);
});

it('rotasi kunci menampilkan kunci baru sekali', function () {
    $admin = keyUser('admin@jelantahsync.test');
    $device = Device::firstOrFail();
    $old = app(\App\Services\DeviceKeyService::class)->current($device);

    $component = Livewire::actingAs($admin)
        ->test(\App\Livewire\Pages\DeviceShow::class, ['device' => $device->id])
        ->call('rotateKey');

    $new = app(\App\Services\DeviceKeyService::class)->current($device->fresh());
    expect($new)->not->toBe($old);
    $component->assertSee($new)->assertSee('Kunci perangkat (hanya ditampilkan sekali)');

    // Setelah reload: tidak tampil.
    actingAs($admin)->get('/devices/'.$device->id)
        ->assertStatus(200)
        ->assertDontSee($new)
        ->assertDontSee('Kunci perangkat (hanya ditampilkan sekali)');
});

it('operator tidak boleh rotasi kunci mesin', function () {
    $op = keyUser('operator@jelantahsync.test');
    $device = Device::query()->visibleTo($op)->firstOrFail();

    Livewire::actingAs($op)
        ->test(\App\Livewire\Pages\DeviceShow::class, ['device' => $device->id])
        ->call('rotateKey')
        ->assertForbidden();
});

it('operator tidak boleh membuka mesin SWK lain', function () {
    $op = keyUser('operator@jelantahsync.test');
    $other = Device::whereNotIn('swk_id', $op->swks->pluck('id'))->firstOrFail();

    actingAs($op)->get('/devices/'.$other->id)->assertStatus(404);
});
