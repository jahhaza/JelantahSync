"""Stub endpoint DSS (PRD 8.3). Semua mengembalikan 501 NOT_IMPLEMENTED."""

from __future__ import annotations

from fastapi import APIRouter
from fastapi.responses import JSONResponse

router = APIRouter()

_STUBS = {
    "placement": "DSS-01",
    "swk-priority": "DSS-02",
    "incentive-sim": "DSS-03",
    "quality-grade": "DSS-04",
}


def _not_implemented(ref: str):
    return JSONResponse(status_code=501, content={"code": "NOT_IMPLEMENTED", "ref": ref})


# TODO(DSS-01): implementasi penempatan mesin (MCLP) di Fase 3
# TODO(DSS-02): implementasi skor prioritas SWK di Fase 3
# TODO(DSS-03): implementasi simulasi insentif poin di Fase 3
# TODO(DSS-04): implementasi penilaian mutu jelantah multi-sensor di Fase 3

for _path, _ref in _STUBS.items():

    @router.post(f"/dss/{_path}")
    def _stub():  # noqa: D401 - handler dinamis untuk stub
        return _not_implemented(_ref)
