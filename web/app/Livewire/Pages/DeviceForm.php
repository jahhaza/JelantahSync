<?php

namespace App\Livewire\Pages;

use App\Models\Device;
use App\Models\Swk;
use App\Services\DeviceKeyService;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class DeviceForm extends Component
{
    public ?Device $device = null;
    public $mode = 'create';

    public $swk_id = '';
    public $code = '';
    public $source = 'simulator';
    public $protocol = 'esp-node-v1';
    public $tank_capacity_l;
    public $tank_height_cm;
    public $status = 'active';
    public $firmware_version = null;

    public array $swks = [];

    public function mount(?Device $device = null): void
    {
        $this->authorize($device ? 'update' : 'create', $device ?? Device::class);
        $this->device = $device;
        $this->mode = $this->device ? 'edit' : 'create';
        $this->loadSwks();
        $this->tank_capacity_l = config('jelantahsync.tank.capacity_l');
        $this->tank_height_cm = config('jelantahsync.tank.height_cm');

        if ($this->device) {
            $this->swk_id = (string) $this->device->swk_id;
            $this->code = $this->device->code;
            $this->source = $this->device->source;
            $this->protocol = $this->device->protocol;
            $this->tank_capacity_l = (float) $this->device->tank_capacity_l;
            $this->tank_height_cm = (float) $this->device->tank_height_cm;
            $this->status = $this->device->status;
            $this->firmware_version = $this->device->firmware_version;
        }
    }

    protected function loadSwks(): void
    {
        $q = Swk::where('is_active', true);
        if (! auth()->user()->isAdmin()) {
            $q->whereIn('id', auth()->user()->swks->pluck('id'));
        }
        $this->swks = $q->orderBy('code')->get()->map(fn ($s) => [
            'id' => $s->id, 'code' => $s->code, 'name' => $s->name,
        ])->toArray();
    }

    protected function accessibleSwkQuery()
    {
        $q = Swk::query();
        if (! auth()->user()->isAdmin()) {
            $q->whereIn('id', auth()->user()->swks->pluck('id'));
        }
        return $q;
    }

    protected function accessibleDeviceQuery()
    {
        $q = Device::query();
        if (! auth()->user()->isAdmin()) {
            $q->whereIn('swk_id', auth()->user()->swks->pluck('id'));
        }
        return $q;
    }

    public function rules(): array
    {
        return [
            'swk_id' => ['bail', 'required', 'integer', 'exists:swk,id', function ($attribute, $value, $fail) {
                if ($this->accessibleSwkQuery()->find($value) === null) {
                    $fail(__('SWK tidak tersedia untuk peran Anda.'));
                }
            }],
            'code' => ['required', 'string', 'max:32', Rule::unique('devices', 'code')->ignore($this->device?->id)],
            'source' => ['required', 'in:'.implode(',', array_keys(\App\Models\Device::SOURCES))],
            'protocol' => ['required', 'string', 'max:32'],
            'tank_capacity_l' => ['required', 'numeric', 'between:1,9999'],
            'tank_height_cm' => ['required', 'numeric', 'between:1,9999'],
            'status' => ['required', 'string', 'max:16', 'in:active,inactive,maintenance'],
            'firmware_version' => ['nullable', 'string', 'max:32'],
        ];
    }

    public function save(DeviceKeyService $keys): void
    {
        $this->authorize($this->device ? 'update' : 'create', $this->device ?? Device::class);
        $validated = $this->validate();

        $data = [
            'swk_id' => $validated['swk_id'],
            'code' => $validated['code'],
            'source' => $validated['source'],
            'protocol' => $validated['protocol'],
            'tank_capacity_l' => $validated['tank_capacity_l'],
            'tank_height_cm' => $validated['tank_height_cm'],
            'status' => $validated['status'],
            'firmware_version' => $validated['firmware_version'],
        ];

        if ($this->device) {
            $this->accessibleDeviceQuery()->findOrFail($this->device->id)->update($data);
        } else {
            $device = new Device($data);
            session()->flash('device_key', $keys->create($device));
            $this->dispatch('device-saved');
            $this->redirect(route('devices.show', $device->id), navigate: true);

            return;
        }

        $this->dispatch('device-saved');
        $this->redirect(route('devices.index'), navigate: true);
    }

    public function render()
    {
        return view('livewire.pages.device.form', [
            'device' => $this->device,
            'swks' => $this->swks,
            'isEdit' => $this->mode === 'edit',
        ]);
    }
}
