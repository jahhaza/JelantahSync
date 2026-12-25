{{-- Gagal terhubung saat memuat ulang data: pesan di sini, isi halaman terakhir tetap tampil. 419 (sesi habis) ikut di sini karena dialog bawaan Livewire berbahasa Inggris. --}}
<div x-data="{ gagal: false }" x-on:muat-gagal.window="gagal = true" x-on:muat-pulih.window="gagal = false" x-on:livewire:navigated.window="gagal = false" role="alert" class="fixed inset-x-4 bottom-20 z-50 lg:bottom-4 lg:left-auto lg:right-4">
    <div x-show="gagal" x-cloak x-transition.opacity.duration.250ms class="panel flex items-center gap-3 p-3 pl-4 text-sm lg:w-[440px]">
        <x-icon name="offline" class="h-5 w-5 text-status-red" />
        <p class="flex-1">{{ $slot }}</p>
        <x-button variant="secondary" onclick="location.reload()">{{ __('Muat ulang') }}</x-button>
    </div>
</div>
<script data-navigate-once>
    document.addEventListener('livewire:init', () => Livewire.interceptRequest(({ onFailure, onError, onSuccess }) => {
        const kirim = (nama) => window.dispatchEvent(new Event(nama));
        onFailure(() => kirim('muat-gagal'));
        onError(({ response, preventDefault }) => { if (response.status === 419 || response.status >= 500) { preventDefault(); kirim('muat-gagal'); } });
        onSuccess(() => kirim('muat-pulih'));
    }));
</script>
