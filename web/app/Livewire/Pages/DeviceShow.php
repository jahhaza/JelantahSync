<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\ReadsMachineState;
use App\Models\Device;
use App\Models\Telemetry;
use App\Services\DeviceKeyService;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class DeviceShow extends Component
{
    use ReadsMachineState;

    public $device;
    public $activeTab = 'detail';
    /** Plaintext kunci hanya hidup di memori request ini (FR-13: tampil sekali). */
    public ?string $shownKey = null;

    public function mount($device): void
    {
        $this->authorize('viewAny', Device::class);
        $this->device = Device::query()->visibleTo(auth()->user())->findOrFail($device);
        $this->authorize('view', $this->device);
        $this->shownKey = session()->pull('device_key');
    }

    /** Rata-rata isi per hari WIB, tujuh hari terakhir: [tanggal, persen atau null]. */
    protected function levelDays(): array
    {
        $tz = config('jelantahsync.timezone.display');
        $start = now($tz)->startOfDay()->subDays(6);
        $byDate = Telemetry::where('device_id', $this->device->id)
            ->where('device_ts', '>=', $start->copy()->utc())
            ->get(['device_ts', 'level_pct'])
            ->groupBy(fn ($t) => $t->device_ts->copy()->timezone($tz)->toDateString());

        return array_map(function (int $i) use ($start, $byDate) {
            $day = $start->copy()->addDays($i);

            return [$day->translatedFormat('j M'), $byDate->get($day->toDateString())?->avg('level_pct')];
        }, range(0, 6));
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

    public function render()
    {
        $telemetry = $this->latestTelemetry([$this->device->id])[$this->device->id] ?? null;
        $prediction = $this->latestPredictions([$this->device->id])[$this->device->id] ?? null;

        return view('livewire.pages.device.show', [
            'days' => $this->levelDays(),
            'condition' => $this->status($this->device, $telemetry, $this->isOffline($this->device)),
            'pct' => $telemetry?->level_pct,
            'state' => $this->readings($this->device, $telemetry, $prediction),
        ])->title($this->device->code);
    }
}
