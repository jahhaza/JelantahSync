@props(['label'])
<label {{ $attributes->only('class')->merge(['class' => 'flex min-h-[44px] w-fit cursor-pointer items-center gap-3 text-sm font-medium']) }}><input type="checkbox" role="switch" {{ $attributes->except('class') }} class="saklar" />{{ $label }}</label>
