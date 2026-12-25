<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\SortsAndPaginates;
use App\Models\Device;
use App\Services\SyncLogService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-27: data Log Sync per mesin (ringkasan + daftar event + filter). */
#[Layout('layouts.app')]
class SyncLog extends Component
{
    use SortsAndPaginates;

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

    public function resetFilters(): void
    {
        $this->reset(['from', 'to', 'status', 'type']);
        $this->resetPage();
    }

    public function render(SyncLogService $service)
    {
        $filters = ['device_id' => $this->device->id, 'from' => $this->from, 'to' => $this->to, 'status' => $this->status, 'type' => $this->type];

        return view('livewire.pages.device.sync-log', [
            'summary' => $service->summary($this->device),
            'rows' => $service->events($filters, $this->perPage()),
            'filters' => [
                'type' => $this->pilihan('type', $service->counts(['type' => ''] + $filters, 'type'), __('label.event')),
                'status' => $this->pilihan('status', $service->counts(['status' => ''] + $filters, 'ingest_status'), __('label.ingest')),
            ],
            'columns' => collect(['tipe' => __('Tipe'), 'nomor' => __('Nomor data'), 'status' => __('Status'), 'alasan' => __('Alasan'), 'mesin' => __('Waktu mesin'), 'server' => __('Diterima server')])
                ->map(fn ($label, $key) => ['label' => $label, 'sort' => false, 'num' => in_array($key, ['nomor', 'mesin', 'server'], true)])->all(),
        ])->title('Log Sync '.$this->device->code);
    }
}
