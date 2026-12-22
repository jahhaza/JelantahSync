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
        $this->authorize('viewAny', Vendor::class);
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
        $vendor = $this->accessibleQuery()->findOrFail($id);
        $this->authorize('delete', $vendor);
        $vendor->delete();
        $this->load();
        $this->dispatch('vendor-deleted');
    }

    public function render()
    {
        return view('livewire.pages.vendors.index', ['vendors' => $this->vendors]);
    }
}
