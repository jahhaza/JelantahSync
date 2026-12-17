# IMPLEMENTATION-PLAN: MVP JelantahSync (2 worker paralel)

Acuan: `docs/PRD_JelantahSync.md` (FR, kontrak, model data), `docs/superpowers/specs/2026-12-17-jelantahsync-mvp-design.md` (keputusan desain), `docs/device-api-v1.yaml` + `docs/test-vectors/hmac.json` (kontrak perangkat, BEKU), `docs/data/swk.csv` + `survey_params.json` (data ASUMSI).

Stack aktual: **Laravel 13 + Livewire 4 + Breeze (Pest)**, PHP 8.3 (Laragon), PostgreSQL 16 + PostGIS 3.7 (portabel, `localhost:5432`, user `postgres`, auth trust), Python 3.13 (Laragon) untuk `analytics/` dan `simulator/`.

Hanya planner yang mengubah file ini dan mencentang `[x]` setelah DoD terverifikasi di `main` lokal. Revisi 1 (17 Des): memasukkan kritik kedua worker.

## Aturan bersama
- **Bahasa:** semua balasan, komentar, dan teks UI dalam Bahasa Indonesia (nama variabel/kode boleh Inggris).
- Worker bekerja **hanya** di worktree miliknya dan **hanya** di path miliknya (lihat blok). Butuh ubah file milik orang lain → tulis permintaan di blok STATUS sendiri, jangan ubah.
- Commit lokal di branch sendiri boleh, kecil dan sering. **Jangan push.**
- Status: tulis hanya di blok sendiri di `C:/Users/asus/Downloads/JELANTAHSYNC/.ai/STATUS.md` (path absolut, file ini tidak di-commit).
- Jangan ubah `docs/`, `.ai/IMPLEMENTATION-PLAN.md`, `README.md`, `AGENTS.md`, `ORCHESTRATION.md`.
- Placeholder: `// TODO(HW-xx): ...` / `# TODO(DSS-xx): ...`; test stub `markTestSkipped('HW-xx: menunggu node fisik')`.
- Kolom `source` diisi adapter, bukan perangkat. Data simulasi tidak boleh tampak fisik.
- Shortcut berbatas diberi komentar `shortcut: <batas>, <kapan di-upgrade>`.
- Waktu disimpan UTC (`timestamptz`), aturan jam operasional & tampilan memakai `Asia/Jakarta`.

## Lingkungan per worker (sudah disiapkan planner)
| | Worker 1 | Worker 2 |
|---|---|---|
| Worktree | `C:/Users/asus/Downloads/jelantahsync-wt1` | `C:/Users/asus/Downloads/jelantahsync-wt2` |
| Branch | `worker/1-backend` | `worker/2-analytics-ui` |
| `web/.env` / `web/.env.testing` | DB `jelantahsync_w1` / `jelantahsync_w1_test` | DB `jelantahsync_w2` / `jelantahsync_w2_test` |
| Port web / analytics | 8001 / 8101 | 8002 / 8102 |
| venv | `analytics/.venv`, `simulator/.venv` sudah terpasang | sama |
| PATH | `C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64`, `C:\laragon\bin\composer`, `C:\Users\asus\pgsql\bin` | sama |
| File kunci perangkat | — (yang membuat) | `C:/Users/asus/Downloads/jelantahsync-keys/w2.csv` (di luar repo) |

Semua DB sudah punya extension `postgis`; migrasi tetap wajib `CREATE EXTENSION IF NOT EXISTS postgis`. `spatial_ref_sys` jangan ikut di-drop (`config/database.php` pgsql `dont_drop`).

## Keputusan kontrak (menjawab kritik, berlaku untuk kedua worker)
- **Urutan cek sync:** device tidak dikenal 404 → `X-Device-Id` ≠ path atau signature salah 401 → device nonaktif 403 → > 50 event 413 → body bukan JSON / tanpa `events` 422 → rate limit 60/menit **per device setelah autentikasi** 429 (+ `Retry-After`). Adapter dipilih dari `devices.protocol`, bukan header.
- **Event ditolak:** event yang skemanya salah → masuk `rejected` (`INVALID_EVENT`) **dan tetap disimpan** di `device_events` (status rejected) supaya seq terpakai dan idempoten.
- **`config_version`:** integer per device. Setiap perubahan kartu, `points_rules`, atau ambang menaikkan `config_version` semua device yang terdampak. `shortcut: naikkan semua device, sampai daftar kartu besar (HW-06)`. Whitelist = kartu aktif pedagang di SWK device itu + semua kartu collector aktif.
- **UID kartu:** normalisasi huruf besar hex tanpa pemisah; `uid_hash = "sha256:" + hex(sha256(uid))`.
- **Tangki:** default `tank_capacity_l = 40`, `tank_height_cm = 60` (ASUMSI). `level_pct = clamp((tank_height_cm − level_cm) / tank_height_cm × 100, 0, 100)`. Volume angkut = (pct_sebelum − pct_sesudah) / 100 × kapasitas.
- **Ambang di `config/jelantahsync.php`** (test membaca config, bukan angka hardcode): `water_reject_repeat` 3 kali/7 hari, `deposit_outlier_z` 3 (min 10 data), `drain_min_drop_pct` 20, `level_drop_no_drain_pct` 15, `auth_fail_per_hour` 5, `offline_hours` 6 (hanya dihitung di jam operasional SWK, WIB), `max_deposit_ml` 5000, `pickup_threshold_pct` 70, warna peta 50/80.
- **File kunci simulator:** `php artisan devices:export-keys --output=<path>` menulis CSV header `device_code,secret` untuk semua device aktif. Di non-production, `JS-SWK-001` memakai secret dari test vector (`test-secret-JS-SWK-001`); device lain acak.
- **Akun demo (seeder):** `admin@jelantahsync.test`, `operator@jelantahsync.test` (SWK-001..005), `collector@jelantahsync.test`, kata sandi `password`.
- **Metrik T-01:** "0 hilang" = setiap seq yang dihasilkan simulator ada di `device_events`; "0 duplikat" = tidak ada baris ganda. Respons `duplicate` saat retry itu normal.
- **Livewire boleh memakai Eloquent langsung untuk CRUD dan ubah status sederhana.** Service Worker 1 hanya untuk logika hitung/aturan (lihat W1.6). `shortcut` tidak perlu untuk ini.

---

## Worker 1: Laravel backend
**Path milik:** `web/app/Models`, `web/app/Domain`, `web/app/Services`, `web/app/Policies`, `web/app/Http/Controllers/Api`, `web/app/Http/Middleware`, `web/app/Http/Requests/Api`, `web/app/Jobs`, `web/app/Console`, `web/app/Providers`, `web/bootstrap/app.php`, `web/routes/api.php`, `web/routes/console.php`, `web/database/`, `web/config/`, `web/composer.json`, `web/phpunit.xml`, `web/tests/Pest.php`, `web/tests/TestCase.php`, `web/tests/Feature/Api`, `web/tests/Unit`.

- [ ] **W1.0 Skema + model + seeder** (PRIORITAS: Worker 2 bergantung; commit begitu hijau dan lapor di STATUS)
  - Migrasi semua tabel PRD Bagian 9 + kolom HW 6.3 + `points_rules`, `candidate_sites`, `recommendations`, `geography(Point,4326)` via `DB::statement`, `unique(device_id, seq)`, pivot `user_swk`, `users.role` (admin/operator/collector).
  - Model + relasi; `devices.secret_encrypted` cast `encrypted`. `config/jelantahsync.php` dengan semua ambang di atas. Daftarkan `routes/api.php` di `bootstrap/app.php`. `tests/Pest.php`: `RefreshDatabase` untuk `Feature` dan `Unit` (termasuk `Feature/Ui` milik Worker 2).
  - `DatabaseSeeder`: 48 SWK dari `docs/data/swk.csv`, 1 device per SWK (`JS-SWK-001`.., source `simulator`, protocol `esp-node-v1`), akun demo, `points_rules` 10/kg, 1 offtaker, pedagang + kartu contoh per SWK.
  - `DemoSeeder` (dipanggil terpisah, untuk UI/Playwright): telemetri & setoran 7 hari, 1 rencana angkut + stop, pickup, 1 batch, beberapa anomali terbuka, 1 device offline.
  - Perintah `devices:export-keys`.
  - DoD: `php artisan migrate:fresh --seed` dan `db:seed --class=DemoSeeder` sukses di Postgres; `php artisan test` hijau; test: unique `(device_id, seq)`, kolom geography terisi, export-keys menulis 48 baris.
- [ ] **W1.1 Device API sync** (FR-20–24, 26)
  - Endpoint + `DeviceAdapter`/`EspNodeAdapter`, stub `VendorRvmAdapter` [HW-07] & `MqttBridgeAdapter` [HW-10] (test skipped), `device_events` mentah, idempoten, `SEQ_GAP` (tutup otomatis bila celah terisi), urutan error di atas, `device_auth_failures`.
  - DoD: test dengan `docs/test-vectors/hmac.json` (valid 200, ubah 1 byte 401, config body kosong 200); batch dikirim ulang → semua di `duplicate`, jumlah baris tetap; 51 event 413; event salah skema → `rejected` + tersimpan; seq loncat → `SEQ_GAP`; request ke-61 dalam semenit → 429 + `Retry-After`.
- [ ] **W1.2 Config endpoint** (FR-25, HW-03, HW-06): sesuai keputusan kontrak; ack perintah → 501 `{code: NOT_IMPLEMENTED, ref: HW-03}`.
  - DoD: kartu dinonaktifkan hilang dari config dan `config_version` naik; kartu pedagang SWK lain tidak ikut.
- [ ] **W1.3 Handler domain + poin** (FR-50–52): deposit/drain/telemetry → tabel domain, `level_pct`, poin dari `points_rules` yang berlaku pada `device_ts`, ledger, `POINT_MISMATCH`.
  - DoD: test poin server vs perangkat, ledger, `level_pct` (termasuk clamp 0/100), volume drain.
- [ ] **W1.4 Anomali + prediksi terjadwal** (5.9, FR-41, FR-80 logika): semua aturan tabel 5.9 memakai ambang config; job per jam → `POST {ANALYTICS_URL}/predict/fill` (timeout 10 s) → `predictions`, fallback linear lokal.
  - DoD: satu test per aturan (positif + negatif, `DEVICE_OFFLINE` di luar jam operasional tidak memicu); test fallback dengan `Http::fake` gagal.
- [ ] **W1.5 Rencana angkut + batch** (FR-60, 62, 63, 70, 71): `RoutePlanService` (mesin prediksi ≥ 70% pada waktu angkut, panggil `/routes/optimize`, fallback nearest-neighbor + flag peringatan), pencocokan drain ke `route_stops`, `confirmManualPickup()` → `confirmed_by=manual` + anomali `MANUAL_DRAIN`, `BatchService` (volume = jumlah pickup) + query rantai batch → pickup → mesin/SWK → setoran → kode pedagang.
  - DoD: test fallback, pencocokan drain, konfirmasi manual, volume batch, rantai lengkap.
- [ ] **W1.6 Service & otorisasi untuk UI** (FR-02, 13, 15, 32, 90, 110, 116): `DashboardSummaryService` (opsi `includeSimulated`), `RecommendationService`, view `swk_metrics_weekly`, `MonthlyReportService`, `DeviceKeyService` (buat/rotasi, kembalikan kunci sekali), `CardService` (normalisasi + hash + cegah kartu ganda), Policy per peran + scope SWK operator, log percobaan 403.
  - DoD: test tiap service terhadap data seeder (bandingkan dengan query manual, bahan T-09); collector ke URL admin → 403 tercatat; operator tidak melihat SWK lain.
- [ ] **W1.7 P1 (hanya setelah W1.0–W1.6 terverifikasi):** FR-03 audit log, FR-27 data Log Sync, FR-53 penukaran poin, FR-72 penjualan batch, FR-91 ekspor CSV.

## Worker 2: analitik + simulator, lalu UI
**Path milik:** `analytics/`, `simulator/`; mulai W2.4: `web/app/Livewire`, `web/app/View`, `web/app/Http/Controllers/Auth`, `web/resources/`, `web/routes/web.php`, `web/routes/auth.php`, `web/tests/Feature/Ui`, `web/tests/Feature/Auth`, `web/package.json`, `web/vite.config.js`, `web/tailwind.config.js`, `web/postcss.config.js`.

- [ ] **W2.1 FastAPI prediksi + stub DSS** (PRD 8.1, 8.3)
  - `POST /predict/fill`: pakai titik sesudah drain terakhir (penurunan level > `drain_min_drop_pct`), resample per jam, Holt atas `level_pct` (≥ 24 titik) atau regresi linear (< 24, `method: "linear"`); `rate_l_per_h = laju_pct/100 × capacity_l`; `full_at = null` bila laju ≤ 0 atau melewati `horizon_hours`; bila sudah ≥ 100% → `full_at` = ts terakhir; < 2 titik → `full_at null`, `method: "insufficient"`. `GET /health`. Stub `/dss/*` → 501 `{code, ref}`, file `analytics/app/dss/*.py` dengan `TODO(DSS-xx)`.
  - DoD: pytest: seri naik 10%/hari dari 50% → `full_at` 5 hari ± 2 jam; < 24 titik → `linear`; laju turun → `null`; stub 501. Jalan via `uvicorn app.main:app --port 8102`.
- [ ] **W2.2 Optimasi rute** (PRD 8.2)
  - Default depot `-7.2575, 112.7521`, kapasitas 200 L. CVRP OR-Tools dengan jumlah trip = ceil(total muatan / kapasitas); respons menambah `trips: [[id..]]` dan `unassigned: [id..]` (stop dengan muatan > kapasitas); `order` = gabungan trip.
  - Matriks: OSRM publik `/table/v1/driving/...?annotations=distance`, timeout 5 s; sel `null` diganti haversine × 1,3; `matrix_source`: `osrm` / `haversine` / `mixed`. Baseline = urutan stop seperti dikirim; `saving_pct = 0` bila baseline 0.
  - DoD: pytest solver dengan OSRM di-mock (termasuk gagal → `haversine`, sel null → `mixed`); 48 titik selesai < 10 s dengan matriks mock; test jaringan OSRM nyata ditandai `@pytest.mark.network` (opsional).
- [ ] **W2.3 Simulator** (FR-100–105)
  - CLI sesuai FR-100 + `--keys <csv>`, `--report-dir <dir>`, `--dry-run` (tulis event ke JSONL tanpa HTTP). Baca `docs/data/*`. Per node: model level tangki, antrean lokal, seq, HMAC (sesuai test vector), batch ≤ 50, sync tiap 60 s waktu simulasi + segera setelah setoran.
  - Waktu: jam simulasi maju per tick 5 menit tanpa `sleep`; target 48 node × 14 hari < 15 menit ke server lokal.
  - Klien: hapus antrean hanya untuk `ack`/`duplicate`/`rejected`; error jaringan/429/5xx → kirim ulang batch yang sama dengan backoff; 401/403/404/422 → hentikan node itu dan catat. Offline acak sesuai `--offline-rate`.
  - Fraud: tiap setoran punya peluang `--fraud-rate`; skenario dipilih RNG ber-seed dari 5: setoran berair, setoran berlebihan (outlier), drain palsu (drain tanpa penurunan level), pengambilan liar (telemetri level turun tanpa drain), payload diubah (ditandatangani lalu 1 byte diubah → harus 401, lalu batch asli dikirim ulang agar tidak hilang).
  - Laporan: `report.md` + `manifest.json` di `--report-dir` (jumlah dihasilkan/terkirim/ack/duplikat/ditolak/401, daftar skenario yang disisipkan dengan device + seq). "Anomali terdeteksi" tidak dihitung simulator; planner mencocokkan manifest dengan tabel `anomalies`.
  - DoD: pytest signature = test vector; `--dry-run --seed 42` dua kali → JSONL identik; skenario fraud muncul sesuai seed. Uji integrasi ke API oleh planner setelah W1.1 merge.
- [ ] **W2.4 UI Livewire**
  - **Tahap A (boleh mulai setelah W1.0 merge):** layout + navigasi per peran (menu disembunyikan per peran), peta Leaflet 48 marker (warna dari config, abu-abu bila offline lebih diutamakan dari warna isi) + popup + ringkasan + `wire:poll.30s` + filter "sertakan data simulasi", master data SWK (pilih koordinat di peta)/mesin/pedagang/kartu (input UID manual, TODO HW-05), detail mesin (Chart.js 7 hari, badge sumber, tab Kalibrasi & tombol perintah nonaktif berlabel "Menunggu integrasi perangkat fisik").
  - **Tahap B (setelah W1.5–W1.6 merge):** tampil kunci perangkat sekali, daftar anomali + ubah status & catatan, Rencana Angkut + halaman collector (360 px, tombol Navigasi Google Maps, konfirmasi manual), batch + rantai, laporan bulanan, panel Rekomendasi Hari Ini, Metrik SWK, menu "Rekomendasi Kebijakan" berlabel "Tersedia setelah data pilot terkumpul".
  - DoD: test Livewire per halaman (render, akses peran, scope SWK operator, filter simulasi, ubah status anomali, konfirmasi manual); verifikasi lewat MCP Playwright (Brave headless) di `http://127.0.0.1:8002` setelah `DemoSeeder`: login admin → peta 48 marker → detail mesin; login collector di viewport 360×740 → rencana tampil; console tanpa error di halaman-halaman tersebut (tile OSM yang gagal karena jaringan dicatat, bukan error aplikasi).

## Urutan & sinkron
1. W1.0 ∥ W2.1 → W2.2. Planner merge W1.0 secepatnya dan menyebarkannya ke worktree Worker 2.
2. W1.1–W1.3 ∥ W2.3 → W2.4 Tahap A. Setelah W1.1 + W2.3 merge → planner jalankan simulator ke API (awal T-01/T-02).
3. W1.4–W1.6 ∥ W2.4 Tahap A. Setelah W1.6 merge → W2.4 Tahap B.
4. Planner: T-01–T-07, T-09 di `main` lokal, laporan ke `docs/test-reports/`. T-08 oleh Ferizal.
5. W1.7 (P1) hanya bila P0 selesai; aturan PRD: Selasa 22 malam P0 belum selesai → P1 dibekukan.

## Di luar worker
Firmware Wokwi (Ferizal), data survei asli (Rafly), review hasil oleh anggota tim, push ke GitHub (hanya atas instruksi user).
