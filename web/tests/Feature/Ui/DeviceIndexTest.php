<?php

use App\Livewire\Pages\Dashboard;
use App\Livewire\Pages\DeviceIndex;
use App\Models\Anomaly;
use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    $this->admin = User::where('email', 'admin@jelantahsync.test')->firstOrFail();
    $this->operator = User::where('email', 'operator@jelantahsync.test')->firstOrFail();
});

it('kondisi, pencarian, dan filter mempersempit daftar mesin beserta jumlahnya', function () {
    Device::query()->update(['last_seen_at' => null]);
    [$online, $lain] = Device::orderBy('id')->take(2)->get()->all();
    $online->forceFill(['last_seen_at' => now()])->save();
    $total = Device::count();

    $page = Livewire::actingAs($this->admin)->test(DeviceIndex::class)
        ->assertViewHas('filters', fn ($f) => $f['kondisi'][''] === "Semua ($total)" && $f['kondisi']['green'] === 'Aman (1)' && $f['kondisi']['offline'] === 'Offline ('.($total - 1).')'
            && $f['source'] === []); // semua mesin seed satu sumber, jadi tidak ada yang bisa dipilih

    $page->set('kondisi', 'green')->assertViewHas('rows', fn ($rows) => $rows->pluck('device.code')->all() === [$online->code])
        // Jumlah di dropdown lain mengikuti kondisi yang dipilih, jumlah di dropdown kondisi sendiri tidak.
        ->assertViewHas('filters', fn ($f) => $f['swk'][''] === 'Semua (1)' && $f['kondisi'][''] === "Semua ($total)");
    $page->call('resetFilters')->set('search', strtolower($lain->code))
        ->assertViewHas('rows', fn ($rows) => $rows->pluck('device.code')->all() === [$lain->code]);
    $page->set('search', 'tidak-ada-mesin-ini')->assertSee('Tidak ada mesin yang cocok');
    $page->call('resetFilters')->set('lifecycle', 'maintenance')->assertSee('Tidak ada mesin yang cocok');
});

it('operator tidak bisa menjangkau mesin SWK lain lewat filter', function () {
    $other = Device::whereNotIn('swk_id', $this->operator->swks->pluck('id'))->firstOrFail();

    Livewire::actingAs($this->operator)->test(DeviceIndex::class)
        ->set('swk', (string) $other->swk_id)
        ->assertDontSee($other->code)
        ->assertViewHas('rows', fn ($r) => $r->total() === 0)
        ->assertViewHas('filters', fn ($f) => ! isset($f['swk'][$other->swk_id]));
});

it('ringkasan dashboard operator hanya menghitung mesin SWK miliknya', function () {
    $own = Device::query()->visibleTo($this->operator)->firstOrFail();
    $other = Device::whereNotIn('swk_id', $this->operator->swks->pluck('id'))->firstOrFail();
    Anomaly::query()->delete();
    foreach ([$own, $other] as $device) {
        Anomaly::create(['device_id' => $device->id, 'code' => 'SEQ_GAP', 'severity' => 'low', 'status' => 'terbuka']);
    }

    Livewire::actingAs($this->operator)->test(Dashboard::class)->assertViewHas('stats', fn ($s) => $s['anomalies'] === 1);
    Livewire::actingAs($this->admin)->test(Dashboard::class)->assertViewHas('stats', fn ($s) => $s['anomalies'] === 2)
        // Semua mesin seed simulasi, jadi panel dan ringkasan ikut kosong saat simulasi disembunyikan.
        ->set('includeSimulation', false)
        ->assertViewHas('stats', fn ($s) => $s['anomalies'] === 0)
        ->assertViewHas('recommendations', fn ($r) => array_filter($r) === []);
});

it('sortir kolom, pagination, dan filter yang mengembalikan ke halaman 1', function () {
    $codes = Device::orderBy('code')->pluck('code');

    $page = Livewire::actingAs($this->admin)->test(DeviceIndex::class)
        ->assertViewHas('rows', fn ($r) => $r->total() === $codes->count() && $r->pluck('device.code')->all() === $codes->take(10)->all())
        ->call('sortBy', 'kode')->call('sortBy', 'kode')
        ->assertViewHas('rows', fn ($r) => $r->first()['device']->code === $codes->last())
        ->call('gotoPage', 2)
        ->assertViewHas('rows', fn ($r) => $r->currentPage() === 2)
        ->set('search', $codes->first())
        ->assertViewHas('rows', fn ($r) => $r->currentPage() === 1 && $r->total() === 1);

    $page->call('resetFilters')->set('tampil', '25')->assertViewHas('rows', fn ($r) => $r->count() === min(25, $codes->count()))
        ->set('tampil', '9999')->assertViewHas('rows', fn ($r) => $r->perPage() === 10);

    // Kolom sortir dan halaman dari URL yang tidak sah tidak boleh menjatuhkan halaman.
    $page->call('resetFilters')->set('sort', 'secret_encrypted')->call('gotoPage', 999)
        ->assertViewHas('rows', fn ($r) => $r->isNotEmpty() && $r->currentPage() === $r->lastPage());
});

it('sumber, protokol, dan status operasional hanya ditulis bila berbeda dari biasanya', function () {
    $html = fn () => Livewire::actingAs($this->admin)->test(DeviceIndex::class);
    $html()->assertDontSee('esp-node-v1')->assertDontSee('Perawatan');

    Device::orderBy('code')->firstOrFail()->update(['source' => 'physical', 'status' => 'maintenance']);
    $html()->assertSee('FISIK')->assertSee('Perawatan')->assertDontSee('esp-node-v1');
});

it('tangki mengikuti persen asli dan ambang di konfigurasi', function () {
    $tangki = fn ($pct) => \Illuminate\Support\Facades\Blade::render('<x-isi-tangki :pct="$pct" liter="1,0 L" />', ['pct' => $pct]);

    expect($tangki(49.6))->toContain('--isi: 49.6%', 'text-status-green')
        ->and($tangki(50))->toContain('text-status-yellow')
        ->and($tangki(80))->toContain('text-status-red')
        ->and($tangki(130))->toContain('--isi: 100%')
        ->and($tangki(0))->not->toContain('tangki-isi')
        ->and($tangki(null))->not->toContain('tangki-isi')->toContain('>-<');

    config(['jelantahsync.thresholds.green_max' => 30]);
    expect($tangki(40))->toContain('text-status-yellow');
});
