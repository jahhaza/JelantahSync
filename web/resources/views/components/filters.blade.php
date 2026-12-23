@props(['placeholder', 'active' => false])
{{-- Bilah filter: pencarian (properti $search), pilihan lain lewat slot, dan resetFilters(). --}}
<div class="grid gap-2 border-b border-slate-200 p-3 lg:flex lg:items-center">
    <div class="relative lg:w-72">
        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-500" />
        <input type="search" wire:model.live.debounce.300ms="search" aria-label="{{ $placeholder }}" placeholder="{{ $placeholder }}" class="field w-full !pl-8" />
    </div>
    {{ $slot }}
    @if ($active)
        <x-button variant="secondary" wire:click="resetFilters"><x-icon name="close" class="h-4 w-4" />{{ __('Hapus filter') }}</x-button>
    @endif
    <span wire:loading.delay role="status" class="text-sm text-slate-600 lg:ml-auto">{{ __('Memuat data...') }}</span>
</div>
