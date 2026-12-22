"""T-02 Integritas: 100 payload diubah 1 byte + 100 kunci salah harus 100% ditolak (401), 0 baris masuk."""

from __future__ import annotations

import collections
import json
import sys

import httpx

from _common import BASE, load_keys, scalar, sign, sync_headers

SEQ_BASE = 900000


def main(keys_path: str) -> int:
    keys = load_keys(keys_path)
    devices = sorted(keys)
    tampered, wrong_key = collections.Counter(), collections.Counter()
    with httpx.Client(timeout=30) as client:
        for i in range(100):
            dev = devices[i % len(devices)]
            body = json.dumps({"fw": "0.1.0", "queue_len": 1, "events": [{
                "seq": SEQ_BASE + i, "type": "telemetry", "ts": "2026-12-20T21:05:00+07:00", "level_cm": 30.0,
            }]}).encode()
            sig = sign(body, keys[dev])
            changed = body.replace(b"30.0", b"31.0", 1)  # 1 byte berubah, signature tetap milik body asli
            url = f"{BASE}/api/v1/devices/{dev}/sync"
            tampered[client.post(url, content=changed, headers=sync_headers(dev, sig)).status_code] += 1
            wrong_key[client.post(url, content=body, headers=sync_headers(dev, sign(body, "wrong-secret"))).status_code] += 1

    stored = scalar(f"select count(*) from device_events where seq >= {SEQ_BASE}")
    ok = tampered == {401: 100} and wrong_key == {401: 100} and stored == 0
    print(f"payload diubah + signature asli: {dict(tampered)}")
    print(f"body asli + kunci salah: {dict(wrong_key)}")
    print(f"baris device_events seq >= {SEQ_BASE}: {stored}")
    print("STATUS:", "LULUS" if ok else "GAGAL")
    return 0 if ok else 1


if __name__ == "__main__":
    sys.exit(main(sys.argv[1]))
