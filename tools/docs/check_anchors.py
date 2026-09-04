#!/usr/bin/env python3
"""Vérifie que toute référence `chemin/fichier.md#ancre` du dépôt résout.

Cherche, dans tous les fichiers texte du dépôt (Markdown, PHP, JS/TS ;
`node_modules`, `var`, `.git`, les symlinks d'environnement exclus), les
références de la forme `.../x.md#ancre` — en Markdown (`[texte](chemin#a)`
ou en prose `chemin/fichier.md#ancre`), ou en docblock PHP citant le même
motif. Pour chaque référence dont le chemin cible est un fichier `.md` DU
DÉPÔT (relatif ou reconnaissable), vérifie que l'ancre existe dans ce
fichier — comme balise `<a id="ancre"></a>` explicite, ou comme titre dont
le slug GitHub (minuscule, espaces -> tirets, ponctuation retirée) égale
l'ancre.

Une référence dont le chemin ne pointe vers aucun fichier du dépôt (une URL,
un chemin hors racine) est ignorée : ce script vérifie une PROMESSE interne,
pas un lien externe.

Usage: tools/docs/check_anchors.py [--format=text|json]
Code de sortie : 0 si tout résout, 1 sinon (liste les references cassées).
"""
import glob
import json
import os
import re
import sys
import unicodedata

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

EXCLUDE_DIRS = {
    ".git", "node_modules", "var", "vendor",
    "Resources/Knowledge/CardAst",  # symlink d'environnement
}

TEXT_EXTS = {".md", ".php", ".js", ".ts", ".twig"}

REF_RE = re.compile(
    r'(?<![\w./-])'
    r'((?:[\w./-]*\.md))'
    r'#([\wÀ-ſ-]+)',
    re.UNICODE,
)

ANCHOR_TAG_RE = re.compile(r'<a id="([^"]+)"></a>')
HEADING_RE = re.compile(r'^(#{1,6})\s+(.+?)\s*$', re.MULTILINE)


def should_skip(path):
    parts = path.split(os.sep)
    for p in parts:
        if p in EXCLUDE_DIRS:
            return True
    return False


def slugify(title):
    # slug GitHub simplifié : minuscule, retire markdown emphase/backticks,
    # remplace tout ce qui n'est pas [a-z0-9_ -] par rien, espaces -> tirets
    t = re.sub(r'[`*_]', '', title)
    t = unicodedata.normalize('NFKD', t)
    t = ''.join(c for c in t if not unicodedata.combining(c))
    t = t.lower()
    t = re.sub(r'[^a-z0-9 _-]', '', t)
    t = t.strip().replace(' ', '-')
    return t


def anchors_of(md_path):
    if not os.path.exists(md_path):
        return None
    with open(md_path, encoding="utf-8", errors="replace") as f:
        text = f.read()
    tags = set(ANCHOR_TAG_RE.findall(text))
    slugs = set()
    seen_count = {}
    for m in HEADING_RE.finditer(text):
        s = slugify(m.group(2))
        if s in seen_count:
            seen_count[s] += 1
            s2 = f"{s}-{seen_count[s]}"
            slugs.add(s2)
        else:
            seen_count[s] = 0
        slugs.add(s)
    return tags | slugs


def all_repo_files():
    for dirpath, dirnames, filenames in os.walk(ROOT):
        rel = os.path.relpath(dirpath, ROOT)
        dirnames[:] = [d for d in dirnames if not should_skip(os.path.join(rel, d))]
        for fn in filenames:
            full = os.path.join(dirpath, fn)
            relp = os.path.relpath(full, ROOT)
            if should_skip(relp):
                continue
            _, ext = os.path.splitext(fn)
            if ext in TEXT_EXTS:
                yield relp


def resolve_target(referencing_file, raw_path):
    """Essaie de résoudre raw_path (issu de la regex) vers un fichier du dépôt."""
    if raw_path.startswith("http://") or raw_path.startswith("https://"):
        return None
    candidates = []
    if raw_path.startswith("/"):
        candidates.append(raw_path.lstrip("/"))
    else:
        base_dir = os.path.dirname(referencing_file)
        candidates.append(os.path.normpath(os.path.join(base_dir, raw_path)))
        candidates.append(os.path.normpath(raw_path))
    for c in candidates:
        full = os.path.join(ROOT, c)
        if os.path.isfile(full):
            return c
    # dernier repli : chercher par nom de base n'importe où sous le dépôt
    base = os.path.basename(raw_path)
    if base and "/" not in raw_path:
        matches = glob.glob(os.path.join(ROOT, "**", base), recursive=True)
        matches = [m for m in matches if not should_skip(os.path.relpath(m, ROOT))]
        if len(matches) == 1:
            return os.path.relpath(matches[0], ROOT)
    return None


def main():
    fmt = "json" if "--format=json" in sys.argv else "text"
    anchor_cache = {}
    broken = []
    total_refs = 0

    for relp in all_repo_files():
        full = os.path.join(ROOT, relp)
        try:
            with open(full, encoding="utf-8", errors="replace") as f:
                text = f.read()
        except OSError:
            continue
        for m in REF_RE.finditer(text):
            raw_path, anchor = m.group(1), m.group(2)
            if not raw_path:
                continue
            total_refs += 1
            target = resolve_target(relp, raw_path)
            if target is None:
                continue  # hors dépôt ou introuvable par nom : pas notre périmètre
            if target not in anchor_cache:
                anchor_cache[target] = anchors_of(os.path.join(ROOT, target))
            anchors = anchor_cache[target]
            if anchors is None or anchor not in anchors:
                broken.append({
                    "from": relp, "raw": f"{raw_path}#{anchor}",
                    "target": target, "anchor": anchor,
                })

    if fmt == "json":
        print(json.dumps({"total_refs": total_refs, "broken": broken}, ensure_ascii=False, indent=2))
    else:
        print(f"{total_refs} références .md#ancre trouvées, {len(broken)} cassées")
        for b in broken:
            print(f"  {b['from']}: {b['raw']} (cible {b['target']} n'a pas l'ancre '{b['anchor']}')")

    sys.exit(1 if broken else 0)


if __name__ == "__main__":
    main()
