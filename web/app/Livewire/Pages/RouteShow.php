<?php

namespace App\Livewire\Pages;

use App\Models\Route;
use App\Models\RouteStop;
use Illuminate\Support\Facades\DB;
use App\Models\Swk;
use App\Services\PickupService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-61/62/63: detail rencana, tombol Google Maps, konfirmasi manual collector. */
#[Layout('layouts.app')]
class RouteShow extends Component
{
    public $route;
    public array $stops = [];
    public string $message = '';

    public function mount($route): void
    {
        $this->authorize('viewAny', Route::class);
        $this->route = $this->scopedQuery()->findOrFail($route);
        $this->authorize('view', $this->route);
        $this->loadStops();
    }

    /** @return \Illuminate\Database\Eloquent\Builder<Route> */
    protected function scopedQuery()
    {
        $q = Route::query();
        $user = auth()->user();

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

    public function loadStops(): void
    {
        $route = Route::with(['stops.device.swk'])->findOrFail($this->route->id);
        $coords = Swk::withCoordinates()
            ->whereIn('id', $route->stops->pluck('device.swk_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $this->stops = $route->stops->map(function ($stop) use ($coords) {
            $swk = $coords[$stop->device?->swk_id] ?? null;

            return [
                'id' => $stop->id,
                'sequence' => $stop->sequence,
                'status' => $stop->status,
                'device_id' => $stop->device_id,
                'device_code' => $stop->device?->code,
                'simulasi' => in_array($stop->device?->source, ['simulator', 'wokwi'], true),
                'swk_code' => $stop->device?->swk?->code,
                'swk_name' => $stop->device?->swk?->name,
                'predicted_level_pct' => $stop->predicted_level_pct,
                'load_l' => $stop->load_l,
                'lat' => $swk?->lat,
                'lng' => $swk?->lng,
            ];
        })->values()->toArray();
    }

    public function confirmManual(int $stopId, PickupService $service): void
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'collector'], true), 403);

        $stop = $this->route->stops()->findOrFail($stopId);
        $this->authorize('view', $this->route);

        $service->confirmManual($stop->device, null, auth()->user(), $stop);

        $this->message = __('Pengambilan manual tercatat. Anomali tingkat rendah dibuat untuk ditinjau.');
        $this->route = $this->route->refresh();
        $this->loadStops();
    }

    public function render()
    {
        return view('livewire.pages.routes.show', [
            'route' => $this->route,
            'stops' => $this->stops,
            'isCollector' => auth()->user()->role === 'collector',
        ])->title('Rencana Angkut '.$this->route->date?->translatedFormat('j M Y'));
    }
}
