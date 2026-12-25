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
        ->assertSee('Isi tangki 7 hari terakhir');
});

it('grafik 7 hari memakai rata-rata per hari WIB dan menandai hari tanpa data', function () {
    $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-24T03:00:00Z'));
    $user = User::where('email', 'admin@jelantahsync.test')->first();
    $device = Device::first();
    \App\Models\Telemetry::where('device_id', $device->id)->delete();
    // 23 Des 18.00 UTC sudah 24 Des di WIB.
    foreach ([['2026-12-23T18:00:00Z', 40], ['2026-12-24T01:00:00Z', 60], ['2026-12-17T10:00:00Z', 90]] as [$ts, $pct]) {
        \App\Models\Telemetry::create(['device_id' => $device->id, 'device_ts' => $ts, 'level_cm' => 1, 'level_pct' => $pct]);
    }

    Livewire::actingAs($user)->test(\App\Livewire\Pages\DeviceShow::class, ['device' => $device->id])
        ->assertViewHas('days', fn ($d) => count($d) === 7 && $d[0] === ['18 Des', null] && $d[6][0] === '24 Des' && (float) $d[6][1] === 50.0);
});

it('tab kalibrasi menampilkan pesan menunggu integrasi dan aksi nonaktif', function () {
    $user = User::where('email', 'admin@jelantahsync.test')->first();
    $user->update(['email_verified_at' => now()]);
    $device = Device::first();
    Livewire::actingAs($user)
        ->test(\App\Livewire\Pages\DeviceShow::class, ['device' => $device->id])
        ->set('activeTab', 'kalibrasi')
        ->assertSee('Menunggu integrasi perangkat fisik')
        ->assertSee('disabled');
});

it('tab perintah menampilkan pesan menunggu integrasi dan aksi nonaktif', function () {
    $user = User::where('email', 'admin@jelantahsync.test')->first();
    $user->update(['email_verified_at' => now()]);
    $device = Device::first();
    Livewire::actingAs($user)
        ->test(\App\Livewire\Pages\DeviceShow::class, ['device' => $device->id])
        ->set('activeTab', 'perintah')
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
