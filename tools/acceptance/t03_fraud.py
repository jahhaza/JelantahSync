"""T-03 Anti-fraud: cocokkan tiap kejadian kecurangan di manifest simulator dengan aturan yang benar-benar terpicu.

Anomali terbuka digabung per mesin, jadi tabel anomalies tidak bisa membuktikan kejadian mana yang tertangkap.
Karena itu `--pasang` menambah pencatat di database UJI (trigger pada tabel anomalies) sebelum T-01 dijalankan.
Aplikasinya tidak diubah. Jangan dipasang di database demo.

  python t03_fraud.py --pasang            sebelum T-01
  python t03_fraud.py <manifest.json>     sesudah T-01
"""

from __future__ import annotations

import collections
import json
import subprocess
import sys

from _common import DB, DB_USER, PSQL, sql_json

AMBANG_PCT = 15.0  # config jelantahsync.anomaly.level_drop_no_drain_pct
PER_KEJADIAN = {
    "wild_take": "LEVEL_DROP_NO_DRAIN",
    "fake_drain": "DRAIN_NO_LEVEL_DROP",
    "overlimit_deposit": "DEPOSIT_OUTLIER",
}
# Event disimpan lalu dinilai dalam transaksi yang sama, jadi event terakhir mesin itu adalah pemicunya.
PENCATAT = """
create table uji_pemicu (code varchar(32), device_id bigint, seq bigint);
create function uji_catat() returns trigger language plpgsql as $$ begin
  insert into uji_pemicu select new.code, e.device_id, e.seq from device_events e
   where new.device_id is null or e.device_id = new.device_id order by e.id desc limit 1;
  return new;
end $$;
create trigger uji_catat after insert or update of detail on anomalies for each row execute function uji_catat();
"""


def pasang() -> int:
    if DB in ("jelantahsync", "jelantahsync_ui"):
        raise SystemExit(f"Dibatalkan: {DB} bukan database uji.")
    subprocess.run([PSQL, "-U", DB_USER, "-d", DB, "-v", "ON_ERROR_STOP=1", "-qc", PENCATAT], check=True)
    print(f"Pencatat terpasang di {DB}.")
    return 0


def main(manifest_path: str) -> int:
    scenarios = json.load(open(manifest_path, encoding="utf-8"))["fraud_scenarios"]
    sisipan = collections.defaultdict(dict)
    for s in scenarios:
        sisipan[s["scenario"]][(s["device"], s["seq"])] = s
    pemicu = collections.defaultdict(set)
    for r in sql_json("select distinct p.code, d.code as device, p.seq from uji_pemicu p join devices d on d.id = p.device_id"):
        pemicu[r["code"]].add((r["device"], r["seq"]))
    mesin = collections.defaultdict(set)
    for r in sql_json("select distinct a.code, d.code as device from anomalies a join devices d on d.id = a.device_id"):
        mesin[r["code"]].add(r["device"])

    print(f"Sisipan: {len(scenarios)} (" + ", ".join(f"{k} {len(v)}" for k, v in sorted(sisipan.items())) + ")")

    def baris(nama: str, kejadian: set, terpicu: set):
        kena = kejadian & terpicu
        pct = f"{len(kena) / len(kejadian) * 100:.1f}%" if kejadian else "-"
        print(f"  {nama}: disisipkan {len(kejadian)}, tertangkap {len(kena)} ({pct}), lolos {len(kejadian - terpicu)}")

    for scenario, code in PER_KEJADIAN.items():
        semua = set(sisipan[scenario])
        print(f"{scenario} -> {code}")
        baris("seluruh sisipan", semua, pemicu[code])
        if scenario == "wild_take":
            atas = {k for k, s in sisipan[scenario].items() if s["drop_pct"] >= AMBANG_PCT}
            baris(f"turun >= {AMBANG_PCT:.0f}%", atas, pemicu[code])
            baris(f"turun < {AMBANG_PCT:.0f}%", semua - atas, pemicu[code])
            for k in sorted(atas - pemicu[code]):
                print(f"    lolos di atas ambang: {k[0]} seq {k[1]}, turun {sisipan[scenario][k]['drop_pct']}%")
        salah = pemicu[code] - semua
        print(f"  salah deteksi: {len(salah)} dari {len(pemicu[code])} pemicu, di {len({d for d, _ in salah})} mesin")

    for scenario, code in {"water_deposit": "WATER_REJECT_REPEAT", "tampered_payload": "AUTH_FAIL"}.items():
        disisipi = {d for d, _ in sisipan[scenario]}
        print(f"{scenario} -> {code} (aturan berbasis pengulangan, hanya bisa dihitung per mesin)")
        print(f"  mesin disisipi {len(disisipi)}, di antaranya beranomali {len(disisipi & mesin[code])}; beranomali tanpa disisipi {len(mesin[code] - disisipi)}")
    ditolak = sql_json("select count(*) as n from device_auth_failures")[0]["n"]
    print(f"  payload diubah {len(sisipan['tampered_payload'])}, percobaan ditolak yang tercatat {ditolak}")
    total = sql_json("select code, count(*) as n from anomalies group by code order by n desc, code")
    print(f"Anomali tersimpan: {sum(r['n'] for r in total)} (" + ", ".join(f"{r['code']} {r['n']}" for r in total) + ")")
    return 0


if __name__ == "__main__":
    sys.exit(pasang() if sys.argv[1] == "--pasang" else main(sys.argv[1]))
