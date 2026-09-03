#!/usr/bin/env python3
"""Régénère `.agent/mesures.md` comme un INDEX — jamais tenu à la main
(la stance de `tools/docs/adr_index.py`).

Balaie `docs/tasks/task-NN-*.md`, lit la section `## Mesures` de chacun
(déposée par `tools/docs/dissolve_mesures.py --apply`) et liste chaque ancre
`<a id="...">` qu'elle contient — sans dépendre d'un artefact intermédiaire
gitignoré : la source de vérité est le dossier de task lui-même, comme pour
n'importe quel autre lien de ce dépôt.

Usage: tools/docs/measures_index.py
"""
import glob
import os
import re

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
TASKS_DIR = os.path.join(ROOT, "docs", "tasks")
OUT_PATH = os.path.join(ROOT, ".agent", "mesures.md")

ANCHOR_RE = re.compile(r'<a id="([^"]+)"></a>\n?')
DATE_RE = re.compile(r"(202\d-\d\d-\d\d)")
MESURES_HEADING_RE = re.compile(r"^## Mesures\s*$", re.MULTILINE)


def measures_section(text):
    m = MESURES_HEADING_RE.search(text)
    if not m:
        return None
    return text[m.end():]


def main():
    entries = []
    for path in sorted(glob.glob(os.path.join(TASKS_DIR, "task-*.md"))):
        with open(path, encoding="utf-8") as f:
            text = f.read()
        section = measures_section(text)
        if not section:
            continue
        matches = list(ANCHOR_RE.finditer(section))
        for i, m in enumerate(matches):
            anchor = m.group(1)
            start = m.end()
            end = matches[i + 1].start() if i + 1 < len(matches) else len(section)
            body = section[start:end]
            first_line = next((l for l in body.splitlines() if l.strip()), "")
            dm = DATE_RE.search(body)
            entries.append({
                "anchor": anchor,
                "file": os.path.relpath(path, ROOT),
                "title": first_line.strip(),
                "date": dm.group(1) if dm else None,
            })

    entries.sort(key=lambda e: (e["file"], e["anchor"]))

    lines = []
    lines.append("# Index des remesures — `.agent/mesures.md` est un fichier GÉNÉRÉ")
    lines.append("")
    lines.append(
        "Ce fichier ne porte plus aucun texte : depuis la task-62 (2026-09-04, amendement du "
        "2026-09-04), chaque bloc de remesure vit dans le dossier `docs/tasks/task-NN-*.md` de la "
        "task qui l'a produit, sous sa section `## Mesures`, **mot pour mot, ancre conservée** — "
        "la même discipline que `docs/adr/README.md` pour les décisions."
    )
    lines.append("")
    lines.append(
        "**Il n'est PAS `@`-importé par `CLAUDE.md`** (ça n'a jamais changé) et il est désormais "
        "**régénéré**, jamais tenu à la main : `python3 tools/docs/measures_index.py`, à rejouer "
        "après tout déplacement d'un bloc de mesure. Il balaie directement les sections "
        "`## Mesures` des dossiers de task — aucun artefact intermédiaire à conserver. Un lien "
        "externe au dépôt (`mesures.md#duree-cpu-40-3`) reste vrai : cette page le résout vers son "
        "nouveau chez-lui."
    )
    lines.append("")
    lines.append(f"**{len(entries)} ancres.**")
    lines.append("")
    lines.append("| Ancre | Date | Dossier | Titre |")
    lines.append("|---|---|---|---|")
    for e in entries:
        anchor = e["anchor"]
        date = e["date"] or "—"
        target = f"{e['file']}#{anchor}"
        title = e["title"].replace("|", "\\|")
        if len(title) > 100:
            title = title[:97] + "..."
        lines.append(f"| `#{anchor}` | {date} | [{os.path.basename(e['file'])}]({target}) | {title} |")

    with open(OUT_PATH, "w", encoding="utf-8") as f:
        f.write("\n".join(lines).rstrip("\n") + "\n")

    print(f"Écrit {OUT_PATH} : {len(entries)} ancres")


if __name__ == "__main__":
    main()
