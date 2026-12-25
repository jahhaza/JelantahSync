# Skrip uji penerimaan T-01 s.d. T-09

Hasil terakhir: `docs/test-reports/2026-12-25-uji-pengambilan-liar.md`.

## Persiapan
1. Siapkan database bersih, lalu ekspor kunci perangkat ke luar repo:
   ```
   cd web
   php artisan migrate:fresh --seed
   php artisan db:seed --class=DemoSeeder
   php artisan devices:export-keys --output=<folder-di-luar-repo>/keys.csv
   ```
2. Siapkan server mirip produksi: `APP_DEBUG=false`, lalu `php artisan config:cache route:cache view:cache`. Jalankan server **dari folder `web/public`**:
   ```
   php -d zend_extension=opcache -d opcache.enable_cli=1 -S 127.0.0.1:8001 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
   ```
3. Jalankan analitik di port yang sama dengan `ANALYTICS_URL` di `web/.env`:
   ```
   cd analytics
   python -m uvicorn app.main:app --port 8101
   ```
4. Jalankan skrip Python dengan venv simulator, karena butuh `httpx`. Atur variabel lingkungan berikut sesuai mesin:
   - `PYTHONUTF8=1` (wajib di Windows)
   - `JS_PSQL` (path `psql`)
   - `JS_DB`
   - `JS_BASE_URL` (default `http://127.0.0.1:8001`)
   - `JS_ANALYTICS_URL` (default `http://127.0.0.1:8101`)
   - `JS_PHP` dan `JS_WEB_DIR` (khusus T-09)

## Urutan
| Uji | Perintah |
|---|---|
| T-01 | `python simulator/run.py --nodes 48 --days 14 --seed 42 --offline-rate 0.2 --fraud-rate 0.05 --base-url http://127.0.0.1:8001 --keys <keys.csv> --report-dir <folder>` |
| T-03 (awal) | `python t03_fraud.py --pasang` **sebelum T-01**, hanya di database uji. Untuk uji tanpa kecurangan, ulangi T-01 dan T-03 di database uji lain dengan `--fraud-rate 0`. |
| T-03 | `python t03_fraud.py <folder>/manifest.json` |
| T-02 | `python t02_integrity.py <keys.csv>` |
| T-04 | `python t04_routes.py`, atau tanpa server dengan lokasi lain: `python t04_lokasi.py <events.jsonl> <lokasi.csv>` (venv analytics) |
| T-05 | `python t05_prediction.py` |
| T-06 | MCP Playwright: `browser_run_code_unsafe` dengan `filename=tools/acceptance/t06_access.js` |
| T-07 | `python t07_ingest.py <keys.csv>` dan MCP Playwright dengan `filename=tools/acceptance/t07_map.js` |
| T-09 | `python t09_dss.py` |

T-02 sampai T-09 memakai data hasil T-01, jadi T-01 harus dijalankan lebih dulu. T-02 dijalankan sesudah T-03, karena 200 payload palsunya memunculkan `AUTH_FAIL` di hampir semua mesin. T-08 (Wokwi) dijalankan manual dengan perangkat atau simulasi Wokwi.
