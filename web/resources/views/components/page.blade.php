@props(['title', 'subtitle' => null, 'simulasi' => null, 'fill' => false, 'polos' => false])
{{-- Header halaman: judul, slot stats, slot actions. simulasi: teks penanda data simulasi, satu-satunya di halaman. fill: isi memenuhi layar desktop (peta). polos: header tanpa kartu; di sebelah menu samping judulnya menjorok sejajar teks kartu, supaya tidak menempel tombol lipat. --}}
<div class="{{ $fill ? 'lg:flex lg:h-[calc(100dvh-56px)] lg:flex-col xl:h-dvh' : '' }}">
    <header class="m-4 flex shrink-0 flex-wrap items-center justify-between gap-2 sm:gap-x-4 {{ $polos ? 'xl:pl-4' : 'rounded-xl border border-slate-200 bg-white px-4 py-2 shadow-kartu lg:min-h-[72px]' }} {{ $fill ? '' : 'mb-0' }}">
        <div data-masuk class="{{ $polos ? 'min-w-0 flex-1' : '' }}">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                <h1 class="judul-halaman">{{ $title }}</h1>
                @if ($simulasi)<x-simulasi>{{ $simulasi }}</x-simulasi>@endif
            </div>
            @if ($subtitle)<p class="text-xs text-slate-600">{{ $subtitle }}</p>@endif
        </div>
        {{ $stats ?? '' }}
        @isset($actions)
            <div data-masuk class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </header>
    <div class="{{ $fill ? 'lg:flex lg:min-h-0 lg:flex-1 lg:flex-col' : 'p-4' }}">{{ $slot }}</div>
</div>
