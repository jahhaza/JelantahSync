@props(['items'])
{{-- Pasangan nama dan nilai: teks => nilai. --}}
<dl {{ $attributes->merge(['class' => 'divide-y divide-slate-100 text-sm']) }}>
    @foreach ($items as $teks => $nilai)
        <div class="flex items-baseline justify-between gap-4 px-4 py-2"><dt class="text-slate-600">{{ $teks }}</dt><dd class="min-w-0 break-words text-right font-medium">{{ $nilai ?? '-' }}</dd></div>
    @endforeach
</dl>
