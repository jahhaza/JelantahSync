<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    $this->seed(\Database\Seeders\DemoSeeder::class);
    Http::fake(['*' => Http::response(['code' => 'NOT_IMPLEMENTED', 'ref' => 'DSS-01'], 501)]);
});

function uiUser(string $email): User
{
    $user = User::where('email', $email)->first();
    $user->update(['email_verified_at' => now()]);

    return $user;
}

it('admin melihat laporan bulanan', function () {
    $admin = uiUser('admin@jelantahsync.test');

    actingAs($admin)->get('/reports/monthly')
        ->assertStatus(200)
        ->assertSee('Laporan Bulanan')
        ->assertSee('Liter terkumpul')
        ->assertSee('Belum ada penjualan')
        ->assertSeeInOrder(['Estimasi nilai', 'Liter terkumpul', 'Sudah terjual', 'Setoran ditolak'])
        ->assertSee('Per SWK');
});

it('collector ditolak dari laporan bulanan', function () {
    actingAs(uiUser('collector@jelantahsync.test'))
        ->get('/reports/monthly')->assertStatus(403);
});

it('admin dan operator melihat metrik SWK mingguan', function () {
    $admin = uiUser('admin@jelantahsync.test');
    actingAs($admin)->get('/metrics')
        ->assertStatus(200)
        ->assertSee('Metrik SWK');

    $op = uiUser('operator@jelantahsync.test');
    $response = actingAs($op)->get('/metrics')->assertStatus(200);
    foreach ($op->swks as $swk) {
        $response->assertSee($swk->code);
    }
});

it('collector ditolak dari metrik SWK', function () {
    actingAs(uiUser('collector@jelantahsync.test'))->get('/metrics')->assertStatus(403);
});

it('halaman rekomendasi kebijakan berlabel menunggu data pilot', function () {
    $admin = uiUser('admin@jelantahsync.test');

    actingAs($admin)->get('/recommendations')
        ->assertStatus(200)
        ->assertSee('Rekomendasi Kebijakan')
        ->assertSee('Tersedia setelah data pilot terkumpul');
});

it('panel Rekomendasi Hari Ini tampil di dashboard', function () {
    $admin = uiUser('admin@jelantahsync.test');

    actingAs($admin)->get('/dashboard')
        ->assertStatus(200)
        ->assertSee('Rekomendasi Hari Ini')
        ->assertSee('Perlu diangkut')
        ->assertSee('Anomali');
});

it('collector ditolak dari rekomendasi kebijakan', function () {
    actingAs(uiUser('collector@jelantahsync.test'))
        ->get('/recommendations')->assertStatus(403);
});

it('bulan laporan dipilih dari bulan yang ada setorannya, berbahasa Indonesia', function () {
    $kini = now(config('jelantahsync.timezone.display'));
    \App\Models\Deposit::query()->orderBy('id')->firstOrFail()->forceFill(['device_ts' => $kini->copy()->startOfMonth()->subMonths(2)->addDays(3)])->save();

    Livewire::actingAs(uiUser('admin@jelantahsync.test'))->test(\App\Livewire\Pages\MonthlyReport::class)
        ->assertViewHas('months', fn ($m) => array_keys($m) === array_map(fn ($i) => $kini->copy()->startOfMonth()->subMonths($i)->format('Y-m'), [0, 1, 2])
            && $m[$kini->format('Y-m')] === $kini->translatedFormat('F Y'))
        ->set('month', 'bukan-bulan')->assertHasErrors('month');
});
