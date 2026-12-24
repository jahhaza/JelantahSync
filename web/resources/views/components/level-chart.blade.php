@props(['days', 'label'])
{{-- Kolom harian 0-100%. days: [tanggal, persen atau null]. Nilai ditulis di atas kolomnya, jadi tidak butuh tooltip atau tabel terpisah. --}}
<ol aria-label="{{ $label }}" class="grid h-52 grid-cols-7 gap-2 sm:gap-4">
    @foreach ($days as [$tanggal, $pct])
        <li class="flex min-w-0 flex-col items-center gap-1 text-center text-xs">
            <span class="flex w-full flex-1 flex-col items-center justify-end border-b border-slate-300">
                <span class="order-2 mt-1 w-full max-w-[40px] rounded-t bg-navy-600" style="height: {{ $pct === null ? 0 : max(1, $pct * 0.88) }}%" aria-hidden="true"></span>
                <span class="order-1 {{ $pct === null ? 'text-slate-600' : 'font-semibold' }}">{{ $pct === null ? __('Kosong') : \App\Support\Format::persen($pct) }}</span>
            </span>
            <span class="text-slate-600">{{ $tanggal }}</span>
        </li>
    @endforeach
</ol>
