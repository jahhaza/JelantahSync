@props(['value', 'max'])
<div {{ $attributes->merge(['class' => 'h-2 overflow-hidden rounded-full bg-navy-300/40']) }} role="progressbar" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="{{ $max }}" aria-label="{{ __('Titik sudah diangkut') }}">
    <div class="h-full rounded-full bg-current" style="width: {{ $max ? round($value / $max * 100) : 0 }}%"></div>
</div>
