<?php

use App\Models\User;
use Livewire\Volt\Volt;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response
        ->assertOk()
        ->assertSeeVolt('pages.auth.login')
        ->assertSee(['Tampilkan kata sandi', 'Sembunyikan kata sandi']);
});

test('users can authenticate using the login screen', function (string $role) {
    $user = User::factory()->create(['role' => $role]);

    $component = Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'password');

    $component->call('login');

    $component
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
})->with(['admin', 'operator', 'collector']);

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $component = Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'wrong-password');

    $component->call('login');

    $component
        ->assertHasErrors()
        ->assertNoRedirect();

    $this->assertGuest();
});

test('navigation menu can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $response = $this->get('/dashboard');

    $response
        ->assertOk()
        ->assertSeeVolt('layout.navigation');
});

test('users can logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    $component = Volt::test('layout.navigation');

    $component->call('logout');

    $component
        ->assertHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
});

test('halaman masuk berbahasa Indonesia dan memakai logo tanpa metadata', function () {
    $this->get('/login')
        ->assertSee('Lacak jelantah, dari mesin sampai pembeli.')
        ->assertSee('Kata sandi')
        ->assertSee('href="/logo/simbol.svg"', false)
        ->assertSee('mask="url(#gelombang-tamu)"', false)
        ->assertSee('novalidate', false);

    Volt::test('pages.auth.login')->call('login')
        ->assertSee('Email wajib diisi.')->assertSee('Kata sandi wajib diisi.');

    foreach (['lengkap', 'lengkap-gelap', 'simbol'] as $versi) {
        expect(file_get_contents(public_path("logo/$versi.svg")))->toStartWith('<svg')->not->toMatch('/metadata|c2pa|<rect/');
    }
});
