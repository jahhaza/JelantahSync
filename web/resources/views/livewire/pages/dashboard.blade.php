@php
    use App\Support\Format;
    use Illuminate\Support\Carbon;

    $wib = config('jelantahsync.timezone.display');
    $byDevice = collect($rows)->keyBy('device.id');
    $byCode = collect($rows)->keyBy('device.code');
    $simulasi = collect($rows)->where('simulasi', true)->count();
    $fullAt = collect($recommendations['full_in_24h'])->pluck('full_at', 'device_id')->map(fn ($iso) => Format::waktu(Carbon::parse($iso)));
    $pickups = collect($recommendations['pickup_today'])->sortByDesc('level_pct');
    // Mesin dengan jenis anomali tinggi terbanyak dicek lebih dulu.
    $anomalies = collect($recommendations['high_anomalies'])->groupBy('device_code')->sortByDesc->count();
    // Nama SWK di $rows sudah di-escape komponen.
    $nama = fn ($row, $code) => $row['swk']['name'] ?? e($code ?? __('Perangkat tidak dikenal'));

    $lists = [
        'angkut' => [
            'tab' => [__('Angkut'), $pickups->count()],
            'catatan' => __('Muatan').' '.Format::liter($pickups->sum('load_l'), 0),
            'kosong' => __('Tidak ada mesin yang memenuhi ambang angkut.'),
            'items' => $pickups->take(5)->map(fn ($i) => [
                'nama' => $nama($byDevice->get($i['device_id']), $i['device_code']),
                'ket' => $i['device_code'].', '.(($f = $fullAt->get($i['device_id'])) ? __('penuh').' '.$f : Format::liter($i['load_l'])),
                'nilai' => Format::persen($i['level_pct']), 'url' => $i['url'],
                'tangki' => [$i['level_pct'], $byDevice->get($i['device_id'])['status'] ?? 'offline'],
            ]),
            'semua' => [route('devices.index', ['urut' => 'isi', 'arah' => 'desc']), __('Lihat semua mesin')],
        ],
        'anomali' => [
            'tab' => [__('Anomali'), count($recommendations['high_anomalies'])],
            'catatan' => __('Prioritas tinggi di').' '.$anomalies->count().' '.__('mesin'),
            'kosong' => __('Tidak ada anomali prioritas tinggi.'),
            'items' => $anomalies->take(5)->map(fn ($g) => [
                'nama' => $nama($byCode->get($g[0]['device_code']), $g[0]['device_code']),
                'ket' => $g->pluck('code')->unique()->map(fn ($c) => __('label.anomaly.'.$c))->implode(', '),
                'nilai' => $g->count().' '.__('anomali'), 'url' => $g[0]['url'],
            ]),
            'semua' => [route('anomalies.index'), __('Tinjau semua anomali')],
        ],
        'penuh' => [
            'tab' => [__('Segera penuh'), count($recommendations['full_in_24h'])],
            'catatan' => __('Dalam 24 jam'),
            'kosong' => __('Belum ada prediksi penuh dalam 24 jam.'),
            'items' => collect($recommendations['full_in_24h'])->take(5)->map(fn ($i) => [
                'nama' => $nama($byDevice->get($i['device_id']), $i['device_code']),
                'ket' => $i['device_code'].', '.__('kini').' '.Format::persen($i['level_pct']),
                'nilai' => $fullAt->get($i['device_id']), 'url' => $i['url'],
            ]),
            'semua' => [route('devices.index', ['urut' => 'penuh']), __('Lihat semua mesin')],
        ],
    ];
    $batas = ['red' => '> '.config('jelantahsync.thresholds.yellow_max').'%', 'yellow' => (config('jelantahsync.thresholds.green_max') + 1).'–'.config('jelantahsync.thresholds.yellow_max').'%', 'green' => '≤ '.config('jelantahsync.thresholds.green_max').'%', 'offline' => '> '.config('jelantahsync.thresholds.offline_hours').' '.__('jam')];
    $warna = ['green' => 'bg-status-green', 'yellow' => 'bg-status-yellow', 'red' => 'bg-status-red', 'offline' => 'bg-status-offline'];
@endphp
<div wire:poll.30s>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<x-page :title="__('Dashboard')" :subtitle="now($wib)->translatedFormat('D, j M Y')" fill>
    <x-slot name="simulasi">
        @php($sebagian = $simulasi.' '.__('dari').' '.count($rows).' '.__('mesin'))
        <label for="include-simulation" title="{{ $includeSimulation ? $sebagian : __('Data simulasi disembunyikan') }}" class="inline-flex min-h-[44px] items-center gap-2 whitespace-nowrap rounded border border-dashed border-navy-600 bg-navy-50 px-2 text-xs text-navy-800 transition-colors hover:bg-navy-100 lg:min-h-[24px]">
            <input type="checkbox" wire:model.live="includeSimulation" id="include-simulation" class="h-4 w-4 rounded border-navy-600 text-navy-800 focus:ring-navy-500" />
            <strong class="font-bold">SIMULASI</strong>
            {{-- Jumlahnya hanya ditulis kalau sumber mesin campuran. --}}
            <span wire:loading.delay.remove wire:target="includeSimulation" class="{{ $includeSimulation && $simulasi === count($rows) ? 'sr-only' : '' }}">{{ $includeSimulation ? $sebagian : __('disembunyikan') }}</span>
            <span wire:loading.delay wire:target="includeSimulation" role="status">{{ __('Memuat...') }}</span>
        </label>
    </x-slot>
    <x-slot name="stats">
        <dl data-masuk aria-label="{{ __('Ringkasan SWK') }}" class="order-last grid w-full grid-cols-2 items-center gap-x-4 gap-y-3 sm:flex xl:order-none xl:w-auto xl:gap-x-3 2xl:gap-x-6">
            <div class="col-span-2 flex items-center gap-3 rounded-lg bg-navy-50 px-3 py-2 sm:mr-2">
                <dt class="order-last text-sm font-medium leading-tight text-navy-900">{{ __('perlu diangkut') }}<br>{{ __('hari ini') }}</dt>
                <dd class="text-xl font-bold leading-none text-navy-950">{{ $pickups->count() }}</dd>
            </div>
            @foreach ([
                [__('Terkumpul bulan ini'), Format::liter($stats['liters'], 0), null],
                [__('Mesin penuh'), $stats['red'], 'red'],
                [__('Mesin offline'), $stats['offline'], 'offline'],
                [__('Anomali terbuka'), $stats['anomalies'], null],
            ] as [$nama, $nilai, $status])
                <div class="flex flex-col-reverse">
                    @php($pudar = $status && ! $nilai)
                    <dt class="whitespace-nowrap text-xs {{ $pudar ? 'text-slate-500' : 'text-slate-600' }}">{{ $nama }}</dt>
                    <dd class="flex items-center gap-2 text-sm {{ $pudar ? 'text-slate-500' : 'font-semibold text-navy-950' }}">
                        @if ($status)<span class="h-2 w-2 rounded-full {{ $pudar ? 'bg-slate-300' : $warna[$status] }}" aria-hidden="true"></span>@endif{{ $nilai }}
                    </dd>
                </div>
            @endforeach
        </dl>
    </x-slot>
    <x-slot name="actions">
        {{-- Di layar laptop hanya ikon, supaya header tetap satu baris. --}}
        <x-button variant="secondary" :href="route('exports', ['dataset' => 'deposits'])" title="{{ __('Unduh setoran') }}" class="min-[1280px]:max-[1535px]:px-3"><x-icon name="download" class="h-4 w-4" /><span class="min-[1280px]:max-[1535px]:sr-only">{{ __('Unduh setoran') }}</span></x-button>
    </x-slot>

    <section class="relative lg:min-h-0 lg:flex-1" aria-label="{{ __('Peta mesin dan rekomendasi') }}">
        <div class="relative h-[56dvh] min-h-[320px] lg:absolute lg:inset-0 lg:h-auto">
            <div id="map" wire:ignore class="isolate h-full w-full bg-slate-200" role="region" aria-label="{{ __('Peta mesin') }}"></div>

            <div wire:ignore>
                <div id="peta-memuat" role="status" class="absolute inset-0 flex items-center justify-center bg-slate-200 lg:left-[408px]">
                    <p class="flex items-center gap-3 text-sm font-medium text-slate-700"><x-icon name="refresh" class="h-5 w-5 animate-spin" />{{ __('Memuat peta...') }}</p>
                </div>
                <div id="peta-gagal" role="alert" hidden class="absolute inset-0 flex items-center justify-center bg-slate-200 p-6 lg:left-[408px]">
                    <div class="max-w-sm text-center">
                        <x-icon name="offline" class="mx-auto h-8 w-8 text-slate-600" />
                        <p class="mt-2 font-semibold">{{ __('Peta gagal dimuat') }}</p>
                        <p class="mt-1 text-sm text-slate-700">{{ __('Periksa koneksi internet. Rekomendasi dan daftar mesin tetap bisa dipakai.') }}</p>
                        <x-button variant="secondary" onclick="location.reload()" class="mt-4"><x-icon name="refresh" class="h-4 w-4" />{{ __('Muat ulang peta') }}</x-button>
                    </div>
                </div>
                <p id="latar-gagal" role="alert" hidden class="panel absolute left-3 right-3 top-3 px-3 py-2 text-sm lg:left-auto lg:right-16 lg:w-72">{{ __('Gambar latar peta gagal dimuat. Titik mesin tetap sesuai lokasinya.') }}</p>
            </div>

            @if (empty($rows))
                <div class="absolute inset-0 flex items-center justify-center p-6 lg:left-[408px]">
                    <div class="panel max-w-sm p-6 text-center">
                        <p class="font-semibold">{{ __('Tidak ada mesin untuk ditampilkan') }}</p>
                        @if (! $includeSimulation)
                            <p class="mt-1 text-sm text-slate-600">{{ __('Data simulasi sedang disembunyikan dan belum ada mesin dengan data fisik.') }}</p>
                            <x-button variant="secondary" wire:click="$set('includeSimulation', true)" class="mt-4">{{ __('Tampilkan data simulasi') }}</x-button>
                        @else
                            <p class="mt-1 text-sm text-slate-600">{{ __('Mesin yang ditambahkan ke SWK akan muncul di sini.') }}</p>
                        @endif
                    </div>
                </div>
            @endif

            <div wire:ignore class="hidden">
                @foreach ($warna as $key => $bg)
                    <div id="pin-{{ $key }}"><span class="flex items-center justify-center rounded-full border-2 border-white font-bold text-white shadow-md {{ $bg }} {{ $key === 'red' ? 'h-9 w-9 text-xs' : 'h-[30px] w-[30px] text-xs' }}">@if ($key === 'offline')<x-icon name="offline" class="h-4 w-4" />@endif</span></div>
                @endforeach
            </div>
            <div id="dashboard-rows" class="hidden" data-rows="{{ json_encode($rows, JSON_HEX_APOS | JSON_HEX_QUOT) }}"></div>
        </div>

        {{-- Di HP blok berikut mengalir di bawah peta, di desktop mengambang di atasnya. --}}
        <div data-masuk class="border-b border-slate-200 bg-white px-4 py-3 lg:absolute lg:bottom-8 lg:right-3 lg:rounded-xl lg:border lg:py-2 lg:shadow-panel">
            <ul aria-label="{{ __('Legenda warna dan jumlah mesin') }}" class="grid grid-cols-2 gap-x-4 gap-y-2 text-xs sm:flex lg:grid xl:flex">
                @foreach ($batas as $key => $rentang)
                    @php($pudar = ! $summary[$key] && in_array($key, ['red', 'offline'], true))
                    <li class="flex items-center gap-2 whitespace-nowrap {{ $pudar ? 'text-slate-500' : '' }}">
                        <span class="h-3 w-3 rounded-full {{ $warna[$key] }} {{ $pudar ? 'opacity-40' : '' }}" aria-hidden="true"></span>
                        <span><strong class="{{ $pudar ? 'font-normal' : 'font-semibold' }}">{{ $summary[$key] }} {{ __('label.device.'.$key) }}</strong> <span class="{{ $pudar ? '' : 'text-slate-600' }}">{{ $rentang }}</span></span>
                    </li>
                @endforeach
            </ul>
        </div>

        <section x-data="{ daftar: 'angkut', buka: true }" id="recommendations" aria-labelledby="judul-rekomendasi"
                 class="bg-white lg:absolute lg:left-3 lg:top-3 lg:w-[384px] lg:overflow-hidden lg:rounded-xl lg:border lg:border-slate-200 lg:shadow-panel">
            <div class="flex items-center justify-between gap-2 py-1 pl-4 pr-1">
                <h2 id="judul-rekomendasi">{{ __('Rekomendasi Hari Ini') }}</h2>
                <button type="button" x-on:click="buka = ! buka" x-bind:aria-expanded="buka" aria-expanded="true" aria-controls="isi-rekomendasi" aria-label="{{ __('Daftar rekomendasi') }}"
                        class="flex h-11 w-11 items-center justify-center rounded-lg text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900 lg:h-9 lg:w-9">
                    <x-icon name="next" class="h-4 w-4 rotate-90 transition-transform" x-bind:class="buka && '!-rotate-90'" />
                </button>
            </div>
            <div id="isi-rekomendasi" class="lipat" x-bind:class="buka || 'lipat-tutup'"><div>
            <x-tabs :items="array_map(fn ($l) => $l['tab'], $lists)" model="daftar" active="angkut" :label="__('Jenis rekomendasi')" client rata />
            @foreach ($lists as $key => $list)
                <div class="muncul" x-show="daftar === '{{ $key }}'" @if (! $loop->first) x-cloak @endif>
                    <ol>
                        @forelse ($list['items'] as $item)
                            <li wire:key="{{ $key }}-{{ $loop->index }}">
                                <a href="{{ $item['url'] }}" wire:navigate class="group flex h-14 items-center gap-4 px-4 py-2 transition-colors hover:bg-navy-50 focus-visible:-outline-offset-2">
                                    @isset($item['tangki'])<x-tangki :pct="$item['tangki'][0]" :status="$item['tangki'][1]" />@endisset
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-semibold text-slate-900">{!! $item['nama'] !!}</span>
                                        <span class="block truncate text-xs text-slate-600" title="{{ $item['ket'] }}">{{ $item['ket'] }}</span>
                                    </span>
                                    <span class="whitespace-nowrap text-sm font-semibold text-navy-950">{{ $item['nilai'] }}</span>
                                    <x-icon name="next" class="h-4 w-4 text-slate-400 transition group-hover:translate-x-1 group-hover:text-navy-800" />
                                </a>
                            </li>
                        @empty
                            <li class="flex h-14 items-center px-4 text-sm">{{ $list['kosong'] }}</li>
                        @endforelse
                    </ol>
                    <div class="flex items-center justify-between gap-4 px-4 text-xs text-slate-600">
                        <a href="{{ $list['semua'][0] }}" wire:navigate class="link flex min-h-[44px] items-center text-sm lg:min-h-[36px]">{{ $list['semua'][1] }}</a>
                        @if ($list['items']->isNotEmpty())<span>{{ $list['catatan'] }}</span>@endif
                    </div>
                </div>
            @endforeach
                <div class="px-4 pb-4 pt-1">
                    <x-button :href="route('routes.index')" wire:navigate class="w-full"><x-icon name="truck" class="h-4 w-4" />{{ auth()->user()->can('create', \App\Models\Route::class) ? __('Buat rencana angkut') : __('Buka rencana angkut') }}</x-button>
                </div>
            </div></div>
        </section>
    </section>
</x-page>

    <script>
        (function () {
            const label = @js(__('label.device'));
            // Semua mesin simulasi: cukup penanda di header. Campuran: popup menyebut sumbernya.
            const campuran = @js($simulasi > 0 && $simulasi < count($rows));
            let map = null, layer = null, last = null, pas = false;
            const penanda = new Map();
            const kalem = matchMedia('(prefers-reduced-motion: reduce)').matches;
            const tampil = (id, ya) => { document.getElementById(id).hidden = ! ya; };

            function render() {
                const el = document.getElementById('map');
                if (!el || typeof L === 'undefined') return;
                if (map && map.getContainer() !== el) return; // peta milik kunjungan halaman sebelumnya
                const first = !map;
                // Panel rekomendasi dan menu yang terbuka menutupi sisi kiri peta di desktop.
                const kiri = () => innerWidth < 1024 ? 0 : 408 + (innerWidth >= 1280 && ! document.documentElement.hasAttribute('data-lipat') ? 188 : 0);
                const jarakPopup = () => [kiri() + 8, 16];
                if (first) {
                    map = L.map(el, { zoomControl: false, zoomAnimation: ! kalem, inertia: ! kalem }).setView([-7.2575, 112.7521], 12);
                    // Geseran peta saat popup dibuka dianimasikan lewat JS, jadi tidak ikut aturan CSS.
                    if (kalem) map.panBy = (jarak) => L.Map.prototype.panBy.call(map, jarak, { animate: false });
                    L.control.zoom({ position: 'topright', zoomInTitle: @js(__('Perbesar')), zoomOutTitle: @js(__('Perkecil')) }).addTo(map);
                    let ubin = 0;
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors',
                        maxZoom: 19,
                    }).on('tileload', () => { ubin++; tampil('latar-gagal', false); })
                      .on('tileerror', () => { if (! ubin) tampil('latar-gagal', true); })
                      .addTo(map);
                    layer = L.featureGroup().addTo(map);
                    // Menu yang dilipat tidak mengubah ukuran peta. Dihitung ulang sekali setelah gerak selesai, atau setelah jendela berhenti diubah.
                    let tunda, lebar = innerWidth;
                    const sesuaikan = () => {
                        map.invalidateSize({ pan: innerWidth !== lebar });
                        lebar = innerWidth;
                        penanda.forEach((m) => { m.getPopup().options.autoPanPaddingTopLeft = jarakPopup(); });
                    };
                    document.getElementById('konten').addEventListener('menu-selesai', sesuaikan);
                    let awal = true;
                    new ResizeObserver(() => {
                        if (awal) return awal = false; // panggilan pertama hanya karena mulai diamati
                        clearTimeout(tunda);
                        tunda = setTimeout(sesuaikan, 100);
                    }).observe(el);
                    tampil('peta-memuat', false);
                }

                const data = document.getElementById('dashboard-rows').dataset.rows || '[]';
                if (data === last) return; // popup yang sedang dibuka tidak ikut tertutup tiap poll
                last = data;
                const lama = new Set(penanda.keys());

                JSON.parse(data).forEach(function (row) {
                    if (row.swk.lat == null || row.swk.lng == null) return;
                    const pin = document.getElementById('pin-' + row.status).firstElementChild.cloneNode(true);
                    if (row.status !== 'offline') pin.textContent = Math.round(row.level_pct ?? 0);
                    const size = row.status === 'red' ? 36 : 30;
                    const baris = (nama, isi) => '<div class="flex justify-between gap-6"><span class="text-slate-600">' + nama + '</span><span class="font-medium">' + isi + '</span></div>';
                    // Semua teks baris sudah di-escape server (e()).
                    const posisi = [row.swk.lat, row.swk.lng];
                    const judul = row.device.code + ', ' + label[row.status] + ', ' + row.baca.pct;
                    const zIndexOffset = row.status === 'red' ? 1000 : 0;
                    const popup =
                        '<div class="text-base font-semibold leading-snug">' + row.swk.name + '</div>' +
                        '<div class="mb-2 text-xs text-slate-600">' + row.device.code + (campuran && row.simulasi ? ', SIMULASI' : '') + '</div>' +
                        baris(@js(__('Status')), label[row.status]) +
                        baris(@js(__('Isi')), row.baca.pct + ' (' + row.baca.liter + ')') +
                        baris(@js(__('Sync terakhir')), row.baca.sync) +
                        baris(@js(__('Prediksi penuh')), row.baca.penuh) +
                        '<a href="/devices/' + row.device.id + '" class="btn-primary mt-3 w-full !text-white">' + @js(__('Buka detail mesin')) + '</a>';

                    // Marker yang sudah ada diperbarui di tempat: tidak berkedip, dan popup yang terbuka tetap terbuka.
                    lama.delete(row.device.id);
                    let m = penanda.get(row.device.id);
                    if (! m) {
                        m = L.marker(posisi, { icon: L.divIcon(), title: judul, zIndexOffset })
                            .bindPopup(popup, { minWidth: 230, autoPanPaddingTopLeft: jarakPopup(), autoPanPaddingBottomRight: [64, 16] })
                            .addTo(layer);
                        penanda.set(row.device.id, m);
                    } else if (m.getPopup().getContent() !== popup) m.setPopupContent(popup);
                    if (! m.getLatLng().equals(posisi)) m.setLatLng(posisi);
                    if (m.rupa !== pin.outerHTML) {
                        m.rupa = pin.outerHTML;
                        m.setIcon(L.divIcon({ className: '', html: pin.outerHTML, iconSize: [size, size], iconAnchor: [size / 2, size / 2], popupAnchor: [0, -14] }));
                        m.setZIndexOffset(zIndexOffset);
                    }
                    m.getElement().title = judul;
                });
                lama.forEach((id) => { penanda.get(id).remove(); layer.removeLayer(penanda.get(id)); penanda.delete(id); });

                // Hanya sekali, supaya zoom pengguna tidak direset tiap poll. Jarak: panel di kiri, tombol zoom di kanan, legenda di bawah.
                if (pas || ! layer.getLayers().length) return;
                pas = true;
                map.fitBounds(layer.getBounds(), { paddingTopLeft: [kiri() + 24, 24], paddingBottomRight: [64, kiri() ? 80 : 24], animate: false });
            }

            // Saat pindah halaman lewat menu, <script src> tidak ditunggu, jadi Leaflet dimuat dari sini.
            if (window.L) render();
            else {
                const s = document.createElement('script');
                s.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
                s.onload = render;
                s.onerror = () => { if (document.getElementById('peta-gagal')) { tampil('peta-memuat', false); tampil('peta-gagal', true); } };
                document.head.append(s);
            }

            function boot() { Livewire.hook('morphed', render); }
            if (window.Livewire) boot();
            else document.addEventListener('livewire:init', boot);
        })();
    </script>
</div>
