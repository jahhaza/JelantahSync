@props(['items', 'label'])
{{-- Angka ringkasan di header: [teks, nilai, utama?, sembunyi di HP?]. Kolom sama lebar, label di atas, garis tipis di antaranya; garis paling kiri terpotong tepi. Nilai 0 pudar. Di layar laptop, angka panjang memakai lebar isinya supaya header tetap satu baris. --}}
@php($panjang = max(array_map(fn ($i) => strlen((string) $i[1]), $items)))
@php($tiga = count(array_filter($items, fn ($i) => ! ($i[3] ?? false))) === 3 && $panjang < 10)
<dl data-masuk aria-label="{{ $label }}" class="order-last -mx-4 grid w-[calc(100%+32px)] {{ $tiga ? 'grid-cols-3' : 'grid-cols-2' }} gap-y-2 overflow-hidden border-t border-slate-200 pt-2 sm:auto-cols-fr sm:grid-flow-col sm:grid-cols-none {{ $panjang > 7 ? 'xl:max-2xl:auto-cols-auto' : '' }} xl:order-none xl:mx-0 xl:w-auto xl:border-0 xl:pt-0">
    @foreach ($items as $item)
        @php([$teks, $nilai, $utama] = $item)
        <div class="{{ ($item[3] ?? false) ? 'max-sm:hidden' : '' }} {{ $tiga ? 'max-sm:flex max-sm:flex-col max-sm:justify-between' : '' }} -ml-px border-l border-slate-200 px-4 max-sm:px-3 {{ count($items) > 3 || $panjang > 7 ? 'xl:max-2xl:px-2' : '' }}">
            <dt class="{{ $tiga ? 'sm:whitespace-nowrap' : 'whitespace-nowrap' }} text-xs text-slate-600">{{ $teks }}</dt>
            <dd class="whitespace-nowrap {{ $tiga || strlen((string) $nilai) > 10 ? 'max-sm:text-lg' : '' }} font-display text-2xl font-bold {{ $nilai === 0 ? 'text-slate-500' : ($utama ? 'text-navy-500' : 'text-navy-950') }}">{{ $nilai }}</dd>
        </div>
    @endforeach
</dl>
