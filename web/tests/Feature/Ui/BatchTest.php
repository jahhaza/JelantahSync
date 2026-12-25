<?php

use App\Models\Batch;
use App\Models\Device;
use App\Models\Pickup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
});

function batchUser(string $email): User
{
    $user = User::where('email', $email)->first();
    $user->update(['email_verified_at' => now()]);

    return $user;
}

function unbatchedPickups(): array
{
    $ids = [];
    foreach (Device::query()->take(2)->get() as $device) {
        $ids[] = Pickup::create([
            'device_id' => $device->id,
            'drained_at' => now()->subMinutes(10),
            'volume_l' => 12.5,
            'confirmed_by' => 'device',
        ])->id;
    }

    return $ids;
}

it('admin melihat daftar batch dan rantai lengkap', function () {
    $admin = batchUser('admin@jelantahsync.test');
    $pickup = Pickup::create([
        'device_id' => Device::first()->id,
        'drained_at' => now()->subMinutes(5),
        'volume_l' => 10,
        'confirmed_by' => 'device',
    ]);
    $batch = Batch::create(['code' => 'TEST-BATCH', 'volume_l' => 10, 'status' => 'open']);
    $batch->pickups()->attach($pickup->id);

    actingAs($admin)->get('/batches')->assertStatus(200)->assertSee('TEST-BATCH');

    actingAs($admin)->get('/batches/'.$batch->id)
        ->assertStatus(200)
        ->assertSee('TEST-BATCH')
        ->assertSee('Rantai batch')
        ->assertSee(Device::first()->code);
});

it('admin membuat batch dari pengangkutan yang belum dibatch', function () {
    $admin = batchUser('admin@jelantahsync.test');
    unbatchedPickups();

    $before = Batch::query()->count();
    Livewire::actingAs($admin)
        ->test(\App\Livewire\Pages\BatchIndex::class)
        ->call('create')
        ->assertRedirect();

    expect(Batch::query()->count())->toBe($before + 1);
    expect(Batch::query()->latest('id')->first()->pickups()->count())->toBe(2);
});

it('operator dan collector ditolak dari batch (403)', function () {
    foreach (['operator@jelantahsync.test', 'collector@jelantahsync.test'] as $email) {
        $user = batchUser($email);
        actingAs($user)->get('/batches')->assertStatus(403);
        actingAs($user)->get('/batches/1')->assertStatus(403);
        Livewire::actingAs($user)
            ->test(\App\Livewire\Pages\BatchIndex::class)
            ->assertForbidden();
    }
});

it('halaman batch menyebut pengangkutan yang siap dibatch dan ringkasan rantainya', function () {
    $admin = batchUser('admin@jelantahsync.test');
    unbatchedPickups();
    actingAs($admin)->get('/batches')->assertSee(['Siap dibatch', '25 L', '2 pengangkutan (25 L) digabung menjadi satu batch.'])->assertDontSee('disabled="disabled"', false);

    $batch = app(\App\Services\BatchService::class)->createFromUnbatched();
    actingAs($admin)->get('/batches/'.$batch->id)->assertSeeInOrder(['Rantai batch', 'Pedagang', 'Mesin', 'Pengangkutan', 'Offtaker', 'Belum dijual', '2 pengangkutan tidak punya setoran tercatat']);
    actingAs($admin)->get('/batches')->assertSee('disabled="disabled"', false); // tidak ada lagi yang bisa dibatch
});

it('klik kedua pada Buat batch tidak membuat batch kosong', function () {
    unbatchedPickups();
    $page = Livewire::actingAs(batchUser('admin@jelantahsync.test'))->test(\App\Livewire\Pages\BatchIndex::class);

    $page->call('create')->assertHasNoErrors();
    $page->call('create')->assertHasErrors('batch')->assertSee('Semua pengangkutan sudah masuk batch');

    expect(Batch::query()->count())->toBe(1);
});
