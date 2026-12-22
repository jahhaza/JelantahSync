"""Aplikasi FastAPI layanan analitik JelantahSync."""

from __future__ import annotations

from fastapi import FastAPI

from .dss import router as dss_router
from .prediction import predict_one
from .routing import solve

app = FastAPI(title="JelantahSync Analytics", version="1.0.0")


@app.get("/health")
def health():
    return {"status": "ok"}


@app.post("/predict/fill")
def predict_fill(payload: dict):
    machines = payload.get("machines", []) if isinstance(payload, dict) else []
    horizon = float(payload.get("horizon_hours", 168)) if isinstance(payload, dict) else 168.0
    return {"predictions": [predict_one(m, horizon) for m in machines]}


@app.post("/routes/optimize")
def routes_optimize(payload: dict):
    if not isinstance(payload, dict):
        payload = {}
    return solve(
        payload.get("depot", {}),
        payload.get("vehicle_capacity_l"),
        payload.get("stops", []),
        payload.get("baseline", "sequential"),
    )


app.include_router(dss_router)
