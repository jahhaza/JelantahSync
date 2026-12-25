<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new class extends Component
{
    public string $name = '';
    public string $email = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->email = Auth::user()->email;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = Auth::user();

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($user->id)],
        ]);

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->dispatch('profile-updated', name: $user->name);
    }

    /**
     * Send an email verification notification to the current user.
     */
    public function sendVerification(): void
    {
        $user = Auth::user();

        if ($user->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false));

            return;
        }

        $user->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }
}; ?>

<section class="card">
    <div class="card-head"><div>
        <h2>{{ __('Data akun') }}</h2>
        <p class="text-xs text-slate-600">{{ __('Nama ini tampil di menu dan Audit Log.') }}</p>
    </div></div>
    <form wire:submit="updateProfileInformation">
        <div class="grid gap-4 p-4 sm:grid-cols-2">
        <x-field name="name" :label="__('Nama')" wajib autocomplete="name" />
        <x-field name="email" :label="__('Email')" type="email" wajib autocomplete="username" />
        @if (auth()->user() instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! auth()->user()->hasVerifiedEmail())
            <x-notice icon="alert" class="sm:col-span-2">
                <p>{{ session('status') === 'verification-link-sent' ? __('Tautan verifikasi baru sudah dikirim.') : __('Email Anda belum diverifikasi.') }}</p>
                <x-button variant="secondary" wire:click="sendVerification" class="mt-2">{{ __('Kirim ulang email verifikasi') }}</x-button>
            </x-notice>
        @endif
        </div>
        <x-form-actions>
            <x-action-message on="profile-updated">{{ __('Tersimpan') }}</x-action-message>
            <x-button type="submit" wire:loading.attr="disabled">{{ __('Simpan perubahan') }}</x-button>
        </x-form-actions>
    </form>
</section>
