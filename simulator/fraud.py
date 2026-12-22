"""Skenario kecurangan (FR-103), dipilih oleh RNG ber-seed per setoran."""

from __future__ import annotations

import random

SCENARIOS = [
    "water_deposit",      # setoran berair -> air terdeteksi, ditolak
    "overlimit_deposit",  # setoran berlebihan (outlier volume > ambang)
    "fake_drain",         # drain palsu tanpa penurunan level tangki
    "wild_take",          # pengambilan liar: telemetri level turun tanpa drain
    "tampered_payload",   # payload ditandatangani lalu 1 byte diubah -> 401
]


def choose_fraud(rng: random.Random, rate: float) -> str | None:
    if rate <= 0.0:
        return None
    if rng.random() < rate:
        return rng.choice(SCENARIOS)
    return None
