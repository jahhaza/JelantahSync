@props(['status'])
@php
[$icon, $color] = match ($status) {
    'green' => ['check', 'border-green-700/30 bg-green-50 text-status-green'],
    'yellow' => ['clock', 'border-amber-700/30 bg-amber-50 text-status-yellow'],
    'red' => ['alert', 'border-red-700/30 bg-red-50 text-status-red'],
    default => ['offline', 'border-slate-400/50 bg-slate-100 text-status-offline'],
};
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 whitespace-nowrap rounded-md border px-2 py-0.5 text-xs font-semibold $color"]) }}>
    <x-icon :name="$icon" class="h-3.5 w-3.5" />{{ __('label.device.'.$status) }}
</span>
