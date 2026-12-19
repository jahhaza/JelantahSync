<?php

namespace App\Livewire\Pages;

use App\Models\Offtaker;
use App\Services\OfftakerService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-16/72: master offtaker (admin) + harga beli per liter. */
#[Layout('layouts.app')]
class OfftakerIndex extends Component
{
    public array $rows = [];

    public ?int $editingId = null;
    public string $name = '';
    public string $price_per_l = '';
    public string $lat = '';
    public string $lng = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Offtaker::class);
        $this->load();
    }

    public function load(): void
    {
        $this->rows = Offtaker::query()->orderBy('name')->get()
            ->map(fn (Offtaker $o) => [
                'id' => $o->id,
                'name' => $o->name,
                'price_per_l' => $o->price_per_l,
                'sales_count' => $o->sales()->count(),
            ])->toArray();
    }

    public function edit(int $id): void
    {
        $offtaker = Offtaker::findOrFail($id);
        $this->authorize('update', $offtaker);

        $this->editingId = $offtaker->id;
        $this->name = $offtaker->name;
        $this->price_per_l = $offtaker->price_per_l !== null ? (string) $offtaker->price_per_l : '';
        $this->lat = '';
        $this->lng = '';
    }

    public function cancel(): void
    {
        $this->reset(['editingId', 'name', 'price_per_l', 'lat', 'lng']);
    }

    public function save(OfftakerService $service): void
    {
        $this->authorize($this->editingId ? 'update' : 'create', $this->editingId ? Offtaker::findOrFail($this->editingId) : Offtaker::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'price_per_l' => ['nullable', 'numeric', 'min:0'],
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
        $this->load();
        $this->dispatch('offtaker-saved');
    }

    public function destroy(int $id, OfftakerService $service): void
    {
        $offtaker = Offtaker::findOrFail($id);
        $this->authorize('delete', $offtaker);
        $service->delete($offtaker);

        $this->cancel();
        $this->load();
    }

    public function render()
    {
        return view('livewire.pages.offtakers.index', ['rows' => $this->rows]);
    }
}
