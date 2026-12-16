#!/usr/bin/env python3
"""build-core-tcg-kit.py — régénère les deux pages autonomes du socle :
   core-tcg-kit.html  (le plateau d'épreuve) et core-tcg-docs.html (la documentation, un exemple par élément).

LE CSS ET LE JS FONT FOI : core-tcg.css, core-tcg-themes.css et core-tcg.js sont les sources.
Chaque page les embarque tels quels (un seul fichier à ouvrir, sans serveur) à partir de son gabarit
*.src.html, où chaque ligne  <!-- build:css fichier -->  ou  <!-- build:js fichier -->
est remplacée par le contenu du fichier nommé.

    python3 build-core-tcg-kit.py
"""
import pathlib
import re

here = pathlib.Path(__file__).resolve().parent


def inline(match: re.Match) -> str:
    kind, name = match.group(1), match.group(2)
    body = (here / name).read_text(encoding="utf-8")
    if kind == "css":
        return f'<style data-file="{name}">\n{body}</style>'
    return f'<script data-file="{name}">\n{body.replace("</script", "<\\/script")}</script>'


for page in ("core-tcg-kit", "core-tcg-docs"):
    src = (here / f"{page}.src.html").read_text(encoding="utf-8")
    out = re.sub(r"<!-- build:(css|js) ([\w.-]+) -->", inline, src)
    (here / f"{page}.html").write_text(out, encoding="utf-8")
    print(f"{page}.html : {len(out.encode('utf-8')) // 1024} Ko")
