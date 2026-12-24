<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\SortsAndPaginates;
use App\Models\Batch;
use App\Models\Offtaker;
use App\Models\Sale;
use App\Services\BatchSaleService;
use App\Services\BatchService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-71: rantai batch -> pengangkutan -> mesin/SWK -> setoran -> kode pedagang. */
#[Layout('layouts.app')]
class BatchShow extends Component
{
    use SortsAndPaginates;

    public $batch;
    public array $chain = [];
    public ?array $sale = null;
    public array $offtakers = [];

    public string $offtakerId = '';
    public string $pricePerL = '';
    public string $soldAt = '';
    public string $docNo = '';

    public function mount($batch, BatchService $service): void
    {
        $this->authorize('viewAny', Batch::class);
        $this->batch = Batch::findOrFail($batch);
        $this->authorize('view', $this->batch);
        $this->chain = $service->chain($this->batch);
        $this->loadSale();
        if (auth()->user()->can('sell', $this->batch)) {
            $this->offtakers = Offtaker::query()->orderBy('name')->get(['id', 'name', 'price_per_l'])
                ->map(fn (Offtaker $o) => ['id' => $o->id, 'name' => $o->name, 'price_per_l' => $o->price_per_l])->toArray();
        }
    }

    public function loadSale(): void
    {
        $sale = Sale::with('offtaker')->where('batch_id', $this->batch->id)->latest('id')->first();
        $tz = config('jelantahsync.timezone.display');
        $this->sale = $sale ? [
            'offtaker' => $sale->offtaker?->name,
            'price_per_l' => $sale->price_per_l,
            'sold_at' => $sale->sold_at?->copy()->timezone($tz)->translatedFormat('j M Y H.i'),
            'doc_no' => $sale->doc_no,
            'total' => round($sale->price_per_l * (float) $this->batch->volume_l, 2),
        ] : null;
    }

    public function sell(BatchSaleService $saleService): void
    {
        $this->authorize('sell', $this->batch);

        $validated = $this->validate([
            'offtakerId' => ['bail', 'required', 'integer', 'exists:offtakers,id'],
            'pricePerL' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'soldAt' => ['nullable', 'date', 'after:1999-12-31', 'before:2100-01-01'],
            'docNo' => ['nullable', 'string', 'max:64'],
        ]);

        $saleService->sell(
            $this->batch,
            Offtaker::findOrFail($validated['offtakerId']),
            (float) $validated['pricePerL'],
            $validated['soldAt'] ? \Illuminate\Support\Carbon::parse($validated['soldAt'], config('jelantahsync.timezone.display')) : null,
            $validated['docNo'] ?? null,
            auth()->user(),
        );

        $this->batch->refresh();
        $this->reset(['offtakerId', 'pricePerL', 'soldAt', 'docNo']);
        $this->loadSale();
        $this->dispatch('batch-sold');
    }

    public function render()
    {
        $columns = [
            'mesin' => ['label' => __('Mesin')],
            'swk' => ['label' => __('Kode SWK')],
            'diangkut' => ['label' => __('Diangkut'), 'num' => true],
            'volume' => ['label' => __('Volume'), 'num' => true],
            'setoran' => ['label' => __('Setoran'), 'num' => true],
            'pedagang' => ['label' => __('Pedagang')],
        ];
        $rows = collect($this->chain)->map(fn (array $r) => $r + ['urut' => [
            'mesin' => $r['device_code'],
            'swk' => $r['swk_code'],
            'diangkut' => $r['drained_at'],
            'volume' => $r['volume_l'],
            'setoran' => $r['deposits_count'],
            'pedagang' => count($r['vendor_codes']),
        ]]);

        return view('livewire.pages.batches.show', [
            'columns' => $columns,
            'rows' => $this->table($rows, $columns),
            'simulasi' => $this->batch->pickups()->whereHas('device', fn ($q) => $q->whereIn('source', ['simulator', 'wokwi']))->exists(),
            'canSell' => auth()->user()->can('sell', $this->batch),
        ])->title($this->batch->code);
    }
}
