#!/usr/bin/env python3
"""Découpe le règlement Cyberpunk TCG en UN FICHIER PAR CHAPITRE — recopié, jamais réécrit.

⚖️ n°2 de la task-108, tranché option A : **la section d'un découpage est le CHAPITRE**. Le
document en porte onze (`## 01 GAME OVERVIEW` … `## 11 TERMS`), et le numéro d'un chapitre EST le
premier segment des règles qu'il contient — donc `ls sections/` est la table des premiers segments
de numéro, ce qu'aucun découpage par sous-titre ne donnerait : 39 des 95 sous-titres n'ont aucun
numéro, et cinq n'ont aucune règle.

**Le motif est un coût en tokens et pas une insuffisance du `grep`.** Le `grep` par numéro reste
le premier accès (`src/Plugin/CyberpunkTCG/CLAUDE.md`). Ce que le découpage ajoute est une borne
STRUCTURELLE sur l'accident — un `Read` sans `offset` du document entier.

**Il n'importe rien de `tools/rules/riftbound/`** ([ADR 0064]) : la grammaire du chapitre, celle
de la règle et l'en-tête généré sont écrits ici. Le contrat est `make rules-index GAME=…`, pas une
fonction partagée.

Les trois propriétés que tout découpage dérivé de ce dépôt doit tenir, écrites pour lui :

- le corps est **VERBATIM** — le découpage choisit un intervalle de lignes et n'en réécrit aucune,
  donc `grep -nE "^1\\.10 "` est aussi juste dans un fichier de chapitre que dans le document ;
- il **RETIRE ce qu'il ne dérive plus**, et `--check` refuse un fichier EN TROP autant qu'un
  fichier périmé : un fichier qui survit à sa dérivation se lit comme un chapitre courant ;
- une ligne numérotée hors de tout chapitre est un **REFUS** et non un rapport — ce serait une
  règle que le découpage perd en silence, sous un répertoire d'apparence complète.

    python3 tools/rules/cyberpunk/split-rulebook.py REGLEMENT.md --output DOSSIER [--write|--check]

[ADR 0064]: ../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md
"""
import argparse
import os
import re
import sys

# `## 01 GAME OVERVIEW`. Le motif est écrit ICI et pas importé : deux plugins qui partagent une
# regex en partagent la dérive, et celle de l'autre règlement exige un POINT après le numéro.
#
# ⚠️ IL DOIT REFUSER `## SEP 1, 2026` — la ligne de révision est au MÊME rang que les chapitres,
# et c'est la seule chose qui l'en distingue : un chapitre commence par deux chiffres.
CHAPTER = re.compile(r'^##\s+(\d{2})\s+(.+?)\s*$')

# `1.7.2.1 Pieces you control are…` — un numéro suivi d'une ESPACE, profondeur 2 à 6.
RULE = re.compile(r'^(\d+(?:\.\d+)+)\s+(.+?)\s*$')

# `## SEP 1, 2026` — la révision, recopiée dans l'en-tête de chaque fichier. Un fichier de
# chapitre sans sa date se lirait comme le règlement courant longtemps après avoir cessé de l'être.
REVISION = re.compile(r'^##\s+([A-Z]{3}\s+\d{1,2},\s+\d{4})\s*$')

# `{numéro}-{titre en minuscules}.md`. Le numéro est recopié TEL QU'IL EST ÉCRIT (`01`, `11`) :
# c'est l'identité du chapitre dans le document, et un rembourrage inventé ici produirait un nom
# que `grep` ne retrouve pas.
SLUG_STRIP = re.compile(r'[^a-z0-9]+')


class Chapter:
    """Un chapitre, et l'intervalle de lignes qu'il occupe (0-indexé, fin exclue)."""

    __slots__ = ('number', 'title', 'start', 'end')

    def __init__(self, number, title, start, end):
        self.number = number
        self.title = title
        self.start = start
        self.end = end


def slug(title: str) -> str:
    return SLUG_STRIP.sub('-', title.lower()).strip('-')


def filename(chapter: Chapter) -> str:
    return f'{chapter.number}-{slug(chapter.title)}.md'


def read(path: str) -> str:
    with open(path, encoding='utf-8') as handle:
        return handle.read()


def cut(lines: list[str]) -> tuple[list[Chapter], list[tuple[int, str]]]:
    """Les chapitres, et les lignes NUMÉROTÉES tombées hors de tout chapitre.

    Un chapitre court de son titre jusqu'au titre de chapitre suivant. Ce qui reste dehors est le
    titre du document, sa ligne de révision et les lignes vides — et **rien d'autre**. Une ligne
    numérotée qui y tomberait serait une règle perdue ; c'est ce que le second retour dit.
    """
    starts = [(offset, match) for offset, match in
              ((offset, CHAPTER.match(line.strip())) for offset, line in enumerate(lines))
              if match]

    chapters = [
        Chapter(match.group(1), match.group(2), offset,
                starts[position + 1][0] if position + 1 < len(starts) else len(lines))
        for position, (offset, match) in enumerate(starts)
    ]

    covered = set()
    for chapter in chapters:
        covered.update(range(chapter.start, chapter.end))

    orphans = [(offset + 1, line.strip())
               for offset, line in enumerate(lines)
               if offset not in covered and RULE.match(line.strip())]

    return chapters, orphans


def body(lines: list[str], chapter: Chapter) -> str:
    """Les lignes du chapitre, VERBATIM — les vides de queue retirées et rien d'autre."""
    chunk = lines[chapter.start:chapter.end]
    while chunk and not chunk[-1].strip():
        chunk.pop()

    return '\n'.join(chunk)


def header(chapter: Chapter, source: str, updated: str | None, command: str) -> str:
    return '\n'.join([
        f'> **Généré — ne pas éditer à la main.** Source : `{source}`'
        + (f', révision `{updated}`.' if updated else '.'),
        f'> Chapitre `{chapter.number}` du règlement ; le document entier reste la source unique.',
        f'> Régénérer : `{command}`. Vérifier : la même commande avec `--check`.',
        '',
        '',
    ])


def revision(text: str) -> str | None:
    for line in text.split('\n'):
        match = REVISION.match(line.strip())
        if match:
            return re.sub(r'\s+', ' ', match.group(1))

    return None


def derive(path: str, command: str) -> tuple[dict[str, str], list[tuple[int, str]], list[Chapter]]:
    return derive_text(read(path), command, path.rsplit('/', 1)[-1])


def derive_text(text: str, command: str,
                source: str) -> tuple[dict[str, str], list[tuple[int, str]], list[Chapter]]:
    """Le contenu de chaque fichier, par nom — séparé de la LECTURE pour que le REFUS d'une
    règle orpheline s'éprouve sur un document monté à la main, sans écrire un fichier."""
    lines = text.split('\n')
    chapters, orphans = cut(lines)
    updated = revision(text)

    files: dict[str, str] = {}
    for chapter in chapters:
        name = filename(chapter)
        # Deux chapitres d'un même nom sont impossibles (un numéro EST l'identité), mais un nom
        # écrasé en silence ferait disparaître un chapitre sans qu'aucun compte ne bouge : le
        # découpage rendrait 10 fichiers pour 11 chapitres, et `--check` serait vert.
        if name in files:
            raise SystemExit(f'REFUS : deux chapitres produisent « {name} ».')
        files[name] = header(chapter, source, updated, command) + body(lines, chapter) + '\n'

    return files, orphans, chapters


def on_disk(directory: str) -> dict[str, str]:
    if not os.path.isdir(directory):
        return {}

    out: dict[str, str] = {}
    for name in sorted(os.listdir(directory)):
        if not name.endswith('.md'):
            continue
        with open(os.path.join(directory, name), encoding='utf-8') as handle:
            out[name] = handle.read()

    return out


def write(directory: str, files: dict[str, str]) -> tuple[int, list[str]]:
    """Écrit les fichiers dérivés et RETIRE ceux qui ne le sont plus."""
    os.makedirs(directory, exist_ok=True)

    stale = [name for name in on_disk(directory) if name not in files]
    for name in stale:
        os.remove(os.path.join(directory, name))

    for name, content in files.items():
        with open(os.path.join(directory, name), 'w', encoding='utf-8') as handle:
            handle.write(content)

    return len(files), stale


def check(directory: str, files: dict[str, str]) -> list[str]:
    actual = on_disk(directory)
    problems: list[str] = []

    for name in sorted(set(files) - set(actual)):
        problems.append(f'manquant : {name}')
    for name in sorted(set(actual) - set(files)):
        problems.append(f'en trop (plus dérivé) : {name}')
    for name in sorted(set(files) & set(actual)):
        if files[name] != actual[name]:
            problems.append(f'périmé : {name}')

    return problems


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('path', help='le règlement Cyberpunk TCG (Comprehensive Rules)')
    parser.add_argument('--output', required=True, help='le répertoire des chapitres')
    parser.add_argument('--write', action='store_true', help='écrit --output')
    parser.add_argument('--check', action='store_true',
                        help='régénère en mémoire et échoue si --output diffère')
    args = parser.parse_args()

    # La commande imprimée dans l'en-tête doit REPRODUIRE les fichiers, sinon `--check` rougirait
    # chez qui la recopie telle quelle.
    command = (f'python3 tools/rules/cyberpunk/split-rulebook.py {args.path} '
               f'--output {args.output} --write')

    files, orphans, chapters = derive(args.path, command)

    if orphans:
        print(f'REFUS : {len(orphans)} ligne(s) numérotée(s) hors de tout chapitre — '
              'le découpage les perdrait.', file=sys.stderr)
        for line, content in orphans[:5]:
            print(f'  {line}: {content[:70]}', file=sys.stderr)
        return 1

    if args.check:
        problems = check(args.output, files)
        if problems:
            print(f'REFUS : {args.output} ne correspond plus à {args.path} — régénérer.',
                  file=sys.stderr)
            for problem in problems[:10]:
                print(f'  {problem}', file=sys.stderr)
            return 1
        print(f'{args.output} : à jour ({len(files)} chapitres).')
        return 0

    if args.write:
        count, stale = write(args.output, files)
        removed = f', {len(stale)} retiré(s)' if stale else ''
        print(f'écrit : {args.output} ({count} chapitres{removed}).')
        return 0

    for chapter in chapters:
        print(f'{filename(chapter)}\t{chapter.end - chapter.start} lignes')

    return 0


if __name__ == '__main__':
    sys.exit(main())
