"""T-05 Prediksi: latih 10 hari pertama, uji 4 hari terakhir (pukul 00.00 WIB hari ke-11..14).

Prediksi = full_at dari POST /predict/fill atas seri sesudah drain terakhir.
Aktual (metode laporan 19 Des) = ekstrapolasi linear laju pengisian 24 jam berikutnya (berhenti saat drain) ke 100%.
Pembanding kedua = waktu pengangkutan berikutnya.
Pembanding ketiga (teramati, tanpa ekstrapolasi) = saat isi pertama kali tercatat >= 70% (ambang angkut) sesudah t,
dibanding waktu 70% menurut laju model (rate_l_per_h). Tangki jarang mencapai 100% karena diangkut di ~70%.
Isi dibaca dari telemetri DAN level sebelum drain: tangki dikuras begitu menyentuh 70%, sering di antara dua telemetri.
"""

from __future__ import annotations

import statistics
import sys
from datetime import datetime, timedelta

import httpx

from _common import ANALYTICS, sql_json
from _series import START_SIM, series_at


def parse(value: str) -> datetime:
    return datetime.fromisoformat(value.replace("Z", "+00:00"))


def main() -> int:
    errors, errors_pickup, errors_70, per_day = [], [], [], {}
    with httpx.Client(timeout=120) as client:
        for day in range(11, 15):
            t = START_SIM + timedelta(days=day - 1)
            iso, end = t.isoformat(), (t + timedelta(days=1)).isoformat()
            machines = series_at(t)
            preds = client.post(f"{ANALYTICS}/predict/fill", json={"horizon_hours": 168, "machines": [
                {"id": m["id"], "capacity_l": m["capacity_l"], "series": m["series"]} for m in machines.values()
            ]}).json()["predictions"]
            future = {r["device_id"]: r for r in sql_json(f"""
                select d.id as device_id,
                       (select min(drained_at) from pickups p where p.device_id = d.id and p.drained_at > '{iso}') as next_pickup,
                       (select min(e.device_ts) from device_events e where e.device_id = d.id and e.device_ts > '{iso}' and e.ingest_status = 'accepted'
                           and round((1 - coalesce(e.payload->>'level_cm', case when e.type = 'drain' then e.payload->>'level_before_cm' end)::numeric / d.tank_height_cm) * 100, 1) >= 70) as cross70,
                       (select coalesce(json_agg(json_build_object('ts', device_ts, 'level_pct', level_pct::float) order by device_ts), '[]'::json)
                          from telemetry tl where tl.device_id = d.id and tl.device_ts > '{iso}' and tl.device_ts <= '{end}'
                           and tl.device_ts < coalesce((select min(drained_at) from pickups p where p.device_id = d.id and p.drained_at > '{iso}'), 'infinity')) as next24
                  from devices d where d.status = 'active'""")}
            day_err = []
            for p in preds:
                f = future.get(p["id"])
                m = machines[p["id"]]
                if f and f["cross70"] and m["series"] and p["rate_l_per_h"] > 0 and m["series"][-1]["level_pct"] < 70:
                    rate_pct = p["rate_l_per_h"] / m["capacity_l"] * 100
                    last = m["series"][-1]
                    pred70 = parse(last["ts"]) + timedelta(hours=(70 - last["level_pct"]) / rate_pct)
                    errors_70.append(abs((pred70 - parse(f["cross70"])).total_seconds()) / 3600)
                pts = f["next24"] if f else []
                if not p["full_at"] or len(pts) < 2:
                    continue
                hours = (parse(pts[-1]["ts"]) - parse(pts[0]["ts"])).total_seconds() / 3600
                rate = (pts[-1]["level_pct"] - pts[0]["level_pct"]) / hours if hours > 0 else 0
                if rate <= 0:
                    continue
                actual = parse(pts[-1]["ts"]) + timedelta(hours=(100 - pts[-1]["level_pct"]) / rate)
                err = abs((parse(p["full_at"]) - actual).total_seconds()) / 3600
                errors.append(err)
                day_err.append(err)
                if f["next_pickup"]:
                    errors_pickup.append(abs((parse(p["full_at"]) - parse(f["next_pickup"])).total_seconds()) / 3600)
            per_day[day] = (statistics.mean(day_err) if day_err else None, len(day_err))

    for day, (mae, n) in per_day.items():
        print(f"hari {day}: MAE {mae:.2f} jam ({n} pasangan)" if mae is not None else f"hari {day}: tidak ada pasangan")
    print(f"MAE {statistics.mean(errors):.2f} jam (median {statistics.median(errors):.2f}, maks {max(errors):.2f}; {len(errors)} pasangan)")
    if errors_70:
        print(f"MAE waktu mencapai 70% (teramati): {statistics.mean(errors_70):.2f} jam (median {statistics.median(errors_70):.2f}, maks {max(errors_70):.2f}; {len(errors_70)} pasangan)")
    if errors_pickup:
        print(f"MAE terhadap pengangkutan berikutnya: {statistics.mean(errors_pickup):.2f} jam ({len(errors_pickup)} pasangan)")
    return 0


if __name__ == "__main__":
    sys.exit(main())
