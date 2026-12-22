"""Tes W2.2: POST /routes/optimize (PRD 8.2)."""

from __future__ import annotations

from fastapi.testclient import TestClient

import pytest

import app.routing as routing
from app.main import app

client = TestClient(app)

DEPOT = {"lat": -7.2575, "lng": 112.7521}


def _stops(n, load_l=10.0, base_lat=-7.26, base_lng=112.74):
    return [
        {"id": f"S-{i}", "lat": base_lat + i * 0.001, "lng": base_lng + i * 0.001, "load_l": load_l}
        for i in range(n)
    ]


def _fake_osrm_ok(points):
    """Semua sel valid -> matrix_source osrm."""
    n = len(points)
    return [[float(i != j) * 1000.0 for j in range(n)] for i in range(n)]


def _fake_osrm_fail(points):
    return None


def _fake_osrm_null_cell(points):
    """Satu sel null -> mixed (diganti haversine)."""
    n = len(points)
    m = [[float(i != j) * 1000.0 for j in range(n)] for i in range(n)]
    m[1][2] = None
    return m


def test_osrm_mock_48_titik_cepat(monkeypatch):
    monkeypatch.setattr(routing, "_osrm_matrix", _fake_osrm_ok)
    stops = _stops(48, load_l=10.0)
    resp = client.post(
        "/routes/optimize",
        json={"depot": DEPOT, "vehicle_capacity_l": 200, "stops": stops, "baseline": "sequential"},
    )
    assert resp.status_code == 200, resp.text
    body = resp.json()
    assert body["matrix_source"] == "osrm"
    assert len(body["order"]) == 48
    assert body["unassigned"] == []
    assert isinstance(body["saving_pct"], (int, float))
    assert body["distance_m"] > 0
    assert body["baseline_distance_m"] > 0
    assert body["trips"]
    # Semua stop tersedia dalam urutan (tidak duplikat, tidak hilang)
    assert sorted(body["order"]) == sorted(s["id"] for s in stops)


def test_osrm_gagal_fallback_haversine(monkeypatch):
    monkeypatch.setattr(routing, "_osrm_matrix", _fake_osrm_fail)
    stops = _stops(5, load_l=10.0)
    resp = client.post(
        "/routes/optimize",
        json={"depot": DEPOT, "vehicle_capacity_l": 200, "stops": stops, "baseline": "sequential"},
    )
    assert resp.status_code == 200
    body = resp.json()
    assert body["matrix_source"] == "haversine"


def test_osrm_sel_null_mixed(monkeypatch):
    monkeypatch.setattr(routing, "_osrm_matrix", _fake_osrm_null_cell)
    stops = _stops(5, load_l=10.0)
    resp = client.post(
        "/routes/optimize",
        json={"depot": DEPOT, "vehicle_capacity_l": 200, "stops": stops, "baseline": "sequential"},
    )
    assert resp.status_code == 200
    body = resp.json()
    assert body["matrix_source"] == "mixed"


def test_muatan_melebihi_kapasitas_unassigned():
    stops = [
        {"id": "BIG", "lat": -7.26, "lng": 112.74, "load_l": 999.0},
        {"id": "S-1", "lat": -7.261, "lng": 112.741, "load_l": 10.0},
    ]
    resp = client.post(
        "/routes/optimize",
        json={"depot": DEPOT, "vehicle_capacity_l": 200, "stops": stops, "baseline": "sequential"},
    )
    body = resp.json()
    assert "BIG" in body["unassigned"]
    assert body["order"] == ["S-1"]


def test_saving_pct_nol_bila_baseline_nol(monkeypatch):
    # satu stop di lokasi depot -> baseline 0
    monkeypatch.setattr(routing, "_osrm_matrix", _fake_osrm_ok)
    stops = [{"id": "S-1", "lat": DEPOT["lat"], "lng": DEPOT["lng"], "load_l": 10.0}]
    resp = client.post(
        "/routes/optimize",
        json={"depot": DEPOT, "vehicle_capacity_l": 200, "stops": stops, "baseline": "sequential"},
    )
    body = resp.json()
    assert body["saving_pct"] == 0.0


@pytest.mark.network
def test_jaringan_osrm_nyata():
    """Panggilan OSRM nyata; hanya dijalankan dengan `pytest -m network`."""
    resp = client.post(
        "/routes/optimize",
        json={
            "depot": DEPOT,
            "vehicle_capacity_l": 200,
            "stops": _stops(3, load_l=10.0),
            "baseline": "sequential",
        },
    )
    assert resp.status_code == 200
    assert resp.json()["matrix_source"] in ("osrm", "mixed", "haversine")
