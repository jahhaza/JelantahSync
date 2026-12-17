# Desain Pengembangan MVP JelantahSync

| Item | Keterangan |
|---|---|
| Tanggal | 17 Desember 2026 |
| Acuan | `PRD_JelantahSync (1).md` (v0.1), `UPITS_Proposal_JelantahSync (1) (1).md` |
| Target | MVP freeze Kamis, 24 Desember 2026 |
| Status | Draf, menunggu persetujuan tim |

Dokumen ini **tidak mengulang PRD**. PRD tetap sumber kebenaran untuk kebutuhan fungsional (FR), kontrak API, dan model data. Dokumen ini menjelaskan *bagaimana* tim membangunnya dalam 7 hari: pembagian kerja, batas antar-bagian, urutan, keputusan teknis, dan apa yang dipotong bila terlambat.

Tanda **(usulan)** = keputusan yang diambil penyusun dokumen dan belum dikonfirmasi tim. Silakan koreksi.

---

## 1. Maksud dan alasan

MVP ini dibangun untuk satu tujuan utama: **menghasilkan bukti TKT 4 subsistem perangkat lunak untuk BAB III dan Lampiran 1 proposal**. Bukti itu berupa angka nyata dari uji T-01 sampai T-09 (PRD Bagian 11). Kode yang tidak menyumbang ke bukti tersebut atau ke demo bernilai lebih rendah.

Tiga hal yang harus nyata dan bisa ditunjukkan ke juri:
1. Alur ujung ke ujung: simulator/Wokwi → API sync ber-HMAC → PostgreSQL/PostGIS → peta.
2. Angka uji yang jujur dan bisa diulang: 0 hilang, 0 duplikat, 100% payload palsu ditolak, saving rute X%, MAE prediksi.
3. Kesiapan hardware dan DSS terlihat sebagai rencana (placeholder berlabel), bukan fitur palsu.

## 2. Tujuan, bukan tujuan, anti-tujuan

**Tujuan:** semua FR berlabel P0 di PRD, dengan urutan prioritas pada Bagian 7 dokumen ini.

**Bukan tujuan:** sama dengan PRD 1.2 (node fisik, aplikasi mobile, pembayaran, login pedagang), ditambah semua FR P2.

**Anti-tujuan.** Hal berikut membuat MVP gagal meskipun fiturnya jalan:
- Data simulasi yang tampil atau tercatat seolah-olah dari perangkat fisik. Kolom `source` diisi adapter dan badge sumber selalu tampil.
- Angka di proposal yang tidak punya log mentah di `docs/test-reports/`.
- Fitur hardware atau DSS yang tampak berfungsi padahal belum. Semuanya diberi label "Menunggu integrasi perangkat fisik" atau "Tersedia setelah data pilot terkumpul".
- Kehilangan atau duplikasi data saat koneksi putus. Ini klaim inti proposal.

## 3. Batasan

- **Waktu:** 18–24 Des. Rabu 23 adalah hari uji, Kamis 24 hanya untuk perbaikan dan freeze.
- **Tim kode:** 4 orang. Reyhan **(usulan)** tetap mengerjakan CAD, diagram rangkaian, dan BOM untuk Lampiran 1 di luar repo kode.
- **Lingkungan:** laptop Windows, **tanpa Docker** (keputusan tim). Semua layanan diinstal langsung.
- **Kolaborasi:** Git, satu monorepo di GitHub (keputusan tim).
- **Stack:** sesuai PRD 4.1, tidak diubah.

## 4. Pendekatan yang dipertimbangkan

### 4.1 Lingkungan pengembangan

| Pendekatan | Kelebihan | Kekurangan |
|---|---|---|
| **A. Instal langsung + monorepo Git** (dipilih tim) | Tidak perlu belajar Docker, ringan di laptop | Versi bisa berbeda antar laptop; PostGIS di Windows perlu langkah tambahan |
| B. docker-compose + monorepo Git | Lingkungan identik, satu perintah | Docker Desktop berat di Windows, butuh waktu belajar |
| C. Repo terpisah per komponen | Izin terpisah | Kontrak antar-repo mudah tidak sinkron, berlawanan dengan PRD 4.2 |

**Dipilih: A**, karena tim tidak ingin memakai Docker. Risiko perbedaan versi dikurangi dengan versi yang dikunci (Bagian 5.2) dan skrip cek lingkungan.

### 4.2 Server untuk Wokwi, uji, dan demo (**belum diputuskan**)

| Pendekatan | Kelebihan | Kekurangan |
|---|---|---|
| VPS (±Rp50–100 rb/bulan) | Selalu menyala, klaim "server staging" di proposal jadi benar | Ada biaya, perlu setup Nginx + PHP + Postgres |
| Laptop + Cloudflare Tunnel | Gratis, cepat | Laptop harus menyala saat uji dan demo; URL tunnel gratis bisa berubah |

**Usulan:** pakai tunnel dulu sampai Senin 21 untuk percobaan Wokwi pertama. Pindah ke VPS paling lambat Selasa 22, supaya uji Rabu 23 berjalan di server yang stabil. Keputusan akhir: Rafly (pemilik pertanyaan terbuka no. 7 di PRD).

## 5. Struktur repo dan cara kerja

### 5.1 Repo

Mengikuti PRD 4.2. Tambahan:
```
jelantahsync/
├── web/  analytics/  simulator/  firmware/
├── docs/
│   ├── PRD_JelantahSync.md            # pindahan dari file PRD saat ini
│   ├── device-api-v1.yaml
│   ├── test-vectors/hmac.json         # contoh body + kunci + signature yang benar (usulan)
│   ├── data/swk.csv, survey_params.json
│   ├── setup-windows.md               # panduan instal semua layanan (usulan)
│   ├── superpowers/specs/, superpowers/plans/
│   └── test-reports/
└── .github/workflows/ci.yml           # lint + test tiap PR (usulan, P1)
```

### 5.2 Versi yang dikunci (usulan)

PHP 8.3, Composer 2, Node 20 LTS (untuk Vite/Tailwind), PostgreSQL 16 + PostGIS 3.4, Python 3.11. Laravel lewat **Laragon** atau **Herd**; PostgreSQL dari installer resmi, PostGIS lewat Stack Builder. Python memakai `venv` dan `requirements.txt` per folder.

### 5.3 Alur Git (usulan)

- `main` dilindungi; perubahan masuk hanya lewat pull request (PR).
- Branch per orang dan fitur: `be/sync-api`, `ui/map`, `an/route`, `fw/queue`, dst.
- Setiap PR di-review minimal satu orang lain. Perubahan kontrak (`device-api-v1.yaml`, migrasi, kontrak analitik) wajib di-review oleh pemilik bagian yang terdampak.
- Gabung ke `main` minimal sekali sehari, sebelum sinkron malam.
- Sinkron harian 15 menit (malam): apa yang selesai, apa yang menghambat, kontrak apa yang berubah.

## 6. Pembagian kerja dan batas antar-bagian

Pembagian sesuai keputusan tim (berbeda dari tabel PRD Bagian 12).

| Orang | Bagian | FR utama | Menyerahkan ke |
|---|---|---|---|
| **Dhiaurrahman** | Laravel backend | FR-01–03, FR-10–16 (model + logika), FR-20–27, FR-50–52, FR-60/62/63 (logika), FR-70–72, FR-80, FR-90, FR-110 (query), FR-116 (view), semua stub HW/DSS sisi web | Skema DB, `device-api-v1.yaml`, service class yang dipanggil UI |
| **Rafly** | UI Livewire + data survei | Semua halaman: login, master data, peta FR-30–35, detail mesin FR-40–44, collector FR-61/63, batch, anomali, laporan, panel rekomendasi, Metrik SWK, menu DSS; plus `swk.csv` dan `survey_params.json` | Data SWK ke Dhiaurrahman (seeder) dan Jahhaza (simulator) |
| **Jahhaza** | FastAPI + simulator | `/predict/fill`, `/routes/optimize`, stub `/dss/*`; FR-100–105; skrip uji T-01–T-05, T-07 | Laporan uji di `docs/test-reports/` |
| **Ferizal** | Firmware Wokwi | Node ESP32: RFID RC522, HX711, RTC, sensor air, antrean flash, seq persisten, HMAC, batch-sync, backoff, ambil config | T-08 (video) |

### 6.1 Titik serah-terima (supaya tidak saling tunggu)

Kontrak dibekukan **Jumat 18 malam**. Sesudah itu, setiap orang bekerja terhadap kontrak, bukan terhadap kode orang lain.

| Kontrak | Pemilik | Dipakai oleh | Cara kerja sebelum asli siap |
|---|---|---|---|
| `device-api-v1.yaml` + `test-vectors/hmac.json` | Dhiaurrahman | Jahhaza, Ferizal | Simulator dan firmware dites terhadap test vector HMAC |
| Migrasi DB + factory/seeder data contoh | Dhiaurrahman | Rafly | UI dibangun di atas seeder (48 SWK, mesin, setoran palsu) |
| Kontrak analitik (PRD Bagian 8) | Jahhaza | Dhiaurrahman | Laravel memakai fallback (linear / nearest-neighbor) sampai FastAPI siap |
| `swk.csv` (48 baris, koordinat sementara) | Rafly | Dhiaurrahman, Jahhaza | Hari pertama cukup koordinat dari Google Maps |
| `survey_params.json` | Rafly | Jahhaza | Nilai default berlabel `ASUMSI` |

### 6.2 Batas antara Dhiaurrahman dan Rafly

Karena keduanya bekerja di folder `web/`, garisnya **(usulan)**:
- Dhiaurrahman memiliki `app/Models`, `app/Domain`, `app/Services`, `routes/api.php`, `database/`, `config/jelantahsync.php`.
- Rafly memiliki `app/Livewire`, `resources/views`, `resources/js`, `routes/web.php`.
- Komponen Livewire tidak menulis query rumit. Komponen memanggil service milik backend (misalnya `DashboardSummaryService`, `RecommendationService`, `RoutePlanService`), supaya logika bisa dites tanpa UI dan T-09 bisa dibandingkan dengan query manual.

## 7. Urutan kerja dan jalur kritis

**Jalur kritis bukti TKT:** skema DB → endpoint sync + HMAC + idempotensi → simulator → T-01/T-02/T-03. Bila jalur ini terlambat, semua angka proposal ikut terlambat. Bagian lain dikerjakan sejajar.

| Hari | Dhiaurrahman (backend) | Rafly (UI + data) | Jahhaza (analitik + simulator) | Ferizal (firmware) |
|---|---|---|---|---|
| **Jum 18** | Repo + skeleton Laravel + Breeze; migrasi semua tabel PRD Bagian 9 (termasuk kolom HW/DSS); `device-api-v1.yaml`; test vector HMAC | `swk.csv` 48 SWK; layout dasar + Tailwind; panduan setup Windows | Skeleton FastAPI + stub `/dss/*` (501); kerangka simulator: antrean, seq, HMAC terhadap test vector | Proyek Wokwi: ESP32 + RC522 + HX711 + RTC + sensor air terpasang di diagram; baca kartu dan berat |
| **Sab 19** | FR-20–24: sync, HMAC, idempotensi, seq gap, pipeline adapter; seeder SWK + mesin + kunci | Login + RBAC di UI; CRUD SWK (pilih koordinat di peta), mesin, pedagang, kartu | Simulator mengirim event pertama ke server lokal; mode percepatan waktu | Antrean di flash + seq persisten; HMAC di ESP32 lolos test vector |
| **Min 20** | FR-25 config (UID di-hash); handler deposit/drain/telemetry; poin + ledger + `POINT_MISMATCH` | Peta GIS FR-30–33: warna, popup, ringkasan, `wire:poll` | Skenario fraud FR-103 + offline acak; `/predict/fill` (Holt + linear) | Batch-sync + backoff ke server lokal lewat tunnel |
| **Sen 21** | Aturan anomali 5.9; job prediksi terjadwal (panggil analitik + fallback); Log Sync FR-27 | Detail mesin FR-40–44 (grafik Chart.js, badge, tab HW berlabel); daftar anomali FR-80 | `/routes/optimize` (OR-Tools CVRP + OSRM + fallback haversine); laporan uji otomatis FR-105 | Ambil config + whitelist kartu; tampilan poin di layar (LCD/serial) |
| **Sel 22** | Rencana angkut FR-60 + pencocokan drain FR-62/63; batch FR-70–71; view `swk_metrics_weekly`; service rekomendasi FR-110 | Halaman Rencana Angkut + collector mobile FR-61; batch + rantai ketertelusuran; deploy ke server | Uji awal T-01/T-02 di server; skrip T-04/T-05 | Wokwi → server nyata (VPS/tunnel); latihan skenario T-08 |
| **Rab 23** | Laporan bulanan FR-90; perbaikan bug dari uji; T-06 | Panel Rekomendasi Hari Ini + Metrik SWK + menu DSS berlabel; screenshot Lampiran 1 | **Jalankan T-01–T-05, T-07** final; tulis laporan | **T-08** direkam video |
| **Kam 24** | Perbaikan bug, freeze | T-09 bersama Dhiaurrahman; rapikan screenshot | Laporan uji final untuk proposal | Cadangan bantu uji |

**Aturan potong (dari PRD):** bila Selasa 22 malam P0 belum selesai, semua P1 dibekukan. Bila masih belum cukup, potong dengan urutan ini **(usulan)**, dimulai dari yang paling aman dipotong:
1. FR-35 heatmap, FR-34 filter, FR-64 ekspor multi-stop, FR-73 PDF (semuanya P1).
2. FR-90 laporan bulanan disederhanakan menjadi satu tabel tanpa ekspor.
3. Kalau OR-Tools CVRP belum stabil, pakai TSP sederhana (satu kendaraan) agar `saving_pct` tetap ada.

Yang **tidak boleh** dipotong: FR-20–26, simulator FR-100–105, peta FR-30–33, anomali dasar, label sumber data.

## 8. Keputusan teknis yang sudah diambil

Keputusan dari tim:
- Tanpa Docker; instal langsung (Bagian 4.1).
- Monorepo di GitHub (Bagian 5).
- Pembagian kerja Bagian 6.

Keputusan penyusun **(usulan)**, untuk menutup bagian PRD yang ambigu:

1. **Tanda tangan GET config.** PRD hanya mendefinisikan HMAC atas raw body. Untuk `GET /config` yang tidak punya body, signature dihitung atas string kosong. Ini lemah terhadap replay, tetapi config tidak rahasia (UID sudah di-hash). Header `X-Timestamp` bisa ditambahkan di Fase 2.
2. **`X-Device-Id` harus sama dengan `{device_id}` di path.** Bila beda → 401.
3. **Deteksi `SEQ_GAP`.** Bandingkan `seq` dengan `max(seq)` yang sudah tersimpan untuk perangkat itu. Bila `seq > max + 1`, catat celahnya. Bila celah itu kemudian terisi (kiriman terlambat), anomali ditutup otomatis.
4. **Persen isi.** `level_pct = (tank_height_cm − level_cm) / tank_height_cm × 100`, dibatasi 0–100. Volume pengangkutan = selisih persen × kapasitas.
5. **Poin.** Memakai baris `points_rules` yang berlaku pada `device_ts`, bukan nilai config saat ini (penting untuk DSS-03).
6. **Penugasan operator.** Tabel pivot `user_swk`, bukan kolom array `assigned_swk_ids`.
7. **Prediksi.** Laravel menjalankan job terjadwal tiap [1] jam yang memanggil `/predict/fill` dan menyimpan hasil ke tabel `predictions`. Peta dan panel membaca dari tabel ini, tidak memanggil analitik langsung.
8. **Nilai `[...]` di PRD.** Pakai nilai di `config/jelantahsync.php` (PRD 6.2) dan semua contoh di PRD sebagai default. Daftarnya dicatat di `docs/assumptions.md` supaya mudah diganti saat data survei atau DISKOP masuk.
9. **Ukuran uji T-01.** 48 node × 14 hari dipercepat, offline-rate 0,2, seed 42. `N` = jumlah event yang benar-benar dihasilkan simulator, dicatat di laporan.
10. **Waktu di simulator.** `device_ts` mengikuti jam simulasi, `received_at` mengikuti jam server. Selisih besar itu wajar pada mode percepatan dan tidak dihitung sebagai anomali bila `is_simulated = true`.

## 9. Pengujian dan bukti

- Backend: Pest/PHPUnit untuk pipeline ingestion (HMAC benar/salah, duplikat, seq gap, setiap aturan anomali). Stub HW/DSS memakai `markTestSkipped('HW-xx: …')` sesuai PRD 6.5.
- Analitik: pytest untuk prediksi dan rute (termasuk fallback).
- Simulator menulis laporan otomatis (FR-105). Laporan T-01–T-09 disimpan di `docs/test-reports/YYYY-MM-DD-Txx.md` beserta log mentah, dan selalu menyebut sumber data.
- Firmware: uji manual di Wokwi dengan checklist + video untuk T-08.

## 10. Diserahkan ke pembuat masing-masing bagian

Hal berikut boleh diputuskan sendiri oleh pemilik bagian, asalkan kontrak dan PRD dipenuhi: paket Laravel untuk PostGIS (misalnya `clickbar/laravel-magellan` atau query mentah), struktur komponen Livewire, gaya visual UI, struktur internal FastAPI dan simulator, pustaka Arduino untuk tiap sensor, dan format log mentah.

## 11. Pertanyaan terbuka

| No | Pertanyaan | Pemilik | Batas |
|---|---|---|---|
| 1 | VPS atau laptop + tunnel untuk server uji/demo | Rafly | Sab 19 |
| 2 | Peran Reyhan: hanya CAD/BOM, atau ikut bantu (misalnya firmware bersama Ferizal) | Tim | Jum 18 |
| 3 | Siapa yang membuat repo/organisasi GitHub dan mengatur proteksi `main` | Dhiaurrahman (usulan) | Jum 18 |
| 4 | Pertanyaan terbuka PRD Bagian 13 tetap berlaku; MVP memakai asumsi default (Bagian 8 no. 8) | Sesuai PRD | — |
