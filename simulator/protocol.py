"""Protokol perangkat esp-node-v1 sesuai docs/device-api-v1.yaml + test-vectors/hmac.json."""

from __future__ import annotations

import hashlib
import hmac
import json

PROTOCOL = "esp-node-v1"
FIRMWARE = "0.1.0"


def sign(secret: str, body: bytes) -> str:
    """HMAC-SHA256 hex over raw body (empty string for GET config)."""
    return hmac.new(secret.encode("utf-8"), body, hashlib.sha256).hexdigest()


def build_sync_body(events: list[dict], queue_len: int | None = None) -> bytes:
    if queue_len is None:
        queue_len = len(events)
    payload = {"fw": FIRMWARE, "queue_len": queue_len, "events": events}
    return json.dumps(payload, separators=(",", ":"), ensure_ascii=False).encode("utf-8")


def sync_headers(device_id: str, secret: str, body: bytes) -> dict:
    return {
        "X-Device-Id": device_id,
        "X-Signature": sign(secret, body),
        "X-Protocol": PROTOCOL,
        "Content-Type": "application/json",
    }
