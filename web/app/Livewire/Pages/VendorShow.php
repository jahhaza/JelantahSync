<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\SortsAndPaginates;
use App\Support\Format;
use App\Models\Deposit;
use App\Models\Vendor;
use App\Services\PointRedemptionService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-52/53: detail pedagang — saldo poin, riwayat, form tukar poin manual. */
#[Layout('layouts.app')]
class VendorShow extends Component
{
    use SortsAndPaginates;

    public $vendor;
    public int $balance = 0;

    public string $points = '';
    public string $ref = '';
    public string $note = '';

    public function mount($vendor, PointRedemptionService $service): void
    {
        $this->authorize('viewAny', Vendor::class);
        $q = Vendor::with('swk');
        if (! auth()->user()->isAdmin()) {
            $q->whereIn('swk_id', auth()->user()->swks->pluck('id'));
        }
        $this->vendor = $q->findOrFail($vendor);
        $this->authorize('view', $this->vendor);
        $this->load($service);
    }

    public function load(PointRedemptionService $service): void
    {
        $this->balance = $service->balance($this->vendor);
    }

    public function redeem(PointRedemptionService $service): void
    {
        $this->authorize('redeem', $this->vendor);

        $validated = $this->validate([
            'points' => ['required', 'integer', 'min:1'],
            'ref' => ['required', 'string', 'max:64'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $service->redeem($this->vendor, (int) $validated['points'], $validated['ref'], auth()->user(), $validated['note'] ?? null);

        $this->reset(['points', 'ref', 'note']);
        $this->load($service);
        $this->dispatch('points-redeemed');
    }

    public function render()
    {
        $columns = [
            'alasan' => ['label' => __('Keterangan')],
            'ref' => ['label' => __('Ref')],
            'poin' => ['label' => __('Poin'), 'num' => true],
            'waktu' => ['label' => __('Waktu'), 'num' => true],
        ];
        $rows = $this->vendor->ledger()->orderByDesc('id')->limit(50)->get()->toBase()
            ->map(fn ($row) => [
                'id' => $row->id,
                'ref' => $row->ref,
                'waktu' => Format::waktu($row->created_at),
                'urut' => ['alasan' => __('label.points')[$row->reason] ?? $row->reason, 'ref' => $row->ref, 'poin' => (int) $row->delta, 'waktu' => $row->created_at?->timestamp],
            ]);

        return view('livewire.pages.vendors.show', [
            'columns' => $columns,
            'rows' => $this->table($rows, $columns),
            'simulasi' => Deposit::where('vendor_id', $this->vendor->id)->whereHas('device', fn ($q) => $q->whereIn('source', ['simulator', 'wokwi']))->exists(),
            'canRedeem' => auth()->user()->can('redeem', $this->vendor),
        ])->title($this->vendor->code);
    }
}
