# PRD JelantahSync: Platform Web Ketertelusuran Minyak Jelantah

| Item | Keterangan |
|---|---|
| Versi | 0.1 (draf untuk tim developer) |
| Tanggal | 17 Desember 2026 |
| Tim | UPITS, Sustainable Industry Hack 2026 |
| Problem owner | DISKOP Kota Surabaya |
| Target MVP | Kamis, 24 Desember 2026 (bukti TKT untuk proposal) |
| Stack | Laravel 13 (Blade + Livewire 4; diubah dari 11 karena 11 sudah EOL, keputusan tim 17 Des), PostgreSQL + PostGIS, layanan analitik Python (FastAPI + OR-Tools) |
| Status | Draf, menunggu review tim |

Konvensi dokumen:
- **P0** = wajib ada di MVP 24 Des. **P1** = dikerjakan bila P0 selesai. **P2** = fase lanjutan (Bulan 3–4 dan sesudahnya).
- **[HW]** = placeholder integrasi hardware. Semua titik [HW] dirangkum di Bagian 6.
- **[DSS]** = placeholder sistem pendukung keputusan tingkat kebijakan. Semua titik [DSS] dirangkum di Bagian 5.12.
- Nilai di dalam `[...]` adalah angka yang belum diputuskan atau menunggu hasil survei.

---

## 1. Latar belakang dan tujuan

DISKOP Kota Surabaya berencana menempatkan reverse vending machine (RVM) minyak jelantah di Sentra Wisata Kuliner (SWK). Belum ada sistem untuk mencatat, memverifikasi, dan memantau setoran serta pengangkutan jelantah. JelantahSync mengisi celah itu: platform web yang menerima data dari mesin (atau simulatornya), menampilkan kapasitas mesin di peta, menyusun rute collector, dan mencatat asal-usul jelantah sampai ke pembeli (offtaker).

### 1.1 Tujuan MVP (sampai 24 Des)

1. Alur data utuh dari ujung ke ujung: node (simulator / Wokwi) → API sync → database → peta GIS.
2. Platform perangkat lunak bisa divalidasi di lingkungan lab (setara TKT 4) dengan uji yang terdokumentasi.
3. Semua titik integrasi hardware sudah punya kontrak dan placeholder, sehingga node fisik di Bulan 3–4 bisa dipasang tanpa merombak backend.
4. DSS operasional berjalan: prediksi, rute, anomali, dan panel rekomendasi harian, sesuai klaim kebaruan di proposal.

### 1.2 Bukan tujuan MVP

- Node fisik, kalibrasi sensor nyata, dan pengiriman perintah ke mesin sungguhan (semuanya [HW], P2).
- Aplikasi mobile native. Collector memakai web responsif.
- Pembayaran atau pencairan poin ke uang.
- Login untuk pedagang.

### 1.3 Metrik keberhasilan MVP (dipakai di BAB III proposal)

| Metrik | Target |
|---|---|
| Data hilang pada uji sync dengan koneksi diputus acak | 0 dari [N] transaksi |
| Data duplikat tersimpan | 0 |
| Payload dengan tanda tangan salah yang ditolak | 100% |
| Skenario kecurangan sisipan yang terdeteksi | [X] dari [Y] |
| Penghematan jarak rute dibanding rute berurutan | [X]% |
| Galat rata-rata prediksi waktu penuh | ≤ [X] jam |
| Waktu muat peta 48 mesin | ≤ [2] detik |

---

## 2. Pengguna dan peran

| Peran | Siapa | Akses MVP | Kebutuhan utama |
|---|---|---|---|
| Admin DISKOP | Staf DISKOP | Web, semua menu | Pantau semua SWK, kelola master data, lihat laporan dan anomali |
| Operator Lapangan | Petugas DISKOP di SWK | Web, SWK yang ditugaskan | Daftarkan pedagang dan kartu, pantau mesin di wilayahnya |
| Collector | Petugas angkut | Web mobile | Lihat rencana rute, navigasi ke mesin, catat pengangkutan |
| Pedagang | Penjual di SWK | Tidak login (P0) | Tap kartu, setor, lihat poin di layar mesin |
| Offtaker | Pembeli jelantah | Tidak login (P0) | Menerima laporan batch (P1: ekspor PDF) |
| Perangkat (node) | Mesin / simulator / Wokwi | API dengan kunci perangkat | Kirim event, ambil konfigurasi |

---

## 3. Ruang lingkup per fase

| Fase | Waktu | Isi |
|---|---|---|
| **MVP (P0/P1)** | 18–24 Des 2026 | Master data, API sync, peta GIS, detail mesin, alur collector, batch, poin, anomali dasar, DSS operasional (panel rekomendasi + metrik SWK), simulator, node Wokwi, layanan prediksi dan rute, logging uji |
| **Fase 2 (P2)** | Bulan 3–4 program | Node fisik (adapter ESP32 fisik), kalibrasi, perintah ke mesin, provisioning kartu, pilot 1 SWK, laporan offtaker |
| **Fase 3 (P2)** | Setelah program | Adapter RVM vendor, MQTT, OTA firmware, portal pedagang, multi-kota, DSS kebijakan berbasis GIS dan AI, penilaian mutu jelantah multi-sensor (lihat 5.12) |

---

## 4. Arsitektur

```
 ┌──────────────┐   HTTPS + HMAC    ┌──────────────────────────────────────────┐
 │ Simulator    │ ────────────────▶ │ Laravel 11 (web + API)                   │
 │ (Python)     │                   │                                          │
 ├──────────────┤                   │  /api/v1/devices/*  ── Device Gateway    │
 │ Node Wokwi   │ ────────────────▶ │        │  (DeviceAdapter: esp-node,     │
 │ (ESP32 sim)  │                   │        │   simulator, vendor-rvm [HW])  │
 ├──────────────┤                   │        ▼                                 │
 │ Node fisik   │ ─ ─ ─ [HW] ─ ─ ─▶ │  Ingestion Pipeline → Domain Handlers   │
 │ (Fase 2)     │                   │        │                                 │
 ├──────────────┤                   │        ▼                                 │
 │ RVM vendor   │ ─ ─ ─ [HW] ─ ─ ─▶ │  PostgreSQL + PostGIS                   │
 │ (Fase 3)     │                   │        ▲                                 │
 └──────────────┘                   │  Blade + Livewire UI (Admin/Operator/   │
                                    │  Collector), Leaflet + OpenStreetMap    │
                                    └───────────────┬──────────────────────────┘
                                                    │ HTTP (internal)
                                    ┌───────────────▼──────────────┐
                                    │ Analytics (FastAPI)          │
                                    │ /predict/fill  /routes/opt   │
                                    │ OR-Tools, matriks jarak OSRM │
                                    └──────────────────────────────┘
```

### 4.1 Komponen

| Komponen | Teknologi | Catatan |
|---|---|---|
| Web + API | Laravel 11, PHP 8.3, Livewire 3, Alpine.js, Tailwind | Satu repo, satu deploy |
| Peta | Leaflet.js + tile OpenStreetMap | Dibungkus komponen Alpine di dalam Livewire |
| Database | PostgreSQL 16 + PostGIS 3 | Kolom lokasi `geography(Point, 4326)` |
| Antrean job | Laravel queue (driver `database` untuk MVP) | Redis opsional |
| Analitik | Python 3.11, FastAPI, OR-Tools, pandas | Dipanggil Laravel lewat HTTP internal |
| Matriks jarak | OSRM (server publik untuk MVP) | Cadangan: haversine × 1,3 bila OSRM gagal |
| Simulator | Python script / CLI | Memakai protokol yang sama dengan node sungguhan |
| Firmware referensi | ESP32 (Arduino/PlatformIO), dijalankan di Wokwi | Kontrak API sama dengan node fisik |

### 4.2 Struktur repo (monorepo)

```
jelantahsync/
├── web/                 # Laravel 11
├── analytics/           # FastAPI + OR-Tools
├── simulator/           # Python, generator event perangkat
├── firmware/            # ESP32 (Wokwi + PlatformIO), dipakai juga untuk node fisik
├── docs/
│   ├── PRD_JelantahSync.md
│   ├── device-api-v1.yaml   # OpenAPI kontrak perangkat
│   └── test-reports/        # log uji untuk Lampiran 1 proposal
└── docker-compose.yml   # app, postgis, analytics
```

### 4.3 Waktu dan zona

- Semua timestamp disimpan dalam UTC (`timestamptz`), ditampilkan dalam WIB (Asia/Jakarta).
- Setiap event menyimpan dua waktu: `device_ts` (dari RTC perangkat) dan `received_at` (waktu server). Selisih besar antara keduanya adalah tanda data offline atau jam perangkat bergeser.

---

## 5. Kebutuhan fungsional

Format: **ID, prioritas, deskripsi**, lalu kriteria penerimaan (KP).

### 5.1 Autentikasi dan peran

- **FR-01 (P0)** Login email + kata sandi untuk Admin, Operator, Collector (Laravel Breeze).
- **FR-02 (P0)** Kontrol akses berbasis peran. Operator hanya melihat SWK yang ditugaskan.
- **FR-03 (P1)** Audit log untuk aksi penting: ubah master data, registrasi kartu, konfirmasi pengangkutan, buat batch.
- KP: pengguna dengan peran Collector yang membuka URL admin mendapat 403; percobaan itu tercatat.

### 5.2 Master data

- **FR-10 (P0)** CRUD SWK: nama, alamat, kecamatan, koordinat (pilih di peta), jumlah stand aktif, jam operasional, status aktif, kondisi sinyal (hasil survei).
- **FR-11 (P0)** Seeder 48 SWK dari file CSV (`docs/data/swk.csv`). Koordinat awal boleh dari Google Maps, lalu diperbarui dari survei.
- **FR-12 (P0)** CRUD Mesin/Node: kode perangkat (mis. `JS-SWK-001`), SWK, kapasitas tangki (liter), tinggi tangki (cm), sumber (`simulator` / `wokwi` / `physical` / `vendor`), status, versi firmware.
- **FR-13 (P0)** Pembuatan kunci HMAC per perangkat. Kunci ditampilkan sekali saat dibuat, disimpan terenkripsi, bisa dirotasi.
- **FR-14 (P0)** CRUD Pedagang: kode, SWK, nomor stand, jenis dagangan. Data pribadi seminimal mungkin (nama opsional).
- **FR-15 (P0)** Registrasi kartu RFID ke pedagang atau collector: input UID manual. **[HW-05]** pembacaan UID langsung dari reader USB/NFC di Fase 2.
- **FR-16 (P1)** CRUD Offtaker: nama, lokasi, harga beli per liter.
- KP: kartu yang sama tidak bisa terdaftar ke dua orang; kartu yang dinonaktifkan langsung hilang dari whitelist konfigurasi perangkat pada sync berikutnya.

### 5.3 Device API dan ingestion (inti TKT)

- **FR-20 (P0)** Endpoint batch-sync sesuai kontrak di Bagian 7.
- **FR-21 (P0)** Verifikasi tanda tangan HMAC-SHA256 atas raw body. Gagal → 401, dicatat di `device_auth_failures`.
- **FR-22 (P0)** Idempotensi: kunci unik `(device_id, seq)`. Event yang sudah ada dikembalikan sebagai `duplicate`, tidak disimpan ulang.
- **FR-23 (P0)** Deteksi lompatan nomor urut (`seq` gap) per perangkat, dicatat sebagai anomali.
- **FR-24 (P0)** Pipeline: autentikasi → adapter normalisasi → simpan event mentah (`device_events`) → handler domain (deposit, drain, telemetry) → cek anomali → ack.
- **FR-25 (P0)** Endpoint konfigurasi: perangkat mengambil whitelist kartu, ambang batas, dan perintah tertunda.
- **FR-26 (P0)** Setiap event menyimpan `source` dan `is_simulated`. Ekspor CSV mencantumkan jenis datanya. Mesin simulator ditulis `VIRTUAL` di formulir, ekspor, dan filter. Filter itu muncul di dashboard saat mesin nyata dan simulasi tercampur.
- **FR-27 (P1)** Halaman "Log Sync" per perangkat: waktu terakhir sync, jumlah event diterima/duplikat/ditolak, panjang antrean yang dilaporkan.
- KP: uji dengan [N] event dan koneksi diputus acak menghasilkan 0 hilang dan 0 duplikat; payload yang diubah satu byte ditolak.

### 5.4 Dashboard GIS

- **FR-30 (P0)** Peta Leaflet semua mesin, warna berdasarkan isi tangki: hijau < [50]%, kuning [50–80]%, merah ≥ [80]%, abu-abu bila tidak sync > [6] jam. Ambang bisa diatur di konfigurasi.
- **FR-31 (P0)** Popup marker: nama SWK, isi (%) dan liter, sync terakhir, prediksi penuh, tombol ke detail.
- **FR-32 (P0)** Ringkasan di atas peta: total liter bulan ini, jumlah mesin merah, mesin offline, anomali terbuka.
- **FR-33 (P0)** Pembaruan dengan `wire:poll` setiap [30] detik (tanpa websocket di MVP).
- **FR-34 (P1)** Filter: kecamatan, status, sumber data.
- **FR-35 (P1)** Layer heatmap volume setoran per SWK.
- KP: peta 48 marker termuat ≤ 2 detik di laptop tim; warna berubah setelah event baru masuk dan polling berikutnya berjalan.

### 5.5 Detail mesin

- **FR-40 (P0)** Grafik level tangki 7 hari (Chart.js), daftar setoran terbaru, riwayat pengangkutan.
- **FR-41 (P0)** Prediksi waktu penuh dari layanan analitik, beserta keterangan "berdasarkan [n] data".
- **FR-42 (P0)** Badge sumber: `WOKWI`, `FISIK`, `VENDOR`. Mesin simulator tidak diberi badge (keputusan 26 Des 2026).
- **FR-43 (P2) [HW-02]** Tab Kalibrasi: offset dan faktor skala load cell, tinggi tangki kosong, ambang sensor air. MVP: tab tampil dengan isi "Tersedia setelah node fisik terpasang".
- **FR-44 (P2) [HW-03]** Tombol perintah ke mesin (kunci/buka sekat, minta sync, reboot). MVP: tombol nonaktif dengan tooltip, tetapi tabel `device_commands` dan endpoint sudah ada.

### 5.6 Setoran dan poin

- **FR-50 (P0)** Simpan setoran: pedagang (dari UID kartu), berat (g), volume (ml), densitas, hasil cek air, diterima/ditolak, alasan tolak.
- **FR-51 (P0)** Poin dihitung server dari aturan konfigurasi: `[X]` poin per kg setoran diterima. Poin yang dikirim perangkat hanya disimpan sebagai `device_points`; bila beda dengan hitungan server, dibuat anomali `POINT_MISMATCH`.
- **FR-52 (P0)** Ledger poin per pedagang (tambah dari setoran, kurang dari penukaran).
- **FR-53 (P1)** Penukaran poin dicatat manual oleh Operator.
- **FR-54 (P2)** Halaman publik cek poin dengan kode pedagang.

### 5.7 Collector: rencana rute dan pengangkutan

- **FR-60 (P0)** Admin membuat Rencana Angkut untuk tanggal tertentu: sistem memilih mesin yang diprediksi ≥ [70]% pada waktu angkut, memanggil `/routes/optimize`, lalu menampilkan urutan, jarak total, dan perbandingan dengan rute berurutan.
- **FR-61 (P0)** Collector melihat rencana di web mobile: daftar berurutan dan tombol "Navigasi" yang membuka Google Maps (`https://www.google.com/maps/dir/?api=1&destination={lat},{lng}`).
- **FR-62 (P0)** Pengangkutan (drain) dicatat dari event perangkat `drain` (kartu collector + tombol drain + level turun). Sistem mencocokkannya dengan stop di rencana.
- **FR-63 (P0)** Konfirmasi manual oleh collector di web **hanya sebagai cadangan**, ditandai `confirmed_by = manual` dan otomatis memunculkan anomali tingkat rendah untuk ditinjau.
- **FR-64 (P1)** Ekspor rute ke Google Maps multi-stop (maksimal 10 titik per link).
- KP: rencana untuk 48 mesin selesai ≤ [10] detik; bila layanan analitik mati, sistem memakai urutan nearest-neighbor dan menampilkan peringatan.

### 5.8 Batch dan ketertelusuran

- **FR-70 (P0)** Buat batch dari beberapa pengangkutan; volume batch = jumlah volume pengangkutan.
- **FR-71 (P0)** Halaman batch menampilkan rantai lengkap: batch → pengangkutan → mesin/SWK → setoran → pedagang (kode, bukan nama).
- **FR-72 (P1)** Catat penjualan batch ke offtaker: harga per liter, tanggal, nomor dokumen.
- **FR-73 (P1)** Ekspor laporan batch ke PDF (dompdf) dengan ringkasan asal-usul.
- **FR-74 (P2)** Tautan verifikasi publik per batch (QR code) untuk offtaker.

### 5.9 Anomali

Aturan MVP (P0 kecuali disebut lain):

| Kode | Aturan |
|---|---|
| `WATER_REJECT_REPEAT` | Pedagang ditolak karena air ≥ [3] kali dalam 7 hari |
| `DEPOSIT_OUTLIER` | Volume setoran dengan skor-z > [3] terhadap riwayat pedagang (minimal 10 data) |
| `DRAIN_NO_LEVEL_DROP` | Event drain tanpa penurunan level ≥ [X]% |
| `LEVEL_DROP_NO_DRAIN` | Level turun ≥ [X]% tanpa event drain (indikasi pengambilan liar) |
| `SEQ_GAP` | Nomor urut event melompat |
| `AUTH_FAIL` | ≥ [5] tanda tangan salah per jam dari satu perangkat |
| `DEVICE_OFFLINE` | Tidak sync > [6] jam pada jam operasional SWK |
| `POINT_MISMATCH` | Poin perangkat ≠ poin server |
| `MANUAL_DRAIN` | Pengangkutan dikonfirmasi manual (P1) |

- **FR-80 (P0)** Daftar anomali dengan status `terbuka` / `ditinjau` / `selesai` dan catatan peninjau.
- **FR-81 (P1)** Notifikasi email untuk anomali tingkat tinggi.

### 5.10 Laporan

- **FR-90 (P0)** Laporan bulanan: liter terkumpul per SWK, jumlah pedagang aktif, setoran ditolak, liter terjual, estimasi nilai (liter × harga acuan).
- **FR-91 (P1)** Ekspor CSV untuk analisis dampak di proposal.

### 5.11 Simulator (wajib untuk bukti TKT)

- **FR-100 (P0)** CLI Python: `python simulator/run.py --nodes 48 --days 14 --offline-rate 0.2 --fraud-rate 0.05 --base-url ... --seed 42`.
- **FR-101 (P0)** Membaca `docs/data/swk.csv` dan `docs/data/survey_params.json` (rata-rata liter per pedagang per hari, jam operasional, partisipasi). Sebelum survei selesai, pakai nilai default yang ditandai `ASUMSI`.
- **FR-102 (P0)** Memakai protokol yang sama persis dengan firmware: antrean lokal, nomor urut, HMAC, batch-sync, retry.
- **FR-103 (P0)** Skenario: putus koneksi acak, setoran berair, setoran berlebihan, payload diubah, drain palsu, pengambilan liar.
- **FR-104 (P0)** Mode "percepatan waktu" agar 14 hari data selesai dalam beberapa menit, dengan `device_ts` mengikuti jam simulasi.
- **FR-105 (P0)** Laporan hasil uji otomatis ke `docs/test-reports/` (jumlah terkirim, diterima, duplikat, ditolak, anomali terdeteksi vs disisipkan).

### 5.12 Sistem Pendukung Keputusan (DSS)

DSS dibagi dua tingkat, sesuai proposal (BAB II 2.1):

- **DSS operasional (bagian dari MVP, diklaim di proposal sebagai komponen kebaruan ke-4):** prediksi waktu penuh (FR-41), rencana angkut teroptimasi (FR-60), deteksi anomali (5.9), dan panel rekomendasi harian (FR-110). Semuanya menjawab keputusan harian: mesin mana yang diangkut, lewat rute mana, dan setoran mana yang perlu ditinjau.
- **DSS kebijakan (Fase 3):** rekomendasi berbasis GIS dan AI untuk keputusan DISKOP, dibangun setelah data pilot terkumpul.

Kebutuhan:

- **FR-110 (P0)** Panel "Rekomendasi Hari Ini" di dashboard yang merangkum keluaran DSS operasional: mesin yang perlu diangkut hari ini, anomali prioritas tinggi, dan mesin yang diprediksi penuh dalam 24 jam. Setiap rekomendasi punya tombol ke halaman terkait. KP: isi panel sama dengan hasil query manual pada data uji, dan diperbarui setelah event baru masuk.
- **FR-116 (P0)** Halaman "Metrik SWK" sederhana yang menampilkan isi view `swk_metrics_weekly` (tabel per SWK per minggu). Ini bukti bahwa data untuk DSS kebijakan sudah terkumpul sejak MVP.
- **FR-111 (P2) [DSS-01]** Rekomendasi lokasi penempatan mesin baru dengan model *maximal covering location problem* (MCLP): memilih titik dari daftar kandidat agar jumlah pedagang yang terjangkau dalam radius [300] m paling banyak, dengan batas jumlah mesin tertentu. Hasil ditampilkan sebagai layer peta beserta cakupan sebelum dan sesudah.
- **FR-112 (P2) [DSS-02]** Skor prioritas SWK untuk sosialisasi atau intervensi, dihitung dari tingkat partisipasi pedagang, tren volume, rasio setoran ditolak, dan jumlah anomali. Ditampilkan sebagai peringkat dan peta choropleth per kecamatan.
- **FR-113 (P2) [DSS-03]** Simulasi skema insentif: admin mengubah nilai poin per kg, sistem memperkirakan perubahan partisipasi dan biaya insentif berdasarkan data historis. Hasilnya ditandai sebagai perkiraan, bukan kepastian.
- **FR-114 (P2) [DSS-04]** Penilaian mutu jelantah berbasis multi-sensor dan AI (kelas mutu A/B/C untuk menentukan harga setoran). Bergantung pada sensor tambahan di node fisik, jadi terkait dengan placeholder hardware (HW-02, HW-08).
- **FR-115 (P2) [DSS-05]** Ringkasan kebijakan bulanan untuk DISKOP: SWK prioritas, rekomendasi lokasi, dan dampak terukur, bisa diekspor ke PDF.

Placeholder DSS yang dibuat di MVP:

| ID | Fitur | Yang ada di MVP | Yang dikerjakan nanti | Lokasi kode |
|---|---|---|---|---|
| DSS-01 | Penempatan mesin (MCLP) | Endpoint `POST /dss/placement` di layanan analitik yang mengembalikan 501; tabel `candidate_sites` | Solver MCLP (OR-Tools), data kandidat lokasi | `analytics/app/dss/placement.py` |
| DSS-02 | Skor prioritas SWK | View SQL `swk_metrics_weekly` (partisipasi, volume, rasio tolak, anomali) sudah terisi dari data MVP | Bobot skor divalidasi bersama DISKOP, UI peringkat | `web/database/migrations/*_swk_metrics_weekly.php` |
| DSS-03 | Simulasi insentif | Riwayat aturan poin disimpan di `points_rules` (bukan hanya di config) | Model elastisitas partisipasi terhadap poin | `analytics/app/dss/incentive.py` |
| DSS-04 | Mutu jelantah | Kolom `deposits.sensor_flags` (jsonb) dan `deposits.quality_grade` (nullable) | Model klasifikasi mutu dari data sensor fisik | `analytics/app/dss/quality.py` |
| DSS-05 | Ringkasan kebijakan | Tabel `recommendations` (type, scope, payload, generated_at, status) | Generator laporan dan halaman "Rekomendasi Kebijakan" | `web/app/Livewire/Dss/` |

Di UI, menu **"Rekomendasi Kebijakan"** sudah tampil di MVP dengan label "Tersedia setelah data pilot terkumpul", sama seperti perlakuan fitur hardware. Komentar kode memakai `// TODO(DSS-xx): ...`, dan test stub ditandai `markTestSkipped('DSS-xx: menunggu data pilot')`.

Kebutuhan data agar DSS kebijakan layak dipakai:
- Minimal [8] minggu data setoran dari pilot.
- Daftar kandidat lokasi mesin (titik SWK, pasar, sentra UMKM) dari DISKOP.
- Data jumlah pedagang aktif per SWK hasil verifikasi survei.

---

## 6. Placeholder integrasi hardware [HW]

Prinsip: **backend tidak boleh tahu apakah data datang dari simulator, Wokwi, node fisik, atau RVM vendor.** Semua perbedaan diserap di lapisan adapter dan konfigurasi. Node fisik di Fase 2 memakai firmware dan protokol yang sama dengan node Wokwi, jadi integrasinya hampir hanya soal provisioning dan kalibrasi.

### 6.1 Kontrak adapter

```php
// web/app/Domain/Devices/Contracts/DeviceAdapter.php
interface DeviceAdapter
{
    /** Cocokkan perangkat dan verifikasi tanda tangan. Lempar DeviceAuthException bila gagal. */
    public function authenticate(Request $request): Device;

    /** Ubah payload mentah menjadi daftar DeviceEventData yang seragam. */
    public function toEvents(Device $device, array $payload): Collection; // Collection<DeviceEventData>

    /** Bentuk respons yang dipahami perangkat (ack, konfigurasi, perintah). */
    public function buildResponse(Device $device, IngestResult $result): array;
}
```

| Adapter | Status MVP | Dipakai oleh |
|---|---|---|
| `EspNodeAdapter` | **Implementasi penuh** | Simulator, node Wokwi, node fisik (Fase 2) |
| `VendorRvmAdapter` | **Stub [HW-07]**: kelas ada, `toEvents()` melempar `NotImplementedException`, dan ada test yang menandainya `skipped` | RVM dari vendor (Fase 3) |
| `MqttBridgeAdapter` | **Stub [HW-10]** | Bila transport diganti MQTT |

Pemilihan adapter berdasarkan kolom `devices.protocol` (`esp-node-v1`, `vendor-x`, ...), bukan berdasarkan `source`.

### 6.2 Konfigurasi dan feature flag

```php
// web/config/jelantahsync.php
return [
    'hardware' => [
        'allow_sources'       => ['simulator', 'wokwi', 'physical'], // 'vendor' ditambahkan di Fase 3
        'commands_enabled'    => env('JS_HW_COMMANDS', false),       // [HW-03]
        'calibration_enabled' => env('JS_HW_CALIBRATION', false),    // [HW-02]
        'card_reader_enabled' => env('JS_HW_CARD_READER', false),    // [HW-05]
        'ota_enabled'         => false,                              // [HW-04]
    ],
    'thresholds' => ['green_max' => 50, 'yellow_max' => 80, 'offline_hours' => 6],
    'points'     => ['per_kg' => env('JS_POINTS_PER_KG', 10)],      // [nilai final menunggu DISKOP]
    'density'    => ['min' => 0.89, 'max' => 0.94],                  // [dikalibrasi di Fase 2]
];
```

Komponen UI yang bergantung pada hardware membaca flag ini. Bila flag `false`, komponen tetap tampil dengan label **"Menunggu integrasi perangkat fisik"**, supaya juri dan tim melihat rencananya tanpa fitur palsu.

### 6.3 Kolom database yang disiapkan sejak MVP

Kolom berikut dibuat sekarang (nullable) supaya Fase 2 tidak butuh migrasi besar:

| Tabel | Kolom placeholder | Untuk |
|---|---|---|
| `devices` | `firmware_version`, `hardware_rev`, `last_ip`, `rssi_last`, `calibration` (jsonb), `protocol` | Node fisik, OTA, kalibrasi |
| `deposits` | `raw_weight_adc`, `raw_level_cm_before`, `raw_level_cm_after`, `water_sensor_raw`, `sensor_flags` (jsonb) | Analisis kalibrasi dan audit sensor |
| `telemetry` | `temperature_c`, `power_source`, `battery_v`, `door_open` | Sensor tambahan [HW-08], [HW-09] |
| `device_commands` | seluruh tabel | Perintah server → perangkat [HW-03] |

### 6.4 Daftar placeholder

| ID | Fitur | Yang ada di MVP | Yang dikerjakan nanti | Lokasi kode |
|---|---|---|---|---|
| HW-01 | Node fisik ESP32 | Protokol, adapter, firmware Wokwi | Provisioning kunci ke flash, uji koneksi WiFi/seluler di SWK | `firmware/`, `EspNodeAdapter` |
| HW-02 | Kalibrasi sensor | Kolom `devices.calibration`, tab UI berlabel | Form kalibrasi, wizard tara timbangan, uji sampel | `app/Livewire/Devices/Calibration.php` |
| HW-03 | Perintah ke mesin | Tabel `device_commands`, field `commands` di respons config (selalu kosong) | Antrean perintah, ack perintah, tombol aktif | `DeviceCommandService` |
| HW-04 | OTA firmware | Kolom `firmware_version` | Endpoint unduh firmware bertanda tangan | `api/v1/devices/{id}/firmware` (belum dibuat) |
| HW-05 | Pembaca kartu di web | Input UID manual | Web Serial / reader USB untuk mengisi UID otomatis | `app/Livewire/Cards/Register.php` |
| HW-06 | Whitelist kartu offline | Field `cards` di respons config | Sinkron delta (hanya perubahan) bila daftar kartu besar | `DeviceConfigService` |
| HW-07 | RVM vendor | Stub `VendorRvmAdapter` | Pemetaan format vendor ke `DeviceEventData` | `app/Domain/Devices/Adapters/` |
| HW-08 | Sensor pintu/tamper | Kolom `telemetry.door_open` | Aturan anomali `TAMPER` | `AnomalyRules` |
| HW-09 | Status daya | Kolom `power_source`, `battery_v` | Peringatan daya lemah | `TelemetryHandler` |
| HW-10 | Transport MQTT | Stub `MqttBridgeAdapter` | Broker dan bridge ke pipeline yang sama | `app/Domain/Devices/Adapters/` |

### 6.5 Konvensi kode

- Tandai setiap titik integrasi dengan komentar `// TODO(HW-xx): ...` sesuai ID di atas, supaya mudah dicari dengan `grep -rn "TODO(HW-"`.
- Setiap stub punya test yang ditandai `markTestSkipped('HW-xx: menunggu node fisik')`, sehingga daftar pekerjaan hardware terlihat di laporan test.
- Jangan pernah membuat data yang terlihat seperti dari perangkat fisik bila sumbernya simulasi. Kolom `source` wajib diisi oleh adapter, bukan oleh perangkat.

---

## 7. Kontrak Device API v1

Base URL: `/api/v1`. Semua body JSON UTF-8. Rate limit [60] request/menit per perangkat.

### 7.1 Autentikasi

Header wajib:

| Header | Isi |
|---|---|
| `X-Device-Id` | Kode perangkat, mis. `JS-SWK-001` |
| `X-Signature` | `hex(HMAC_SHA256(device_secret, raw_body))` |
| `X-Protocol` | `esp-node-v1` |

### 7.2 `POST /devices/{device_id}/sync`

Request:

```json
{
  "fw": "0.1.0",
  "queue_len": 3,
  "events": [
    {
      "seq": 1024,
      "type": "deposit",
      "ts": "2026-12-20T18:21:05+07:00",
      "card_uid": "04A1B2C3",
      "weight_g": 1180,
      "volume_ml": 1290,
      "density": 0.915,
      "water_detected": false,
      "accepted": true,
      "reject_reason": null,
      "level_before_cm": 32.1,
      "level_after_cm": 30.9,
      "device_points": 12
    },
    {
      "seq": 1025,
      "type": "drain",
      "ts": "2026-12-20T21:02:40+07:00",
      "card_uid": "04FF0011",
      "level_before_cm": 8.0,
      "level_after_cm": 58.5,
      "button_pressed": true
    },
    {
      "seq": 1026,
      "type": "telemetry",
      "ts": "2026-12-20T21:05:00+07:00",
      "level_cm": 58.4,
      "rssi": -82,
      "uptime_s": 86400
    }
  ]
}
```

Catatan:
- `level_cm` adalah jarak sensor ke permukaan (makin besar = makin kosong). Server menghitung persen isi dari `devices.tank_height_cm`.
- `seq` naik terus per perangkat dan tidak di-reset saat reboot (disimpan di flash).
- Maksimal [50] event per request. Bila antrean lebih panjang, perangkat mengirim beberapa kali.

Respons 200:

```json
{
  "ack": [1024, 1025, 1026],
  "duplicate": [],
  "rejected": [],
  "config_version": 7,
  "server_time": "2026-12-20T14:05:01Z"
}
```

- Perangkat menghapus dari antrean semua `seq` yang ada di `ack` atau `duplicate`.
- `rejected` berisi `{ "seq": n, "code": "INVALID_EVENT" }` untuk event yang formatnya salah; event ini juga dihapus dari antrean dan dicatat server.
- Bila `config_version` berbeda dengan yang dimiliki perangkat, perangkat memanggil endpoint konfigurasi.

Kode error: `401 INVALID_SIGNATURE`, `403 DEVICE_DISABLED`, `404 UNKNOWN_DEVICE`, `413 BATCH_TOO_LARGE`, `422 INVALID_PAYLOAD`, `429 RATE_LIMITED`.

### 7.3 `GET /devices/{device_id}/config`

```json
{
  "config_version": 7,
  "cards": [
    { "uid_hash": "sha256:9f2c...", "role": "vendor" },
    { "uid_hash": "sha256:1ab0...", "role": "collector" }
  ],
  "thresholds": { "density_min": 0.89, "density_max": 0.94, "max_deposit_ml": 5000 },
  "points_per_kg": 10,
  "commands": []
}
```

- UID kartu dikirim dalam bentuk hash agar daftar kartu tidak bocor bila perangkat dibongkar.
- `commands` selalu kosong di MVP **[HW-03]**. Format yang disiapkan: `{ "id": 55, "type": "lock_intake", "args": {} }`, di-ack lewat `POST /devices/{id}/commands/{cmd}/ack` (endpoint dibuat sebagai stub yang mengembalikan 501).

### 7.4 Perilaku perangkat (acuan firmware dan simulator)

1. Setiap event disimpan dulu ke antrean lokal, baru ditampilkan ke pengguna.
2. Coba sync setiap [60] detik bila antrean tidak kosong, dan segera setelah ada setoran.
3. Gagal koneksi → backoff eksponensial sampai [15] menit.
4. Validasi kartu dan cek kemurnian dilakukan lokal, sehingga mesin tetap bekerja tanpa internet.

---

## 8. Kontrak layanan analitik

Base URL internal: `http://analytics:8000`. Laravel memanggil dengan timeout [10] detik dan fallback bila gagal.

### 8.1 `POST /predict/fill`

```json
{
  "machines": [
    { "id": 1, "capacity_l": 60, "series": [ { "ts": "2026-12-14T10:00:00Z", "level_pct": 12.5 } ] }
  ],
  "horizon_hours": 72
}
```

Respons:

```json
{ "predictions": [ { "id": 1, "full_at": "2026-12-22T09:00:00Z", "rate_l_per_h": 0.42, "n_points": 96, "method": "holt" } ] }
```

- Metode: exponential smoothing (Holt) atas laju pengisian; data di bawah [24] titik memakai regresi linear dan ditandai `method: "linear"`.

### 8.2 `POST /routes/optimize`

```json
{
  "depot": { "lat": -7.2575, "lng": 112.7521 },
  "vehicle_capacity_l": 200,
  "stops": [ { "id": 1, "lat": -7.26, "lng": 112.74, "load_l": 34 } ],
  "baseline": "sequential"
}
```

Respons:

```json
{
  "order": [1, 7, 3],
  "distance_m": 18250,
  "baseline_distance_m": 26400,
  "saving_pct": 30.9,
  "matrix_source": "osrm"
}
```

- Solver: OR-Tools CVRP. Bila OSRM tidak tersedia, `matrix_source: "haversine"`.
- `saving_pct` inilah yang dipakai di proposal, jadi wajib dicatat di laporan uji.

### 8.3 Endpoint DSS (stub di MVP)

| Endpoint | Status MVP | Fase |
|---|---|---|
| `POST /dss/placement` | 501 `{"code": "NOT_IMPLEMENTED", "ref": "DSS-01"}` | Fase 3 |
| `POST /dss/swk-priority` | 501, ref DSS-02 | Fase 3 |
| `POST /dss/incentive-sim` | 501, ref DSS-03 | Fase 3 |
| `POST /dss/quality-grade` | 501, ref DSS-04 | Fase 3, setelah node fisik |

Contoh request yang disiapkan untuk `POST /dss/placement`:

```json
{
  "candidates": [ { "id": "C-01", "lat": -7.26, "lng": 112.74 } ],
  "demand_points": [ { "swk_id": 3, "lat": -7.27, "lng": 112.75, "weight": 24 } ],
  "radius_m": 300,
  "max_new_machines": 5
}
```

---

## 9. Model data (ringkas)

| Tabel | Kolom utama |
|---|---|
| `swk` | id, name, address, district, location (geography), active_stalls, open_hours, signal_quality, is_active |
| `devices` | id, code, swk_id, source, protocol, tank_capacity_l, tank_height_cm, secret_encrypted, status, config_version, last_seen_at, + kolom HW (6.3) |
| `vendors` | id, code, swk_id, stall_no, food_type, name (nullable), is_active |
| `cards` | id, uid, uid_hash, holder_type (vendor/collector), holder_id, is_active |
| `users` | id, name, email, role, assigned_swk_ids |
| `device_events` | id, device_id, seq, type, device_ts, received_at, payload (jsonb), source, is_simulated, unique(device_id, seq) |
| `deposits` | id, event_id, device_id, vendor_id, weight_g, volume_ml, density, water_detected, accepted, reject_reason, points, device_points, quality_grade (nullable) **[DSS-04]**, + kolom HW |
| `telemetry` | id, event_id, device_id, level_cm, level_pct, rssi, + kolom HW |
| `pickups` | id, event_id (nullable), device_id, collector_id, volume_l, confirmed_by (device/manual), route_stop_id |
| `routes`, `route_stops` | rencana angkut, urutan, jarak, saving_pct |
| `predictions` | device_id, full_at, rate, method, created_at |
| `batches`, `batch_pickups` | batch, volume, status |
| `sales` | batch_id, offtaker_id, price_per_l, sold_at, doc_no |
| `offtakers` | id, name, location, price_per_l |
| `points_ledger` | vendor_id, delta, reason, ref |
| `anomalies` | id, code, severity, device_id, vendor_id, detail (jsonb), status, reviewed_by |
| `device_commands` | id, device_id, type, args, status, created_at, acked_at **[HW-03]** |
| `points_rules` | id, per_kg, valid_from, valid_to, notes **[DSS-03]** |
| `candidate_sites` | id, name, location (geography), source, notes **[DSS-01]** |
| `recommendations` | id, type, scope, payload (jsonb), generated_at, status **[DSS-05]** |
| `swk_metrics_weekly` (view) | swk_id, week, active_vendors, volume_l, reject_rate, anomaly_count **[DSS-02]** |
| `device_auth_failures`, `audit_logs` | jejak keamanan |

---

## 10. Kebutuhan non-fungsional

| Aspek | Kebutuhan |
|---|---|
| Keamanan | HMAC per perangkat, kunci terenkripsi (`encrypted` cast), HTTPS, rate limit, CSRF untuk web, kata sandi di-hash |
| Privasi | Data pedagang minimal, UID kartu di-hash di konfigurasi perangkat, akses berbasis peran (UU No. 27/2022 PDP) |
| Keandalan | Ingestion idempotent; job antrean dengan retry; analitik punya fallback |
| Performa | Ingest 50 event ≤ [500] ms; peta 48 mesin ≤ 2 detik |
| Ketertelusuran data | Event mentah tidak pernah diubah atau dihapus; koreksi dicatat sebagai event/catatan baru |
| Kejujuran data uji | `source` dan `is_simulated` wajib; laporan uji menyebut sumber data |
| Aksesibilitas | Halaman collector nyaman di layar 360 px, tombol besar, bahasa Indonesia |
| Observabilitas | Log terstruktur per request perangkat; halaman Log Sync |

---

## 11. Rencana uji (bahan BAB III dan Lampiran 1)

| ID | Uji | Cara | Lulus bila |
|---|---|---|---|
| T-01 | Keandalan sync | Simulator 48 node, 14 hari dipercepat, offline-rate 0,2 | 0 hilang, 0 duplikat |
| T-02 | Integritas | 100 payload diubah / kunci salah | 100% ditolak |
| T-03 | Anti-fraud | Sisipkan [Y] skenario (air, outlier, drain palsu, pengambilan liar) | ≥ [X] terdeteksi |
| T-04 | Optimasi rute | 10 rencana angkut dari data simulasi | rata-rata saving_pct tercatat |
| T-05 | Prediksi | Latih 10 hari, uji 4 hari | MAE ≤ [X] jam |
| T-06 | Hak akses | Tiap peran mengakses menu peran lain | Semua ditolak |
| T-07 | Performa | Muat peta dan ingest 50 event | Sesuai target Bagian 10 |
| T-08 | End-to-end Wokwi | Tap kartu di Wokwi → data muncul di peta | Berhasil, direkam video |
| T-09 | DSS operasional | Bandingkan isi panel rekomendasi dengan query manual pada data simulasi | 100% cocok |

Hasil disimpan di `docs/test-reports/YYYY-MM-DD-Txx.md` beserta log mentah.

---

## 12. Rencana kerja 8 hari dan pembagian tugas (usulan)

Pembagian ini usulan; silakan disesuaikan dengan kemampuan masing-masing.

| Orang | Fokus |
|---|---|
| Rafly | Backend: skema DB, Device API, ingestion, anomali |
| Dhiaurrahman | UI Livewire: dashboard GIS, detail mesin, master data |
| Jahhaza | Layanan analitik (FastAPI, OR-Tools) dan simulator |
| Reyhan | Firmware Wokwi bersama Jahhaza, model CAD node, diagram rangkaian |
| Ferizal | Data SWK, survei lapangan, `survey_params.json`, review alur pengguna dari sisi DISKOP |

| Hari | Target |
|---|---|
| Jum 18 | Repo + docker-compose jalan; skema DB dan migrasi; `device-api-v1.yaml` disepakati; seeder SWK awal |
| Sab 19 | Endpoint sync + HMAC + idempotensi (FR-20–24); simulator kirim event pertama; layout UI + login |
| Min 20 | Peta GIS + warna + popup (FR-30–33); endpoint config; firmware Wokwi mulai |
| Sen 21 | Detail mesin, setoran, poin; layanan prediksi; data survei masuk ke simulator |
| Sel 22 | Optimasi rute + Rencana Angkut + halaman collector; anomali; Wokwi → server nyata |
| Rab 23 | Batch, laporan, panel Rekomendasi Hari Ini + halaman Metrik SWK; **jalankan T-01 sampai T-09**; kumpulkan log, screenshot, video |
| Kam 24 | Perbaikan bug, laporan uji final untuk proposal; freeze |

Aturan prioritas: bila Selasa malam P0 belum selesai, semua P1 dibekukan.

---

## 13. Pertanyaan terbuka dan asumsi

| No | Pertanyaan / asumsi | Pemilik | Status |
|---|---|---|---|
| 1 | Kapasitas tangki per mesin (asumsi [40] L) | Reyhan + DISKOP | Terbuka |
| 2 | Aturan poin dan cara penukarannya | DISKOP | Terbuka |
| 3 | Lokasi depot collector (asumsi kantor DISKOP) | Ferizal | Terbuka |
| 4 | Kapasitas kendaraan collector (asumsi [200] L) | DISKOP | Terbuka |
| 5 | RVM akan dibeli dari vendor atau dibuat sendiri (menentukan prioritas HW-07) | DISKOP | Terbuka |
| 6 | Server publik OSRM cukup untuk MVP, atau perlu OpenRouteService dengan API key | Jahhaza | Terbuka |
| 7 | Hosting untuk demo (VPS atau laptop + tunnel) | Rafly | Terbuka |
| 8 | Ambang densitas valid jelantah (asumsi 0,89–0,94 g/mL, dikalibrasi di Fase 2) | Reyhan | Asumsi |
| 9 | Keputusan kebijakan apa yang paling dibutuhkan DISKOP dari DSS (penempatan mesin, prioritas SWK, insentif) | Ferizal + DISKOP | Terbuka |
| 10 | Radius jangkauan wajar pedagang ke mesin untuk model MCLP (asumsi [300] m) | Ferizal | Asumsi |

---

## 14. Glosarium

| Istilah | Arti |
|---|---|
| SWK | Sentra Wisata Kuliner |
| Node / perangkat | Mesin pengumpul jelantah (RVM) atau simulasinya |
| Setoran (deposit) | Satu kali pedagang menuang jelantah ke mesin |
| Pengangkutan (pickup/drain) | Collector mengosongkan tangki mesin |
| Batch | Kumpulan hasil pengangkutan yang dijual ke satu offtaker |
| Offtaker | Pembeli jelantah sebagai bahan baku bioenergi |
| Idempotent | Pengiriman ulang data yang sama tidak menimbulkan data ganda |
| HMAC | Tanda tangan digital berbasis kunci rahasia untuk memastikan data tidak diubah |
| TKT | Tingkat Kesiapan Teknologi |
| DSS | Decision Support System, sistem yang memberi rekomendasi untuk membantu pengambilan keputusan |
| MCLP | Maximal Covering Location Problem, model untuk memilih lokasi fasilitas agar cakupan permintaan paling besar |
