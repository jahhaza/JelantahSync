<?php

namespace App\Livewire\Pages;

use Livewire\WithPagination;
use App\Models\Device;
use App\Services\SyncLogService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-27: data Log Sync per mesin (ringkasan + daftar event + filter). */
#[Layout('layouts.app')]
class SyncLog extends Component
{
    use WithPagination;

    public $device;
    public string $from = '';
    public string $to = '';
    public string $status = '';
    public string $type = '';

    public function mount($device): void
    {
        $this->authorize('viewAny', Device::class);
        $this->device = Device::query()->visibleTo(auth()->user())->findOrFail($device);
        $this->authorize('viewLog', $this->device);
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['from', 'to', 'status', 'type']);
        $this->resetPage();
    }

    public function render(SyncLogService $service)
    {
        return view('livewire.pages.device.sync-log', [
            'summary' => $service->summary($this->device),
            'rows' => $service->events(['device_id' => $this->device->id, 'from' => $this->from, 'to' => $this->to, 'status' => $this->status, 'type' => $this->type], 20),
            'columns' => collect(['tipe' => __('Tipe'), 'status' => __('Status'), 'alasan' => __('Alasan'), 'sumber' => __('Sumber'), 'mesin' => __('Waktu mesin'), 'server' => __('Diterima server')])
                ->map(fn ($label, $key) => ['label' => $label, 'sort' => false, 'num' => in_array($key, ['mesin', 'server'], true)])->all(),
        ])->title('Log Sync '.$this->device->code);
    }
}
