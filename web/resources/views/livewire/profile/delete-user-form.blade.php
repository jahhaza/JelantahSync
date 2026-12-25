<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component
{
    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => ['required', 'string', 'current_password'],
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<section class="card">
    <div class="card-head"><div>
        <h2>{{ __('Hapus akun') }}</h2>
        <p class="text-xs text-slate-600">{{ __('Akun Anda dihapus permanen dan tidak bisa dikembalikan.') }}</p>
    </div></div>
    <form wire:submit="deleteUser">
        <div class="grid gap-4 p-4 sm:grid-cols-2"><x-field name="password" id="hapus_password" :label="__('Masukkan kata sandi untuk mengonfirmasi')" type="password" wajib autocomplete="current-password" /></div>
        <x-form-actions>
            <x-button type="submit" variant="danger" wire:loading.attr="disabled" data-yakin="{{ __('Hapus akun ini?') }}" data-yakin-isi="{{ __('Akun Anda dihapus permanen dan tidak bisa dikembalikan.') }}" data-yakin-tombol="{{ __('Hapus akun') }}" data-yakin-bahaya>{{ __('Hapus akun') }}</x-button>
        </x-form-actions>
    </form>
</section>
