"""Model tangki, node, dan event simulasi (deterministik, tanpa waktu nyata)."""

from __future__ import annotations

import random
from dataclasses import dataclass, field
from datetime import datetime, timedelta, timezone

DEFAULT_TANK_CAPACITY_L = 60.0
DEFAULT_TANK_HEIGHT_CM = 30.0
LITERS_PER_CM = DEFAULT_TANK_CAPACITY_L / DEFAULT_TANK_HEIGHT_CM  # 2 L/cm, sesuai CAD
PICKUP_THRESHOLD_PCT = 70.0

START_SIM = datetime(2026, 12, 20, 0, 0, 0, tzinfo=timezone(timedelta(hours=7)))
TICK_MINUTES = 5


def sim_ts(minutes_from_start: int) -> str:
    dt = START_SIM + timedelta(minutes=minutes_from_start)
    return dt.isoformat()


def level_pct_from_cm(level_cm: float, tank_height_cm: float = DEFAULT_TANK_HEIGHT_CM) -> float:
    pct = (tank_height_cm - level_cm) / tank_height_cm * 100.0
    return max(0.0, min(100.0, pct))


def cm_from_liters(liters: float) -> float:
    return liters / LITERS_PER_CM


@dataclass
class DepositEvent:
    seq: int
    ts: str
    card_uid: str
    weight_g: float
    volume_ml: float
    density: float
    water_detected: bool
    accepted: bool
    reject_reason: str | None
    level_before_cm: float
    level_after_cm: float
    device_points: int

    def to_dict(self) -> dict:
        return {
            "seq": self.seq,
            "type": "deposit",
            "ts": self.ts,
            "card_uid": self.card_uid,
            "weight_g": self.weight_g,
            "volume_ml": self.volume_ml,
            "density": self.density,
            "water_detected": self.water_detected,
            "accepted": self.accepted,
            "reject_reason": self.reject_reason,
            "level_before_cm": round(self.level_before_cm, 2),
            "level_after_cm": round(self.level_after_cm, 2),
            "device_points": self.device_points,
        }


@dataclass
class DrainEvent:
    seq: int
    ts: str
    card_uid: str
    level_before_cm: float
    level_after_cm: float
    button_pressed: bool

    def to_dict(self) -> dict:
        return {
            "seq": self.seq,
            "type": "drain",
            "ts": self.ts,
            "card_uid": self.card_uid,
            "level_before_cm": round(self.level_before_cm, 2),
            "level_after_cm": round(self.level_after_cm, 2),
            "button_pressed": self.button_pressed,
        }


@dataclass
class TelemetryEvent:
    seq: int
    ts: str
    level_cm: float
    rssi: int | None = None
    uptime_s: int | None = None

    def to_dict(self) -> dict:
        d = {
            "seq": self.seq,
            "type": "telemetry",
            "ts": self.ts,
            "level_cm": round(self.level_cm, 2),
        }
        if self.rssi is not None:
            d["rssi"] = self.rssi
        if self.uptime_s is not None:
            d["uptime_s"] = self.uptime_s
        return d


@dataclass
class NodeState:
    device_id: str
    secret: str
    swk_code: str
    tank_capacity_l: float = DEFAULT_TANK_CAPACITY_L
    tank_height_cm: float = DEFAULT_TANK_HEIGHT_CM
    level_cm: float = 15.0
    seq: int = 1000
    queue: list[dict] = field(default_factory=list)
    last_sync_minute: int = -999
    next_retry_minute: int | None = None
    stopped: bool = False
    stop_reason: str | None = None
    offline_until_minute: int | None = None
    uptime_s: int = 0
    backoff_attempt: int = 0

    def level_pct(self) -> float:
        return level_pct_from_cm(self.level_cm, self.tank_height_cm)

    def next_seq(self) -> int:
        self.seq += 1
        return self.seq
