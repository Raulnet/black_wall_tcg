#!/usr/bin/env python3
"""Dérive l'index du règlement Cyberpunk TCG — le format des Comprehensive Rules, et lui seul.

`RULE_Cyberpunk_TCG_EN_2026.md` est les Comprehensive Rules officielles (« SEP 1, 2026 »), et
**aucun outil du dépôt ne savait le lire** : la grammaire de Riftbound veut un numéro suivi d'un
POINT (`103.2.b. texte`, `#### 467. Scoring`), celle-ci écrit `1.4.1 texte` et
`## 01 GAME OVERVIEW` — un numéro suivi d'une ESPACE. Ce générateur est donc écrit pour CE
format.

**IL N'IMPORTE RIEN DE `tools/rules/riftbound/`, et c'est la règle et non une coïncidence**
([ADR 0064]) : CyberpunkTCG est un autre plugin — nouvelles règles, nouvel AST, nouveau moteur —
et ce qui se partage vit au Core, par une interface. Ici l'interface est le contrat
`make rules-index GAME=…`, et rien d'autre. Ce qui RESSEMBLE à l'outillage de Riftbound (une
troncature, un tableau markdown, un `--write`/`--check`) est réécrit, parce que deux plugins qui
partagent une fonction en partagent la dérive. Un test de frontière le tient dans les deux sens
(`tools/rules/test_boundary.py`).

Le générateur ne modifie JAMAIS le règlement : il le lit et écrit ailleurs. Les défauts de
conversion du document sont **publiés** — la table des anomalies — et jamais corrigés : le
document est celui de Raulnet, et un index qui réparerait sa source serait un index qui ment sur
ce que `grep` trouvera.

    python3 tools/rules/cyberpunk/index-rulebook.py REGLEMENT.md --output INDEX.md [--write|--check]

[ADR 0064]: ../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md
"""
import argparse
import re
import sys

# `## 01 GAME OVERVIEW` — DEUX chiffres, une espace, le titre. Le numéro du chapitre EST le
# premier segment des règles qu'il porte : `1.10` vit dans `01`, ce que la table des anomalies
# vérifie règle par règle plutôt que de le supposer.
CHAPTER = re.compile(r'^##\s+(\d{2})\s+(.+?)\s*$')

# `##### 3.9 NAME`, `#### 5.4 HAND`, `##### WIN CONDITIONS`, `##### DEFEATED 11.19`.
#
# Le numéro est OPTIONNEL et il peut être AVANT ou APRÈS le titre : le document porte
# `DEFEATED 11.19` (un défaut de conversion, publié et jamais corrigé), et 39 sous-titres n'en
# portent aucun. Les deux rangs `####` et `#####` sont lus sans distinction — le document mélange
# les deux dans le chapitre 05 sans que le sens change, exactement comme les `###`/`####` d'un
# autre règlement.
SUBTITLE = re.compile(r'^#{4,5}\s+(?:(\d+\.\d+)\s+)?(.+?)(?:\s+(\d+\.\d+))?\s*$')

# `1.7.2.1 Pieces you control are…` — une règle, profondeur 2 à 6, un numéro suivi d'une ESPACE.
RULE = re.compile(r'^(\d+(?:\.\d+)+)\s+(.+?)\s*$')

# `## SEP 1, 2026` — la révision que le document déclare. Il n'a AUCUN `Last Updated:` : elle est
# posée comme un titre de rang 2, au même rang que les chapitres, et c'est la seule chose qui
# l'en distingue (un chapitre commence par deux chiffres). Un motif plus large prendrait le
# chapitre 01 pour une date.
REVISION = re.compile(r'^##\s+([A-Z]{3}\s+\d{1,2},\s+\d{4})\s*$')

# `# COMPREHENSIVE RULES` — le titre du document, la seule ligne de rang 1.
DOCUMENT_TITLE = re.compile(r'^#\s+([^#].*?)\s*$')

# Les deux formes de prose que ce document écrit, et les SEULES. Tout le reste d'une ligne non
# structurelle est une ANOMALIE : ce document en porte, et les taire ferait d'un index dérivé un
# index complice.
PROSE = re.compile(r'^(EXAMPLE|TIP):')

# « *See 11.8 Draw* », « *See 9 ATTACK, FIGHT, AND STEAL > Ending an Attack* » — un renvoi de
# ce règlement porte le NUMÉRO de sa cible SUIVI DE SON NOM (révision « NOV 17, 2026 ») ; quelques
# renvois restent par nom seul (« *See Ending an Attack* »), la forme de la révision précédente.
# La borne est le point qui n'est pas DANS un numéro — un titre peut porter des virgules
# (`ATTACK, FIGHT, AND STEAL`) et un `&`, jamais un point.
SEE = re.compile(r'\bSee\s+((?:\d+(?:\.\d+)+|[^.])+?)\s*(?=\.(?!\d)|$)')

# `11.11 Pay and 11.20 X €$` — deux renvois numérotés dans un seul « See ». Coupé sur un `and`
# SUIVI D'UN NUMÉRO, et seulement là : chaque moitié porte son numéro, rien n'est deviné.
SEE_AND = re.compile(r'\s+and\s+(?=\d)')

# Le numéro en tête d'un renvoi : `11.8 Draw`, `10 EFFECTS`.
NUMBERED_TARGET = re.compile(r'^(\d+(?:\.\d+)*)\s+(.+)$')

# Le séparateur d'un chemin de renvoi : `EFFECTS > Activated Effects`, et jusqu'à trois segments
# (`TERMS > Game Actions > Call a Legend`), le premier étant un chapitre et les suivants des
# sous-titres de ce chapitre — un groupe nu du glossaire en est un.
#
# L'espace autour du chevron n'est PAS exigée, et ce n'est pas une souplesse : le document écrit
# `GAME OVERVIEW >Lose Conditions` une fois sur sept, et une espace perdue à la conversion n'est
# pas une information. Ce qui reste strict est le NOM — ni pluriel, ni `&` pour `and`.
PATH = re.compile(r'\s*>\s*')

# La longueur d'une description, en caractères — MESURÉE sur ce document et pas recopiée de
# l'autre règlement, qui publie 110.
#
# Le critère est la **première phrase**, parce que dans ce document une règle se définit dans sa
# première phrase (« *"Draw" is a game action in which you move the top card of your deck to your
# hand.* ») et que ce qui suit la précise. Mesuré sur les 92 descriptions que l'index publie :
# leur première phrase fait 77,5 caractères en médiane, et la proportion qui tient entière est de
# 77 % à 100, **83 % à 110**, **90 % à 120**, 90 % à 125 (aucun gain pour cinq caractères de
# plus) et 92 % à 130. Le genou est à 120, et c'est le nombre retenu.
#
# Elle reste une OPTION (`--width`) : c'est une longueur d'affichage et non une affirmation sur
# le jeu.
DESCRIPTION_WIDTH = 120

# Ce qu'un sous-titre sans aucune règle avant le suivant écrit dans sa colonne « Description ».
# Cinq sous-titres du document sont dans ce cas, plus trois groupes du glossaire — emprunter la
# description du voisin fabriquerait un fait, et laisser la cellule vide se lirait comme un trou
# du générateur.
NO_RULE = '(aucune règle)'


class Node:
    """Une ligne du document, classée. `kind` vaut `chapter`, `subtitle`, `rule` ou `anomaly`."""

    __slots__ = ('kind', 'number', 'title', 'body', 'line', 'chapter', 'group', 'reason')

    def __init__(self, kind, line, number=None, title=None, body=None, reason=None):
        self.kind = kind
        self.line = line
        self.number = number
        self.title = title
        self.body = body
        self.reason = reason
        self.chapter = None
        self.group = None


def parse(text: str) -> list[Node]:
    """Range chaque ligne non vide du document, ANOMALIES COMPRISES.

    Les anomalies ne sont pas un sous-produit : ce document est une conversion de PDF, et ce
    qu'elle a abîmé se lit ici — un bloc `EXAMPLE:` dont le corps précède son étiquette, une
    formule nue, une règle coupée en deux lignes, cinq phrases d'action sans numéro. Chacune est
    publiée avec sa ligne, pour que la correction se fasse dans le DOCUMENT.
    """
    nodes: list[Node] = []
    chapter = None
    group = None

    for offset, raw in enumerate(text.split('\n')):
        number = offset + 1
        line = raw.strip()
        if not line:
            continue

        if REVISION.match(line) or DOCUMENT_TITLE.match(line):
            continue

        match = CHAPTER.match(line)
        if match:
            chapter = Node('chapter', number, match.group(1), match.group(2))
            group = None
            nodes.append(chapter)
            continue

        if line.startswith('####'):
            match = SUBTITLE.match(line)
            # Un `####` que ce motif ne lit pas n'existe pas dans ce document ; s'il apparaissait,
            # le taire ferait disparaître un sous-titre de l'index sans qu'aucun compte ne bouge.
            if match is None:
                nodes.append(Node('anomaly', number, body=line, reason='sous-titre illisible'))
                continue
            node = Node('subtitle', number, match.group(1) or match.group(3),
                        match.group(2).strip())
            node.chapter = chapter
            # Un sous-titre NU ouvre un groupe : c'est la structure du glossaire (`GENERAL
            # TERMS`, `GAME ACTIONS`…) et le seul moyen de dire à quel groupe un terme appartient,
            # le document ne le numérotant pas.
            if node.number is None:
                group = node
            else:
                node.group = group
            nodes.append(node)
            if match.group(3) is not None:
                nodes.append(Node('anomaly', number, body=line,
                                  reason='numéro écrit APRÈS le titre'))
            continue

        match = RULE.match(line)
        if match:
            node = Node('rule', number, match.group(1), body=match.group(2))
            node.chapter = chapter
            node.group = group
            nodes.append(node)
            # Le numéro de chapitre EST le premier segment de ses règles. Un désaccord serait
            # une règle rangée sous le mauvais chapitre par le découpage, en silence.
            head = match.group(1).split('.')[0]
            if chapter is not None and head != chapter.number.lstrip('0'):
                nodes.append(Node('anomaly', number, body=line,
                                  reason=f'segment de tête {head} hors du chapitre '
                                         f'{chapter.number}'))
            continue

        if PROSE.match(line):
            continue

        nodes.append(Node('anomaly', number, body=line, reason='prose hors EXAMPLE/TIP'))

    return nodes


def revision(text: str) -> str | None:
    for line in text.split('\n'):
        match = REVISION.match(line.strip())
        if match:
            return re.sub(r'\s+', ' ', match.group(1))

    return None


def truncate(text: str, width: int) -> str:
    """Tronque sur une frontière de mot. Une description est une CITATION du document.

    Rien n'est reformulé, ni la ponctuation, ni les guillemets typographiques, ni les renvois :
    ce que la colonne rend doit être retrouvable par `grep` dans le document.
    """
    text = re.sub(r'\s+', ' ', text).strip()
    if len(text) <= width:
        return text

    cut = text[:width].rsplit(' ', 1)[0].rstrip(' ,;:.')

    return (cut or text[:width].rstrip()) + '…'


def following_rule(nodes: list[Node], index: int) -> Node | None:
    """La première règle qui suit, sans franchir un chapitre ni un autre sous-titre.

    La borne est ce qui distingue « ce titre n'a pas de règle » de « ce titre emprunte celle du
    voisin » : franchir le sous-titre suivant ferait décrire `LOSE CONDITIONS` par une règle qui
    vit sous `RESOLVE AS MUCH AS POSSIBLE`.
    """
    for node in nodes[index + 1:]:
        if node.kind in ('chapter', 'subtitle'):
            return None
        if node.kind == 'rule':
            return node

    return None


def describe(nodes: list[Node], index: int, width: int, by_number: dict[str, Node]) -> str:
    """La description d'un titre : sa propre règle si elle existe, sinon la première qui suit.

    ⚠️ LA PREMIÈRE BRANCHE N'A AUCUN OCCUPANT DANS CE DOCUMENT, et c'est une mesure : sur les 56
    sous-titres numérotés, **zéro** porte une règle de son propre numéro — `11.1 COST` est suivi
    de `11.1.1` et jamais d'un `11.1`. Elle est écrite quand même parce que la question se pose à
    chaque révision et qu'une réponse fabriquée serait invisible ; ce qui la rendrait fausse est
    de l'écarter en silence.
    """
    node = nodes[index]
    own = by_number.get(node.number) if node.number else None
    if own is not None:
        return truncate(own.body, width)

    rule = following_rule(nodes, index)

    return truncate(rule.body, width) if rule is not None else NO_RULE


def resolve(target: str, chapters: dict[str, Node],
            subtitles: dict[tuple[str, str], Node],
            numbers: dict[str, Node] | None = None) -> tuple[Node | None, str]:
    """Le titre que désigne un renvoi et `''`, ou `None` et le motif — lu SANS aucune souplesse.

    Ni pluriel, ni synonyme, ni `&` pour `and` : un renvoi qui ne tombe pas juste est un défaut
    du document, et le résoudre approximativement le cacherait. Les non résolus sont publiés.

    Un renvoi NUMÉROTÉ (`11.8 Draw`) se résout par son numéro, et son nom doit être le titre que
    ce numéro porte : un numéro et un nom en désaccord ne se résolvent pas, puisque choisir l'un
    des deux serait deviner.
    """
    numbered = NUMBERED_TARGET.match(target)
    if numbered is not None and numbers is not None:
        return resolve_numbered(numbered.group(1), numbered.group(2), subtitles, numbers)

    segments = [normalise(part) for part in PATH.split(target)]

    if len(segments) == 1:
        key = segments[0]
        if key in chapters:
            return chapters[key], ''
        matches = [node for (chapter, title), node in subtitles.items() if title == key]
        if len(matches) > 1:
            return None, 'nom porté par plusieurs titres'

        return (matches[0], '') if matches else (None, 'aucun titre de ce nom')

    chapter = chapters.get(segments[0])
    if chapter is None:
        return None, 'aucun chapitre de ce nom'

    return within(chapter, segments[1:], subtitles)


def within(chapter: Node, segments: list[str],
           subtitles: dict[tuple[str, str], Node]) -> tuple[Node | None, str]:
    """Le dernier segment d'un chemin `CHAPITRE > Sous-titre`, cherché dans CE chapitre."""
    found = chapter
    for segment in segments:
        found = subtitles.get((chapter.number, segment))
        if found is None:
            return None, 'aucun sous-titre de ce nom dans ce chapitre'

    return found, ''


def resolve_numbered(number: str, path: str, subtitles: dict[tuple[str, str], Node],
                     numbers: dict[str, Node]) -> tuple[Node | None, str]:
    """`11.8 Draw`, `10 EFFECTS > Pending Resolution` : le numéro désigne, le nom confirme."""
    segments = [normalise(part) for part in PATH.split(path)]
    node = numbers.get(number)
    if node is None:
        return None, 'aucun chapitre ni sous-titre de ce numéro'
    if normalise(node.title) != segments[0]:
        return None, f'le numéro {number} porte « {node.title} »'
    if len(segments) == 1:
        return node, ''
    if node.kind != 'chapter':
        return None, 'un chemin sous un sous-titre'

    return within(node, segments[1:], subtitles)


def normalise(title: str) -> str:
    """La forme sous laquelle deux titres se comparent : majuscules, ponctuation aplatie.

    Le document écrit « *See Sell* » pour le sous-titre `11.9 SELL` et « *See ATTACK, FIGHT, AND
    STEAL* » pour un chapitre : la casse et la ponctuation ne portent aucune information, le
    reste si.
    """
    return re.sub(r'[^A-Z0-9]+', ' ', title.upper()).strip()


def references(nodes: list[Node]) -> tuple[list[dict], list[dict]]:
    """Les renvois du document, résolus et non résolus — deux listes, jamais une avec des trous."""
    chapters = {normalise(node.title): node for node in nodes if node.kind == 'chapter'}
    subtitles: dict[tuple[str, str], Node] = {}
    for node in nodes:
        if node.kind == 'subtitle' and node.chapter is not None:
            subtitles.setdefault((node.chapter.number, normalise(node.title)), node)
    # Un chapitre se cite sans son zéro (`See 10 EFFECTS`, `See 1 GAME OVERVIEW`).
    numbers = {node.number.lstrip('0'): node for node in nodes if node.kind == 'chapter'}
    numbers.update({node.number: node for node in nodes if node.kind == 'subtitle' and node.number})

    resolved: list[dict] = []
    unresolved: list[dict] = []
    for node in nodes:
        if node.kind != 'rule':
            continue
        for match in SEE.finditer(node.body):
            for part in SEE_AND.split(re.sub(r'\s+', ' ', match.group(1)).strip()):
                row, found = reference(node, part, chapters, subtitles, numbers)
                (unresolved if found is None else resolved).append(row)

    return resolved, unresolved


def reference(node: Node, target: str, chapters: dict[str, Node],
              subtitles: dict[tuple[str, str], Node], numbers: dict[str, Node]) -> tuple:
    found, reason = resolve(target, chapters, subtitles, numbers)
    row = {'from': node.number, 'target': target, 'line': node.line}
    if found is None:
        row['reason'] = reason
    else:
        row['number'] = found.number
        row['title'] = found.title
        row['kind'] = found.kind

    return row, found


def build(nodes: list[Node], width: int, terms_chapter: str) -> dict:
    """Les six tables de l'index, dans l'ordre où il les publie."""
    by_number = {node.number: node for node in nodes if node.kind == 'rule'}

    chapters, numbered, bare = [], [], []
    terms: dict[str, list[dict]] = {}
    terms_key = normalise(terms_chapter)

    for index, node in enumerate(nodes):
        if node.kind == 'chapter':
            chapters.append({
                'number': node.number,
                'title': node.title,
                'description': describe(nodes, index, width, by_number),
            })
            continue
        if node.kind != 'subtitle':
            continue

        row = {
            'number': node.number,
            'title': node.title,
            'chapter': node.chapter.title if node.chapter else None,
            'group': node.group.title if node.group else None,
            'description': describe(nodes, index, width, by_number),
        }

        # Le chapitre du glossaire est repéré par son TITRE et jamais par son numéro : un numéro
        # de chapitre bouge d'une révision à l'autre, un titre non.
        if node.chapter is not None and normalise(node.chapter.title) == terms_key:
            if node.number is None:
                terms.setdefault(node.title, [])
            else:
                terms.setdefault(node.group.title if node.group else '(hors groupe)',
                                 []).append(row)
            continue

        (numbered if node.number else bare).append(row)

    return {
        'chapters': chapters,
        'numbered': numbered,
        'bare': bare,
        'terms': terms,
        'anomalies': [{'line': node.line, 'reason': node.reason, 'body': node.body}
                      for node in nodes if node.kind == 'anomaly'],
    }


def table(header: list[str], rows: list[list[str]]) -> list[str]:
    out = ['| ' + ' | '.join(header) + ' |', '|' + '---|' * len(header)]
    # Un `|` dans un texte de règle couperait la colonne en deux, en silence. Ce document n'en
    # imprime aucun ; l'échappement est là pour la révision suivante.
    out.extend('| ' + ' | '.join((cell or '—').replace('|', '\\|') for cell in row) + ' |'
               for row in rows)

    return out


def render(tables: dict, source: str, updated: str | None, title: str, command: str,
           resolved: list[dict], unresolved: list[dict]) -> str:
    sample = tables['chapters'][0]['number'].lstrip('0') + '.1' if tables['chapters'] else '1.1'
    out = [
        f'# {title}',
        '',
        f'> **Généré — ne pas éditer à la main.** Source : `{source}`'
        + (f', révision `{updated}`.' if updated else '.'),
        f'> Régénérer : `{command}`. Vérifier : la même commande avec `--check`.',
        '',
        '## Comment chercher',
        '',
        f'- **Numéro de règle connu** — `grep -nE "^{sample.replace(".", chr(92) + ".")} " '
        f'{source}`. Une **ESPACE** après le '
        'numéro et non un point : c\'est la forme de CE document, et le piège le plus coûteux '
        'pour qui vient d\'un autre règlement. L\'ancrage `^` compte aussi — sans lui, le motif '
        'remonterait les renvois.',
        '- **Concept nommé** — les tables ci-dessous donnent le numéro ; le `grep` ci-dessus '
        'donne le texte.',
        '- **Chapitre entier** — `document/sections/NN-titre.md`, dérivé par le même passage.',
        '',
    ]

    out.append('## Chapitres')
    out.append('')
    out.extend(table(
        ['Numéro', 'Chapitre', 'Description'],
        [[row['number'], row['title'], row['description']] for row in tables['chapters']],
    ))
    out.append('')

    out.append('## Sous-titres numérotés')
    out.append('')
    out.extend(table(
        ['Règle', 'Sous-titre', 'Chapitre', 'Description'],
        [[row['number'], row['title'], row['chapter'], row['description']]
         for row in tables['numbered']],
    ))
    out.append('')

    out.append('## Sous-titres sans numéro')
    out.append('')
    out.extend(table(
        ['Sous-titre', 'Chapitre', 'Description'],
        [[row['title'], row['chapter'], row['description']] for row in tables['bare']],
    ))
    out.append('')

    out.append('## Termes')
    out.append('')
    out.append('Le glossaire, **une table par groupe** — les groupes sont les sous-titres nus du '
               'chapitre, et le document ne les numérote pas.')
    out.append('')
    for group, rows in tables['terms'].items():
        out.append(f'### {group}')
        out.append('')
        if not rows:
            out.append('_Aucun terme numéroté sous ce groupe._')
            out.append('')
            continue
        out.extend(table(
            ['Règle', 'Terme', 'Description'],
            [[row['number'], row['title'], row['description']] for row in rows],
        ))
        out.append('')

    out.append('## Renvois')
    out.append('')
    out.append('Ce règlement renvoie par **NUMÉRO SUIVI DU NOM** de la cible (« *See 11.8 Draw* », '
               '« *See 10 EFFECTS > Activated Effects* »), et parfois par nom seul (« *See Ending an '
               'Attack* »). L\'index résout un renvoi numéroté par son numéro et exige que le nom soit '
               'le titre que ce numéro porte ; un renvoi par nom se résout vers le chapitre ou le '
               'sous-titre qui porte ce titre. Ce qui ne tombe pas juste est un défaut du '
               f'**document** et se lit plus bas. Mesuré : **{len(resolved)} résolus**, '
               f'**{len(unresolved)} non résolus**.')
    out.append('')
    out.extend(table(
        ['Depuis', 'Renvoi', 'Cible', 'Numéro'],
        [[row['from'], row['target'], row['title'], row['number']] for row in resolved],
    ))
    out.append('')

    out.append('### Renvois non résolus')
    out.append('')
    out.append('Aucune souplesse n\'est appliquée — ni pluriel, ni `&` pour `and`, ni chapitre '
               'deviné : un renvoi approximativement résolu cacherait le défaut au lieu de le '
               'nommer.')
    out.append('')
    out.extend(table(
        ['Depuis', 'Renvoi', 'Motif', 'Ligne'],
        [[row['from'], row['target'], row.get('reason', ''), str(row['line'])] for row in unresolved],
    ))
    out.append('')

    out.append('## Anomalies')
    out.append('')
    out.append('Ce que la grammaire a vu sans pouvoir le ranger. **Elles sont publiées et jamais '
               'corrigées** : le générateur lit le document, il n\'écrit jamais dedans — une '
               'correction se fait dans `document/`, et la régénération la fait disparaître '
               'd\'ici.')
    out.append('')
    out.extend(table(
        ['Ligne', 'Motif', 'Contenu'],
        [[str(row['line']), row['reason'], truncate(row['body'], 90)]
         for row in tables['anomalies']],
    ))
    out.append('')

    return '\n'.join(out)


def read(path: str) -> str:
    with open(path, encoding='utf-8') as handle:
        return handle.read()


def counts(tables: dict, resolved: list[dict], unresolved: list[dict]) -> str:
    terms = sum(len(rows) for rows in tables['terms'].values())

    return (f"{len(tables['chapters'])} chapitres, {len(tables['numbered'])} sous-titres "
            f"numérotés, {len(tables['bare'])} nus, {terms} termes en "
            f"{len(tables['terms'])} groupes, {len(resolved)}/{len(resolved) + len(unresolved)} "
            f"renvois résolus, {len(tables['anomalies'])} anomalies")


def generate(path: str, width: int, terms_chapter: str, title: str, command: str) -> tuple:
    text = read(path)
    nodes = parse(text)
    tables = build(nodes, width, terms_chapter)
    resolved, unresolved = references(nodes)
    rendered = render(tables, path.rsplit('/', 1)[-1], revision(text), title, command,
                      resolved, unresolved)

    return rendered, tables, resolved, unresolved


def window(line: str, other: str, span: int = 90) -> str:
    """Un extrait CENTRÉ sur le premier caractère qui diffère — un garde doit montrer ce qu'il
    reproche."""
    at = next((i for i, (x, y) in enumerate(zip(line, other)) if x != y),
              min(len(line), len(other)))
    start = max(0, at - span // 3)
    end = start + span

    return ('…' if start else '') + line[start:end] + ('…' if end < len(line) else '')


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('path', help='le règlement Cyberpunk TCG (Comprehensive Rules)')
    parser.add_argument('--output', help="où écrire l'index (défaut : la sortie standard)")
    parser.add_argument('--write', action='store_true', help='écrit --output')
    parser.add_argument('--check', action='store_true',
                        help='régénère en mémoire et échoue si --output diffère')
    parser.add_argument('--width', type=int, default=DESCRIPTION_WIDTH,
                        help=f"longueur d'une description (défaut : {DESCRIPTION_WIDTH})")
    parser.add_argument('--terms-chapter', default='TERMS',
                        help='le TITRE du chapitre glossaire (jamais son numéro)')
    parser.add_argument('--title', default='Index du règlement')
    parser.add_argument('--strict', action='store_true',
                        help='échoue si le document porte une anomalie')
    args = parser.parse_args()

    # La commande imprimée dans l'en-tête doit REPRODUIRE le fichier, sinon `--check` rougirait
    # chez qui la recopie telle quelle. Les options qui changent la sortie y figurent dès
    # qu'elles s'écartent du défaut.
    command = f'python3 tools/rules/cyberpunk/index-rulebook.py {args.path}'
    if args.output:
        command += f' --output {args.output}'
    if args.title != parser.get_default('title'):
        command += f' --title "{args.title}"'
    if args.width != parser.get_default('width'):
        command += f' --width {args.width}'
    if args.output:
        command += ' --write'

    result, tables, resolved, unresolved = generate(
        args.path, args.width, args.terms_chapter, args.title, command)
    summary = counts(tables, resolved, unresolved)

    if args.strict and tables['anomalies']:
        print(f"REFUS : {len(tables['anomalies'])} anomalie(s) dans {args.path}.",
              file=sys.stderr)
        for row in tables['anomalies'][:5]:
            print(f"  {row['line']}: {row['reason']} — {row['body'][:60]}", file=sys.stderr)
        return 1

    if args.check:
        if not args.output:
            print('REFUS : --check demande --output.', file=sys.stderr)
            return 2
        try:
            on_disk = read(args.output)
        except FileNotFoundError:
            print(f"REFUS : {args.output} n'existe pas — régénérer.", file=sys.stderr)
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
        print(f'{args.output} : à jour ({summary}).')
        return 0

    if args.write:
        if not args.output:
            print('REFUS : --write demande --output.', file=sys.stderr)
            return 2
        with open(args.output, 'w', encoding='utf-8') as handle:
            handle.write(result)
        print(f'écrit : {args.output} ({summary}).')
        return 0

    sys.stdout.write(result)

    return 0


if __name__ == '__main__':
    sys.exit(main())
