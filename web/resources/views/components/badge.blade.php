@props(['tone' => 'gray', 'icon' => null])
@php($warna = ['green' => 'bg-green-100 text-green-800', 'yellow' => 'bg-amber-100 text-amber-800', 'red' => 'bg-red-100 text-red-800', 'gray' => 'bg-slate-200 text-slate-700'][$tone])
<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 text-xs font-semibold leading-6 $warna"]) }}>@if ($icon)<x-icon :name="$icon" class="h-4 w-4" />@endif{{ $slot }}</span>
