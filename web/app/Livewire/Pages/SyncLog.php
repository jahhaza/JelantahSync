<?php

namespace App\Livewire\Pages;

use App\Models\Device;
use App\Services\SyncLogService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-27: data Log Sync per mesin (ringkasan + daftar event + filter). */
#[Layout('layouts.app')]
class SyncLog extends Component
{
    public $device;
    public array $summary = [];
    public string $from = '';
    public string $to = '';
    public string $status = '';
    public string $type = '';

    public int $page = 1;
    public array $rows = [];
    public int $total = 0;
    public int $lastPage = 1;
    public array $types = [];

    public function mount($device, SyncLogService $service): void
    {
        $this->authorize('viewAny', Device::class);
        $this->device = Device::query()->visibleTo(auth()->user())->findOrFail($device);
        $this->authorize('viewLog', $this->device);
        $this->types = ['deposit', 'drain', 'telemetry'];
        $this->load($service);
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['from', 'to', 'status', 'type'], true)) {
            $this->page = 1;
            $this->load(app(SyncLogService::class));
        }
    }

    public function setPage(int $page): void
    {
        $this->page = max(1, $page);
        $this->load(app(SyncLogService::class));
    }

    protected function load(SyncLogService $service): void
    {
        $this->summary = $service->summary($this->device);

        \Illuminate\Pagination\Paginator::currentPageResolver(fn () => $this->page);
        $paginator = $service->events([
            'device_id' => $this->device->id,
            'from' => $this->from,
            'to' => $this->to,
            'status' => $this->status,
            'type' => $this->type,
        ], 50);
        \Illuminate\Pagination\Paginator::currentPageResolver(fn () => \Illuminate\Pagination\Paginator::resolveCurrentPage('page'));

        $this->total = $paginator->total();
        $this->lastPage = max(1, $paginator->lastPage());
        $this->rows = collect($paginator->items())->map(fn ($e) => [
            'id' => $e['id'],
            'seq' => $e['seq'],
            'type' => $e['type'],
            'status' => $e['status'],
            'reason' => $e['reason'],
            'received_at' => $e['received_at'],
            'device_ts' => $e['device_ts'],
            'source' => $e['source'],
            'is_simulated' => $e['is_simulated'],
        ])->all();
    }

    public function render()
    {
        return view('livewire.pages.device.sync-log', [
            'device' => $this->device,
            'summary' => $this->summary,
            'rows' => $this->rows,
            'total' => $this->total,
            'page' => $this->page,
            'lastPage' => $this->lastPage,
            'types' => $this->types,
        ]);
    }
}
