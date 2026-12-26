#!/usr/bin/env bash
# Reset data demo publik + set kata sandi demo.
# Dijalankan cron 03.30 WIB dan boleh dijalankan manual:
#   cd /srv/jelantahsync && tools/demo/reset_publik.sh
#
# Menghapus SELURUH isi database demo (termasuk sesi login dan perubahan
# pengunjung), mengisi 7 hari simulasi, lalu menyetel ulang sandi demo.
set -euo pipefail

APP="${APP_DIR:-/srv/jelantahsync}"
DB_NAME="${DB_NAME:-jelantahsync}"
DEMO_PASS="${DEMO_PASS:-DemoJelantah2026}"

cd "$APP"

db_sekarang=$(sed -n 's/^DB_DATABASE=//p' web/.env | head -1)
if [ "$db_sekarang" != "$DB_NAME" ]; then
    echo "Dibatalkan: web/.env memakai database '$db_sekarang', bukan '$DB_NAME'." >&2
    exit 1
fi

# isi_ulang.py menyalakan server web sendiri di 8013 dan memakai analitik 8100.
# PostgreSQL diasumsikan hidup (systemd). Analitik harus hidup; kalau tidak,
# skrip itu mencoba path venv Windows dan gagal.
if ! curl -fsS --max-time 5 http://127.0.0.1:8100/health >/dev/null; then
    echo "Dibatalkan: layanan analitik 8100 tidak menjawab (systemctl start jelantah-analitik)." >&2
    exit 1
fi
if ! pg_isready -h 127.0.0.1 -q; then
    echo "Dibatalkan: PostgreSQL 127.0.0.1:5432 tidak siap." >&2
    exit 1
fi

echo "[$(date '+%F %T %Z')] Mulai reset data demo."
simulator/.venv/bin/python tools/demo/isi_ulang.py --hapus-isi "$DB_NAME"

cd web
DEMO_PASS="$DEMO_PASS" php artisan tinker --execute='
$p = getenv("DEMO_PASS");
foreach (["admin", "operator", "collector"] as $r) {
    App\Models\User::where("email", $r."@jelantahsync.test")->firstOrFail()->update(["password" => $p]);
}
echo "Kata sandi demo diset.\n";'

echo "[$(date '+%F %T %Z')] Selesai. Mesin akan terbaca offline setelah ±6 jam tanpa jaga_online."
