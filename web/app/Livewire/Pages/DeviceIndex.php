<?php

namespace App\Livewire\Pages;

use App\Models\Device;
use App\Models\Swk;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class DeviceIndex extends Component
{
    public array $devices = [];
    public array $swks = [];

    public function mount(): void
    {
        $this->authorize('viewAny', Device::class);
        $this->load();
    }

    protected function swkQuery()
    {
        return Swk::query()->visibleTo(auth()->user());
    }

    public function load(): void
    {
        $this->swks = $this->swkQuery()->orderBy('code')->get()->map(fn ($s) => [
            'id' => $s->id, 'code' => $s->code, 'name' => $s->name,
        ])->toArray();

        $this->devices = Device::with('swk')->visibleTo(auth()->user())->orderBy('code')->get()->map(fn ($d) => [
            'id' => $d->id,
            'code' => $d->code,
            'swk_id' => $d->swk_id,
            'swk_code' => $d->swk?->code,
            'swk_name' => $d->swk?->name,
            'source' => $d->source,
            'protocol' => $d->protocol,
            'status' => $d->status,
            'tank_capacity_l' => $d->tank_capacity_l,
            'tank_height_cm' => $d->tank_height_cm,
            'last_seen_at' => $d->last_seen_at?->format('Y-m-d H:i:s'),
            'firmware_version' => $d->firmware_version,
            'rssi_last' => $d->rssi_last,
            'last_queue_len' => $d->last_queue_len,
        ])->toArray();
    }

    public function destroy(int $id): void
    {
        $device = Device::query()->findOrFail($id);
        $this->authorize('delete', $device);
        $device->delete();
        $this->load();
        $this->dispatch('device-deleted');
    }

    public function render()
    {
        return view('livewire.pages.device.index', [
            'devices' => $this->devices,
            'swks' => $this->swks,
        ]);
    }
}
