#!/usr/bin/env python3
"""Régénère les polices auto-hébergées du thème Neon Rift (getdesign.md §4).

    python3 tools/design/fetch-fonts.py

Écrit `public/fonts/*.woff2` et `public/css/fonts.css`.

Pourquoi un script plutôt qu'un lien CDN : §4 impose l'auto-hébergement — le projet est
local et non-commercial, une dépendance CDN casserait le fonctionnement hors ligne. Et
pourquoi un script plutôt qu'un téléchargement fait une fois à la main : les URL de
`fonts.gstatic.com` portent un hash de version, donc elles changent. Sans ce fichier, la
prochaine mise à jour de police est une demi-heure d'archéologie.

Sous-ensemble `latin` uniquement : le corpus de cartes est en anglais.
"""

from __future__ import annotations

import pathlib
import re
import urllib.request

# Un UA moderne est nécessaire : l'API renvoie du TTF aux clients qu'elle ne reconnaît pas.
UA = (
    "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 "
    "(KHTML, like Gecko) Chrome/120.0 Safari/537.36"
)

# Les graisses sont celles que le thème utilise réellement (§4) — en ajouter une qui ne
# sert pas coûte un fichier téléchargé à chaque chargement de page.
URL = (
    "https://fonts.googleapis.com/css2?"
    "family=Rajdhani:wght@500;600;700"
    "&family=Inter:wght@400;500"
    "&family=JetBrains+Mono:wght@400;500"
    "&family=Orbitron:wght@600;700&display=swap"
)

HEADER = """/* ============================================================================
 * Polices auto-hébergées — getdesign.md §4.
 *
 * Auto-hébergées et non chargées depuis un CDN : le projet est local et doit
 * fonctionner hors ligne (§4). Sous-ensemble latin uniquement — le corpus de
 * cartes est en anglais, les autres jeux de caractères pèseraient pour rien.
 *
 * Rajdhani = chrome (titres, libellés, boutons) · Inter = corps (prose, règles)
 * JetBrains Mono = données (chiffres, ids) · Orbitron = marque uniquement.
 * Régénérées par tools/design/fetch-fonts.py.
 * ========================================================================== */

"""

ROOT = pathlib.Path(__file__).resolve().parents[2]


def fetch(url: str, binary: bool = False) -> bytes | str:
    request = urllib.request.Request(url, headers={"User-Agent": UA})
    with urllib.request.urlopen(request, timeout=30) as response:
        payload = response.read()

    return payload if binary else payload.decode()


def main() -> None:
    fonts_dir = ROOT / "public" / "fonts"
    fonts_dir.mkdir(parents=True, exist_ok=True)

    blocks = re.findall(r"/\*\s*([\w-]+)\s*\*/\s*(@font-face\s*\{[^}]*\})", fetch(URL))
    faces = []

    for subset, block in blocks:
        if subset != "latin":
            continue

        family = re.search(r"font-family:\s*'([^']+)'", block).group(1)
        weight = re.search(r"font-weight:\s*(\d+)", block).group(1)
        remote = re.search(r"url\((https://[^)]+)\)", block).group(1)

        name = f"{family.lower().replace(' ', '-')}-{weight}.woff2"
        (fonts_dir / name).write_bytes(fetch(remote, binary=True))

        # `unicode-range` n'a plus de sens une fois le seul sous-ensemble latin conservé.
        block = re.sub(r"\n\s*unicode-range:[^;]+;", "", block.replace(remote, f"/fonts/{name}"))
        faces.append(block.strip())
        print(f"  {name}")

    (ROOT / "public" / "css" / "fonts.css").write_text(HEADER + "\n\n".join(faces) + "\n")
    print(f"{len(faces)} polices écrites dans public/fonts/ + public/css/fonts.css")


if __name__ == "__main__":
    main()
