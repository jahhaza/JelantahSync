"""T-04 tanpa server: 10 rencana angkut dari events.jsonl (simulator --dry-run) dan CSV lokasi (kolom lat, lng).

python t04_lokasi.py <events.jsonl> <lokasi.csv> [lat,lng depot]
Baris CSV ke-n dipakai JS-SWK-n. Jalankan dengan venv analytics.
"""

from __future__ import annotations

import csv
import json
import random
import statistics as st
import sys
from collections import defaultdict
from datetime import datetime, timedelta
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
sys.path[:0] = [str(ROOT / "analytics"), str(ROOT / "simulator")]

from app import routing  # noqa: E402
from app.prediction import predict_one  # noqa: E402
from model import DEFAULT_TANK_CAPACITY_L, START_SIM, level_pct_from_cm  # noqa: E402

CAPACITY_L, THRESHOLD = 200, 70.0  # config/jelantahsync.php routes.*


def stops_at(t, telemetry, drains):
    """Aturan RoutePlanService::candidates(): level >= 70% atau prediksi penuh dalam 24 jam."""
    out = []
    for i in sorted(telemetry):
        last = max((d for d in drains[i] if d <= t), default=None)
        series = [(ts, lv) for ts, lv in telemetry[i] if ts <= t and (last is None or ts > last)][-336:]
        if not series:
            continue
        level = series[-1][1]
        full = predict_one({"id": i, "capacity_l": DEFAULT_TANK_CAPACITY_L,
                            "series": [{"ts": ts.isoformat(), "level_pct": lv} for ts, lv in series]}, 168)["full_at"]
        soon = full and t <= datetime.fromisoformat(full.replace("Z", "+00:00")) <= t + timedelta(days=1)
        if level >= THRESHOLD or soon:
            out.append((i, round(level / 100 * DEFAULT_TANK_CAPACITY_L, 2)))
    return out


def main() -> int:
    telemetry, drains = defaultdict(list), defaultdict(list)
    for line in open(sys.argv[1], encoding="utf-8"):
        r = json.loads(line)
        e, i = r["event"], int(r["device_id"][-3:])
        ts = datetime.fromisoformat(e["ts"])
        if e["type"] == "telemetry":
            telemetry[i].append((ts, round(level_pct_from_cm(e["level_cm"]), 2)))
        elif e["type"] == "drain":
            drains[i].append(ts)
    with open(sys.argv[2], encoding="utf-8", newline="") as f:
        places = [(float(r["lat"]), float(r["lng"])) for r in csv.DictReader(f)]
    depot = tuple(map(float, sys.argv[3].split(","))) if len(sys.argv) > 3 else (-7.2575, 112.7521)
    points = [depot, *places]
    full, source = routing._build_matrix(points)
    index = {p: n for n, p in enumerate(points)}
    routing._build_matrix = lambda ps: ([[full[index[a]][index[b]] for b in ps] for a in ps], source)

    rng, rows = random.Random(42), []
    for day in range(3, 13):
        t = START_SIM + timedelta(days=day - 1, hours=6)
        cand = stops_at(t, telemetry, drains)
        stops = [{"id": i, "lat": places[i - 1][0], "lng": places[i - 1][1], "load_l": load} for i, load in cand]
        r = routing.solve({"lat": depot[0], "lng": depot[1]}, CAPACITY_L, stops)
        assert sorted(r["order"]) == [i for i, _ in cand] and not r["unassigned"]

        def urut(ids):
            path = [0, *ids, 0]
            return sum(full[a][b] for a, b in zip(path, path[1:]))

        ids = [i for i, _ in cand]
        acak = st.mean(urut(rng.sample(ids, len(ids))) for _ in range(200))
        sub, _ = routing._build_matrix([depot] + [(s["lat"], s["lng"]) for s in stops])
        dekat = terdekat(sub, [int(load) for _, load in cand])
        d = r["distance_m"]
        rows.append((len(ids), len(r["trips"]), d / 1000, r["saving_pct"], (1 - d / acak) * 100, (1 - d / dekat) * 100))
        print("hari %2d: %2d titik, %d trip, %5.1f km | hemat vs daftar %5.1f%%, vs acak %5.1f%%, vs terdekat %5.1f%%" % (day, *rows[-1]))
    print(f"matriks {source}, titik {min(r[0] for r in rows)}-{max(r[0] for r in rows)}")
    for k, nama in ((3, "urutan daftar"), (4, "urutan acak"), (5, "titik terdekat")):
        v = [r[k] for r in rows]
        print(f"hemat vs {nama}: rata-rata {st.mean(v):.2f}% ({min(v):.2f} s.d. {max(v):.2f})")
    return 0


def terdekat(matrix, loads):
    """Sopir tanpa aplikasi: selalu ke titik terdekat yang masih muat, pulang ke depot kalau penuh."""
    sisa, cur, muatan, jarak = set(range(1, len(matrix))), 0, 0, 0.0
    while sisa:
        muat = [j for j in sisa if muatan + loads[j - 1] <= CAPACITY_L]
        if not muat:
            jarak, cur, muatan = jarak + matrix[cur][0], 0, 0
            continue
        j = min(muat, key=lambda x: matrix[cur][x])
        jarak, cur, muatan = jarak + matrix[cur][j], j, muatan + loads[j - 1]
        sisa.remove(j)
    return jarak + matrix[cur][0]


if __name__ == "__main__":
    sys.exit(main())
