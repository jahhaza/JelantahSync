<x-guest-layout>
    <h1 class="judul-besar">{{ __('Angkut sebelum penuh.') }}</h1>
    <p class="mt-6 max-w-md text-base text-slate-600">{{ __('JelantahSync memantau isi mesin penampung minyak jelantah di SWK Surabaya dan menyusun rencana pengangkutannya.') }}</p>
    <x-button :href="auth()->check() ? route('dashboard') : route('login')" class="mt-8 min-h-[52px] w-full max-w-sm !text-base">{{ auth()->check() ? __('Buka Dashboard') : __('Masuk') }}<x-icon name="next" /></x-button>
</x-guest-layout>
