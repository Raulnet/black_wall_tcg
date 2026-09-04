#!/usr/bin/env python3
"""Redirige les renvois `x.md#ancre` dont l'ancre a déménagé (task-62, tranche 2).

Usage: tools/docs/redirect_anchors.py SPEC.json

SPEC : {"source": "moteur.md", "moves": {"ancre": "docs/tasks/task-NN-....md"}}
Le chemin de destination est relatif à la RACINE du dépôt — `check_anchors.py`
le résout ainsi depuis n'importe quel fichier citant.
"""
import json
import os
import re
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
EXCLUDE = {'.git', 'node_modules', 'var', 'vendor', 'CardAst'}
EXTS = ('.md', '.php', '.js', '.twig')


def main():
    with open(sys.argv[1], encoding='utf-8') as f:
        spec = json.load(f)
    source = spec['source']
    mapping = spec['moves']
    changed = []
    for dirpath, dirnames, filenames in os.walk(ROOT):
        dirnames[:] = [d for d in dirnames if d not in EXCLUDE]
        for name in filenames:
            if not name.endswith(EXTS):
                continue
            path = os.path.join(dirpath, name)
            with open(path, encoding='utf-8') as f:
                text = f.read()
            out = text
            for anchor, dest in mapping.items():
                pattern = r'(?:[\w./-]*/)?' + re.escape(source) + r'#' + re.escape(anchor) + r'(?![\w-])'
                out = re.sub(pattern, dest + '#' + anchor, out)
            if out != text:
                with open(path, 'w', encoding='utf-8') as f:
                    f.write(out)
                changed.append(os.path.relpath(path, ROOT))
    for p in sorted(changed):
        print('redirigé', p)
    print(len(changed), 'fichier(s)')


if __name__ == '__main__':
    main()
