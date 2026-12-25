"""Teruskan simulasi dari data terakhir sampai sekarang, supaya mesin tidak terbaca offline (batasnya 6 jam).

Tidak menghapus apa pun. Hanya mengirim untuk mesin aktif bersumber simulator, lewat Device API seperti mesin sungguhan.
Jalankan tiap jam dengan venv simulator (lihat docs/deploy.md):

  python tools/demo/jaga_online.py [--base-url https://alamat-situs]

Tanpa --base-url dipakai APP_URL di web/.env.
"""

import argparse
import json
import re
import sys
import tempfile
from datetime import datetime, timedelta, timezone

from isi_ulang import WEB, artisan, model, run

WIB = timezone(timedelta(hours=7))
STATUS = """echo App\\Models\\Device::where('status', 'active')->where('source', 'simulator')->get()->map(function ($d) {
    $e = DB::table('device_events')->where('device_id', $d->id)->orderByDesc('seq')->first(['seq', 'payload']);
    $isi = json_decode($e->payload ?? '{}', true);
    return ['code' => $d->code, 'secret' => $d->secret_encrypted, 'seq' => $e->seq ?? 0,
        'level_cm' => $isi['level_after_cm'] ?? $isi['level_cm'] ?? null,
        'ts' => DB::table('device_events')->where('device_id', $d->id)->max('device_ts')];
})->toJson();"""


def siapkan(status: list[dict], kini: datetime, base_url: str, folder: str, dry_run: bool = False):
    """Simulator yang melanjutkan seq, isi tangki, dan waktu dari status; None kalau belum ada yang perlu dikirim."""
    mesin = {s["code"]: s for s in status}
    terakhir = max((datetime.fromisoformat(s["ts"]) for s in status if s["ts"]), default=kini - timedelta(hours=1))
    # Situs yang lama mati cukup disusul 7 hari terakhir.
    model.START_SIM = (max(terakhir, kini - timedelta(days=7)) + timedelta(minutes=model.TICK_MINUTES)).astimezone(WIB)
    tick = int((kini - model.START_SIM).total_seconds() // 60 // model.TICK_MINUTES)
    if not mesin or tick < 1:
        return None

    # Kunci tetap di memori, tidak ditulis ke berkas.
    run.load_keys = lambda _: {f"JS-SWK-{i:03d}": mesin.get(f"JS-SWK-{i:03d}", {}).get("secret", "") for i in range(1, 49)}
    sim = run.Simulator(argparse.Namespace(
        nodes=48, days=tick * model.TICK_MINUTES / (24 * 60), seed=int(kini.timestamp()), offline_rate=0.2, fraud_rate=0.05,
        base_url=base_url, keys="", report_dir=folder, dry_run=dry_run, swk_csv=run.DEFAULT_SWK_CSV, survey_json=run.DEFAULT_SURVEY_JSON))
    sim.total_ticks = lambda: tick
    for node in sim.nodes:
        s = mesin.get(node.device_id)
        if s is None:
            node.stopped = True  # nonaktif atau mesin sungguhan
            continue
        node.seq = int(s["seq"])
        if s["level_cm"] is not None:
            node.level_cm = float(s["level_cm"])
    return sim


def main() -> None:
    a = argparse.ArgumentParser(description="Teruskan simulasi sampai sekarang")
    a.add_argument("--base-url")
    args = a.parse_args()
    url = args.base_url or re.search(r"^APP_URL=[\"']?([^\"'\s]+)", (WEB / ".env").read_text(encoding="utf-8"), re.M).group(1)

    keluaran = artisan("tinker", f"--execute={STATUS}")
    with tempfile.TemporaryDirectory(prefix="jelantah-") as folder:
        sim = siapkan(json.loads(keluaran[keluaran.index("[") :]), datetime.now(WIB), url.rstrip("/"), folder)
        if sim is None:
            print("Belum ada yang perlu dikirim.")
            return
        sim.run()
    if sim.manifest["queue_left"] or sim.manifest["stopped_nodes"]:
        sys.exit(f"Belum lengkap: {sim.manifest['queue_left']} event tersisa, mesin berhenti: {sim.manifest['stopped_nodes']}")


if __name__ == "__main__":
    main()
