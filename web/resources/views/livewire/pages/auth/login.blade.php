<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest', ['title' => 'Masuk'])] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        // Redirect setelah login sesuai peran.
        $target = match (auth()->user()->role) {
            'admin' => route('swk.index', absolute: false),
            default => route('dashboard', absolute: false),
        };
        $this->redirect($target, navigate: true);
    }
}; ?>

<div class="w-full max-w-xl">
    <h1 class="judul-besar">{{ __('Angkut sebelum penuh.') }}</h1>
    <p class="mt-4 text-base text-slate-600">{{ __('Masuk untuk melihat mesin yang perlu diangkut hari ini.') }}</p>

    @if (session('status'))<x-notice role="status" class="mt-6">{{ session('status') }}</x-notice>@endif

    <form wire:submit="login" class="mt-8 max-w-sm space-y-4">
        <x-field name="form.email" id="email" :label="__('Email')" type="email" required autofocus autocomplete="username" />
        <x-field name="form.password" id="password" :label="__('Password')" type="password" required autocomplete="current-password" />
        <div class="flex flex-wrap items-center justify-between gap-x-4">
            <label class="flex min-h-[44px] cursor-pointer items-center gap-2 text-sm"><input wire:model="form.remember" id="remember" name="remember" type="checkbox" class="h-5 w-5 rounded border-slate-400 text-navy-800 focus:ring-navy-600">{{ __('Ingat saya') }}</label>
            <a href="{{ route('password.request') }}" wire:navigate class="link flex min-h-[44px] items-center text-sm">{{ __('Lupa password?') }}</a>
        </div>
        <x-button type="submit" wire:loading.attr="disabled" class="min-h-[52px] w-full !text-base"><span wire:loading.remove wire:target="login">{{ __('Masuk') }}</span><span wire:loading wire:target="login">{{ __('Memeriksa...') }}</span></x-button>
    </form>
</div>
