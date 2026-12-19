<?php

namespace App\Livewire\Pages;

use App\Models\Card;
use App\Models\Vendor;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class CardIndex extends Component
{
    public array $cards = [];

    public function mount(): void
    {
        $this->authorize('viewAny', Card::class);
        $this->load();
    }

    protected function accessibleQuery()
    {
        $q = Card::where('holder_type', 'vendor');
        if (! auth()->user()->isAdmin()) {
            // holder() bukan relasi Eloquent → filter lewat id pedagang di SWK yang ditugaskan.
            $q->whereIn('holder_id', Vendor::whereIn('swk_id', auth()->user()->swks->pluck('id'))->select('id'));
        }
        return $q;
    }

    public function load(): void
    {
        // holder() bukan relasi Eloquent; preload pedagang sekali (hindari N+1).
        $cards = $this->accessibleQuery()->orderBy('uid')->get();
        $vendors = Vendor::with('swk')->whereIn('id', $cards->pluck('holder_id'))->get()->keyBy('id');

        $this->cards = $cards->map(fn (Card $c) => [
            'id' => $c->id,
            'uid' => $c->uid,
            'holder' => $vendors[$c->holder_id]->code ?? $c->holder_type,
            'holder_name' => $vendors[$c->holder_id]->swk?->code ?? '-',
            'is_active' => (bool) $c->is_active,
        ])->toArray();
    }

    public function destroy(int $id): void
    {
        $card = $this->accessibleQuery()->findOrFail($id);
        $this->authorize('delete', $card);
        $card->delete();
        $this->load();
        $this->dispatch('card-deleted');
    }

    public function render()
    {
        return view('livewire.pages.card.index', ['cards' => $this->cards]);
    }
}
