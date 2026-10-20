#!/usr/bin/env python3
"""Découpe le livre en UN FICHIER PAR UNITÉ (introduction, chapitres, cas Utrecht, annexes…) —
le texte recopié, jamais réécrit — et sait le REASSEMBLER.

Même contrat que `split-rulebook.py` du règlement :

- la source (`MathematicsOfWinningPositions_en_EN.md`) ne bouge pas d'un caractère ; ce script la
  LIT et écrit ailleurs ;
- il RETIRE ce qu'il ne dérive plus (une unité renommée laisserait un fichier qui se lit comme
  courant) ;
- il REFUSE au lieu de rapporter quand du texte tombe hors de toute unité : il serait perdu.

Une UNITÉ est un titre `## NN. Titre`. Le numéro NN est recopié tel qu'il est écrit dans la
source (c'est l'ordre du livre) ; le nom de fichier est `NN-titre-en-minuscules.md`. Les titres
`### X.Y` à l'intérieur d'une unité n'ouvrent pas de fichier : ils restent dans leur chapitre.

    python3 tools/split-book.py SOURCE.md --output DOSSIER [--write | --check | --assemble OUT.md]

    (aucun drapeau)  liste `fichier<TAB>lignes`
    --write          écrit DOSSIER et retire les fichiers périmés
    --check          échoue si DOSSIER diffère de ce que la source dérive, OU si les fichiers
                     de DOSSIER, remis bout à bout, ne redonnent pas la source octet pour octet
    --assemble OUT   remet bout à bout les fichiers LUS SUR LE DISQUE dans OUT et vérifie que
                     le résultat est identique à la source
"""
import argparse
import os
import re
import sys

UNIT = re.compile(r'^## (\d\d)\. (.+?)\s*$')
SLUG_STRIP = re.compile(r'[^a-z0-9]+')
HEADER_LINES = 4  # 3 lignes `>` générées + 1 ligne vide


class Unit:
    __slots__ = ('number', 'title', 'start', 'end')

    def __init__(self, number, title, start, end):
        self.number, self.title, self.start, self.end = number, title, start, end


def slug(title: str) -> str:
    return SLUG_STRIP.sub('-', title.lower()).strip('-')


def filename(unit: Unit) -> str:
    return f'{unit.number}-{slug(unit.title)}.md'


def read(path: str) -> str:
    with open(path, encoding='utf-8') as handle:
        return handle.read()


def cut(lines: list[str]) -> tuple[list[Unit], list[tuple[int, str]]]:
    """Les unités, et les lignes NON VIDES tombées avant la première unité."""
    starts = [(i, UNIT.match(line)) for i, line in enumerate(lines) if UNIT.match(line)]
    units = [Unit(m.group(1), m.group(2), i,
                  starts[k + 1][0] if k + 1 < len(starts) else len(lines))
             for k, (i, m) in enumerate(starts)]
    first = units[0].start if units else len(lines)
    orphans = [(i + 1, lines[i]) for i in range(first) if lines[i].strip()]
    return units, orphans


def body(lines: list[str], unit: Unit) -> str:
    chunk = lines[unit.start:unit.end]
    while chunk and not chunk[-1].strip():
        chunk.pop()
    return '\n'.join(chunk)


def header(unit: Unit, source: str, command: str) -> str:
    return '\n'.join([
        f'> **Généré — ne pas éditer à la main.** Source : `{source}`.',
        f'> Unité `{unit.number}` du livre ; le document entier reste la source unique.',
        f'> Régénérer : `{command}`. Vérifier : la même commande avec `--check`.',
        '', ''])


def derive(path: str, command: str):
    text = read(path)
    lines = text.split('\n')
    units, orphans = cut(lines)
    source = os.path.basename(path)
    files: dict[str, str] = {}
    for unit in units:
        name = filename(unit)
        if name in files:
            raise SystemExit(f'REFUS : deux unités produisent « {name} ».')
        files[name] = header(unit, source, command) + body(lines, unit) + '\n'
    return text, files, orphans, units


def on_disk(directory: str) -> dict[str, str]:
    if not os.path.isdir(directory):
        return {}
    return {n: read(os.path.join(directory, n))
            for n in sorted(os.listdir(directory)) if n.endswith('.md')}


def assemble(files: dict[str, str]) -> str:
    """Remet les unités bout à bout : sans leur en-tête généré, séparées par UNE ligne vide."""
    parts = []
    for name in sorted(files):
        lines = files[name].split('\n')
        parts.append('\n'.join(lines[HEADER_LINES:]).rstrip('\n'))
    return '\n\n'.join(parts) + '\n'


def check(directory: str, files: dict[str, str], source_text: str) -> list[str]:
    actual = on_disk(directory)
    problems = [f'manquant : {n}' for n in sorted(set(files) - set(actual))]
    problems += [f'en trop (plus dérivé) : {n}' for n in sorted(set(actual) - set(files))]
    problems += [f'périmé : {n}' for n in sorted(set(files) & set(actual)) if files[n] != actual[n]]
    if not problems and assemble(actual) != source_text:
        problems.append('les fichiers remis bout à bout ne redonnent pas la source')
    return problems


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__,
                                     formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument('path', help='la source unique du livre')
    parser.add_argument('--output', required=True, help='le répertoire des unités')
    parser.add_argument('--write', action='store_true')
    parser.add_argument('--check', action='store_true')
    parser.add_argument('--assemble', metavar='OUT', help='réassemble les fichiers dans OUT')
    args = parser.parse_args()

    command = f'python3 tools/split-book.py {args.path} --output {args.output} --write'
    text, files, orphans, units = derive(args.path, command)

    if orphans:
        print(f'REFUS : {len(orphans)} ligne(s) hors de toute unité — le découpage les perdrait.',
              file=sys.stderr)
        for line, content in orphans[:5]:
            print(f'  {line}: {content[:70]}', file=sys.stderr)
        return 1

    if args.assemble:
        actual = on_disk(args.output)
        result = assemble(actual)
        with open(args.assemble, 'w', encoding='utf-8') as handle:
            handle.write(result)
        if result != text:
            print(f'REFUS : {args.assemble} diffère de {args.path} — régénérer {args.output}.',
                  file=sys.stderr)
            return 1
        print(f'{args.assemble} : identique à {args.path} ({len(actual)} unités remises bout à bout).')
        return 0

    if args.check:
        problems = check(args.output, files, text)
        if problems:
            print(f'REFUS : {args.output} ne correspond plus à {args.path} — régénérer.',
                  file=sys.stderr)
            for problem in problems[:10]:
                print(f'  {problem}', file=sys.stderr)
            return 1
        print(f'{args.output} : à jour ({len(files)} unités, réassemblage identique à la source).')
        return 0

    if args.write:
        os.makedirs(args.output, exist_ok=True)
        stale = [n for n in on_disk(args.output) if n not in files]
        for n in stale:
            os.remove(os.path.join(args.output, n))
        for n, content in files.items():
            with open(os.path.join(args.output, n), 'w', encoding='utf-8') as handle:
                handle.write(content)
        removed = f', {len(stale)} retiré(s)' if stale else ''
        print(f'écrit : {args.output} ({len(files)} unités{removed}).')
        return 0

    for unit in units:
        print(f'{filename(unit)}\t{unit.end - unit.start} lignes')
    return 0


if __name__ == '__main__':
    sys.exit(main())
