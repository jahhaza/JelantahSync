<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\ReadsMachineState;
use App\Livewire\Concerns\SortsAndPaginates;
use App\Models\Device;
use App\Models\Swk;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class DeviceIndex extends Component
{
    use ReadsMachineState, SortsAndPaginates;

    #[Url(as: 'kondisi', except: '')]
    public string $kondisi = '';

    #[Url(as: 'cari', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $swk = '';

    #[Url(as: 'sumber', except: '')]
    public string $source = '';

    #[Url(as: 'operasional', except: '')]
    public string $lifecycle = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Device::class);
    }

    public function resetFilters(): void
    {
        $this->reset('kondisi', 'search', 'swk', 'source', 'lifecycle');
        $this->resetPage();
    }

    public function destroy(int $id): void
    {
        $device = Device::query()->findOrFail($id);
        $this->authorize('delete', $device);
        $device->delete();
        $this->dispatch('device-deleted');
    }

    public function render()
    {
        $all = Device::with('swk')->visibleTo(auth()->user())->orderBy('code')->get();
        $ids = $all->pluck('id')->all();
        $telemetry = $this->latestTelemetry($ids);
        $predictions = $this->latestPredictions($ids);

        $machines = $all->map(function (Device $d) use ($telemetry, $predictions) {
            $t = $telemetry[$d->id] ?? null;
            $prediction = $predictions[$d->id] ?? null;
            $condition = $this->status($d, $t, $this->isOffline($d));

            return [
                'device' => $d,
                'condition' => $condition,
                'level_pct' => $t?->level_pct,
                'simulasi' => $t?->is_simulated ?? in_array($d->source, ['simulator', 'wokwi'], true),
                'saring' => ['kondisi' => $condition, 'swk' => $d->swk_id, 'source' => $d->source, 'lifecycle' => $d->status],
                'urut' => [
                    'swk' => $d->swk?->name,
                    'kode' => $d->code,
                    'kondisi' => array_search($condition, ['red', 'yellow', 'green', 'offline'], true),
                    'isi' => $t?->level_pct,
                    'sync' => $d->last_seen_at?->timestamp,
                    'penuh' => $prediction?->full_at?->timestamp,
                ],
                ...$this->readings($d, $t, $prediction),
            ];
        });

        $cari = $machines->toBase()->filter(fn (array $m) => $this->matches($m['device']->code, $m['device']->swk?->code, $m['device']->swk?->name));
        $ada = fn (string $field, array $names) => array_intersect_key($names, $all->countBy($field)->all());

        $columns = [
            'swk' => ['label' => __('SWK')],
            'kode' => ['label' => __('Kode mesin')],
            'kondisi' => ['label' => __('Kondisi')],
            'isi' => ['label' => __('Isi tangki')],
            'sync' => ['label' => __('Sync terakhir'), 'num' => true],
            'penuh' => ['label' => __('Prediksi penuh'), 'num' => true],
            'menu' => ['label' => __('Aksi'), 'sort' => false, 'num' => true],
        ];

        return view('livewire.pages.device.index', [
            'total' => $all->count(),
            'simulated' => $machines->where('simulasi', true)->count(),
            'filters' => [
                'kondisi' => $this->pilihanDari($cari, 'kondisi', array_reverse(array_slice(__('label.device'), 0, 3)) + __('label.device')),
                'swk' => $this->pilihanDari($cari, 'swk', $all->pluck('swk')->filter()->sortBy('code')->mapWithKeys(fn (Swk $s) => [$s->id => $s->code.' '.$s->name])),
                'source' => $this->pilihanDari($cari, 'source', $ada('source', Device::SOURCES)),
                'lifecycle' => $this->pilihanDari($cari, 'lifecycle', $ada('status', __('label.lifecycle'))),
            ],
            'columns' => $columns,
            'rows' => $this->table($this->saring($cari), $columns),
            // Nilai yang paling umum tidak ditulis di tabel, hanya yang berbeda.
            'usual' => collect(['source', 'protocol', 'status'])->mapWithKeys(fn ($f) => [$f => $all->countBy($f)->sortDesc()->keys()->first()]),
        ])->title('Mesin');
    }
}
