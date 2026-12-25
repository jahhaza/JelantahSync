<?php

namespace App\Livewire\Pages;

use App\Models\Vendor;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class VendorForm extends Component
{
    public ?Vendor $vendor = null;
    public $mode = 'create';

    public $swk_id = '';
    public $code = '';
    public $stall_no = null;
    public $food_type = null;
    public $is_active = true;

    public array $swks = [];

    public function mount($vendor = null): void
    {
        $this->vendor = $vendor instanceof Vendor ? $vendor : ($vendor ? Vendor::find($vendor) : null);
        $this->authorize($this->vendor ? 'update' : 'create', $this->vendor ?? Vendor::class);
        $this->mode = $this->vendor ? 'edit' : 'create';
        $this->loadSwks();

        if ($this->vendor) {
            $this->swk_id = (string) $this->vendor->swk_id;
            $this->code = $this->vendor->code;
            $this->stall_no = $this->vendor->stall_no;
            $this->food_type = $this->vendor->food_type;
            $this->is_active = (bool) $this->vendor->is_active;
        }
    }

    protected function loadSwks(): void
    {
        $q = \App\Models\Swk::where('is_active', true);
        if (! auth()->user()->isAdmin()) {
            $q->whereIn('id', auth()->user()->swks->pluck('id'));
        }
        $this->swks = $q->orderBy('code')->get()->map(fn ($s) => [
            'id' => $s->id, 'code' => $s->code, 'name' => $s->name,
        ])->toArray();
    }

    protected function accessibleSwkQuery()
    {
        $q = \App\Models\Swk::query();
        if (! auth()->user()->isAdmin()) {
            $q->whereIn('id', auth()->user()->swks->pluck('id'));
        }
        return $q;
    }

    protected function accessibleVendorQuery()
    {
        $q = Vendor::query();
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
            'code' => ['required', 'string', 'max:32', Rule::unique('vendors', 'code')->ignore($this->vendor?->id)],
            'stall_no' => ['nullable', 'string', 'max:16'],
            'food_type' => ['nullable', 'string', 'max:64'],
            'is_active' => ['boolean'],
        ];
    }

    public function save(): void
    {
        $this->authorize($this->vendor ? 'update' : 'create', $this->vendor ?? Vendor::class);
        $validated = $this->validate();

        $data = [
            'swk_id' => $validated['swk_id'],
            'code' => $validated['code'],
            'stall_no' => $validated['stall_no'],
            'food_type' => $validated['food_type'],
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ];

        if ($this->vendor) {
            $this->accessibleVendorQuery()->findOrFail($this->vendor->id)->update($data);
        } else {
            Vendor::create($data);
        }

        $this->dispatch('vendor-saved');
        $this->redirect(route('vendors.index'), navigate: true);
    }

    public function render()
    {
        return view('livewire.pages.vendors.form', [
            'vendor' => $this->vendor,
            'swks' => $this->swks,
            'isEdit' => $this->mode === 'edit',
        ]);
    }
}
