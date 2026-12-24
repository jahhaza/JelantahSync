<?php

use App\Livewire\Pages\AuditLogIndex;
use App\Livewire\Pages\DeviceForm;
use App\Livewire\Pages\OfftakerIndex;
use App\Livewire\Pages\SwkForm;
use App\Livewire\Pages\SyncLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    $this->admin = User::firstWhere('role', 'admin');
    $this->admin->update(['email_verified_at' => now()]);
});

it('alamat dengan ID bukan angka menjawab 404', function () {
    foreach (['devices/abc', 'devices/99999999999999999999', 'devices/abc/sync-log', 'devices/abc/edit', 'swk/abc/edit', 'vendors/abc', 'cards/abc/edit', 'routes/abc', 'batches/abc'] as $url) {
        actingAs($this->admin)->get('/'.$url)->assertNotFound();
    }
    actingAs($this->admin)->get('/devices/'.\App\Models\Device::value('id'))->assertOk()->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('unduhan CSV dengan filter tidak sah menjawab 422, filter sah tetap jalan', function () {
    foreach (['deposits?from=ngawur', 'deposits?from[]=1', 'anomalies?status[]=x', 'anomalies?to=ngawur', 'monthly-report?month=ngawur', 'monthly-report?month=2026-13'] as $url) {
        actingAs($this->admin)->get('/exports/'.$url)->assertStatus(422)->assertSee('Filter unduhan tidak bisa dibaca');
    }
    actingAs($this->admin)->get('/exports/monthly-report?month=2026-12')->assertOk();
    actingAs($this->admin)->get('/exports/anomalies?status=terbuka&code=&severity=')->assertOk();
});

it('form menolak nilai yang tidak muat di kolom atau merusak hitungan', function () {
    Livewire::actingAs($this->admin)->test(DeviceForm::class)->set(['swk_id' => 'abc', 'code' => 'X-1', 'tank_capacity_l' => 1e12, 'tank_height_cm' => 0])->call('save')->assertHasErrors(['swk_id', 'tank_capacity_l', 'tank_height_cm']);
    Livewire::actingAs($this->admin)->test(SwkForm::class)->set(['code' => 'X', 'name' => 'X', 'lat' => -7, 'lng' => 112, 'active_stalls' => '99999999999', 'open_hours' => 'ngawur', 'address' => str_repeat('a', 300)])->call('save')->assertHasErrors(['active_stalls', 'open_hours', 'address'])->assertSee('Format jam buka tidak benar');
    Livewire::actingAs($this->admin)->test(OfftakerIndex::class)->call('create')->set(['name' => 'X', 'price_per_l' => '1e15'])->call('save')->assertHasErrors('price_per_l');
});

it('rentang tanggal yang tidak terbaca diabaikan di Audit Log dan Log Sync', function () {
    Livewire::actingAs($this->admin)->test(AuditLogIndex::class)->set('from', 'ngawur')->set('to', '2026-99-99')->assertOk();
    Livewire::actingAs($this->admin)->test(SyncLog::class, ['device' => \App\Models\Device::value('id')])->set('from', 'ngawur')->assertOk();
});
