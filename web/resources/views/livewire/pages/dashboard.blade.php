<div>
<h2 class="font-semibold text-xl text-gray-800 leading-tight mb-6">
    {{ __('Dashboard') }}
</h2>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<style>
    #map { height: 520px; width: 100%; border: 1px solid #ddd; border-radius: 8px; }
</style>

<div class="py-6" wire:poll.30s>
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Ringkasan status -->
            <div class="bg-white shadow sm:rounded-lg overflow-hidden mb-6">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Ringkasan SWK') }}</h3>
                </div>
                <div class="px-6 py-4 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">{{ __('Total') }}</span>
                        <span class="text-sm font-medium">{{ count($rows) }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-green-600 flex items-center gap-1">
                            <span class="w-3 h-3 rounded-full bg-green-500"></span>
                            {{ __('Aman (hijau)') }}
                        </span>
                        <span class="text-sm font-medium">{{ $summary['green'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-yellow-600 flex items-center gap-1">
                            <span class="w-3 h-3 rounded-full bg-yellow-400"></span>
                            {{ __('Waspada (kuning)') }}
                        </span>
                        <span class="text-sm font-medium">{{ $summary['yellow'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-red-600 flex items-center gap-1">
                            <span class="w-3 h-3 rounded-full bg-red-500"></span>
                            {{ __('Penuh (merah)') }}
                        </span>
                        <span class="text-sm font-medium">{{ $summary['red'] }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500 flex items-center gap-1">
                            <span class="w-3 h-3 rounded-full bg-gray-400"></span>
                            {{ __('Offline') }}
                        </span>
                        <span class="text-sm font-medium">{{ $summary['offline'] }}</span>
                    </div>
                </div>
            </div>

        <div class="mb-4 flex justify-end">
            <a href="{{ route('exports', ['dataset' => 'deposits']) }}" class="px-3 py-2 border border-gray-300 rounded text-xs font-semibold text-gray-700 hover:bg-gray-50">{{ __('Ekspor Setoran (CSV)') }}</a>
        </div>

        <!-- Rekomendasi Hari Ini (FR-110) -->
        <div class="bg-white shadow sm:rounded-lg overflow-hidden mb-6" id="recommendations">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Rekomendasi Hari Ini') }}</h3>
            </div>
            <div class="px-6 py-4 grid grid-cols-1 gap-6 md:grid-cols-3">
                <div>
                    <p class="text-xs uppercase text-gray-500 mb-2">{{ __('Perlu diangkut hari ini') }}</p>
                    @forelse ($recommendations['pickup_today'] as $item)
                        <a href="{{ $item['url'] }}" wire:navigate class="block text-sm text-indigo-600 hover:underline">
                            {{ $item['device_code'] }} · {{ $item['level_pct'] }}% · {{ $item['load_l'] }} L
                        </a>
                    @empty
                        <p class="text-sm text-gray-500">{{ __('Tidak ada mesin yang memenuhi ambang angkut.') }}</p>
                    @endforelse
                </div>
                <div>
                    <p class="text-xs uppercase text-gray-500 mb-2">{{ __('Anomali prioritas tinggi') }}</p>
                    @forelse ($recommendations['high_anomalies'] as $item)
                        <a href="{{ $item['url'] }}" wire:navigate class="block text-sm text-red-600 hover:underline">
                            {{ $item['code'] }} · {{ $item['device_code'] ?? '-' }}
                        </a>
                    @empty
                        <p class="text-sm text-gray-500">{{ __('Tidak ada anomali prioritas tinggi.') }}</p>
                    @endforelse
                </div>
                <div>
                    <p class="text-xs uppercase text-gray-500 mb-2">{{ __('Penuh dalam 24 jam') }}</p>
                    @forelse ($recommendations['full_in_24h'] as $item)
                        <a href="{{ $item['url'] }}" wire:navigate class="block text-sm text-yellow-700 hover:underline">
                            {{ $item['device_code'] }} · {{ $item['level_pct'] }}%
                        </a>
                    @empty
                        <p class="text-sm text-gray-500">{{ __('Belum ada prediksi penuh dalam 24 jam.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>

            <!-- Filter + peta -->
            <div class="bg-white shadow sm:rounded-lg overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center gap-4 sm:justify-between">
                    <div class="flex items-center gap-2">
                        <input type="checkbox" wire:model.live="includeSimulation" id="include-simulation"
                               class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                        <label for="include-simulation" class="text-sm text-gray-700 cursor-pointer">
                            {{ __('Sertakan data simulasi') }}
                        </label>
                    </div>
                    <span class="text-xs text-gray-500">
                        {{ __('Diperbarui otomatis tiap 30 detik') }}
                    </span>
                </div>
                <div class="px-6 py-4">
                    <div id="map" wire:ignore></div>
                    <div id="dashboard-rows" class="hidden"
                         data-rows="{{ json_encode($rows, JSON_HEX_APOS | JSON_HEX_QUOT) }}"></div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            const detailLabel = @js(__('Detail mesin'));
            let map = null;
            const markers = {};

            function iconByStatus(status) {
                const bg = {
                    green: '#16a34a',
                    yellow: '#eab308',
                    red: '#dc2626',
                    offline: '#9ca3af',
                }[status] ?? '#6b7280';
                return L.divIcon({
                    className: 'marker-' + status,
                    html: '<div style="width:20px;height:20px;border-radius:50%;background:' + bg +
                          ';border:2px solid #fff;box-shadow:0 1px 3px rgba(0,0,0,0.4);"></div>',
                    iconSize: [24, 24],
                    iconAnchor: [12, 24],
                    popupAnchor: [0, -12],
                });
            }

            function initMap() {
                if (map) return;
                map = L.map('map', { zoomControl: false }).setView([-7.2575, 112.7521], 12);
                L.control.zoom({ position: 'topright' }).addTo(map);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors',
                    maxZoom: 19,
                }).addTo(map);
            }

            function renderMarkers(rows) {
                if (!document.getElementById('map') || typeof L === 'undefined') return;
                initMap();
                Object.values(markers).forEach(function (m) { map.removeLayer(m); });
                Object.keys(markers).forEach(function (k) { delete markers[k]; });

                rows.forEach(function (row) {
                    const lat = row.swk.lat;
                    const lng = row.swk.lng;
                    if (lat == null || lng == null) return;
                    const m = L.marker([lat, lng], { icon: iconByStatus(row.status) }).addTo(map);
                    const pct = row.level_pct == null ? 'n/a' : Number(row.level_pct).toFixed(0) + '%';
                    m.bindPopup(
                        '<strong>' + row.swk.name + '</strong><br>' +
                        row.swk.code + '<br>' +
                        'Level: ' + pct + '<br>' +
                        'Status: ' + row.status + '<br>' +
                        '<a href="/devices/' + row.device.id + '">' + detailLabel + '</a>',
                        { direction: 'top' }
                    );
                    markers[row.device.id] = m;
                });

                if (Object.keys(markers).length) {
                    map.fitBounds(L.featureGroup(Object.values(markers)).getBounds().pad(0.15));
                }
            }

            function currentRows() {
                const holder = document.getElementById('dashboard-rows');
                if (!holder) return [];
                try { return JSON.parse(holder.dataset.rows || '[]'); } catch (e) { return []; }
            }

            // Render awal
            renderMarkers(currentRows());

            // Setelah tiap morph Livewire (poll 30s / filter), gambar ulang marker.
            function bootLivewire() {
                Livewire.hook('morph.updated', function () {
                    renderMarkers(currentRows());
                });
            }
            // Skrip ini bisa dieksekusi setelah Livewire selesai init, jadi cek dulu.
            if (window.Livewire) bootLivewire();
            else document.addEventListener('livewire:init', bootLivewire);
        })();
    </script>
</div>
</div>
