"""Isi ulang data demo: 7 hari simulasi yang berakhir sekarang, supaya mesin terbaca online selama 6 jam ke depan.

MENGHAPUS seluruh isi database demo, termasuk rencana angkut dan hasil tinjauan anomali. Jalankan dengan venv simulator:

  simulator\\.venv\\Scripts\\python.exe tools\\demo\\isi_ulang.py --hapus-isi jelantahsync_ui

Nama database harus sama dengan DB_DATABASE di web/.env. PostgreSQL, server web, dan analitik dinyalakan sendiri bila perlu;
server web dan analitik yang dinyalakan skrip ini dimatikan lagi di akhir. Lama: sekitar 8 menit.
PHP diambil dari PATH; pakai JS_PHP untuk PHP lain. Kata sandi akun demo kembali ke bawaan.
"""

import argparse
import json
import os
import re
import shutil
import socket
import subprocess
import sys
import tempfile
import time
from datetime import datetime, timedelta, timezone
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
WEB = ROOT / "web"
sys.path.insert(0, str(ROOT / "simulator"))
import model  # noqa: E402
import run  # noqa: E402

PORT_WEB = 8013
PHP = os.environ.get("JS_PHP") or shutil.which("php") or "php"
PG_CTL = Path(os.environ.get("JS_PG_DIR", Path.home() / "pgsql")) / "bin" / "pg_ctl.exe"
DIAM = {"stdout": subprocess.DEVNULL, "stderr": subprocess.DEVNULL, "stdin": subprocess.DEVNULL}


def menyala(port: int) -> bool:
    with socket.socket() as s:
        s.settimeout(1)
        return s.connect_ex(("127.0.0.1", port)) == 0


def tunggu(port: int, nama: str) -> None:
    for _ in range(60):
        if menyala(port):
            return
        time.sleep(0.5)
    raise SystemExit(f"{nama} tidak menyala di port {port}.")


def artisan(*perintah: str) -> str:
    p = subprocess.run([PHP, "artisan", *perintah], cwd=WEB, capture_output=True, text=True, encoding="utf-8")
    if p.returncode:
        raise SystemExit(f"artisan {perintah[0]} gagal:\n{p.stdout}{p.stderr}")
    return p.stdout.strip()


def main() -> None:
    a = argparse.ArgumentParser(description="Isi ulang data demo lewat simulator.")
    a.add_argument("--hapus-isi", required=True, metavar="DATABASE", help="nama database demo yang boleh dikosongkan")
    a.add_argument("--rencana", type=int, default=2, help="jumlah rencana angkut hari ini yang dibuat di akhir")
    args = a.parse_args()

    env = (WEB / ".env").read_text(encoding="utf-8")
    db = re.search(r"^DB_DATABASE=(\S+)", env, re.M).group(1)
    if db != args.hapus_isi:
        raise SystemExit(f"Dibatalkan: web/.env memakai database '{db}', bukan '{args.hapus_isi}'.")
    os.environ["DB_DATABASE"] = db
    port_analitik = int(re.search(r"^ANALYTICS_URL=\S+:(\d+)", env, re.M).group(1))

    if not menyala(5432):
        subprocess.run([PG_CTL, "-D", PG_CTL.parents[1] / "data", "-l", PG_CTL.parents[1] / "log.txt", "-w", "start"], check=True, **DIAM)

    server = []
    # Berisi kunci perangkat, jadi dihapus begitu selesai.
    tmp = Path(tempfile.mkdtemp(prefix="jelantah-demo-"))
    try:
        if not menyala(port_analitik):
            python = ROOT / "analytics/.venv/Scripts/python.exe"
            server.append(subprocess.Popen([python, "-m", "uvicorn", "app.main:app", "--host", "127.0.0.1", "--port", str(port_analitik)], cwd=ROOT / "analytics", **DIAM))
        if menyala(PORT_WEB):
            raise SystemExit(f"Port {PORT_WEB} sedang dipakai program lain.")
        router = "../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"
        server.append(subprocess.Popen([PHP, "-d", "zend_extension=opcache", "-d", "opcache.enable_cli=1", "-S", f"127.0.0.1:{PORT_WEB}", router], cwd=WEB / "public", **DIAM))
        tunggu(PORT_WEB, "Server web")
        tunggu(port_analitik, "Layanan analitik")

        print(f"Mengosongkan database {db}...", flush=True)
        artisan("migrate:fresh", "--seed", "--force")
        artisan("devices:export-keys", f"--output={tmp / 'keys.csv'}", "--force")  # --force: di production ekspor ditolak tanpanya

        print("Mengirim data simulasi, sekitar 7 menit...", flush=True)
        kini = datetime.now(timezone(timedelta(hours=7)))
        model.START_SIM = kini.replace(hour=0, minute=0, second=0, microsecond=0) - timedelta(days=7)
        run.Simulator.total_ticks = lambda _: int((kini - model.START_SIM).total_seconds() // 60 // model.TICK_MINUTES)
        run.main(["--nodes", "48", "--days", "7", "--seed", "42", "--offline-rate", "0.2", "--fraud-rate", "0.05",
                  "--base-url", f"http://127.0.0.1:{PORT_WEB}", "--keys", str(tmp / "keys.csv"), "--report-dir", str(tmp)])
        hasil = json.loads((tmp / "manifest.json").read_text(encoding="utf-8"))
        if hasil["queue_left"] or hasil["stopped_nodes"]:
            raise SystemExit(f"Data belum lengkap: {hasil['queue_left']} event tersisa, mesin berhenti: {hasil['stopped_nodes']}")

        print("Menghitung prediksi dan membuat rencana angkut...", flush=True)
        artisan("tinker", "--execute=app(App\\Services\\PredictionService::class)->refresh();")
        print(artisan("tinker", f"--execute=$admin = App\\Models\\User::where('role', 'admin')->value('id');"
                      f"foreach (array_fill(0, {args.rencana}, 0) as $_) app(App\\Services\\RoutePlanService::class)->plan(null, $admin);"
                      "echo App\\Models\\Device::where('last_seen_at', '>', now()->subHours(6))->count().' mesin online, '.App\\Models\\Route::count().' rencana angkut.';"))
        print(f"Selesai. Mesin mulai terbaca offline sekitar pukul {datetime.now() + timedelta(hours=6):%H.%M}.")
    finally:
        for p in server:
            p.terminate()
        shutil.rmtree(tmp, ignore_errors=True)


if __name__ == "__main__":
    main()
