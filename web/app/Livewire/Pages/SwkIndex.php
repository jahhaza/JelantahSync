<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\SortsAndPaginates;
use Livewire\Attributes\Url;
use App\Models\Swk;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class SwkIndex extends Component
{
    use SortsAndPaginates;

    #[Url(as: 'cari', except: '')]
    public string $search = '';

    #[Url(as: 'kecamatan', except: '')]
    public string $district = '';

    #[Url(as: 'sumber', except: '')]
    public string $source = '';

    #[Url(except: '')]
    public string $status = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Swk::class);
    }

    protected function accessibleQuery()
    {
        return Swk::query()->visibleTo(auth()->user());
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'district', 'source', 'status');
        $this->resetPage();
    }

    public function destroy(int $id): void
    {
        $swk = $this->accessibleQuery()->findOrFail($id);
        $this->authorize('delete', $swk);
        $swk->delete();
        $this->dispatch('swk-deleted');
    }

    public function render()
    {
        $all = $this->accessibleQuery()->withCount('devices')->orderBy('code')->get();
        $rows = $all
            ->filter(fn (Swk $s) => $this->matches($s->code, $s->name, $s->district))
            ->toBase()
            ->map(fn (Swk $s) => [
                'swk' => $s,
                'saring' => ['district' => $s->district, 'source' => $s->data_source, 'status' => (int) $s->is_active],
                'urut' => ['nama' => $s->name, 'kode' => $s->code, 'distrik' => $s->district, 'lapak' => $s->active_stalls, 'mesin' => $s->devices_count, 'sumber' => $s->data_source],
            ]);

        $ada = fn (string $field) => $all->pluck($field)->filter()->unique()->sort()->mapWithKeys(fn (string $v) => [$v => $v]);
        $columns = [
            'nama' => ['label' => __('SWK')],
            'kode' => ['label' => __('Kode')],
            'distrik' => ['label' => __('Kecamatan')],
            'lapak' => ['label' => __('Lapak aktif'), 'num' => true],
            'mesin' => ['label' => __('Mesin'), 'num' => true],
            'sumber' => ['label' => __('Sumber data')],
            ...(auth()->user()->isAdmin() ? ['menu' => ['label' => __('Aksi'), 'sort' => false, 'num' => true]] : []),
        ];

        return view('livewire.pages.swk.index', [
            'total' => $all->count(),
            'filters' => [
                'district' => $this->pilihanDari($rows, 'district', $ada('district')),
                'source' => $this->pilihanDari($rows, 'source', $ada('data_source')),
                'status' => $this->pilihanDari($rows, 'status', $all->contains('is_active', false) ? [1 => __('Aktif'), 0 => __('Nonaktif')] : []),
            ],
            'columns' => $columns,
            'rows' => $this->table($this->saring($rows), $columns),
        ])->title('SWK');
    }
}
