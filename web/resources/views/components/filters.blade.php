@props(['placeholder' => null, 'active' => false])
{{-- Bilah filter: pencarian (properti $search) bila ada placeholder, pilihan lain lewat slot, dan resetFilters(). --}}
<div class="grid gap-2 border-b border-slate-200 p-3 lg:flex lg:flex-wrap lg:items-center">
    @if ($placeholder)
    <div class="relative lg:w-72">
        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-500" aria-hidden="true">
            <x-icon name="search" class="h-4 w-4" wire:loading.delay.remove />
            <x-icon name="refresh" class="h-4 w-4 animate-spin text-navy-800" wire:loading.delay />
        </span>
        <input type="search" wire:model.live.debounce.300ms="search" aria-label="{{ $placeholder }}" placeholder="{{ $placeholder }}" class="field w-full !pl-8" />
    </div>
    @endif
    {{ $slot }}
    @if ($active)
        <x-button variant="secondary" wire:click="resetFilters"><x-icon name="close" class="h-4 w-4" />{{ __('Hapus filter') }}</x-button>
    @endif
    <span wire:loading.delay role="status" class="muncul text-sm text-slate-600 max-lg:sr-only lg:ml-auto">{{ __('Memuat data...') }}</span>
</div>
