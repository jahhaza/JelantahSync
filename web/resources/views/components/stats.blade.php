@props(['items', 'label'])
{{-- Angka ringkasan di header: [teks, nilai, utama?]. Kolom sama lebar, label di atas, garis tipis di antaranya; garis paling kiri terpotong tepi. Nilai 0 pudar. --}}
<dl data-masuk aria-label="{{ $label }}" class="order-last -mx-4 grid w-[calc(100%+32px)] grid-cols-2 gap-y-2 overflow-hidden border-t border-slate-200 pt-2 sm:auto-cols-fr sm:grid-flow-col sm:grid-cols-none xl:order-none xl:mx-0 xl:w-auto xl:border-0 xl:pt-0">
    @foreach ($items as [$teks, $nilai, $utama])
        <div class="-ml-px border-l border-slate-200 px-4 {{ count($items) > 4 ? 'xl:max-2xl:px-2' : '' }}">
            <dt class="whitespace-nowrap text-xs text-slate-600">{{ $teks }}</dt>
            <dd class="text-xl font-bold leading-6 {{ $nilai === 0 ? 'text-slate-500' : ($utama ? 'text-navy-500' : 'text-navy-950') }}">{{ $nilai }}</dd>
        </div>
    @endforeach
</dl>
