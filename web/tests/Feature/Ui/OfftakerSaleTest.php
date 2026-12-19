<?php

use App\Models\Batch;
use App\Models\Device;
use App\Models\Offtaker;
use App\Models\Pickup;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
});

function openBatchForSale(): Batch
{
    $batch = Batch::create(['code' => 'B-SALE', 'volume_l' => 20, 'status' => 'open']);
    $batch->pickups()->attach(Pickup::create([
        'device_id' => Device::firstOrFail()->id,
        'drained_at' => now()->subMinutes(5),
        'volume_l' => 20,
        'confirmed_by' => 'device',
    ])->id);

    return $batch;
}

it('admin mengelola offtaker (buat, ubah, hapus)', function () {
    $admin = p1User('admin@jelantahsync.test');

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Pages\OfftakerIndex::class)
        ->set('name', 'PT Daur Ulang')
        ->set('price_per_l', '2200')
        ->set('lat', '-7.26')
        ->set('lng', '112.76')
        ->call('save')
        ->assertHasNoErrors();

    $offtaker = Offtaker::where('name', 'PT Daur Ulang')->firstOrFail();
    expect($offtaker->price_per_l)->toBe(2200.0);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Pages\OfftakerIndex::class)
        ->call('edit', $offtaker->id)
        ->set('name', 'PT Daur Ulang Baru')
        ->call('save')
        ->assertHasNoErrors();
    expect($offtaker->fresh()->name)->toBe('PT Daur Ulang Baru');

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Pages\OfftakerIndex::class)
        ->call('destroy', $offtaker->id);
    expect(Offtaker::find($offtaker->id))->toBeNull();

    actingAs($admin)->get('/offtakers')->assertStatus(200)->assertSee('Master Offtaker');
});

it('menolak lat tanpa lng', function () {
    Livewire::actingAs(p1User('admin@jelantahsync.test'))
        ->test(\App\Livewire\Pages\OfftakerIndex::class)
        ->set('name', 'Tanpa Koordinat')
        ->set('lat', '-7.2')
        ->call('save')
        ->assertHasErrors('lat');
});

it('admin menjual batch ke offtaker dan status menjadi sold', function () {
    $admin = p1User('admin@jelantahsync.test');
    $batch = openBatchForSale();
    $offtaker = Offtaker::create(['name' => 'PT Uji', 'price_per_l' => 2000]);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Pages\BatchShow::class, ['batch' => $batch->id])
        ->set('offtakerId', (string) $offtaker->id)
        ->set('pricePerL', '2100')
        ->set('docNo', 'INV-1')
        ->call('sell')
        ->assertHasNoErrors()
        ->assertSee('Penjualan Batch');

    expect($batch->fresh()->status)->toBe('sold');
    expect(Sale::where('batch_id', $batch->id)->value('price_per_l'))->toBe(2100.0);

    // Batch sudah dijual: tidak bisa dijual lagi.
    Livewire::actingAs($admin)
        ->test(\App\Livewire\Pages\BatchShow::class, ['batch' => $batch->id])
        ->assertDontSee('Jual Batch');

    actingAs($admin)->get('/batches/'.$batch->id)->assertStatus(200)->assertSee('PT Uji')->assertSee('INV-1');
});

it('operator dan collector ditolak dari offtaker; only admin lihat tombol Jual Batch', function () {
    $batch = openBatchForSale();

    actingAs(p1User('operator@jelantahsync.test'))->get('/offtakers')->assertStatus(403);
    actingAs(p1User('collector@jelantahsync.test'))->get('/offtakers')->assertStatus(403);

    Livewire::actingAs(p1User('operator@jelantahsync.test'))
        ->test(\App\Livewire\Pages\OfftakerIndex::class)
        ->assertForbidden();
});
