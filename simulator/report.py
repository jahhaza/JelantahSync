"""Laporan hasil simulasi: report.md + manifest.json (FR-105)."""

from __future__ import annotations

import json
from pathlib import Path


def write_report(report_dir: str, summary: dict, manifest: dict):
    path = Path(report_dir)
    path.mkdir(parents=True, exist_ok=True)

    md = [
        "# Laporan Simulasi JelantahSync",
        "",
        f"- Seed: {summary['seed']}",
        f"- Node: {summary['nodes']}",
        f"- Hari: {summary['days']}",
        "",
        "## Ringkasan",
        f"- Event dihasilkan: {summary['generated']}",
        f"- Event terkirim: {summary['sent']}",
        f"- Ack: {summary['ack']}",
        f"- Duplikat: {summary['duplicate']}",
        f"- Ditolak (INVALID_EVENT): {summary['rejected']}",
        f"- Respons 401: {summary['http_401']}",
        f"- Node dihentikan (401/403/404/422): {summary['stopped_nodes_count']}",
        f"- Sisa antrean akhir: {summary.get('queue_left', 0)}",
        "",
        "## Skenario kecurangan yang disisipkan",
        "",
    ]
    if manifest["fraud_scenarios"]:
        md.append("| Device | Seq | Skenario | Waktu simulasi |")
        md.append("|--------|-----|----------|----------------|")
        for s in manifest["fraud_scenarios"]:
            md.append(f"| {s['device']} | {s['seq']} | {s['scenario']} | {s['ts']} |")
    else:
        md.append("(tidak ada)")
    (path / "report.md").write_text("\n".join(md) + "\n", encoding="utf-8")

    (path / "manifest.json").write_text(
        json.dumps(manifest, ensure_ascii=False, indent=2) + "\n", encoding="utf-8"
    )
