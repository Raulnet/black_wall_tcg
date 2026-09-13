#!/usr/bin/env python3
"""Dérive l'index d'un règlement numéroté — par NUMÉRO DE RÈGLE, jamais par numéro de ligne.

`RULES_INDEX.md` indexait ~300 entrées par numéro de **ligne** dans le règlement. Une ligne
ajoutée en tête décale les trois cents d'un coup, et l'agent qui suit l'index lit alors la
mauvaise règle **sans aucun signal** : `sed -n '1477,1495p'` rend toujours du texte. Le numéro
de règle, lui, est un identifiant stable, unique et en tête de ligne (convention « une règle =
une ligne », `tools/rules/riftbound/normalize-rulebook.py`) : `grep -nE "^431\\."` rend la règle et ses
sous-règles, et ne se périme jamais.

Ce que la colonne « Ligne » disparue laisse comme place est une **description mécanique** — les
premiers mots du texte de la règle, ou de la première règle qui la suit quand la ligne est un
titre nu. Aucune curation : `143. Units`, `144. Units`, `145. Units` et `146. Units` cessent
d'être quatre lignes identiques parce que le document dit quatre choses différentes, pas parce
qu'un humain a résumé.

Sa longueur est `DESCRIPTION_WIDTH`, et le nombre est MESURÉ plutôt que choisi — voir la
constante.

Le générateur ne modifie JAMAIS le règlement : il le lit et écrit ailleurs.

**IL NE LIT QUE LE RÈGLEMENT DE RIFTBOUND**, et c'est la frontière de l'[ADR 0064] et non une
limite à lever : un plugin ne partage aucun outil avec un autre, ce qui se partage vit au Core
par une interface — ici le contrat `make rules-index GAME=…`. Son docstring a longtemps dit
« *il lit les deux règlements numérotés du dépôt* » ; c'était la trace de la dérive, un document
Cyberpunk non officiel ayant été ÉCRIT dans le format de Riftbound pour être lu par ses outils.
Les Comprehensive Rules officielles ont leur format à elles et leur générateur à elles
(`tools/rules/cyberpunk/`), qui n'importe rien d'ici.

Les deux ancres particulières (la section des actions de jeu, celle des mots-clés) restent
repérées par leur **titre** et non par leur numéro : un numéro de section bouge d'une révision à
l'autre, un titre non.

[ADR 0064]: ../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md

    python3 tools/rules/riftbound/index-rulebook.py REGLEMENT.md --output INDEX.md [--write|--check]
"""
import argparse
import re
import sys

# `## 000. Titre` / `### 193. Titre` / `#### 101. Titre`. Le numéro est REQUIS, ce qui garde
# `#### Last Updated: 2026-07-16` dehors : c'est un titre markdown, pas une entrée de la
# numérotation — la même borne que `NumberedMarkdownRulebookParser::HEADING`.
HEADING = re.compile(r'^(#{1,6})\s+(\d+)\.\s+(.+?)\s*$')

# `103.2.b. corps` — une règle, à n'importe quelle profondeur.
RULE = re.compile(r'^(\d+(?:\.[0-9a-z]+)*)\.\s+(.+?)\s*$')

ANY_HEADING = re.compile(r'^#+\s')
SEPARATOR = re.compile(r'^\s*-{3,}\s*$')
# La date que le document déclare — le MÊME motif que `NumberedMarkdownRulebookParser::VERSION`
# et que `diff-rulebook.py`, et il l'est depuis la task-46 tranche 2 seulement.
#
# ⚠️ Il exigeait `#### Last Updated:` et il était le TROISIÈME lecteur de cette ligne, le seul
# étroit. Deux mesures l'ont montré : `RiftboundCoreRules_fr_FR.md` écrit `### Dernière mise à
# jour: 30/03/2026`, donc son index perdait sa révision SANS UN MOT ; et une reconversion du PDF
# anglais rend `###` là où le `.md` suivi écrit `####` (la conversion ne porte pas les rangs de
# titre, `tools/rules/riftbound/README.md#rang-des-titres`), donc l'index d'un règlement reconverti
# l'aurait perdue aussi. C'est le défaut que la tranche 3 nommait de l'autre côté — « un motif
# qui n'aurait connu que la forme anglaise aurait rendu `null` sur la moitié du dossier EN
# SILENCE », `null` étant ici une réponse légitime.
UPDATED = re.compile(
    r'^#{1,6}\s+(?:Last Updated|Derni[eè]re mise [aà] jour)\s*:\s*(.+?)\s*$',
    re.IGNORECASE,
)

# Un nom en gras en tête de règle : `431. **Burn Out**`, `052. **Card,**`.
#
# `[^*]+` et surtout pas `[A-Za-z ]+` : `819. **Quick-Draw**` est un mot-clé réel, porté par six
# cartes du corpus, et un motif alphabétique le rate à cause du trait d'union — silencieusement,
# ce qui est la seule façon dont un index se trompe.
BOLD_NAME = re.compile(r'^\*\*([^*]+?)\*\*')

# Un titre nu — la troisième convention de nommage, invisible aux deux motifs habituels :
# `363. Passive Abilities` n'est ni un titre markdown ni en gras, et c'est pourtant là que vit
# la cinquième forme de capacité du pipeline. Le critère est celui de la section
# « Régénération » de l'index d'origine : capitale initiale, aucun gras, pas de ponctuation
# finale, et court.
BARE_TITLE_MAX_BYTES = 62

# Une règle de TÊTE, `408.` et non `408.1.a.` — la maille que l'index publie.
TOP_LEVEL = re.compile(r'^\d{3}$')

# La longueur d'une description, en caractères — 110 depuis le 2026-08-26 (décision Raulnet,
# task-45 tranche 2), et le nombre vient d'une RELECTURE de la table produite à 80.
#
# 80 coupait en pleine clause sur les trois entrées relevées : `052` s'arrêtait à « *Runes…* »
# (donc avant de dire ce que les runes NE sont pas), `131` à « *front face…* » (avant le renvoi
# qui dit où lire le coût), `164` à « *Fury…* » (après un domaine sur six). Une description
# tronquée au milieu de ce qu'elle annonce ne discrimine pas mieux qu'une colonne vide, ce qui
# était le défaut que cette colonne existe pour corriger.
#
# Elle reste une OPTION (`--width`) : c'est une longueur d'affichage et non une affirmation sur
# le jeu, donc rien n'interdit de la relire une troisième fois sur un règlement plus bavard.
DESCRIPTION_WIDTH = 110

# L'emphase markdown, retirée sans toucher au reste : `**gras**`, `_italique_`, `*italique*`.
# Un `*` ou un `_` n'est un marqueur que sur une FRONTIÈRE de mot — le garder au milieu d'un
# identifiant est ce qui évite qu'une description mange un caractère du document.
BOLD = re.compile(r'\*\*')
EMPHASIS = re.compile(r'(?<![A-Za-z0-9])[*_]|[*_](?![A-Za-z0-9])')
LEADING_BULLET = re.compile(r'^\*\s+')


class Entry:
    """Une ligne du règlement, classée. `kind` vaut `heading` ou `rule`."""

    __slots__ = ('kind', 'number', 'level', 'title', 'body', 'line')

    def __init__(self, kind, number, level, title, body, line):
        self.kind = kind
        self.number = number
        self.level = level
        self.title = title
        self.body = body
        self.line = line


def parse(text: str) -> tuple[list[Entry], int, list[tuple[int, str]]]:
    """Rend les entrées reconnues, le nombre de lignes de prose, et les lignes ANORMALES.

    La distinction entre les deux dernières est celle du parseur PHP, et elle vaut mieux qu'un
    « 0 ligne de forme inattendue » brut : un titre ouvre une fenêtre de prose que la première
    ligne numérotée referme. C'est ce qui autorise le préambule du règlement Cyberpunk, son
    glossaire et ses deux annexes, tout en gardant l'alarme qui compte — de la prose **entre
    deux règles** est la signature d'une mise en page qui a changé.
    """
    entries: list[Entry] = []
    prose = 0
    anomalies: list[tuple[int, str]] = []
    in_prose = True

    for offset, line in enumerate(text.split('\n')):
        number = offset + 1
        stripped = line.strip()

        if not stripped or SEPARATOR.match(line):
            continue

        heading = HEADING.match(stripped)
        if heading:
            entries.append(Entry('heading', heading.group(2), len(heading.group(1)),
                                 heading.group(3), None, number))
            in_prose = True
            continue

        rule = RULE.match(stripped)
        if rule:
            entries.append(Entry('rule', rule.group(1), 0, None,
                                 LEADING_BULLET.sub('', rule.group(2)), number))
            in_prose = False
            continue

        if ANY_HEADING.match(stripped):
            in_prose = True
        elif in_prose:
            prose += 1
        else:
            anomalies.append((number, stripped))

    return entries, prose, anomalies


def plain(text: str) -> str:
    """Le texte débarrassé de l'emphase markdown, et de rien d'autre.

    On ne touche ni à la ponctuation, ni aux guillemets typographiques, ni aux renvois : une
    description est une CITATION tronquée du document, pas une reformulation.
    """
    return re.sub(r'\s+', ' ', EMPHASIS.sub('', BOLD.sub('', text))).strip()


def truncate(text: str, width: int) -> str:
    """Tronque sur une frontière de mot, avec une ellipse qui dit que le reste existe."""
    text = plain(text)
    if len(text) <= width:
        return text

    cut = text[:width].rsplit(' ', 1)[0].rstrip(' ,;:.')
    return (cut or text[:width].rstrip()) + '…'


def name_of(body: str) -> str | None:
    """Le nom en gras d'une règle, sans sa ponctuation de phrase.

    `052. **Card,** when written…` se nomme « Card » et pas « Card, » : la virgule appartient à
    la phrase que le gras traverse, pas au concept.
    """
    match = BOLD_NAME.match(body)
    if not match:
        return None

    return plain(match.group(1)).strip(' ,.;:')


def is_title_like(body: str) -> bool:
    """Vrai quand la règle ne dit rien de plus que son propre nom.

    `413. **Draw**` et `165. Rune Pools` sont des TITRES posés sur la ligne numérotée : leur
    texte est leur nom, donc s'en servir comme description écrirait « Draw » en face de
    « Draw ». Ce qu'un lecteur veut y lire est la règle qui suit, exactement comme pour un
    titre markdown.
    """
    match = BOLD_NAME.match(body)
    if match is None:
        return False

    return plain(body[match.end():]).strip(' .:;,') == ''


def is_bare_title(body: str, raw_line: str) -> bool:
    return (
        '**' not in body
        and body[:1].isupper()
        and not body.endswith(('.', ':'))
        and len(raw_line.encode('utf-8')) < BARE_TITLE_MAX_BYTES
    )


def sections_of(entries: list[Entry]) -> dict[int, str]:
    """Pour chaque indice d'entrée, le titre de la SECTION qui la contient.

    Une section est un titre numéroté de niveau 3 ou plus — `### 193. Winning` et
    `#### 301. The Turn` en sont toutes deux, « *with no difference in meaning* » dit le
    parseur PHP. L'index d'origine ne regardait que les `####`, et rangeait donc les sept
    règles de `### 741. Counters` sous `#### 739. Special Terms` : le titre était plus parlant,
    et il désignait la mauvaise section.
    """
    current = None
    out: dict[int, str] = {}
    for index, entry in enumerate(entries):
        if entry.kind == 'heading' and entry.level >= 3:
            current = entry.title
        elif entry.kind == 'heading':
            current = None
        out[index] = current

    return out


def parts_of(entries: list[Entry]) -> dict[int, str]:
    """Idem pour la PARTIE — un titre numéroté de niveau 2 (`## 300. Playing the Game`)."""
    current = None
    out: dict[int, str] = {}
    for index, entry in enumerate(entries):
        if entry.kind == 'heading' and entry.level == 2:
            current = entry.title
        out[index] = current

    return out


def description_at(entries: list[Entry], index: int, width: int, skip_own: bool = False) -> str:
    """La description mécanique de l'entrée `index`.

    Une règle se décrit par son propre texte. Un TITRE — de section, nu, ou en gras sans rien
    derrière — n'en a pas, donc il se décrit par la première règle qui le suit :
    `165. Rune Pools` n'a même pas de `165.1.`, et ce qu'un lecteur veut y lire est le `166.`
    qui vient juste après.
    """
    entry = entries[index]
    if not skip_own and entry.kind == 'rule' and entry.body:
        return truncate(entry.body, width)

    for following in entries[index + 1:]:
        if following.kind == 'rule' and following.body and not is_title_like(following.body):
            return truncate(following.body, width)

    return ''


def describe(entries: list[Entry], index: int, width: int) -> str:
    entry = entries[index]
    title = entry.kind == 'heading' or is_title_like(entry.body or '') \
        or (entry.body is not None and is_bare_title(entry.body, f'{entry.number}. {entry.body}'))

    return description_at(entries, index, width, skip_own=title)


def scope(entries: list[Entry], anchor: int) -> range:
    """Les entrées d'une section, jusqu'au titre de rang égal ou supérieur qui la referme.

    Le rang est lu et non supposé : la section des mots-clés est `#### 800.` chez Riftbound et
    `## 800.` chez Cyberpunk, où elle est une PARTIE qui porte cinq sections.
    """
    level = entries[anchor].level
    for offset in range(anchor + 1, len(entries)):
        candidate = entries[offset]
        if candidate.kind == 'heading' and candidate.level <= level:
            return range(anchor + 1, offset)

    return range(anchor + 1, len(entries))


def find_section(entries: list[Entry], title: str) -> int | None:
    for index, entry in enumerate(entries):
        if entry.kind == 'heading' and entry.title == title:
            return index

    return None


def build(entries: list[Entry], width: int, actions_title: str, keywords_title: str) -> dict:
    """Les cinq formes de l'index, dans l'ordre où l'index les publie."""
    sections = sections_of(entries)
    parts = parts_of(entries)

    reserved: set[int] = set()
    named: dict[str, list[dict]] = {}

    for key, title in (('actions', actions_title), ('keywords', keywords_title)):
        anchor = find_section(entries, title)
        rows = []
        if anchor is not None:
            for index in scope(entries, anchor):
                entry = entries[index]
                if entry.kind != 'rule':
                    continue
                name = name_of(entry.body)
                # `^[0-9]{3}\. \*\*[^*]+\*\*` : la table nomme les ACTIONS et les MOTS-CLÉS,
                # c'est-à-dire les règles de tête. Leurs sous-règles portent le même gras à
                # chaque alinéa (`819.1.`, `819.1.a.`…) et les lister ferait six lignes
                # `Quick-Draw` pour un mot-clé.
                if name is None or not TOP_LEVEL.match(entry.number):
                    continue
                reserved.add(index)
                rows.append({
                    'number': entry.number,
                    'name': name,
                    'section': sections[index],
                    'description': describe(entries, index, width),
                })
        named[key] = rows

    concepts, bare, section_rows = [], [], []

    for index, entry in enumerate(entries):
        if entry.kind == 'heading':
            if entry.level >= 3:
                section_rows.append({
                    'number': entry.number,
                    'name': entry.title,
                    'part': parts[index],
                    'description': describe(entries, index, width),
                })
            continue

        if index in reserved:
            continue

        name = name_of(entry.body)
        # `^[0-9]{3}\. \*\*[A-Z]` : un concept se nomme, et un nom commence par une capitale.
        # Ce qui tombe ici sont les gras de milieu de phrase (`**Main Deck**`) et les gras qui
        # ouvrent une règle sans la nommer.
        if name and TOP_LEVEL.match(entry.number) and entry.body[2:3].isupper():
            concepts.append({
                'number': entry.number,
                'name': name,
                'section': sections[index],
                'description': describe(entries, index, width),
            })
            continue

        raw = f'{entry.number}. {entry.body}'
        if TOP_LEVEL.match(entry.number) and is_bare_title(entry.body, raw):
            bare.append({
                'number': entry.number,
                'name': plain(entry.body),
                'section': sections[index],
                'description': describe(entries, index, width),
            })

    return {
        'actions': named['actions'],
        'keywords': named['keywords'],
        'bare': bare,
        'concepts': concepts,
        'sections': section_rows,
    }


def table(header: list[str], rows: list[list[str]]) -> list[str]:
    out = ['| ' + ' | '.join(header) + ' |', '|' + '---|' * len(header)]
    # Un `|` dans un texte de règle couperait la colonne en deux, en silence. Aucun des deux
    # règlements n'en imprime un ; l'échappement est là pour le troisième.
    out.extend('| ' + ' | '.join((cell or '—').replace('|', '\\|') for cell in row) + ' |'
               for row in rows)

    return out


def example_number(tables: dict) -> str:
    """Un numéro de règle RÉEL du document, pour que l'exemple de `grep` de l'en-tête marche.

    Recopier `431.2` d'un règlement dans l'index d'un autre donnerait un exemple qui ne rend
    rien — le genre de détail qu'un lecteur essaie une fois et cesse de croire.
    """
    for key in ('concepts', 'sections'):
        if tables[key]:
            return tables[key][0]['number']

    return '101'


def render(tables: dict, source: str, updated: str | None, title: str, command: str) -> str:
    sample = example_number(tables)
    out = [
        f'# {title}',
        '',
        f'> **Généré — ne pas éditer à la main.** Source : `{source}`'
        + (f', `Last Updated: {updated}`.' if updated else '.'),
        f'> Régénérer : `{command}`. Vérifier : la même commande avec `--check`.',
        '',
        '## Comment chercher',
        '',
        f'- **Numéro de règle connu** — `grep -nE "^{sample}\\." {source}`. '
        + "L'ancrage `^` compte : sans lui, le motif remonterait aussi les renvois « _See_ rule … ».",
        '- **Concept nommé** — les tables ci-dessous donnent le numéro ; le `grep` ci-dessus '
        'donne le texte.',
        '',
    ]

    out.append('## Actions de jeu')
    out.append('')
    out.extend(table(
        ['Règle', 'Action', 'Description'],
        [[row['number'], row['name'], row['description']] for row in tables['actions']],
    ))
    out.append('')

    out.append('## Mots-clés')
    out.append('')
    out.extend(table(
        ['Règle', 'Mot-clé', 'Description'],
        [[row['number'], row['name'], row['description']] for row in tables['keywords']],
    ))
    out.append('')

    out.append('## Sous-titres sans gras')
    out.append('')
    out.extend(table(
        ['Règle', 'Sous-titre', 'Section', 'Description'],
        [[row['number'], row['name'], row['section'], row['description']] for row in tables['bare']],
    ))
    out.append('')

    out.append('## Concepts nommés')
    out.append('')
    out.extend(table(
        ['Règle', 'Concept', 'Section', 'Description'],
        [[row['number'], row['name'], row['section'], row['description']]
         for row in tables['concepts']],
    ))
    out.append('')

    out.append('## Sections')
    out.append('')
    out.extend(table(
        ['Règle', 'Section', 'Partie', 'Description'],
        [[row['number'], row['name'], row['part'], row['description']]
         for row in tables['sections']],
    ))
    out.append('')

    return '\n'.join(out)


def window(line: str, other: str, span: int = 90) -> str:
    """Un extrait de `line` CENTRÉ sur le premier caractère qui diffère de `other`.

    Une troncature à gauche ne dit rien quand l'écart est au-delà : la ligne « Régénérer » de
    l'en-tête fait 200 caractères et ne diffère que vers la fin, donc `line[:100]` afficherait
    deux extraits identiques sous « premier écart ». Un garde qui ne montre pas ce qu'il
    reproche vaut à peine mieux qu'un garde muet.
    """
    at = next((i for i, (x, y) in enumerate(zip(line, other)) if x != y), min(len(line), len(other)))
    start = max(0, at - span // 3)
    end = start + span

    return ('…' if start else '') + line[start:end] + ('…' if end < len(line) else '')


def read(path: str) -> str:
    with open(path, encoding='utf-8') as handle:
        return handle.read()


def generate(path: str, width: int, actions_title: str, keywords_title: str,
             title: str, command: str) -> tuple[str, int, list[tuple[int, str]]]:
    text = read(path)
    entries, _prose, anomalies = parse(text)

    updated = None
    for line in text.split('\n'):
        match = UPDATED.match(line.strip())
        if match:
            updated = match.group(1)
            break

    tables = build(entries, width, actions_title, keywords_title)
    total = sum(len(rows) for rows in tables.values())

    return render(tables, path.rsplit('/', 1)[-1], updated, title, command), total, anomalies


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('path', help='le règlement au format numéroté')
    parser.add_argument('--output', help="où écrire l'index (défaut : la sortie standard)")
    parser.add_argument('--write', action='store_true', help='écrit --output')
    parser.add_argument('--check', action='store_true',
                        help='régénère en mémoire et échoue si --output diffère')
    parser.add_argument('--width', type=int, default=DESCRIPTION_WIDTH,
                        help=f'longueur maximale d\'une description (défaut : {DESCRIPTION_WIDTH})')
    parser.add_argument('--actions-section', default='Game Actions')
    parser.add_argument('--keywords-section', default='Keywords')
    parser.add_argument('--title', default='Index du règlement')
    parser.add_argument('--strict', action='store_true',
                        help='échoue si une ligne de forme inattendue apparaît entre deux règles')
    args = parser.parse_args()

    # La commande imprimée dans l'en-tête doit REPRODUIRE le fichier, sinon `--check` rougirait
    # sur l'index de quelqu'un qui l'a recopiée telle quelle. Les options qui changent la sortie
    # y figurent donc dès qu'elles s'écartent du défaut ; `--write` est toujours écrit, y compris
    # sous `--check`, pour que les deux passages rendent la même ligne.
    command = f'python3 tools/rules/riftbound/index-rulebook.py {args.path}'
    if args.output:
        command += f' --output {args.output}'
    if args.title != parser.get_default('title'):
        command += f' --title "{args.title}"'
    if args.width != parser.get_default('width'):
        command += f' --width {args.width}'
    if args.output:
        command += ' --write'

    result, total, anomalies = generate(
        args.path, args.width, args.actions_section, args.keywords_section, args.title, command)

    if anomalies:
        print(f'{len(anomalies)} ligne(s) de forme inattendue, entre deux règles :',
              file=sys.stderr)
        for line, content in anomalies[:5]:
            print(f'  {line}: {content[:70]}', file=sys.stderr)
        if args.strict:
            return 1

    if args.check:
        if not args.output:
            print('REFUS : --check demande --output.', file=sys.stderr)
            return 2
        try:
            on_disk = read(args.output)
        except FileNotFoundError:
            print(f'REFUS : {args.output} n\'existe pas — régénérer.', file=sys.stderr)
            return 1
        if on_disk != result:
            print(f'REFUS : {args.output} ne correspond plus à {args.path} — régénérer.',
                  file=sys.stderr)
            for number, (a, b) in enumerate(zip(on_disk.split('\n'), result.split('\n')), 1):
                if a != b:
                    print(f'  premier écart ligne {number} :', file=sys.stderr)
                    print(f'    sur disque : {window(a, b)}', file=sys.stderr)
                    print(f'    régénéré   : {window(b, a)}', file=sys.stderr)
                    break
            return 1
        print(f'{args.output} : à jour ({total} entrées).')
        return 0

    if args.write:
        if not args.output:
            print('REFUS : --write demande --output.', file=sys.stderr)
            return 2
        open(args.output, 'w', encoding='utf-8').write(result)
        print(f'écrit : {args.output} ({total} entrées, {len(result.splitlines())} lignes).')
        return 0

    sys.stdout.write(result)
    return 0


if __name__ == '__main__':
    sys.exit(main())
