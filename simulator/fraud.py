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


# Pengambilan liar (wild_take), ditetapkan 25 Des 2026 SEBELUM T-03 dijalankan. Jangan disetel mengikuti hasil uji.
# Keduanya ASUMSI, karena belum ada data lapangan:
# - Frekuensi: rata-rata sekali per mesin per minggu. Cukup jarang supaya pengisian tangki tetap wajar,
#   cukup sering untuk sekitar 95 sampel dalam uji 48 mesin x 14 hari.
# - Ukuran: 4-20 L, dari jeriken kecil sampai satu jeriken besar. Tetap 4-20 L walau tangki diganti 60 L pada 26 Des 2026,
#   karena yang membatasi adalah wadah pelakunya. Sengaja mencakup yang di bawah ambang deteksi 15% (9 L), supaya yang lolos ikut terukur.
WILD_TAKE_PER_WEEK = 1.0
WILD_TAKE_L = (4.0, 20.0)


def choose_fraud(rng: random.Random, rate: float) -> str | None:
    if rate <= 0.0:
        return None
    if rng.random() < rate:
        return rng.choice(SCENARIOS)
    return None
