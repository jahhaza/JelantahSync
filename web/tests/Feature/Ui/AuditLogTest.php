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
    app(\App\Services\AuditLogService::class)->record($admin, 'device.rotated', null, ['x' => 'kunci']);
    app(\App\Services\AuditLogService::class)->record($admin, 'vendor.updated', null, ['x' => 'lapak']);

    actingAs($admin)->get('/audit-logs')
        ->assertStatus(200)
        ->assertSee('Audit Log')
        ->assertSee('device.rotated')
        ->assertSee('vendor.updated');

    $c = Livewire::actingAs($admin)->test(\App\Livewire\Pages\AuditLogIndex::class);
    expect($c->viewData('rows')->pluck('action')->all())->toBe(['vendor.updated', 'device.rotated']);

    $c->set('action', 'device.rotated');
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
