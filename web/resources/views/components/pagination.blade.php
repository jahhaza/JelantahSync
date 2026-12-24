@props(['page'])
{{-- page: LengthAwarePaginator dari SortsAndPaginates::table(). Slot: pengganti pilihan jumlah baris (properti $tampil) di kiri. --}}
@php
$kini = $page->currentPage(); $akhir = $page->lastPage();
$nomor = collect(range(1, $akhir))->filter(fn ($n) => $akhir <= 7 || in_array($n, [1, $akhir], true) || abs($n - $kini) <= 1);
@endphp
<nav aria-label="{{ __('Halaman tabel') }}" class="flex items-center justify-between gap-4 px-4 py-3 text-sm text-slate-600">
    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
    @if ($slot->isEmpty())
        <span aria-hidden="true">{{ __('Tampilkan') }}</span>
        <x-select wire:model.live="tampil" :label="__('Tampilkan baris per halaman')" :options="[10 => '10', 25 => '25', 50 => '50']" panel="w-24" class="w-20" />
    @else
        {{ $slot }}
    @endif
    <p>{{ $page->firstItem() }}–{{ $page->lastItem() }} {{ __('dari') }} {{ \App\Support\Format::angka($page->total()) }}</p>
    </div>
    @if ($akhir > 1)
        <div class="flex items-center gap-1">
            <button type="button" class="page-btn" wire:click="previousPage" aria-label="{{ __('Halaman sebelumnya') }}" @disabled($kini === 1)><x-icon name="next" class="h-4 w-4 rotate-180" /></button>
            @foreach ($nomor as $n)
                @if (! $loop->first && $n - $sebelum > 1)<span class="hidden sm:inline" aria-hidden="true">…</span>@endif
                @php($sebelum = $n)
                <button type="button" wire:key="hal-{{ $n }}" class="page-btn hidden sm:inline-flex" wire:click="gotoPage({{ $n }})" aria-label="{{ __('Halaman') }} {{ $n }}" @if ($n === $kini) aria-current="page" @endif>{{ $n }}</button>
            @endforeach
            <button type="button" class="page-btn" wire:click="nextPage" aria-label="{{ __('Halaman berikutnya') }}" @disabled($kini === $akhir)><x-icon name="next" class="h-4 w-4" /></button>
        </div>
    @endif
</nav>
