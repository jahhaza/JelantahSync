<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\SortsAndPaginates;
use App\Models\Anomaly;
use App\Models\Device;
use App\Support\Format;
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

    /** Baris per halaman. */
    #[Url(except: '10')]
    public string $tampil = '10';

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

    /** Cocok dengan jenis, tingkat, dan status yang dipilih. $kecuali: filter yang diabaikan, untuk menghitung jumlah di pilihannya sendiri. */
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
                        'swk' => $a->device?->swk?->name,
                        'mesin' => $a->device?->code,
                        'tingkat' => array_search($a->severity, self::SEVERITIES, true),
                        'status' => array_search($a->status, array_keys(self::STATUSES), true),
                        'waktu' => $a->created_at?->timestamp,
                    ],
                ];
            })
            ->filter(fn (array $r) => $this->matches($r['jenis'], $r['anomali']->code, $r['anomali']->device?->code, $r['anomali']->device?->swk?->code, $r['anomali']->device?->swk?->name))
            ->sortBy([['urut.tingkat', 'asc'], ['urut.waktu', 'desc'], ['anomali.id', 'desc']])
            ->values();
    }

    /** Pilihan satu dropdown beserta jumlahnya. Jumlah mengikuti filter lain, jadi sama dengan isi tabel bila pilihannya diambil. */
    private function options(Collection $rows, string $field, array $names): array
    {
        $count = $rows->countBy('anomali.'.$field);

        return collect(['' => __('Semua')] + $names)
            ->map(fn (string $name, string $key) => $name.' ('.Format::angka($key === '' ? $rows->count() : $count[$key] ?? 0).')')
            ->all();
    }

    public function render()
    {
        $cari = $this->rows();
        $tanpa = fn (string $filter) => $cari->filter(fn (array $r) => $this->cocok($r, $filter));
        // Jenis yang ada datanya: tingkat tertinggi dulu, lalu yang terbanyak. Jenis terpilih tetap ada walau jumlahnya 0.
        $jenis = $tanpa('code')->groupBy('anomali.code')
            ->sort(fn (Collection $a, Collection $b) => [$a[0]['urut']['tingkat'], -$a->count()] <=> [$b[0]['urut']['tingkat'], -$b->count()])
            ->map(fn (Collection $isi) => $isi[0]['jenis'])->all();
        if ($this->code !== '') {
            $jenis += [$this->code => __('label.anomaly')[$this->code] ?? $this->code];
        }
        $columns = [
            'jenis' => ['label' => __('Anomali')],
            'keterangan' => ['label' => __('Keterangan'), 'sort' => false],
            'swk' => ['label' => __('SWK')],
            'mesin' => ['label' => __('Kode mesin')],
            'tingkat' => ['label' => __('Tingkat')],
            'status' => ['label' => __('Status')],
            'waktu' => ['label' => __('Waktu'), 'num' => true],
            'menu' => ['label' => __('Aksi'), 'sort' => false, 'num' => true],
        ];

        return view('livewire.pages.anomalies.index', [
            'total' => $this->scopedQuery()->count(),
            'filters' => [
                'code' => $this->options($tanpa('code'), 'code', $jenis),
                'severity' => $this->options($tanpa('severity'), 'severity', __('label.severity')),
                'status' => $this->options($tanpa('status'), 'status', self::STATUSES),
            ],
            'columns' => $columns,
            'rows' => $this->table($tanpa(''), $columns, in_array($this->tampil, ['25', '50'], true) ? (int) $this->tampil : 10),
            'statuses' => self::STATUSES,
            'editing' => $this->editingId ? $this->scopedQuery()->find($this->editingId) : null,
            'simulasi' => Device::query()->visibleTo(auth()->user())->whereIn('source', ['simulator', 'wokwi'])->exists(),
        ])->title('Anomali');
    }
}
