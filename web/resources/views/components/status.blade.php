@props(['status'])
@php([$tone, $icon] = ['green' => ['green', 'check'], 'yellow' => ['yellow', 'clock'], 'red' => ['red', 'alert']][$status] ?? ['gray', 'offline'])
<x-badge :tone="$tone" :icon="$icon" {{ $attributes }}>{{ __('label.device.'.$status) }}</x-badge>
