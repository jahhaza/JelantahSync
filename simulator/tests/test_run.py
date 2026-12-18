"""Test integritas simulator (FR-100..105): determinisme dry-run, fraud ber-seed, laporan."""

from __future__ import annotations

import argparse
import json
from pathlib import Path

from run import Simulator

KEYS = "/home/frank/jelantahsync-keys/w2.csv"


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
        swk_csv="docs/data/swk.csv",
        survey_json="docs/data/survey_params.json",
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
