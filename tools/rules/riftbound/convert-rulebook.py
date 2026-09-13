#!/usr/bin/env python3
"""Donne à la sortie BRUTE d'un convertisseur PDF → Markdown la forme du règlement suivi.

Il vient AVANT `normalize-rulebook.py` et ne fait pas son travail : celui-là rejoint les lignes
qu'une conversion a coupées **au milieu d'une règle** et refuse d'écrire si un seul mot bouge,
donc il ne peut rien retirer. Ce script-ci retire et déplace, et c'est pour ça qu'il est séparé :
un convertisseur laisse des marques qui ne sont pas dans le document (`<!-- PAGE_BREAK -->`), et
des règles que la mise en page fait passer pour autre chose.

**Chaque transformation est COMPTÉE et imprimée.** C'est tout le contrat de ce fichier : une
conversion qui corrigerait en silence rendrait un document qu'on ne saurait pas relire, et le
`diff-rulebook.py` qui suit mesurerait alors la correction et non la révision.

Les quatre qu'il applique ont chacune été MESURÉES sur `RiftboundCoreRules_en_EN.pdf` — le
détail, avec ses trois exemples, est dans `tools/rules/riftbound/README.md` :

    séparateur de page   119 lignes `<!-- PAGE_BREAK -->` — @opendocsg/pdf2md les CODE EN DUR
                         entre deux pages (`pages.join('<!-- PAGE_BREAK -->\\n')`), il n'y a pas
                         d'option pour s'en passer. Elles ne sont pas dans le document.
    espace de fin        chaque ligne de cette sortie finit par une espace.
    règle en italique    2 lignes — `_464.2. When Combat opens…_`. Le PDF imprime la règle
                         entière en italique, donc le numéro cesse d'être en tête de ligne et
                         `normalize` la recolle à la règle d'avant : DEUX règles perdues.
    faux numéro          4 lignes — `1. Identify…`, `2. Apply…`, `3. Immediately…` (l'énumération
                         de la 479.2) et le `2. If they had 1 card…` de la 359.3.e.11. Une
                         continuation qui commence par un chiffre et un point ressemble à une
                         règle. Le critère n'est pas un jugement : dans ce règlement une règle de
                         TÊTE porte exactement `--top-level-digits` chiffres (mesuré : 000 à 829,
                         aucune exception), donc `1.` n'en est pas une.

⚠️ **C'est exactement le défaut que le document FRANÇAIS porte encore** : la task-46 tranche 1 a
trouvé que `RiftboundCoreRules_fr_FR.md` contient trois pseudo-règles `1`, `2` et `3`, et que
l'import FR les range dans ses 346 numéros non appariés. Le document anglais ne les a pas parce
qu'un humain les avait rejointes à la main en 2026 ; c'est cette retouche-là qui devient
mécanique ici.

Ce qu'il ne fait PAS, et qui est nommé plutôt que tenté :

- **il ne touche à aucun caractère du texte.** Ni les guillemets, ni les tirets, ni l'ellipse
  `…` que le PDF imprime là où le `.md` suivi écrit `...`. Les remplacer ferait de ce script un
  correcteur typographique, donc un endroit où le règlement pourrait changer de sens sans qu'un
  diff le dise ;
- **il ne rétablit pas le RANG des titres.** La conversion rend `###` là où le `.md` suivi écrit
  `####` sur 37 de ses 45 sections, et ce mélange n'est dérivable de rien — le PDF n'a pas de
  niveaux, `pdf2md` les déduit d'une taille de police. `NumberedMarkdownRulebookParser` écrit
  d'ailleurs en toutes lettres que « *Sections come at two heading levels, `###` and `####`, with
  no difference in meaning* » : seul `##` distingue une Partie. C'est le LECTEUR qui a été
  élargi (`index-rulebook.py`), pas le document qui est deviné.

    python3 tools/rules/riftbound/convert-rulebook.py BRUT.md [--output SORTIE.md] [--top-level-digits 3]
"""
import argparse
import re
import sys

PAGE_BREAK = re.compile(r'^\s*<!--\s*PAGE_BREAK\s*-->\s*$')

# `103.2.b. corps` — une règle, à n'importe quelle profondeur. Le même motif que
# `normalize-rulebook.py` et `diff-rulebook.py`, avec le premier segment capturé à part : c'est
# lui qui décide si le numéro en est un.
RULE = re.compile(r'^(\d+)((?:\.[0-9a-z]+)*)\.\s')

HEADING = re.compile(r'^#+\s')

# Une règle que le PDF imprime en italique. Le `_` de tête suffit à cacher le numéro de TOUS les
# lecteurs de ce dépôt — Python comme PHP ancrent sur `^\d`, donc la règle disparaît et son texte
# est recollé à la précédente.
#
# DEUX formes, mesurées sur ce document et non supposées : l'italique couvre le NUMÉRO SEUL
# (`_829.1.b.2._ Playing a spell…`) ou la LIGNE ENTIÈRE (`_464.2. When Combat opens…_`). La
# première est cherchée d'abord parce qu'elle est la plus étroite — et les deux ne peuvent pas se
# confondre, la seconde demandant une espace là où la première demande un `_`.
ITALIC_NUMBER = re.compile(r'^_(\d+(?:\.[0-9a-z]+)*\.)_\s(.*)$')
ITALIC_RULE = re.compile(r'^_(\d+(?:\.[0-9a-z]+)*\.\s.*?)_\s*$')


def convert(text: str, top_level_digits: int = 3) -> tuple[str, dict[str, list[str]]]:
    """Rend le document mis en forme, et le JOURNAL de ce qui a été touché, par nature.

    Le journal est rendu plutôt qu'imprimé ici : c'est ce qui rend la fonction testable sans
    lire une sortie, et c'est ce que le test de ce fichier confronte.
    """
    journal: dict[str, list[str]] = {
        'page_break': [], 'italic_rule': [], 'false_number': [], 'orphan': [],
    }

    out: list[str] = []

    for number, raw in enumerate(text.split('\n'), 1):
        if PAGE_BREAK.match(raw):
            journal['page_break'].append(f'{number}')
            continue

        line = raw.rstrip()

        italic = ITALIC_NUMBER.match(line)
        if italic:
            line = f'{italic.group(1)} {italic.group(2)}'.rstrip()
            journal['italic_rule'].append(f'{number}: {line[:70]}')
        else:
            italic = ITALIC_RULE.match(line)
            if italic:
                line = italic.group(1).rstrip()
                journal['italic_rule'].append(f'{number}: {line[:70]}')

        rule = RULE.match(line)
        if rule and len(rule.group(1)) != top_level_digits:
            # Une continuation déguisée en règle. On la recolle à la DERNIÈRE ligne non vide,
            # et seulement si celle-ci peut en accueillir une : un titre n'a pas de suite, donc
            # une continuation qui en suivrait un est un ORPHELIN — signalé, jamais recollé.
            index = last_content(out)
            if index is None or HEADING.match(out[index].strip()):
                journal['orphan'].append(f'{number}: {line[:70]}')
                out.append(line)
                continue

            journal['false_number'].append(f'{number}: {line[:70]}')
            out[index] = out[index].rstrip() + ' ' + line
            continue

        out.append(line)

    return '\n'.join(out), journal


def last_content(lines: list[str]) -> int | None:
    """Le rang de la dernière ligne non vide déjà émise, ou `None` s'il n'y en a aucune."""
    for index in range(len(lines) - 1, -1, -1):
        if lines[index].strip():
            return index

    return None


LABELS = {
    'page_break': 'séparateur(s) de page retiré(s)',
    'italic_rule': 'règle(s) désitalisée(s) — leur numéro redevient en tête de ligne',
    'false_number': 'continuation(s) recollée(s) — leur numéro n\'en était pas un',
    'orphan': 'ORPHELIN(S) : un faux numéro sans règle à qui le recoller',
}


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__,
                                     formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument('path', help='la sortie BRUTE du convertisseur PDF')
    parser.add_argument('--output', help='où écrire (sinon : la sortie standard)')
    parser.add_argument('--top-level-digits', type=int, default=3,
                        help='chiffres d\'une règle de TÊTE dans ce règlement (défaut : 3)')
    args = parser.parse_args()

    result, journal = convert(open(args.path, encoding='utf-8').read(), args.top_level_digits)

    for key, label in LABELS.items():
        touched = journal[key]
        if not touched:
            continue
        print(f'{len(touched)} {label}', file=sys.stderr)
        for entry in touched[:3]:
            print(f'  ligne {entry}', file=sys.stderr)
        if len(touched) > 3:
            print(f'  … et {len(touched) - 3} autre(s)', file=sys.stderr)

    if not any(journal.values()):
        print('aucune marque de conversion trouvée — le document était déjà en forme.',
              file=sys.stderr)

    if args.output:
        open(args.output, 'w', encoding='utf-8').write(result)
        print(f'écrit : {args.output}', file=sys.stderr)
    else:
        sys.stdout.write(result)

    # Un orphelin est le seul cas que ce script ne sait pas trancher : un numéro qui n'en est pas
    # un et rien à quoi le rendre. Le laisser passer en silence ferait entrer dans `document/`
    # une règle que personne n'a écrite — c'est le `added` que le critère de la tranche interdit.
    return 1 if journal['orphan'] else 0


if __name__ == '__main__':
    sys.exit(main())
