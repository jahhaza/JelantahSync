@props(['placeholder' => null, 'active' => false, 'terbuka' => false])
@php($lipat = $placeholder && ! $terbuka && $slot->hasActualContent())
{{-- Bilah di atas kartu tabel: pencarian (properti $search) dan slot aksi sebaris, dropdown <x-filter> di baris kedua, lalu resetFilters(). Di bawah lg dropdown-nya terlipat di balik tombol saring, kecuali sedang dipakai atau halamannya meminta terbuka. --}}
<div x-data="{ saring: false }" class="flex flex-wrap items-center gap-2 lg:gap-y-4">
    @if ($placeholder)
    <div class="relative min-w-0 flex-1 lg:w-72 lg:flex-none">
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-500" aria-hidden="true">
            <x-icon name="search" class="h-4 w-4" wire:loading.delay.remove />
            <x-icon name="refresh" class="h-4 w-4 animate-spin text-navy-800" wire:loading.delay />
        </span>
        <input type="search" wire:model.live.debounce.300ms="search" aria-label="{{ $placeholder }}" placeholder="{{ $placeholder }}" class="field w-full !pl-8" />
    </div>
    @endif
    @if ($lipat && ! $active)
    <x-button variant="secondary" x-on:click="saring = ! saring" x-bind:aria-expanded="saring" aria-expanded="false" aria-label="{{ __('Saring daftar') }}" class="lg:hidden"><x-icon name="filter" class="h-4 w-4" /></x-button>
    @endif
    @isset($aksi)<div class="lg:order-1 lg:ml-auto">{{ $aksi }}</div>@endisset
    @if ($active || $slot->hasActualContent())
    <div @if ($lipat) x-bind:data-buka="saring" @endif @if ($active) data-aktif @endif class="{{ $lipat ? 'saring' : '' }} grid basis-full gap-2 lg:order-2 lg:flex lg:flex-wrap lg:items-center lg:gap-x-4">
        {{ $slot }}
        @if ($active)
            <x-button variant="secondary" wire:click="resetFilters"><x-icon name="close" class="h-4 w-4" />{{ __('Hapus filter') }}</x-button>
        @endif
    </div>
    @endif
    <span wire:loading.delay role="status" class="muncul text-sm text-slate-600 {{ $placeholder ? 'max-lg:sr-only' : 'sr-only' }}">{{ __('Memuat data...') }}</span>
</div>
