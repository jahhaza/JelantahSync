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
    public string $tab = '';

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
        $this->reset('tab', 'search', 'swk', 'source', 'lifecycle');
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
                'urut' => [
                    'kode' => $d->code,
                    'kondisi' => array_search($condition, ['red', 'yellow', 'green', 'offline'], true),
                    'isi' => $t?->level_pct,
                    'sync' => $d->last_seen_at?->timestamp,
                    'penuh' => $prediction?->full_at?->timestamp,
                ],
                ...$this->readings($d, $t, $prediction),
            ];
        });

        $filtered = $machines
            ->when($this->swk !== '', fn ($c) => $c->where('device.swk_id', $this->swk))
            ->when($this->source !== '', fn ($c) => $c->where('device.source', $this->source))
            ->when($this->lifecycle !== '', fn ($c) => $c->where('device.status', $this->lifecycle))
            ->when(trim($this->search) !== '', fn ($c) => $c->filter(
                fn (array $m) => str_contains(mb_strtolower("{$m['device']->code} {$m['device']->swk?->code} {$m['device']->swk?->name}"), mb_strtolower(trim($this->search)))
            ));

        $columns = [
            'kode' => ['label' => __('Mesin')],
            'kondisi' => ['label' => __('Kondisi')],
            'isi' => ['label' => __('Isi tangki')],
            'sync' => ['label' => __('Sync terakhir'), 'num' => true],
            'penuh' => ['label' => __('Prediksi penuh'), 'num' => true],
            'aksi' => ['label' => __('Aksi'), 'sort' => false],
        ];

        return view('livewire.pages.device.index', [
            'total' => $all->count(),
            'simulated' => $machines->where('simulasi', true)->count(),
            'counts' => ['' => $filtered->count()] + $filtered->countBy('condition')->all(),
            'columns' => $columns,
            'rows' => $this->table($this->tab === '' ? $filtered : $filtered->where('condition', $this->tab), $columns),
            // Nilai yang paling umum tidak ditulis di tabel, hanya yang berbeda.
            'usual' => collect(['source', 'protocol', 'status'])->mapWithKeys(fn ($f) => [$f => $all->countBy($f)->sortDesc()->keys()->first()]),
            'sources' => $all->pluck('source')->unique(),
            'lifecycles' => $all->pluck('status')->unique(),
            'swks' => Swk::query()->visibleTo(auth()->user())->orderBy('code')->get(['id', 'code', 'name']),
        ])->title('Mesin');
    }
}
