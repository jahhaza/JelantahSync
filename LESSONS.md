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
