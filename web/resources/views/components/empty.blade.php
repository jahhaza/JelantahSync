@props(['title', 'icon' => 'search'])
<div class="px-6 py-16 text-center">
    <x-icon :name="$icon" class="mx-auto h-8 w-8 text-slate-500" />
    <p class="mt-3 font-semibold">{{ $title }}</p>
    <div class="mx-auto mt-1 max-w-md text-sm text-slate-600">{{ $slot }}</div>
</div>
