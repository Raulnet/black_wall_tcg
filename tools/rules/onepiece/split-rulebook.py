#!/usr/bin/env python3
"""Découpe les Règles complètes de One Piece Card Game en UN FICHIER PAR CHAPITRE.

« Ne jamais lire le règlement en entier » se tient par la STRUCTURE : une lecture qui saute l'index
coûte un chapitre, pas le document. Chaque fichier est une COPIE MOT POUR MOT de son chapitre —
titre `## N. Titre` compris, avec l'espacement du document (une ligne vide entre deux entrées) —,
précédée d'un bandeau généré. Le fichier unique reste la SEULE source : on ne corrige jamais un
fichier de `sections/`, on régénère.

- **Le nom** : le numéro sur deux chiffres et le titre en minuscules, sans accents, mots joints par
  des tirets (`07-attaques-de-carte-et-combats.md`).
- **Le bandeau** porte la source, la révision, l'EN-TÊTE du document recopié ligne pour ligne (titre,
  version, date, « Contenu des Règles complètes » — rien de ce qui précède le premier chapitre n'est
  perdu) et la commande qui régénère. Il ne contient aucune ligne `## ` : tout ce qui précède le
  premier `## ` d'un fichier est le bandeau, et le retirer rend le chapitre.
- **`--check`** sort non nul et nomme chaque fichier PÉRIMÉ, MANQUANT ou EN TROP — un chapitre
  retiré du document ne laisse pas son fichier derrière lui.
- **`--write`** écrit les fichiers et retire ceux en trop qu'il a lui-même produits, reconnus par
  leur forme de nom (`NN-slug.md`) ; il ne touche à rien d'autre du dossier.

La révision se lit avec les expressions de `index-rulebook.py`, importé de ce même dossier ; rien
ne s'importe de l'outillage d'un autre plugin ([ADR 0064]) — la garde `tools/rules/test_boundary.py`
tient la frontière. Le document n'est jamais modifié.

    python3 tools/rules/onepiece/split-rulebook.py REGLES.md --output sections --write
    python3 tools/rules/onepiece/split-rulebook.py REGLES.md --output sections --check

[ADR 0064]: ../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md
"""
import argparse
import difflib
import importlib.util
import os
import re
import sys
import unicodedata
from dataclasses import dataclass

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.abspath(os.path.join(HERE, '..', '..', '..'))

_spec = importlib.util.spec_from_file_location('onepiece_index', os.path.join(HERE, 'index-rulebook.py'))
index = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(index)

CHAPTER = re.compile(r'^## (\d+)\. (.+)$')

# La forme des noms que CE script produit — la seule que `--write` s'autorise à retirer.
OWNED = re.compile(r'^\d{2}-[a-z0-9]+(?:-[a-z0-9]+)*\.md$')


class MalformedDocument(Exception):
    """Le document n'a pas de chapitre, ou ses chapitres ne se suivent pas 1, 2, 3…"""


@dataclass
class Chapter:
    number: int
    title: str
    body: str             # mot pour mot, du `## ` jusqu'au chapitre suivant (exclu)

    @property
    def filename(self) -> str:
        return f'{self.number:02d}-{slug(self.title)}.md'


@dataclass
class Split:
    header: list[str]     # les lignes non vides avant le premier `## `, telles quelles
    version: str | None
    updated: str | None
    chapters: list[Chapter]


def slug(title: str) -> str:
    """`Mots-clés d'effet et mots-clés` → `mots-cles-d-effet-et-mots-cles`."""
    ascii_title = unicodedata.normalize('NFKD', title).encode('ascii', 'ignore').decode('ascii')

    return re.sub(r'[^a-z0-9]+', '-', ascii_title.lower()).strip('-')


def split(markdown: str) -> Split:
    lines = markdown.split('\n')
    starts = [position for position, line in enumerate(lines) if CHAPTER.match(line)]
    if not starts:
        raise MalformedDocument('aucun chapitre `## N. Titre` dans le document')
    header = [line for line in lines[:starts[0]] if line.strip()]
    version = updated = None
    for line in header:
        version = index._first(index.VERSION, line.strip()) or version
        updated = index._first(index.UPDATED, line.strip()) or updated
    chapters = []
    for rank, start in enumerate(starts):
        end = starts[rank + 1] if rank + 1 < len(starts) else len(lines)
        number, title = CHAPTER.match(lines[start]).groups()
        if int(number) != rank + 1:
            raise MalformedDocument(f'« {lines[start]} » : chapitre {rank + 1} attendu')
        chapters.append(Chapter(int(number), title.strip(), '\n'.join(lines[start:end])
                                + ('\n' if end < len(lines) else '')))

    return Split(header, version, updated, chapters)


def banner(book: Split, chapter: Chapter, source: str, output: str) -> str:
    command = f'python3 tools/rules/onepiece/split-rulebook.py {source} --output {output} --write'
    quoted = ' · '.join(f'`{line.strip()}`' for line in book.header)

    return '\n'.join([
        f'> **Généré — ne pas éditer à la main.** Source : `{os.path.basename(source)}`, version '
        f'`{book.version}`, mise à jour du `{book.updated}`.',
        f'> Chapitre `{chapter.number:02d}` sur {len(book.chapters)} ; le document entier reste la source unique.',
        f'> En-tête du document : {quoted}.',
        f'> Régénérer : `{command}` (ou `make rules-index GAME=onepiece`). Vérifier : la même commande '
        'avec `--check`.',
        '', '',
    ])


def render(book: Split, source: str, output: str) -> dict[str, str]:
    """Nom de fichier → contenu, dans l'ordre du document."""
    return {chapter.filename: banner(book, chapter, source, output) + chapter.body for chapter in book.chapters}


def strip_banner(content: str) -> str:
    """Le chapitre d'un fichier de `sections/` : tout ce qui précède son premier `## ` est le bandeau."""
    match = re.search(r'^## ', content, re.MULTILINE)

    return content[match.start():] if match else ''


def _relative(path: str) -> str:
    return os.path.relpath(os.path.abspath(path), ROOT)


def _present(directory: str) -> list[str]:
    if not os.path.isdir(directory):
        return []

    return sorted(name for name in os.listdir(directory) if os.path.isfile(os.path.join(directory, name)))


def write(files: dict[str, str], directory: str) -> list[str]:
    """Écrit, puis retire les fichiers en trop QU'IL A PRODUITS ; rend la liste des retirés."""
    os.makedirs(directory, exist_ok=True)
    for name, content in files.items():
        with open(os.path.join(directory, name), 'w', encoding='utf-8') as handle:
            handle.write(content)
    removed = [name for name in _present(directory) if name not in files and OWNED.match(name)]
    for name in removed:
        os.remove(os.path.join(directory, name))

    return removed


def check(files: dict[str, str], directory: str) -> list[str]:
    """Les défauts, un par ligne : PÉRIMÉ (avec le début du diff), MANQUANT, EN TROP."""
    problems = []
    present = _present(directory)
    for name, expected in files.items():
        if name not in present:
            problems.append(f'MANQUANT : {name}')
            continue
        with open(os.path.join(directory, name), encoding='utf-8') as handle:
            tracked = handle.read()
        if tracked != expected:
            diff = list(difflib.unified_diff(tracked.split('\n'), expected.split('\n'), 'suivi', 'dérivé',
                                             n=0, lineterm=''))
            problems.append(f'PÉRIMÉ : {name}\n' + '\n'.join(diff[:20]) + ('\n…' if len(diff) > 20 else ''))
    problems += [f'EN TROP : {name} (aucun chapitre du document ne le produit)'
                 for name in present if name not in files]

    return problems


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    parser.add_argument('source', help='le markdown du règlement')
    parser.add_argument('--output', required=True, help='le dossier des chapitres')
    mode = parser.add_mutually_exclusive_group(required=True)
    mode.add_argument('--write', action='store_true')
    mode.add_argument('--check', action='store_true')
    arguments = parser.parse_args(argv)

    with open(arguments.source, encoding='utf-8') as handle:
        book = split(handle.read())
    files = render(book, _relative(arguments.source), _relative(arguments.output))
    if arguments.write:
        removed = write(files, arguments.output)
        print(f'{arguments.output} : {len(files)} chapitres'
              + (f', retirés : {", ".join(removed)}.' if removed else '.'))
        return 0

    problems = check(files, arguments.output)
    if not problems:
        print(f'{arguments.output} : {len(files)} chapitres à jour.')
        return 0
    print(f'ECHEC : {arguments.output} ne correspond plus à {arguments.source} — relancez avec --write.')
    print('\n'.join(problems))

    return 1


if __name__ == '__main__':
    sys.exit(main())
