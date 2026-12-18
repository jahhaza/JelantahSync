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


from model import NodeState
from run import Simulator


def _node(device_id="JS-SWK-001", secret="s"):
    return NodeState(device_id=device_id, secret=secret, swk_code="SWK-001")


def test_process_sync_result_401_stops_node():
    sim = Simulator.__new__(Simulator)
    sim.summary = {"sent": 0, "ack": 0, "duplicate": 0, "rejected": 0,
                   "http_401": 0, "stopped_nodes_count": 0}
    sim.manifest = {"stopped_nodes": []}
    node = _node()
    class R:
        status_code = 401
        ok = False
        ack = []
        duplicate = []
        rejected = []
    sim._process_sync_result(node, [], R(), minute=100)
    assert node.stopped is True
    assert node.stop_reason == "401"


def test_process_sync_result_429_retry():
    sim = Simulator.__new__(Simulator)
    sim.summary = {"sent": 0, "ack": 0, "duplicate": 0, "rejected": 0,
                   "http_401": 0, "stopped_nodes_count": 0}
    node = _node()
    class R:
        status_code = 429
        ok = False
        ack = []
        duplicate = []
        rejected = []
    sim._process_sync_result(node, [], R(), minute=100)
    assert node.stopped is False
    assert node.next_retry_minute is not None
    assert node.next_retry_minute > 100


def test_process_sync_result_200_resets_backoff():
    sim = Simulator.__new__(Simulator)
    sim.summary = {"sent": 0, "ack": 0, "duplicate": 0, "rejected": 0,
                   "http_401": 0, "stopped_nodes_count": 0}
    sim.manifest = {"stopped_nodes": []}
    node = _node()
    node.backoff_attempt = 3
    node.next_retry_minute = 999
    class R:
        status_code = 200
        ok = True
        ack = [1, 2]
        duplicate = [3]
        rejected = [{"seq": 4, "code": "INVALID_EVENT"}]
    sim._process_sync_result(node, [], R(), minute=100)
    assert node.stopped is False
    assert node.backoff_attempt == 0
    assert node.next_retry_minute is None
    assert node.last_sync_minute == 100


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
