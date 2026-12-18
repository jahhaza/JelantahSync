<?php

namespace App\Livewire\Pages;

use App\Models\Card;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class CardIndex extends Component
{
    public array $cards = [];

    public function mount(): void
    {
        abort_if(auth()->user()->role === 'collector', 403);
        $this->load();
    }

    protected function accessibleQuery()
    {
        $q = Card::where('holder_type', 'vendor')->with('holder.swk');
        if (! auth()->user()->isAdmin()) {
            $q->whereHas('holder', function ($q) {
                $q->whereIn('swk_id', auth()->user()->swks->pluck('id'));
            });
        }
        return $q;
    }

    public function load(): void
    {
        $this->cards = $this->accessibleQuery()
            ->orderBy('uid')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'uid' => $c->uid,
                'holder' => $c->holder?->code ?: $c->holder_type,
                'holder_name' => $c->holder?->swk?->code,
                'is_active' => (bool) $c->is_active,
            ])
            ->toArray();
    }

    public function destroy(int $id): void
    {
        abort_if(! auth()->user()->isAdmin(), 403);
        $this->accessibleQuery()->findOrFail($id)->delete();
        $this->load();
        $this->dispatch('card-deleted');
    }

    public function render()
    {
        return view('livewire.pages.card.index', ['cards' => $this->cards]);
    }
}
