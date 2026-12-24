<?php

use App\Models\Device;
use App\Models\Pickup;
use App\Models\Route;
use App\Models\RouteStop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(\Database\Seeders\DatabaseSeeder::class);
    // FR-60: analytics bisa tidak tersedia → fallback nearest-neighbor lokal.
    Http::fake(['*' => Http::response([], 500)]);
});

function routeUser(string $email): User
{
    $user = User::where('email', $email)->first();
    $user->update(['email_verified_at' => now()]);

    return $user;
}

function routeWithStops(int $createdBy, ?string $date = null): Route
{
    $route = Route::create([
        'date' => $date ?? now()->toDateString(),
        'status' => 'planned',
        'created_by' => $createdBy,
    ]);

    foreach (Device::query()->take(2)->get() as $i => $device) {
        RouteStop::create([
            'route_id' => $route->id,
            'device_id' => $device->id,
            'sequence' => $i + 1,
            'predicted_level_pct' => 75,
            'load_l' => 30,
            'status' => 'planned',
        ]);
    }

    return $route->refresh();
}

it('admin melihat daftar rencana angkut', function () {
    $admin = routeUser('admin@jelantahsync.test');
    routeWithStops($admin->id);

    actingAs($admin)->get('/routes')
        ->assertStatus(200)
        ->assertSee('Rencana Angkut')
        ->assertSee('Lihat detail');
});

it('admin membuat rencana angkut via RoutePlanService (fallback lokal)', function () {
    $admin = routeUser('admin@jelantahsync.test');
    // Kandidat angkut butuh telemetri/prediksi; data demo menyediakannya.
    $this->seed(\Database\Seeders\DemoSeeder::class);

    Livewire::actingAs($admin)
        ->test(\App\Livewire\Pages\RouteIndex::class)
        ->call('create')
        ->assertRedirect();

    expect(Route::query()->count())->toBeGreaterThan(0);
    expect(RouteStop::query()->count())->toBeGreaterThan(0);
});

it('operator tidak boleh membuat rencana angkut', function () {
    $op = routeUser('operator@jelantahsync.test');

    Livewire::actingAs($op)
        ->test(\App\Livewire\Pages\RouteIndex::class)
        ->call('create')
        ->assertForbidden();
});

it('collector melihat stop hari ini dengan tombol Google Maps dan konfirmasi manual', function () {
    $collector = routeUser('collector@jelantahsync.test');
    $admin = routeUser('admin@jelantahsync.test');
    $route = routeWithStops($admin->id, now()->timezone(config('jelantahsync.timezone.display'))->toDateString());

    $response = actingAs($collector)->get('/routes/'.$route->id)->assertStatus(200);
    $response->assertSee('Navigasi ke Google Maps');
    expect($response->getContent())->toContain('destination=');
    $response->assertSee('Konfirmasi Pengambilan Manual');

    $stop = $route->stops()->firstOrFail();
    Livewire::actingAs($collector)
        ->test(\App\Livewire\Pages\RouteShow::class, ['route' => $route->id])
        ->call('confirmManual', $stop->id)
        ->assertHasNoErrors();

    expect(Pickup::where('route_stop_id', $stop->id)->where('confirmed_by', 'manual')->exists())->toBeTrue();
    expect($stop->fresh()->status)->toBe('picked_up');
    expect(\App\Models\Anomaly::where('code', 'MANUAL_DRAIN')->where('device_id', $stop->device_id)->exists())->toBeTrue();
});

it('collector tidak melihat rencana lama yang bukan miliknya', function () {
    $collector = routeUser('collector@jelantahsync.test');
    $admin = routeUser('admin@jelantahsync.test');
    $old = routeWithStops($admin->id, now()->subDays(5)->toDateString());

    actingAs($collector)->get('/routes/'.$old->id)->assertStatus(404);
});

it('operator tidak boleh konfirmasi manual', function () {
    $op = routeUser('operator@jelantahsync.test');
    $admin = routeUser('admin@jelantahsync.test');
    $route = routeWithStops($admin->id);
    $stop = $route->stops()->firstOrFail();

    Livewire::actingAs($op)
        ->test(\App\Livewire\Pages\RouteShow::class, ['route' => $route->id])
        ->call('confirmManual', $stop->id)
        ->assertForbidden();
});

it('rencana yang melebihi kapasitas kendaraan menyebut jumlah perjalanan minimal', function () {
    $admin = routeUser('admin@jelantahsync.test');
    $route = routeWithStops($admin->id, now()->timezone(config('jelantahsync.timezone.display'))->toDateString());

    actingAs($admin)->get('/routes/'.$route->id)->assertDontSee('Perlu minimal'); // 60 L
    $route->stops()->update(['load_l' => 201]);
    actingAs($admin)->get('/routes/'.$route->id)->assertSee('Perlu minimal 3 perjalanan'); // 402 L dari 200 L
    actingAs(routeUser('collector@jelantahsync.test'))->get('/dashboard')->assertSee('Perlu minimal 3 perjalanan');
});

it('membuat rencana kedua di hari yang sama minta konfirmasi dulu', function () {
    $admin = routeUser('admin@jelantahsync.test');
    actingAs($admin)->get('/routes')->assertDontSee('data-yakin=', false);

    routeWithStops($admin->id, now()->timezone(config('jelantahsync.timezone.display'))->toDateString());
    actingAs($admin)->get('/routes')->assertSee('data-yakin=', false)->assertSee('Hari ini sudah ada 1 rencana angkut');
});
