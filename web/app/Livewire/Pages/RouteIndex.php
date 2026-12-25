<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\SortsAndPaginates;
use App\Models\Route;
use App\Models\RouteStop;
use Illuminate\Support\Facades\DB;
use App\Services\RoutePlanService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-60/61: daftar rencana angkut; admin membuat rencana, collector melihat miliknya. */
#[Layout('layouts.app')]
class RouteIndex extends Component
{
    use SortsAndPaginates;

    public function mount(): void
    {
        $this->authorize('viewAny', Route::class);
    }

    /** @return \Illuminate\Database\Eloquent\Builder<Route> */
    protected function scopedQuery()
    {
        $q = Route::query();
        $user = auth()->user();

        // Ruling: collector hanya melihat rencana hari ini + yang pernah ia angkut.
        if ($user->role === 'collector') {
            $today = now()->timezone(config('jelantahsync.timezone.display'))->toDateString();
            $q->where(function ($inner) use ($user, $today) {
                $inner->whereDate('date', $today)
                    ->orWhereIn('id', RouteStop::query()
                        ->whereIn('id', DB::table('pickups')->select('route_stop_id')->where('collector_id', $user->id))
                        ->select('route_id'));
            });
        }

        return $q;
    }

    public function create(RoutePlanService $service): void
    {
        $this->authorize('create', Route::class);

        $route = $service->plan(null, auth()->id());

        $this->redirect(route('routes.show', $route->id), navigate: true);
    }

    public function render()
    {
        $hariIni = Route::whereDate('date', now()->timezone(config('jelantahsync.timezone.display'))->toDateString())->count();
        $rows = $this->scopedQuery()
            ->withCount(['stops', 'stops as picked_count' => fn ($q) => $q->where('status', 'picked_up')])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Route $r) => [
                'id' => $r->id,
                'date' => $r->date,
                'picked' => $r->picked_count,
                'stops' => $r->stops_count,
                'warnings' => $r->warnings ?? [],
                'urut' => [
                    'tanggal' => $r->date?->toDateString(),
                    'nomor' => $r->id,
                    'diangkut' => $r->stops_count ? $r->picked_count / $r->stops_count : null,
                    'jarak' => $r->total_distance_m,
                    'hemat' => (float) $r->saving_pct,
                ],
            ]);

        $columns = [
            'tanggal' => ['label' => __('Tanggal')],
            'nomor' => ['label' => __('Rencana')],
            'diangkut' => ['label' => __('Diangkut'), 'num' => true],
            'jarak' => ['label' => __('Jarak'), 'num' => true],
            'hemat' => ['label' => __('Hemat jarak'), 'num' => true],
            'menu' => ['label' => __('Aksi'), 'sort' => false, 'num' => true],
        ];

        return view('livewire.pages.routes.index', ['columns' => $columns, 'hariIni' => $hariIni, 'simulasi' => RouteStop::whereHas('device', fn ($q) => $q->whereIn('source', ['simulator', 'wokwi']))->exists(), 'rows' => $this->table($rows, $columns)])->title('Rencana Angkut');
    }
}
