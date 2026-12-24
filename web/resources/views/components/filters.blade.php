@props(['placeholder' => null, 'active' => false])
{{-- Bilah di atas kartu tabel: pencarian (properti $search) dan slot aksi sebaris, dropdown <x-filter> di baris kedua, lalu resetFilters(). --}}
<div class="grid gap-2 lg:flex lg:flex-wrap lg:items-center lg:gap-y-4 {{ isset($aksi) ? 'grid-cols-[minmax(0,1fr)_auto]' : '' }}">
    @if ($placeholder)
    <div class="relative lg:w-72">
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-500" aria-hidden="true">
            <x-icon name="search" class="h-4 w-4" wire:loading.delay.remove />
            <x-icon name="refresh" class="h-4 w-4 animate-spin text-navy-800" wire:loading.delay />
        </span>
        <input type="search" wire:model.live.debounce.300ms="search" aria-label="{{ $placeholder }}" placeholder="{{ $placeholder }}" class="field w-full !pl-8" />
    </div>
    @endif
    @isset($aksi)<div class="lg:order-1 lg:ml-auto">{{ $aksi }}</div>@endisset
    @if ($active || $slot->hasActualContent())
    <div class="grid gap-2 lg:order-2 lg:flex lg:basis-full lg:flex-wrap lg:items-center lg:gap-x-4 {{ isset($aksi) ? 'col-span-2' : '' }}">
        {{ $slot }}
        @if ($active)
            <x-button variant="secondary" wire:click="resetFilters"><x-icon name="close" class="h-4 w-4" />{{ __('Hapus filter') }}</x-button>
        @endif
    </div>
    @endif
    <span wire:loading.delay role="status" class="muncul text-sm text-slate-600 {{ $placeholder ? 'max-lg:sr-only' : 'sr-only' }}">{{ __('Memuat data...') }}</span>
</div>
