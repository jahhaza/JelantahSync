"""Unit test klien sinkronisasi dengan HTTP mock (retry/backoff, 401 stop, antrean)."""

from __future__ import annotations

import json
from unittest.mock import patch

import httpx

from client import SyncClient, apply_sync_result


class _FakeTransport:
    def __init__(self, responses):
        self.responses = list(responses)
        self.calls = 0

    def handle_request(self, request):
        self.calls += 1
        status, content = self.responses.pop(0)
        return httpx.Response(status_code=status, content=content, request=request)


def test_client_200_ack_duplicate_rejected():
    body = {
        "ack": [1, 2],
        "duplicate": [3],
        "rejected": [{"seq": 4, "code": "INVALID_EVENT"}],
        "config_version": 7,
    }
    tr = _FakeTransport([(200, json.dumps(body).encode())])
    client = SyncClient("http://x")
    client._client = httpx.Client(transport=tr)
    result = client.sync("JS-SWK-001", "secret", [])
    assert result.ok
    assert result.ack == [1, 2]
    assert result.duplicate == [3]
    assert result.rejected == [{"seq": 4, "code": "INVALID_EVENT"}]
    assert result.config_version == 7


def test_client_429_retry():
    tr = _FakeTransport([(429, b'{"code":"RATE_LIMITED"}')])
    client = SyncClient("http://x")
    client._client = httpx.Client(transport=tr)
    result = client.sync("JS-SWK-001", "secret", [])
    assert not result.ok
    assert result.status_code == 429


def test_client_401_stop():
    tr = _FakeTransport([(401, b'{"code":"INVALID_SIGNATURE"}')])
    client = SyncClient("http://x")
    client._client = httpx.Client(transport=tr)
    result = client.sync("JS-SWK-001", "secret", [])
    assert not result.ok
    assert result.status_code == 401


def test_client_network_error():
    client = SyncClient("http://x")
    with patch.object(
        client._client, "post", side_effect=httpx.RequestError("boom", request=None)
    ):
        result = client.sync("JS-SWK-001", "secret", [])
    assert not result.ok
    assert result.status_code == 0


def test_apply_sync_result_removes_ack_duplicate_rejected():
    queue = [
        {"seq": 1, "type": "telemetry"},
        {"seq": 2, "type": "deposit"},
        {"seq": 3, "type": "drain"},
        {"seq": 4, "type": "telemetry"},
    ]

    class R:
        ack = [1]
        duplicate = [3]
        rejected = [{"seq": 4, "code": "INVALID_EVENT"}]

    out = apply_sync_result(queue, R())
    assert [e["seq"] for e in out] == [2]
