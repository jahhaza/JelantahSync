<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new class extends Component
{
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Update the password for the currently authenticated user.
     */
    public function updatePassword(): void
    {
        try {
            $validated = $this->validate([
                'current_password' => ['required', 'string', 'current_password'],
                'password' => ['required', 'string', Password::defaults(), 'confirmed'],
            ]);
        } catch (ValidationException $e) {
            $this->reset('current_password', 'password', 'password_confirmation');

            throw $e;
        }

        Auth::user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        $this->reset('current_password', 'password', 'password_confirmation');

        $this->dispatch('password-updated');
    }
}; ?>

<section class="card">
    <div class="card-head"><div>
        <h2>{{ __('Ganti kata sandi') }}</h2>
        <p class="text-xs text-slate-600">{{ __('Pakai kata sandi panjang yang tidak dipakai di tempat lain.') }}</p>
    </div></div>
    <form wire:submit="updatePassword">
        <div class="grid gap-4 p-4 sm:grid-cols-2">
        <x-field name="current_password" id="update_password_current_password" :label="__('Kata sandi sekarang')" type="password" wajib autocomplete="current-password" class="sm:col-span-2 sm:w-[calc(50%-8px)]" />
        <x-field name="password" id="update_password_password" :label="__('Kata sandi baru')" type="password" wajib autocomplete="new-password" :hint="__('Minimal 8 karakter.')" />
        <x-field name="password_confirmation" id="update_password_password_confirmation" :label="__('Ulangi kata sandi baru')" type="password" wajib autocomplete="new-password" />
        </div>
        <x-form-actions>
            <x-action-message on="password-updated">{{ __('Kata sandi sudah diganti') }}</x-action-message>
            <x-button type="submit" wire:loading.attr="disabled">{{ __('Ganti kata sandi') }}</x-button>
        </x-form-actions>
    </form>
</section>
