<?php

namespace App\Livewire\Pages;

use App\Models\Anomaly;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-80: daftar anomali + filter + ubah status & catatan peninjau. */
#[Layout('layouts.app')]
class AnomalyIndex extends Component
{
    public string $status = '';
    public string $severity = '';
    public array $rows = [];

    public ?int $editingId = null;
    public string $newStatus = 'terbuka';
    public string $notes = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Anomaly::class);
        $this->load();
    }

    /** @return \Illuminate\Database\Eloquent\Builder<Anomaly> */
    protected function scopedQuery()
    {
        $q = Anomaly::query()->with('device.swk');
        $user = auth()->user();
        if (! $user->isAdmin()) {
            $q->whereHas('device', fn ($d) => $d->whereIn('swk_id', $user->swks()->select('swk_id')));
        }

        return $q;
    }

    public function load(): void
    {
        $q = $this->scopedQuery()->orderByDesc('id');
        if ($this->status !== '') {
            $q->where('status', $this->status);
        }
        if ($this->severity !== '') {
            $q->where('severity', $this->severity);
        }

        $this->rows = $q->get()->map(fn (Anomaly $a) => [
            'id' => $a->id,
            'code' => $a->code,
            'severity' => $a->severity,
            'status' => $a->status,
            'device_code' => $a->device?->code,
            'swk_code' => $a->device?->swk?->code,
            'notes' => $a->notes,
            'detail' => $a->detail,
            'created_at' => $a->created_at?->timezone(config('jelantahsync.timezone.display'))->format('d M Y H:i'),
        ])->toArray();
    }

    public function updatedStatus(): void
    {
        $this->load();
    }

    public function updatedSeverity(): void
    {
        $this->load();
    }

    public function edit(int $id): void
    {
        $anomaly = $this->scopedQuery()->findOrFail($id);
        $this->authorize('update', $anomaly);
        $this->editingId = $anomaly->id;
        $this->newStatus = $anomaly->status;
        $this->notes = (string) $anomaly->notes;
    }

    public function cancel(): void
    {
        $this->editingId = null;
        $this->notes = '';
        $this->newStatus = 'terbuka';
    }

    public function save(): void
    {
        $validated = $this->validate([
            'newStatus' => ['required', 'in:terbuka,ditinjau,selesai,ditolak'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $anomaly = $this->scopedQuery()->findOrFail($this->editingId);
        $this->authorize('update', $anomaly);

        $anomaly->update([
            'status' => $validated['newStatus'],
            'notes' => $validated['notes'],
            'reviewed_by' => $validated['newStatus'] === 'terbuka' ? null : auth()->id(),
            'reviewed_at' => $validated['newStatus'] === 'terbuka' ? null : now(),
        ]);

        $this->cancel();
        $this->load();
        $this->dispatch('anomaly-updated');
    }

    public function render()
    {
        return view('livewire.pages.anomalies.index', [
            'rows' => $this->rows,
            'statuses' => ['terbuka' => 'Terbuka', 'ditinjau' => 'Ditinjau', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'],
        ]);
    }
}
