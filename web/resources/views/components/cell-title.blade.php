@props(['title', 'code' => null, 'href' => null])
{{-- Kolom pertama tabel. Slot untuk badge nilai yang tidak biasa. code: baris kedua, hanya di tabel dalam halaman detail. --}}
<td class="cell-title">
    @if ($code === null)<span class="flex flex-wrap items-center gap-x-2">@endif
    @if ($href)
        <a href="{{ $href }}" wire:navigate class="block font-semibold text-navy-800 hover:underline max-lg:-my-3 max-lg:py-3">{{ $title }}</a>
    @else
        <span class="block font-semibold text-slate-900">{{ $title }}</span>
    @endif
    @if ($code === null)
        {{ $slot }}</span>
    @else
        <span class="flex flex-wrap items-center gap-2 text-xs text-slate-600">{{ $code }}{{ $slot }}</span>
    @endif
</td>
