"""T-09 DSS operasional: isi panel Rekomendasi Hari Ini dan metrik SWK mingguan vs query SQL manual atas tabel dasar.

Menjalankan RefreshPredictions + DetectOfflineDevices dulu (seperti scheduler per jam), lalu membandingkan:
- pickup_today  = mesin aktif dengan level terakhir >= 70% atau prediksi terakhir penuh dalam 24 jam;
- high_anomalies = anomali status terbuka, severity high;
- full_in_24h   = prediksi dengan full_at dalam 24 jam;
- swk_metrics_weekly = agregasi ulang dari deposits + anomalies (bukan dari view).
"""

from __future__ import annotations

import json
import os
import subprocess
import sys

from _common import sql_json

PHP = os.environ.get("JS_PHP", "php")
WEB = os.environ.get("JS_WEB_DIR", os.path.join(os.path.dirname(__file__), "..", "..", "web"))

PHP_DUMP = r"""
dispatch_sync(new App\Jobs\DetectOfflineDevices);
dispatch_sync(new App\Jobs\RefreshPredictions);
$d = app(App\Services\RecommendationService::class)->daily();
$m = app(App\Services\DashboardSummaryService::class)->swkMetricsWeekly();
echo json_encode(['now' => now()->toIso8601ZuluString(), 'daily' => $d, 'metrics' => $m]);
"""


def main() -> int:
    out = subprocess.run([PHP, "artisan", "tinker", "--execute", PHP_DUMP], cwd=WEB, capture_output=True, text=True, encoding="utf-8", check=True).stdout
    app = json.loads(out[out.index("{"):])
    now = app["now"]
    ok = True

    manual_pickup = {r["id"] for r in sql_json(f"""
        select d.id from devices d
         where d.status = 'active' and (
           coalesce((select level_pct from telemetry t where t.device_id = d.id order by device_ts desc, id desc limit 1), 0) >= 70
           or (select full_at from predictions p where p.device_id = d.id order by id desc limit 1) between '{now}' and '{now}'::timestamptz + interval '1 day')""")}
    app_pickup = {r["device_id"] for r in app["daily"]["pickup_today"]}
    ok &= _report("pickup_today", app_pickup, manual_pickup)

    manual_anom = {r["id"] for r in sql_json("select id from anomalies where status = 'terbuka' and severity = 'high'")}
    ok &= _report("high_anomalies", {r["id"] for r in app["daily"]["high_anomalies"]}, manual_anom)

    manual_full = {r["device_id"] for r in sql_json(f"select device_id from predictions where full_at between '{now}' and '{now}'::timestamptz + interval '1 day'")}
    ok &= _report("full_in_24h", {r["device_id"] for r in app["daily"]["full_in_24h"]}, manual_full)

    manual_metrics = sql_json("""
        with dep as (
          select d.swk_id, date_trunc('week', dp.device_ts at time zone 'Asia/Jakarta')::date as week,
                 count(distinct dp.vendor_id) filter (where dp.vendor_id is not null) as active_vendors,
                 coalesce(sum(dp.volume_ml) filter (where dp.accepted), 0) / 1000.0 as volume_l,
                 count(*) filter (where not dp.accepted)::numeric / count(*) as reject_rate
            from deposits dp join devices d on d.id = dp.device_id group by 1, 2),
        an as (
          select d.swk_id, date_trunc('week', a.created_at at time zone 'Asia/Jakarta')::date as week, count(*) as n
            from anomalies a join devices d on d.id = a.device_id group by 1, 2)
        select dep.swk_id, dep.week::text as week, dep.active_vendors, dep.volume_l, dep.reject_rate, coalesce(an.n, 0) as anomaly_count
          from dep left join an on an.swk_id = dep.swk_id and an.week = dep.week""")
    key = lambda r: (int(r["swk_id"]), str(r["week"])[:10])
    norm = lambda r: (int(r["active_vendors"]), round(float(r["volume_l"]), 6), round(float(r["reject_rate"]), 6), int(r["anomaly_count"]))
    app_m = {key(r): norm(r) for r in app["metrics"]}
    man_m = {key(r): norm(r) for r in manual_metrics}
    diff = [k for k in set(app_m) | set(man_m) if app_m.get(k) != man_m.get(k)]
    print(f"swk_metrics_weekly: aplikasi {len(app_m)} baris, manual {len(man_m)} baris, berbeda {len(diff)}")
    for k in sorted(diff)[:5]:
        print(f"  {k}: aplikasi {app_m.get(k)} vs manual {man_m.get(k)}")
    ok &= not diff

    print("STATUS:", "LULUS — 100% cocok" if ok else "GAGAL")
    return 0 if ok else 1


def _report(name: str, app: set, manual: set) -> bool:
    same = app == manual
    print(f"{name}: aplikasi {len(app)}, manual {len(manual)} → {'cocok' if same else f'BEDA (hanya aplikasi {sorted(app - manual)[:5]}, hanya manual {sorted(manual - app)[:5]})'}")
    return same


if __name__ == "__main__":
    sys.exit(main())
