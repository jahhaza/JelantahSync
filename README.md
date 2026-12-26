# JelantahSync

Sistem pemantauan dan pengangkutan minyak jelantah berbasis IoT untuk DISKOP: mesin penampung di SWK mengirim setoran/telemetri/drain ke API (HMAC), web Laravel + Livewire menampilkan peta, anomali, prediksi penuh, rencana angkut, batch, laporan, dan panel rekomendasi. Simulator perangkat (48 node) dipakai untuk pengujian skala penuh tanpa perangkat keras.

Acuan: `docs/PRD_JelantahSync.md`, kontrak perangkat beku `docs/device-api-v1.yaml` + `docs/test-vectors/hmac.json`.

## Isi repo

| Path | Isi |
|---|---|
| `web/` | Laravel 13 + Livewire 4 + PostgreSQL 17/PostGIS. API perangkat, ingestion, domain (deposit/drain/telemetri), anomali PRD 5.9, prediksi & rencana angkut terjadwal, service laporan/DSS, policy peran, UI admin/operator/collector (360 px). |
| `analytics/` | FastAPI: `POST /predict/fill` (Holt/linear), `POST /routes/optimize` (OR-Tools CVRP, OSRM → fallback haversine), stub `/dss/*` (501, `TODO(DSS-xx)`). |
| `simulator/` | Simulator `esp-node-v1`: 48 node × N hari dipercepat, antrean offline, retry/backoff, skenario fraud ber-seed, laporan `report.md` + `manifest.json`. |
| `firmware/` | Firmware ESP32 dan rangkaian Wokwi: kartu, timbang, katup, antrean di flash, sync bertanda tangan. Langkah T-08 ada di `firmware/README.md`. |
| `docs/` | PRD, kontrak API perangkat, data survei ASUMSI (`docs/data/`), laporan uji `docs/test-reports/`. |
| `.ai/` | Rencana implementasi (`IMPLEMENTATION-PLAN.md`) dan status kerja (`STATUS.md`, lokal). |

## Fitur utama

- **P0:** login & peran (admin, operator ber-scope SWK, collector); CRUD SWK/mesin/pedagang/kartu + kunci HMAC (tampil sekali, rotasi); API sinkronisasi batch idempoten + HMAC-SHA256 + deteksi seq gap + rate limit; pipeline deposit/drain/telemetri; poin server otoritatif + ledger + `POINT_MISMATCH`; anomali (WATER_REJECT_REPEAT, DEPOSIT_OUTLIER, DRAIN_NO_LEVEL_DROP, LEVEL_DROP_NO_DRAIN, DEVICE_OFFLINE, AUTH_FAIL, MANUAL_DRAIN); prediksi penuh + rencana angkut + pencocokan drain + konfirmasi manual; batch & rantai batch; peta 48 marker + filter data simulasi; detail mesin (grafik 7 hari, kalibrasi/perintah nonaktif "Menunggu integrasi perangkat fisik"); laporan bulanan; panel "Rekomendasi Hari Ini"; metrik SWK mingguan.
- **P1:** audit log (`FR-03`), halaman Log Sync per mesin (`FR-27`), penukaran poin manual (`FR-53`), offtaker & penjualan batch (`FR-72`), ekspor CSV ber-whitelist dataset (`FR-91`).
- **Belum (fase berikutnya):** perangkat fisik, DSS kebijakan (placeholder "Tersedia setelah data pilot terkumpul"), pembaca kartu USB/NFC (input UID manual).

## Prasyarat

- PHP ≥ 8.3 dengan ekstensi `pdo_pgsql`, `pgsql`, `intl`, `gd`, `zip`, `bcmath`, `curl`, `mbstring`, `xml` (opcache disarankan), Composer 2.
- PostgreSQL 16 atau 17 + PostGIS (`spatial_ref_sys` dikecualikan dari drop saat `migrate:fresh`).
- Node.js 22.12+ (build Vite/Tailwind).
- Python 3.11+ untuk `analytics/` dan `simulator/` (venv terpisah).

## Simulasi alat 3D

`simulasi-3d/` menampilkan cara kerja mesin di browser: setoran diterima, ditolak, meluap, dan pengangkutan. Bentuk dan ukurannya dari CAD tim (`rvm.glb`, versi ringan dari berkas STEP yang tidak ikut di repo). Klik sensor untuk melihat fungsi, pin, dan jalur kabelnya; jalur kabel masih perkiraan. Usulan pin untuk alat ukuran penuh ada di [`docs/perkabelan/`](docs/perkabelan/README.md), belum diuji. Halaman ini berdiri sendiri dan tidak mengirim data ke server, jadi bukan bukti uji T-08.

```bash
python -m http.server 8130 --directory simulasi-3d   # buka http://127.0.0.1:8130, perlu internet untuk Three.js
node --test simulasi-3d/logika.test.js
```

## Menjalankan

Untuk server, ikuti `docs/deploy.md`. Untuk demo publik di Debian + Cloudflare Tunnel, ikuti `docs/deploy-demo.md`. Langkah di bawah ini untuk laptop pengembang.

```bash
# 1. Database
createdb jelantahsync   # atau via psql -h 127.0.0.1 -U postgres

# 2. Web
cd web
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate:fresh --seed        # 48 SWK + 48 mesin + akun demo
php artisan db:seed --class=DemoSeeder  # 336 setoran, 8064 telemetri, 1 rute, anomali
npm install && npm run build
php artisan devices:export-keys --output=/tmp/keys.csv --force
php artisan serve --port=8000           # atau: cd public && php -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

Akun demo (kata sandi `password`): `admin@jelantahsync.test`, `operator@jelantahsync.test` (SWK-001..005), `collector@jelantahsync.test`.

```bash
# 3. Layanan analitik (port 8100; ANALYTICS_URL di web/.env)
cd analytics && python -m venv .venv && .venv/bin/pip install -r requirements.txt
.venv/bin/uvicorn app.main:app --host 127.0.0.1 --port 8100

# 4. Simulator (uji beban / data demo)
cd simulator && python -m venv .venv && .venv/bin/pip install -r requirements.txt
.venv/bin/python run.py --dry-run --nodes 48 --days 14 --seed 42 --keys /tmp/keys.csv --report-dir /tmp/sim-dry
.venv/bin/python run.py --nodes 48 --days 14 --seed 42 --offline-rate 0.2 --fraud-rate 0.05 \
  --base-url http://127.0.0.1:8000 --keys /tmp/keys.csv --report-dir /tmp/sim-run
```

Sebelum demo (Windows), isi ulang database demo supaya mesin terbaca online selama 6 jam. **Perintah ini menghapus seluruh isi database yang disebut**, lalu membuat 2 rencana angkut; lamanya sekitar 8 menit:

```powershell
simulator\.venv\Scripts\python.exe tools\demo\isi_ulang.py --hapus-isi <nama DB_DATABASE di web/.env>
```

Scheduler Laravel (`php artisan schedule:work`) menjalankan job per jam: `DetectOfflineDevices` dan `RefreshPredictions` (memanggil `POST {ANALYTICS_URL}/predict/fill`, fallback regresi linear lokal).

## Pengujian

```bash
cd web && php artisan test                          # 172+ test PHP (Pest)
cd analytics && .venv/bin/pytest                   # prediksi + rute + stub DSS
.venv/bin/pytest simulator                           # dari root repo: protokol, klien, model, dry-run deterministik
```

Hasil uji skala penuh (data simulasi 48 mesin × 14 hari) ada di `docs/test-reports/`. Tabel ini dari `2026-12-26-tangki-60L.md`:

| Uji | Hasil |
|---|---|
| T-01 Keandalan sync | 48.241 event/ack, 0 hilang, 0 duplikat, 0 ditolak, 243 respons 401 (disengaja) |
| T-02 Integritas | 100/100 payload diubah → 401, 100/100 kunci salah → 401, 0 baris baru |
| T-03 Anti-fraud | Pengambilan liar di atas ambang 15%: 65 dari 67 tertangkap (97,0%), 0 salah deteksi. Dari seluruh sisipan 65 dari 96 (67,7%). Aturan lain: lihat laporan |
| T-04 Optimasi rute | 30 rencana dari 3 simulasi, 48 lokasi SWK dari peta: hemat rata-rata 15,4% dibanding urutan daftar, 12,3% dibanding selalu ke titik terdekat (OSRM, volume simulasi) |
| T-05 Prediksi | Waktu mencapai 70%: MAE 21,28 jam, median 5,98 jam (155 pasangan). Waktu penuh: MAE 36,05 jam, median 20,15 jam |
| T-06 Hak akses | 45 pemeriksaan peran, 0 gagal, 16 percobaan 403 tercatat di audit log |
| T-07 Performa | Peta 48 marker 0,58–1,02 s (target ≤2 s); ingest 50 event median 332 ms, maks 432 ms (target ≤500 ms) |
| T-08 Wokwi | Lulus 26 Desember: setoran 1,8 kg dari Wokwi masuk ke server demo, +18 poin, mesin muncul di peta (`2026-12-26-T08.md`). Lanjutan: antrean offline dan penolakan campuran air (`2026-12-26-T08-offline-air.md`) |
| T-09 DSS operasional | 100% cocok dengan query manual (4 keluaran) |

## Catatan data & kejujuran uji

- Data SWK di `docs/data/swk.csv` memakai nama dan lokasi dari Google Maps; jumlah lapak, jam buka, dan kualitas sinyal masih **ASUMSI** (`data_source`: lapak perkiraan). Filter mesin virtual di dashboard memakai `devices.source`/`device_events.is_simulated`, bukan kolom `swk.data_source`.
- Event mentah (`device_events`) tidak pernah diubah/dihapus oleh aplikasi; koreksi dicatat sebagai catatan/aksi baru.
- Kunci perangkat disimpan terenkripsi (`secret_encrypted`); plaintext hanya dikembalikan sekali saat dibuat/dirotasi.
