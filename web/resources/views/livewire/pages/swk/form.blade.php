<div>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<x-form-page :title="$isEdit ? __('Ubah SWK') : __('Tambah SWK')" :back="route('swk.index')" :edit="$isEdit">
    <x-field name="code" :label="__('Kode SWK')" wajib />
    <x-field name="name" :label="__('Nama SWK')" wajib />
    <x-field name="address" :label="__('Alamat')" class="sm:col-span-2" />
    <x-field name="district" :label="__('Kecamatan')" />
    <x-field name="active_stalls" :label="__('Lapak aktif')" type="number" min="0" />
    <x-field name="open_hours" :label="__('Jam Buka')" :hint="__('Contoh 16:00-23:00')" />
    <x-field name="signal_quality" :label="__('Kualitas Sinyal')"><x-select wire:model="signal_quality" :label="__('Kualitas Sinyal')" :all="__('Belum diketahui')" :options="__('label.signal')" /></x-field>
    <x-field name="data_source" :label="__('Sumber Data')" />
    <x-switch wire:model="is_active" :label="__('Aktif')" class="sm:mt-6" />

    <div class="sm:col-span-2">
        <h2>{{ __('Lokasi') }}</h2>
        <p class="text-xs text-slate-600">{{ __('Klik peta untuk mengisi koordinat, atau ketik langsung.') }}</p>
        <div wire:ignore id="peta-lokasi" class="isolate mt-2 grid h-80 place-items-center overflow-hidden rounded-lg border border-slate-300 bg-slate-100 text-sm text-slate-600">{{ __('Memuat peta...') }}</div>
    </div>
    <x-field name="lat" :label="__('Latitude')" type="number" step="any" wajib />
    <x-field name="lng" :label="__('Longitude')" type="number" step="any" wajib />
</x-form-page>
<script>
    (() => {
        const el = document.getElementById('peta-lokasi');
        const lat = document.getElementById('lat');
        const lng = document.getElementById('lng');

        function render() {
            if (! el.isConnected) return; // sudah pindah halaman selagi mengunduh
            el.textContent = '';
            el.classList.remove('grid');
            const awal = [@js($swk?->lat), @js($swk?->lng)];
            const ada = awal[0] !== null && awal[1] !== null;
            const map = L.map(el).setView(ada ? awal : [-7.2575, 112.7521], ada ? 15 : 13);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap contributors', maxZoom: 19 }).addTo(map);
            let titik = null;
            const pasang = (p) => { titik ? titik.setLatLng(p) : titik = L.circleMarker(p, { radius: 9, color: '#fff', weight: 3, fillColor: '#183262', fillOpacity: 1 }).addTo(map); };
            if (ada) pasang(awal);
            map.on('click', ({ latlng }) => {
                pasang(latlng);
                map.panTo(latlng);
                // Event input supaya wire:model ikut menerima nilainya.
                [[lat, latlng.lat], [lng, latlng.lng]].forEach(([i, n]) => { i.value = n.toFixed(6); i.dispatchEvent(new Event('input', { bubbles: true })); });
            });
            [lat, lng].forEach((i) => i.addEventListener('change', () => {
                const p = [parseFloat(lat.value), parseFloat(lng.value)];
                if (p.every(Number.isFinite)) { pasang(p); map.panTo(p); }
            }));
        }

        if (window.L) return render();
        const s = document.createElement('script');
        s.src = 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';
        s.onload = render;
        s.onerror = () => { el.textContent = @js(__('Peta gagal dimuat. Ketik koordinatnya di bawah.')); };
        document.head.append(s);
    })();
</script>
</div>
