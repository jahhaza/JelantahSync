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

    #[Url(as: 'makanan', except: '')]
    public string $food = '';

    #[Url(except: '')]
    public string $status = '';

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
        $this->reset('search', 'swk', 'food', 'status');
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
            ->filter(fn (Vendor $v) => $this->matches($v->code, $v->stall_no, $v->food_type, $v->swk?->code, $v->swk?->name))
            ->toBase()
            ->map(fn (Vendor $v) => [
                'vendor' => $v,
                'saring' => ['swk' => $v->swk_id, 'food' => $v->food_type, 'status' => (int) $v->is_active],
                'urut' => ['kode' => $v->code, 'makanan' => $v->food_type, 'swk' => $v->swk?->name, 'kode_swk' => $v->swk?->code, 'lapak' => $v->stall_no],
            ]);

        $columns = [
            'kode' => ['label' => __('Pedagang')],
            'makanan' => ['label' => __('Jenis makanan')],
            'swk' => ['label' => __('SWK')],
            'kode_swk' => ['label' => __('Kode SWK')],
            'lapak' => ['label' => __('No. lapak')],
            'menu' => ['label' => __('Aksi'), 'sort' => false, 'num' => true],
        ];

        return view('livewire.pages.vendors.index', [
            'total' => $all->count(),
            'columns' => $columns,
            'filters' => [
                'swk' => $this->pilihanDari($rows, 'swk', $all->pluck('swk')->filter()->unique('id')->sortBy('code')->mapWithKeys(fn ($s) => [$s->id => $s->code.' '.$s->name])),
                'food' => $this->pilihanDari($rows, 'food', $all->pluck('food_type')->filter()->unique()->sort()->mapWithKeys(fn (string $f) => [$f => $f])),
                'status' => $this->pilihanDari($rows, 'status', $all->contains('is_active', false) ? [1 => __('Aktif'), 0 => __('Nonaktif')] : []),
            ],
            'rows' => $this->table($this->saring($rows), $columns),
        ])->title('Pedagang');
    }
}
