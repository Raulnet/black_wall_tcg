#!/usr/bin/env python3
"""Mesure le poids en tokens des fichiers `@`-importés par `CLAUDE.md` racine —
la stance de `resources/deck-baseline/` : une mesure, jamais un seuil choisi.

Approxime le compte de tokens par `len(texte) / 4` (l'estimation standard pour
du texte anglais/français mixte, cohérente avec les chiffres publiés dans le
cadrage de la task-62). Imprime un tableau par fichier et le total.

Usage: tools/docs/context_size.py [--baseline FICHIER.json]
  --baseline compare au relevé précédent (écrit par --write) et affiche le delta.
  --write    écrit le relevé courant dans FICHIER.json (par défaut var/context-size.json).
"""
import argparse
import json
import os
import re

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
CLAUDE_MD = os.path.join(ROOT, "CLAUDE.md")

IMPORT_RE = re.compile(r"^@(\.agent/[\w.-]+\.md)\s*$", re.MULTILINE)


def tokens_of(path):
    with open(path, encoding="utf-8", errors="replace") as f:
        text = f.read()
    return len(text), max(1, round(len(text) / 4))


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--baseline")
    ap.add_argument("--write")
    args = ap.parse_args()

    with open(CLAUDE_MD, encoding="utf-8") as f:
        claude_text = f.read()
    imported = IMPORT_RE.findall(claude_text)

    rows = []
    claude_chars, claude_tokens = tokens_of(CLAUDE_MD)
    rows.append(("CLAUDE.md", claude_chars, claude_tokens))
    total_chars, total_tokens = claude_chars, claude_tokens
    for rel in imported:
        path = os.path.join(ROOT, rel)
        if not os.path.exists(path):
            rows.append((rel, 0, 0))
            continue
        c, t = tokens_of(path)
        rows.append((rel, c, t))
        total_chars += c
        total_tokens += t

    print(f"{'Fichier':<45} {'octets':>10} {'tokens (approx.)':>18}")
    for name, c, t in rows:
        print(f"{name:<45} {c:>10} {t:>18}")
    print(f"{'TOTAL importé par CLAUDE.md':<45} {total_chars:>10} {total_tokens:>18}")

    if args.baseline and os.path.exists(args.baseline):
        with open(args.baseline, encoding="utf-8") as f:
            before = json.load(f)
        print()
        print(f"Avant : {before['total_tokens']} tokens -> maintenant : {total_tokens} tokens "
              f"({total_tokens - before['total_tokens']:+d})")

    if args.write:
        os.makedirs(os.path.dirname(args.write), exist_ok=True)
        with open(args.write, "w", encoding="utf-8") as f:
            json.dump({
                "rows": [{"file": n, "bytes": c, "tokens": t} for n, c, t in rows],
                "total_bytes": total_chars,
                "total_tokens": total_tokens,
            }, f, ensure_ascii=False, indent=2)
        print(f"\nÉcrit {args.write}")


if __name__ == "__main__":
    main()
