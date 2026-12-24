<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest', ['title' => 'Verifikasi email'])] class extends Component
{
    /**
     * Send an email verification notification to the user.
     */
    public function sendVerification(): void
    {
        if (Auth::user()->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);

            return;
        }

        Auth::user()->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div class="w-full max-w-sm">
    <h1 class="judul-besar">{{ __('Periksa email Anda') }}</h1>
    <p class="mt-4 text-base text-slate-600">{{ __('Klik tautan yang kami kirim untuk mengaktifkan akun. Belum menerimanya? Kirim ulang dari sini.') }}</p>

    @if (session('status') === 'verification-link-sent')<x-notice role="status" class="mt-6">{{ __('Tautan verifikasi baru sudah dikirim.') }}</x-notice>@endif

    <div class="mt-8 space-y-4">
        <x-button wire:click="sendVerification" wire:loading.attr="disabled" class="min-h-[52px] w-full !text-base">{{ __('Kirim ulang email') }}</x-button>
        <x-button variant="secondary" wire:click="logout" class="w-full">{{ __('Keluar') }}</x-button>
    </div>
</div>
