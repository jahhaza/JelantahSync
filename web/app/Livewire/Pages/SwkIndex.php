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
        $this->reset('search');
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
                'urut' => ['kode' => $s->code, 'distrik' => $s->district, 'lapak' => $s->active_stalls, 'mesin' => $s->devices_count, 'sumber' => $s->data_source],
            ]);

        $columns = [
            'kode' => ['label' => __('SWK')],
            'distrik' => ['label' => __('Kecamatan')],
            'lapak' => ['label' => __('Lapak aktif'), 'num' => true],
            'mesin' => ['label' => __('Mesin'), 'num' => true],
            'sumber' => ['label' => __('Sumber data')],
            ...(auth()->user()->isAdmin() ? ['aksi' => ['label' => __('Aksi'), 'sort' => false]] : []),
        ];

        return view('livewire.pages.swk.index', ['total' => $all->count(), 'columns' => $columns, 'rows' => $this->table($rows, $columns)])->title('SWK');
    }
}
