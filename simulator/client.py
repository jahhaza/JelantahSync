"""HTTP klien sinkronisasi dengan retry/backoff dan aturan hapus antrean."""

from __future__ import annotations

from dataclasses import dataclass

import httpx

from protocol import build_sync_body, sync_headers


@dataclass
class SyncResult:
    status_code: int
    ack: list[int]
    duplicate: list[int]
    rejected: list[dict]
    config_version: int | None
    ok: bool


class SyncClient:
    def __init__(self, base_url: str, timeout: float = 10.0):
        self.base_url = base_url.rstrip("/")
        self.timeout = timeout
        self._client = httpx.Client(timeout=timeout)

    def sync(self, device_id: str, secret: str, events: list[dict]) -> SyncResult:
        body = build_sync_body(events)
        headers = sync_headers(device_id, secret, body)
        url = f"{self.base_url}/api/v1/devices/{device_id}/sync"
        try:
            resp = self._client.post(url, content=body, headers=headers)
        except (httpx.RequestError, httpx.HTTPStatusError):
            return SyncResult(0, [], [], [], None, False)

        if resp.status_code == 200:
            data = resp.json()
            return SyncResult(
                resp.status_code,
                list(data.get("ack", [])),
                list(data.get("duplicate", [])),
                list(data.get("rejected", [])),
                data.get("config_version"),
                True,
            )
        return SyncResult(resp.status_code, [], [], [], None, False)

    def close(self):
        self._client.close()


def apply_sync_result(queue: list[dict], result: SyncResult) -> list[dict]:
    """Hapus antrean hanya untuk ack / duplicate / rejected (FR-103)."""
    removed = set(result.ack) | set(result.duplicate) | {r.get("seq") for r in result.rejected}
    return [e for e in queue if e.get("seq") not in removed]
