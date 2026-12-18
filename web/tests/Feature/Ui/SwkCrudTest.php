<?php

use App\Models\Swk;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
});

it('admin melihat daftar SWK', function () {
    $user = User::where('email', 'admin@jelantahsync.test')->first();
    $user->update(['email_verified_at' => now()]);
    actingAs($user)->get('/swk')
        ->assertStatus(200)
        ->assertSee('Daftar SWK');
});

it('operator hanya melihat SWK miliknya', function () {
    $op = User::where('email', 'operator@jelantahsync.test')->first();
    $op->update(['email_verified_at' => now()]);
    $response = actingAs($op)->get('/swk')->assertStatus(200);
    foreach ($op->swks as $swk) {
        $response->assertSee($swk->code);
    }
    $other = Swk::whereNotIn('id', $op->swks->pluck('id'))->first();
    $response->assertDontSee($other->code);
});

it('admin membuat SWK dengan koordinat', function () {
    $user = User::where('email', 'admin@jelantahsync.test')->first();
    $user->update(['email_verified_at' => now()]);
    Livewire::actingAs($user)
        ->test(\App\Livewire\Pages\SwkForm::class)
        ->set('code', 'TEST-01')
        ->set('name', 'SWK Tes')
        ->set('address', 'Jl. Tes')
        ->set('district', 'Tes')
        ->set('active_stalls', 5)
        ->set('open_hours', '08:00-20:00')
        ->set('signal_quality', 'good')
        ->set('data_source', 'physical')
        ->set('is_active', true)
        ->set('lat', -7.3)
        ->set('lng', 112.7)
        ->call('save');

    $swk = Swk::where('code', 'TEST-01')->first();
    expect($swk->name)->toBe('SWK Tes');
    expect(DB::table('swk')->where('id', $swk->id)->value('location'))->not->toBeNull();
});

it('operator tidak dapat buka halaman buat SWK', function () {
    $op = User::where('email', 'operator@jelantahsync.test')->first();
    $op->update(['email_verified_at' => now()]);
    actingAs($op)->get('/swk/create')->assertStatus(403);
});

it('admin mengubah SWK', function () {
    $user = User::where('email', 'admin@jelantahsync.test')->first();
    $user->update(['email_verified_at' => now()]);
    $swk = \App\Models\Swk::first();
    Livewire::actingAs($user)
        ->test(\App\Livewire\Pages\SwkForm::class, ['swk' => $swk])
        ->set('name', 'Nama Diubah')
        ->call('save');
    expect($swk->fresh()->name)->toBe('Nama Diubah');
});
