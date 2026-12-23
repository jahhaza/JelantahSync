@php
    $wib = config('jelantahsync.timezone.display');
    $jam = fn ($iso) => \Illuminate\Support\Carbon::parse($iso)->timezone($wib)->translatedFormat('D H.i');
    $angka = fn ($n, $desimal = 0) => number_format($n, $desimal, ',', '.');
    $byDevice = collect($rows)->keyBy('device.id');
    $byCode = collect($rows)->keyBy('device.code');
    $simulasi = collect($rows)->where('simulasi', true)->count();
    $fullAt = collect($recommendations['full_in_24h'])->pluck('full_at', 'device_id');
    $pickups = collect($recommendations['pickup_today'])->sortByDesc('level_pct');
    // Mesin dengan jenis anomali tinggi terbanyak dicek lebih dulu.
    $anomalies = collect($recommendations['high_anomalies'])->groupBy('device_code')->sortByDesc->count();
    $priority = collect($rows)->filter(fn ($r) => $r['level_pct'] > config('jelantahsync.thresholds.green_max'))->sortByDesc('level_pct')->take(10);
    $tempat = fn ($row, $code) => ['judul' => $row['swk']['name'] ?? e($code ?? __('Perangkat tidak dikenal')), 'kode' => $code, 'simulasi' => $row['simulasi'] ?? false];

    $sections = [
        ['id' => 'angkut', 'judul' => __('Perlu diangkut hari ini'), 'jumlah' => $pickups->count(), 'tampil' => 3,
            'catatan' => __('Muatan').' '.$angka($pickups->sum('load_l')).' L',
            'kosong' => __('Tidak ada mesin yang memenuhi ambang angkut.'),
            'items' => $pickups->map(fn ($i) => $tempat($byDevice->get($i['device_id']), $i['device_code']) + [
                'angka' => $angka($i['level_pct']).'%', 'url' => $i['url'], 'tombol' => __('Detail'),
                'ket' => ($f = $fullAt->get($i['device_id'])) ? __('Penuh').' '.$jam($f) : $angka($i['load_l'], 1).' L',
            ])],
        ['id' => 'anomali', 'judul' => __('Anomali prioritas tinggi'), 'jumlah' => count($recommendations['high_anomalies']), 'tampil' => 2,
            'catatan' => $anomalies->count().' '.__('mesin'),
            'kosong' => __('Tidak ada anomali prioritas tinggi.'),
            'items' => $anomalies->map(fn ($g) => $tempat($byCode->get($g[0]['device_code']), $g[0]['device_code']) + [
                'angka' => $g->count(), 'url' => $g[0]['url'], 'tombol' => __('Tinjau'),
                'ket' => $g->pluck('code')->unique()->map(fn ($c) => __('label.anomaly.'.$c))->implode(', '),
            ])],
        ['id' => 'penuh', 'judul' => __('Penuh dalam 24 jam'), 'jumlah' => count($recommendations['full_in_24h']), 'tampil' => 2,
            'catatan' => null,
            'kosong' => __('Belum ada prediksi penuh dalam 24 jam.'),
            'items' => collect($recommendations['full_in_24h'])->map(fn ($i) => $tempat($byDevice->get($i['device_id']), $i['device_code']) + [
                'angka' => $angka($i['level_pct']).'%', 'url' => $i['url'], 'tombol' => __('Detail'),
                'ket' => __('Penuh').' '.$jam($i['full_at']),
            ])],
    ];
    $batas = ['red' => '> '.config('jelantahsync.thresholds.yellow_max').'%', 'yellow' => (config('jelantahsync.thresholds.green_max') + 1).'–'.config('jelantahsync.thresholds.yellow_max').'%', 'green' => '≤ '.config('jelantahsync.thresholds.green_max').'%', 'offline' => '> '.config('jelantahsync.thresholds.offline_hours').' '.__('jam')];
    $warna = ['green' => 'bg-status-green', 'yellow' => 'bg-status-yellow', 'red' => 'bg-status-red', 'offline' => 'bg-status-offline'];
@endphp
<div wire:poll.30s>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<x-page :title="__('Dashboard')" :subtitle="now($wib)->translatedFormat('l, j F Y')" fill flush>
    <x-slot name="stats">
        <dl aria-label="{{ __('Ringkasan SWK') }}" class="order-last grid w-full grid-cols-2 gap-x-6 gap-y-3 sm:w-auto lg:order-none sm:grid-cols-4 lg:divide-x lg:divide-slate-200">
            @foreach ([
                [__('Terkumpul bulan ini'), $angka($stats['liters']).' L', null],
                [__('Mesin merah'), $stats['red'], 'red'],
                [__('Mesin offline'), $stats['offline'], 'offline'],
                [__('Anomali terbuka'), $stats['anomalies'], null],
            ] as [$nama, $nilai, $status])
                <div class="flex flex-col-reverse {{ $loop->first ? '' : 'lg:pl-6' }}">
                    <dt class="text-xs text-slate-600">{{ $nama }}</dt>
                    <dd class="flex items-center gap-2 text-xl font-bold leading-tight text-navy-950">
                        @if ($status)<span class="h-2.5 w-2.5 rounded-full {{ $warna[$status] }}" aria-hidden="true"></span>@endif{{ $nilai }}
                    </dd>
                </div>
            @endforeach
        </dl>
    </x-slot>
    <x-slot name="actions">
        <a href="{{ route('exports', ['dataset' => 'deposits']) }}" class="btn-secondary btn-sm lg:min-h-[40px]"><x-icon name="download" class="h-4 w-4" />{{ __('Ekspor setoran') }}</a>
    </x-slot>

    <section class="relative lg:min-h-0 lg:flex-1" aria-label="{{ __('Peta mesin dan rekomendasi') }}">
        <div class="relative h-[56dvh] min-h-[320px] lg:absolute lg:inset-0 lg:h-auto">
            <div id="map" wire:ignore class="isolate h-full w-full bg-slate-200" role="region" aria-label="{{ __('Peta mesin') }}"></div>

            <div wire:ignore>
                <div id="peta-memuat" role="status" class="absolute inset-0 flex items-center justify-center bg-slate-200 lg:pl-[396px]">
                    <p class="flex items-center gap-3 text-sm font-medium text-slate-700"><x-icon name="refresh" class="h-5 w-5 animate-spin" />{{ __('Memuat peta...') }}</p>
                </div>
                <div id="peta-gagal" role="alert" hidden class="absolute inset-0 flex items-center justify-center bg-slate-200 p-6 lg:pl-[396px]">
                    <div class="max-w-sm text-center">
                        <x-icon name="offline" class="mx-auto h-8 w-8 text-slate-600" />
                        <p class="mt-2 font-semibold">{{ __('Peta gagal dimuat') }}</p>
                        <p class="mt-1 text-sm text-slate-700">{{ __('Periksa koneksi internet. Rekomendasi dan daftar mesin tetap bisa dipakai.') }}</p>
                        <button type="button" onclick="location.reload()" class="btn-secondary mt-4"><x-icon name="refresh" class="h-4 w-4" />{{ __('Muat ulang peta') }}</button>
                    </div>
                </div>
                <p id="latar-gagal" role="alert" hidden class="panel absolute left-3 right-3 top-3 px-3 py-2 text-sm lg:left-auto lg:right-16 lg:top-16 lg:w-72">{{ __('Gambar latar peta gagal dimuat. Titik mesin tetap sesuai lokasinya.') }}</p>
            </div>

            @if (empty($rows))
                <div class="absolute inset-0 flex items-center justify-center p-6 lg:pl-[396px]">
                    <div class="panel max-w-sm p-5 text-center">
                        <p class="font-semibold">{{ __('Tidak ada mesin untuk ditampilkan') }}</p>
                        @if (! $includeSimulation)
                            <p class="mt-1 text-sm text-slate-600">{{ __('Data simulasi sedang disembunyikan dan belum ada mesin dengan data fisik.') }}</p>
                            <button type="button" wire:click="$set('includeSimulation', true)" class="btn-secondary mt-4">{{ __('Tampilkan data simulasi') }}</button>
                        @else
                            <p class="mt-1 text-sm text-slate-600">{{ __('Mesin yang ditambahkan ke SWK akan muncul di sini.') }}</p>
                        @endif
                    </div>
                </div>
            @endif

            <div wire:ignore class="hidden">
                @foreach ($warna as $key => $bg)
                    <div id="pin-{{ $key }}"><span class="flex items-center justify-center rounded-full border-2 border-white font-bold text-white shadow-md {{ $bg }} {{ $key === 'red' ? 'h-9 w-9 text-[13px]' : 'h-[30px] w-[30px] text-xs' }}">@if ($key === 'offline')<x-icon name="offline" class="h-4 w-4" />@endif</span></div>
                @endforeach
            </div>
            <div id="dashboard-rows" class="hidden" data-rows="{{ json_encode($rows, JSON_HEX_APOS | JSON_HEX_QUOT) }}"></div>
        </div>

        {{-- Di HP blok berikut mengalir di bawah peta, di desktop mengambang di atasnya. --}}
        <div class="border-b border-slate-200 bg-white px-4 py-3 lg:absolute lg:bottom-7 lg:right-3 lg:rounded-xl lg:border lg:py-2 lg:shadow-panel">
            <ul aria-label="{{ __('Legenda warna dan jumlah mesin') }}" class="grid grid-cols-2 gap-x-5 gap-y-2 text-xs sm:flex lg:grid xl:flex">
                @foreach ($batas as $key => $rentang)
                    <li class="flex items-center gap-2 whitespace-nowrap">
                        <span class="h-3 w-3 rounded-full {{ $warna[$key] }}" aria-hidden="true"></span>
                        <span><strong class="font-semibold">{{ $summary[$key] }} {{ __('label.device.'.$key) }}</strong> <span class="text-slate-600">{{ $rentang }}</span></span>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="flex flex-wrap items-center gap-x-3 border-b border-slate-200 bg-white px-4 lg:absolute lg:right-3 lg:top-3 lg:rounded-xl lg:border lg:px-3 lg:shadow-panel">
            <label for="include-simulation" class="flex min-h-[44px] items-center gap-2 text-sm lg:min-h-[38px]">
                <input type="checkbox" wire:model.live="includeSimulation" id="include-simulation" class="h-5 w-5 rounded border-slate-400 text-navy-800 focus:ring-navy-500 lg:h-4 lg:w-4" />
                {{ __('Sertakan data simulasi') }}
            </label>
            @if ($simulasi)
                <span class="flex items-center gap-2 text-xs text-slate-600"><x-simulasi />{{ $simulasi }} {{ __('mesin') }}</span>
            @endif
            <span wire:loading.delay wire:target="includeSimulation" role="status" class="text-xs text-slate-600">{{ __('Memuat...') }}</span>
        </div>

        <section x-data="{ buka: true, semua: {} }" id="recommendations" aria-labelledby="judul-rekomendasi"
                 class="bg-white lg:absolute lg:left-3 lg:top-3 lg:flex lg:max-h-[calc(100%-24px)] lg:w-[372px] lg:flex-col lg:overflow-hidden lg:rounded-xl lg:border lg:border-slate-200 lg:shadow-panel">
            <div class="flex shrink-0 items-center gap-2 border-b border-slate-200 py-2 pl-4 pr-2">
                <h2 id="judul-rekomendasi" class="mr-auto">{{ __('Rekomendasi Hari Ini') }}</h2>
                <a href="{{ route('routes.index') }}" wire:navigate class="btn-primary btn-sm">{{ __('Rencana angkut') }}</a>
                <button type="button" x-on:click="buka = ! buka" :aria-expanded="buka" aria-controls="isi-rekomendasi" aria-label="{{ __('Buka atau tutup rekomendasi') }}" class="hidden h-8 w-8 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 lg:flex">
                    <x-icon name="next" class="h-4 w-4 transition-transform duration-200" x-bind:class="buka ? '-rotate-90' : 'rotate-90'" />
                </button>
            </div>
            <div id="isi-rekomendasi" x-show="buka" class="overflow-y-auto" tabindex="0" aria-labelledby="judul-rekomendasi">
                @foreach ($sections as $s)
                    <section aria-labelledby="judul-{{ $s['id'] }}" class="{{ $loop->first ? '' : 'border-t border-slate-200' }}">
                        <div class="flex items-baseline gap-2 px-4 pb-1 pt-3">
                            <h3 id="judul-{{ $s['id'] }}" class="text-sm font-semibold text-navy-950">{{ $s['judul'] }}</h3>
                            <span class="rounded-full bg-navy-50 px-2 text-xs font-semibold leading-5 text-navy-800">{{ $s['jumlah'] }}</span>
                            @if ($s['catatan'] && $s['jumlah'])<span class="ml-auto text-xs text-slate-600">{{ $s['catatan'] }}</span>@endif
                        </div>
                        <ol class="pb-1">
                            @forelse ($s['items'] as $item)
                                <li wire:key="{{ $s['id'] }}-{{ $item['kode'] ?? $loop->index }}" @if ($loop->index >= $s['tampil']) x-show="semua.{{ $s['id'] }}" x-cloak @endif class="flex items-center gap-2.5 py-1.5 pl-3 pr-4">
                                    <span class="w-11 shrink-0 text-right text-base font-bold leading-tight text-navy-950">{{ $item['angka'] }}@if ($s['id'] === 'anomali')<span class="block text-xs font-normal text-slate-600">{{ __('anomali') }}</span>@endif</span>
                                    <span class="min-w-0 flex-1">
                                        {{-- judul sudah di-escape di komponen --}}
                                        <span class="block truncate text-sm font-medium leading-snug">{!! $item['judul'] !!}</span>
                                        <span class="flex items-center gap-1.5 text-xs text-slate-600">@if ($item['simulasi'])<x-simulasi />@endif<span class="truncate" title="{{ $item['ket'] }}">{{ $item['ket'] }}</span></span>
                                    </span>
                                    <a href="{{ $item['url'] }}" wire:navigate aria-label="{{ $item['tombol'] }} {{ $item['kode'] }}" class="btn-secondary btn-sm !px-2.5 !text-xs">{{ $item['tombol'] }}</a>
                                </li>
                            @empty
                                <li class="px-4 py-2 text-sm text-slate-600">{{ $s['kosong'] }}</li>
                            @endforelse
                        </ol>
                        @if ($s['items']->count() > $s['tampil'])
                            <button type="button" x-on:click="semua.{{ $s['id'] }} = ! semua.{{ $s['id'] }}" :aria-expanded="!! semua.{{ $s['id'] }}" class="mb-2 ml-[54px] flex min-h-[44px] items-center px-3 text-xs font-semibold text-navy-700 hover:underline lg:min-h-[24px]">
                                <span x-show="! semua.{{ $s['id'] }}">{{ __('Tampilkan') }} {{ $s['items']->count() - $s['tampil'] }} {{ __('lagi') }}</span><span x-show="semua.{{ $s['id'] }}" x-cloak>{{ __('Ringkas') }}</span>
                            </button>
                        @endif
                    </section>
                @endforeach
            </div>
        </section>
    </section>

    <section aria-labelledby="judul-prioritas" class="shrink-0 border-t border-slate-200 pb-4 pt-3">
        <div class="flex flex-wrap items-baseline gap-x-3 px-4 pb-2 sm:px-6 lg:px-3">
            <h2 id="judul-prioritas">{{ __('Mesin prioritas') }}</h2>
            <p class="order-last w-full text-xs text-slate-600 sm:order-none sm:w-auto">{{ __('Isi tertinggi lebih dulu, waktu dalam WIB') }}</p>
            <a href="{{ route('devices.index') }}" wire:navigate class="link ml-auto inline-flex min-h-[44px] items-center text-sm lg:min-h-0">{{ __('Lihat semua mesin') }}</a>
        </div>
        @if ($priority->isEmpty())
            <p class="px-4 text-sm text-slate-600 sm:px-6 lg:px-3">{{ __('Tidak ada mesin yang isinya di atas') }} {{ config('jelantahsync.thresholds.green_max') }}%.</p>
        @else
            <ul class="flex snap-x scroll-px-4 gap-3 sm:scroll-px-6 lg:scroll-px-3 overflow-x-auto px-4 pb-1 sm:px-6 lg:px-3" tabindex="0" aria-labelledby="judul-prioritas">
                @foreach ($priority as $row)
                    <li wire:key="kartu-{{ $row['device']['id'] }}" class="w-[288px] shrink-0 snap-start">
                        <a href="{{ route('devices.show', $row['device']['id']) }}" wire:navigate class="card flex h-full gap-3 p-3 transition-colors duration-200 hover:border-navy-300 focus-visible:-outline-offset-2">
                            <x-tank :pct="$row['level_pct']" :status="$row['status']" class="h-[84px] w-[50px]" />
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold leading-snug">{!! $row['swk']['name'] !!}</span>
                                <span class="flex items-center gap-1.5 text-xs text-slate-600">{!! $row['device']['code'] !!}@if ($row['simulasi'])<x-simulasi />@endif</span>
                                <span class="mt-1 flex items-center gap-2"><strong class="text-lg font-bold leading-tight text-navy-950">{!! $row['baca']['pct'] !!}</strong><span class="whitespace-nowrap text-sm text-slate-700">{!! $row['baca']['liter'] !!}</span><x-status :status="$row['status']" class="ml-auto" /></span>
                                <span class="mt-1 grid grid-cols-[auto_1fr] gap-x-2 text-xs text-slate-600">
                                    <span>{{ __('Sync') }}</span><span class="text-right text-slate-900">{!! $row['baca']['sync'] !!}</span>
                                    <span>{{ __('Prediksi penuh') }}</span><span class="text-right text-slate-900">{!! $row['baca']['penuh'] !!}</span>
                                </span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-page>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            const label = @js(__('label.device'));
            let map = null, layer = null, last = null;
            const tampil = (id, ya) => { document.getElementById(id).hidden = ! ya; };

            function render() {
                const el = document.getElementById('map');
                if (!el) return;
                if (typeof L === 'undefined') { tampil('peta-memuat', false); tampil('peta-gagal', true); return; }
                if (map && map.getContainer() !== el) return; // peta milik kunjungan halaman sebelumnya
                const first = !map;
                // Panel rekomendasi menutupi sisi kiri peta di desktop.
                const kiri = innerWidth >= 1024 ? 396 : 0;
                if (first) {
                    map = L.map(el, { zoomControl: false }).setView([-7.2575, 112.7521], 12);
                    L.control.zoom({ position: 'topright', zoomInTitle: @js(__('Perbesar')), zoomOutTitle: @js(__('Perkecil')) }).addTo(map);
                    let ubin = 0;
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors',
                        maxZoom: 19,
                    }).on('tileload', () => { ubin++; tampil('latar-gagal', false); })
                      .on('tileerror', () => { if (! ubin) tampil('latar-gagal', true); })
                      .addTo(map);
                    layer = L.featureGroup().addTo(map);
                    new ResizeObserver(() => map.invalidateSize()).observe(el);
                    tampil('peta-memuat', false);
                }

                const data = document.getElementById('dashboard-rows').dataset.rows || '[]';
                if (data === last) return; // popup yang sedang dibuka tidak ikut tertutup tiap poll
                last = data;
                layer.clearLayers();

                JSON.parse(data).forEach(function (row) {
                    if (row.swk.lat == null || row.swk.lng == null) return;
                    const pin = document.getElementById('pin-' + row.status).firstElementChild.cloneNode(true);
                    if (row.status !== 'offline') pin.textContent = Math.round(row.level_pct ?? 0);
                    const size = row.status === 'red' ? 36 : 30;
                    const baris = (nama, isi) => '<div class="flex justify-between gap-6"><span class="text-slate-600">' + nama + '</span><span class="font-medium">' + isi + '</span></div>';
                    // Semua teks baris sudah di-escape server (e()).
                    L.marker([row.swk.lat, row.swk.lng], {
                        icon: L.divIcon({ className: '', html: pin.outerHTML, iconSize: [size, size], iconAnchor: [size / 2, size / 2], popupAnchor: [0, -14] }),
                        title: row.device.code + ', ' + label[row.status] + ', ' + row.baca.pct,
                        zIndexOffset: row.status === 'red' ? 1000 : 0,
                    }).bindPopup(
                        '<div class="text-base font-semibold leading-snug">' + row.swk.name + '</div>' +
                        '<div class="mb-2 text-xs text-slate-600">' + row.device.code + (row.simulasi ? ' <strong class="font-semibold text-navy-700">SIMULASI</strong>' : '') + '</div>' +
                        baris(@js(__('Status')), label[row.status]) +
                        baris(@js(__('Isi')), row.baca.pct + ' (' + row.baca.liter + ')') +
                        baris(@js(__('Sync terakhir')), row.baca.sync) +
                        baris(@js(__('Prediksi penuh')), row.baca.penuh) +
                        '<a href="/devices/' + row.device.id + '" class="btn-primary btn-sm mt-3 w-full !text-white">' + @js(__('Buka detail mesin')) + '</a>',
                        { minWidth: 230, autoPanPaddingTopLeft: [kiri + 8, 16], autoPanPaddingBottomRight: [64, 16] }
                    ).addTo(layer);
                });

                // Hanya saat pertama, supaya zoom pengguna tidak direset tiap poll.
                if (first && layer.getLayers().length) map.fitBounds(layer.getBounds(), { paddingTopLeft: [kiri + 24, 60], paddingBottomRight: [24, 60] });
            }

            render();

            function boot() { Livewire.hook('morphed', render); }
            if (window.Livewire) boot();
            else document.addEventListener('livewire:init', boot);
        })();
    </script>
</div>
