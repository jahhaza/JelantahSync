<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest', ['title' => 'Konfirmasi kata sandi'])] class extends Component
{
    public string $password = '';

    /**
     * Confirm the current user's password.
     */
    public function confirmPassword(): void
    {
        $this->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('web')->validate([
            'email' => Auth::user()->email,
            'password' => $this->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        session(['auth.password_confirmed_at' => time()]);

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="w-full max-w-sm">
    <h1 class="judul-besar">{{ __('Konfirmasi kata sandi') }}</h1>
    <p class="mt-4 text-base text-slate-600">{{ __('Halaman ini dilindungi. Masukkan kata sandi Anda untuk melanjutkan.') }}</p>

    <form wire:submit="confirmPassword" novalidate class="mt-8 space-y-4">
        <x-field name="password" :label="__('Kata sandi')" type="password" required autofocus autocomplete="current-password" />
        <x-button type="submit" wire:loading.attr="disabled" class="min-h-[52px] w-full !text-base">{{ __('Lanjutkan') }}</x-button>
    </form>
</div>
