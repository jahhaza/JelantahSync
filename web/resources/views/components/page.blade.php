@props(['title', 'subtitle' => null, 'fill' => false, 'flush' => false])
{{-- fill: di desktop halaman setinggi layar dan isinya yang bergulir. flush: isi tanpa jarak tepi. --}}
<div class="{{ $fill ? 'lg:flex lg:h-dvh lg:flex-col' : '' }}">
    <header class="flex shrink-0 flex-wrap items-center gap-x-2 gap-y-3 border-b border-slate-200 bg-white px-4 py-3 sm:px-6 lg:min-h-[68px] lg:gap-x-8 lg:py-2">
        <div class="mr-auto">
            <h1>{{ $title }}</h1>
            @if ($subtitle)
                <p class="text-sm text-slate-600">{{ $subtitle }}</p>
            @endif
        </div>
        {{ $stats ?? '' }}
        @isset($actions)
            <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </header>
    <div class="{{ $flush ? '' : 'px-4 py-5 sm:px-6' }} {{ $fill ? 'lg:flex lg:min-h-0 lg:flex-1 lg:flex-col' : '' }}">{{ $slot }}</div>
</div>
