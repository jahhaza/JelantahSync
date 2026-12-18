<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\{actingAs, get};

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
});

it('menampilkan detail mesin dengan chart dan badge sumber', function () {
    $user = User::where('email', 'admin@jelantahsync.test')->first();
    $user->update(['email_verified_at' => now()]);
    $device = \App\Models\Device::first();
    actingAs($user)->get('/devices/' . $device->id)
        ->assertStatus(200)
        ->assertSee($device->code)
        ->assertSee('Simulasi')
        ->assertSee('Level Tangki 7 Hari');
});
