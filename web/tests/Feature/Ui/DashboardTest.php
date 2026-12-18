<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\{actingAs, get};

uses(RefreshDatabase::class);

function verifiedUser(string $email): User
{
    $user = User::where('email', $email)->first();
    $user->update(['email_verified_at' => now()]);
    return $user;
}

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
});

it('mengarahkan guest ke halaman login', function () {
    get('/dashboard')->assertRedirect(route('login'));
});

it('menampilkan peta dashboard untuk admin', function () {
    actingAs(verifiedUser('admin@jelantahsync.test'))->get('/dashboard')
        ->assertStatus(200)
        ->assertSee('Ringkasan SWK')
        ->assertSee('leaflet');
});

it('menampilkan placeholder dashboard untuk collector', function () {
    actingAs(verifiedUser('collector@jelantahsync.test'))->get('/dashboard')
        ->assertStatus(200)
        ->assertSee('Rencana Angkut belum tersedia')
        ->assertDontSee('Ringkasan SWK');
});

it('menu disembunyikan untuk collector', function () {
    actingAs(verifiedUser('collector@jelantahsync.test'))->get('/dashboard')
        ->assertDontSee('SWK')
        ->assertDontSee('Mesin')
        ->assertDontSee('Pedagang')
        ->assertDontSee('Kartu');
});

it('menu ditampilkan untuk admin', function () {
    actingAs(verifiedUser('admin@jelantahsync.test'))->get('/dashboard')
        ->assertSee('SWK')
        ->assertSee('Mesin')
        ->assertSee('Pedagang')
        ->assertSee('Kartu');
});

it('filter simulasi dapat diubah melalui Livewire', function () {
    Livewire::actingAs(verifiedUser('admin@jelantahsync.test'))
        ->test(\App\Livewire\Pages\Dashboard::class)
        ->assertSet('includeSimulation', true)
        ->set('includeSimulation', false)
        ->assertSet('includeSimulation', false);
});
