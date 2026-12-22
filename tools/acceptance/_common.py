"""Helper bersama skrip uji penerimaan T-01..T-09 (lihat README.md)."""

from __future__ import annotations

import csv
import hashlib
import hmac
import json
import os
import subprocess

BASE = os.environ.get("JS_BASE_URL", "http://127.0.0.1:8001")
ANALYTICS = os.environ.get("JS_ANALYTICS_URL", "http://127.0.0.1:8101")
PSQL = os.environ.get("JS_PSQL", "psql")
DB = os.environ.get("JS_DB", "jelantahsync")
DB_USER = os.environ.get("JS_DB_USER", "postgres")


def sql_json(query: str):
    """Jalankan SELECT lewat psql dan kembalikan baris sebagai list[dict]."""
    wrapped = f"select coalesce(json_agg(t), '[]'::json) from ({query}) t"
    out = subprocess.run(
        [PSQL, "-U", DB_USER, "-d", DB, "-At", "-c", wrapped],
        capture_output=True, text=True, encoding="utf-8", check=True,
    ).stdout
    return json.loads(out)


def scalar(query: str):
    rows = sql_json(query)
    return next(iter(rows[0].values())) if rows else None


def load_keys(path: str) -> dict[str, str]:
    with open(path, encoding="utf-8") as f:
        return {r["device_code"]: r["secret"] for r in csv.DictReader(f)}


def sign(body: bytes, secret: str) -> str:
    return hmac.new(secret.encode(), body, hashlib.sha256).hexdigest()


def sync_headers(device: str, signature: str) -> dict[str, str]:
    return {
        "Content-Type": "application/json",
        "Accept": "application/json",
        "X-Device-Id": device,
        "X-Protocol": "esp-node-v1",
        "X-Signature": signature,
    }
