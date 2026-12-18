"""Simulator CLI (FR-100..105): data dari swk.csv + survey_params.json, HMAC esp-node-v1.

Contoh:
  python simulator/run.py --nodes 48 --days 14 --offline-rate 0.2 --fraud-rate 0.05 \
    --base-url http://127.0.0.1:8002 --keys /home/frank/jelantahsync-keys/w2.csv \
    --report-dir /tmp/opencode/w2-sim --dry-run
"""

from __future__ import annotations

import argparse
import csv
import json
import random
import sys
import time
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))

from client import SyncClient
from fraud import choose_fraud, SCENARIOS
from model import (
    DepositEvent,
    DrainEvent,
    NodeState,
    TelemetryEvent,
    START_SIM,
    TICK_MINUTES,
    cm_from_liters,
    level_pct_from_cm,
    sim_ts,
)
from report import write_report

DEFAULT_SWK_CSV = "docs/data/swk.csv"
DEFAULT_SURVEY_JSON = "docs/data/survey_params.json"
BATCH_LIMIT = 50
SYNC_INTERVAL_MIN = 60
OFFLINE_RATE_DEFAULT = 0.0
FRAUD_RATE_DEFAULT = 0.0
DENSITY_MIN, DENSITY_MAX = 0.89, 0.94
MAX_DEPOSIT_ML = 5000


def load_keys(path: str) -> dict[str, str]:
    keys: dict[str, str] = {}
    with open(path, newline="", encoding="utf-8") as f:
        for row in csv.DictReader(f):
            keys[row["device_code"]] = row["secret"]
    return keys


def load_swk(path: str) -> list[dict]:
    rows: list[dict] = []
    with open(path, newline="", encoding="utf-8") as f:
        for row in csv.DictReader(f):
            rows.append(row)
    return rows


def load_survey(path: str) -> dict:
    with open(path, encoding="utf-8") as f:
        return json.load(f)


def uid_for(vendor_index: int) -> str:
    return f"04{(vendor_index + 1):06X}"  # hex uppercase tanpa pemisah


def collector_uid() -> str:
    return "04FF0000"


class Simulator:
    def __init__(self, args):
        self.args = args
        self.rng = random.Random(args.seed)
        self.keys = load_keys(args.keys)
        self.swk = load_swk(args.swk_csv)
        self.survey = load_survey(args.survey_json)

        self.nodes: list[NodeState] = []
        n = min(args.nodes, len(self.swk))
        for i in range(n):
            row = self.swk[i]
            device_id = f"JS-SWK-{i + 1:03d}"
            secret = self.keys.get(device_id)
            if secret is None:
                raise SystemExit(f"Kunci untuk {device_id} tidak ada di {args.keys}")
            self.nodes.append(
                NodeState(
                    device_id=device_id,
                    secret=secret,
                    swk_code=row["code"],
                    level_cm=self.rng.uniform(15.0, 45.0),
                    seq=self.rng.randint(1, 500),
                )
            )

        self.events_jsonl: list[dict] = []
        self.summary = {
            "seed": args.seed,
            "nodes": len(self.nodes),
            "days": args.days,
            "generated": 0,
            "sent": 0,
            "ack": 0,
            "duplicate": 0,
            "rejected": 0,
            "http_401": 0,
            "stopped_nodes_count": 0,
        }
        self.manifest = {
            "seed": args.seed,
            "nodes": len(self.nodes),
            "days": args.days,
            "generated": 0,
            "sent": 0,
            "ack": 0,
            "duplicate": 0,
            "rejected": 0,
            "http_401": 0,
            "stopped_nodes": [],
            "fraud_scenarios": [],
        }

        self.client: SyncClient | None = None
        if not args.dry_run:
            self.client = SyncClient(args.base_url)

    def total_ticks(self) -> int:
        return int(self.args.days * 24 * 60 / TICK_MINUTES)

    # ---- pembangkit event ----
    def _telemetry(self, node: NodeState, minute: int) -> TelemetryEvent:
        level = node.level_cm + self.rng.uniform(-0.5, 0.5)
        level = max(0.0, min(node.tank_height_cm, level))
        node.level_cm = level
        node.uptime_s += TICK_MINUTES * 60
        return TelemetryEvent(
            seq=node.next_seq(),
            ts=sim_ts(minute),
            level_cm=round(level, 2),
            rssi=self.rng.randint(-90, -40),
            uptime_s=node.uptime_s,
        )

    def _deposit(self, node: NodeState, minute: int, vendor_index: int):
        level_before = node.level_cm
        volume_ml = round(self.rng.uniform(200, 1500), 1)
        density = round(self.rng.uniform(DENSITY_MIN, DENSITY_MAX), 3)
        water = self.rng.random() < 0.05
        accepted = not water and volume_ml <= MAX_DEPOSIT_ML
        reject_reason = None
        if water:
            reject_reason = "WATER"
        elif volume_ml > MAX_DEPOSIT_ML:
            reject_reason = "OVERSIZE"

        scenario = choose_fraud(self.rng, self.args.fraud_rate)
        if scenario == "water_deposit":
            water = True
            accepted = False
            reject_reason = "WATER"
        elif scenario == "overlimit_deposit":
            volume_ml = MAX_DEPOSIT_ML + self.rng.uniform(500, 2000)
            accepted = False
            reject_reason = "OVERSIZE"

        if accepted:
            drop_cm = cm_from_liters(volume_ml / 1000.0)
            level_after = max(0.0, level_before - drop_cm)
        else:
            level_after = level_before

        node.level_cm = level_after
        pts = round((volume_ml / 1000.0) * 10) if accepted else 0
        ev = DepositEvent(
            seq=node.next_seq(),
            ts=sim_ts(minute),
            card_uid=uid_for(vendor_index),
            weight_g=round((volume_ml / 1000.0) * 910, 1),
            volume_ml=round(volume_ml, 1),
            density=density,
            water_detected=water,
            accepted=accepted,
            reject_reason=reject_reason,
            level_before_cm=round(level_before, 2),
            level_after_cm=round(level_after, 2),
            device_points=pts,
        )
        self._record_fraud(node, ev.to_dict(), scenario, minute)
        return ev

    def _drain(self, node: NodeState, minute: int):
        level_before = node.level_cm
        scenario = choose_fraud(self.rng, self.args.fraud_rate)
        fake = scenario == "fake_drain"
        if fake:
            level_after = level_before
        else:
            drained_l = self.rng.uniform(5.0, node.tank_capacity_l * 0.9)
            level_after = min(node.tank_height_cm, level_before + cm_from_liters(drained_l))
        node.level_cm = level_after
        ev = DrainEvent(
            seq=node.next_seq(),
            ts=sim_ts(minute),
            card_uid=collector_uid(),
            level_before_cm=round(level_before, 2),
            level_after_cm=round(level_after, 2),
            button_pressed=True,
        )
        self._record_fraud(node, ev.to_dict(), scenario, minute)
        return ev

    def _record_fraud(self, node: NodeState, event: dict, scenario: str | None, minute: int):
        if scenario:
            self.manifest["fraud_scenarios"].append(
                {
                    "device": node.device_id,
                    "seq": event.get("seq"),
                    "scenario": scenario,
                    "ts": event.get("ts") or sim_ts(minute),
                }
            )

    def _generate_tick_events(self, node: NodeState, minute: int, vendor_index: int) -> list[dict]:
        events: list[dict] = []
        if minute % 6 == 0:
            events.append(self._telemetry(node, minute).to_dict())
        if self.rng.random() < 0.08:
            events.append(self._deposit(node, minute, vendor_index).to_dict())
        if node.level_pct() >= 70.0:
            events.append(self._drain(node, minute).to_dict())
        if self.rng.random() < 0.02:
            drop = self.rng.uniform(2.0, 10.0)
            node.level_cm = max(0.0, node.level_cm - drop)
            scenario = "wild_take"
            events.append(
                TelemetryEvent(
                    seq=node.next_seq(),
                    ts=sim_ts(minute),
                    level_cm=round(node.level_cm, 2),
                    rssi=self.rng.randint(-90, -40),
                    uptime_s=node.uptime_s,
                ).to_dict()
            )
            self.manifest["fraud_scenarios"].append(
                {
                    "device": node.device_id,
                    "seq": events[-1]["seq"],
                    "scenario": scenario,
                    "ts": sim_ts(minute),
                }
            )
        return events

    # ---- sinkronisasi ----
    def _simulate_sync_response(self, node: NodeState, batch: list[dict]) -> dict:
        """Dry-run: server terima semua (200), kecuali tampered_payload -> 401."""
        batch_seqs = {e["seq"] for e in batch}
        tampered = any(
            s["scenario"] == "tampered_payload"
            and s["device"] == node.device_id
            and s["seq"] in batch_seqs
            for s in self.manifest["fraud_scenarios"]
        )
        if tampered:
            # Payload diubah ditandatangani -> server 401; batch asli dikirim ulang
            # dan diterima (tidak hilang). Hanya hitung 401, jangan hentikan node.
            self.summary["http_401"] += 1
            ack = [e["seq"] for e in batch]
            return {"status_code": 401, "tampered": True, "ack": ack,
                    "duplicate": [], "rejected": [], "config_version": 1}
        ack = [e["seq"] for e in batch]
        return {
            "status_code": 200,
            "ack": ack,
            "duplicate": [],
            "rejected": [],
            "config_version": 1,
        }

    def _attempt_sync(self, node: NodeState, minute: int):
        if not node.queue:
            return
        batch = node.queue[:BATCH_LIMIT]
        if self.args.dry_run:
            resp = self._simulate_sync_response(node, batch)
            if resp["status_code"] == 401 and not resp.get("tampered"):
                node.stopped = True
                node.stop_reason = "401 INVALID_SIGNATURE"
                self.manifest["stopped_nodes"].append(node.device_id)
                self.summary["stopped_nodes_count"] += 1
                return
            ack_seqs = set(resp.get("ack", []))
            node.queue = [e for e in node.queue if e["seq"] not in ack_seqs]
            node.last_sync_minute = minute
            node.next_retry_minute = None
            self.summary["sent"] += 1
            self.summary["ack"] += len(resp.get("ack", []))
            self.summary["duplicate"] += len(resp.get("duplicate", []))
            self.summary["rejected"] += len(resp.get("rejected", []))
            return

        assert self.client is not None
        result = self.client.sync(node.device_id, node.secret, batch)
        if not result.ok or result.status_code in (429, 500, 502, 503, 504):
            # backoff: coba lagi setelah 5 menit (waktu simulasi)
            node.next_retry_minute = minute + 5
            return
        if result.status_code in (401, 403, 404, 422):
            node.stopped = True
            node.stop_reason = str(result.status_code)
            self.manifest["stopped_nodes"].append(node.device_id)
            self.summary["stopped_nodes_count"] += 1
            if result.status_code == 401:
                self.summary["http_401"] += 1
            return
        node.queue = self._apply_sync_result(node.queue, result)
        node.last_sync_minute = minute
        node.next_retry_minute = None
        self.summary["sent"] += 1
        self.summary["ack"] += len(result.ack)
        self.summary["duplicate"] += len(result.duplicate)
        self.summary["rejected"] += len(result.rejected)

    @staticmethod
    def _apply_sync_result(queue: list[dict], result) -> list[dict]:
        removed = set(result.ack) | set(result.duplicate) | {r.get("seq") for r in result.rejected}
        return [e for e in queue if e.get("seq") not in removed]

    # ---- jalankan ----
    def run(self):
        total = self.total_ticks()
        dry_suffix = " [dry-run]" if self.args.dry_run else ""
        print(f"Simulasi {len(self.nodes)} node x {self.args.days} hari ({total} tick){dry_suffix}")
        t0 = time.time()
        for minute in range(0, total * TICK_MINUTES, TICK_MINUTES):
            for idx, node in enumerate(self.nodes):
                if node.stopped:
                    continue
                if node.offline_until_minute is not None and minute < node.offline_until_minute:
                    continue
                if node.offline_until_minute is None and self.rng.random() < self.args.offline_rate:
                    node.offline_until_minute = minute + self.rng.randint(360, 2160)

                events = self._generate_tick_events(node, minute, idx)
                for ev in events:
                    node.queue.append(ev)
                    self.events_jsonl.append({"device_id": node.device_id, "event": ev})
                    self.summary["generated"] += 1

                due = (minute - node.last_sync_minute) >= SYNC_INTERVAL_MIN
                urgent = any(e["type"] == "deposit" for e in events)
                if node.next_retry_minute is not None and minute >= node.next_retry_minute:
                    due = True
                if due or urgent:
                    self._attempt_sync(node, minute)

        if self.client is not None:
            self.client.close()

        self.summary["generated"] = len(self.events_jsonl)
        self.manifest["generated"] = len(self.events_jsonl)
        self.manifest["sent"] = self.summary["sent"]
        self.manifest["ack"] = self.summary["ack"]
        self.manifest["duplicate"] = self.summary["duplicate"]
        self.manifest["rejected"] = self.summary["rejected"]
        self.manifest["http_401"] = self.summary["http_401"]
        dt = time.time() - t0
        print(
            f"Selesai {dt:.1f}s: {self.summary['generated']} event, "
            f"{self.summary['ack']} ack, {self.summary['duplicate']} duplikat, "
            f"{self.summary['rejected']} ditolak, {self.summary['http_401']} 401"
        )
        self._write_outputs()

    def _write_outputs(self):
        if not self.args.dry_run:
            return
        out = Path(self.args.report_dir)
        out.mkdir(parents=True, exist_ok=True)
        jsonl_path = out / "events.jsonl"
        with open(jsonl_path, "w", encoding="utf-8") as f:
            for rec in self.events_jsonl:
                f.write(json.dumps(rec, ensure_ascii=False, separators=(",", ":")) + "\n")
        write_report(self.args.report_dir, self.summary, self.manifest)
        print(f"Laporan ditulis ke {self.args.report_dir}/report.md + manifest.json (+ {jsonl_path.name})")


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description="JelantahSync device simulator (esp-node-v1)")
    parser.add_argument("--nodes", type=int, default=48)
    parser.add_argument("--days", type=int, default=14)
    parser.add_argument("--offline-rate", type=float, default=OFFLINE_RATE_DEFAULT)
    parser.add_argument("--fraud-rate", type=float, default=FRAUD_RATE_DEFAULT)
    parser.add_argument("--base-url", type=str, default="http://127.0.0.1:8002")
    parser.add_argument("--seed", type=int, default=42)
    parser.add_argument("--keys", type=str, required=True)
    parser.add_argument("--report-dir", type=str, required=True)
    parser.add_argument("--swk-csv", type=str, default=DEFAULT_SWK_CSV)
    parser.add_argument("--survey-json", type=str, default=DEFAULT_SURVEY_JSON)
    parser.add_argument("--dry-run", action="store_true")
    args = parser.parse_args(argv)

    if not (0.0 <= args.offline_rate <= 1.0):
        parser.error("--offline-rate harus 0..1")
    if not (0.0 <= args.fraud_rate <= 1.0):
        parser.error("--fraud-rate harus 0..1")

    sim = Simulator(args)
    sim.run()
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
