<?php

namespace App\Livewire\Pages;

use App\Models\Batch;
use App\Services\BatchService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-71: rantai batch -> pengangkutan -> mesin/SWK -> setoran -> kode pedagang. */
#[Layout('layouts.app')]
class BatchShow extends Component
{
    public $batch;
    public array $chain = [];

    public function mount($batch, BatchService $service): void
    {
        $this->authorize('viewAny', Batch::class);
        $this->batch = Batch::findOrFail($batch);
        $this->authorize('view', $this->batch);
        $this->chain = $service->chain($this->batch);
    }

    public function render()
    {
        return view('livewire.pages.batches.show', [
            'batch' => $this->batch,
            'chain' => $this->chain,
        ]);
    }
}
