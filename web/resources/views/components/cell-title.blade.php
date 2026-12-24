@props(['title', 'href' => null])
{{-- Kolom pertama tabel. Slot untuk badge nilai yang tidak biasa. --}}
<td class="cell-title">
    <span class="flex flex-wrap items-center gap-x-2">
    @if ($href)
        <a href="{{ $href }}" wire:navigate class="block font-semibold text-navy-800 hover:underline max-lg:-my-3 max-lg:py-3">{{ $title }}</a>
    @else
        <span class="block font-semibold text-slate-900">{{ $title }}</span>
    @endif
        {{ $slot }}
    </span>
</td>
