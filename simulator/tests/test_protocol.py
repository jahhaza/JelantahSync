"""Signature harus sama persis dengan docs/test-vectors/hmac.json."""

from __future__ import annotations

import json
from pathlib import Path

import pytest

from protocol import build_sync_body, sign

_ROOT = Path(__file__).resolve().parents[2]
VECTOR = json.loads((_ROOT / "docs" / "test-vectors" / "hmac.json").read_text())


def test_sync_valid_signature():
    case = [c for c in VECTOR["cases"] if c["name"] == "sync_valid"][0]
    body = case["body"].encode("utf-8")
    assert sign(VECTOR["secret"], body) == case["signature"]


def test_sync_tampered_one_byte_signature_invalid():
    case = [c for c in VECTOR["cases"] if c["name"] == "sync_tampered_one_byte"][0]
    body = case["body"].encode("utf-8")
    # Body berubah 1 byte, signature lama tidak valid lagi -> server 401
    assert sign(VECTOR["secret"], body) != case["signature"]


def test_config_empty_body_signature():
    case = [c for c in VECTOR["cases"] if c["name"] == "config_empty_body"][0]
    assert sign(VECTOR["secret"], b"") == case["signature"]


def test_build_sync_body_compact():
    events = [{"seq": 1024, "type": "deposit", "ts": "2026-12-20T18:21:05+07:00"}]
    body = build_sync_body(events)
    assert b" " not in body  # tidak ada spasi, byte-per-byte seperti test vector
    assert b'"events"' in body
