"""tools/demo/jaga_online.py: simulasi diteruskan, bukan diulang dari awal."""

import json
import sys
from datetime import datetime, timedelta
from pathlib import Path

import pytest

sys.path.insert(0, str(Path(__file__).resolve().parents[2] / "tools" / "demo"))
import jaga_online  # noqa: E402

KINI = datetime(2027, 1, 5, 10, 0, tzinfo=jaga_online.WIB)


@pytest.fixture(autouse=True)
def pulihkan(monkeypatch):
    # siapkan() mengganti isi modul simulator; kembalikan supaya tes lain tidak terpengaruh.
    monkeypatch.setattr(jaga_online.model, "START_SIM", jaga_online.model.START_SIM)
    monkeypatch.setattr(jaga_online.run, "load_keys", jaga_online.run.load_keys)


def _status(code: str, seq: int, ts: datetime | None, level=30.0) -> dict:
    return {"code": code, "secret": "x", "seq": seq, "level_cm": level, "ts": ts and ts.isoformat()}


def test_melanjutkan_seq_dan_waktu_hanya_untuk_mesin_simulator(tmp_path):
    akhir = KINI - timedelta(hours=2)
    sim = jaga_online.siapkan([_status("JS-SWK-001", 900, akhir), _status("JS-SWK-003", 50, akhir - timedelta(hours=1))], KINI, "http://x", str(tmp_path), dry_run=True)
    assert sim.nodes[0].level_cm == 30.0
    sim.run()

    kirim = [json.loads(b) for b in (tmp_path / "events.jsonl").read_text(encoding="utf-8").splitlines()]
    assert {k["device_id"] for k in kirim} == {"JS-SWK-001", "JS-SWK-003"}
    assert min(k["event"]["seq"] for k in kirim if k["device_id"] == "JS-SWK-001") == 901
    waktu = [datetime.fromisoformat(k["event"]["ts"]) for k in kirim]
    assert min(waktu) > akhir and max(waktu) <= KINI


def test_tidak_mengirim_kalau_data_sudah_terbaru(tmp_path):
    assert jaga_online.siapkan([_status("JS-SWK-001", 900, KINI - timedelta(minutes=6))], KINI, "http://x", str(tmp_path)) is None
    assert jaga_online.siapkan([], KINI, "http://x", str(tmp_path)) is None


def test_situs_yang_lama_mati_disusul_paling_banyak_tujuh_hari(tmp_path):
    sim = jaga_online.siapkan([_status("JS-SWK-001", 1, KINI - timedelta(days=40))], KINI, "http://x", str(tmp_path), dry_run=True)
    assert sim.total_ticks() * jaga_online.model.TICK_MINUTES <= 7 * 24 * 60
