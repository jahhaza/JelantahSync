<?php

use App\Models\Card;
use App\Models\Device;
use App\Models\DeviceEvent;
use App\Models\Swk;
use App\Models\Telemetry;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\{actingAs, get};

uses(RefreshDatabase::class);

function verifiedUser(string $email): User
{
    $user = User::where('email', $email)->first();
    $user->update(['email_verified_at' => now()]);
    return $user;
}

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
});

it('mengarahkan guest ke halaman login', function () {
    get('/dashboard')->assertRedirect(route('login'));
});

it('menampilkan peta dashboard untuk admin', function () {
    actingAs(verifiedUser('admin@jelantahsync.test'))->get('/dashboard')
        ->assertStatus(200)
        ->assertSee('Ringkasan SWK')
        ->assertSee('muatPeta', false)->assertDontSee('unpkg.com', false);
});

it('menampilkan tautan Rencana Angkut di dashboard collector', function () {
    actingAs(verifiedUser('collector@jelantahsync.test'))->get('/dashboard')
        ->assertStatus(200)
        ->assertSee('Buka Rencana Angkut')
        ->assertSee(route('routes.index'))
        ->assertDontSee('Ringkasan SWK');
});

it('menu disembunyikan untuk collector', function () {
    actingAs(verifiedUser('collector@jelantahsync.test'))->get('/dashboard')
        ->assertDontSee('SWK')
        ->assertDontSee('Mesin')
        ->assertDontSee('Pedagang')
        ->assertDontSee('Kartu');
});

it('menu ditampilkan untuk admin', function () {
    actingAs(verifiedUser('admin@jelantahsync.test'))->get('/dashboard')
        ->assertSee('SWK')
        ->assertSee('Mesin')
        ->assertSee('Pedagang')
        ->assertSee('Kartu');
});

it('filter simulasi menyembunyikan baris simulasi (berdasar device.source)', function () {
    $user = verifiedUser('admin@jelantahsync.test');
    $swk = Swk::first();

    $livewireOn = Livewire::actingAs($user)
        ->test(\App\Livewire\Pages\Dashboard::class);
    $rowsOn = $livewireOn->instance()->swks();
    expect(count($rowsOn))->toBeGreaterThan(0);
    $livewireOn->assertDontSee('include-simulation'); // semua mesin simulasi: tidak ada yang disaring

    // Tambahkan satu device fisik + telemetry event fisik (non-simulasi).
    $physical = Device::create([
        'code' => 'JS-PHYS-TEST',
        'swk_id' => $swk->id,
        'source' => 'physical',
        'protocol' => 'esp-node-v1',
        'tank_capacity_l' => config('jelantahsync.tank.capacity_l'),
        'tank_height_cm' => config('jelantahsync.tank.height_cm'),
        'secret_encrypted' => 'test-secret-JS-PHYS-TEST',
        'status' => 'active',
        'config_version' => 1,
    ]);
    $event = DeviceEvent::create([
        'device_id' => $physical->id,
        'seq' => 1,
        'type' => 'telemetry',
        'device_ts' => now(),
        'received_at' => now(),
        'payload' => [],
        'source' => 'physical',
        'is_simulated' => false,
    ]);
    Telemetry::create([
        'event_id' => $event->id,
        'device_id' => $physical->id,
        'device_ts' => now(),
        'level_pct' => 50,
        'level_cm' => 100,
    ]);

    $livewireOff = Livewire::actingAs($user)
        ->test(\App\Livewire\Pages\Dashboard::class)
        ->assertSee('include-simulation')
        ->set('includeSimulation', false)
        ->assertSee('include-simulation');
    $rowsOff = $livewireOff->instance()->swks();

    // Simulasi menyeluruh (seed) disembunyikan; hanya fisik yang tersisa.
    expect(count($rowsOff))->toBe(1);
    expect(count($rowsOn))->toBeGreaterThan(count($rowsOff));
    $fisik = $rowsOff[0];
    expect($fisik['device']['code'])->toBe('JS-PHYS-TEST');
    expect($fisik['simulasi'])->toBe(false);

    // Summary ikut berubah (offline karena last_seen_at device belum diupdate).
    $summaryOff = $livewireOff->instance()->summary($rowsOff);
    expect($summaryOff['offline'])->toBe(1);
});

it('dashboard: angka angkut utama, tanpa label SIMULASI, dan tombol rencana sesuai hak akses', function () {
    $isi = fn (string $email) => preg_replace('/\s+/', ' ', strip_tags(preg_replace(['#<script.*?</script>#s', '/</'], ['', ' <'], actingAs(verifiedUser($email))->get('/dashboard')->assertOk()
        ->assertDontSee('Mesin merah')->assertDontSee('Segera penuh')->assertDontSee('Unduh CSV')->assertDontSee('Sertakan data simulasi')->getContent())));

    $admin = $isi('admin@jelantahsync.test');
    $angkut = count(app(\App\Services\RecommendationService::class)->daily()['pickup_today']);
    expect($admin)->toContain('Perlu diangkut '.$angkut.' Terkumpul bulan ini')->not->toContain('Mesin penuh')->toContain('Unduh setoran')
        ->toContain('Lihat semua mesin')->toContain('Buat rencana angkut')
        ->not->toContain('SIMULASI');

    // Mesin penuh hanya ditulis di header kalau ada.
    \App\Models\Device::query()->update(['last_seen_at' => now()]);
    config(['jelantahsync.thresholds.green_max' => 0, 'jelantahsync.thresholds.yellow_max' => 0]);
    expect($isi('admin@jelantahsync.test'))->toContain('Mesin penuh');

    // Operator tidak boleh membuat rencana, jadi tombolnya tidak menjanjikan itu.
    expect($isi('operator@jelantahsync.test'))->toContain('Buka rencana angkut')->not->toContain('Buat rencana angkut');
});

it('ambang warna sama dengan FR-30, termasuk nilai tepat di batas', function (float $pct, string $status) {
    $mesin = new class { use \App\Livewire\Concerns\ReadsMachineState; };

    expect($mesin->status(null, (object) ['level_pct' => $pct], false))->toBe($status)
        ->and($mesin->status(null, (object) ['level_pct' => $pct], true))->toBe('offline');
})->with([[0, 'green'], [49.99, 'green'], [50, 'yellow'], [79.99, 'yellow'], [80, 'red'], [100, 'red']]);

it('legenda dan jumlah Penuh memakai ambang FR-30', function () {
    actingAs(verifiedUser('admin@jelantahsync.test'))->get('/dashboard')->assertOk()
        ->assertSeeInOrder(['≥ 80%', '50–79%', '< 50%'])->assertDontSee('≤');

    // Tepat 80% ikut dihitung sebagai mesin penuh.
    $merah = fn () => app(\App\Services\DashboardSummaryService::class)->summary(includeSimulated: true)['red_devices'];
    $sebelum = $merah();
    $device = Device::firstOrFail();
    $data = ['device_id' => $device->id, 'device_ts' => now()];
    $event = DeviceEvent::create($data + ['seq' => 999999, 'type' => 'telemetry', 'received_at' => now(), 'payload' => [], 'source' => 'simulator', 'is_simulated' => true]);
    Telemetry::create($data + ['event_id' => $event->id, 'level_pct' => 80, 'level_cm' => 12]);
    expect($merah())->toBe($sebelum + 1);
});
