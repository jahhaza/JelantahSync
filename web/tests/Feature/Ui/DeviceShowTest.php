<?php

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\{actingAs, get};

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
});

it('menampilkan detail mesin dengan chart dan badge sumber', function () {
    $user = User::where('email', 'admin@jelantahsync.test')->first();
    $user->update(['email_verified_at' => now()]);
    $device = Device::first();
    actingAs($user)->get('/devices/' . $device->id)
        ->assertStatus(200)
        ->assertSee($device->code)
        ->assertSee('SIMULASI')
        ->assertSee('Level Tangki 7 Hari');
});

it('tab kalibrasi menampilkan pesan menunggu integrasi dan aksi nonaktif', function () {
    $user = User::where('email', 'admin@jelantahsync.test')->first();
    $user->update(['email_verified_at' => now()]);
    $device = Device::first();
    Livewire::actingAs($user)
        ->test(\App\Livewire\Pages\DeviceShow::class, ['device' => $device->id])
        ->call('setTab', 'kalibrasi')
        ->assertSee('Menunggu integrasi perangkat fisik')
        ->assertSee('disabled');
});

it('tab perintah menampilkan pesan menunggu integrasi dan aksi nonaktif', function () {
    $user = User::where('email', 'admin@jelantahsync.test')->first();
    $user->update(['email_verified_at' => now()]);
    $device = Device::first();
    Livewire::actingAs($user)
        ->test(\App\Livewire\Pages\DeviceShow::class, ['device' => $device->id])
        ->call('setTab', 'perintah')
        ->assertSee('Menunggu integrasi perangkat fisik')
        ->assertSee('disabled');
});

// Review PR #1 F8: badge empat sumber (PRD FR-26).
it('memberi badge sesuai sumber data', function () {
    $user = User::where('email', 'admin@jelantahsync.test')->first();
    $user->update(['email_verified_at' => now()]);
    $device = Device::first();

    foreach (['simulator' => 'SIMULASI', 'wokwi' => 'WOKWI', 'physical' => 'FISIK', 'vendor' => 'VENDOR'] as $source => $badge) {
        $device->update(['source' => $source]);
        Livewire::actingAs($user)
            ->test(\App\Livewire\Pages\DeviceShow::class, ['device' => $device->id])
            ->assertSee($badge);
    }
});
