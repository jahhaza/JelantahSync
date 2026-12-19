<?php

namespace App\Livewire\Pages;

use App\Models\Batch;
use App\Services\BatchService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-70/71: daftar batch pengangkutan + buat dari pickup belum dibatch. */
#[Layout('layouts.app')]
class BatchIndex extends Component
{
    public array $batches = [];

    public function mount(): void
    {
        $this->authorize('viewAny', Batch::class);
        $this->load();
    }

    public function load(): void
    {
        $this->batches = Batch::query()
            ->withCount('pickups')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Batch $b) => [
                'id' => $b->id,
                'code' => $b->code,
                'volume_l' => $b->volume_l,
                'status' => $b->status,
                'pickups_count' => $b->pickups_count,
                'created_at' => $b->created_at?->timezone(config('jelantahsync.timezone.display'))->format('d M Y H:i'),
            ])
            ->toArray();
    }

    public function create(BatchService $service): void
    {
        $this->authorize('create', Batch::class);

        $batch = $service->createFromUnbatched();
        $this->load();

        $this->redirect(route('batches.show', $batch->id), navigate: true);
    }

    public function render()
    {
        return view('livewire.pages.batches.index', ['batches' => $this->batches]);
    }
}
