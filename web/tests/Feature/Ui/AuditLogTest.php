<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
});

function p1User(string $email): User
{
    $user = User::where('email', $email)->first();
    $user->update(['email_verified_at' => now()]);

    return $user;
}

it('admin melihat audit log dan bisa memfilter pengguna/aksi/teks/tanggal', function () {
    $admin = p1User('admin@jelantahsync.test');
    app(\App\Services\AuditLogService::class)->record($admin, 'device.rotated', null, ['device_code' => 'kunci']);
    app(\App\Services\AuditLogService::class)->record($admin, 'vendor.updated', null, ['changes' => ['stall_no' => ['from' => 'A-01', 'to' => null]]]);

    actingAs($admin)->get('/audit-logs')
        ->assertStatus(200)
        ->assertSee('Audit Log')
        ->assertSee(['device.rotated', 'Kode mesin: kunci']) // tanpa label: kodenya tetap tampil
        ->assertSee(['Pedagang diubah', 'No. lapak: A-01 menjadi kosong']);

    $c = Livewire::actingAs($admin)->test(\App\Livewire\Pages\AuditLogIndex::class);
    expect($c->viewData('rows')->pluck('action')->all())->toBe(['vendor.updated', 'device.rotated']);

    $c->set('action', 'device.rotated');
    expect($c->viewData('filters')['action'])->toBe(['' => 'Semua (2)', 'vendor.updated' => 'Pedagang diubah (1)', 'device.rotated' => 'device.rotated (1)']);
    expect($c->viewData('rows')->pluck('action')->all())->toBe(['device.rotated']);

    $c->set('search', 'kunci');
    expect($c->viewData('rows')->pluck('action')->all())->toBe(['device.rotated']);

    $c->set('to', now()->subDays(10)->toDateString());
    expect($c->viewData('rows')->total())->toBe(0);
});

it('operator dan collector ditolak 403 dari audit log dan tercatat', function () {
    $collector = p1User('collector@jelantahsync.test');

    actingAs(p1User('operator@jelantahsync.test'))->get('/audit-logs')->assertStatus(403);
    actingAs($collector)->get('/audit-logs')->assertStatus(403);

    expect(AuditLog::where('action', 'access.denied')->where('user_id', $collector->id)->count())->toBe(1);
});
