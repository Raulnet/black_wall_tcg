#!/usr/bin/env python3
"""Mesure ce que le harness charge comme contexte auto-importé — par `CLAUDE.md` racine, et
par RÉPERTOIRE DE TRAVAIL depuis la task-153.

Deux lectures, une source :

1. **la racine** (le tableau historique de la task-62) : `CLAUDE.md` et chacun de ses
   `@`-imports, fichier par fichier ;
2. **par répertoire** (`--cwd DIR`, répétable) : la CHAÎNE des `CLAUDE.md` de la racine
   jusqu'à `DIR` — le harness les charge tous quand on travaille là —, plus leurs `@`-imports
   résolus relativement au fichier qui les porte, récursivement. Chaque fichier est compté
   **une fois** même s'il est importé deux fois sur la chaîne. Sans `--cwd`, le défaut est
   chaque répertoire du dépôt qui porte un `CLAUDE.md` (fichiers suivis ou non ignorés par
   git), les fixtures de `tools/rules/*/fixtures/` exclues : ce sont des jeux d'essai, aucune
   session n'y travaille.

La colonne « octets » compte des CARACTÈRES (`len(texte)`), comme depuis la task-62 et comme
la limite de l'outil (« over the 150.0k-char total limit »). Les tokens sont approximés par
`len(texte) / 4`.

**`--limit N` est la garde de la task-153**, et `N` n'est pas un seuil choisi ici : c'est la
limite que le harness imprime lui-même (`make context-check`, `CONTEXT_LIMIT ?= 150000`). Le
script sort en code non nul si un répertoire la dépasse.

**Ce que la garde suppose, et qui n'est pas mesurable de l'intérieur** : on ne sait pas si
l'outil compte un `CLAUDE.md` de sous-répertoire dans le MÊME total de 150 k que la racine ou
dans un budget à part. La garde prend le PIRE CAS — la somme de la chaîne — ; si un jour le
message de l'outil prouve le contraire, elle se relâche par une ligne, pas l'inverse.

Sans `--limit`, c'est une mesure sans verdict (`make context-size`) : la stance de
`resources/deck-baseline/`.

Usage: tools/docs/context_size.py [--cwd DIR]... [--limit N] [--baseline F.json] [--write F.json]
  --baseline compare au relevé précédent (écrit par --write) et affiche le delta (racine).
  --write    écrit le relevé courant (racine et répertoires) dans F.json.
"""
import argparse
import json
import os
import re
import subprocess
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
CLAUDE_MD = os.path.join(ROOT, "CLAUDE.md")

IMPORT_RE = re.compile(r"^@(\S+\.md)\s*$")
FIXTURES_RE = re.compile(r"^tools/rules/[^/]+/fixtures/")


def read(path):
    with open(path, encoding="utf-8", errors="replace") as f:
        return f.read()


def size_of(path):
    n = len(read(path))
    return n, max(1, round(n / 4))


def imports_of(path):
    """Les `@chemin.md` d'un fichier, hors blocs de code, résolus relativement à lui."""
    found, fenced = [], False
    for line in read(path).splitlines():
        if line.lstrip().startswith("```"):
            fenced = not fenced
            continue
        m = None if fenced else IMPORT_RE.match(line)
        if m:
            found.append(os.path.normpath(os.path.join(os.path.dirname(path), m.group(1))))
    return found


def expand(path, seen, order):
    """Ajoute `path` puis ses imports (récursivement) à `order`, chacun une seule fois."""
    if path in seen or not os.path.exists(path):
        return
    seen.add(path)
    order.append(path)
    for child in imports_of(path):
        expand(child, seen, order)


def chain_of(rel_dir):
    """Les `CLAUDE.md` de la racine jusqu'à `rel_dir` inclus, de haut en bas."""
    parts = [] if rel_dir in ("", ".") else rel_dir.strip("/").split("/")
    chain = []
    for i in range(len(parts) + 1):
        candidate = os.path.join(ROOT, *parts[:i], "CLAUDE.md")
        if os.path.exists(candidate):
            chain.append(candidate)
    return chain


def loaded_in(rel_dir):
    seen, order = set(), []
    for claude in chain_of(rel_dir):
        expand(claude, seen, order)
    return order


def carrier_dirs():
    out = subprocess.run(
        ["git", "-C", ROOT, "ls-files", "--cached", "--others", "--exclude-standard",
         "CLAUDE.md", "*/CLAUDE.md"],
        capture_output=True, text=True, check=True,
    ).stdout.split()
    dirs = {os.path.dirname(p) or "." for p in out if not FIXTURES_RE.match(p)}
    return sorted(dirs, key=lambda d: (d != ".", d))


def rel(path):
    return os.path.relpath(path, ROOT)


def root_table():
    rows = []
    for path in loaded_in("."):
        c, t = size_of(path)
        rows.append((rel(path), c, t))
    print(f"{'Fichier':<45} {'octets':>10} {'tokens (approx.)':>18}")
    for name, c, t in rows:
        print(f"{name:<45} {c:>10} {t:>18}")
    total_c, total_t = sum(r[1] for r in rows), sum(r[2] for r in rows)
    print(f"{'TOTAL importé par CLAUDE.md':<45} {total_c:>10} {total_t:>18}")
    return rows, total_c, total_t


def dir_table(dirs, limit):
    results, over = [], []
    print()
    print(f"{'Répertoire de travail':<45} {'fichiers':>8} {'octets':>10} {'tokens':>8}  verdict")
    for d in dirs:
        files = loaded_in(d)
        chars = sum(size_of(f)[0] for f in files)
        verdict = ""
        if limit is not None:
            verdict = "DÉPASSE" if chars > limit else "ok"
            if chars > limit:
                over.append(d)
        print(f"{d:<45} {len(files):>8} {chars:>10} {round(chars / 4):>8}  {verdict}")
        results.append({"dir": d, "files": [rel(f) for f in files], "bytes": chars})
    return results, over


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--cwd", action="append", help="répertoire de travail (répétable)")
    ap.add_argument("--limit", type=int, help="sortie non nulle si un répertoire dépasse N")
    ap.add_argument("--baseline")
    ap.add_argument("--write")
    args = ap.parse_args()

    rows, total_c, total_t = root_table()
    dirs = [d.rstrip("/") or "." for d in args.cwd] if args.cwd else carrier_dirs()
    results, over = dir_table(dirs, args.limit)

    if args.baseline and os.path.exists(args.baseline):
        before = json.load(open(args.baseline, encoding="utf-8"))
        print(f"\nAvant : {before['total_tokens']} tokens -> maintenant : {total_t} tokens "
              f"({total_t - before['total_tokens']:+d})")

    if args.write:
        os.makedirs(os.path.dirname(args.write) or ".", exist_ok=True)
        with open(args.write, "w", encoding="utf-8") as f:
            json.dump({
                "rows": [{"file": n, "bytes": c, "tokens": t} for n, c, t in rows],
                "total_bytes": total_c,
                "total_tokens": total_t,
                "dirs": results,
            }, f, ensure_ascii=False, indent=2)
        print(f"\nÉcrit {args.write}")

    if args.limit is not None:
        worst = max(results, key=lambda r: r["bytes"])
        print(f"\nPire répertoire : {worst['dir']} ({worst['bytes']} / {args.limit})")
        if over:
            print(f"ÉCHEC : {len(over)} répertoire(s) au-dessus de {args.limit} : {', '.join(over)}",
                  file=sys.stderr)
            return 1
    return 0


if __name__ == "__main__":
    sys.exit(main())
