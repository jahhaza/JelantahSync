"""Seri telemetri per mesin 'sesudah drain terakhir' pada waktu t (dipakai T-04 dan T-05)."""

from __future__ import annotations

from datetime import datetime, timedelta, timezone

from _common import sql_json

WIB = timezone(timedelta(hours=7))
START_SIM = datetime(2026, 12, 20, tzinfo=WIB)  # simulator/model.py START_SIM


def series_at(t: datetime, max_points: int = 336) -> dict[int, dict]:
    """{device_id: {code, lat, lng, capacity_l, series:[{ts, level_pct}]}} untuk semua mesin aktif."""
    iso = t.isoformat()
    rows = sql_json(f"""
        select d.id, d.code, d.tank_capacity_l::float as capacity_l,
               ST_Y(s.location::geometry) as lat, ST_X(s.location::geometry) as lng,
               (select coalesce(json_agg(json_build_object('ts', x.device_ts, 'level_pct', x.level_pct::float) order by x.device_ts), '[]'::json)
                  from (select device_ts, level_pct from telemetry tl
                         where tl.device_id = d.id and tl.device_ts <= '{iso}'
                           and tl.device_ts > coalesce((select max(drained_at) from pickups p where p.device_id = d.id and p.drained_at <= '{iso}'), '-infinity')
                         order by device_ts desc limit {max_points}) x) as series
          from devices d join swk s on s.id = d.swk_id
         where d.status = 'active' order by d.id""")
    return {r["id"]: r for r in rows}
