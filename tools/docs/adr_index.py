#!/usr/bin/env python3
"""Régénère `docs/adr/README.md` — jamais tenu à la main (la stance de
`tools/rules/` pour l'index du règlement).

Balaie `docs/adr/NNNN-*.md`, lit `Date`/`Statut`/`Titre` de chaque en-tête et
liste les ADR par numéro.

Usage: tools/docs/adr_index.py
"""
import glob
import os
import re

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
ADR_DIR = os.path.join(ROOT, "docs", "adr")

TITLE_RE = re.compile(r"^#\s*ADR\s*(\d{4})\s*—\s*(.+)$", re.MULTILINE)
DATE_RE = re.compile(r"^\*\*Date\*\*\s*:\s*(.+)$", re.MULTILINE)
STATUS_RE = re.compile(r"^\*\*Statut\*\*\s*:\s*(.+)$", re.MULTILINE)


def main():
    entries = []
    for path in sorted(glob.glob(os.path.join(ADR_DIR, "[0-9][0-9][0-9][0-9]-*.md"))):
        with open(path, encoding="utf-8") as f:
            text = f.read()
        tm = TITLE_RE.search(text)
        if not tm:
            continue
        num, title = tm.group(1), tm.group(2).strip()
        dm = DATE_RE.search(text)
        sm = STATUS_RE.search(text)
        entries.append({
            "num": num,
            "title": title,
            "date": dm.group(1).strip() if dm else "—",
            "status": sm.group(1).strip() if sm else "—",
            "file": os.path.basename(path),
        })

    entries.sort(key=lambda e: e["num"])

    lines = []
    lines.append("# ADR — journal des décisions de conception")
    lines.append("")
    lines.append(
        "Index **généré**, jamais tenu à la main (`tools/docs/adr_index.py`, `make adr-index`). "
        "Un ADR par décision, numéroté chronologiquement par date de décision, corps mot pour mot "
        "— la forme est décrite dans [0000](0000-format-des-adr.md)."
    )
    lines.append("")
    lines.append(f"**{len(entries)} ADR.**")
    lines.append("")
    lines.append("| N° | Date | Statut | Titre |")
    lines.append("|---|---|---|---|")
    for e in entries:
        lines.append(f"| [{e['num']}]({e['file']}) | {e['date']} | {e['status']} | {e['title']} |")

    with open(os.path.join(ADR_DIR, "README.md"), "w", encoding="utf-8") as f:
        f.write("\n".join(lines).rstrip("\n") + "\n")

    print(f"Écrit docs/adr/README.md : {len(entries)} ADR")


if __name__ == "__main__":
    main()
