#!/usr/bin/env python3
"""Redirige les renvois `x.md#ancre` dont l'ancre a déménagé (task-62, tranche 2).

Usage: tools/docs/redirect_anchors.py SPEC.json

SPEC : {"source": "moteur.md", "source_path": ".agent/moteur.md",
        "moves": {"ancre": "docs/tasks/task-NN-....md"}}
Le chemin de destination est relatif à la RACINE du dépôt — `check_anchors.py`
le résout ainsi depuis n'importe quel fichier citant.

Correctifs de la task-146 : `ROOT` remontait d'un répertoire de trop peu depuis que le
script vit sous `tools/docs/` (il balayait `tools/` seul) ; les copies de dépôt que sont
les worktrees d'agent sont exclues, comme dans `check_anchors.py` ; et quand `source_path`
est donné, un renvoi RELATIF (`../../.agent/moteur.md#a` dans un lien Markdown, ou
`moteur.md#a` depuis `.agent/`) est réécrit RELATIF au fichier citant, pour qu'un lien
rendu reste un lien qui mène quelque part — un renvoi écrit depuis la racine
(`.agent/moteur.md#a` dans un docblock) reste écrit depuis la racine.
"""
import json
import os
import re
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
EXCLUDE = {'.git', 'node_modules', 'var', 'vendor', 'CardAst', 'worktrees'}
EXTS = ('.md', '.php', '.js', '.twig')


def main():
    with open(sys.argv[1], encoding='utf-8') as f:
        spec = json.load(f)
    source = spec['source']
    source_path = spec.get('source_path')
    mapping = spec['moves']
    changed = []
    counts = {}
    for dirpath, dirnames, filenames in os.walk(ROOT):
        dirnames[:] = [d for d in dirnames if d not in EXCLUDE]
        for name in filenames:
            if not name.endswith(EXTS):
                continue
            path = os.path.join(dirpath, name)
            with open(path, encoding='utf-8') as f:
                text = f.read()
            out = text
            citing_dir = os.path.relpath(dirpath, ROOT)
            hits = 0
            for anchor, dest in mapping.items():
                pattern = r'(?<![\w./-])([\w./-]*/)?' + re.escape(source) + r'#' + re.escape(anchor) + r'(?![\w-])'

                def repl(m, dest=dest, anchor=anchor):
                    written = (m.group(1) or '') + source
                    resolved = os.path.normpath(os.path.join(citing_dir, written))
                    if source_path and resolved == os.path.normpath(source_path):
                        return os.path.relpath(dest, citing_dir) + '#' + anchor
                    return dest + '#' + anchor

                out, n = re.subn(pattern, repl, out)
                hits += n
            if out != text:
                ext = os.path.splitext(name)[1]
                counts[ext] = counts.get(ext, 0) + hits
                with open(path, 'w', encoding='utf-8') as f:
                    f.write(out)
                changed.append(os.path.relpath(path, ROOT))
    for p in sorted(changed):
        print('redirigé', p)
    print(len(changed), 'fichier(s)')
    for ext, n in sorted(counts.items()):
        print(f'  {ext} : {n} renvoi(s) réécrit(s)')


if __name__ == '__main__':
    main()
