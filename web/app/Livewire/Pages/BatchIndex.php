<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\SortsAndPaginates;
use App\Support\Format;
use App\Models\Batch;
use App\Models\Pickup;
use App\Services\BatchService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-70/71: daftar batch pengangkutan + buat dari pickup belum dibatch. */
#[Layout('layouts.app')]
class BatchIndex extends Component
{
    use SortsAndPaginates;

    public function mount(): void
    {
        $this->authorize('viewAny', Batch::class);
    }

    public function create(BatchService $service): void
    {
        $this->authorize('create', Batch::class);

        $batch = $service->createFromUnbatched();

        $this->redirect(route('batches.show', $batch->id), navigate: true);
    }

    public function render()
    {
        $rows = Batch::query()->withCount('pickups')->orderByDesc('id')->get()->toBase()
            ->map(fn (Batch $b) => [
                'id' => $b->id,
                'dibuat' => __('Dibuat').' '.Format::waktu($b->created_at),
                'urut' => ['kode' => $b->code, 'volume' => (float) $b->volume_l, 'angkut' => $b->pickups_count, 'status' => __('label.batch')[$b->status] ?? $b->status],
            ]);

        $columns = [
            'kode' => ['label' => __('Batch')],
            'volume' => ['label' => __('Volume'), 'num' => true],
            'angkut' => ['label' => __('Pengangkutan'), 'num' => true],
            'status' => ['label' => __('Status')],
        ];

        $siap = Pickup::query()->whereDoesntHave('batches')->selectRaw('count(*) as jumlah, coalesce(sum(volume_l), 0) as liter')->first();

        return view('livewire.pages.batches.index', ['columns' => $columns, 'siap' => $siap, 'simulasi' => Pickup::whereHas('device', fn ($q) => $q->whereIn('source', ['simulator', 'wokwi']))->exists(), 'rows' => $this->table($rows, $columns)])->title('Batch');
    }
}
