#!/usr/bin/env python3
"""Rejoint les lignes qu'une conversion PDF -> markdown a coupées au milieu d'une règle.

Un règlement de ce projet se lit **par numéro** : `grep -nE "^431\\.2"` doit ramener la règle
entière, et `RiftboundRulebookParser` (src/Plugin/Riftbound/Service/RuleImport/) est strictement
ligne-à-ligne — une règle coupée en trois y devient une règle tronquée plus deux lignes non
reconnues. La convention du dépôt est donc **une règle = une ligne**, telle que
`RiftboundCoreRules_en_EN.md` la respecte à 98 %.

Le script ne réécrit rien d'autre : ni la ponctuation, ni les guillemets typographiques, ni le
gras. Il refuse d'écrire si un seul caractère du texte a bougé.

`--check` demande l'autre moitié, et c'est ce que `make rules-check` appelle : le document
est-il DÉJÀ un point fixe de cette normalisation ? Un règlement qui ne l'est pas porte des
règles coupées en plusieurs lignes, donc des règles que `grep -nE "^431\\."` rend tronquées et
que le parseur PHP lit à moitié — exactement ce que `RULES_INDEX.md` promet qu'un numéro ramène
en entier. La question se pose à chaque mise à jour du PDF source, et à ce moment-là seulement.

    python3 tools/rules/riftbound/normalize-rulebook.py FICHIER.md [--write|--check]
"""
import argparse
import re
import sys

HEADING = re.compile(r'^#+\s')
RULE = re.compile(r'^\d+(?:\.[0-9a-z]+)*\.\s')
SEPARATOR = re.compile(r'^\s*-{3,}\s*$')


def normalize(text: str) -> str:
    out, buffer = [], None

    def flush():
        nonlocal buffer
        if buffer is not None:
            out.append(buffer)
            buffer = None

    pending_blanks: list[str] = []

    for line in text.split('\n'):
        stripped = line.strip()

        # Une ligne vide est mise en attente plutôt qu'émise tout de suite : une conversion
        # PDF coupe aussi les règles **au saut de page**, et la suite arrive alors après un
        # blanc. Tant qu'on ne sait pas si ce qui suit ouvre une entrée ou continue celle en
        # cours, on ne peut pas décider si ce blanc est une séparation ou un artefact.
        if not stripped or SEPARATOR.match(line):
            pending_blanks.append(line.rstrip())
            continue

        if HEADING.match(stripped) or RULE.match(stripped):
            flush()
            out.extend(pending_blanks)
            pending_blanks = []
            buffer = stripped
            continue

        # Une continuation : la conversion a coupé ici, on recolle avec une simple espace et
        # les blancs traversés disparaissent — ils n'étaient pas dans le document.
        pending_blanks = []
        if buffer is None:
            out.append(stripped)  # prose d'introduction, avant toute règle
        else:
            buffer += ' ' + stripped

    flush()
    out.extend(pending_blanks)
    return '\n'.join(out)


def words(text: str) -> list[str]:
    """Le texte réduit à ses mots : ce que la normalisation n'a pas le droit de changer."""
    return text.split()


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('path')
    parser.add_argument('--write', action='store_true', help='écrit le fichier (sinon rapport seul)')
    parser.add_argument('--check', action='store_true',
                        help='échoue si le document n\'est pas déjà normalisé')
    args = parser.parse_args()

    original = open(args.path, encoding='utf-8').read()
    result = normalize(original)

    if words(original) != words(result):
        print('REFUS : la normalisation a changé le texte, pas seulement les retours à la ligne.')
        before, after = words(original), words(result)
        for i, (b, a) in enumerate(zip(before, after)):
            if b != a:
                print(f'  premier écart au mot {i} : {b!r} -> {a!r}')
                break
        print(f'  {len(before)} mots avant, {len(after)} après')
        return 1

    def stats(text: str) -> tuple[int, int]:
        lines = [l for l in text.split('\n') if l.strip()]
        return len(lines), sum(1 for l in lines if RULE.match(l))

    lines_before, rules_before = stats(original)
    lines_after, rules_after = stats(result)
    print(f'lignes non vides : {lines_before} -> {lines_after}')
    print(f'dont numérotées   : {rules_before} ({rules_before / lines_before:.0%})'
          f' -> {rules_after} ({rules_after / lines_after:.0%})')
    print(f'mots             : {len(words(original))} (inchangé)')

    if args.check:
        if original == result:
            print(f'{args.path} : déjà normalisé ({rules_after} règles sur une ligne chacune).')
            return 0

        print(f'REFUS : {args.path} porte des règles coupées sur plusieurs lignes — '
              'relancer avec --write.', file=sys.stderr)
        for number, (before, after) in enumerate(zip(original.split('\n'), result.split('\n')), 1):
            if before != after:
                print(f'  premier écart ligne {number} :', file=sys.stderr)
                print(f'    sur disque : {before[:100]}', file=sys.stderr)
                print(f'    normalisé  : {after[:100]}', file=sys.stderr)
                break
        return 1

    if args.write:
        open(args.path, 'w', encoding='utf-8').write(result)
        print(f'écrit : {args.path}')
    else:
        print('(essai à blanc — relancer avec --write)')

    return 0


if __name__ == '__main__':
    sys.exit(main())
