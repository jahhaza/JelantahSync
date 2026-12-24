<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\SortsAndPaginates;
use App\Support\Format;
use App\Models\Batch;
use App\Models\Pickup;
use App\Services\BatchService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** FR-70/71: daftar batch pengangkutan + buat dari pickup belum dibatch. */
#[Layout('layouts.app')]
class BatchIndex extends Component
{
    use SortsAndPaginates;

    #[Url(as: 'cari', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $status = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Batch::class);
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'status');
        $this->resetPage();
    }

    public function create(BatchService $service): void
    {
        $this->authorize('create', Batch::class);

        // Dicek sesudah dibuat, di transaksi yang sama: permintaan serentak bisa sudah mengambil semua pengangkutan.
        $batch = DB::transaction(function () use ($service) {
            $batch = $service->createFromUnbatched();

            if ($batch->pickups()->doesntExist()) {
                throw ValidationException::withMessages(['batch' => __('Semua pengangkutan sudah masuk batch. Tidak ada yang bisa dibatch.')]);
            }

            return $batch;
        });

        $this->redirect(route('batches.show', $batch->id), navigate: true);
    }

    public function render()
    {
        $all = Batch::query()->withCount('pickups')->orderByDesc('id')->get()->toBase();
        $rows = $all
            ->filter(fn (Batch $b) => $this->matches($b->code))
            ->map(fn (Batch $b) => [
                'id' => $b->id,
                'dibuat' => Format::waktu($b->created_at),
                'saring' => ['status' => $b->status],
                'urut' => ['kode' => $b->code, 'dibuat' => $b->created_at?->timestamp, 'volume' => (float) $b->volume_l, 'angkut' => $b->pickups_count, 'status' => __('label.batch')[$b->status] ?? $b->status],
            ]);

        $columns = [
            'kode' => ['label' => __('Batch')],
            'dibuat' => ['label' => __('Dibuat'), 'num' => true],
            'volume' => ['label' => __('Volume'), 'num' => true],
            'angkut' => ['label' => __('Pengangkutan'), 'num' => true],
            'status' => ['label' => __('Status')],
            'menu' => ['label' => __('Aksi'), 'sort' => false, 'num' => true],
        ];

        $siap = Pickup::query()->whereDoesntHave('batches')->selectRaw('count(*) as jumlah, coalesce(sum(volume_l), 0) as liter')->first();

        return view('livewire.pages.batches.index', [
            'total' => $all->count(),
            'filters' => ['status' => $this->pilihanDari($rows, 'status', array_intersect_key(__('label.batch'), $all->countBy('status')->all()))],
            'columns' => $columns,
            'siap' => $siap,
            'simulasi' => Pickup::whereHas('device', fn ($q) => $q->whereIn('source', ['simulator', 'wokwi']))->exists(),
            'rows' => $this->table($this->saring($rows), $columns),
        ])->title('Batch');
    }
}
