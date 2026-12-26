"""Prediksi waktu tangki penuh (PRD 8.1 / FR-41).

Kontrak beku:
  POST /predict/fill
  request:  {"machines": [{"id","capacity_l","series":[{"ts","level_pct"}]}], "horizon_hours": N}
  response: {"predictions": [{"id","full_at","rate_l_per_h","n_points","method"}]}
  method: holt (>=24 titik), linear (<24), insufficient (<2)
  full_at null bila laju <= 0, melewati horizon, atau < 2 titik.
  Sudah >= 100% -> full_at = ts terakhir.
"""

from __future__ import annotations

from datetime import datetime, timedelta, timezone
from statistics import mean

HOLT_ALPHA = 0.3
HOLT_BETA = 0.1
MIN_HOLT_POINTS = 24
FULL_PCT = 100.0
DEFAULT_CAPACITY_L = 60.0


def _parse_ts(ts: str) -> datetime:
    s = str(ts).strip()
    if s.endswith("Z"):
        s = s[:-1] + "+00:00"
    dt = datetime.fromisoformat(s)
    if dt.tzinfo is None:
        dt = dt.replace(tzinfo=timezone.utc)
    return dt


def _resample_hourly(series):
    """Urutkan dan ambil nilai terakhir per jam. list[(datetime, level_pct)]."""
    buckets = {}
    for p in series:
        dt = _parse_ts(p["ts"])
        key = dt.replace(minute=0, second=0, microsecond=0)
        buckets[key] = float(p["level_pct"])
    return sorted(buckets.items())


def _holt(values):
    """Holt linear exponential smoothing. (level, trend) terakhir."""
    level = values[0]
    trend = values[1] - values[0] if len(values) > 1 else 0.0
    prev_level = level
    for y in values[1:]:
        prev_level = level
        level = HOLT_ALPHA * y + (1 - HOLT_ALPHA) * (prev_level + trend)
        trend = HOLT_BETA * (level - prev_level) + (1 - HOLT_BETA) * trend
    return level, trend


def _linear(values):
    """Regresi linear sederhana. (slope per titik, intercept)."""
    n = len(values)
    xs = list(range(n))
    xm = mean(xs)
    ym = mean(values)
    num = sum((x - xm) * (y - ym) for x, y in zip(xs, values))
    den = sum((x - xm) ** 2 for x in xs)
    slope = num / den if den else 0.0
    return slope, ym - slope * xm


def predict_one(machine: dict, horizon_hours: float) -> dict:
    mid = machine.get("id")
    capacity = float(machine.get("capacity_l", DEFAULT_CAPACITY_L) or DEFAULT_CAPACITY_L)
    hourly = _resample_hourly(machine.get("series", []))
    n = len(hourly)

    if n < 2:
        return {
            "id": mid,
            "full_at": None,
            "rate_l_per_h": 0.0,
            "n_points": n,
            "method": "insufficient",
        }

    values = [v for _, v in hourly]
    last_ts = hourly[-1][0]
    last_level = values[-1]

    if last_level >= FULL_PCT:
        method = "holt" if n >= MIN_HOLT_POINTS else "linear"
        return {
            "id": mid,
            "full_at": _iso(last_ts),
            "rate_l_per_h": 0.0,
            "n_points": n,
            "method": method,
        }

    if n >= MIN_HOLT_POINTS:
        _, trend = _holt(values)
        rate_pct_per_h = trend
        method = "holt"
    else:
        slope, _ = _linear(values)
        rate_pct_per_h = slope
        method = "linear"

    rate_l_per_h = (rate_pct_per_h / 100.0) * capacity

    if rate_pct_per_h <= 0:
        return {
            "id": mid,
            "full_at": None,
            "rate_l_per_h": rate_l_per_h,
            "n_points": n,
            "method": method,
        }

    hours_to_full = (FULL_PCT - last_level) / rate_pct_per_h
    full_at = last_ts + timedelta(hours=hours_to_full)

    horizon = timedelta(hours=horizon_hours)
    if full_at > last_ts + horizon:
        full_at = None

    return {
        "id": mid,
        "full_at": _iso(full_at) if full_at else None,
        "rate_l_per_h": rate_l_per_h,
        "n_points": n,
        "method": method,
    }


def _iso(dt: datetime) -> str:
    return dt.astimezone(timezone.utc).isoformat().replace("+00:00", "Z")
