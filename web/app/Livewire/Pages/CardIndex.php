<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\SortsAndPaginates;
use Livewire\Attributes\Url;
use App\Models\Card;
use App\Models\Vendor;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class CardIndex extends Component
{
    use SortsAndPaginates;

    #[Url(as: 'cari', except: '')]
    public string $search = '';

    #[Url(as: 'jenis', except: '')]
    public string $holder = '';

    #[Url(except: '')]
    public string $status = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Card::class);
    }

    protected function accessibleQuery()
    {
        $q = auth()->user()->isAdmin() ? Card::query() : Card::where('holder_type', 'vendor');
        if (! auth()->user()->isAdmin()) {
            // holder() bukan relasi Eloquent → filter lewat id pedagang di SWK yang ditugaskan.
            $q->whereIn('holder_id', Vendor::whereIn('swk_id', auth()->user()->swks->pluck('id'))->select('id'));
        }
        return $q;
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'holder', 'status');
        $this->resetPage();
    }

    public function destroy(int $id): void
    {
        $card = $this->accessibleQuery()->findOrFail($id);
        $this->authorize('delete', $card);
        $card->delete();
        $this->dispatch('card-deleted');
    }

    public function render()
    {
        // holder() bukan relasi Eloquent; preload pedagang sekali (hindari N+1).
        $cards = $this->accessibleQuery()->orderBy('uid')->get();
        $vendors = Vendor::with('swk')->whereIn('id', $cards->where('holder_type', 'vendor')->pluck('holder_id'))->get()->keyBy('id');
        $collectors = \App\Models\User::whereIn('id', $cards->where('holder_type', 'collector')->pluck('holder_id'))->pluck('name', 'id');

        $rows = $cards->toBase()
            ->map(function (Card $c) use ($vendors, $collectors) {
                $collector = $c->holder_type === 'collector';

                return [
                    'id' => $c->id,
                    'is_active' => (bool) $c->is_active,
                    'saring' => ['holder' => $c->holder_type, 'status' => (int) $c->is_active],
                    'urut' => [
                        'pemegang' => ($collector ? $collectors[$c->holder_id] ?? null : $vendors[$c->holder_id]->code ?? null) ?? __('Pemegang tidak ditemukan'),
                        'uid' => $c->uid,
                        'jenis' => $collector ? __('Collector') : __('Pedagang'),
                        'swk' => $collector ? null : $vendors[$c->holder_id]->swk?->name ?? null,
                        'kode_swk' => $collector ? null : $vendors[$c->holder_id]->swk?->code ?? null,
                    ],
                ];
            })
            ->filter(fn (array $r) => $this->matches(...array_values($r['urut'])));

        $columns = [
            'pemegang' => ['label' => __('Pemegang')],
            'uid' => ['label' => __('UID kartu')],
            'jenis' => ['label' => __('Jenis pemegang')],
            'swk' => ['label' => __('SWK')],
            'kode_swk' => ['label' => __('Kode SWK')],
            ...(auth()->user()->isAdmin() ? ['menu' => ['label' => __('Aksi'), 'sort' => false, 'num' => true]] : []),
        ];

        return view('livewire.pages.card.index', [
            'total' => $cards->count(),
            'filters' => [
                'holder' => $this->pilihanDari($rows, 'holder', array_intersect_key(['vendor' => __('Pedagang'), 'collector' => __('Collector')], $cards->countBy('holder_type')->all())),
                'status' => $this->pilihanDari($rows, 'status', $cards->contains('is_active', false) ? [1 => __('Aktif'), 0 => __('Nonaktif')] : []),
            ],
            'columns' => $columns,
            'rows' => $this->table($this->saring($rows), $columns),
        ])->title('Kartu');
    }
}
