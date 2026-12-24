@props(['totals', 'summary', 'harga', 'bulan'])
{{-- Tiga kartu di atas Laporan Bulanan. Grafik harian: geser penunjuk atau tombol panah untuk membaca tiap hari. --}}
@php
    use App\Support\Format;

    $nilai = Format::rupiah($totals['estimated_value']);
    $tgl = fn (array $h) => \Illuminate\Support\Carbon::parse($h['date'])->translatedFormat('j M');
    $hari = $summary['days'];
    $n = max(1, count($hari) - 1);
    $puncak = max(array_column($hari, 'volume_l') ?: [0]);
    // Sisakan 6% di atas dan bawah supaya garis dan titiknya tidak terpotong.
    $titik = array_map(fn (int $i, array $h) => ['x' => round($i / $n * 100, 2), 'y' => round(94 - ($puncak > 0 ? $h['volume_l'] / $puncak * 88 : 0), 2), 'teks' => $tgl($h).': '.Format::liter($h['volume_l'])], array_keys($hari), $hari);
    $garis = implode(' ', array_map(fn (array $t) => $t['x'].','.$t['y'], $titik));
    $tertinggi = $puncak > 0 ? __('Tertinggi').' '.$titik[array_search($puncak, array_column($hari, 'volume_l'))]['teks'] : __('Belum ada setoran');
@endphp
<div {{ $attributes->class('grid gap-4 sm:grid-cols-2 lg:grid-cols-3') }}>
    <section data-masuk aria-label="{{ __('Estimasi nilai') }}" class="flex flex-col rounded-xl bg-navy-800 p-4 text-white sm:col-span-2 lg:col-span-1">
        <h2 class="!font-sans !text-sm !font-medium !text-white">{{ __('Estimasi nilai') }}</h2>
        <p class="text-xs text-navy-100">{{ $bulan }}</p>
        <p class="my-auto whitespace-nowrap py-4 font-display font-bold {{ strlen($nilai) > 13 ? 'text-2xl' : 'text-5xl' }}">{{ $nilai }}</p>
        <p class="text-xs text-navy-100">{{ __('Harga acuan') }} {{ Format::rupiah($harga) }} {{ __('per liter') }}</p>
    </section>

    <section data-masuk aria-label="{{ __('Liter terkumpul') }}" class="flex flex-col rounded-xl border border-slate-200 bg-white p-4"
             wire:key="harian-{{ md5(json_encode($hari)) }}" x-data="{ i: null, titik: @js($titik), pilih(e) { const r = this.$refs.bidang.getBoundingClientRect(); this.i = Math.max(0, Math.min(this.titik.length - 1, Math.round((e.clientX - r.left) / r.width * {{ $n }}))) }, geser(n) { this.i = Math.max(0, Math.min(this.titik.length - 1, (this.i ?? this.titik.length) + n)) } }">
        <h2 class="!font-sans !text-sm !font-medium !text-slate-900">{{ __('Liter terkumpul') }}</h2>
        <p class="mt-1 font-display text-2xl font-bold text-navy-950">{{ Format::liter($totals['volume_l']) }}</p>
        <p class="text-xs text-slate-600" aria-live="polite" x-text="i === null ? @js($tertinggi) : titik[i].teks">{{ $tertinggi }}</p>
        <div x-ref="bidang" tabindex="0" role="group" aria-label="{{ __('Grafik volume harian. Tombol panah kiri dan kanan membaca tiap hari.') }}" class="relative mt-auto h-20 touch-pan-y rounded"
             x-on:pointermove="pilih($event)" x-on:pointerdown="pilih($event)" x-on:pointerleave="if ($event.pointerType === 'mouse') i = null" x-on:blur="i = null" x-on:keydown.left.prevent="geser(-1)" x-on:keydown.right.prevent="geser(1)">
            <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 h-full w-full overflow-visible" aria-hidden="true">
                <line x1="0" y1="94" x2="100" y2="94" class="stroke-slate-300" vector-effect="non-scaling-stroke" />
                <polygon points="0,94 {{ $garis }} {{ end($titik)['x'] ?? 0 }},94" class="fill-navy-50" />
                <polyline points="{{ $garis }}" fill="none" stroke-width="2" stroke-linejoin="round" class="stroke-navy-600" vector-effect="non-scaling-stroke" />
            </svg>
            <span x-show="i !== null" x-cloak class="pointer-events-none absolute inset-y-0 w-px bg-navy-300" :style="i !== null && `left: ${titik[i].x}%`" aria-hidden="true"></span>
            <span class="pointer-events-none absolute h-2 w-2 -translate-x-1/2 -translate-y-1/2 rounded-full bg-navy-600 ring-2 ring-white" style="left: {{ end($titik)['x'] ?? 0 }}%; top: {{ end($titik)['y'] ?? 94 }}%" :style="`left: ${titik[i ?? titik.length - 1].x}%; top: ${titik[i ?? titik.length - 1].y}%`" aria-hidden="true"></span>
        </div>
        <p class="mt-1 flex justify-between text-xs text-slate-600" aria-hidden="true"><span>{{ $tgl($hari[0]) }}</span><span>{{ $tgl(end($hari)) }}</span></p>
    </section>

    <section data-masuk aria-label="{{ __('Persentase bulan ini') }}" class="grid grid-cols-2 content-center gap-4 rounded-xl border border-slate-200 bg-white p-4">
        <x-cincin :label="__('Sudah terjual')" :bagian="$summary['traced_sold_l']" :dari="$totals['volume_l']" :rincian="Format::angka($summary['traced_sold_l'], 1).' '.__('dari').' '.Format::liter($totals['volume_l'])" />
        <x-cincin :label="__('Setoran ditolak')" :bagian="$summary['rejected']" :dari="$summary['deposits']" :rincian="Format::angka($summary['rejected']).' '.__('dari').' '.Format::angka($summary['deposits'])" />
    </section>
</div>
