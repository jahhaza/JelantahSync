@props(['icon' => 'check'])
<div {{ $attributes->merge(['class' => 'flex gap-3 rounded-lg border border-navy-300 bg-navy-50 p-3 text-sm text-navy-900']) }}><x-icon :name="$icon" /><div class="min-w-0 flex-1">{{ $slot }}</div></div>
