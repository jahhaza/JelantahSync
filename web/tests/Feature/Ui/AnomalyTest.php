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

it('status, tingkat, dan pencarian per mesin menyaring anomali', function () {
    $admin = anomalyUser('admin@jelantahsync.test');
    Anomaly::query()->delete();
    $a = anomalyFor($admin);
    $lain = Device::whereKeyNot($a->device_id)->firstOrFail();
    Anomaly::create(['code' => 'SEQ_GAP', 'severity' => 'high', 'device_id' => $lain->id, 'status' => 'selesai', 'detail' => []]);

    $ids = fn ($rows) => $rows->pluck('anomali.id')->all();
    Livewire::actingAs($admin)->test(\App\Livewire\Pages\AnomalyIndex::class)
        ->assertViewHas('filters', fn ($f) => $f['status'] === ['' => 'Semua (2)', 'terbuka' => 'Terbuka (1)', 'ditinjau' => 'Ditinjau (0)', 'selesai' => 'Selesai (1)', 'ditolak' => 'Ditolak (0)'])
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

/** 12 Tinggi (4 AUTH_FAIL, 8 LEVEL_DROP_NO_DRAIN), 3 Sedang, 1 Rendah selesai; makin besar nomornya makin baru. */
function banyakAnomali(User $user): void
{
    Anomaly::query()->delete();
    $device = Device::query()->visibleTo($user)->firstOrFail();
    $isi = [...array_fill(0, 3, ['DEPOSIT_OUTLIER', 'medium', 'terbuka']), ['SEQ_GAP', 'low', 'selesai'], ...array_fill(0, 4, ['AUTH_FAIL', 'high', 'terbuka']), ...array_fill(0, 8, ['LEVEL_DROP_NO_DRAIN', 'high', 'terbuka'])];
    foreach ($isi as $i => [$kode, $tingkat, $status]) {
        $a = Anomaly::create(['code' => $kode, 'severity' => $tingkat, 'device_id' => $device->id, 'status' => $status, 'detail' => ['count' => $i, 'window_minutes' => 60]]);
        $a->forceFill(['created_at' => now()->subDays(30)->addHours($i)])->save();
    }
}

it('urutan bawaan: tingkat tertinggi, lalu terbaru', function () {
    $admin = anomalyUser('admin@jelantahsync.test');
    banyakAnomali($admin);

    Livewire::actingAs($admin)->test(\App\Livewire\Pages\AnomalyIndex::class)
        ->assertViewHas('rows', fn ($r) => $r->pluck('anomali.severity')->unique()->all() === ['high']
            && $r->pluck('urut.waktu')->all() === $r->pluck('urut.waktu')->sortDesc()->values()->all())
        ->call('gotoPage', 2)
        ->assertViewHas('rows', fn ($r) => $r->pluck('anomali.severity')->all() === ['high', 'high', 'medium', 'medium', 'medium', 'low'])
        ->call('sortBy', 'waktu')
        ->assertViewHas('rows', fn ($r) => $r->total() === 16 && $r->first()['anomali']->severity === 'medium');
});

it('dropdown jenis: urut tingkat lalu jumlah, dan angkanya sama dengan isi tabel', function () {
    $admin = anomalyUser('admin@jelantahsync.test');
    banyakAnomali($admin);

    Livewire::actingAs($admin)->test(\App\Livewire\Pages\AnomalyIndex::class)
        ->assertViewHas('filters', fn ($f) => $f['code'] === ['' => 'Semua (16)', 'LEVEL_DROP_NO_DRAIN' => 'Level turun tanpa pengurasan (8)', 'AUTH_FAIL' => 'Autentikasi perangkat gagal (4)', 'DEPOSIT_OUTLIER' => 'Volume setoran tidak wajar (3)', 'SEQ_GAP' => 'Urutan data terlewat (1)'])
        ->set('status', 'terbuka')
        ->assertViewHas('filters', fn ($f) => $f['code'][''] === 'Semua (15)' && ! isset($f['code']['SEQ_GAP']))
        ->set('code', 'AUTH_FAIL')
        ->assertViewHas('rows', fn ($r) => $r->total() === 4)
        ->assertViewHas('filters', fn ($f) => $f['code']['LEVEL_DROP_NO_DRAIN'] === 'Level turun tanpa pengurasan (8)' && $f['status'][''] === 'Semua (4)')
        ->assertSeeHtml('code=AUTH_FAIL')
        // jenis terpilih tetap tampil walau kosong, supaya dropdown tidak kehilangan pilihannya
        ->set('status', 'ditolak')->assertViewHas('filters', fn ($f) => $f['code'] === ['' => 'Semua (0)', 'AUTH_FAIL' => 'Autentikasi perangkat gagal (0)'])
        ->assertSeeInOrder(['Tidak ada anomali yang cocok', 'Hapus filter'])
        ->call('resetFilters')->assertViewHas('rows', fn ($r) => $r->total() === 16);
});

it('jumlah baris per halaman hanya 10, 25, atau 50', function () {
    $admin = anomalyUser('admin@jelantahsync.test');
    banyakAnomali($admin);

    Livewire::actingAs($admin)->test(\App\Livewire\Pages\AnomalyIndex::class)
        ->assertViewHas('rows', fn ($r) => $r->count() === 10)
        ->call('gotoPage', 2)
        ->set('tampil', '25')->assertViewHas('rows', fn ($r) => $r->count() === 16 && $r->currentPage() === 1)
        ->set('tampil', '99999')->assertViewHas('rows', fn ($r) => $r->perPage() === 10);
});

it('rincian baris hanya berisi data yang tersimpan', function () {
    expect(\App\Support\Format::rincian(['z' => 5.62, 'mean_ml' => 831.6, 'volume_ml' => 3228.5]))
        ->toBe(['Volume setoran' => '3,2 L', 'Rata-rata pedagang' => '0,8 L', 'Selisih dari rata-rata' => '5,6 kali simpangan baku'])
        ->and(\App\Support\Format::rincian(['level_after_pct' => null, 'card_role' => 'vendor', 'button_pressed' => false, 'kunci_baru' => 7]))
        ->toBe(['Isi sesudah' => 'Tidak tercatat', 'Pemegang kartu' => 'Pedagang', 'Tombol ditekan' => 'Tidak', 'kunci_baru' => '7'])
        ->and(\App\Support\Format::rincian(null))->toBe([]);

    $admin = anomalyUser('admin@jelantahsync.test');
    $a = anomalyFor($admin, 'AUTH_FAIL');
    $a->update(['detail' => ['count' => 5, 'window_minutes' => 60]]);
    Livewire::actingAs($admin)->test(\App\Livewire\Pages\AnomalyIndex::class)->set('search', 'AUTH_FAIL')
        ->assertSeeInOrder(['5 kali gagal dalam 60 menit', $a->device->code, 'Tinjau', 'Lihat mesin', 'Jumlah kejadian', 'Rentang waktu', '60 menit', 'Kode anomali'])
        ->assertDontSee(['Pedagang</dt>', 'Ditinjau</dt>', 'Catatan peninjau</dt>'], false);
});
