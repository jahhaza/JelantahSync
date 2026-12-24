@props(['placeholder' => null, 'active' => false])
{{-- Bilah filter: pencarian (properti $search) bila ada placeholder, pilihan lain lewat slot, dan resetFilters(). Dengan slot aksi: dua baris di luar kartu, pencarian dan aksi di atas, pilihan di bawah. --}}
@php($dua = isset($aksi))
<div class="grid gap-2 lg:flex lg:flex-wrap lg:items-center {{ $dua ? 'grid-cols-[minmax(0,1fr)_auto] lg:gap-y-4' : 'border-b border-slate-200 p-3' }}">
    @if ($placeholder)
    <div class="relative lg:w-72">
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-500" aria-hidden="true">
            <x-icon name="search" class="h-4 w-4" wire:loading.delay.remove />
            <x-icon name="refresh" class="h-4 w-4 animate-spin text-navy-800" wire:loading.delay />
        </span>
        <input type="search" wire:model.live.debounce.300ms="search" aria-label="{{ $placeholder }}" placeholder="{{ $placeholder }}" class="field w-full !pl-8" />
    </div>
    @endif
    @if ($dua)<div class="lg:order-1 lg:ml-auto">{{ $aksi }}</div>@endif
    <div class="{{ $dua ? 'col-span-2 grid gap-2 lg:order-2 lg:flex lg:basis-full lg:flex-wrap lg:items-center lg:gap-x-4' : 'contents' }}">
        {{ $slot }}
        @if ($active)
            <x-button variant="secondary" wire:click="resetFilters"><x-icon name="close" class="h-4 w-4" />{{ __('Hapus filter') }}</x-button>
        @endif
    </div>
    <span wire:loading.delay role="status" class="muncul text-sm text-slate-600 max-lg:sr-only {{ $dua ? '' : 'lg:ml-auto' }}">{{ __('Memuat data...') }}</span>
</div>
