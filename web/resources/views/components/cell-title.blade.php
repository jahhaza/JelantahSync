@props(['title', 'code', 'href' => null])
{{-- Kolom pertama tabel: nama di atas, kode di bawah. Slot untuk badge nilai yang tidak biasa. --}}
<td class="cell-title">
    @if ($href)
        <a href="{{ $href }}" wire:navigate class="block font-semibold text-navy-800 hover:underline max-lg:-my-3 max-lg:py-3">{{ $title }}</a>
    @else
        <span class="block font-semibold text-slate-900">{{ $title }}</span>
    @endif
    <span class="flex flex-wrap items-center gap-2 text-xs text-slate-600">{{ $code }}{{ $slot }}</span>
</td>
