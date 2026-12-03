#!/usr/bin/env python3
"""Compare deux révisions du règlement Cyberpunk TCG, RÈGLE PAR RÈGLE — et suit un texte qui change de numéro.

Un diff par numéro seul ne dit rien d'utile sur ce document : la révision « NOV 17, 2026 » a
renuméroté le glossaire (`11.5 DRAW` est devenu `11.8 DRAW`), donc presque tout `11.x` y paraîtrait
« retiré » puis « ajouté ». Le relevé classe donc chaque règle en deux temps :

1. **par numéro** — identique, renvoi seul changé, texte changé ;
2. **par texte**, pour les numéros apparus ou disparus — une règle dont le texte (renvois et icônes
   mis à part) se retrouve sous un autre numéro est **renumérotée** ; à défaut, une règle dont le
   texte est assez proche (`difflib`, ratio ≥ `SIMILAR`) est **renumérotée et reformulée** ; le
   reste est **ajouté** ou **retiré**.

Le seuil est une ligne de partage d'affichage, pas une affirmation sur le jeu : chaque paire
rapprochée est publiée avec ses deux textes, et un lecteur qui la conteste la lit en entier.

**N'importe rien d'un autre plugin** ([ADR 0064]).

    python3 tools/rules/cyberpunk/diff-rulebook.py ANCIEN.md NOUVEAU.md [--format=markdown|counts]

[ADR 0064]: ../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md
"""
import argparse
import difflib
import re
import sys

RULE = re.compile(r'^(\d+(?:\.\d+)+)\s+(.+?)\s*$')
SEE = re.compile(r'\bSee\s+(?:\d+(?:\.\d+)+|[^.])*\.?')
ICON = re.compile(r'\{[^{}]*\}|\[Spend Icon:\]')
SIMILAR = 0.8


def rules(text: str) -> dict[str, str]:
    """Le numéro et le texte de chaque règle, dans l'ordre du document."""
    out: dict[str, str] = {}
    for line in text.split('\n'):
        match = RULE.match(line.strip())
        if match:
            out[match.group(1)] = match.group(2)

    return out


def plain(text: str) -> str:
    """Le texte sans ce qui n'est pas le FOND : guillemets typographiques, blancs."""
    text = text.replace('’', "'").replace('‘', "'").replace('“', '"').replace('”', '"')

    return re.sub(r'\s+', ' ', text).strip()


def core(text: str) -> str:
    """Le texte sans renvoi ni icône : la forme sous laquelle une règle renumérotée se retrouve."""
    return re.sub(r'\s+', ' ', ICON.sub('', SEE.sub('', plain(text)))).strip()


def compare(old: dict[str, str], new: dict[str, str]) -> dict[str, list]:
    report: dict[str, list] = {'same': [], 'typography': [], 'reference': [], 'text': [],
                               'moved': [], 'moved_reworded': [], 'added': [], 'removed': []}
    # 1. Même numéro, même fond : identique, typographie seule, renvoi ou icône seuls.
    gone, born = [], []
    for number, text in new.items():
        before = old.get(number)
        if before is None:
            born.append(number)
        elif before == text:
            report['same'].append(number)
        elif plain(before) == plain(text):
            report['typography'].append((number, before, text))
        elif core(before) == core(text):
            report['reference'].append((number, before, text))
        else:
            born.append(number)
    gone = [number for number in old if number not in report['same'] and not any(
        row[0] == number for row in report['typography'] + report['reference'])]

    # 2. Le même fond sous un AUTRE numéro : une règle renumérotée, pas une règle réécrite —
    #    sans quoi un glossaire décalé d'un cran se lirait comme vingt réécritures.
    #    L'ancienne révision porte des DOUBLONS (`5.8.2.1` et `11.9.1.1` disent la même phrase) :
    #    entre deux candidats, le plus proche au texte entier, renvoi compris, l'emporte.
    for other in list(born):
        twins = [number for number in gone if core(old[number]) == core(new[other])]
        if twins:
            number = max(twins, key=lambda twin: difflib.SequenceMatcher(
                None, plain(old[twin]), plain(new[other])).ratio())
            report['moved'].append((number, other, old[number], new[other]))
            gone.remove(number)
            born.remove(other)
    report['moved'].sort(key=lambda row: [int(part) for part in row[0].split('.')])

    # 3. Un fond proche : sous le même numéro d'abord (texte changé), sous un autre ensuite.
    pairs = sorted(((number != other, -difflib.SequenceMatcher(None, core(old[number]),
                                                                core(new[other])).ratio(), number, other)
                    for number in gone for other in born), key=lambda pair: (pair[0], pair[1]))
    for moved, ratio, number, other in pairs:
        if -ratio < SIMILAR or number not in gone or other not in born:
            continue
        if moved:
            report['moved_reworded'].append((number, other, old[number], new[other]))
        else:
            report['text'].append((number, old[number], new[other]))
        gone.remove(number)
        born.remove(other)

    report['removed'] = [(number, old[number]) for number in gone]
    report['added'] = [(number, new[number]) for number in born]

    return report


def counts(report: dict[str, list]) -> str:
    names = {'same': 'identiques', 'typography': 'typographie seule', 'reference': 'renvoi seul',
             'text': 'texte changé', 'moved': 'renumérotées', 'moved_reworded': 'renumérotées et reformulées',
             'added': 'ajoutées', 'removed': 'retirées'}

    return ', '.join(f'{len(report[key])} {label}' for key, label in names.items())


def markdown(report: dict[str, list]) -> str:
    out = [f'**{counts(report)}.**', '']
    sections = [
        ('text', 'Texte changé sous le même numéro', lambda r: [f'- **{r[0]}**', f'  - avant : {r[1]}',
                                                                  f'  - après : {r[2]}']),
        ('moved_reworded', 'Renumérotées et reformulées',
         lambda r: [f'- **{r[0]} → {r[1]}**', f'  - avant : {r[2]}', f'  - après : {r[3]}']),
        ('added', 'Ajoutées', lambda r: [f'- **{r[0]}** {r[1]}']),
        ('removed', 'Retirées', lambda r: [f'- **{r[0]}** {r[1]}']),
        ('moved', 'Renumérotées, texte inchangé hors renvois et icônes', lambda r: [f'- {r[0]} → {r[1]}']),
        ('reference', 'Renvoi ou icône seuls changés', lambda r: [f'- {r[0]}']),
        ('typography', 'Typographie seule', lambda r: [f'- {r[0]}']),
    ]
    for key, title, lines in sections:
        out += [f'### {title} ({len(report[key])})', '']
        for row in report[key]:
            out += lines(row)
        out.append('')

    return '\n'.join(out)


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    parser.add_argument('old')
    parser.add_argument('new')
    parser.add_argument('--format', choices=('markdown', 'counts'), default='markdown')
    args = parser.parse_args()
    with open(args.old, encoding='utf-8') as handle:
        old = rules(handle.read())
    with open(args.new, encoding='utf-8') as handle:
        new = rules(handle.read())
    report = compare(old, new)
    print(counts(report) if args.format == 'counts' else markdown(report))

    return 0


if __name__ == '__main__':
    sys.exit(main())
