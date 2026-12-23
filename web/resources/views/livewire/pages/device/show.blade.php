<div>
<div class="py-6">
    <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">

        <div class="flex items-center justify-between gap-4 mb-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Detail Mesin') }}: {{ $device->code }}
            </h2>
        </div>
        @if ($shownKey)
            <div class="bg-yellow-50 border border-yellow-300 sm:rounded-lg p-4 mb-6" role="alert">
                <p class="text-sm font-semibold text-yellow-900">{{ __('Kunci perangkat (hanya ditampilkan sekali)') }}</p>
                <p class="text-xs text-yellow-800 mt-1">{{ __('Salin dan simpan sekarang. Setelah halaman dimuat ulang kunci tidak dapat dilihat lagi.') }}</p>
                <div class="mt-3 flex gap-2">
                    <code id="device-key" class="flex-1 break-all px-3 py-2 bg-white border border-yellow-300 rounded text-sm">{{ $shownKey }}</code>
                    <button type="button" class="px-3 py-2 bg-gray-800 text-white rounded text-xs font-semibold"
                            onclick="navigator.clipboard?.writeText(document.getElementById('device-key').textContent)">
                        {{ __('Salin') }}
                    </button>
                </div>
            </div>
        @endif
        <a href="{{ route('devices.index') }}" class="text-sm text-indigo-600 hover:underline mb-4 inline-block">
            &larr; {{ __('Kembali ke daftar mesin') }}
        </a>

        <div class="bg-white shadow sm:rounded-lg overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-start sm:flex-row flex-col gap-3">
                <div>
                    <h3 class="text-lg font-medium text-gray-900">{{ $device->code }}</h3>
                    <p class="text-sm text-gray-500">{{ $device->swk->code }} - {{ $device->swk->name }}</p>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $this->statusColor() }}">{{ __('label.lifecycle')[$device->status] ?? $device->status }}</span>
            </div>
            <div class="px-6 py-4 grid grid-cols-1 gap-4 sm:grid-cols-5 border-t border-gray-200">
                <div>
                    <p class="text-xs text-gray-500 uppercase">{{ __('Sumber data') }}</p>
                    <p class="text-sm font-medium text-gray-900">{{ $this->sourceLabel() }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase">{{ __('Protokol') }}</p>
                    <p class="text-sm font-medium text-gray-900">{{ $device->protocol }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase">{{ __('Terakhir dilihat') }}</p>
                    <p class="text-sm font-medium text-gray-900">{{ $this->lastSeenWib() ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase">{{ __('Firmware') }}</p>
                    <p class="text-sm font-medium text-gray-900">{{ $device->firmware_version ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500 uppercase">{{ __('RSSI / Antrian') }}</p>
                    <p class="text-sm font-medium text-gray-900">{{ $device->rssi_last ?? '-' }} / {{ $device->last_queue_len ?? '-' }}</p>
                </div>
            </div>
        </div>

        <div class="mb-6 flex flex-wrap items-center gap-3">
            <a href="{{ route('devices.sync-log', $device->id) }}" wire:navigate
               class="px-3 py-2 border border-indigo-300 text-indigo-700 rounded text-xs font-semibold hover:bg-indigo-50">
                {{ __('Log Sync') }}
            </a>
            @if (auth()->user()->isAdmin())
                <button wire:click="rotateKey" wire:confirm="{{ __('Rotasi kunci perangkat? Kunci lama langsung tidak berlaku.') }}"
                        class="px-3 py-2 border border-red-300 text-red-700 rounded text-xs font-semibold hover:bg-red-50">
                    {{ __('Rotasi Kunci Perangkat') }}
                </button>
            @endif
        </div>

        <!-- Chart 7 hari -->
        <div class="bg-white shadow sm:rounded-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">{{ __('Level Tangki 7 Hari') }}</h3>
                <p class="text-sm text-gray-500">
                    {{ __('Persentase isi tangki dari telemetri per hari. Badge: ') }}
                    <span class="font-semibold">{{ $this->sourceLabel() }}</span>
                </p>
            </div>
            <div class="px-6 py-4">
                <canvas id="levelChart" height="120"></canvas>
            </div>
        </div>

        <!-- Tabs: Kalibrasi & perintah (nonaktif) -->
        <div class="bg-white shadow sm:rounded-lg overflow-hidden mt-6">
            <div class="px-6 py-4 border-b border-gray-200 flex gap-4 border-b">
                <button wire:click="setTab('detail')" class="{{ $activeTab === 'detail' ? 'border-b-2 border-indigo-500 text-indigo-600' : 'border-b-2 border-transparent text-gray-500' }} pb-4 text-sm font-medium">
                    {{ __('Detail') }}
                </button>
                <button wire:click="setTab('kalibrasi')" class="text-sm text-gray-400 pb-4 border-b-2 border-transparent cursor-not-allowed hover:cursor-not-allowed">
                    {{ __('Kalibrasi') }}
                </button>
                <button wire:click="setTab('perintah')" class="text-sm text-gray-400 pb-4 border-b-2 border-transparent cursor-not-allowed hover:cursor-not-allowed">
                    {{ __('Perintah') }}
                </button>
            </div>
            <div class="px-6 py-6">
                @if ($activeTab === 'detail')
                    <p class="text-sm text-gray-500">{{ __('Tampilkan detail telemetri dan riwayat setoran di sini (integrasi fase berikutnya).') }}</p>
                @elseif ($activeTab === 'kalibrasi')
                    <div class="p-4 bg-yellow-50 border border-yellow-200 rounded">
                        <p class="text-sm text-yellow-800">{{ __('Kalibrasi belum tersedia. ') }}<strong>{{ __('Menunggu integrasi perangkat fisik') }}</strong>.</p>
                        <p class="text-xs text-yellow-600 mt-2">{{ __('Flag: ') }} <code>{{ config('jelantahsync.hardware.calibration_enabled') ? 'on' : 'off' }}</code></p>
                        <button disabled class="mt-3 px-3 py-1 text-xs border border-gray-300 rounded text-gray-500 cursor-not-allowed">
                            {{ __('Mulai Kalibrasi') }}
                        </button>
                    </div>
                @else
                    <div class="p-4 bg-yellow-50 border border-yellow-200 rounded">
                        <p class="text-sm text-yellow-800">{{ __('Tombol perintah belum tersedia. ') }}<strong>{{ __('Menunggu integrasi perangkat fisik') }}</strong>.</p>
                        <p class="text-xs text-yellow-600 mt-2">{{ __('Flag: ') }} <code>{{ config('jelantahsync.hardware.commands_enabled') ? 'on' : 'off' }}</code></p>
                        <button disabled class="mt-3 px-3 py-1 text-xs border border-gray-300 rounded text-gray-500 cursor-not-allowed">
                            {{ __('Kirim Perintah') }}
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    // Saat pindah halaman lewat menu, <script src> tidak ditunggu, jadi Chart.js dimuat dari sini.
    if (window.Chart) return gambar();
    const s = document.createElement('script');
    s.src = 'https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js';
    s.onload = gambar;
    document.head.append(s);

    function gambar() {
    const ctx = document.getElementById('levelChart')?.getContext('2d');
    if (! ctx) return;
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: @js($chartLabels),
            datasets: [{
                label: '{{ __('Level %') }}',
                data: @js($chartData),
                borderColor: '#2563eb',
                backgroundColor: 'rgba(37, 99, 235, 0.1)',
                fill: true,
                tension: 0.3,
                pointRadius: 3,
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: { min: 0, max: 100, title: { display: true, text: 'Level %' } },
                x: { title: { display: true, text: 'Tanggal' } }
            },
            plugins: { legend: { display: false } }
        }
    });
    }
})();
</script>
</div>
