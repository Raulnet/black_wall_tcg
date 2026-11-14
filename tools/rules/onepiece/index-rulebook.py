#!/usr/bin/env python3
"""Dérive l'INDEX PAR NUMÉRO des Règles complètes de One Piece Card Game.

Un règlement se consulte par numéro et jamais par ligne : l'index dit QUEL numéro ouvrir pour une
question (« où est défini [Bloqueur] ? », « où est l'étape de contre ? »), puis
`grep -nE '^7\\.1\\.3\\. ' …` donne le texte. **Il ne porte aucun numéro de ligne** — un index ancré
sur des lignes se périme en silence le jour où le document en gagne une — et un test le tient.

Ce qu'il dérive du markdown `OnePiece_Regles_completes_fr_FR.md` (la sortie de
`convert-rulebook.py`, une entrée par ligne) :

- la révision (`Version …`, `Dernière mise à jour : …`) et les comptes, par profondeur ;
- les onze chapitres et leur nombre d'entrées ;
- par chapitre, ses INTITULÉS de profondeur 2 et 3 (voir `is_heading`) ;
- les mots-clefs du chapitre 10, forme imprimée → numéro de l'entrée qui la définit ;
- les cinq numéros que le PDF imprime hors de sa forme `N-N.`, imprimé dans le PDF → écrit dans ce
  document (`OFF_FORM_IN_PDF`) ;
- les renvois d'un chapitre vers un autre.

**Les numéros du markdown s'écrivent à POINTS** (`1.2.1.1.`, [ADR 0183]) : c'est la seule forme
que l'index lit. **La lecture d'une ligne est celle du convertisseur** (`read_markdown`, importé de
ce même dossier) : le markdown est SA sortie, et deux lectures du même format dans le même plugin
dériveraient l'une de l'autre. Il n'importe rien de l'outillage d'un autre plugin ([ADR 0064]) ;
la garde `tools/rules/test_boundary.py` tient la frontière.

Le document n'est jamais modifié : il est lu, et l'index s'écrit ailleurs.

    python3 tools/rules/onepiece/index-rulebook.py REGLES.md --output INDEX.md --title TITRE --write
    python3 tools/rules/onepiece/index-rulebook.py REGLES.md --output INDEX.md --title TITRE --check

[ADR 0064]: ../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md
[ADR 0183]: ../../../docs/adr/0183-les-numeros-du-reglement-one-piece-s-ecrivent-a-points.md
"""
import argparse
import collections
import difflib
import importlib.util
import os
import re
import sys
from dataclasses import dataclass, field

HERE = os.path.dirname(os.path.abspath(__file__))
ROOT = os.path.abspath(os.path.join(HERE, '..', '..', '..'))

_spec = importlib.util.spec_from_file_location('onepiece_convert', os.path.join(HERE, 'convert-rulebook.py'))
convert = importlib.util.module_from_spec(_spec)
_spec.loader.exec_module(convert)

VERSION = re.compile(r'^Version\s+(\S+)\s*$')
UPDATED = re.compile(r'^Dernière mise à jour\s*:\s*(\S+)\s*$')

# LA FIN D'UNE PHRASE. Un `!` isolé en est une ; `!!` n'en est pas : c'est la fin du nom `DON!!`
# (`3.3. Le deck DON!!`, `6.4. Phase DON!!`), et les quatre entrées du document qui finissent par
# un `!` finissent toutes par ce nom.
SENTENCE_END = re.compile(r'(?:[.:;?…]|(?<!!)!)$')

# Une parenthèse FINALE est retirée avant de lire la fin de phrase : `(Voir 9. Traitement des
# règles)` termine une phrase (`1.2.2`), `carte(s)` termine un intitulé (`4.8. Jusqu'à X
# carte(s)`) — c'est ce qui la PRÉCÈDE qui le dit.
FINAL_PARENTHESIS = re.compile(r'\s*\([^()]*\)$')

# LES RENVOIS — la grammaire de `OnePieceRuleReferenceExtractor` (tasks E0/2.2 et 1.1.3), réécrite
# ici (le PHP de l'extracteur n'est pas un module qu'un script importe) :
#
# - un numéro à points d'au moins deux segments est un renvoi partout, sauf collé à gauche à une
#   lettre, un chiffre, un signe ou un point, ou précédé de `Version ` ; le point final n'est pas
#   capturé ;
# - un nombre seul suivi d'un point n'est un renvoi de CHAPITRE qu'après `voir`/`Voir` (mot
#   entier) ou `«`, et seulement si le point est suivi d'une espace et d'une MAJUSCULE — le titre.
DOTTED_REFERENCE = re.compile(r'(?<![\w+\-−.])(?<![Vv]ersion\s)(\d+(?:\.\d+)+)(?!\d)')
CONTEXT = r'(?:(?<!\w)[Vv]oir\s+|«\s*)'
CHAPTER_REFERENCE = re.compile(CONTEXT + r'(\d+)\.\s+(\w)')

KEYWORD_CHAPTER = '10'

# LES CINQ NUMÉROS QUE LE PDF IMPRIME HORS DE SA FORME `N-N.` (task E0/1.1), numéro de ce document →
# forme imprimée. Le markdown les écrit à la forme commune ([ADR 0183]), donc il ne les porte plus :
# l'index ne lit pas le PDF (il se régénère sans `pdftotext`), il recopie ce relevé du convertisseur,
# et un test confronte les deux là où `pdftotext` est installé.
OFF_FORM_IN_PDF = {
    '2.13': '2-13',
    '3.1.3': '3-1-3',
    '8.1.3.4': '8-1-3-4',
    '8.4': '8.4.',
    '8.6.3': '8.6.3.',
}


class MalformedDocument(Exception):
    """Une ligne du corps n'est ni un chapitre ni une entrée qui peut suivre la précédente."""


@dataclass
class Entry:
    number: str           # à points, sans point final — la clef sous laquelle `/rules` l'adresse
    printed: str          # tel que `grep` le trouve : le numéro et son point final
    text: str
    children: list[str] = field(default_factory=list)

    @property
    def depth(self) -> int:
        return self.number.count('.') + 1

    @property
    def chapter(self) -> str:
        return self.number.split('.')[0]

    @property
    def parent(self) -> str | None:
        return self.number.rsplit('.', 1)[0] if '.' in self.number else None


@dataclass
class Rulebook:
    version: str | None
    updated: str | None
    entries: dict[str, Entry]


def parse(markdown: str) -> Rulebook:
    """Les lignes non vides avant le premier `## ` sont l'en-tête ; chacune après est une entrée."""
    version = updated = None
    entries: dict[str, Entry] = {}
    previous: str | None = None
    for line in (line.strip() for line in markdown.split('\n')):
        if not line:
            continue
        if previous is None and not line.startswith('## '):
            version = _first(VERSION, line) or version
            updated = _first(UPDATED, line) or updated
            continue
        body = line[3:] if line.startswith('## ') else line
        try:
            read = convert.read_markdown(body, previous)
        except convert.NotASuccessor as refused:
            raise MalformedDocument(f'« {line[:60]} » : {refused} ne peut pas suivre {previous}')
        if read is None or (read.depth == 1) != line.startswith('## '):
            raise MalformedDocument(f'« {line[:60]} » n\'est ni un chapitre `## N.` ni une entrée')
        entries[read.number] = Entry(read.number, read.printed, read.text)
        if read.parent is not None:
            entries[read.parent].children.append(read.number)
        previous = read.number

    return Rulebook(version, updated, entries)


def _first(pattern: re.Pattern, line: str) -> str | None:
    match = pattern.match(line)

    return match.group(1) if match else None


def is_heading(entry: Entry) -> bool:
    """UN INTITULÉ : une entrée qui a des enfants et dont le texte ne finit pas comme une phrase.

    Rien dans le document ne marque un intitulé (`7.1.` est un paragraphe à la profondeur de
    `1.1. Nombre de joueurs`) : c'est une heuristique d'aide à la lecture, dite et testée. Les
    deux conditions sont nécessaires — `1.1.1.` finit par un point et n'a pas d'enfant, `8.4.1.
    Pour activer un effet, suivez la procédure suivante :` a des enfants et finit par `:`.
    """
    return bool(entry.children) and SENTENCE_END.search(FINAL_PARENTHESIS.sub('', entry.text)) is None


def references(entry: Entry) -> list[str]:
    """Les numéros que le TEXTE d'une entrée cite — son numéro de tête n'en est pas un —, dans
    l'ordre, sans doublon ni auto-renvoi."""
    found = [*DOTTED_REFERENCE.findall(entry.text),
             *(number for number, initial in CHAPTER_REFERENCE.findall(entry.text) if initial.isupper())]

    return [number for number in dict.fromkeys(found) if number != entry.number]


def depth_counts(book: Rulebook) -> dict[int, int]:
    return dict(sorted(collections.Counter(entry.depth for entry in book.entries.values()).items()))


def chapters(book: Rulebook) -> list[Entry]:
    return [entry for entry in book.entries.values() if entry.depth == 1]


def under(book: Rulebook, chapter: str) -> list[Entry]:
    return [entry for entry in book.entries.values() if entry.depth > 1 and entry.chapter == chapter]


def keywords(book: Rulebook) -> list[Entry]:
    """Les définitions du chapitre 10 : les entrées de profondeur 3, sous `10.1` et `10.2`."""
    return [entry for entry in under(book, KEYWORD_CHAPTER) if entry.depth == 3]


def off_form(book: Rulebook) -> list[tuple[str, Entry]]:
    """(forme imprimée dans le PDF, entrée de ce document) pour chaque numéro de `OFF_FORM_IN_PDF`.
    Un numéro du relevé que le document ne porte pas est une erreur, pas une ligne en moins."""
    missing = [number for number in OFF_FORM_IN_PDF if number not in book.entries]
    if missing:
        raise MalformedDocument(f'numéros hors forme absents du document : {", ".join(missing)}')

    return [(printed, book.entries[number]) for number, printed in OFF_FORM_IN_PDF.items()]


def cross_chapter(book: Rulebook) -> dict[tuple[str, str], list[str]]:
    """(chapitre qui cite, chapitre cité) → les numéros cités, dans l'ordre du document."""
    pairs: dict[tuple[str, str], list[str]] = collections.defaultdict(list)
    for entry in book.entries.values():
        for cited in references(entry):
            target = cited.split('.')[0]
            if target != entry.chapter:
                pairs[(entry.chapter, target)].append(cited)

    return dict(sorted(pairs.items(), key=lambda item: (int(item[0][0]), int(item[0][1]))))


def _cell(text: str) -> str:
    return text.replace('|', '\\|')


def render(book: Rulebook, title: str, source: str, output: str) -> str:
    command = (f'python3 tools/rules/onepiece/index-rulebook.py {source} --output {output} '
               f'--title "{title}" --write')
    name = os.path.basename(source)
    counts = depth_counts(book)
    lines = [
        f'# {title}', '',
        f'> **Généré — ne pas éditer à la main.** Source : `{name}`, version `{book.version}`, '
        f'mise à jour du `{book.updated}`.',
        f'> Régénérer : `{command}` (ou `make rules-index GAME=onepiece`). Vérifier : la même commande '
        'avec `--check`.', '',
        '## Comment chercher', '',
        f'- **Numéro connu** — `grep -nE \'^7\\.1\\.3\\. \' {name}` : des POINTS, le dernier suivi d\'une '
        'espace. **Chaque point s\'échappe** : dans une regex, `.` est un joker, et `^7.1.3. ` lirait '
        f'aussi la forme du PDF, `7-1-3. `. Un chapitre s\'écrit `## 7. Titre` (`grep -nE \'^## 7\\. \' {name}`).',
        '- **Numéro hors forme** — cinq entrées sont imprimées autrement dans le PDF (table ci-dessous) : ce '
        'document les écrit à la forme commune, et `grep`, `/rules` et le parseur les trouvent sous elle.',
        '- **Concept nommé** — les intitulés par chapitre et la table des mots-clefs donnent le numéro.',
        '- **Un chapitre entier** — `sections/` porte un fichier par chapitre, copie mot pour mot '
        '(`sections/07-attaques-de-carte-et-combats.md`) : le lire coûte un chapitre, pas le document. Le '
        f'`grep` se fait sur `{name}`, qui reste la seule source.',
        '- **Aucun numéro de ligne ici**, délibérément : le numéro de règle est la seule adresse stable.', '',
        '## Comptes', '',
        '| Chapitres | Entrées | ' + ' | '.join(f'Profondeur {depth}' for depth in counts) + ' |',
        '|---|---|' + '---|' * len(counts),
        f'| {counts.get(1, 0)} | {len(book.entries)} | ' + ' | '.join(str(n) for n in counts.values()) + ' |', '',
        '## Chapitres', '',
        '| Numéro | Chapitre | Entrées |', '|---|---|---|',
    ]
    for chapter in chapters(book):
        lines.append(f'| {chapter.number} | {_cell(chapter.text)} | {len(under(book, chapter.number))} |')
    lines += ['', '## Intitulés par chapitre', '',
              'Profondeurs 2 et 3. Un **intitulé** est une entrée qui a des enfants et dont le texte ne finit pas '
              'comme une phrase (`. : ; ? … !`, `DON!!` excepté, une parenthèse finale ôtée) — une heuristique d\'aide à la lecture : une '
              'entrée de profondeur 2 qui est un paragraphe (`7.1`) n\'y figure pas, ses intitulés de profondeur '
              '3 si.', '']
    for chapter in chapters(book):
        lines += _headings(book, chapter)
    lines += _keywords(book) + _off_form(book) + _cross_chapter(book)

    return '\n'.join(lines).rstrip('\n') + '\n'


def _headings(book: Rulebook, chapter: Entry) -> list[str]:
    lines = [f'### {chapter.number}. {chapter.text}', '']
    for entry in under(book, chapter.number):
        if entry.depth > 3 or not is_heading(entry):
            continue
        nested = entry.depth == 3 and is_heading(book.entries[entry.parent])
        lines.append(f'{"  " if nested else ""}- `{entry.number}` {entry.text}')

    return lines + ['']


def _keywords(book: Rulebook) -> list[str]:
    lines = [f'## Mots-clefs du chapitre {KEYWORD_CHAPTER}', '',
             'La forme IMPRIMÉE par le règlement, espaces comprises — c\'est elle que `grep` trouve.', '',
             '| Forme imprimée | Définie en | Famille |', '|---|---|---|']
    for entry in keywords(book):
        family = book.entries[entry.parent]
        lines.append(f'| {_cell(entry.text)} | `{entry.number}` | `{family.number}` {_cell(family.text)} |')

    return lines + ['']


def _off_form(book: Rulebook) -> list[str]:
    lines = ['## Numéros imprimés hors forme', '',
             'Des défauts du document officiel : le PDF les imprime sans leur point final ou avec des points '
             'parmi des numéros à tirets. Ce document les écrit à la forme commune (ADR 0183), et '
             '`convert-rulebook.py --anomalies` les publie.', '',
             '| Imprimé dans le PDF | Dans ce document | Texte |', '|---|---|---|']
    for printed, entry in off_form(book):
        lines.append(f'| `{printed}` | `{entry.printed}` | {_cell(_short(entry.text))} |')

    return lines + ['']


def _cross_chapter(book: Rulebook) -> list[str]:
    lines = ['## Renvois d\'un chapitre vers un autre', '',
             'Les numéros que le texte d\'une entrée cite dans un AUTRE chapitre que le sien — `(voir 6.5.3.1.)`, '
             '`« 6.6. Phase de Fin »`, `(Voir 9. Traitement des règles)`. Un chapitre cité seul apparaît sous '
             'son numéro.', '',
             '| Depuis | Vers | Renvois | Numéros cités |', '|---|---|---|---|']
    for (source, target), cited in cross_chapter(book).items():
        numbers = ', '.join(f'`{number}`' for number in dict.fromkeys(cited))
        lines.append(f'| {source} | {target} | {len(cited)} | {numbers} |')

    return lines


def _short(text: str, width: int = 70) -> str:
    return text if len(text) <= width else text[:width - 1].rstrip() + '…'


def _relative(path: str) -> str:
    return os.path.relpath(os.path.abspath(path), ROOT)


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    parser.add_argument('source', help='le markdown du règlement')
    parser.add_argument('--output', required=True, help='l\'index suivi')
    parser.add_argument('--title', required=True)
    mode = parser.add_mutually_exclusive_group(required=True)
    mode.add_argument('--write', action='store_true')
    mode.add_argument('--check', action='store_true')
    arguments = parser.parse_args(argv)

    with open(arguments.source, encoding='utf-8') as handle:
        book = parse(handle.read())
    index = render(book, arguments.title, _relative(arguments.source), _relative(arguments.output))
    if arguments.write:
        with open(arguments.output, 'w', encoding='utf-8') as handle:
            handle.write(index)
        print(f'{arguments.output} : {len(book.entries)} entrées, {len(keywords(book))} mots-clefs.')
        return 0

    tracked = ''
    if os.path.exists(arguments.output):
        with open(arguments.output, encoding='utf-8') as handle:
            tracked = handle.read()
    if tracked == index:
        print(f'{arguments.output} : à jour.')
        return 0
    print(f'ECHEC : {arguments.output} ne correspond plus à {arguments.source} — relancez avec --write.')
    diff = list(difflib.unified_diff(tracked.split('\n'), index.split('\n'), 'suivi', 'dérivé', n=0, lineterm=''))
    print('\n'.join(diff[:40]) + ('\n…' if len(diff) > 40 else ''))

    return 1


if __name__ == '__main__':
    sys.exit(main())
