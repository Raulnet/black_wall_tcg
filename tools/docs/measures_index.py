#!/usr/bin/env python3
"""Régénère `.agent/mesures.md` comme un INDEX — jamais tenu à la main
(la stance de `tools/docs/adr_index.py`).

Lit `docs/tasks/task-62-alleger-le-contexte-auto-charge/mesures-dissolve-map.json`
(écrit par `tools/docs/dissolve_mesures.py --apply`, TRACKÉ — contrairement à un
artefact de `var/`, c'est la trace de ce que la task-62 a déplacé) et émet, pour
chacune des 175 ancres d'origine, une ligne portant SA PROPRE balise `<a id>` — un
lien externe au dépôt qui cite encore `mesures.md` suivi d'un identifiant d'ancre (src/ compris, hors
périmètre de cette task) résout donc toujours, ici, vers le dossier réel.

Usage: tools/docs/measures_index.py
"""
import json
import os

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
MAP_PATH = os.path.join(ROOT, "docs", "tasks", "task-62-alleger-le-contexte-auto-charge",
                         "mesures-dissolve-map.json")
OUT_PATH = os.path.join(ROOT, ".agent", "mesures.md")


def main():
    with open(MAP_PATH, encoding="utf-8") as f:
        data = json.load(f)

    resolved = [b for b in data["blocks"] if b["file"]]
    orphans = [b for b in data["blocks"] if not b["file"]]
    resolved.sort(key=lambda b: (b["file"], b["anchor"]))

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
        "après tout `tools/docs/dissolve_mesures.py --apply`. Source : "
        "`docs/tasks/task-62-.../mesures-dissolve-map.json`, tracké."
    )
    lines.append("")
    lines.append(f"**{len(resolved)} ancres résolues, {len(orphans)} sans task identifiée.**")
    lines.append("")
    lines.append(
        "**Chaque entrée porte SA PROPRE ancre `<a id>`, identique à l'ancienne** — un lien du "
        "dépôt qui cite encore `mesures.md` suivi d'un identifiant d'ancre (src/ compris, hors périmètre de cette task) "
        "résout donc toujours ici, sur la ligne qui renvoie au dossier réel."
    )
    for b in resolved:
        anchor = b["anchor"]
        date = b["date"] or "—"
        target = f"{b['file']}#{anchor}"
        title = (b["title"] or "").replace("`", "'")
        if len(title) > 120:
            title = title[:117] + "..."
        lines.append("")
        lines.append(f'<a id="{anchor}"></a>**`#{anchor}`** ({date}) → [{target}]({target}) — {title}')

    if orphans:
        lines.append("")
        lines.append("## Blocs sans task identifiée")
        lines.append("")
        lines.append(
            "Le déménagement n'a pas pu associer ces blocs à un dossier de task. Leur texte reste "
            "ici, en entier, pour ne rien perdre — à reclasser à la main."
        )
        for b in orphans:
            lines.append("")
            lines.append(f'<a id="{b["anchor"]}"></a>')
            lines.append(b.get("orphan_body", "").rstrip("\n"))

    with open(OUT_PATH, "w", encoding="utf-8") as f:
        f.write("\n".join(lines).rstrip("\n") + "\n")

    print(f"Écrit {OUT_PATH} : {len(resolved)} ancres résolues, {len(orphans)} orphelines")


if __name__ == "__main__":
    main()
