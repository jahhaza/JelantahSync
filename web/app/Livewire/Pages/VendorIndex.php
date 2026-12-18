<?php

namespace App\Livewire\Pages;

use App\Models\Vendor;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class VendorIndex extends Component
{
    public array $vendors = [];

    public function mount(): void
    {
        abort_if(auth()->user()->role === 'collector', 403);
        $this->load();
    }

    protected function accessibleQuery()
    {
        $q = Vendor::with('swk');
        if (! auth()->user()->isAdmin()) {
            $q->whereIn('swk_id', auth()->user()->swks->pluck('id'));
        }
        return $q;
    }

    public function load(): void
    {
        $this->vendors = $this->accessibleQuery()
            ->orderBy('code')
            ->get()
            ->map(fn ($v) => [
                'id' => $v->id,
                'code' => $v->code,
                'swk_code' => $v->swk?->code,
                'stall_no' => $v->stall_no,
                'food_type' => $v->food_type,
                'is_active' => (bool) $v->is_active,
            ])
            ->toArray();
    }

    public function destroy(int $id): void
    {
        abort_if(! auth()->user()->isAdmin(), 403);
        $this->accessibleQuery()->findOrFail($id)->delete();
        $this->load();
        $this->dispatch('vendor-deleted');
    }

    public function render()
    {
        return view('livewire.pages.vendor.index', ['vendors' => $this->vendors]);
    }
}
