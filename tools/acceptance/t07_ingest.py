"""T-07 Performa ingest: POST sync 50 event telemetri, 5 kali (event baru tiap kali). Target PRD: <= 500 ms."""

from __future__ import annotations

import json
import statistics
import sys
import time

import httpx

from _common import BASE, load_keys, sign, sync_headers

DEVICE = "JS-SWK-001"
SEQ_BASE = 800000


def main(keys_path: str) -> int:
    secret = load_keys(keys_path)[DEVICE]
    timings = []
    with httpx.Client(timeout=60) as client:
        client.get(f"{BASE}/login")  # pemanasan OPcache
        for run in range(5):
            events = [{"seq": SEQ_BASE + run * 50 + i, "type": "telemetry", "ts": "2027-01-05T08:00:00+07:00",
                       "level_cm": 30.0, "rssi": -70, "uptime_s": 1000} for i in range(50)]
            body = json.dumps({"fw": "0.1.0", "queue_len": 50, "events": events}).encode()
            t0 = time.perf_counter()
            r = client.post(f"{BASE}/api/v1/devices/{DEVICE}/sync", content=body, headers=sync_headers(DEVICE, sign(body, secret)))
            ms = (time.perf_counter() - t0) * 1000
            timings.append(ms)
            print(f"run {run + 1}: HTTP {r.status_code}, ack {len(r.json().get('ack', []))}, {ms:.0f} ms")
    print(f"median {statistics.median(timings):.0f} ms, maks {max(timings):.0f} ms (target <= 500 ms)")
    print("STATUS:", "LULUS" if statistics.median(timings) <= 500 else "BELUM MEMENUHI TARGET")
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv[1]))
