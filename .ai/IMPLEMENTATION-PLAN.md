# IMPLEMENTATION-PLAN: MVP JelantahSync (2 worker paralel)

Acuan: `docs/PRD_JelantahSync.md` (FR, kontrak, model data), `docs/superpowers/specs/2026-12-17-jelantahsync-mvp-design.md` (keputusan desain), `docs/device-api-v1.yaml` + `docs/test-vectors/hmac.json` (kontrak perangkat, BEKU), `docs/data/swk.csv` + `survey_params.json` (data ASUMSI).

Stack aktual: **Laravel 13 + Livewire 4 + Breeze (Pest)**, PHP 8.3 (Laragon), PostgreSQL 16 + PostGIS 3.7 (portabel, `localhost:5432`, user `postgres`, auth trust), Python 3.13 (Laragon) untuk `analytics/` dan `simulator/`.

Hanya planner yang mengubah file ini dan mencentang `[x]` setelah DoD terverifikasi di `main` lokal.

## Aturan bersama
- Worker bekerja **hanya** di worktree miliknya dan **hanya** di folder miliknya (lihat blok). Butuh ubah file milik orang lain → tulis permintaan di blok STATUS sendiri, jangan ubah.
- Commit lokal di branch sendiri boleh, kecil dan sering. **Jangan push.**
- Status: tulis hanya di blok sendiri di `C:/Users/asus/Downloads/JELANTAHSYNC/.ai/STATUS.md` (path absolut, file ini tidak di-commit).
- Jangan ubah `docs/`, `.ai/IMPLEMENTATION-PLAN.md`, `README.md`, `AGENTS.md`, `ORCHESTRATION.md`.
- Komentar placeholder: `// TODO(HW-xx): ...` / `# TODO(DSS-xx): ...`; test stub `markTestSkipped('HW-xx: menunggu node fisik')`.
- Kolom `source` diisi adapter, bukan perangkat. Data simulasi tidak boleh tampak fisik.
- Shortcut berbatas diberi komentar `shortcut: <batas>, <kapan di-upgrade>`.

## Lingkungan per worker
| | Worker 1 | Worker 2 |
|---|---|---|
| Worktree | `C:/Users/asus/Downloads/jelantahsync-wt1` | `C:/Users/asus/Downloads/jelantahsync-wt2` |
| Branch | `worker/1-backend` | `worker/2-analytics-ui` |
| DB dev / test | `jelantahsync_w1` / `jelantahsync_w1_test` | `jelantahsync_w2` / `jelantahsync_w2_test` |
| Port web / analytics | 8001 / 8101 | 8002 / 8102 |
| PATH | `C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64`, `C:\laragon\bin\composer`, `C:\Users\asus\pgsql\bin` | sama |

---

## Worker 1: Laravel backend
**Folder milik:** `web/app/Models`, `web/app/Domain`, `web/app/Services`, `web/app/Http/Controllers/Api`, `web/app/Http/Middleware`, `web/app/Jobs`, `web/app/Console`, `web/routes/api.php`, `web/routes/console.php`, `web/database/`, `web/config/jelantahsync.php`, `web/composer.json`, `web/tests/Feature/Api`, `web/tests/Unit/Domain`.

- [ ] **W1.0 Skema + model + seeder** (prioritas: segera, Worker 2 bergantung)
  - Migrasi semua tabel PRD Bagian 9 + kolom HW 6.3 + tabel DSS (`points_rules`, `candidate_sites`, `recommendations`), `geography(Point,4326)` via PostGIS, `unique(device_id, seq)`, pivot `user_swk`, kolom `users.role` (admin/operator/collector).
  - Model Eloquent + relasi; `devices.secret_encrypted` pakai cast `encrypted`.
  - Seeder: 48 SWK dari `docs/data/swk.csv`, 1 mesin per SWK (`JS-SWK-001`..), user admin/operator/collector demo, `points_rules` awal (10/kg), offtaker contoh. Factory untuk test.
  - `config/jelantahsync.php` sesuai PRD 6.2.
  - DoD: `php artisan migrate:fresh --seed` sukses di Postgres; `php artisan test` hijau; test memverifikasi unique `(device_id, seq)` dan kolom geography terisi.
- [ ] **W1.1 Device API sync** (FR-20–24, 26)
  - `POST /api/v1/devices/{id}/sync`: HMAC raw body, `X-Device-Id` = path, `DeviceAdapter` + `EspNodeAdapter` (pilih via `devices.protocol`), stub `VendorRvmAdapter` [HW-07] & `MqttBridgeAdapter` [HW-10], simpan `device_events` mentah, idempotensi, `SEQ_GAP`, kode error 401/403/404/413/422/429, `device_auth_failures`, rate limit 60/menit.
  - DoD: test Pest memakai `docs/test-vectors/hmac.json` (valid 200, ubah 1 byte 401); kirim ulang batch sama → semua di `duplicate`, jumlah baris tidak bertambah; 51 event → 413; seq loncat → anomali `SEQ_GAP`; ingest 50 event < 500 ms di test.
- [ ] **W1.2 Config endpoint** (FR-25, HW-03, HW-06)
  - `GET /config` (HMAC string kosong), whitelist `uid_hash` kartu aktif, thresholds, `points_per_kg`, `commands: []`; `POST .../commands/{cmd}/ack` → 501; `config_version` naik saat kartu/aturan berubah.
  - DoD: test kartu dinonaktifkan hilang dari config dan `config_version` naik.
- [ ] **W1.3 Handler domain + poin** (FR-50–52)
  - Deposit/drain/telemetry → `deposits`, `pickups`, `telemetry`; `level_pct` dari `tank_height_cm`; poin dari `points_rules` yang berlaku pada `device_ts`; ledger; `POINT_MISMATCH`.
  - DoD: test poin server vs perangkat, ledger bertambah, level_pct benar (0–100).
- [ ] **W1.4 Anomali + prediksi terjadwal** (5.9, FR-41, FR-80 logika)
  - Semua aturan tabel 5.9 (`WATER_REJECT_REPEAT`, `DEPOSIT_OUTLIER`, `DRAIN_NO_LEVEL_DROP`, `LEVEL_DROP_NO_DRAIN`, `AUTH_FAIL`, `DEVICE_OFFLINE`, `MANUAL_DRAIN`); job per jam panggil `POST {ANALYTICS_URL}/predict/fill` (timeout 10 s) → `predictions`, fallback linear lokal bila gagal.
  - DoD: satu test per aturan; test fallback dengan HTTP fake gagal.
- [ ] **W1.5 Rencana angkut + batch** (FR-60, 62, 63, 70, 71)
  - `RoutePlanService`: pilih mesin prediksi ≥ 70%, panggil `/routes/optimize`, fallback nearest-neighbor + flag peringatan; cocokkan drain ke `route_stops`; konfirmasi manual → `confirmed_by=manual` + anomali; batch dari pickups + query rantai batch → pickup → mesin/SWK → setoran → kode pedagang.
  - DoD: test fallback, pencocokan drain, volume batch = jumlah pickup, rantai lengkap.
- [ ] **W1.6 Service untuk UI** (FR-32, 90, 110, 116)
  - `DashboardSummaryService`, `RecommendationService` (angkut hari ini, anomali tinggi, penuh ≤ 24 jam), view `swk_metrics_weekly`, `MonthlyReportService`, Gate/Policy per peran (FR-02) + log percobaan 403.
  - DoD: test tiap service terhadap data seeder (bandingkan dengan query manual, bahan T-09); test collector → URL admin = 403 dan tercatat.

## Worker 2: analitik + simulator, lalu UI
**Folder milik:** `analytics/`, `simulator/`; mulai W2.4: `web/app/Livewire`, `web/resources/`, `web/routes/web.php`, `web/tests/Feature/Ui`, `web/package.json`.

- [ ] **W2.1 FastAPI prediksi + stub DSS** (PRD 8.1, 8.3)
  - `analytics/app/main.py`: `POST /predict/fill` (Holt atas laju isi; < 24 titik → linear, `method` sesuai), `GET /health`; `/dss/placement|swk-priority|incentive-sim|quality-grade` → 501 `{code, ref}`; file `analytics/app/dss/*.py` berisi `TODO(DSS-xx)`.
  - DoD: `pytest` hijau (seri naik linear → `full_at` masuk akal, < 24 titik → `linear`, stub 501); jalan via `uvicorn app.main:app --port 8102`.
- [ ] **W2.2 Optimasi rute** (PRD 8.2)
  - `POST /routes/optimize`: OR-Tools CVRP dengan kapasitas, matriks OSRM publik (`/table/v1/driving`), fallback haversine × 1,3 (`matrix_source`), `baseline_distance_m` rute berurutan, `saving_pct`.
  - DoD: pytest dengan OSRM dimatikan (mock) → `haversine`; 48 titik selesai < 10 s; `saving_pct` ≥ 0 pada data contoh.
- [ ] **W2.3 Simulator** (FR-100–105)
  - `python simulator/run.py --nodes 48 --days 14 --offline-rate 0.2 --fraud-rate 0.05 --base-url ... --seed 42`; baca `docs/data/*`; antrean lokal per node, seq, HMAC (sesuai test vector), batch ≤ 50, retry + backoff; skenario air, outlier, payload diubah, drain palsu, pengambilan liar; percepatan waktu; laporan `docs/test-reports/`-format ke folder output yang diberikan argumen `--report-dir` (planner yang menyalin ke `docs/`).
  - Butuh kunci perangkat: baca dari file CSV `--keys` (dibuat seeder W1.0 / perintah artisan).
  - DoD: pytest signature = test vector; mode `--dry-run` menghasilkan event deterministik dengan seed; uji integrasi ke API dilakukan planner setelah W1.1 merge.
- [ ] **W2.4 UI Livewire** (mulai setelah W1.0 merge; service dari W1.6 dipakai begitu tersedia)
  - Layout + navigasi per peran; master data SWK (pilih koordinat di peta), mesin (tampilkan kunci sekali), pedagang, kartu (input UID manual, TODO HW-05); peta Leaflet 48 marker warna + popup + ringkasan + `wire:poll.30s`; detail mesin (Chart.js 7 hari, badge sumber, tab Kalibrasi & tombol perintah nonaktif berlabel); daftar anomali + status; Rencana Angkut + halaman collector 360 px dengan tombol Navigasi Google Maps; batch + rantai; laporan bulanan; panel Rekomendasi Hari Ini; Metrik SWK; menu "Rekomendasi Kebijakan" berlabel. Bahasa Indonesia.
  - Komponen tidak menulis query rumit; panggil service Worker 1 (sementara boleh query sederhana dengan `// shortcut:`).
  - DoD: test Livewire per halaman (render + akses peran); Playwright (Brave headless) di port 8002: login admin → peta tampil 48 marker → buka detail mesin; login collector → rencana tampil di viewport 360 px; console tanpa error.

## Urutan & sinkron
1. W1.0 dan W2.1 jalan bersamaan. Planner merge W1.0 secepatnya.
2. W1.1–W1.3 ∥ W2.2–W2.3. Setelah W1.1 + W2.3 merge → planner jalankan simulator ke API (awal T-01/T-02).
3. W1.4–W1.6 ∥ W2.4.
4. Planner: T-01–T-07, T-09 di `main` lokal, laporan ke `docs/test-reports/`. T-08 oleh Ferizal (manusia).

## Di luar worker
Firmware Wokwi (Ferizal), data survei asli (Rafly), review hasil oleh anggota tim, push ke GitHub (hanya atas instruksi user).
