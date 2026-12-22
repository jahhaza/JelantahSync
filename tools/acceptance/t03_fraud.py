"""T-03 Anti-fraud: cocokkan skenario kecurangan di manifest simulator dengan anomali yang terbentuk.

Ukuran: per mesin (mesin yang menerima skenario dan punya anomali berkode sesuai), sama dengan laporan 19 Des.
Anomali terbuka di-dedupe per mesin+pedagang+kode, jadi jumlah baris anomali tidak 1:1 dengan kejadian.
"""

from __future__ import annotations

import collections
import json
import sys

from _common import sql_json

EXPECTED = {
    "water_deposit": "WATER_REJECT_REPEAT",
    "overlimit_deposit": "DEPOSIT_OUTLIER",
    "fake_drain": "DRAIN_NO_LEVEL_DROP",
    "wild_take": "LEVEL_DROP_NO_DRAIN",
    "tampered_payload": "AUTH_FAIL",
}


def main(manifest_path: str) -> int:
    manifest = json.load(open(manifest_path, encoding="utf-8"))
    scenarios = manifest["fraud_scenarios"]
    anomalies = sql_json("select d.code as device, a.code from anomalies a join devices d on d.id = a.device_id")
    failures = sql_json("select d.code as device, count(*) as n from device_auth_failures f join devices d on d.id = f.device_id group by d.code")
    by_dev_code = collections.defaultdict(list)
    for a in anomalies:
        by_dev_code[(a["device"], a["code"])].append(a)
    auth_fail_devices = {f["device"] for f in failures}

    print(f"Skenario disisipkan: {len(scenarios)} — " + ", ".join(f"{k} {v}" for k, v in collections.Counter(s['scenario'] for s in scenarios).most_common()))
    all_ok = True
    for scenario, code in EXPECTED.items():
        items = [s for s in scenarios if s["scenario"] == scenario]
        if not items:
            continue
        devices = {s["device"] for s in items}
        if scenario == "tampered_payload":
            hit_dev = {d for d in devices if d in auth_fail_devices and by_dev_code.get((d, code))}
            hit_dev_401 = {d for d in devices if d in auth_fail_devices}
            print(f"- {scenario} → 401 tercatat: {len(hit_dev_401)}/{len(devices)} mesin; anomali {code}: {len(hit_dev)}/{len(devices)} mesin")
            all_ok &= len(hit_dev_401) == len(devices)
            continue
        hit_dev = {d for d in devices if by_dev_code.get((d, code))}
        print(f"- {scenario} → {code}: {len(hit_dev)}/{len(devices)} mesin ({len(items)} kejadian)")
        all_ok &= len(hit_dev) == len(devices)

    counts = collections.Counter(a["code"] for a in anomalies)
    print(f"Anomali terbentuk: {len(anomalies)} — " + ", ".join(f"{k} {v}" for k, v in counts.most_common()))
    print("STATUS (per mesin):", "LULUS" if all_ok else "TIDAK SEMUA MESIN TERDETEKSI")
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv[1]))
