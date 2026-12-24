<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\SortsAndPaginates;
use App\Models\Anomaly;
use App\Models\Device;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** FR-80: daftar anomali + filter + ubah status & catatan peninjau. */
#[Layout('layouts.app')]
class AnomalyIndex extends Component
{
    use SortsAndPaginates;

    private const STATUSES = ['terbuka' => 'Terbuka', 'ditinjau' => 'Ditinjau', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'];

    private const SEVERITIES = ['high', 'medium', 'low'];

    #[Url(except: '')]
    public string $status = '';

    #[Url(as: 'tingkat', except: '')]
    public string $severity = '';

    #[Url(as: 'jenis', except: '')]
    public string $code = '';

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
        $this->reset('status', 'severity', 'code', 'search');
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

    /** Cocok dengan tab status, tingkat, dan jenis yang dipilih. $kecuali: filter yang diabaikan, untuk menghitung jumlah di pilihannya sendiri. */
    private function cocok(array $r, string $kecuali = ''): bool
    {
        foreach (['status', 'severity', 'code'] as $f) {
            if ($f !== $kecuali && $this->$f !== '' && $r['anomali']->$f !== $this->$f) {
                return false;
            }
        }

        return true;
    }

    /** Semua anomali yang cocok dengan pencarian: tingkat tertinggi dulu, lalu yang terbaru. */
    private function rows(): Collection
    {
        return $this->scopedQuery()
            ->with(['vendor', 'reviewer'])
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
                        'tingkat' => array_search($a->severity, self::SEVERITIES, true),
                        'waktu' => $a->created_at?->timestamp,
                    ],
                ];
            })
            ->filter(fn (array $r) => $this->matches($r['jenis'], $r['anomali']->code, $r['anomali']->device?->code, $r['anomali']->device?->swk?->code, $r['anomali']->device?->swk?->name))
            ->sortBy([['urut.tingkat', 'asc'], ['urut.waktu', 'desc'], ['anomali.id', 'desc']])
            ->values();
    }

    /** Jenis yang ada datanya: kode => [teks, jumlah, tingkat], tingkat tertinggi dulu, lalu yang terbanyak. */
    private function types(Collection $rows): array
    {
        $types = $rows->groupBy('anomali.code')
            ->map(fn (Collection $isi) => [$isi->first()['jenis'], $isi->count(), $isi->first()['anomali']->severity])
            ->sort(fn (array $a, array $b) => [array_search($a[2], self::SEVERITIES, true), -$a[1]] <=> [array_search($b[2], self::SEVERITIES, true), -$b[1]])
            ->all();

        // Jenis yang sedang dipilih tetap tampil walau jumlahnya 0, supaya bisa dilepas.
        return $this->code === '' ? $types : $types + [$this->code => [__('label.anomaly')[$this->code] ?? $this->code, 0, 'low']];
    }

    public function render()
    {
        $cari = $this->rows();
        $tanpa = fn (string $filter) => $cari->filter(fn (array $r) => $this->cocok($r, $filter));
        $columns = [
            'jenis' => ['label' => __('Anomali')],
            'mesin' => ['label' => __('Mesin')],
            'tingkat' => ['label' => __('Tingkat')],
            'waktu' => ['label' => __('Waktu'), 'num' => true],
            'aksi' => ['label' => __('Aksi'), 'sort' => false],
        ];

        return view('livewire.pages.anomalies.index', [
            'total' => $this->scopedQuery()->count(),
            // Tiap jumlah mengikuti filter lain, jadi sama dengan isi tabel bila pilihannya ditekan.
            'counts' => ['' => $tanpa('status')->count()] + $tanpa('status')->countBy('anomali.status')->all(),
            'levels' => $tanpa('severity')->countBy('anomali.severity')->all(),
            'types' => $this->types($tanpa('code')),
            'columns' => $columns,
            'rows' => $this->table($tanpa(''), $columns),
            'statuses' => self::STATUSES,
            'editing' => $this->editingId ? $this->scopedQuery()->find($this->editingId) : null,
            'simulasi' => Device::query()->visibleTo(auth()->user())->whereIn('source', ['simulator', 'wokwi'])->exists(),
        ])->title('Anomali');
    }
}
