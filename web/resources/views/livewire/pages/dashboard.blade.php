@php
    $wib = config('jelantahsync.timezone.display');
    $byDevice = collect($rows)->keyBy('device.id');
    $pickups = collect($recommendations['pickup_today'])->sortByDesc('level_pct');
    $fullAt = collect($recommendations['full_in_24h'])->pluck('full_at', 'device_id');
    $simulasi = collect($rows)->where('simulasi', true)->count();
@endphp
<div>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<x-page :title="__('Dashboard')" :subtitle="now($wib)->translatedFormat('l, j F Y')">
    <x-slot name="actions">
        @if ($simulasi)
            <span class="flex items-center gap-2 text-sm text-slate-700"><x-simulasi />{{ $simulasi }} {{ __('dari') }} {{ count($rows) }} {{ __('mesin') }}</span>
        @endif
        <label for="include-simulation" class="flex min-h-[44px] items-center gap-2 px-2 text-sm">
            <input type="checkbox" wire:model.live="includeSimulation" id="include-simulation" class="h-5 w-5 rounded border-slate-400 text-navy-800 focus:ring-navy-500" />
            {{ __('Sertakan data simulasi') }}
        </label>
        <a href="{{ route('exports', ['dataset' => 'deposits']) }}" class="btn-secondary"><x-icon name="download" />{{ __('Ekspor Setoran (CSV)') }}</a>
    </x-slot>

    <div class="grid gap-4 lg:grid-cols-[minmax(340px,5fr)_7fr]" wire:poll.30s id="recommendations">
        <div class="flex flex-col gap-4 lg:h-[580px]">
        <section class="card flex flex-col overflow-hidden lg:max-h-[400px]" aria-labelledby="judul-angkut">
            <div class="bg-navy-900 p-4 text-white">
                <p class="text-sm text-navy-100">{{ __('Rekomendasi Hari Ini') }}</p>
                <div class="mt-1 flex items-center gap-4">
                    <span class="font-mono text-5xl font-semibold leading-none">{{ $pickups->count() }}</span>
                    <div>
                        <h2 id="judul-angkut" class="text-white">{{ __('Perlu diangkut hari ini') }}</h2>
                        <p class="text-sm text-navy-100">{{ __('Perkiraan muatan') }} {{ number_format($pickups->sum('load_l'), 0, ',', '.') }} L</p>
                    </div>
                </div>
                <a href="{{ route('routes.index') }}" wire:navigate class="btn mt-4 w-full bg-white text-navy-900 hover:bg-navy-100 focus-visible:outline-white"><x-icon name="truck" />{{ __('Buka Rencana Angkut') }}</a>
            </div>
            <ul class="max-h-96 flex-1 divide-y divide-slate-200 overflow-y-auto lg:max-h-none" tabindex="0" aria-label="{{ __('Daftar mesin yang perlu diangkut') }}">
                @forelse ($pickups as $item)
                    @php($row = $byDevice->get($item['device_id']))
                    <li wire:key="angkut-{{ $item['device_id'] }}">
                        <a href="{{ $item['url'] }}" wire:navigate class="grid grid-cols-[1fr_auto] items-center gap-x-4 px-4 py-2.5 transition-colors duration-200 hover:bg-navy-50 focus-visible:-outline-offset-2">
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-semibold">{!! $row['swk']['name'] ?? e($item['device_code']) !!}</span>
                                <span class="flex items-center gap-2 text-xs text-slate-600"><span class="font-mono">{{ $item['device_code'] }}</span>@if ($row['simulasi'] ?? true)<x-simulasi class="!px-1 !py-0" />@endif</span>
                            </span>
                            <span class="text-right">
                                <span class="block font-mono text-lg font-semibold leading-tight">{{ number_format($item['level_pct'], 0) }}%</span>
                                <span class="block text-xs text-slate-600">{{ number_format($item['load_l'], 1, ',', '.') }} L{{ ($full = $fullAt->get($item['device_id'])) ? ', '.__('penuh').' '.\Illuminate\Support\Carbon::parse($full)->timezone($wib)->translatedFormat('D H.i') : '' }}</span>
                            </span>
                        </a>
                    </li>
                @empty
                    <li class="p-6 text-center text-sm text-slate-600">{{ __('Tidak ada mesin yang memenuhi ambang angkut.') }}</li>
                @endforelse
            </ul>
        </section>

        <section class="card flex min-h-0 flex-1 flex-col overflow-hidden" aria-labelledby="judul-24jam">
            <div class="card-head">
                <h2 id="judul-24jam">{{ __('Penuh dalam 24 jam') }}</h2>
                <span class="font-mono text-lg font-semibold">{{ count($recommendations['full_in_24h']) }}</span>
            </div>
            @if (empty($recommendations['full_in_24h']))
                <p class="p-4 text-sm text-slate-600">{{ __('Belum ada prediksi penuh dalam 24 jam.') }}</p>
            @else
                <ul class="max-h-72 divide-y divide-slate-200 overflow-y-auto lg:max-h-none" tabindex="0" aria-labelledby="judul-24jam">
                    @foreach ($recommendations['full_in_24h'] as $item)
                        <li>
                            <a href="{{ $item['url'] }}" wire:navigate class="flex min-h-[44px] items-center justify-between gap-4 px-4 py-2 text-sm transition-colors duration-200 hover:bg-navy-50 focus-visible:-outline-offset-2">
                                <span class="font-mono">{{ $item['device_code'] }}</span>
                                <span>{{ __('kini') }} {{ number_format($item['level_pct'], 0) }}%, {{ __('penuh') }} {{ \Illuminate\Support\Carbon::parse($item['full_at'])->timezone($wib)->translatedFormat('D H.i') }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
        </div>

        <section class="card flex flex-col overflow-hidden lg:h-[580px]" aria-labelledby="judul-peta">
            <div class="card-head">
                <h2 id="judul-peta">{{ __('Ringkasan SWK') }}</h2>
                <p class="text-xs text-slate-600">{{ __('Diperbarui') }} {{ now($wib)->format('H.i') }} WIB, {{ __('otomatis tiap 30 detik') }}</p>
            </div>
            <dl class="grid grid-cols-2 border-b border-slate-200 sm:grid-cols-4">
                @foreach (['red', 'yellow', 'green', 'offline'] as $key)
                    <div class="flex items-center justify-between gap-2 px-4 py-2.5">
                        <dt><x-status :status="$key" /></dt>
                        <dd class="font-mono text-xl font-semibold">{{ $summary[$key] }}</dd>
                    </div>
                @endforeach
            </dl>
            <div id="map" wire:ignore class="isolate h-80 w-full bg-slate-200 lg:h-auto lg:flex-1" role="region" aria-label="{{ __('Peta mesin') }}"></div>
            <div wire:ignore class="hidden">
                @foreach (['green' => 'check', 'yellow' => 'clock', 'red' => 'alert', 'offline' => 'offline'] as $key => $icon)
                    <div id="pin-{{ $key }}"><span class="flex h-7 w-7 items-center justify-center rounded-full border-2 border-white text-white shadow {{ ['green' => 'bg-status-green', 'yellow' => 'bg-status-yellow', 'red' => 'bg-status-red', 'offline' => 'bg-status-offline'][$key] }}"><x-icon :name="$icon" class="h-4 w-4" /></span></div>
                @endforeach
            </div>
            <div id="dashboard-rows" class="hidden" data-rows="{{ json_encode($rows, JSON_HEX_APOS | JSON_HEX_QUOT) }}"></div>
        </section>

        <section class="card lg:col-span-2" aria-labelledby="judul-anomali">
            <div class="card-head">
                <h2 id="judul-anomali">{{ __('Anomali prioritas tinggi') }} <span class="ml-1 text-lg">{{ count($recommendations['high_anomalies']) }}</span></h2>
                <a href="{{ route('anomalies.index') }}" wire:navigate class="link inline-flex min-h-[44px] items-center text-sm">{{ __('Tinjau semua') }}</a>
            </div>
            @if (empty($recommendations['high_anomalies']))
                <p class="p-4 text-sm text-slate-600">{{ __('Tidak ada anomali prioritas tinggi.') }}</p>
            @else
                <ul class="max-h-72 divide-y divide-slate-200 overflow-y-auto" tabindex="0" aria-labelledby="judul-anomali">
                    @foreach ($recommendations['high_anomalies'] as $item)
                        <li>
                            <a href="{{ $item['url'] }}" wire:navigate class="flex min-h-[44px] flex-wrap items-center justify-between gap-x-4 px-4 py-2 text-sm transition-colors duration-200 hover:bg-navy-50 focus-visible:-outline-offset-2">
                                <span>{{ __('label.anomaly.'.$item['code']) }} <span class="font-mono text-xs text-slate-600">{{ $item['code'] }}</span></span>
                                <span class="font-mono">{{ $item['device_code'] ?? '-' }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-page>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            const label = @js(__('label.device'));
            let map = null;
            let layer = null;

            function render() {
                const el = document.getElementById('map');
                if (!el || typeof L === 'undefined') return;
                if (map && map.getContainer() !== el) return; // peta milik kunjungan halaman sebelumnya
                const first = !map;
                if (first) {
                    map = L.map(el, { zoomControl: false }).setView([-7.2575, 112.7521], 12);
                    L.control.zoom({ position: 'topright' }).addTo(map);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors',
                        maxZoom: 19,
                    }).addTo(map);
                    layer = L.featureGroup().addTo(map);
                }
                layer.clearLayers();

                JSON.parse(document.getElementById('dashboard-rows').dataset.rows || '[]').forEach(function (row) {
                    if (row.swk.lat == null || row.swk.lng == null) return;
                    const pct = row.level_pct == null ? '-' : Number(row.level_pct).toFixed(0) + '%';
                    // Nama dan kode sudah di-escape server (e()).
                    L.marker([row.swk.lat, row.swk.lng], {
                        icon: L.divIcon({ className: '', html: document.getElementById('pin-' + row.status).innerHTML, iconSize: [28, 28], iconAnchor: [14, 14], popupAnchor: [0, -12] }),
                        title: row.device.code + ', ' + label[row.status] + ', ' + pct,
                        zIndexOffset: row.status === 'red' ? 1000 : 0,
                    }).bindPopup(
                        '<strong>' + row.swk.name + '</strong><br>' + row.device.code + ' · ' + row.swk.code + '<br>' +
                        'Level ' + pct + ' · ' + label[row.status] + (row.simulasi ? '<br><strong>SIMULASI</strong>' : '') +
                        '<br><a href="/devices/' + row.device.id + '">' + @js(__('Detail mesin')) + '</a>'
                    ).addTo(layer);
                });

                // Hanya saat pertama, supaya zoom pengguna tidak direset tiap poll.
                if (first && layer.getLayers().length) map.fitBounds(layer.getBounds().pad(0.05));
            }

            render();

            function boot() { Livewire.hook('morphed', render); }
            if (window.Livewire) boot();
            else document.addEventListener('livewire:init', boot);
        })();
    </script>
</div>
