<?php

namespace App\Livewire\Pages;

use App\Models\Device;
use App\Models\Telemetry;
use App\Services\DeviceKeyService;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class DeviceShow extends Component
{
    public $device;
    public array $chartLabels = [];
    public array $chartData = [];
    public $activeTab = 'detail';
    /** Plaintext kunci hanya hidup di memori request ini (FR-13: tampil sekali). */
    public ?string $shownKey = null;

    public function mount($device): void
    {
        $this->authorize('viewAny', Device::class);
        $this->device = Device::query()->visibleTo(auth()->user())->findOrFail($device);
        $this->authorize('view', $this->device);
        $this->shownKey = session()->pull('device_key');
        $this->loadChart();
    }

    protected function loadChart(): void
    {
        $from = Carbon::now()->subDays(6)->startOfDay();
        $rows = Telemetry::where('device_id', $this->device->id)
            ->where('device_ts', '>=', $from)
            ->orderBy('device_ts')
            ->get(['device_ts', 'level_pct']);

        $byDate = [];
        foreach ($rows as $row) {
            $date = Carbon::parse($row->device_ts)->timezone(config('jelantahsync.timezone.display', 'Asia/Jakarta'))->format('Y-m-d');
            if (! isset($byDate[$date])) {
                $byDate[$date] = ['sum' => 0, 'n' => 0];
            }
            $byDate[$date]['sum'] += (float) $row->level_pct;
            $byDate[$date]['n'] += 1;
        }

        $this->chartLabels = [];
        $this->chartData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->timezone(config('jelantahsync.timezone.display', 'Asia/Jakarta'))->format('Y-m-d');
            $this->chartLabels[] = $date;
            $this->chartData[] = isset($byDate[$date]) ? round($byDate[$date]['sum'] / $byDate[$date]['n'], 1) : null;
        }
    }

    public function sourceLabel(): string
    {
        return \App\Models\Device::SOURCES[$this->device->source] ?? strtoupper((string) $this->device->source);
    }

    public function rotateKey(DeviceKeyService $service): void
    {
        $this->authorize('update', $this->device);
        $this->shownKey = $service->rotate($this->device);
        $this->device->refresh();
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function lastSeenWib(): ?string
    {
        if (! $this->device->last_seen_at) {
            return null;
        }
        return Carbon::parse($this->device->last_seen_at)
            ->timezone(config('jelantahsync.timezone.display', 'Asia/Jakarta'))
            ->format('d M Y H:i WIB');
    }

    public function statusColor(): string
    {
        return match ($this->device->status) {
            'active' => 'bg-green-100 text-green-800',
            'maintenance' => 'bg-yellow-100 text-yellow-800',
            default => 'bg-gray-100 text-gray-600',
        };
    }

    public function render()
    {
        return view('livewire.pages.device.show', [
            'device' => $this->device,
            'chartLabels' => $this->chartLabels,
            'chartData' => $this->chartData,
            'shownKey' => $this->shownKey,
        ]);
    }
}
