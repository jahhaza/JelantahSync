# IMPLEMENTATION-PLAN: MVP JelantahSync (2 worker paralel)

Acuan: `docs/PRD_JelantahSync.md` (FR, kontrak, model data), `docs/superpowers/specs/2026-12-17-jelantahsync-mvp-design.md` (keputusan desain), `docs/device-api-v1.yaml` + `docs/test-vectors/hmac.json` (kontrak perangkat, BEKU), `docs/data/swk.csv` + `survey_params.json` (data ASUMSI).

Stack aktual: **Laravel 13 + Livewire 4 + Breeze (Pest)**, PHP 8.4.28 (portabel user-space WSL; Laravel 13 mendukung ^8.3), PostgreSQL 17.12 + PostGIS 3.5.2 (portabel user-space WSL, `127.0.0.1:5432`, user `postgres`, auth trust, start dengan `pgstart`), Python 3.13 (WSL, venv via `uv`) untuk `analytics/` dan `simulator/`.

Hanya planner yang mengubah file ini dan mencentang `[x]` setelah DoD terverifikasi di `main` lokal. Revisi 1 (17 Des): memasukkan kritik kedua worker. Revisi 2 (18 Des): kontrak `/predict/fill`, horizon 168 jam, flag CLI simulator, kepemilikan `docs/test-reports/`, dev server per worktree, Breeze sudah ter-scaffold, alur CSV kunci. Revisi 3 (18 Des): jawaban 27 poin kritik Worker 1 (auth/adapter, idempotensi, anomali, poin, view, koordinat, config_version, index, `withoutVite`, dll). Revisi 4 (18 Des): `trips` = `[{id, stops}]`, filter sesudah drain dilakukan W1.4 (analytics hanya resample), stub DSS terpusat di `analytics/app/dss.py` + `TODO(DSS-xx)` + test skip, solver limit 3 s.

## Aturan bersama
- **Bahasa:** semua balasan, komentar, dan teks UI dalam Bahasa Indonesia (nama variabel/kode boleh Inggris).
- Worker bekerja **hanya** di worktree miliknya dan **hanya** di path miliknya (lihat blok). Butuh ubah file milik orang lain → tulis permintaan di blok STATUS sendiri, jangan ubah.
- Commit lokal di branch sendiri boleh, kecil dan sering. **Jangan push.**
- Status: tulis hanya di blok sendiri di `/mnt/d/github-repo/JelantahSync/.ai/STATUS.md` (path bersama, file ini tidak di-commit).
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
| venv | `simulator/.venv` (tidak butuh analytics) | `analytics/.venv`, `simulator/.venv` sudah terpasang |
| Tool di PATH (`~/.local/bin`) | `php` (8.4.28 native WSL, ext pgsql/zip/intl/gd aktif), `composer` (2.11.4), `psql`, `pgstart`, `uv`, `node` v24, `npm` | sama |
| File kunci perangkat | — (yang membuat) | `C:/Users/asus/Downloads/jelantahsync-keys/w2.csv` (di luar repo) |

Catatan lingkungan WSL Debian 13 (tanpa sudo, tanpa Docker, tanpa Laragon runtime):
- PostgreSQL portabel di `~/.local/pgroot` (data `~/.local/pgdata`), PostGIS 3.5.2. Jalankan `pgstart` bila belum hidup, cek `pg_isready -h 127.0.0.1 -p 5432`.
- PHP portabel di `~/.local/phproot` via wrapper `~/.local/bin/php` (8.4.28); `composer` wrapper memakai `composer.phar` di `~/.local/bin/composer.phar`. Jangan pakai `php.exe` Windows untuk worktree di `~` (UNC path lambat/hang).
- Semua binary Windows (Laragon, Brave, dsb.) tetap bisa dipanggil dari WSL bila perlu.
- venv Python dibuat dengan `~/.local/bin/uv venv -p 3.13 <dir>/.venv` lalu `uv pip install -p <dir>/.venv/bin/python -r <dir>/requirements.txt`.
- Semua DB sudah ada; extension `postgis` dibuat migrasi (wajib `CREATE EXTENSION IF NOT EXISTS postgis`). `spatial_ref_sys` jangan ikut di-drop (`config/database.php` pgsql `dont_drop`).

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
- **Kontrak `/predict/fill` (dibekukan, PRD 8.1):** request `{machines:[{id, capacity_l, series:[{ts, level_pct}]}], horizon_hours}`; W1 mengirim maksimal 14 hari terakhir (≤336 titik per mesin, resample 1 jam, hanya titik sesudah drain terakhir), `horizon_hours` default **168** (contoh 72 di PRD hanya contoh). Respons `{predictions:[{id, full_at, rate_l_per_h, n_points, method}]}` dengan `method` ∈ `holt` / `linear` / `insufficient`. `full_at` = `null` bila laju ≤ 0, melewati `horizon_hours`, atau < 2 titik (`insufficient`).
- **Breeze/auth sudah ter-scaffold** (`routes/auth.php`, `app/Livewire/Forms/LoginForm.php`, `resources/views/livewire/pages/auth/*`). W1 tidak perlu `breeze:install`; cukup migrasi `users.role`, policy, dan seeder akun demo.
- **Laporan uji resmi** di `docs/test-reports/` milik planner (T-01–T-09). Worker hanya menulis `report.md` + `manifest.json` ke `--report-dir` di worktree (default `simulator/reports/`, tidak di-commit) dan tidak menyentuh `docs/`.
- **Dev server saat verifikasi UI:** W2 menyalakan `php artisan serve --host=127.0.0.1 --port=8002` di worktree W2 (W1 port 8001); Playwright/DevTools hanya menembak port worktree sendiri.
- **CSV kunci simulator:** setelah W1.0 merge, planner menjalankan `php artisan devices:export-keys --output=C:/Users/asus/Downloads/jelantahsync-keys/w2.csv`; W2.3 memakai file itu (bukan membuat sendiri).

## Keputusan kontrak Revisi 3 (jawaban kritik Worker 1)
- **Nama tabel:** pakai nama PRD (tunggal): `swk` (model `Swk`), `devices`, `vendors`, `cards`, `users`, `points_rules`, dst. `swk` tambah kolom nullable `data_source` (isi kolom CSV `data_source`, jangan dibuang).
- **Auth & adapter:** middleware `AuthenticateDevice` melakukan urutan cek; adapter `EspNodeAdapter::authenticate(Request)` memverifikasi HMAC atas raw body (PRD 6.1), middleware memanggilnya agar kontrak adapter tetap. `X-Protocol` wajib ada dan harus = `devices.protocol`; hilang/beda → 401 `INVALID_SIGNATURE` (tercatat di `device_auth_failures`).
- **Urutan cek sync/config:** device tidak dikenal 404 `UNKNOWN_DEVICE` → `X-Device-Id` ≠ path / signature / `X-Protocol` salah 401 `INVALID_SIGNATURE` → device nonaktif 403 `DEVICE_DISABLED` → body bukan JSON / tanpa `events` array 422 `INVALID_PAYLOAD` → >50 event 413 `BATCH_TOO_LARGE` → rate limit 60 req/menit per device (sliding, semua endpoint device setelah auth; 429 + `Retry-After`) → proses event (event skema salah → `rejected` `INVALID_EVENT`, tetap disimpan).
- **`device_events`:** tambah kolom `ingest_status` (`accepted`/`rejected`). Idempotensi: `INSERT ... ON CONFLICT (device_id, seq) DO NOTHING RETURNING seq` (atau tangkap SQLSTATE 23505); yang konflik → `duplicate`. `source`/`is_simulated` diisi adapter; `is_simulated = source !== 'physical'` (simulator & wokwi true).
- **`device_auth_failures`:** kolom `id, device_id (nullable FK), device_code, reason (BAD_SIGNATURE|DEVICE_ID_MISMATCH|PROTOCOL_MISMATCH|DEVICE_MISMATCH), ip, created_at`. Hanya 401 pada device yang ada yang dihitung untuk `AUTH_FAIL`; 404 tidak dicatat.
- **Sync update devices:** setiap sync sukses memperbarui `last_seen_at=now()`, `last_ip`, `firmware_version=fw`, `rssi_last` (dari telemetry terakhir di batch), tambah kolom `last_queue_len` (nullable int, isi `queue_len`). FR-27 membaca kolom ini + hitungan `device_events`/`device_auth_failures`.
- **`SEQ_GAP`:** event pertama (mis. seq 1024) bukan celah; celah hanya bila `seq > max(seq) + 1`, simpan interval `{from,to}` di detail, satu anomali per device+interval (dedupe); bila semua seq celah terisi, tutup otomatis (`status=selesai`, catatan otomatis). Datang terlambat di bawah max tanpa duplikat bukan gap.
- **`AUTH_FAIL`:** sliding window 60 menit per device, dievaluasi saat insert kegagalan (bukan job per jam); ≥ `auth_fail_per_hour` → satu anomali terbuka per device (update detail bila berulang).
- **Poin:** `points = (int) round(per_kg * weight_g / 1000)` hanya untuk setoran `accepted`; `device_points` mentah; beda persis (tanpa toleransi) → `POINT_MISMATCH` (poin server otoritatif).
- **`points_rules`:** interval `[valid_from, valid_to)`, `valid_to null` = terbuka, UTC; lookup berdasarkan `device_ts`; validasi tidak overlap di service/CRUD. Seed 10/kg.
- **Drain:** `level_pct` clamp 0–100; `volume_l = max(0, pct_before − pct_after)/100 × tank_capacity_l` (selisih negatif → 0).
- **`DEVICE_OFFLINE`:** pakai `devices.last_seen_at` (waktu server, bukan `device_ts`, agar simulator dipercepat tidak salah offline); hanya dihitung dalam `open_hours` SWK (WIB; parser `HH:MM-HH:MM`, dukung rentang lewat tengah malam); satu anomali terbuka per device; job per jam.
- **`MANUAL_DRAIN`:** P0 (FR-63 P0); konfirmasi manual → `confirmed_by=manual` + anomali `MANUAL_DRAIN` severity rendah.
- **Rantai batch "setoran":** setoran `accepted` pada device yang sama dengan `device_ts` di antara drain sebelumnya (eksklusif) dan drain ini (inklusif); bila tidak ada drain sebelumnya, ambil 30 hari terakhir.
- **Depot & kendaraan:** tambah di `config/jelantahsync.php`: `routes.depot.lat=-7.2575`, `routes.depot.lng=112.7521`, `routes.vehicle_capacity_l=200`, `routes.pickup_threshold_pct=70`. `load_l` stop = `level_pct` prediksi pada waktu angkut (fallback `level_pct` telemetry terakhir) / 100 × `tank_capacity_l`; `full_at null` → UI tampil "Belum dapat diprediksi" (tidak masuk daftar penuh 24 jam).
- **View `swk_metrics_weekly`:** dibuat di migrasi W1.0 (bukan W1.6) agar W2 bisa langsung memakai; minggu `date_trunc('week', device_ts AT TIME ZONE 'Asia/Jakarta')`; definisi kolom PRD; `CREATE OR REPLACE VIEW` up / `DROP VIEW` down; `spatial_ref_sys` di `dont_drop`.
- **Koordinat untuk Leaflet:** model `Swk`/`Device` menyediakan accessor `lat`/`lng` via query `ST_Y(location::geometry)` / `ST_X(...)` (atau scope helper); W2 tidak parsing WKT manual.
- **Users/role:** migrasi `users` tambah `role` (default `operator`, enum admin/operator/collector); pivot `user_swk(user_id, swk_id)`; policy per peran + scope SWK operator.
- **`config_version`:** shortcut: setiap create/update/delete `cards` atau `points_rules` menaikkan `config_version` **semua device aktif** (`// shortcut: naikkan semua device, sampai daftar kartu besar (HW-06)`); perubahan ambang di file config tidak runtime. Observer model.
- **`devices:export-keys`:** tolak di production kecuali `--force`; tulis file mode 0600; header `device_code,secret`; non-production `JS-SWK-001` = `test-secret-JS-SWK-001`, lainnya acak tersimpan terenkripsi.
- **Audit 403:** FR-03 P1, tapi W1.6 wajib insert minimal ke `audit_logs` untuk percobaan akses 403 (DoD T-06); UI audit penuh tetap P1 (W1.7).
- **FR-90 liter terjual:** ambil dari `sales` bila ada; bila kosong tampil 0 dengan label "Belum ada penjualan" (FR-72 P1).
- **Index minimum:** `device_events(device_id, device_ts)`, `telemetry(device_id, device_ts)`, `predictions(device_id, created_at)`, `anomalies(status, code, device_id)`, `deposits(device_id, device_ts)`, `deposits(vendor_id, device_ts)`, `devices(swk_id)`, `cards(uid)`, `cards(uid_hash)`.
- **`routes/api.php`:** W1 membuat + mendaftarkan `api:` di `bootstrap/app.php` (path milik W1), prefix `/api/v1`.
- **Baseline test merah:** `public/build` sudah di-build di tiap worktree; W1 tetap menambah `$this->withoutVite()` di `web/tests/TestCase.php` agar test tak bergantung aset. W2 jalankan `npm run build` sebelum verifikasi browser (`php artisan serve --port=8002`).
- **`DemoSeeder`:** insert anomali eksplisit (job tidak jalan saat seed) + data pendukung peta/predictions.

---

## Worker 1: Laravel backend
**Path milik:** `web/app/Models`, `web/app/Domain`, `web/app/Services`, `web/app/Policies`, `web/app/Http/Controllers/Api`, `web/app/Http/Middleware`, `web/app/Http/Requests/Api`, `web/app/Jobs`, `web/app/Console`, `web/app/Providers`, `web/bootstrap/app.php`, `web/routes/api.php`, `web/routes/console.php`, `web/database/`, `web/config/`, `web/composer.json`, `web/phpunit.xml`, `web/tests/Pest.php`, `web/tests/TestCase.php`, `web/tests/Feature/Api`, `web/tests/Unit`.

- [x] **W1.0 Skema + model + seeder** (PRIORITAS: Worker 2 bergantung; commit begitu hijau dan lapor di STATUS)
  - Migrasi semua tabel PRD Bagian 9 + kolom HW 6.3 + `points_rules`, `candidate_sites`, `recommendations`, view `swk_metrics_weekly`, `geography(Point,4326)` via `DB::statement`, `unique(device_id, seq)`, pivot `user_swk`, `users.role` (admin/operator/collector), kolom/decision Revisi 3 (`ingest_status`, `last_queue_len`, `swk.data_source`, index).
  - Model + relasi; `devices.secret_encrypted` cast `encrypted`. `config/jelantahsync.php` dengan semua ambang di atas. Daftarkan `routes/api.php` di `bootstrap/app.php`. `tests/Pest.php`: `RefreshDatabase` untuk `Feature` dan `Unit` (termasuk `Feature/Ui` milik Worker 2).
  - `DatabaseSeeder`: 48 SWK dari `docs/data/swk.csv`, 1 device per SWK (`JS-SWK-001`.., source `simulator`, protocol `esp-node-v1`), akun demo, `points_rules` 10/kg, 1 offtaker, pedagang + kartu contoh per SWK.
  - `DemoSeeder` (dipanggil terpisah, untuk UI/Playwright): telemetri & setoran 7 hari, 1 rencana angkut + stop, pickup, 1 batch, beberapa anomali terbuka, 1 device offline.
  - Perintah `devices:export-keys`.
  - DoD: `php artisan migrate:fresh --seed` dan `db:seed --class=DemoSeeder` sukses di Postgres; `php artisan test` hijau; test: unique `(device_id, seq)`, kolom geography terisi, export-keys menulis 48 baris.
- [x] **W1.1 Device API sync** (FR-20–24, 26)
  - Endpoint + `DeviceAdapter`/`EspNodeAdapter`, stub `VendorRvmAdapter` [HW-07] & `MqttBridgeAdapter` [HW-10] (test skipped), `device_events` mentah, idempoten, `SEQ_GAP` (tutup otomatis bila celah terisi), urutan error di atas, `device_auth_failures`.
  - DoD: test dengan `docs/test-vectors/hmac.json` (valid 200, ubah 1 byte 401, config body kosong 200); batch dikirim ulang → semua di `duplicate`, jumlah baris tetap; 51 event 413; event salah skema → `rejected` + tersimpan; seq loncat → `SEQ_GAP`; request ke-61 dalam semenit → 429 + `Retry-After`.
- [x] **W1.2 Config endpoint** (FR-25, HW-03, HW-06): sesuai keputusan kontrak; ack perintah → 501 `{code: NOT_IMPLEMENTED, ref: HW-03}`.
  - DoD: kartu dinonaktifkan hilang dari config dan `config_version` naik; kartu pedagang SWK lain tidak ikut.
- [x] **W1.3 Handler domain + poin** (FR-50–52): deposit/drain/telemetry → tabel domain, `level_pct`, poin dari `points_rules` yang berlaku pada `device_ts`, ledger, `POINT_MISMATCH`.
  - DoD: test poin server vs perangkat, ledger, `level_pct` (termasuk clamp 0/100), volume drain.
- [x] **W1.4 Anomali + prediksi terjadwal** (5.9, FR-41, FR-80 logika): semua aturan tabel 5.9 memakai ambang config; job per jam → `POST {ANALYTICS_URL}/predict/fill` (timeout 10 s) → `predictions`, fallback linear lokal.
  - DoD: satu test per aturan (positif + negatif, `DEVICE_OFFLINE` di luar jam operasional tidak memicu); test fallback dengan `Http::fake` gagal.
- [x] **W1.5 Rencana angkut + batch** (FR-60, 62, 63, 70, 71): `RoutePlanService` (mesin prediksi ≥ 70% pada waktu angkut, panggil `/routes/optimize`, fallback nearest-neighbor + flag peringatan), pencocokan drain ke `route_stops`, `confirmManualPickup()` → `confirmed_by=manual` + anomali `MANUAL_DRAIN`, `BatchService` (volume = jumlah pickup) + query rantai batch → pickup → mesin/SWK → setoran → kode pedagang.
  - DoD: test fallback, pencocokan drain, konfirmasi manual, volume batch, rantai lengkap.
- [x] **W1.6 Service & otorisasi untuk UI** (FR-02, 13, 15, 32, 90, 110, 116): `DashboardSummaryService` (opsi `includeSimulated`), `RecommendationService`, view `swk_metrics_weekly`, `MonthlyReportService`, `DeviceKeyService` (buat/rotasi, kembalikan kunci sekali), `CardService` (normalisasi + hash + cegah kartu ganda), Policy per peran + scope SWK operator, log percobaan 403.
  - DoD: test tiap service terhadap data seeder (bandingkan dengan query manual, bahan T-09); collector ke URL admin → 403 tercatat; operator tidak melihat SWK lain.
- [x] **W1.7 P1 (hanya setelah W1.0–W1.6 terverifikasi):** FR-03 audit log, FR-27 data Log Sync, FR-53 penukaran poin, FR-72 penjualan batch, FR-91 ekspor CSV.

## Worker 2: analitik + simulator, lalu UI
**Path milik:** `analytics/`, `simulator/`; mulai W2.4: `web/app/Livewire`, `web/app/View`, `web/app/Http/Controllers/Auth`, `web/resources/`, `web/routes/web.php`, `web/routes/auth.php`, `web/tests/Feature/Ui`, `web/tests/Feature/Auth`, `web/package.json`, `web/vite.config.js`, `web/tailwind.config.js`, `web/postcss.config.js`.

- [x] **W2.1 FastAPI prediksi + stub DSS** (PRD 8.1, 8.3)
  - `POST /predict/fill`: menerima series yang sudah difilter W1.4 (titik sesudah drain terakhir; analytics tidak memfilter drain), resample per jam, Holt atas `level_pct` (≥ 24 titik) atau regresi linear (< 24, `method: "linear"`); `rate_l_per_h = laju_pct/100 × capacity_l`; `full_at = null` bila laju ≤ 0 atau melewati `horizon_hours`; bila sudah ≥ 100% → `full_at` = ts terakhir; < 2 titik → `full_at null`, `method: "insufficient"`. `GET /health`. Stub `/dss/*` → 501 `{code, ref}`, file `analytics/app/dss.py` dengan komentar `TODO(DSS-xx)` + test skip `DSS-xx: menunggu data pilot`.
  - DoD: pytest: seri naik 10%/hari dari 50% dengan `horizon_hours=168` → `full_at` 5 hari ± 2 jam; < 24 titik → `linear`; laju turun → `null`; < 2 titik → `insufficient` + `full_at null`; stub 501. Jalan via `uvicorn app.main:app --port 8102`.
- [x] **W2.2 Optimasi rute** (PRD 8.2)
  - Default depot `-7.2575, 112.7521`, kapasitas 200 L. CVRP OR-Tools dengan jumlah trip = ceil(total muatan / kapasitas); respons menambah `trips: [{id, stops: [id..]}]` dan `unassigned: [id..]` (stop dengan muatan > kapasitas); `order` = gabungan trip. Batas waktu solver 3 s.
  - Matriks: OSRM publik `/table/v1/driving/...?annotations=distance`, timeout 5 s; sel `null` diganti haversine × 1,3; `matrix_source`: `osrm` / `haversine` / `mixed`. Baseline = urutan stop seperti dikirim; `saving_pct = 0` bila baseline 0.
  - DoD: pytest solver dengan OSRM di-mock (termasuk gagal → `haversine`, sel null → `mixed`); 48 titik selesai < 10 s dengan matriks mock; test jaringan OSRM nyata ditandai `@pytest.mark.network` (opsional).
- [x] **W2.3 Simulator** (FR-100–105)
  - CLI sesuai FR-100: `--nodes`, `--days`, `--offline-rate`, `--fraud-rate`, `--base-url`, `--seed`, plus `--keys <csv>`, `--report-dir <dir>`, `--dry-run` (tulis event ke JSONL tanpa HTTP). Baca `docs/data/*`. Per node: model level tangki, antrean lokal, seq, HMAC (sesuai test vector), batch ≤ 50, sync tiap 60 s waktu simulasi + segera setelah setoran.
  - Waktu: jam simulasi maju per tick 5 menit tanpa `sleep`; target 48 node × 14 hari < 15 menit ke server lokal.
  - Klien: hapus antrean hanya untuk `ack`/`duplicate`/`rejected`; error jaringan/429/5xx → kirim ulang batch yang sama dengan backoff; 401/403/404/422 → hentikan node itu dan catat. Offline acak sesuai `--offline-rate`.
  - Fraud: tiap setoran punya peluang `--fraud-rate`; skenario dipilih RNG ber-seed dari 5: setoran berair, setoran berlebihan (outlier), drain palsu (drain tanpa penurunan level), pengambilan liar (telemetri level turun tanpa drain), payload diubah (ditandatangani lalu 1 byte diubah → harus 401, lalu batch asli dikirim ulang agar tidak hilang).
  - Laporan: `report.md` + `manifest.json` di `--report-dir` (jumlah dihasilkan/terkirim/ack/duplikat/ditolak/401, daftar skenario yang disisipkan dengan device + seq). "Anomali terdeteksi" tidak dihitung simulator; planner mencocokkan manifest dengan tabel `anomalies`.
  - DoD: pytest signature = test vector; `--dry-run --seed 42` dua kali → JSONL identik; skenario fraud muncul sesuai seed. `report.md` + `manifest.json` ditulis ke `--report-dir` (bukan `docs/`). Uji integrasi ke API oleh planner setelah W1.1 merge + CSV kunci tersedia.
- [x] **W2.4 UI Livewire**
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
