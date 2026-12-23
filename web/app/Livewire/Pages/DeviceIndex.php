<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\ReadsMachineState;
use App\Models\Device;
use App\Models\Swk;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class DeviceIndex extends Component
{
    use ReadsMachineState;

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

        $filtered = $all
            ->when($this->swk !== '', fn ($c) => $c->where('swk_id', $this->swk))
            ->when($this->source !== '', fn ($c) => $c->where('source', $this->source))
            ->when($this->lifecycle !== '', fn ($c) => $c->where('status', $this->lifecycle))
            ->when(trim($this->search) !== '', fn ($c) => $c->filter(
                fn (Device $d) => str_contains(mb_strtolower("$d->code {$d->swk?->code} {$d->swk?->name}"), mb_strtolower(trim($this->search)))
            ))
            ->map(fn (Device $d) => [
                'device' => $d,
                'condition' => $this->status($d, $telemetry[$d->id] ?? null, $this->isOffline($d)),
                'simulasi' => ($telemetry[$d->id] ?? null)?->is_simulated ?? in_array($d->source, ['simulator', 'wokwi'], true),
                ...$this->readings($d, $telemetry[$d->id] ?? null, $predictions[$d->id] ?? null),
            ]);

        return view('livewire.pages.device.index', [
            'total' => $all->count(),
            'counts' => ['' => $filtered->count()] + $filtered->countBy('condition')->all(),
            'rows' => $this->tab === '' ? $filtered : $filtered->where('condition', $this->tab),
            'swks' => Swk::query()->visibleTo(auth()->user())->orderBy('code')->get(['id', 'code', 'name']),
        ])->title('Mesin');
    }
}
