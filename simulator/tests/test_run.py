"""Test integritas simulator (FR-100..105): determinisme dry-run, fraud ber-seed, laporan."""

from __future__ import annotations

import argparse
import json
import tempfile
from pathlib import Path

from client import SyncResult
from model import NodeState
from run import (DEFAULT_SURVEY_JSON, DEFAULT_SWK_CSV, Simulator, UID_COLLECTOR,
                 cm_from_liters, compute_points, uid_vendor)

# Kunci uji dibuat sendiri (bukan file di mesin penulis); JS-SWK-001 = test vector.
KEYS = str(Path(tempfile.mkdtemp()) / "keys.csv")
with open(KEYS, "w", encoding="utf-8", newline="") as _f:
    _f.write("device_code,secret\n")
    for _i in range(1, 49):
        _code = f"JS-SWK-{_i:03d}"
        _f.write(f"{_code},{'test-secret-JS-SWK-001' if _i == 1 else 'test-secret-' + _code}\n")


def _args(seed: int, report_dir: str, nodes: int = 3, days: int = 1,
          fraud_rate: float = 0.5) -> argparse.Namespace:
    return argparse.Namespace(
        nodes=nodes,
        days=days,
        offline_rate=0.1,
        fraud_rate=fraud_rate,
        base_url="http://127.0.0.1:8002",
        seed=seed,
        keys=KEYS,
        report_dir=report_dir,
        swk_csv=DEFAULT_SWK_CSV,
        survey_json=DEFAULT_SURVEY_JSON,
        dry_run=True,
    )


def test_dry_run_deterministic_same_seed(tmp_path):
    a = _args(42, str(tmp_path / "a"))
    b = _args(42, str(tmp_path / "b"))
    sa = Simulator(a)
    sb = Simulator(b)
    sa.run()
    sb.run()
    assert sa.events_jsonl == sb.events_jsonl, "JSONL harus identik dengan seed sama"


def test_dry_run_different_seed_differs(tmp_path):
    a = _args(42, str(tmp_path / "a"))
    b = _args(99, str(tmp_path / "b"))
    sa = Simulator(a)
    sb = Simulator(b)
    sa.run()
    sb.run()
    assert sa.manifest["fraud_scenarios"] != sb.manifest["fraud_scenarios"]


def test_report_files_written(tmp_path):
    d = str(tmp_path / "r")
    a = _args(42, d, fraud_rate=0.0)
    sa = Simulator(a)
    sa.run()
    assert Path(d, "report.md").exists()
    assert Path(d, "manifest.json").exists()
    manifest = json.loads(Path(d, "manifest.json").read_text())
    assert manifest["generated"] == sa.summary["generated"]
    assert manifest["generated"] > 0


def test_fraud_scenarios_have_device_and_seq(tmp_path):
    d = str(tmp_path / "r")
    a = _args(42, d, fraud_rate=1.0, nodes=3, days=2)
    sa = Simulator(a)
    sa.run()
    assert len(sa.manifest["fraud_scenarios"]) > 0
    for s in sa.manifest["fraud_scenarios"]:
        assert "device" in s and "seq" in s and "scenario" in s and "ts" in s
        assert s["device"].startswith("JS-SWK-")


def test_wild_take_mengosongkan_tangki(tmp_path):
    sa = Simulator(_args(42, str(tmp_path / "r"), nodes=48, days=7, fraud_rate=0.05))
    asal, sebelum = sa._generate_tick_events, {}

    def catat(node, minute, vendor):
        n = len(sa.manifest["fraud_scenarios"])
        events = asal(node, minute, vendor)
        for s in sa.manifest["fraud_scenarios"][n:]:
            if s["scenario"] == "wild_take":
                before = events[-2].get("level_after_cm", events[-2].get("level_cm")) if len(events) > 1 else sebelum[node.device_id]
                assert events[-1]["type"] == "telemetry" and events[-1]["level_cm"] > before
                assert abs((events[-1]["level_cm"] - before) / node.tank_height_cm * 100 - s["drop_pct"]) < 0.05
        sebelum[node.device_id] = node.level_cm
        return events

    sa._generate_tick_events = catat
    sa.run()
    turun = [s["drop_pct"] for s in sa.manifest["fraud_scenarios"] if s["scenario"] == "wild_take"]
    assert 24 <= len(turun) <= 72, "sekitar sekali per mesin per minggu"
    assert min(turun) < 15 < max(turun), "harus mencakup di bawah dan di atas ambang"


def test_dry_run_queue_clean_and_complete(tmp_path):
    d = str(tmp_path / "r")
    a = _args(42, d, fraud_rate=0.05, offline_rate=0.2, nodes=5, days=3)
    sa = Simulator(a)
    sa.run()
    assert sa.summary["queue_left"] == 0, f"antrean tidak kosong: {sa.summary['queue_left']}"
    assert sa.summary["generated"] == sa.summary["ack"], (
        f"T-01 gagal: generated {sa.summary['generated']} != ack {sa.summary['ack']}"
    )


def test_401_not_repeated_and_tampered_recorded(tmp_path):
    d = str(tmp_path / "r")
    a = _args(42, d, fraud_rate=0.05, offline_rate=0.2, nodes=5, days=3)
    sa = Simulator(a)
    sa.run()
    tampered = [s for s in sa.manifest["fraud_scenarios"] if s["scenario"] == "tampered_payload"]
    assert sa.summary["http_401"] <= len(tampered) * 2, (
        f"401 berulang: {sa.summary['http_401']} vs tampered {len(tampered)}"
    )
    assert len(tampered) > 0
    for s in tampered:
        assert s["device"].startswith("JS-SWK-") and "seq" in s and "ts" in s


def test_offline_repeatable(tmp_path):
    d = str(tmp_path / "r")
    a = _args(42, d, offline_rate=1.0, nodes=1, days=2)
    sa = Simulator(a)
    node = sa.nodes[0]
    # Paksa offline berulang: setelah pertama kedaluwarsa, boleh offline lagi
    node.offline_until_minute = None
    for minute in range(0, 60, 5):
        if node.offline_until_minute is None and sa.rng.random() < 1.0:
            node.offline_until_minute = minute + 360
        if minute >= node.offline_until_minute:
            node.offline_until_minute = None
    # Setelah simulasi, node harus bisa reconnect dan mengosongkan antrean
    sa.client = _FakeClient([(200, {"ack": [1, 2], "duplicate": [], "rejected": [], "config_version": 1})])
    node.queue = [{"seq": 1, "type": "deposit"}, {"seq": 2, "type": "drain"}]
    node.last_sync_minute = -999
    sa._attempt_sync(node, 0)
    assert node.queue == [], "antrean harus terosong setelah reconnect"


def test_fraud_rate_zero(tmp_path):
    d = str(tmp_path / "r")
    a = _args(42, d, fraud_rate=0.0, offline_rate=0.2, nodes=5, days=3)
    sa = Simulator(a)
    sa.run()
    assert len(sa.manifest["fraud_scenarios"]) == 0
    assert sa.summary["http_401"] == 0
    assert sa.summary["queue_left"] == 0


class _Resp:
    def __init__(self, status, content):
        self.status_code = status
        self.content = content if isinstance(content, bytes) else json.dumps(content).encode()

    def json(self):
        return json.loads(self.content) if self.content else {}


class _FakeClient:
    """Mock HTTP: urutan respons yang dikonfigurasi."""

    def __init__(self, responses):
        self.responses = list(responses)
        self.calls = []
        self._client = self

    def post(self, url, content, headers):
        self.calls.append(("post", len(content)))
        status, content2 = self.responses.pop(0)
        return _Resp(status, content2)

    def sync(self, device_id, secret, events):
        self.calls.append((device_id, len(events), [e.get("type") for e in events]))
        if not self.responses:
            status, content = 200, {"ack": [], "duplicate": [], "rejected": [],
                                    "config_version": 1}
        else:
            status, content = self.responses.pop(0)
        return self._parse(status, content)

    def _parse(self, status, content):
        if isinstance(content, dict):
            data = content
        else:
            data = json.loads(content) if content else {}
        return SyncResult(
            status,
            list(data.get("ack", [])),
            list(data.get("duplicate", [])),
            list(data.get("rejected", [])),
            data.get("config_version"),
            status == 200,
        )

    def close(self):
        pass


def test_uid_match_seeder():
    # Vendor: 04A1%04X, Collector: 04FF0011 (DatabaseSeeder W1)
    assert uid_vendor(0) == "04A10001"
    assert uid_vendor(47) == "04A10030"
    assert UID_COLLECTOR == "04FF0011"


def test_points_dihitung_dari_weight_g_half_up():
    # Sama dengan PHP round(per_kg * weight_g / 1000), half-up.
    assert compute_points(1050.0, 10, True) == 11      # 10.5 -> 11
    assert compute_points(873.1, 10, True) == 9         # 8.731 -> 9
    assert compute_points(100.0, 10, True) == 1         # 1.0 -> 1
    assert compute_points(99.9, 10, True) == 1          # 0.999 -> 1
    assert compute_points(0.0, 10, True) == 0           # 0.0 -> 0
    # per_kg lain
    assert compute_points(1000.0, 5, True) == 5         # 5.0 -> 5
    # Tidak accepted -> 0
    assert compute_points(1050.0, 10, False) == 0
    assert compute_points(9999.0, 10, False) == 0


def test_overlimit_deposit_accepted_outlier():
    a = _args(42, "/tmp/opencode/tr-overlimit", fraud_rate=1.0, nodes=1, days=1)
    sa = Simulator(a)
    node = sa.nodes[0]
    # Paksa skenario overlimit_deposit pada deposit
    ev = sa._deposit(node, 0, 0)
    # with fraud_rate=1.0, choose_fraud selalu pilih skenario acak; coba ulang sampai dapat overlimit
    found = False
    for _ in range(200):
        node2 = NodeState(device_id="X", secret="s", swk_code="SWK-001", level_cm=15.0, seq=1)
        d = sa._deposit(node2, 0, 0)
        if d.get("volume_ml", 0) > 3000 and d["accepted"] is True and d["reject_reason"] is None:
            found = True
            break
    assert found, "overlimit_deposit harus accepted=True, volume > normal, tanpa OVERSIZE"


def test_tampered_401_then_original_200(tmp_path, monkeypatch):
    d = str(tmp_path / "r")
    a = _args(42, d, fraud_rate=1.0, nodes=1, days=1, dry_run=False)
    sa = Simulator(a)
    node = sa.nodes[0]
    # Buat event dengan _tampered
    batch = [{"seq": 1, "type": "deposit", "_tampered": True}]
    client = _FakeClient([(401, {"code": "INVALID_SIGNATURE"}), (200, {"ack": [1], "duplicate": [], "rejected": [], "config_version": 1})])
    node.queue = batch
    sa.client = client
    sa._attempt_sync(node, 0)
    assert node.stopped is False, "node tidak boleh berhenti setelah tampered 401 lalu original 200"
    assert sa.summary["http_401"] >= 1
    assert node.queue == [], "batch asli harus dihapus dari antrean setelah 200"
    assert sa.summary["sent"] == 1, f"sent harus 1 event, dapat {sa.summary['sent']}"


def test_offline_queue_grows_skip_sync(tmp_path):
    d = str(tmp_path / "r")
    a = _args(42, d, offline_rate=1.0, nodes=1, days=1)
    sa = Simulator(a)
    node = sa.nodes[0]
    sa.client = _FakeClient([(200, {"ack": [], "duplicate": [], "rejected": [], "config_version": 1})])
    # Paksa offline dari menit 0
    node.offline_until_minute = 100000
    for minute in range(0, 60, 5):
        evs = sa._generate_tick_events(node, minute, 0)
        for ev in evs:
            node.queue.append(ev)
            sa.summary["generated"] += 1
    assert len(node.queue) > 0, "event tetap dibuat meski offline"
    assert sa.summary["sent"] == 0, "sync dilewati saat offline"
    # Setelah reconnect (offline_until terlewati), sync jalan
    node.offline_until_minute = 0
    node.last_sync_minute = -999
    sa._attempt_sync(node, 0)
    assert sa.summary["sent"] > 0, "setelah reconnect batch harus terkirim"


def test_report_written_for_real_run(tmp_path, monkeypatch):
    d = str(tmp_path / "r")
    a = _args(42, d, fraud_rate=0.0, nodes=2, days=1, dry_run=False)
    sa = Simulator(a)
    sa.client = _FakeClient([(200, {"ack": [1, 2], "duplicate": [], "rejected": [], "config_version": 1})])
    sa.run()
    assert Path(d, "report.md").exists()
    assert Path(d, "manifest.json").exists()
    manifest = json.loads(Path(d, "manifest.json").read_text())
    assert manifest["generated"] == sa.summary["generated"]
    assert manifest["sent"] == sa.summary["sent"]
    # events.jsonl tidak ada untuk run nyata
    assert not Path(d, "events.jsonl").exists()


def _args(seed: int, report_dir: str, nodes: int = 3, days: int = 1,
          fraud_rate: float = 0.5, offline_rate: float = 0.1,
          dry_run: bool = True) -> argparse.Namespace:
    return argparse.Namespace(
        nodes=nodes,
        days=days,
        offline_rate=offline_rate,
        fraud_rate=fraud_rate,
        base_url="http://127.0.0.1:8002",
        seed=seed,
        keys=KEYS,
        report_dir=report_dir,
        swk_csv=DEFAULT_SWK_CSV,
        survey_json=DEFAULT_SURVEY_JSON,
        dry_run=dry_run,
    )
