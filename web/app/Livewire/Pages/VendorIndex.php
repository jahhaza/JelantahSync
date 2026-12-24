<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\SortsAndPaginates;
use Livewire\Attributes\Url;
use App\Models\Vendor;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class VendorIndex extends Component
{
    use SortsAndPaginates;

    #[Url(as: 'cari', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $swk = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Vendor::class);
    }

    protected function accessibleQuery()
    {
        $q = Vendor::with('swk');
        if (! auth()->user()->isAdmin()) {
            $q->whereIn('swk_id', auth()->user()->swks->pluck('id'));
        }
        return $q;
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'swk');
        $this->resetPage();
    }

    public function destroy(int $id): void
    {
        $vendor = $this->accessibleQuery()->findOrFail($id);
        $this->authorize('delete', $vendor);
        $vendor->delete();
        $this->dispatch('vendor-deleted');
    }

    public function render()
    {
        $all = $this->accessibleQuery()->orderBy('code')->get();
        $rows = $all
            ->when($this->swk !== '', fn ($c) => $c->where('swk_id', $this->swk))
            ->filter(fn (Vendor $v) => $this->matches($v->code, $v->stall_no, $v->food_type, $v->swk?->code, $v->swk?->name))
            ->toBase()
            ->map(fn (Vendor $v) => ['vendor' => $v, 'urut' => ['kode' => $v->code, 'swk' => $v->swk?->code, 'lapak' => $v->stall_no]]);

        $columns = [
            'kode' => ['label' => __('Pedagang')],
            'swk' => ['label' => __('SWK')],
            'lapak' => ['label' => __('No. lapak')],
            'aksi' => ['label' => __('Aksi'), 'sort' => false],
        ];

        return view('livewire.pages.vendors.index', [
            'total' => $all->count(),
            'columns' => $columns,
            'rows' => $this->table($rows, $columns),
            'swks' => $all->pluck('swk')->filter()->unique('id')->sortBy('code')->mapWithKeys(fn ($s) => [$s->id => $s->code.' '.$s->name]),
        ])->title('Pedagang');
    }
}
