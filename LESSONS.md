# LESSONS.md

## 2026-12-17: Git Bash rewrites `/c` in arguments
- **What happened:** `claude mcp add ... -- cmd /c npx ...` run from Git Bash stored `"C:/"` instead of `"/c"` in `.mcp.json`, because Git Bash converts POSIX-looking arguments to Windows paths.
- **Prevention:** in Git Bash write `cmd //c ...`, or set `MSYS_NO_PATHCONV=1`, or run the command from PowerShell. Check the written config after any `add` command.

## 2026-12-17: Setup Tahap 0
- **Laravel 11 diblokir Composer** (EOL, puluhan security advisory). Tim memilih Laravel 13 + Livewire 4. Jangan mematikan `policy.advisories`.
- **`breeze:install` memanggil `composer`**, bukan `composer.phar`: `C:\laragon\bin\composer` harus ada di PATH.
- **`phpunit.xml` bawaan memaksa sqlite `:memory:`**, sehingga test lolos tanpa PostGIS. Baris itu dihapus; DB test diambil dari `web/.env.testing` per worktree.
- **PostgreSQL portabel bukan service Windows.** Setelah restart laptop, jalankan: `C:\Users\asus\pgsql\bin\pg_ctl.exe -D C:\Users\asus\pgsql\data -l C:\Users\asus\pgsql\pg.log start`.
- **venv Python tidak bisa disalin** antar folder (path absolut di `Scripts/`); buat ulang per worktree.

## 2026-12-18: Lingkungan baru WSL Debian 13 (tanpa sudo/Docker)
- **Jangan pakai `php.exe` Laragon untuk worktree di ext4 `~`**: WSL memetakan cwd ke `\\wsl.localhost\...` dan `php artisan` hang >3 menit. `php.exe` hanya cepat untuk path di `/mnt/d` (drive Windows). Solusi: PHP 8.4.28 portabel di `~/.local/phproot`, wrapper `~/.local/bin/php` (PHPRC `~/.local/php/php.ini`, `LD_LIBRARY_PATH`).
- **Tanpa sudo**: paket Debian diambil dengan `apt-get download`, diekstrak `dpkg-deb -x` ke `~/.local/pgroot` / `~/.local/phproot`. PostGIS perlu symlink manual control file: `postgis.control -> postgis-3.control` (dan raster/sfcgal/topology/tiger/address_standardizer).
- **PostgreSQL portabel**: `~/.local/pgdata` (user `postgres`, trust, port 5432, socket `/tmp`), start dengan `pgstart`. Setelah WSL restart, jalankan `pgstart` sebelum test.
- **venv tidak bisa disalin**; buat ulang per worktree dengan `uv venv -p 3.13` (Python 3.13 sistem tidak punya `ensurepip`).
- **Jangan `pkill -f <path worktree>` dari shell yang command line-nya memuat path itu** — shell ikut terbunuh (SIGTERM). Matikan PID spesifik.
- **Copy `vendor`/`node_modules` dari `/mnt/d` ke `~` sangat lambat** (ribuan file kecil lewat drvfs). Lebih cepat `composer install` / `npm ci` langsung di worktree.

## 2026-12-23: PostGIS diam-diam memakai DLL dari Git Bash
- **What happened:** `postgis-3.dll` butuh `libbrotlidec.dll`, `libbrotlicommon.dll`, dan `libnghttp2-14.dll` yang tidak ada di `C:\Users\asus\pgsql\bin`. Selama PostgreSQL dijalankan dari Git Bash, DLL itu terbaca dari `/mingw64/bin` Git. Dijalankan dari PowerShell, semua migrasi gagal: `could not load library postgis-3.dll`.
- **Fix:** ketiga DLL disalin dari `C:\Program Files\Git\mingw64\bin` ke `C:\Users\asus\pgsql\bin`.
- **Prevention:** cek dengan `ldd C:/Users/asus/pgsql/lib/postgis-3.dll | grep mingw64` (Git Bash); hasilnya harus kosong. Jangan jalankan PostgreSQL sebagai background task Claude Code: task itu bisa dihentikan saat memori menipis dan server ikut mati (perlu crash recovery).

## 2026-12-26: Firmware lolos kompilasi lokal, gagal di Wokwi
- **mbedTLS:** Wokwi memakai versi baru tanpa `mbedtls_md_hmac`. HMAC disusun dari SHA-256 dan dicek dengan vektor uji saat boot.
- **Partisi:** Wokwi tidak punya partisi `spiffs`, jadi LittleFS gagal. Sertakan `partitions.csv` di proyek.
- **HTTPS dari Wokwi gagal** (`-1`, TLS `0x0050`): Cloudflare memutus handshake setelah 15 detik, sedangkan simulasi berjalan 25-60% kecepatan asli. Wokwi memakai `http://`, alat fisik tetap `https://`.
- **PlatformIO di Windows:** `CreateProcess: No such file or directory` berarti path folder intinya terlalu panjang. Setel `PLATFORMIO_CORE_DIR` ke path pendek.
- **Pencegahan:** setelah mengubah sketch, jalankan di wokwi.com, jangan hanya `pio run`.

## 2026-12-26: Densitas tepat di ambang ditolak alat
- **Akar masalah:** ArduinoJson membaca `0.94` sebagai float 0,93999, sehingga minyak dengan densitas 0,940 dianggap di atas ambang.
- **Pencegahan:** bulatkan ambang dan hasil ukur ke 3 desimal sebelum dibandingkan (`threeDecimals()` di `logic.h`), dan selalu uji nilai tepat di ambang.

## 2026-12-26: Kapasitas tangki diubah, hasil uji ikut berubah
- **Kapasitas memengaruhi hampir semua angka uji:** dari 40 L ke 60 L, penghematan rute turun dari sekitar 43% ke 15% karena mesin lebih jarang penuh dan tiap rencana hanya 2-9 titik.
- **Volume CAD:** jangan menghitung dari ukuran luar yang masih memuat leher dan sambungan. Ukur badan tangkinya saja.
- **Pencegahan:** setelah mengubah kapasitas atau tinggi tangki, ulangi T-01 sampai T-05 sebelum memakai angkanya.

## 2026-12-26: Tes web paralel saling merusak cache tampilan
- **Akar masalah:** beberapa proses Pest menulis ke `storage/framework/views` yang sama.
- **Pencegahan:** beri `VIEW_COMPILED_PATH` berbeda untuk tiap proses.
