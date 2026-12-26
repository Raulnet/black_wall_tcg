#!/usr/bin/env python3
"""Garde les règles que les values de Cyberpunk TCG citent : disent-elles toujours la même chose ?

La part DÉCLARÉE des values (`Resources/Values/values.json`) cite des règles par leur numéro, et un
numéro est une adresse qui bouge d'une révision à l'autre : seul le TEXTE identifie une règle
(`docs/VALUES.md#principes`). Chaque règle citée porte donc l'empreinte de son texte et la révision
où elle a été lue, et cette garde relit le règlement suivi. Trois verdicts font rougir :

- **renumérotée** — le même texte vit sous un autre numéro : on corrige l'adresse ;
- **réécrite** — un autre texte est sous le même numéro : on relit la déclaration ;
- **disparue** — ni le numéro ni le texte ne se retrouvent.

Une règle dont le texte n'a pas bougé reste verte même si le document a changé de révision : sa
`revision` dit où elle a été LUE, pas laquelle est en vigueur.

Elle tient aussi qu'AUCUN numéro n'est écrit sans son empreinte, ni dans le fichier ni dans le
dossier des values, et qu'aucune empreinte ne reste sans citation.

    python3 tools/rules/cyberpunk/check-values.py REGLEMENT.md --values VALUES.json --document README.md
    python3 tools/rules/cyberpunk/check-values.py REGLEMENT.md --print 8.6.4 8.6.5

`--print` imprime l'entrée d'une règle, à recopier APRÈS l'avoir relue : aucune option ne réécrit le
fichier, puisqu'une empreinte reposée sans lecture ne garderait plus rien.
"""
import argparse
import hashlib
import json
import os
import re
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

index_rulebook = __import__('index-rulebook')

# Le numéro d'une cible de renvoi (`See 11.8 Draw`, `See 4 CARD TYPES > Legends`) est lui aussi une
# adresse : il sort de l'empreinte, le NOM de la cible y reste.
REFERENCE_NUMBER = re.compile(r'\b\d+(?:\.\d+)*\s+(?=\S)')
QUOTES = str.maketrans({'’': "'", '‘': "'", '“': '"', '”': '"'})

# Un numéro de règle dans la prose du dossier. Le code en ligne (`1.6`, une version) et la cible d'un
# lien sont retirés avant ; ce qui suit une lettre, un `/` ou un `-` (`E16/0.1`) n'en est pas un.
CITATION = re.compile(r'(?<![\w./-])\d{1,2}(?:\.\d+)+(?![\w/])')
INLINE_CODE = re.compile(r'`[^`\n]*`')
LINK_TARGET = re.compile(r'\]\([^)]*\)')

# Les parts de la déclaration qui citent des règles ; `rules`, elle, porte leurs empreintes.
DECLARED = ('resources', 'defaults', 'rates', 'values')


def canonical(text: str) -> str:
    """Le texte dont on prend l'empreinte : sans typographie, ni blancs, ni numéro de renvoi."""
    text = index_rulebook.SEE.sub(lambda see: REFERENCE_NUMBER.sub('', see.group(0)), text)

    return re.sub(r'\s+', ' ', text.translate(QUOTES)).strip()


def fingerprint(text: str) -> str:
    return hashlib.sha256(canonical(text).encode('utf-8')).hexdigest()


def texts(rulebook: str) -> dict[str, str]:
    """Le texte de chaque numéro du règlement.

    Un numéro de SOUS-TITRE (`8.11 SELL FOR TURN`) n'a pas de phrase à lui : le citer, c'est citer sa
    section, donc son titre et tout ce qui est écrit dessous jusqu'au sous-titre suivant, les
    phrases sans numéro comprises. Les blocs `EXAMPLE:` et `TIP:` n'entrent dans aucun texte. Quand
    un numéro est à la fois un sous-titre et une règle, la règle l'emporte.
    """
    rules: dict[str, str] = {}
    sections: dict[str, list[str]] = {}
    current = None
    for node in index_rulebook.parse(rulebook):
        if node.kind == 'rule':
            rules[node.number] = node.body
        if node.kind in ('chapter', 'subtitle'):
            current = node.number if node.kind == 'subtitle' else None
            if current is not None:
                sections[current] = [node.title]
        elif current is not None and not node.body.startswith('#'):
            sections[current].append(node.body)

    return {number: ' '.join(lines) for number, lines in sections.items()} | rules


def verdicts(entries: list[dict], book: dict[str, str]) -> list[str]:
    """Une ligne par règle citée qui n'est plus où la déclaration l'a lue."""
    homes: dict[str, list[str]] = {}
    for number, text in book.items():
        homes.setdefault(fingerprint(text), []).append(number)

    out = []
    for entry in entries:
        number, read_in = entry['number'], entry['revision']
        found = homes.get(entry['fingerprint'], [])
        if number in found:
            continue
        if found:
            out.append(f'{number} RENUMÉROTÉE : le texte lu dans « {read_in} » est maintenant sous '
                       f'{" ou ".join(found)} — corriger l\'adresse.')
        elif number in book:
            out.append(f'{number} RÉÉCRITE : ce numéro porte un autre texte que dans « {read_in} » — '
                       f'relire la déclaration. Aujourd\'hui : « {book[number]} »')
        else:
            out.append(f'{number} DISPARUE : ni ce numéro ni le texte lu dans « {read_in} » ne sont '
                       'dans le règlement — relire la déclaration.')

    return out


def declared(values: dict) -> set[str]:
    """Les numéros que la déclaration écrit, où que ce soit : une liste `rules` comme une phrase."""
    parts = [part for key, part in values.items() if key in DECLARED]

    return set(CITATION.findall(json.dumps(parts, ensure_ascii=False)))


def written(markdown: str) -> set[str]:
    """Les numéros de règle écrits dans la prose et les tables du dossier."""
    return set(CITATION.findall(INLINE_CODE.sub('', LINK_TARGET.sub(']', markdown))))


def orphans(entries: list[dict], cited: dict[str, set[str]]) -> list[str]:
    """Un numéro écrit sans empreinte, une empreinte que rien ne cite, une empreinte en double."""
    known = [entry['number'] for entry in entries]
    out = [f'{number} : deux empreintes pour un seul numéro.'
           for number in sorted(set(known), key=order) if known.count(number) > 1]
    for source, numbers in cited.items():
        out += [f'{number} SANS EMPREINTE : cité par {source}, absent de `rules`.'
                for number in sorted(numbers - set(known), key=order)]
    everywhere = set().union(*cited.values())
    out += [f'{number} SANS CITATION : son empreinte est dans `rules`, plus rien ne le cite.'
            for number in sorted(set(known) - everywhere, key=order)]

    return out


def order(number: str) -> list[int]:
    return [int(part) for part in number.split('.')]


def entry(number: str, book: dict[str, str], revision: str) -> str:
    return json.dumps({'number': number, 'revision': revision, 'fingerprint': fingerprint(book[number])},
                      ensure_ascii=False)


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    parser.add_argument('rulebook', help='le règlement Cyberpunk TCG (markdown)')
    parser.add_argument('--values', help='la déclaration des values (JSON)')
    parser.add_argument('--document', help='le dossier des values (markdown)')
    parser.add_argument('--print', nargs='+', metavar='NUMERO', dest='numbers',
                        help="imprime l'entrée de ces règles, sans rien vérifier ni écrire")
    args = parser.parse_args()

    source = index_rulebook.read(args.rulebook)
    book, revision = texts(source), index_rulebook.revision(source)
    if revision is None:
        print(f'REFUS : {args.rulebook} ne déclare aucune révision.', file=sys.stderr)
        return 2
    if args.numbers:
        unknown = [number for number in args.numbers if number not in book]
        if unknown:
            print(f"REFUS : {', '.join(unknown)} absent(s) du règlement.", file=sys.stderr)
            return 2
        for number in args.numbers:
            print(f'{entry(number, book, revision)}  ← {book[number]}')
        return 0
    if not args.values or not args.document:
        parser.error('--values et --document sont requis sans --print')

    values = json.loads(index_rulebook.read(args.values))
    cited = {args.values: declared(values), args.document: written(index_rulebook.read(args.document))}
    problems = verdicts(values['rules'], book) + orphans(values['rules'], cited)
    if problems:
        print(f'REFUS : {args.values}, contre le règlement « {revision} » :', file=sys.stderr)
        for problem in problems:
            print(f'  {problem}', file=sys.stderr)
        return 1
    print(f"{args.values} : à jour ({len(values['rules'])} règles citées, "
          f'texte inchangé dans « {revision} »).')

    return 0


if __name__ == '__main__':
    sys.exit(main())
