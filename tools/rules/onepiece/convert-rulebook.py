#!/usr/bin/env python3
"""Convertit les Règles complètes de One Piece Card Game (PDF) en markdown — une entrée par ligne.

Le document officiel est un PDF de 30 pages sorti de Word (« ONE PIECE CARD GAME - Règles
complètes », version 1.2.1, en français). Ce script lit la sortie de `pdftotext -layout` — il
l'appelle lui-même quand on lui donne le PDF et que le binaire est là, il accepte sinon un `.txt`
déjà extrait — et écrit `OnePiece_Regles_completes_fr_FR.md` :

- un en-tête : le titre, la version et la date, recopiés tels que la page de garde les écrit ;
- le sommaire et les numéros de page RETIRÉS — ce sont des artefacts de mise en page ;
- `## N. Titre` par chapitre, puis **une entrée numérotée par ligne**, sans indentation : une
  entrée que le PDF replie sur plusieurs lignes est recollée sur une seule ;
- le texte hors numérotation (le titre « Contenu des Règles complètes ») est CONSERVÉ, à sa place.

**Les numéros s'écrivent à POINTS** ([ADR 0183]) : le PDF imprime `1-2-1-1.`, le markdown écrit
`1.2.1.1.` — en tête d'entrée comme dans les renvois du texte (`(Voir 6-5-3-1.)` → `(Voir 6.5.3.1.)`).
Le markdown est la forme de travail, et un numéro y est une adresse. Seuls les jetons que la task
E0/2.2 a recensés comme renvois sont réécrits (`PDF_REFERENCE`) ; aucun autre caractère ne change.

**Le texte officiel n'est jamais corrigé.** Un numéro que le document imprime sans son point final
(`2-13 Rareté`) ou avec des points (`8.4. Activation et résolution`) est rendu à la forme commune
(`2.13. Rareté`, `8.4. Activation…`) et **publié** comme anomalie (`--anomalies`) : imprimé dans le
PDF → écrit dans le markdown. Ce que le script répare d'autre est la mise en page seule — espaces
de justification, indentation, retours à la ligne — et c'est ce qu'un test tient : la suite des
caractères non blancs du corps extrait et celle du markdown sont identiques une fois les numéros
ramenés à la même forme, et un second test tient que rien d'autre qu'un numéro n'a changé.

**Il n'importe rien de l'outillage d'un autre plugin** ([ADR 0064]) : ces formes — numéros à
tirets dans le PDF, à points dans le markdown — sont celles de ce document, et la garde
`tools/rules/test_boundary.py` tient la frontière.

    python3 tools/rules/onepiece/convert-rulebook.py SOURCE.pdf|SOURCE.txt --output REGLES.md --write
    python3 tools/rules/onepiece/convert-rulebook.py SOURCE.pdf|SOURCE.txt --output REGLES.md --check
    python3 tools/rules/onepiece/convert-rulebook.py SOURCE.pdf|SOURCE.txt --anomalies

[ADR 0064]: ../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md
[ADR 0183]: ../../../docs/adr/0183-les-numeros-du-reglement-one-piece-s-ecrivent-a-points.md
"""
import argparse
import re
import shutil
import subprocess
import sys
from dataclasses import dataclass, field

# Un numéro de page : une ligne qui ne porte qu'un entier. Le script vérifie qu'ils forment la
# suite 1, 2, 3… dans l'ordre — un entier isolé qui n'y tomberait pas serait du texte, et un
# convertisseur qui le jetterait perdrait un mot en silence.
PAGE_NUMBER = re.compile(r'^\s*(\d+)\s*$')

# Une ligne du sommaire : un titre, une ligne de points de conduite, un numéro de page optionnel
# (« Contenu des Règles complètes » n'en a pas).
TABLE_OF_CONTENTS_LINE = re.compile(r'^.+?\s*\.{5,}\s*\d*\s*$')
TABLE_OF_CONTENTS_TITLE = 'Table des matières'

# La forme CANONIQUE d'une entrée DANS LE PDF : `1-2-1-1-1. texte` — des segments séparés par des
# tirets, un point, une espace.
CANONICAL = re.compile(r'^(\d+(?:-\d+)*)\.\s+(\S.*)$')

# Les deux formes NON canoniques que le PDF imprime, lues pour recoller l'entrée et publiées :
#
# - le point final manque : `2-13 Rareté`. Exigée : au moins un tiret ET une lettre après
#   l'espace, parce que le document replie des phrases dont la ligne suivante commence par un
#   nombre (« 1 carte du dessus… », « 1 ou plus… ») — un entier suivi d'un mot n'est pas une
#   entrée ;
# - les séparateurs sont des points : `8.4. Activation…`, `8.6.3. Si…`. Exigé : au moins deux
#   segments, sinon c'est la forme d'un chapitre.
MISSING_FINAL_DOT = re.compile(r'^(\d+(?:-\d+)+)\s+([^\W\d_].*)$')
DOTTED = re.compile(r'^(\d+(?:\.\d+)+)\.\s+(\S.*)$')

# Un RENVOI du texte, tel que le PDF l'imprime : un numéro à tirets non collé à gauche à une lettre,
# un chiffre, un signe ou un point — le recensement de la task E0/2.2, où les 45 jetons de cette
# forme sont tous des renvois. C'est le seul jeton du texte que le convertisseur réécrit (tirets →
# points) ; son point final, présent ou non, n'est pas touché.
PDF_REFERENCE = re.compile(r'(?<![\w+\-−.])\d+(?:-\d+)+(?!\d)')

# Une entrée DANS LE MARKDOWN, la forme que ce script écrit : `1.2.1.1. texte`, un chapitre `1. Titre`
# (son `## ` ôté). C'est la lecture que l'index et le découpage importent d'ici.
MARKDOWN_ENTRY = re.compile(r'^(\d+(?:\.\d+)*)\.\s+(\S.*)$')

# Une référence coupée par le retour à la ligne : la ligne finit par `4-` ou `7-1-`, la suivante
# commence par un chiffre. Le recollage se fait SANS espace — l'espace était un retour à la ligne,
# pas un caractère du document.
SPLIT_REFERENCE = re.compile(r'\d-$')

# Une liste énumérée en chiffres romains (`I.`, `II.`, `III.`) dans le texte d'une entrée : elle
# n'est pas numérotée par le règlement, elle fait partie de l'entrée qui la précède.
ROMAN_ITEM = re.compile(r'^(?:I|II|III|IV|V|VI|VII|VIII|IX|X)\.\s')


@dataclass
class Entry:
    number: str          # le numéro à POINTS, sans point final (`1.2.1.1`) — la clef de structure
    printed: str         # le numéro tel que le PDF l'imprime, point final compris s'il y est
    text: str            # le texte tel que le PDF l'imprime, renvois à tirets compris
    form: str            # canonical | missing_final_dot | dotted

    @property
    def depth(self) -> int:
        return self.number.count('.') + 1

    @property
    def parent(self) -> str | None:
        return self.number.rsplit('.', 1)[0] if '.' in self.number else None

    def line(self) -> str:
        """La ligne du markdown : le numéro à points et son point final, le texte aux renvois à points."""
        return f'{self.number}. {written(self.text)}'


def written(text: str) -> str:
    """Le texte d'une entrée tel que le markdown l'écrit : chaque renvoi à tirets réécrit à points."""
    return PDF_REFERENCE.sub(lambda match: match.group(0).replace('-', '.'), text)


@dataclass
class Document:
    header: list[str]
    prose: list[str]                       # le texte du corps qui précède le premier chapitre
    entries: list[Entry]
    page_numbers: list[int]
    table_of_contents: list[str]
    anomalies: list[str] = field(default_factory=list)
    body_lines: list[str] = field(default_factory=list)   # le corps extrait, sommaire et pages ôtés


def extract(source: str) -> str:
    """Le texte de `pdftotext -layout`, ou celui d'un `.txt` déjà extrait."""
    if not source.lower().endswith('.pdf'):
        with open(source, encoding='utf-8') as handle:
            return handle.read()

    if shutil.which('pdftotext') is None:
        sys.exit('pdftotext est absent : donnez la sortie de `pdftotext -layout` en `.txt`.')

    result = subprocess.run(['pdftotext', '-layout', source, '-'], check=True, capture_output=True)

    return result.stdout.decode('utf-8')


def squash(line: str) -> str:
    """Les espaces de justification et l'indentation sont de la mise en page, pas du texte."""
    return ' '.join(line.split())


def split_front(lines: list[str]) -> tuple[list[str], list[str], list[str]]:
    """L'en-tête, le sommaire, puis le reste. Le sommaire commence à son titre et finit à la
    dernière ligne à points de conduite."""
    start = next(i for i, line in enumerate(lines) if squash(line) == TABLE_OF_CONTENTS_TITLE)
    end = start + 1
    while end < len(lines) and (not lines[end].strip() or TABLE_OF_CONTENTS_LINE.match(lines[end])):
        end += 1

    header = [squash(line) for line in lines[:start] if line.strip()]
    table = [squash(line) for line in lines[start:end] if line.strip()]

    return header, table, lines[end:]


def drop_page_numbers(lines: list[str]) -> tuple[list[str], list[int]]:
    kept, pages = [], []
    for line in lines:
        match = PAGE_NUMBER.match(line)
        if match and int(match.group(1)) == len(pages) + 1:
            pages.append(int(match.group(1)))
        else:
            kept.append(line)

    return kept, pages


def is_successor(previous: str | None, candidate: str) -> bool:
    """`candidate` peut-il suivre `previous` dans l'arbre ? Premier enfant (`.1`), frère suivant,
    ou frère suivant d'un ancêtre. Un chapitre suit n'importe quoi s'il est le suivant."""
    if previous is None:
        return candidate == '1'

    if candidate == previous + '.1':
        return True

    parts = previous.split('.')
    for depth in range(len(parts), 0, -1):
        sibling = parts[:depth - 1] + [str(int(parts[depth - 1]) + 1)]
        if candidate == '.'.join(sibling):
            return True

    return False


class NotASuccessor(Exception):
    """Une ligne a la FORME d'une entrée mais son numéro ne peut pas suivre le précédent."""


def classify(line: str, previous: str | None) -> Entry | None:
    """Une ligne DU PDF commence-t-elle une entrée ? La forme doit être lue ET le numéro doit être un
    successeur possible du précédent — sinon c'est une continuation qui commence par un nombre."""
    for form, pattern in (('canonical', CANONICAL), ('missing_final_dot', MISSING_FINAL_DOT),
                          ('dotted', DOTTED)):
        match = pattern.match(line)
        if match is None:
            continue
        printed, text = match.group(1), match.group(2)
        number = printed.replace('-', '.')
        if not is_successor(previous, number):
            raise NotASuccessor(number)
        if form != 'missing_final_dot':
            printed += '.'

        return Entry(number, printed, text, form)

    return None


def read_markdown(line: str, previous: str | None) -> Entry | None:
    """Une ligne DU MARKDOWN (son `## ` ôté) commence-t-elle une entrée ? La forme que `render`
    écrit, une seule, et le même garde de successeur que pour le PDF."""
    match = MARKDOWN_ENTRY.match(line)
    if match is None:
        return None
    number, text = match.groups()
    if not is_successor(previous, number):
        raise NotASuccessor(number)

    return Entry(number, number + '.', text, 'canonical')


def join(current: str, continuation: str) -> tuple[str, bool]:
    """Recolle une ligne repliée. Rend aussi si une référence coupée a été recollée sans espace."""
    if SPLIT_REFERENCE.search(current) and continuation[:1].isdigit():
        return current + continuation, True

    return f'{current} {continuation}', False


def parse(raw: str) -> Document:
    lines = raw.replace('\f', '\n').split('\n')
    header, table, rest = split_front(lines)
    rest, pages = drop_page_numbers(rest)
    body = [squash(line) for line in rest if line.strip()]
    document = Document(header, [], [], pages, table, body_lines=body)

    current: Entry | None = None
    for line in body:
        try:
            entry = classify(line, current.number if current else None)
        except NotASuccessor as refused:
            entry = None
            document.anomalies.append(f'{current.number if current else "(début)"}: une ligne a la forme '
                                      f'de l\'entrée {refused} sans pouvoir la suivre — lue comme suite')
        if entry is not None:
            document.entries.append(entry)
            current = entry
            if entry.form != 'canonical':
                document.anomalies.append(f'{entry.number}: {entry.form} — imprimé « {entry.printed} », '
                                          f'écrit « {entry.number}. »')
            continue
        if current is None:
            document.prose.append(line)
            document.anomalies.append(f'(avant 1): prose hors numérotation — « {line} »')
            continue
        if ROMAN_ITEM.match(line):
            document.anomalies.append(f'{current.number}: liste en chiffres romains — « {line.split()[0]} »')
        current.text, glued = join(current.text, line)
        if glued:
            document.anomalies.append(f'{current.number}: référence coupée par la ligne, recollée — '
                                      f'« {_around(current.text, line)} »')

    _check_structure(document)

    return document


def _around(text: str, continuation: str) -> str:
    """Le mot recollé — la fin de la ligne coupée et le début de la suivante."""
    index = text.rfind(continuation)
    head = text[:index].split(' ')[-1]

    return head + continuation.split(' ')[0]


def _check_structure(document: Document) -> None:
    seen = {entry.number for entry in document.entries}
    for entry in document.entries:
        if entry.parent is not None and entry.parent not in seen:
            document.anomalies.append(f'{entry.number}: parent {entry.parent} absent du document')


def render(document: Document) -> str:
    title, *details = document.header
    blocks = [f'# {title}', *details, *document.prose]
    for entry in document.entries:
        blocks.append(f'## {entry.line()}' if entry.depth == 1 else entry.line())

    return '\n\n'.join(blocks) + '\n'


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    parser.add_argument('source', help='le PDF, ou la sortie de `pdftotext -layout`')
    parser.add_argument('--output', help='le markdown suivi')
    mode = parser.add_mutually_exclusive_group(required=True)
    mode.add_argument('--write', action='store_true')
    mode.add_argument('--check', action='store_true')
    mode.add_argument('--anomalies', action='store_true')
    arguments = parser.parse_args()

    document = parse(extract(arguments.source))
    if arguments.anomalies:
        print('\n'.join(document.anomalies))
        return 0

    if arguments.output is None:
        parser.error('--output est requis avec --write et --check')

    markdown = render(document)
    if arguments.write:
        with open(arguments.output, 'w', encoding='utf-8') as handle:
            handle.write(markdown)
        print(f'{arguments.output} : {len(document.entries)} entrées, {len(document.anomalies)} anomalies.')
        return 0

    with open(arguments.output, encoding='utf-8') as handle:
        if handle.read() != markdown:
            print(f'{arguments.output} ne correspond plus à sa source — relancez avec --write.')
            return 1
    print(f'{arguments.output} : à jour.')

    return 0


if __name__ == '__main__':
    sys.exit(main())
