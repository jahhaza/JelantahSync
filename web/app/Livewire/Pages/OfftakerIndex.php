<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\SortsAndPaginates;
use Livewire\Attributes\Url;
use App\Models\Offtaker;
use App\Services\OfftakerService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-16/72: master offtaker (admin) + harga beli per liter. */
#[Layout('layouts.app')]
class OfftakerIndex extends Component
{
    use SortsAndPaginates;

    #[Url(as: 'cari', except: '')]
    public string $search = '';

    public bool $formOpen = false;

    public ?int $editingId = null;
    public string $name = '';
    public string $price_per_l = '';
    public string $lat = '';
    public string $lng = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Offtaker::class);
    }

    public function resetFilters(): void
    {
        $this->reset('search');
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('create', Offtaker::class);
        $this->cancel();
        $this->formOpen = true;
    }

    public function edit(int $id): void
    {
        $offtaker = Offtaker::findOrFail($id);
        $this->authorize('update', $offtaker);

        $this->resetValidation();
        $this->formOpen = true;
        $this->editingId = $offtaker->id;
        $this->name = $offtaker->name;
        $this->price_per_l = $offtaker->price_per_l !== null ? (string) $offtaker->price_per_l : '';
        $this->lat = '';
        $this->lng = '';
    }

    public function cancel(): void
    {
        $this->reset(['formOpen', 'editingId', 'name', 'price_per_l', 'lat', 'lng']);
        $this->resetValidation();
    }

    public function save(OfftakerService $service): void
    {
        $this->authorize($this->editingId ? 'update' : 'create', $this->editingId ? Offtaker::findOrFail($this->editingId) : Offtaker::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'price_per_l' => ['nullable', 'numeric', 'between:0,999999'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'price_per_l' => $validated['price_per_l'] === '' ? null : (float) $validated['price_per_l'],
            'lat' => $validated['lat'] === '' ? null : (float) $validated['lat'],
            'lng' => $validated['lng'] === '' ? null : (float) $validated['lng'],
        ];

        if ($this->editingId) {
            $service->update(Offtaker::findOrFail($this->editingId), $payload);
        } else {
            $service->create($payload['name'], $payload['price_per_l'], $payload['lat'], $payload['lng']);
        }

        $this->cancel();
        $this->dispatch('offtaker-saved');
    }

    public function destroy(int $id, OfftakerService $service): void
    {
        $offtaker = Offtaker::findOrFail($id);
        $this->authorize('delete', $offtaker);
        $service->delete($offtaker);

        $this->cancel();
        $this->dispatch('offtaker-deleted');
    }

    public function render()
    {
        $all = Offtaker::query()->withCount('sales')->orderBy('name')->get();
        $rows = $all->toBase()
            ->filter(fn (Offtaker $o) => $this->matches($o->name))
            ->map(fn (Offtaker $o) => ['id' => $o->id, 'urut' => ['nama' => $o->name, 'harga' => $o->price_per_l, 'penjualan' => $o->sales_count]]);

        $columns = [
            'nama' => ['label' => __('Nama')],
            'harga' => ['label' => __('Harga per liter'), 'num' => true],
            'penjualan' => ['label' => __('Penjualan'), 'num' => true],
            'menu' => ['label' => __('Aksi'), 'sort' => false, 'num' => true],
        ];

        return view('livewire.pages.offtakers.index', ['total' => $all->count(), 'columns' => $columns, 'rows' => $this->table($rows, $columns)])->title('Offtaker');
    }
}
