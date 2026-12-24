<?php

use App\Models\Anomaly;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
});

function anomalyUser(string $email): User
{
    $user = User::where('email', $email)->first();
    $user->update(['email_verified_at' => now()]);

    return $user;
}

function anomalyFor(User $user, string $code = 'DEPOSIT_OUTLIER'): Anomaly
{
    $device = Device::query()->visibleTo($user)->firstOrFail();

    return Anomaly::create([
        'code' => $code,
        'severity' => 'medium',
        'device_id' => $device->id,
        'detail' => ['uji' => true],
        'status' => 'terbuka',
    ]);
}

it('menampilkan daftar anomali untuk admin', function () {
    $admin = anomalyUser('admin@jelantahsync.test');
    anomalyFor($admin);

    actingAs($admin)->get('/anomalies')
        ->assertStatus(200)
        ->assertSee('Daftar Anomali')
        ->assertSee('DEPOSIT_OUTLIER');
});

it('operator hanya melihat anomali pada SWK miliknya', function () {
    $op = anomalyUser('operator@jelantahsync.test');
    $own = anomalyFor($op, 'SEQ_GAP');

    $other = Device::whereNotIn('swk_id', $op->swks->pluck('id'))->firstOrFail();
    Anomaly::create([
        'code' => 'DEVICE_OFFLINE', 'severity' => 'low', 'device_id' => $other->id, 'status' => 'terbuka',
    ]);

    actingAs($op)->get('/anomalies')
        ->assertStatus(200)
        ->assertSee('SEQ_GAP')
        ->assertDontSee('DEVICE_OFFLINE');

    expect($own->fresh()->status)->toBe('terbuka');
});

it('collector ditolak dari halaman anomali (403 tercatat)', function () {
    $collector = anomalyUser('collector@jelantahsync.test');

    actingAs($collector)->get('/anomalies')->assertStatus(403);

    expect(\App\Models\AuditLog::where('action', 'access.denied')->where('user_id', $collector->id)->count())->toBe(1);
});

it('admin mengubah status anomali dan menyimpan catatan', function () {
    $admin = anomalyUser('admin@jelantahsync.test');
    $anomaly = anomalyFor($admin);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Pages\AnomalyIndex::class)
        ->call('edit', $anomaly->id)
        ->set('newStatus', 'selesai')
        ->set('notes', 'Sudah diperiksa petugas.')
        ->call('save')
        ->assertHasNoErrors();

    $anomaly->refresh();
    expect($anomaly->status)->toBe('selesai');
    expect($anomaly->notes)->toBe('Sudah diperiksa petugas.');
    expect($anomaly->reviewed_by)->toBe($admin->id);
    expect($anomaly->reviewed_at)->not->toBeNull();
});

it('menolak status anomali di luar daftar', function () {
    $admin = anomalyUser('admin@jelantahsync.test');
    $anomaly = anomalyFor($admin);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Pages\AnomalyIndex::class)
        ->call('edit', $anomaly->id)
        ->set('newStatus', 'entah')
        ->call('save')
        ->assertHasErrors('newStatus');
});

it('tab status, tingkat, dan pencarian per mesin menyaring anomali', function () {
    $admin = anomalyUser('admin@jelantahsync.test');
    Anomaly::query()->delete();
    $a = anomalyFor($admin);
    $lain = Device::whereKeyNot($a->device_id)->firstOrFail();
    Anomaly::create(['code' => 'SEQ_GAP', 'severity' => 'high', 'device_id' => $lain->id, 'status' => 'selesai', 'detail' => []]);

    $ids = fn ($rows) => $rows->pluck('anomali.id')->all();
    Livewire::actingAs($admin)->test(\App\Livewire\Pages\AnomalyIndex::class)
        ->assertViewHas('counts', ['' => 2, 'terbuka' => 1, 'selesai' => 1])
        ->set('status', 'terbuka')->assertViewHas('rows', fn ($r) => $ids($r) === [$a->id])
        ->set('severity', 'high')->assertSee('Tidak ada anomali yang cocok')
        ->call('resetFilters')->set('search', $a->device->code)->assertViewHas('rows', fn ($r) => $ids($r) === [$a->id]);
});

it('dialog tinjau menampilkan bukti yang tercatat, kode dipakai bila rinciannya tidak lengkap', function () {
    $admin = anomalyUser('admin@jelantahsync.test');
    $anomaly = anomalyFor($admin, 'AUTH_FAIL');
    $anomaly->update(['detail' => ['count' => 5, 'window_minutes' => 60]]);

    Livewire::actingAs($admin)->test(\App\Livewire\Pages\AnomalyIndex::class)
        ->call('edit', $anomaly->id)
        ->assertSee(['Yang tercatat', '5 kali gagal dalam 60 menit']);

    expect(\App\Support\Format::bukti('DEPOSIT_OUTLIER', ['volume_ml' => 3228.5, 'mean_ml' => 831.6]))->toBe('Setoran 3,2 L, rata-rata 0,8 L')
        ->and(\App\Support\Format::bukti('LEVEL_DROP_NO_DRAIN', ['level_before_pct' => 70.17, 'level_after_pct' => 0.57]))->toBe('Isi 70% menjadi 1%')
        ->and(\App\Support\Format::bukti('DRAIN_UNAUTHORIZED', ['level_before_pct' => 70, 'level_after_pct' => null]))->toBeNull()
        ->and(\App\Support\Format::bukti('AUTH_FAIL', null))->toBeNull();
});
