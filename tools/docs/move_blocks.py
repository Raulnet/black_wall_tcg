#!/usr/bin/env python3
"""Déplace des blocs d'un fichier `@`-importé vers un ADR ou un dossier de task.

Écrit pour la tranche 2 de la task-62. Le point de ce script est qu'un corps
d'ADR ou un bloc déménagé n'est **jamais** retapé à la main : il est découpé
par plage de lignes dans une COPIE de l'original (`var/task62-orig/`) et
recopié tel quel. Seul l'en-tête d'un ADR est composé.

La seule transformation appliquée au corps est le retrait du **préfixe
d'indentation commun** (un bloc niché dans un item de liste porte six espaces
qui font de lui un bloc de code une fois sorti de sa liste). Les marques de
citation `> `, les puces, les tableaux et les ancres `<a id>` sont intacts.

Usage: tools/docs/move_blocks.py SPEC.json [--orig var/task62-orig]

Format du SPEC : une liste d'objets.

  {"kind": "adr", "num": "0001", "title": "…", "date": "2026-08-16",
   "statut": "acceptée", "decideur": "Raulnet", "task": "docs/tasks/…md",
   "contexte": "…", "decision": "…", "consequences": ["…", "…"],
   "source": "moteur.md", "ranges": [[26, 36]]}

  {"kind": "task", "file": "docs/tasks/task-33-offre-add-ready.md",
   "source": "moteur.md", "ranges": [[99, 105]], "heading": "### …"}

  {"kind": "file", "file": "src/Plugin/Riftbound/.agent/moteur/01-….md",
   "source": "moteur.md", "ranges": [[1, 78]], "header": "# …\n\n> …"}

Le genre `file` (task-146) écrit un fichier NEUF : l'en-tête composé, une ligne marqueur
(`MARKER`), puis la plage recopiée À L'OCTET — ni dédentation ni `strip`, pour que la
concaténation des corps dans l'ordre du SPEC rende l'original. Sa seule transformation est le
RECALCUL des liens Markdown relatifs (`](../docs/…)`) : un lien écrit depuis `.agent/` ne résout
plus depuis le répertoire d'arrivée, et `check_anchors.py` ignore un chemin qui sort du dépôt au
lieu de le signaler — un lien cassé y serait donc silencieux. Aucun texte, aucune ancre, aucun
numéro ne bouge. `--verify` relit chaque destination et la compare à la plage (liens recalculés).
"""
import argparse
import json
import os
import re
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

JOURNAL = "## Journal des .agent"
JOURNAL_NOTE = (
    "Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 "
    "(task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré."
)


def slice_of(lines, ranges):
    out = []
    for start, end in ranges:
        out.extend(lines[start - 1:end])
    return out


def dedent(block):
    prefixes = [len(l) - len(l.lstrip(" ")) for l in block if l.strip()]
    if not prefixes:
        return block
    n = min(prefixes)
    if n == 0:
        return block
    return [l[n:] if l.strip() else l for l in block]


def read_orig(orig_dir, source):
    path = os.path.join(ROOT, orig_dir, source)
    with open(path, encoding="utf-8") as f:
        return f.read().split("\n")


def write_adr(entry, body, commit):
    num = entry["num"]
    slug = entry["file"] if "file" in entry else None
    if slug is None:
        raise SystemExit(f"ADR {num} sans clef `file`")
    path = os.path.join(ROOT, "docs", "adr", slug)
    cons = "\n".join(f"- {c}" for c in entry.get("consequences", []))
    ranges = ", ".join(f"lignes {a}–{b}" for a, b in entry["ranges"])
    text = f"""# ADR {num} — {entry['title']}

**Date** : {entry['date']}
**Statut** : {entry.get('statut', 'acceptée')}
**Décideur** : {entry['decideur']}
**Task** : `{entry['task'].strip('`')}`

## Contexte

{entry['contexte']}

## Décision

{entry['decision']}

## Conséquences

{cons}

## Corps

{body}

## Origine

`.agent/{entry['source']}` ({ranges}), au commit `{commit}` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
"""
    with open(path, "w", encoding="utf-8") as f:
        f.write(text)
    return path


def append_task(entry, body):
    path = os.path.join(ROOT, entry["file"])
    with open(path, encoding="utf-8") as f:
        text = f.read()
    heading = entry.get("heading")
    chunk = (f"\n{heading}\n\n{body}\n" if heading else f"\n{body}\n")
    if JOURNAL in text:
        text = text.rstrip("\n") + "\n" + chunk
    else:
        text = text.rstrip("\n") + f"\n\n{JOURNAL}\n\n{JOURNAL_NOTE}\n" + chunk
    with open(path, "w", encoding="utf-8") as f:
        f.write(text.rstrip("\n") + "\n")
    return path


MARKER = "<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->"
LINK_RE = re.compile(r"\]\(([^)\s]+)\)")


def rebase_links(lines, old_dir, new_dir):
    """Recalcule les cibles RELATIVES des liens Markdown d'un répertoire à l'autre."""
    def fix(m):
        target = m.group(1)
        if target.startswith(("http://", "https://", "#", "/", "mailto:")):
            return m.group(0)
        path, sep, frag = target.partition("#")
        if not path:
            return m.group(0)
        absolute = os.path.normpath(os.path.join(old_dir, path))
        return "](" + os.path.relpath(absolute, new_dir) + sep + frag + ")"
    return [LINK_RE.sub(fix, line) for line in lines]


def file_body(entry, lines):
    """La plage recopiée, liens recalculés, sans le moindre autre changement."""
    block = slice_of(lines, entry["ranges"])
    old_dir = os.path.dirname(os.path.join(".agent", entry["source"]))
    new_dir = os.path.dirname(entry["file"])
    return "\n".join(rebase_links(block, old_dir, new_dir)) + "\n"


def write_file(entry, lines):
    path = os.path.join(ROOT, entry["file"])
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, "w", encoding="utf-8") as f:
        f.write(entry["header"].rstrip("\n") + "\n\n" + MARKER + "\n" + file_body(entry, lines))
    return path


def verify_file(entry, lines):
    path = os.path.join(ROOT, entry["file"])
    with open(path, encoding="utf-8") as f:
        text = f.read()
    if MARKER + "\n" not in text:
        return f"{entry['file']} : marqueur d'en-tête absent"
    body = text.split(MARKER + "\n", 1)[1]
    return None if body == file_body(entry, lines) else f"{entry['file']} : corps différent de la plage"


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("spec")
    ap.add_argument("--orig", default="var/task62-orig")
    ap.add_argument("--commit", default="2525407")
    ap.add_argument("--verify", action="store_true", help="relit les destinations `file` sans rien écrire")
    args = ap.parse_args()

    with open(args.spec, encoding="utf-8") as f:
        spec = json.load(f)

    cache = {}
    written = []
    for entry in spec:
        source = entry["source"]
        if source not in cache:
            cache[source] = read_orig(args.orig, source)
        if entry["kind"] == "file":
            if args.verify:
                problem = verify_file(entry, cache[source])
                print(problem or f"OK {entry['file']}")
                if problem:
                    written.append(None)
                continue
            written.append(write_file(entry, cache[source]))
            continue
        block = slice_of(cache[source], entry["ranges"])
        body = "\n".join(dedent(block)).strip("\n")
        if entry["kind"] == "adr":
            written.append(write_adr(entry, body, args.commit))
        elif entry["kind"] == "task":
            written.append(append_task(entry, body))
        else:
            raise SystemExit(f"kind inconnu : {entry['kind']}")

    if args.verify:
        sys.exit(1 if written else 0)
    for p in written:
        print("écrit", os.path.relpath(p, ROOT))
    print(f"{len(written)} destination(s)")


if __name__ == "__main__":
    main()
