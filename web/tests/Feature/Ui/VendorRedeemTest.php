<?php

use App\Models\PointsLedger;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
});

it('operator menukar poin pedagang SWK miliknya dan saldo berkurang', function () {
    $op = p1User('operator@jelantahsync.test');
    $vendor = Vendor::whereIn('swk_id', $op->swks->pluck('id'))->firstOrFail();
    PointsLedger::create(['vendor_id' => $vendor->id, 'delta' => 100, 'reason' => 'deposit', 'ref' => 'D1']);

    actingAs($op)->get('/vendors/'.$vendor->id)->assertStatus(200)->assertSee('Tukar poin')->assertSee('Saldo poin');

    Livewire::actingAs($op)
        ->test(\App\Livewire\Pages\VendorShow::class, ['vendor' => $vendor->id])
        ->set('points', 40)
        ->set('ref', 'RDM-001')
        ->call('redeem')
        ->assertHasNoErrors()
        ->assertSee('60');

    expect(PointsLedger::where('vendor_id', $vendor->id)->where('reason', 'redemption')->where('ref', 'RDM-001')->exists())->toBeTrue();
});

it('menolak penukaran melebihi saldo', function () {
    $admin = p1User('admin@jelantahsync.test');
    $vendor = Vendor::firstOrFail();

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Pages\VendorShow::class, ['vendor' => $vendor->id])
        ->set('points', 5)
        ->set('ref', 'RDM-002')
        ->call('redeem')
        ->assertHasErrors('points');
});

it('operator tidak bisa tukar poin pedagang SWK lain; collector 403', function () {
    $op = p1User('operator@jelantahsync.test');
    $other = Vendor::whereNotIn('swk_id', $op->swks->pluck('id'))->firstOrFail();

    actingAs($op)->get('/vendors/'.$other->id)->assertStatus(404);
    actingAs(p1User('collector@jelantahsync.test'))->get('/vendors/'.Vendor::firstOrFail()->id)->assertStatus(403);
});

it('halaman daftar dan form pedagang dirender (view vendors/) untuk admin', function () {
    $admin = p1User('admin@jelantahsync.test');
    $vendor = Vendor::firstOrFail();

    actingAs($admin)->get('/vendors')->assertStatus(200)->assertSee($vendor->code);
    actingAs($admin)->get('/vendors/create')->assertStatus(200);
    actingAs($admin)->get('/vendors/'.$vendor->id.'/edit')->assertStatus(200);
});
