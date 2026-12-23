@props(['title', 'subtitle' => null, 'simulasi' => null, 'fill' => false])
{{-- Header halaman. simulasi: satu-satunya penanda data simulasi di halaman. fill: isi memenuhi layar desktop (peta). --}}
<div class="{{ $fill ? 'lg:flex lg:h-[calc(100dvh-56px)] lg:flex-col xl:h-dvh' : '' }}">
    <header class="flex shrink-0 flex-wrap items-center gap-x-2 gap-y-3 border-b border-slate-200 bg-white px-4 py-3 sm:px-6 lg:min-h-[72px] lg:gap-x-8">
        <div data-masuk class="mr-auto">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <h1>{{ $title }}</h1>
                @if ($simulasi)<x-simulasi>{{ $simulasi }}</x-simulasi>@endif
            </div>
            @if ($subtitle)
                <p class="text-sm text-slate-600">{{ $subtitle }}</p>
            @endif
        </div>
        {{ $stats ?? '' }}
        @isset($actions)
            <div data-masuk class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </header>
    <div class="{{ $fill ? 'lg:flex lg:min-h-0 lg:flex-1 lg:flex-col' : 'px-4 py-6 sm:px-6' }}">{{ $slot }}</div>
</div>
