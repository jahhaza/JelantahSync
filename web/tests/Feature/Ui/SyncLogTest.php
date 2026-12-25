<?php

use App\Models\Device;
use App\Models\DeviceEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
});

it('admin melihat log sync per mesin dengan ringkasan dan event', function () {
    $admin = p1User('admin@jelantahsync.test');
    $device = Device::firstOrFail();
    DeviceEvent::create([
        'device_id' => $device->id,
        'seq' => 7,
        'type' => 'deposit',
        'device_ts' => now()->subMinute(),
        'received_at' => now(),
        'ingest_status' => 'rejected',
        'payload' => ['x' => 1],
        'source' => 'device',
    ]);

    $response = actingAs($admin)->get('/devices/'.$device->id.'/sync-log')
        ->assertStatus(200)
        ->assertSee('Log Sync')
        ->assertSee('Sync terakhir')
        ->assertSee(['Ditolak', 'Ditolak (1)', 'Data tidak sah'])
        ->assertDontSee('INVALID_EVENT');
});

it('operator hanya bisa lihat log mesin SWK miliknya; collector 403', function () {
    $op = p1User('operator@jelantahsync.test');
    $own = Device::query()->visibleTo($op)->firstOrFail();
    $other = Device::whereNotIn('swk_id', $op->swks->pluck('id'))->firstOrFail();

    actingAs($op)->get('/devices/'.$own->id.'/sync-log')->assertStatus(200);
    actingAs($op)->get('/devices/'.$other->id.'/sync-log')->assertStatus(404);
    actingAs(p1User('collector@jelantahsync.test'))->get('/devices/'.$own->id.'/sync-log')->assertStatus(403);

    actingAs($op)->get('/devices/'.$own->id)->assertStatus(200)->assertSee('Log Sync');
});
