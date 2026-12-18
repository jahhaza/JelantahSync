<?php

namespace App\Livewire\Pages;

use App\Models\Swk;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class SwkForm extends Component
{
    public ?Swk $swk = null;
    public $mode = 'create';

    public $code = '';
    public $name = '';
    public $address = null;
    public $district = null;
    public $active_stalls = 0;
    public $open_hours = '16:00-23:00';
    public $signal_quality = null;
    public $data_source = null;
    public $is_active = true;
    public $lat = null;
    public $lng = null;

    public function mount(?Swk $swk = null): void
    {
        $this->authorizeAdmin();
        // Muat ulang dengan scope koordinat agar lat/lng tersedia untuk peta.
        $this->swk = $swk ? Swk::withCoordinates()->find($swk->id) : null;
        $this->mode = $this->swk ? 'edit' : 'create';
        if ($this->swk) {
            $this->code = $this->swk->code;
            $this->name = $this->swk->name;
            $this->address = $this->swk->address;
            $this->district = $this->swk->district;
            $this->active_stalls = (int) $this->swk->active_stalls;
            $this->open_hours = $this->swk->open_hours;
            $this->signal_quality = $this->swk->signal_quality;
            $this->data_source = $this->swk->data_source;
            $this->is_active = (bool) $this->swk->is_active;
            $this->lat = $this->swk->lat;
            $this->lng = $this->swk->lng;
        }
    }

    protected function authorizeAdmin(): void
    {
        abort_if(! auth()->user()->isAdmin(), 403);
    }

    protected function authorizeMaster(): void
    {
        abort_if(auth()->user()->role === 'collector', 403);
    }

    protected function accessibleQuery()
    {
        $q = Swk::query();
        if (! auth()->user()->isAdmin()) {
            $q->whereIn('id', auth()->user()->swks->pluck('id'));
        }
        return $q;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:32', Rule::unique('swk', 'code')->ignore($this->swk?->id)],
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'district' => ['nullable', 'string'],
            'active_stalls' => ['nullable', 'integer', 'min:0'],
            'open_hours' => ['nullable', 'string', 'max:32'],
            'signal_quality' => ['nullable', 'string', 'max:16'],
            'data_source' => ['nullable', 'string', 'max:32'],
            'is_active' => ['boolean'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ];
    }

    public function save(): void
    {
        $this->authorizeMaster();
        $validated = $this->validate();

        $data = [
            'code' => $validated['code'],
            'name' => $validated['name'],
            'address' => $validated['address'],
            'district' => $validated['district'],
            'active_stalls' => $validated['active_stalls'] ?? 0,
            'open_hours' => $validated['open_hours'] ?? '16:00-23:00',
            'signal_quality' => $validated['signal_quality'],
            'data_source' => $validated['data_source'],
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ];

        if ($this->swk) {
            $this->accessibleQuery()->findOrFail($this->swk->id)->update($data);
            $swk = $this->swk;
        } else {
            $swk = Swk::create($data);
        }

        DB::statement(
            'UPDATE swk SET location = ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography WHERE id = ?',
            [(float) $validated['lng'], (float) $validated['lat'], $swk->id],
        );

        $this->dispatch('swk-saved');
        $this->redirect(route('swk.index'), navigate: true);
    }

    public function render()
    {
        return view('livewire.pages.swk.form', [
            'swk' => $this->swk,
            'isEdit' => $this->mode === 'edit',
        ]);
    }
}
