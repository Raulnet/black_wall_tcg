#!/usr/bin/env python3
"""Génère `BOOK_INDEX.md` : le sommaire du livre, unité par unité, et « Comment chercher ».

Dérivé de la source, jamais écrit à la main (même contrat que `index-rulebook.py`) :
  - les pages viennent des marqueurs `<!-- p. N -->` ;
  - les sections viennent des titres `### X.Y` ;
  - la table « Comment chercher » est un COMPTAGE de termes par unité — ce n'est pas une
    interprétation, c'est un `grep` mis en forme : elle dit où un terme est utilisé, pas ce qu'il
    veut dire.

    python3 tools/index-book.py SOURCE.md [--output BOOK_INDEX.md --write | --check]
"""
import argparse
import os
import re
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
split_book = __import__('split-book')

PAGE = re.compile(r'^<!-- p\. (\d+) -->$')
SECTION = re.compile(r'^### (\d\.\d+)\.? (.+)$')
FORMULAS = '<!-- formules'

# Terme affiché -> motif (insensible à la casse). Ajouter une ligne ici suffit.
TERMS = [
    ('Strategic State', r'strategic states?'),
    ('Bellman / valeur V(S)', r'\bV[_ ]?[pD]?\(S\)|recurrence'),
    ('Objective function', r'objective function'),
    ('Marginal value MV', r'marginal value|\bMV'),
    ('Conversion efficiency', r'conversion efficiency'),
    ('Realized / unrealized advantage', r'unrealized|realized advantage'),
    ('Continuation range', r'continuation range'),
    ('Bayes / EVSI / entropy / likelihood', r'bayes|EVSI|entropy|likelihood'),
    ('Normal line', r'normal line'),
    ('Forced deviation', r'forced deviation'),
    ('Plan damage', r'plan damage'),
    ('Baseline problem', r'baseline'),
    ('Decision Space', r'decision space'),
    ('Initiative', r'initiative'),
    ('Tempo / point tempo', r'tempo'),
    ('Leverage', r'leverage'),
    ('Threat quality / first-in', r'threat quality|first-in'),
    ('Inevitability', r'inevitab'),
    ('Roles (dynamic or assigned)', r'\broles?\b'),
    ('Bad win', r'bad wins?'),
    ('Terminal-State Priority', r'terminal-state|terminal state'),
    ('Strategic Quality Profile', r'quality profile'),
    ('Reversal condition', r'reverse the|reversal'),
    ('Strategic grammar / epistemic depth', r'grammar|epistemic'),
    ('Mistake types (state, objective, conversion, information, pressure, role)', r'(state|objective|conversion|information|pressure|role) mistake'),
]


def build(path: str) -> str:
    text = split_book.read(path)
    lines = text.split('\n')
    units, _ = split_book.cut(lines)
    source = os.path.basename(path)

    out = [
        '# Index du livre « The Mathematics of Winning Positions »',
        '',
        f'> **Généré — ne pas éditer à la main.** Source : `{source}`.',
        '> Régénérer : `python3 tools/index-book.py document/' + source +
        ' --output document/BOOK_INDEX.md --write`. Vérifier : la même commande avec `--check`.',
        '',
        'Les numéros de page sont ceux du livre imprimé (= page du PDF). Un fichier d\'unité se lit '
        'seul ; la source unique reste `' + source + '`.',
        '',
        '## Sommaire',
        '',
        '| Unité | Fichier | Pages | Sections |',
        '|---|---|---|---|',
    ]

    counts: dict[str, dict[str, int]] = {label: {} for label, _ in TERMS}
    formula_pages: dict[str, list[int]] = {}
    for unit in units:
        chunk = lines[unit.start:unit.end]
        page, pages, sections = None, [], []
        for line in chunk:
            m = PAGE.match(line)
            if m:
                page = int(m.group(1))
                pages.append(page)
            s = SECTION.match(line)
            if s:
                sections.append(f'{s.group(1)} {s.group(2)} (p. {page})')
            if line.startswith(FORMULAS):
                formula_pages.setdefault(unit.number, []).append(page)
        name = split_book.filename(unit)
        span = f'{pages[0]}–{pages[-1]}' if pages[0] != pages[-1] else str(pages[0])
        out.append(f'| {unit.number} · {unit.title} | [`{name}`](sections/{name}) | {span} | '
                   + ('<br>'.join(sections) if sections else '—') + ' |')
        joined = '\n'.join(chunk)
        for label, pattern in TERMS:
            n = len(re.findall(pattern, joined, flags=re.I))
            if n:
                counts[label][unit.number] = n

    out += ['', '## Comment chercher', '',
            'Chaque cellule = nombre d\'occurrences du terme dans l\'unité (un `grep` mis en forme : '
            'il dit OÙ le terme apparaît, pas ce qu\'il veut dire). Les unités sont celles du '
            'sommaire.', '']
    out.append('| Terme | Unités (occurrences) |')
    out.append('|---|---|')
    for label, _ in TERMS:
        where = ', '.join(f'{u} ({n})' for u, n in counts[label].items()) or '—'
        out.append(f'| {label} | {where} |')

    out += ['', '## Pages dont les formules sont à vérifier au PDF', '',
            'L\'extraction du texte dégrade parfois les formules (indices, fractions, plafonds). '
            'Les pages ci-dessous portent un marqueur `<!-- formules … -->` dans la source ; '
            'la formule de la page 9 est retranscrite à la main.', '']
    for number, pages in formula_pages.items():
        out.append(f'- unité {number} : p. ' + ', '.join(map(str, pages)))

    out += ['', '## Comment étudier cas par cas', '',
            '1. Ouvrir `02` (hypothèses et portée) : ce que le livre prétend et ne prétend pas.',
            '2. Lire un chapitre à la fois (`03` à `11`) ; les chapitres sont cumulatifs.',
            '3. Le chapitre 9 (`11`) est un manuel de revue ; le cas Utrecht (`12`) est son '
            'application sur une vraie position, avec ses deux listes en `13`.',
            '4. Le glossaire (`14`), la fiche de revue (`15`) et les limites (`16`) servent de '
            'référence transversale.',
            '', '## Comment assembler', '',
            'Les fichiers de `sections/` sont une VUE de la source ; la source se reconstruit en les '
            'remettant bout à bout, dans l\'ordre des numéros, sans leur en-tête généré '
            '(4 premières lignes), séparés par une ligne vide :', '',
            '```', 'python3 tools/split-book.py document/' + source +
            ' --output document/sections --assemble /tmp/livre-reassemble.md', '```', '',
            'La commande échoue si le résultat n\'est pas identique, octet pour octet, à la source. '
            '`--check` fait la même vérification sans écrire de fichier.', '']
    return '\n'.join(out)


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('path')
    parser.add_argument('--output')
    parser.add_argument('--write', action='store_true')
    parser.add_argument('--check', action='store_true')
    args = parser.parse_args()
    result = build(args.path)
    if args.check:
        current = split_book.read(args.output) if os.path.exists(args.output) else ''
        if current != result:
            print(f'REFUS : {args.output} est périmé — régénérer.', file=sys.stderr)
            return 1
        print(f'{args.output} : à jour.')
        return 0
    if args.write:
        with open(args.output, 'w', encoding='utf-8') as handle:
            handle.write(result)
        print(f'écrit : {args.output}.')
        return 0
    sys.stdout.write(result)
    return 0


if __name__ == '__main__':
    sys.exit(main())
