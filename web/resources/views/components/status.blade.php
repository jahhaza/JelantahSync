@props(['status'])
@php
[$icon, $color] = match ($status) {
    'green' => ['check', 'bg-green-100 text-green-800'],
    'yellow' => ['clock', 'bg-amber-100 text-amber-800'],
    'red' => ['alert', 'bg-red-100 text-red-800'],
    default => ['offline', 'bg-slate-200 text-slate-700'],
};
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold $color"]) }}>
    <x-icon :name="$icon" class="h-3.5 w-3.5" />{{ __('label.device.'.$status) }}
</span>
