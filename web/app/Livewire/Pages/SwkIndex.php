<?php

namespace App\Livewire\Pages;

use App\Models\Swk;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class SwkIndex extends Component
{
    public array $swks = [];

    public function mount(): void
    {
        $this->authorizeMaster();
        $this->load();
    }

    protected function authorizeMaster(): void
    {
        abort_if(auth()->user()->role === 'collector', 403);
    }

    protected function authorizeAdmin(): void
    {
        abort_if(! auth()->user()->isAdmin(), 403);
    }

    protected function accessibleQuery()
    {
        $q = Swk::query();
        if (! auth()->user()->isAdmin()) {
            $q->whereIn('id', auth()->user()->swks->pluck('id'));
        }
        return $q;
    }

    public function load(): void
    {
        $this->swks = $this->accessibleQuery()
            ->withCoordinates()
            ->orderBy('code')
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'code' => $s->code,
                'name' => $s->name,
                'district' => $s->district,
                'active_stalls' => $s->active_stalls,
                'data_source' => $s->data_source,
                'is_active' => (bool) $s->is_active,
                'lat' => $s->lat,
                'lng' => $s->lng,
                'device_count' => $s->devices->count(),
            ])
            ->toArray();
    }

    public function destroy(int $id): void
    {
        $this->authorizeAdmin();
        $swk = $this->accessibleQuery()->findOrFail($id);
        $swk->delete();
        $this->load();
        $this->dispatch('swk-deleted');
    }

    public function render()
    {
        return view('livewire.pages.swk.index', ['swks' => $this->swks]);
    }
}
