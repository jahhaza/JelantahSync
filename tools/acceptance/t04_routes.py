"""T-04 Optimasi rute: 10 rencana angkut harian dari data simulasi (hari ke-3 s.d. ke-12, pukul 06.00 WIB).

Kandidat = level terakhir >= 70% atau prediksi penuh dalam 24 jam (aturan RoutePlanService::candidates()).
"""

from __future__ import annotations

import statistics
import sys
from datetime import datetime, timedelta

import httpx

from _common import ANALYTICS
from _series import START_SIM, series_at

DEPOT = {"lat": -7.2575, "lng": 112.7521}  # config/jelantahsync.php routes.depot
CAPACITY_L = 200
THRESHOLD = 70.0


def main() -> int:
    savings = []
    with httpx.Client(timeout=120) as client:
        for day in range(3, 13):
            t = START_SIM + timedelta(days=day - 1, hours=6)
            machines = series_at(t)
            preds = client.post(f"{ANALYTICS}/predict/fill", json={"horizon_hours": 168, "machines": [
                {"id": m["id"], "capacity_l": m["capacity_l"], "series": m["series"]} for m in machines.values()
            ]}).json()["predictions"]
            full_at = {p["id"]: p["full_at"] for p in preds}
            stops = []
            for m in machines.values():
                if not m["series"]:
                    continue
                level = m["series"][-1]["level_pct"]
                fa = full_at.get(m["id"])
                soon = fa is not None and t <= _parse(fa) <= t + timedelta(days=1)
                if level >= THRESHOLD or soon:
                    stops.append({"id": m["id"], "lat": m["lat"], "lng": m["lng"], "load_l": round(level / 100 * m["capacity_l"], 2)})
            r = client.post(f"{ANALYTICS}/routes/optimize", json={"depot": DEPOT, "vehicle_capacity_l": CAPACITY_L, "stops": stops, "baseline": "sequential"})
            body = r.json()
            savings.append(body["saving_pct"])
            print(f"hari {day:2d} {t:%Y-%m-%d %H:%M}: HTTP {r.status_code}, stop {len(stops)}, trip {len(body['trips'])}, "
                  f"matriks {body['matrix_source']}, jarak {body['distance_m']/1000:.1f} km vs baseline {body['baseline_distance_m']/1000:.1f} km, saving {body['saving_pct']}%")
    print(f"saving_pct: min {min(savings)}%, maks {max(savings)}%, rata-rata {statistics.mean(savings):.2f}%")
    print("STATUS:", "LULUS" if len(savings) == 10 else "GAGAL")
    return 0


def _parse(value: str) -> datetime:
    return datetime.fromisoformat(value.replace("Z", "+00:00"))


if __name__ == "__main__":
    sys.exit(main())
