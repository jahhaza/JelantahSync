<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest', ['title' => 'Lupa kata sandi'])] class extends Component
{
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        $status = Password::sendResetLink(
            $this->only('email')
        );

        if ($status != Password::RESET_LINK_SENT) {
            $this->addError('email', __($status));

            return;
        }

        $this->reset('email');

        session()->flash('status', __($status));
    }
}; ?>

<div class="w-full max-w-sm">
    <h1 class="judul-besar">{{ __('Lupa kata sandi') }}</h1>
    <p class="mt-4 text-base text-slate-600">{{ __('Tulis email akun Anda. Kami kirim tautan untuk membuat kata sandi baru.') }}</p>

    @if (session('status'))<x-notice role="status" class="mt-6">{{ session('status') }}</x-notice>@endif

    <form wire:submit="sendPasswordResetLink" novalidate class="mt-8 space-y-4">
        <x-field name="email" :label="__('Email')" type="email" required autofocus autocomplete="username" />
        <x-button type="submit" wire:loading.attr="disabled" class="min-h-[52px] w-full !text-base">{{ __('Kirim tautan') }}</x-button>
        <a href="{{ route('login') }}" wire:navigate class="link flex min-h-[44px] items-center justify-center text-sm">{{ __('Kembali ke halaman masuk') }}</a>
    </form>
</div>
