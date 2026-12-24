@props(['model', 'label', 'options', 'lebar' => 'lg:w-44'])
{{-- Satu dropdown berlabel di <x-filters>. options: dari SortsAndPaginates::pilihan(); kosong berarti tidak ada yang bisa dipilih, jadi tidak ditampilkan. --}}
@if ($options)
    <div wire:key="saring-{{ $model }}" class="flex items-center gap-2">
        <span aria-hidden="true" class="w-20 shrink-0 text-xs text-slate-600 lg:w-auto">{{ $label }}</span>
        <x-select wire:model.live="{{ $model }}" :label="$label" :options="$options" panel="w-80" class="min-w-0 flex-1 {{ $lebar }}" />
    </div>
@endif
