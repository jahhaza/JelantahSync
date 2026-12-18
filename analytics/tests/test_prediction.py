"""Tes W2.1: POST /predict/fill dan stub /dss/* (PRD 8.1, 8.3)."""

from __future__ import annotations

from datetime import datetime, timedelta, timezone

from fastapi.testclient import TestClient

import pytest

from app.main import app

client = TestClient(app)

BASE = datetime(2026, 12, 20, 10, 0, 0, tzinfo=timezone.utc)


def _series(start_level, pct_per_day, hours, step_hours=1.0):
    pts = []
    h = 0.0
    while h <= hours:
        ts = (BASE + timedelta(hours=h)).isoformat().replace("+00:00", "Z")
        pts.append({"ts": ts, "level_pct": round(start_level + pct_per_day * (h / 24.0), 4)})
        h += step_hours
    return pts


def test_naik_10_persen_perhari_full_5_hari():
    # 50% naik 10%/hari selama 2 hari (48 titik >= 24 -> holt), horizon 168h
    # last point ~70% pada t+47h; butuh 30% lagi = 3 hari -> full_at t+5 hari
    machines = [
        {
            "id": "M-1",
            "capacity_l": 40,
            "series": _series(50.0, 10.0, 47),
        }
    ]
    resp = client.post("/predict/fill", json={"machines": machines, "horizon_hours": 168})
    assert resp.status_code == 200, resp.text
    pred = resp.json()["predictions"][0]
    assert pred["method"] == "holt"
    assert pred["n_points"] >= 24
    assert pred["rate_l_per_h"] > 0
    full = datetime.fromisoformat(pred["full_at"].replace("Z", "+00:00"))
    expected = BASE + timedelta(days=5)
    assert abs((full - expected).total_seconds()) <= 2 * 3600, full


def test_lebih_dari_24_titik_linear():
    machines = [{"id": "M-2", "capacity_l": 40, "series": _series(30.0, 5.0, 10)}]
    resp = client.post("/predict/fill", json={"machines": machines, "horizon_hours": 168})
    pred = resp.json()["predictions"][0]
    assert pred["method"] == "linear"
    assert pred["n_points"] < 24


def test_laju_turun_full_null():
    machines = [{"id": "M-3", "capacity_l": 40, "series": _series(80.0, -10.0, 47)}]
    resp = client.post("/predict/fill", json={"machines": machines, "horizon_hours": 168})
    pred = resp.json()["predictions"][0]
    assert pred["full_at"] is None
    assert pred["rate_l_per_h"] <= 0


def test_dua_titik_insufficient():
    machines = [{"id": "M-4", "capacity_l": 40, "series": [{"ts": BASE.isoformat().replace("+00:00", "Z"), "level_pct": 50.0}]}]
    resp = client.post("/predict/fill", json={"machines": machines, "horizon_hours": 168})
    pred = resp.json()["predictions"][0]
    assert pred["method"] == "insufficient"
    assert pred["full_at"] is None
    assert pred["n_points"] == 1


def test_sudah_100_full_at_terakhir():
    machines = [{"id": "M-5", "capacity_l": 40, "series": _series(100.0, 0.0, 47)}]
    resp = client.post("/predict/fill", json={"machines": machines, "horizon_hours": 168})
    pred = resp.json()["predictions"][0]
    assert pred["full_at"] == machines[0]["series"][-1]["ts"]


def test_stub_dss_501():
    for path in ["/dss/placement", "/dss/swk-priority", "/dss/incentive-sim", "/dss/quality-grade"]:
        resp = client.post(path, json={})
        assert resp.status_code == 501, (path, resp.text)
        body = resp.json()
        assert body["code"] == "NOT_IMPLEMENTED"
        assert body["ref"].startswith("DSS-")


def test_health():
    resp = client.get("/health")
    assert resp.status_code == 200
    assert resp.json()["status"] == "ok"


@pytest.mark.skip(reason="DSS-01: menunggu data pilot")
def test_dss_placement_placeholder():
    pass


@pytest.mark.skip(reason="DSS-02: menunggu data pilot")
def test_dss_swk_priority_placeholder():
    pass


@pytest.mark.skip(reason="DSS-03: menunggu data pilot")
def test_dss_incentive_sim_placeholder():
    pass


@pytest.mark.skip(reason="DSS-04: menunggu data pilot")
def test_dss_quality_grade_placeholder():
    pass
