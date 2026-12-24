<x-guest-layout>
    <div class="w-full max-w-sm">
        <h1 class="judul-besar">{{ __('Selamat datang') }}</h1>
        <p class="mt-6 text-base text-slate-600">{{ __('JelantahSync memantau isi mesin penampung minyak jelantah di SWK Surabaya dan menyusun rencana pengangkutannya.') }}</p>
        <x-button :href="auth()->check() ? route('dashboard') : route('login')" class="mt-8 min-h-[52px] w-full !text-base">{{ auth()->check() ? __('Buka Dashboard') : __('Masuk') }}<x-icon name="next" /></x-button>
    </div>
</x-guest-layout>
