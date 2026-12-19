<?php

namespace App\Livewire\Pages;

use App\Models\Vendor;
use App\Services\PointRedemptionService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-52/53: detail pedagang — saldo poin, riwayat, form tukar poin manual. */
#[Layout('layouts.app')]
class VendorShow extends Component
{
    public $vendor;
    public int $balance = 0;
    public array $ledger = [];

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
        $tz = config('jelantahsync.timezone.display');
        $this->balance = $service->balance($this->vendor);
        $this->ledger = $this->vendor->ledger()->orderByDesc('id')->limit(50)->get()
            ->map(fn ($row) => [
                'id' => $row->id,
                'created_at' => $row->created_at?->copy()->timezone($tz)->format('d M Y H:i'),
                'delta' => (int) $row->delta,
                'reason' => $row->reason,
                'ref' => $row->ref,
            ])->toArray();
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
        return view('livewire.pages.vendors.show', [
            'vendor' => $this->vendor,
            'balance' => $this->balance,
            'ledger' => $this->ledger,
            'canRedeem' => auth()->user()->can('redeem', $this->vendor),
        ]);
    }
}
