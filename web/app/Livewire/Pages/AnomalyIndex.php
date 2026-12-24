<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\SortsAndPaginates;
use App\Models\Anomaly;
use App\Models\Device;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** FR-80: daftar anomali + filter + ubah status & catatan peninjau. */
#[Layout('layouts.app')]
class AnomalyIndex extends Component
{
    use SortsAndPaginates;

    private const STATUSES = ['terbuka' => 'Terbuka', 'ditinjau' => 'Ditinjau', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'];

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'tingkat', except: '')]
    public string $severity = '';

    #[Url(as: 'cari', except: '')]
    public string $search = '';

    public ?int $editingId = null;
    public string $newStatus = 'terbuka';
    public string $notes = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Anomaly::class);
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

    public function resetFilters(): void
    {
        $this->reset('status', 'severity', 'search');
        $this->resetPage();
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
        $this->dispatch('anomaly-updated');
    }

    public function render()
    {
        $rows = $this->scopedQuery()
            ->when($this->severity !== '', fn ($q) => $q->where('severity', $this->severity))
            ->orderByDesc('id')
            ->get()
            ->map(function (Anomaly $a) {
                // Jenis yang belum punya label tetap tampil dengan kodenya.
                $jenis = __('label.anomaly')[$a->code] ?? $a->code;

                return [
                    'anomali' => $a,
                    'jenis' => $jenis,
                    'urut' => [
                        'jenis' => $jenis,
                        'mesin' => $a->device?->swk?->name,
                        'tingkat' => array_search($a->severity, ['high', 'medium', 'low'], true),
                        'status' => array_search($a->status, array_keys(self::STATUSES), true),
                        'waktu' => $a->created_at?->timestamp,
                        'catatan' => $a->notes ?: null,
                    ],
                ];
            })
            ->filter(fn (array $r) => $this->matches($r['jenis'], $r['anomali']->code, $r['anomali']->device?->code, $r['anomali']->device?->swk?->code, $r['anomali']->device?->swk?->name));

        $columns = [
            'jenis' => ['label' => __('Anomali')],
            'mesin' => ['label' => __('Mesin')],
            'tingkat' => ['label' => __('Tingkat')],
            'status' => ['label' => __('Status')],
            'waktu' => ['label' => __('Waktu'), 'num' => true],
            ...($rows->contains('urut.catatan', '!==', null) ? ['catatan' => ['label' => __('Catatan')]] : []),
            'aksi' => ['label' => __('Aksi'), 'sort' => false],
        ];

        return view('livewire.pages.anomalies.index', [
            'total' => $this->scopedQuery()->count(),
            'counts' => ['' => $rows->count()] + $rows->countBy('anomali.status')->all(),
            'columns' => $columns,
            'rows' => $this->table($this->status === '' ? $rows : $rows->where('anomali.status', $this->status), $columns),
            'statuses' => self::STATUSES,
            'editing' => $this->editingId ? $this->scopedQuery()->find($this->editingId) : null,
            'simulasi' => Device::query()->visibleTo(auth()->user())->whereIn('source', ['simulator', 'wokwi'])->exists(),
        ])->title('Anomali');
    }
}
