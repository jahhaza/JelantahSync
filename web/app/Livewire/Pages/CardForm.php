<?php

namespace App\Livewire\Pages;

use App\Models\Card;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Attributes\Layout;

#[Layout('layouts.app')]
class CardForm extends Component
{
    public ?Card $card = null;
    public $mode = 'create';

    public $uid = '';
    public $vendor_id = '';
    public $holder_type = 'vendor';
    public $collector_id = '';
    public $is_active = true;

    public array $vendors = [];

    /** Kartu collector hanya didaftarkan admin. */
    public array $collectors = [];

    public function mount($card = null): void
    {
        $this->card = $card instanceof Card ? $card : ($card ? Card::find($card) : null);
        $this->authorize($this->card ? 'update' : 'create', $this->card ?? Card::class);
        $this->mode = $this->card ? 'edit' : 'create';
        $this->loadVendors();
        if (auth()->user()->isAdmin()) {
            $this->collectors = User::where('role', 'collector')->orderBy('name')->get(['id', 'name', 'email'])->toArray();
        }

        if ($this->card) {
            $this->uid = $this->card->uid;
            $this->holder_type = $this->card->holder_type;
            $this->vendor_id = $this->card->holder_type === 'vendor' ? (string) $this->card->holder_id : '';
            $this->collector_id = $this->card->holder_type === 'collector' ? (string) $this->card->holder_id : '';
            $this->is_active = (bool) $this->card->is_active;
        }
    }

    protected function loadVendors(): void
    {
        $q = Vendor::where('is_active', true);
        if (! auth()->user()->isAdmin()) {
            $q->whereIn('swk_id', auth()->user()->swks->pluck('id'));
        }
        $this->vendors = $q->orderBy('code')->get()->map(fn ($v) => [
            'id' => $v->id, 'code' => $v->code, 'swk_code' => $v->swk?->code,
        ])->toArray();
    }

    protected function accessibleVendorQuery()
    {
        $q = Vendor::query();
        if (! auth()->user()->isAdmin()) {
            $q->whereIn('swk_id', auth()->user()->swks->pluck('id'));
        }
        return $q;
    }

    protected function accessibleCardQuery()
    {
        if (auth()->user()->isAdmin()) {
            return Card::query();
        }
        // holder() bukan relasi Eloquent → filter lewat id pedagang di SWK yang ditugaskan.
        return Card::where('holder_type', 'vendor')
            ->whereIn('holder_id', Vendor::whereIn('swk_id', auth()->user()->swks->pluck('id'))->select('id'));
    }

    public function rules(): array
    {
        return [
            'uid' => [
                'required', 'string', 'max:32',
                function ($attribute, $value, $fail) {
                    $normalized = Card::normalizeUid($value);
                    if ($normalized === '' || ! ctype_xdigit($normalized)) {
                        $fail(__('UID harus berupa heksadesimal (0-9, A-F).'));
                    }
                },
                // Dibandingkan setelah normalisasi (04:a1:b2:c3 == 04A1B2C3), bukan teks mentah.
                function ($attribute, $value, $fail) {
                    $taken = Card::where('uid_hash', Card::hashUid($value))
                        ->when($this->card, fn ($q) => $q->whereKeyNot($this->card->id))
                        ->exists();
                    if ($taken) {
                        $fail(__('UID kartu sudah terdaftar.'));
                    }
                },
            ],
            'holder_type' => ['required', Rule::in(auth()->user()->isAdmin() ? ['vendor', 'collector'] : ['vendor'])],
            'collector_id' => ['bail', 'exclude_unless:holder_type,collector', 'required', 'integer', Rule::exists('users', 'id')->where('role', 'collector')],
            'vendor_id' => ['bail', 'exclude_unless:holder_type,vendor', 'required', 'integer', 'exists:vendors,id', function ($attribute, $value, $fail) {
                if ($this->accessibleVendorQuery()->find($value) === null) {
                    $fail(__('Pedagang tidak tersedia untuk peran Anda.'));
                }
            }],
            'is_active' => ['boolean'],
        ];
    }

    public function save(): void
    {
        $this->authorize($this->card ? 'update' : 'create', $this->card ?? Card::class);
        $validated = $this->validate();

        $normalized = Card::normalizeUid($validated['uid']);
        $hash = Card::hashUid($validated['uid']);

        $data = [
            'uid' => $normalized,
            'uid_hash' => $hash,
            'holder_type' => $validated['holder_type'],
            'holder_id' => $validated['holder_type'] === 'collector' ? $validated['collector_id'] : $validated['vendor_id'],
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ];

        if ($this->card) {
            $this->accessibleCardQuery()->findOrFail($this->card->id)->update($data);
        } else {
            Card::create($data);
        }

        $this->dispatch('card-saved');
        $this->redirect(route('cards.index'), navigate: true);
    }

    public function render()
    {
        return view('livewire.pages.card.form', [
            'card' => $this->card,
            'vendors' => $this->vendors,
            'collectors' => $this->collectors,
            'isEdit' => $this->mode === 'edit',
        ]);
    }
}
