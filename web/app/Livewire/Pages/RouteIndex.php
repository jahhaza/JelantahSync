<?php

namespace App\Livewire\Pages;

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
    public array $routes = [];
    public string $message = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Route::class);
        $this->load();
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

    public function load(): void
    {
        $this->routes = $this->scopedQuery()
            ->withCount(['stops', 'stops as picked_count' => fn ($q) => $q->where('status', 'picked_up')])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Route $r) => [
                'id' => $r->id,
                'date' => $r->date?->toDateString(),
                'status' => $r->status,
                'stops_count' => $r->stops_count,
                'picked_count' => $r->picked_count,
                'total_distance_m' => $r->total_distance_m,
                'baseline_distance_m' => $r->baseline_distance_m,
                'saving_pct' => $r->saving_pct,
                'matrix_source' => $r->matrix_source,
                'warnings' => $r->warnings ?? [],
            ])
            ->toArray();
    }

    public function create(RoutePlanService $service): void
    {
        $this->authorize('create', Route::class);

        $route = $service->plan(null, auth()->id());
        $this->load();

        $this->redirect(route('routes.show', $route->id), navigate: true);
    }

    public function render()
    {
        return view('livewire.pages.routes.index', ['routes' => $this->routes])->title('Rencana Angkut');
    }
}
