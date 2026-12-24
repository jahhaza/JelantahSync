"""Simulator CLI (FR-100..105): data dari swk.csv + survey_params.json, HMAC esp-node-v1.

Contoh:
  python simulator/run.py --nodes 48 --days 14 --offline-rate 0.2 --fraud-rate 0.05 \
    --base-url http://127.0.0.1:8002 --keys <file dari: php artisan devices:export-keys --output=...> \
    --report-dir <folder laporan> --dry-run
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

from client import SyncClient, SyncResult
from fraud import SCENARIOS, WILD_TAKE_L, WILD_TAKE_PER_WEEK, choose_fraud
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
from protocol import PROTOCOL, build_sync_body, sign, sync_headers
from report import write_report

# Relatif ke root repo, supaya CLI dan test bisa dijalankan dari folder mana pun.
REPO_ROOT = Path(__file__).resolve().parents[1]
DEFAULT_SWK_CSV = str(REPO_ROOT / "docs/data/swk.csv")
DEFAULT_SURVEY_JSON = str(REPO_ROOT / "docs/data/survey_params.json")
BATCH_LIMIT = 50
SYNC_INTERVAL_MIN = 60
OFFLINE_RATE_DEFAULT = 0.0
FRAUD_RATE_DEFAULT = 0.0
DENSITY_MIN, DENSITY_MAX = 0.89, 0.94
MAX_DEPOSIT_ML = 5000
BACKOFF_SECONDS = [1, 2, 4, 8, 15]  # menit, cap 15
MAX_BATCH_PER_ATTEMPT = 20

UID_PREFIX_VENDOR = "04A1"   # DatabaseSeeder W1: sprintf("04A1%04X", vendor_index+1)
UID_COLLECTOR = "04FF0011"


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


def uid_vendor(index: int) -> str:
    return f"{UID_PREFIX_VENDOR}{(index + 1):04X}"


def uid_collector() -> str:
    return UID_COLLECTOR


# Skenario fraud yang valid per tipe event (tidak mencampur tipe).
FRAUD_BY_TYPE = {
    "deposit": ["water_deposit", "overlimit_deposit", "tampered_payload"],
    "drain": ["fake_drain", "tampered_payload"],
}


def pick_fraud_scenario(rng: random.Random, rate: float, event_type: str) -> str | None:
    if rate <= 0.0:
        return None
    if rng.random() < rate:
        return rng.choice(FRAUD_BY_TYPE.get(event_type, []))
    return None


def compute_points(weight_g: float, per_kg: float, accepted: bool) -> int:
    """Poin dari weight_g (setelah round 2 desimal), half-up agar sama dengan PHP round.

    Contoh per_kg=10: 1050 g -> 11, 873.1 g -> 9. Tidak accepted -> 0.
    """
    if not accepted:
        return 0
    return int(weight_g * per_kg / 1000 + 0.5)


def _tamper_body(body: bytes) -> bytes:
    """Ubah 1 byte di tengah body (signature tetap dihitung atas body asli)."""
    if len(body) < 4:
        return body
    b = bytearray(body)
    b[len(b) // 2] ^= 0x01
    return bytes(b)


class Simulator:
    def __init__(self, args):
        self.args = args
        self.rng = random.Random(args.seed)
        self.keys = load_keys(args.keys)
        self.swk = load_swk(args.swk_csv)
        self.survey = load_survey(args.survey_json)

        per_kg_raw = self.survey.get("per_kg", 10)
        if isinstance(per_kg_raw, dict):
            self.per_kg = float(per_kg_raw.get("value", 10))
        else:
            self.per_kg = float(per_kg_raw)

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
            "sent": 0,      # jumlah EVENT terkirim (seq dalam batch yang ack)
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
            "tampered_events": [],
            "queue_left": 0,
        }

        self.client: SyncClient | None = None
        if not args.dry_run:
            self.client = SyncClient(args.base_url)

    def total_ticks(self) -> int:
        return int(self.args.days * 24 * 60 / TICK_MINUTES)

    # ---- backoff exponential ----
    def _backoff_minutes(self, node: NodeState) -> int:
        node.backoff_attempt = min(node.backoff_attempt + 1, len(BACKOFF_SECONDS))
        return BACKOFF_SECONDS[min(node.backoff_attempt - 1, len(BACKOFF_SECONDS) - 1)]

    def _reset_backoff(self, node: NodeState):
        node.backoff_attempt = 0
        node.next_retry_minute = None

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

        scenario = pick_fraud_scenario(self.rng, self.args.fraud_rate, "deposit")
        # Skenario hanya berlaku untuk tipe event deposit
        if scenario == "water_deposit":
            water = True
            accepted = False
            reject_reason = "WATER"
        elif scenario == "overlimit_deposit":
            # accepted=true, volume > normal tapi < max_deposit_ml agar server memicu DEPOSIT_OUTLIER
            volume_ml = round(self.rng.uniform(3000, 4500), 1)
            accepted = True
            reject_reason = None
        elif scenario == "tampered_payload":
            # ditandai untuk diubah 1 byte saat kirim; accepted normal
            pass

        if accepted:
            drop_cm = cm_from_liters(volume_ml / 1000.0)
            level_after = max(0.0, level_before - drop_cm)
        else:
            level_after = level_before

        node.level_cm = level_after
        weight_g = round((volume_ml / 1000.0) * 910, 2)
        pts = compute_points(weight_g, self.per_kg, accepted)
        ev = DepositEvent(
            seq=node.next_seq(),
            ts=sim_ts(minute),
            card_uid=uid_vendor(vendor_index),
            weight_g=weight_g,
            volume_ml=round(volume_ml, 1),
            density=density,
            water_detected=water,
            accepted=accepted,
            reject_reason=reject_reason,
            level_before_cm=round(level_before, 2),
            level_after_cm=round(level_after, 2),
            device_points=pts,
        )
        d = ev.to_dict()
        if scenario == "tampered_payload":
            d["_tampered"] = True
        self._record_fraud(node, d, scenario, minute)
        return d

    def _drain(self, node: NodeState, minute: int):
        level_before = node.level_cm
        scenario = pick_fraud_scenario(self.rng, self.args.fraud_rate, "drain")
        # Skenario hanya berlaku untuk tipe event drain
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
            card_uid=uid_collector(),
            level_before_cm=round(level_before, 2),
            level_after_cm=round(level_after, 2),
            button_pressed=True,
        )
        d = ev.to_dict()
        if scenario == "tampered_payload":
            d["_tampered"] = True
        self._record_fraud(node, d, scenario, minute)
        return d

    def _record_fraud(self, node: NodeState, event: dict, scenario: str | None, minute: int):
        # Hanya catat skenario yang benar-benar berdampak pada event yang dikirim
        if scenario in ("tampered_payload",):
            # tampered_payload dicatat saat mencoba kirim (lihat _attempt_sync), bukan di sini
            return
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
            events.append(self._deposit(node, minute, vendor_index))
        if node.level_pct() >= 70.0:
            events.append(self._drain(node, minute))
        chance = WILD_TAKE_PER_WEEK * TICK_MINUTES / (7 * 24 * 60)
        if self.args.fraud_rate > 0 and self.rng.random() < chance and node.level_cm < node.tank_height_cm:
            # Pengambilan liar tanpa event drain. level_cm = jarak sensor ke minyak, jadi bertambah saat minyak diambil.
            before_cm = node.level_cm
            node.level_cm = min(node.tank_height_cm, before_cm + cm_from_liters(self.rng.uniform(*WILD_TAKE_L)))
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
                    "drop_pct": round((node.level_cm - before_cm) / node.tank_height_cm * 100, 2),
                }
            )
        return events

    # ---- sinkronisasi ----
    def _build_batch(self, queue: list[dict]) -> tuple[list[dict], bool]:
        """Ambil batch pertama (≤BATCH_LIMIT); deteksi apakah ada _tampered."""
        batch = queue[:BATCH_LIMIT]
        tampered = any(e.get("_tampered") for e in batch)
        return batch, tampered

    def _attempt_sync(self, node: NodeState, minute: int):
        if not node.queue:
            return
        batch, tampered = self._build_batch(node.queue)

        if self.args.dry_run:
            self._attempt_sync_dry(node, batch, tampered, minute)
            return

        assert self.client is not None
        result = self._send_with_tampered(node, batch, tampered)
        self._process_sync_result(node, batch, result, minute)

    @staticmethod
    def _wire_events(batch: list[dict]) -> list[dict]:
        """Buang penanda internal `_tampered` sebelum dikirim (server tak mengenalnya)."""
        return [{k: v for k, v in e.items() if k != "_tampered"} for e in batch]

    def _send_with_tampered(self, node: NodeState, batch: list[dict], tampered: bool):
        """Kirim batch. Jika tampered: kirim body diubah 1 byte + signature asli -> 401,
        lalu kirim batch asli dengan signature benar."""
        import httpx

        wire = self._wire_events(batch)
        body = build_sync_body(wire)
        headers = sync_headers(node.device_id, node.secret, body)
        url = f"{self.base_url()}/api/v1/devices/{node.device_id}/sync"

        if tampered:
            # Percobaan 1: body diubah 1 byte, signature body asli -> harapan 401
            try:
                resp = self.client._client.post(url, content=_tamper_body(body), headers=headers)
            except httpx.RequestError:
                resp = None
            if resp is not None and resp.status_code == 401:
                self.summary["http_401"] += 1
            for e in batch:
                if e.get("_tampered"):
                    rec = {
                        "device": node.device_id,
                        "seq": e["seq"],
                        "scenario": "tampered_payload",
                        "ts": e.get("ts") or sim_ts(0),
                    }
                    self.manifest["fraud_scenarios"].append(rec)
                    self.manifest["tampered_events"].append(rec)
            # Percobaan 2: batch asli, signature benar -> proses normal (node tidak berhenti)
            try:
                return self.client.sync(node.device_id, node.secret, wire)
            except httpx.RequestError:
                return SyncResult(0, [], [], [], None, False)

        try:
            return self.client.sync(node.device_id, node.secret, wire)
        except httpx.RequestError:
            return SyncResult(0, [], [], [], None, False)

    def base_url(self) -> str:
        return self.args.base_url

    def _attempt_sync_dry(self, node: NodeState, batch: list[dict], tampered: bool, minute: int):
        batch_seqs = {e["seq"] for e in batch}
        if tampered:
            # Satu percobaan 401 per batch tampered, lalu batch asli di-ack SEMUA
            # (termasuk event tampered) sehingga queue bersih dan tidak ada 401 berulang.
            self.summary["http_401"] += 1
            for e in batch:
                if e.get("_tampered"):
                    rec = {
                        "device": node.device_id,
                        "seq": e["seq"],
                        "scenario": "tampered_payload",
                        "ts": e.get("ts") or sim_ts(minute),
                    }
                    self.manifest["fraud_scenarios"].append(rec)
                    self.manifest["tampered_events"].append(rec)
            ack = [e["seq"] for e in batch]
            node.queue = [e for e in node.queue if e["seq"] not in set(ack)]
            node.last_sync_minute = minute
            node.next_retry_minute = None
            self._reset_backoff(node)
            self.summary["sent"] += len(batch)
            self.summary["ack"] += len(batch)
            return
        ack = [e["seq"] for e in batch]
        node.queue = [e for e in node.queue if e["seq"] not in set(ack)]
        node.last_sync_minute = minute
        node.next_retry_minute = None
        self._reset_backoff(node)
        self.summary["sent"] += len(batch)
        self.summary["ack"] += len(batch)

    def _process_sync_result(self, node: NodeState, batch: list[dict], result, minute: int):
        # Urutan error: 401/403/404/422 -> hentikan node; 429/5xx/network -> retry
        if result.status_code in (401, 403, 404, 422):
            node.stopped = True
            node.stop_reason = str(result.status_code)
            self.manifest["stopped_nodes"].append(node.device_id)
            self.summary["stopped_nodes_count"] += 1
            if result.status_code == 401:
                self.summary["http_401"] += 1
            # Hapus batch dari antrean (periksa sudah diproses server walaupun error klien?)
            # 401/403/404/422: tidak dihapus dari antrean, node berhenti
            return
        if not result.ok or result.status_code in (429, 500, 502, 503, 504):
            # retry dengan backoff exponential
            node.next_retry_minute = minute + self._backoff_minutes(node)
            return
        # Sukses 200: `sent` = jumlah event yang dikirim (ack + duplicate + rejected)
        node.queue = self._apply_sync_result(node.queue, result)
        node.last_sync_minute = minute
        self._reset_backoff(node)
        self.summary["sent"] += len(result.ack) + len(result.duplicate) + len(result.rejected)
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
                # Offline acak: event tetap dibuat dan masuk antrean, hanya sync dilewati
                if node.offline_until_minute is not None and minute >= node.offline_until_minute:
                    node.offline_until_minute = None  # reconnect
                if node.offline_until_minute is None and self.rng.random() < self.args.offline_rate:
                    node.offline_until_minute = minute + self.rng.randint(360, 2160)

                events = self._generate_tick_events(node, minute, idx)
                for ev in events:
                    node.queue.append(ev)
                    self.events_jsonl.append({"device_id": node.device_id, "event": ev})
                    self.summary["generated"] += 1

                is_offline = (
                    node.offline_until_minute is not None and minute < node.offline_until_minute
                )
                is_retry_due = (
                    node.next_retry_minute is not None and minute >= node.next_retry_minute
                )
                due = (not is_offline) and (minute - node.last_sync_minute) >= SYNC_INTERVAL_MIN
                urgent = (not is_offline) and any(e["type"] == "deposit" for e in events)
                if is_retry_due:
                    due = True
                if not is_offline and (due or urgent):
                    # Flush beberapa batch per attempt (max MAX_BATCH_PER_ATTEMPT)
                    for _ in range(MAX_BATCH_PER_ATTEMPT):
                        if not node.queue:
                            break
                        self._attempt_sync(node, minute)
                        if node.stopped:
                            break
                        if len(node.queue) < BATCH_LIMIT:
                            break

        # Flush antrean semua node non-stopped sampai kosong (T-01: 0 hilang).
        for node in self.nodes:
            if node.stopped:
                continue
            # Batas iterasi agar retry 429/5xx di mode nyata tidak menggantung.
            for _ in range(1000):
                if not node.queue or node.stopped:
                    break
                before = len(node.queue)
                self._attempt_sync(node, minute)
                if len(node.queue) >= before:
                    break  # tidak ada kemajuan (server menolak/retry)

        if self.client is not None:
            self.client.close()

        self.summary["generated"] = len(self.events_jsonl)
        self.manifest["generated"] = len(self.events_jsonl)
        self.manifest["sent"] = self.summary["sent"]
        self.manifest["ack"] = self.summary["ack"]
        self.manifest["duplicate"] = self.summary["duplicate"]
        self.manifest["rejected"] = self.summary["rejected"]
        self.manifest["http_401"] = self.summary["http_401"]
        self.manifest["queue_left"] = sum(len(n.queue) for n in self.nodes if not n.stopped)
        self.summary["queue_left"] = self.manifest["queue_left"]
        dt = time.time() - t0
        print(
            f"Selesai {dt:.1f}s: {self.summary['generated']} event, "
            f"{self.summary['sent']} event terkirim, {self.summary['ack']} ack, "
            f"{self.summary['duplicate']} duplikat, {self.summary['rejected']} ditolak, "
            f"{self.summary['http_401']} 401, {self.summary['stopped_nodes_count']} node berhenti"
        )
        self._write_outputs()

    def _write_outputs(self):
        out = Path(self.args.report_dir)
        out.mkdir(parents=True, exist_ok=True)
        # events.jsonl hanya dry-run
        if self.args.dry_run:
            jsonl_path = out / "events.jsonl"
            with open(jsonl_path, "w", encoding="utf-8") as f:
                for rec in self.events_jsonl:
                    f.write(json.dumps(rec, ensure_ascii=False, separators=(",", ":")) + "\n")
        write_report(self.args.report_dir, self.summary, self.manifest)
        print(f"Laporan ditulis ke {self.args.report_dir}/report.md + manifest.json")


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
