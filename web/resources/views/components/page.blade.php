@props(['title', 'subtitle' => null])
<div class="mx-auto max-w-screen-2xl px-4 py-5 sm:px-6">
    <header class="mb-5 flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
        <div>
            <h1>{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-0.5 text-sm text-slate-600">{{ $subtitle }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </header>
    {{ $slot }}
</div>
