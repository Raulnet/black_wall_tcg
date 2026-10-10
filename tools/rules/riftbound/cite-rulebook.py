#!/usr/bin/env python3
"""Recense QUI CITE QUOI — chaque numéro de règle cité par ce dépôt, avec sa nature.

`diff-rulebook.py` dit ce qui a changé dans le règlement ; celui-ci dit **ce que ça touche**.
Le projet a fait le choix (`docs/tasks/README.md` § « Méthode de travail ») de citer chaque
règle **par son numéro** dans les docblocks, les enums, les tasks et les `.agent/*.md` — c'est
ce qui rend le code lisible contre le règlement, et c'est aussi ce qui le rend **cassable** par
une renumérotation. Sans recensement, « la 432 a bougé » n'est pas une information : c'est une
question à laquelle personne ne sait répondre.

    python3 tools/rules/riftbound/cite-rulebook.py --output docs/rules-citations.md [--write|--check]
    python3 tools/rules/riftbound/cite-rulebook.py --format=json   # ce que `impact-rulebook.py` lit

## Les trois NATURES, et pourquoi elles ne se traitent pas pareil

| Nature | Où | Ce qu'un changement y coûte |
|---|---|---|
| **structurelle** | `.php` **hors** commentaire, et les dictionnaires `Resources/Knowledge/*.json` | le code *dépend* de la règle : un texte qui change est peut-être un comportement qui change, donc une **task** |
| **documentaire** | un docblock ou un commentaire PHP, `.agent/*.md`, `docs/*.md`, les `CLAUDE.md`, `document/**.md` | un renumérotage se corrige **mécaniquement**, un texte qui change se **relit** |
| **historique** | `docs/tasks/**` | on ne réécrit **pas** : une task fermée cite la règle telle qu'elle était, et un numéro qui a bougé se signale par une **note datée** en tête |

## Ce que la grammaire lit, et ce qu'elle REFUSE de lire

La grammaire des citations a été **mesurée** sur le dépôt et non supposée. Le point de départ
est `grep -rnoE "\\b[0-9]{3}(\\.[0-9a-z]+)*\\b"`, qui rend **49 825** occurrences : un `431` peut
être une règle, un code HTTP, un compte de cartes (« 1 072 »), une version de schéma (« 2.151 »),
une largeur en pixels ou le suffixe d'un identifiant de carte (`ogn-431-298`). Tout le travail
est de séparer les six.

**Trois étages, et chacun est COMPTÉ** — c'est ce qui rend le tri vérifiable plutôt que cru :

1. **les masques** neutralisent ce qui n'est pas du texte de prose (`MASKS`) ;
2. **les rejets** écartent un candidat pour un motif nommé (`--rejects` les publie) ;
3. **les preuves** promeuvent un candidat en citation (`EVIDENCE`). Un candidat sans preuve
   **n'est pas jeté** : il est rangé en `ambigu` et publié à part, parce que « la grammaire ne
   sait pas » et « ce n'est pas une citation » sont deux réponses différentes.

## Un numéro cité qui n'existe pas est une ERREUR — aujourd'hui, pas au prochain Set

Chaque numéro retenu est confronté au règlement suivi. Une citation vers un numéro qu'aucune
entrée ne porte est publiée avec son fichier et sa ligne. **Mesuré le 2026-08-27 : 84
occurrences sur 32 numéros distincts**, et elles se lisent en une phrase — une révision
antérieure du règlement numérotait autrement, et les docblocks de `Ast/Grammar/` l'ont gardée
(`472.x` pour les couches, `741.x` pour « *alone* », `181.1`/`182.1.d` pour l'état d'entrée d'un
token, et une famille Combat en `459`-`466`).

**CINQ d'entre elles sont légitimes**, et elles se reconnaissent à ce que leur propre texte les
dément : « *les tailles ne sont pas en 101.2 / 101.4 — ces numéros n'existent pas* »,
« *`165. Rune Pools` n'a même pas de `165.1.`* », la notation `363.x`, et la règle synthétique
`431.6` du rejeu à blanc de cette task. Les réécrire effacerait ce que leur task avait mesuré.

**Un numéro qui EXISTE mais parle d'autre chose n'est PAS attrapé ici**, et le dossier l'a déjà
payé : `document/deck-analyse/roadmap.md#etape-12-citations` a trouvé six citations fausses en
**lisant** les règles — 448, 441.2, 449-453 et 187 existent tous. Une citation se vérifie à la
lecture, et rien d'autre ne le fera.

## Ce que le fichier produit ne porte PAS — et pourquoi

Le rapport suivi agrège **par règle** et cite des **fichiers**, jamais des lignes. Un numéro de
ligne bouge à chaque paragraphe ajouté dans un docblock, donc un rapport ligne à ligne serait
rouge en permanence sans qu'une seule citation ait bougé. Le détail ligne à ligne existe et
n'est pas suivi : `--format=json`, que `impact-rulebook.py` consomme.
"""
import argparse
import collections
import json
import os
import re
import sys

# ---------------------------------------------------------------------------------------------
# Périmètre
# ---------------------------------------------------------------------------------------------

# Les racines balayées. `CLAUDE.md` est un FICHIER et pas un dossier, et il y est pour une raison
# de contrôle : le `CLAUDE.md` racine ne doit citer AUCUN numéro de règle (règle du dépôt, écrite
# dans ce fichier même), donc le recenseur doit pouvoir dire s'il en cite.
ROOTS = (
    'src/Plugin/Riftbound',
    '.agent',
    'docs',
    'tests/Plugin/Riftbound',
    'tests/Api',
    'CLAUDE.md',
)

# Le `CLAUDE.md` racine — l'écart se publie à part plutôt que de se noyer dans le total.
ROOT_CLAUDE = 'CLAUDE.md'

EXTENSIONS = ('php', 'md', 'json')

# Le JSON n'est lu QUE dans les dictionnaires. Le reste du dossier `Resources/` est de la donnée
# — `cards.json` porte des largeurs d'image (`"width": 744`) et des codes publics (`UNL-131/219`),
# `SymbolUsage.json` des décalages de caractère. Mesuré : 18 473 candidats pour zéro citation.
#
# ⚠️ **CE QUI EST SUIVI NE SE DÉRIVE QUE DE CE QUI EST SUIVI**, et c'est la borne la plus
# importante de ce fichier. `Resources/Knowledge/` porte deux sorties GÉNÉRÉES et gitignorées à
# côté de ses dix dictionnaires — les **1 180 artefacts** de `CardAst/` et `InteractionIndex.json`.
# Les compter ferait dépendre `docs/rules-citations.md` d'une sortie que le dépôt ne porte pas,
# donc rendrait `make rules-check` vert ou rouge selon qu'on a lancé le pipeline. Mesuré : les
# deux fois où ce défaut a été trouvé, c'est en copiant ces fichiers dans un worktree pour faire
# tourner `make test`. C'est la frontière que `resources/deck-baseline/` tient de l'autre côté.
JSON_ROOT = 'src/Plugin/Riftbound/Resources/Knowledge/'
GENERATED = ('src/Plugin/Riftbound/Resources/Knowledge/InteractionIndex.json',)

# Les règlements eux-mêmes et l'index qui en dérive. Ce ne sont pas des citations : c'est la
# SOURCE et sa projection. `RULES_INDEX.md` se régénère par `make rules-index`, donc l'y compter
# ferait porter au recensement des « citations » que personne n'a écrites.
# ⚠️ ET LE RAPPORT LUI-MÊME EN FAIT PARTIE, ce qui n'est pas une commodité : `docs/` est dans
# le périmètre, donc un rapport qui se lirait lui-même compterait ses propres tableaux comme
# des citations — et chaque régénération changerait le compte qu'elle vient d'écrire. Un
# recensement qui ne converge pas ne dit plus rien.
SOURCES = (
    'docs/rules-citations.md',
    'src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md',
    'src/Plugin/Riftbound/document/RiftboundCoreRules_fr_FR.md',
    'src/Plugin/Riftbound/document/RiftboundTournamentRules_en_EN.md',
    'src/Plugin/Riftbound/document/RULES_INDEX.md',
    # L'index d'ANCRES de la doctrine du moteur (task-146, `make moteur-index`) : ses « numéros
    # cités » sont la projection de ceux des fichiers de `.agent/moteur/`, déjà comptés là — les
    # compter deux fois ferait bouger le recensement à chaque régénération d'un dérivé.
    'src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md',
)

# Les rapports d'impact datés que `impact-rulebook.py` écrit — même raison que ci-dessus.
IMPACT_PREFIX = 'docs/rules-impact-'

# ⚠️ ET LE DÉCOUPAGE PAR SECTION AUSSI (task-45, ⚖️ n°1 rouvert le 2026-08-29). C'est la MÊME
# règle que `SOURCES` appliquée à un répertoire plutôt qu'à cinq fichiers : `document/sections/`
# est le règlement RECOPIÉ verbatim, une section par fichier, dérivé par `split-rulebook.py`.
#
# Mesuré avant d'écrire la ligne, et c'est la SECONDE colonne qui accuse : sans elle, le
# recensement passe de 17 113 à **19 111 citations** (+1 998) et de **1 152 à 2 234 règles
# citées**, c'est-à-dire qu'il DOUBLE presque. Mille quatre-vingt-deux règles y seraient
# « citées » par elles-mêmes, et le fichier suivi affirmerait que ce dépôt s'appuie sur deux
# fois plus de règlement qu'il n'en lit.
#
# Un PRÉFIXE et non une liste de fichiers : le répertoire gagne un fichier à chaque section
# qu'un Set ajoutera, et une liste nommée fichier par fichier se périmerait ce jour-là en
# silence — exactement ce que le recensement existe pour empêcher ailleurs.
# `document/history/` porte les révisions REMPLACÉES, recopiées telles quelles (task-216) : elles sont l'`OLD=` d'un
# futur `make rules-diff`, jamais une citation — les compter ferait citer deux mille règles par un document mort.
# `document/tmp/` est le dépôt d'un candidat NON SUIVI (`.gitignore`, task-216) : un arbre qui le porte citerait
# 2 449 règles de plus qu'un arbre propre, et `make rules-check` rougirait selon la présence d'un fichier que git
# ne voit pas (mesuré 2026-10-10 : 56 101 citations sur l'arbre propre, 58 410 avec le candidat).
SOURCE_DIRS = (
    'src/Plugin/Riftbound/document/sections/',
    'src/Plugin/Riftbound/document/history/',
    'src/Plugin/Riftbound/document/tmp/',
)

RULEBOOK = 'src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md'
OUTPUT = 'docs/rules-citations.md'

# ---------------------------------------------------------------------------------------------
# Le règlement : ce contre quoi on vérifie
# ---------------------------------------------------------------------------------------------

HEADING = re.compile(r'^(#{1,6})\s+(\d+)\.\s+(.+?)\s*$')
RULE = re.compile(r'^(\d+(?:\.[0-9a-z]+)*)\.\s+(.+?)\s*$')
BOLD_NAME = re.compile(r'^\*\*([^*]+?)\*\*')
VERSION = re.compile(
    r'^#{1,6}\s+(?:Last Updated|Derni[eè]re mise [aà] jour)\s*:\s*(.+?)\s*$',
    re.IGNORECASE,
)

# ---------------------------------------------------------------------------------------------
# Les masques — ce qui n'est pas de la prose, neutralisé AVANT toute recherche
# ---------------------------------------------------------------------------------------------

# `ogn-039-298`, `OGN-119a/298`, `sfd-235-star-221`, `unl-131/219`. C'est de très loin le premier
# faux ami du dépôt : le suffixe d'un identifiant de carte est le numéro du SET (298, 221, 219,
# 166, 024) et son milieu est le rang de la carte.
CARD_ID = re.compile(r'(?i)\b[a-z]{3}[-/][0-9a-z][0-9a-z-]*\*?(?:/[0-9a-z]+)*\b')
URL = re.compile(r'https?://\S+')
DATE = re.compile(r'\b\d{4}-\d{2}-\d{2}\b')

MASKS = (('url', URL), ('date', DATE), ('carte', CARD_ID))

# Une ligne de tableau markdown dont TROIS cellules au moins sont purement numériques est une
# ligne de MESURE (`| task-37 | 17 / 50 | 20 / 10 | 427 | 2 047 | 26 | 276 |`), pas une table de
# règles. Le seuil est mesuré et non choisi : les tables de règles de `.agent/moteur.md` portent
# une cellule numérique et de la prose, jamais trois nombres nus.
TABLE_ROW = re.compile(r'^\s*\|.*\|\s*$')
NUMERIC_CELL = re.compile(r'^[\s\d~*`/+,.→—σ%()  -]*$')
NUMERIC_CELLS_FOR_MEASUREMENT = 3

# ---------------------------------------------------------------------------------------------
# Le candidat, et les rejets nommés
# ---------------------------------------------------------------------------------------------

# Un numéro de règle : trois chiffres, puis des segments. La borne gauche refuse ce qui suit un
# mot, un point ou une virgule — c'est elle qui écarte `2.151` (une version de schéma CardAst) et
# `0,875` (un taux). La borne droite refuse un tiret, ce qui garde `473-480` hors du chemin
# ordinaire : une PLAGE se lit avant, par `RANGE`.
#
# ⚠️ UN SEGMENT EST UN OU DEUX CHIFFRES, OU UNE SEULE LETTRE, et ce n'est pas une commodité :
# c'est la forme mesurée du règlement (`355.10.d`, `383.4.e.2.a`, `169.10.c` — aucune exception
# sur les 2 381 entrées). Un `[0-9a-z]+` permissif faisait entrer `042.lua` de `.agent/lua.md`
# comme une citation de la règle 042, ce qui est exactement le genre de silence que ce fichier
# existe pour empêcher.
SEGMENT = r'(?:\d{1,2}|[a-z])'
CANDIDATE = re.compile(r'(?<![\w.,-])(\d{3}(?:\.' + SEGMENT + r')*)(?![\w-])')

# `473-480`, `401-406`, `805–829`. Les deux bouts sont cités ; ce qu'il y a entre eux ne l'est
# PAS — l'inventer produirait des citations que personne n'a écrites.
RANGE = re.compile(r'(?<![\w.,-])(\d{3})\s*[-–—]\s*(\d{3})(?![\w-])')

# Un séparateur de milliers : « 1 072 cartes », « 13 630 pas », « 36 422 assertions ». L'espace
# peut être fine ou insécable — ce dépôt écrit les trois.
THOUSANDS = re.compile('\\d[\\s  ]$')

# `100 %`, `21,4%`.
PERCENT = re.compile(r'^\s*%')

# `200.0`, `100.0` — un flottant PHP. Le critère n'est pas un jugement : AUCUNE des 2 381
# entrees du reglement ne porte un segment `0` (mesure), donc `NNN.0` n'est pas un numero.
ZERO_SEGMENT = re.compile(r'\.0(?:\.|$)')

# Une unité de mesure collée au nombre. La liste est FERMÉE et mesurée : elle ne contient que ce
# que le dépôt écrit réellement, parce qu'un mot de plus y écarterait une citation.
UNITS = re.compile(r'^\s*(?:px|ms|Mo|Ko|Kio|Gio|Go|dpi)\b')

# `assertStatusCodeSame(422)` — un code HTTP, pas la 422. C'est le seul faux ami qui porte un
# numéro RÉEL du règlement, donc le seul qu'aucune vérification d'existence n'attraperait.
# Les seuls caractères qui font changer d'état un balayage PHP. `\\.` d'abord : un `\\'`
# dans une chaîne ne la ferme pas. `#(?!\\[)` ensuite : `#[Attribute]` est du code.
SCAN = re.compile(r'''\\.|//|/\*|\*/|#(?!\[)|'|"|\n''', re.DOTALL)

HTTP = re.compile(r'(?:\w*[Ss]tatusCode\w*|Response::HTTP_[A-Z_]*)\s*[(:=,]?\s*$')

# ---------------------------------------------------------------------------------------------
# Les preuves — ce qui promeut un candidat en citation
# ---------------------------------------------------------------------------------------------

# `rule 431`, `règle 116`, `sous-règle 431.3`, `See rule 197`, `§305`. L'emphase markdown et les
# accents graves sont traversés : la forme canonique du règlement écrit `_See_ **_rule 197._**`.
#
# **`la` et `sa` en font partie, `les` et `des` NON**, et l'écart est MESURÉ plutôt que senti :
# ce dépôt écrit « *la 444* » et « *sa 117* » pour citer, et « *les 165 coûts* », « *des 106
# coûts* », « *de 182 à 190* » pour compter. Les deux articles singuliers rendent **835**
# citations que la grammaire rangeait en « ambigu » — dont la 117 et la 444, les deux plus
# citées du dépôt ; les pluriels en rendraient une soixantaine dont AUCUNE n'est une citation.
MARKER = re.compile(
    r'(?:^|[^\w\u00c0-\u00ff])(?:r[\u00e8e]gles?|rules?|sous-r[\u00e8e]gles?|see|voir|\u00a7|la|sa|cette)[\s*_`\u00ab"( ]*$',
    re.IGNORECASE,
)

# `(363)`, `(807, 814)`, `(473-480)`, `(190.3.a.1)` — une parenthèse qui ne contient QUE des
# numéros et des séparateurs. C'est la forme de citation la plus courte du dépôt, et la seule
# qu'aucun mot n'annonce. Le contrôle est SOUSTRACTIF : on retire les numéros du contenu, et
# ce qui reste ne doit être QUE des séparateurs — `(280 pas)` et `(835 l.)` sont des comptes.
CITATION_SEPARATORS = re.compile(r'^[\s.,;:/*`\u00ab\u00bb\u2013\u2014\u00a0-]*$')

# `// 434 — le SECOND sélecteur`, `* 355.8 — la cible`, `/** 117 … */`. Un numéro en TÊTE
# du corps d'un commentaire PHP est la façon dont ce dépôt annonce la règle qu'un bloc applique.
#
# ⚠️ ELLE NE VAUT QUE DANS UN COMMENTAIRE PHP, et la première rédaction l'appliquait à toute
# ligne : un markdown qui commence par un nombre — « 952. », « 230 sorts sur 233 » — devenait
# une citation. Un commentaire annonce sa règle en tête ; une ligne de prose commence par un
# compte, et les deux se ressemblent exactement.
COMMENT_HEAD = re.compile(r'^[\s/*#]*$')

# ... et ce qui suit doit être un SÉPARATEUR, jamais un mot. `// 434 — le second sélecteur`
# annonce une règle ; `* 576 parties, c'est-à-dire ~6 minutes` annonce un compte, et les deux
# commencent une ligne de commentaire par trois chiffres.
AFTER_HEAD = re.compile(r'^\s*(?:[-\u2013\u2014:,./)\u00bb*`]|$)')

EVIDENCE = ('segment', 'mot', 'parenthese', 'plage', 'chaine', 'tete-de-commentaire')


# ---------------------------------------------------------------------------------------------


def rulebook_numbers(text: str) -> tuple[set[str], dict[str, str], str | None]:
    """Les numéros du règlement, les NOMS de ceux qui en portent un, et la révision déclarée."""
    numbers: set[str] = set()
    named: dict[str, str] = {}
    version: str | None = None

    for line in text.split('\n'):
        stripped = line.strip()

        if version is None:
            match = VERSION.match(stripped)
            if match:
                version = match.group(1)

        heading = HEADING.match(stripped)
        if heading:
            numbers.add(heading.group(2))
            named[heading.group(2)] = heading.group(3)
            continue

        rule = RULE.match(stripped)
        if not rule:
            continue

        numbers.add(rule.group(1))
        bold = BOLD_NAME.match(rule.group(2))
        if bold:
            named.setdefault(rule.group(1), bold.group(1).strip(' ,.;:'))

    return numbers, named, version


def php_spans(text: str) -> tuple[dict[int, list[tuple[int, int]]],
                                  dict[int, set[tuple[int, int]]]]:
    """Pour chaque ligne, les colonnes qui sont du COMMENTAIRE et celles qui sont une CHAÎNE.

    Les deux réponses décident chacune d'une chose :

    - le **commentaire** sépare la nature *structurelle* de la *documentaire* dans un `.php`. Le
      même numéro n'appelle pas le même travail selon qu'il vit dans un `match` ou dans le
      docblock qui l'explique ;
    - la **chaîne** est la preuve `chaine` — `'rule' => '355.8'`, `RefusalCode::…->rule()` rendant
      `'117'`. C'est la forme d'une citation que le programme LIT, et non un humain.

    Un analyseur complet demanderait `token_get_all`, qui est du PHP. Ce balayage-ci connaît les
    quatre états qui décident — chaîne simple, chaîne double, commentaire de ligne, commentaire de
    bloc — et c'est tout ce dont la question a besoin.

    ⚠️ Il SAUTE d'un caractère intéressant au suivant (`SCAN`) au lieu de les lire tous, et ce
    n'est pas une optimisation gratuite : la première rédaction parcourait le texte caractère par
    caractère et mettait **72 secondes** sur le dépôt, c'est-à-dire deux cents fois le budget de
    `make rules-check`. Un garde qu'on n'a pas envie de lancer ne garde rien.

    ⚠️ Et `#[` n'ouvre PAS un commentaire : c'est un attribut PHP 8, et le traiter comme un
    commentaire rendrait `#[Group('…')]` documentaire alors que c'est du code.
    """
    comments: dict[int, list[tuple[int, int]]] = collections.defaultdict(list)
    strings: dict[int, set[tuple[int, int]]] = collections.defaultdict(set)

    line, line_start, state, start = 1, 0, 'code', 0

    for match in SCAN.finditer(text):
        token, at = match.group(0), match.start()

        if token == '\n':
            if state in ('line', 'block'):
                comments[line].append((start - line_start, at - line_start))
                start = at + 1
            if state == 'line':
                state = 'code'
            line, line_start = line + 1, at + 1
            continue

        if state == 'code':
            if token in ('//', '/*'):
                state, start = ('line' if token == '//' else 'block'), at
            elif token == '#':
                state, start = 'line', at
            elif token in ("'", '"'):
                state, start = ('single' if token == "'" else 'double'), at
            continue

        if state == 'block' and token == '*/':
            comments[line].append((start - line_start, at + 2 - line_start))
            state = 'code'
            continue

        if state == 'single' and token == "'":
            strings[line].add((start + 1 - line_start, at - line_start))
            state = 'code'
            continue

        if state == 'double' and token == '"':
            strings[line].add((start + 1 - line_start, at - line_start))
            state = 'code'

    return dict(comments), dict(strings)



def mask(line: str, counters: collections.Counter) -> str:
    """La ligne, ce qui n'est pas de la prose remplacé par des espaces — chaque masque compté."""
    for name, pattern in MASKS:
        def blank(match, name=name):
            counters[name] += 1
            return '\x20' * len(match.group(0))

        line = pattern.sub(blank, line)

    if TABLE_ROW.match(line):
        cells = line.split('|')
        numeric = [i for i, cell in enumerate(cells)
                   if cell.strip() and NUMERIC_CELL.match(cell) and re.search(r'\d', cell)]
        if len(numeric) >= NUMERIC_CELLS_FOR_MEASUREMENT:
            counters['tableau-de-mesure'] += len(numeric)
            cells = [('\x20' * len(cell)) if i in numeric else cell
                     for i, cell in enumerate(cells)]
            line = '|'.join(cells)

    return line


def tokens_of(line: str, tops: set[str]) -> list[tuple[str, int, int, bool]]:
    """Les candidats d'une ligne — les BOUTS D'UNE PLAGE d'abord, le reste ensuite.

    ⚠️ Les deux motifs ne peuvent pas se lire dans le même passage, et la première rédaction
    s'y est trompée : la borne droite de `CANDIDATE` refuse un tiret (`(?![\\w-])`), donc le
    `473` de `473-480` n'est **jamais** un candidat — la preuve `plage` était écrite et
    inatteignable. Une plage se lit donc à part, et ses deux bouts entrent comme des
    candidats à part entière.
    """
    found: list[tuple[str, int, int, bool]] = []
    taken: set[int] = set()

    for match in RANGE.finditer(line):
        # LES DEUX BOUTS doivent être des numéros du règlement, sinon ce n'est pas une plage
        # de règles : `RiftboundReportEffectCoverageCommand.php:227-236` est une plage de
        # LIGNES, et elle a exactement la même forme.
        if not all(match.group(group) in tops for group in (1, 2)):
            continue

        for group in (1, 2):
            found.append((match.group(group), match.start(group), match.end(group), True))
            taken.add(match.start(group))

    for match in CANDIDATE.finditer(line):
        if match.start(1) in taken:
            continue
        found.append((match.group(1), match.start(1), match.end(1), False))

    return sorted(found, key=lambda entry: entry[1])


def enclosing_parens(line: str, start: int, end: int) -> str | None:
    """Le contenu de la parenthèse qui entoure `[start, end)`, ou `None` s'il n'y en a pas."""
    opened = line.rfind('(', 0, start)
    if opened == -1:
        return None

    closed = line.find(')', end)
    if closed == -1:
        return None

    return line[opened + 1:closed]


def only_citations(inside: str, tops: set[str]) -> bool:
    """La parenthèse ne contient-elle QUE des numéros de RÈGLE et des séparateurs ?

    ⚠️ **Chaque nombre doit être un numéro du règlement**, et ce n'est pas une précaution :
    `(807/814)`, `(320/321)`, `(377/381)` et `(441/827)` sont des citations que ce dépôt
    écrit couramment, `(617/617)` et `(615/617)` sont des rapports de mesure — la forme est
    la MÊME et seule l'appartenance au règlement les sépare. Le prix est nommé : un `(830)`
    isolé, c'est-à-dire une coquille vers un numéro qui n'existe pas, redevient invisible.
    """
    tokens = CANDIDATE.findall(inside)
    if not tokens:
        return False

    if any(token.split('.')[0] not in tops for token in tokens):
        return False

    return bool(CITATION_SEPARATORS.match(CANDIDATE.sub('\x20', inside)))


def evidence_for(line: str, token: str, start: int, end: int, in_range: bool,
                 strings: set[tuple[int, int]], in_comment: bool,
                 tops: set[str]) -> str | None:
    """La preuve qui promeut ce candidat en citation, ou `None` — il sera alors `ambigu`."""
    if '.' in token:
        return 'segment'

    if in_range:
        return 'plage'

    if MARKER.search(line[:start]):
        return 'mot'

    inside = enclosing_parens(line, start, end)
    if inside is not None and only_citations(inside, tops):
        return 'parenthese'

    for opened, closed in strings:
        if opened == start and closed == end:
            return 'chaine'

    if in_comment and COMMENT_HEAD.match(line[:start]) and AFTER_HEAD.match(line[end:]):
        return 'tete-de-commentaire'

    return None


def is_comment(line_number: int, start: int,
               comments: dict[int, list[tuple[int, int]]]) -> bool:
    return any(opened <= start < closed for opened, closed in comments.get(line_number, ()))


def nature_of(relative: str, in_comment: bool) -> str:
    """La nature d'une citation — structurelle, documentaire ou historique."""
    if relative.startswith('docs/tasks/'):
        return 'historique'

    if relative.endswith('.json'):
        return 'structurelle'

    if not relative.endswith('.php'):
        return 'documentaire'

    return 'documentaire' if in_comment else 'structurelle'


def scan(root: str) -> list[tuple[str, str]]:
    """Les fichiers du périmètre, chemin relatif et chemin absolu."""
    found: list[tuple[str, str]] = []

    for entry in ROOTS:
        path = os.path.join(root, entry)

        if os.path.isfile(path):
            found.append((entry, path))
            continue

        for directory, _, filenames in os.walk(path):
            for filename in sorted(filenames):
                if '.' not in filename or filename.rsplit('.', 1)[-1] not in EXTENSIONS:
                    continue

                full = os.path.join(directory, filename)
                relative = os.path.relpath(full, root).replace(os.sep, '/')

                if relative in SOURCES or relative in GENERATED:
                    continue
                if relative.startswith(IMPACT_PREFIX):
                    continue
                if relative.startswith(SOURCE_DIRS):
                    continue
                if relative.endswith('.json') and os.path.dirname(relative) + '/' != JSON_ROOT:
                    continue

                found.append((relative, full))

    return sorted(set(found))


def census(root: str, rulebook_path: str) -> dict:
    """Le recensement complet : les citations, les inconnues, les ambiguës et les rejets."""
    with open(os.path.join(root, rulebook_path), encoding='utf-8') as handle:
        numbers, named, version = rulebook_numbers(handle.read())

    # Les têtes de numéro, calculées UNE FOIS : c'est la question que la grammaire pose le
    # plus souvent (une parenthèse, une plage, un ambigu), et la recomposer à chaque appel
    # mettait le recensement à plus d'une minute.
    tops = {number.split('.')[0] for number in numbers}

    citations: list[dict] = []
    unknown: list[dict] = []
    ambiguous: list[dict] = []
    rejects: collections.Counter = collections.Counter()
    masked: collections.Counter = collections.Counter()
    candidates = 0

    for relative, full in scan(root):
        try:
            with open(full, encoding='utf-8') as handle:
                text = handle.read()
        except (OSError, UnicodeDecodeError):
            continue

        # Le JSON passe par le même balayage : ses guillemets et ses échappements sont ceux
        # de PHP, et il n'a ni `//` ni `#` — donc les deux états qui ne le concernent pas ne
        # s'ouvrent jamais.
        comments, strings = (php_spans(text)
                             if relative.endswith(('.php', '.json'))
                             else ({}, {}))

        for line_number, raw in enumerate(text.split('\n'), 1):
            line = mask(raw, masked)

            for token, start, end, in_range in tokens_of(line, tops):
                candidates += 1
                head = line[:start]

                if THOUSANDS.search(head):
                    rejects['millier'] += 1
                    continue
                if PERCENT.match(line[end:]):
                    rejects['pourcentage'] += 1
                    continue
                if UNITS.match(line[end:]):
                    rejects['unite'] += 1
                    continue
                if HTTP.search(head):
                    rejects['code-http'] += 1
                    continue
                if ZERO_SEGMENT.search(token):
                    rejects['flottant'] += 1
                    continue

                in_comment = is_comment(line_number, start, comments)
                evidence = evidence_for(line, token, start, end, in_range,
                                        strings.get(line_number, set()), in_comment, tops)
                record = {
                    'number': token,
                    'file': relative,
                    'line': line_number,
                    'text': raw.strip()[:160],
                }

                if evidence is None:
                    if token.split('.')[0] not in tops:
                        rejects['pas-un-numero-du-reglement'] += 1
                        continue
                    ambiguous.append(record)
                    continue

                record['evidence'] = evidence
                record['nature'] = nature_of(relative, in_comment)

                if token in numbers:
                    citations.append(record)
                else:
                    unknown.append(record)

    by_rule: dict[str, dict] = {}
    for citation in citations:
        bucket = by_rule.setdefault(citation['number'], {
            'total': 0, 'structurelle': 0, 'documentaire': 0, 'historique': 0,
            'name': named.get(citation['number']), 'files': collections.Counter(),
        })
        bucket['total'] += 1
        bucket[citation['nature']] += 1
        bucket['files'][citation['file']] += 1

    natures = collections.Counter(citation['nature'] for citation in citations)
    per_root = collections.Counter()
    for citation in citations:
        per_root[next((r for r in ROOTS if citation['file'].startswith(r)), '?')] += 1

    return {
        'rulebook': {'path': rulebook_path, 'version': version, 'entries': len(numbers)},
        'summary': {
            'candidates': candidates,
            'citations': len(citations),
            'structurelle': natures['structurelle'],
            'documentaire': natures['documentaire'],
            'historique': natures['historique'],
            'rules': len(by_rule),
            'files': len({citation['file'] for citation in citations}),
            'unknown': len(unknown),
            'ambiguous': len(ambiguous),
            'masked': dict(sorted(masked.items())),
            'rejects': dict(sorted(rejects.items())),
            'perRoot': dict(sorted(per_root.items())),
        },
        'citations': citations,
        'byRule': {number: {
            'total': bucket['total'],
            'structurelle': bucket['structurelle'],
            'documentaire': bucket['documentaire'],
            'historique': bucket['historique'],
            'name': bucket['name'],
            'files': dict(bucket['files'].most_common()),
        } for number, bucket in by_rule.items()},
        'unknown': unknown,
        'ambiguous': ambiguous,
        'rootClaude': [citation for citation in citations
                       if citation['file'] == ROOT_CLAUDE],
    }


# ---------------------------------------------------------------------------------------------
# Le rapport
# ---------------------------------------------------------------------------------------------


def number(value: int) -> str:
    """Un entier avec ses milliers séparés, la typographie du reste du dossier."""
    return f'{value:,}'.replace(',', '\u00a0')


def cell(text: str, width: int = 90) -> str:
    """Une cellule de tableau markdown : sur une ligne, tronquée, et sans `|` qui coupe."""
    flat = re.sub(r'\s+', ' ', text).strip().replace('|', '\\|')

    return flat if len(flat) <= width else flat[:width].rsplit(' ', 1)[0] + '…'


def table(header: list[str], rows: list[list[str]]) -> list[str]:
    out = ['| ' + ' | '.join(header) + ' |', '|' + '---|' * len(header)]
    out.extend('| ' + ' | '.join(value or '—' for value in row) + ' |' for row in rows)

    return out


def sort_key(number: str) -> tuple:
    return tuple(int(part) if part.isdigit() else (999, part) for part in number.split('.'))


def render(result: dict, command: str, top: int) -> str:
    summary = result['summary']
    out = [
        '# Qui cite quoi — les numéros de règles cités par ce dépôt',
        '',
        '> **Fichier DÉRIVÉ, jamais corrigé à la main.**',
        f'> Régénérer : `{command}`. Vérifier : la même commande avec `--check`.',
        f"> Source : `{result['rulebook']['path']}`"
        + (f" (révision `{result['rulebook']['version']}`)" if result['rulebook']['version']
           else '')
        + f", {result['rulebook']['entries']} numéros.",
        '',
        'Il répond à la question qu\'un diff de règlement laisse ouverte : **une règle a bougé, '
        'qu\'est-ce que ça touche ?** Les trois natures ne demandent pas le même travail — une '
        'citation *structurelle* est un comportement à relire, une *documentaire* se renumérote '
        'mécaniquement, une *historique* ne se réécrit pas.',
        '',
    ]

    out.extend(table(
        ['Mesure', 'Valeur'],
        [
            ['Citations retenues', number(summary['citations'])],
            ['— structurelles', number(summary['structurelle'])],
            ['— documentaires', number(summary['documentaire'])],
            ['— historiques', number(summary['historique'])],
            ['Règles distinctes citées', number(summary['rules'])],
            ['Fichiers citants', number(summary['files'])],
            ['Citations vers un numéro **inexistant**', number(summary['unknown'])],
            ['Candidats que la grammaire ne classe pas', number(summary['ambiguous'])],
        ],
    ))
    out.append('')

    out += ['## Par racine', '']
    out.extend(table(['Racine', 'Citations'],
                     [[root, number(count)] for root, count in summary['perRoot'].items()]))
    out.append('')

    out += ['## Ce que la grammaire écarte, et sous quel nom', '',
            'Chaque famille est **comptée** plutôt que crue : c\'est la seule façon de dire '
            'qu\'un tri de 49 825 occurrences brutes en a gardé '
            f"{number(summary['citations'])}.", '']
    out.extend(table(
        ['Masque ou rejet', 'Occurrences', 'Ce que c\'est'],
        [[name, number(count), REJECT_REASON.get(name, '—')]
         for name, count in sorted({**summary['masked'], **summary['rejects']}.items(),
                                   key=lambda pair: -pair[1])],
    ))
    out.append('')

    ranking = sorted(result['byRule'].items(),
                     key=lambda pair: (-pair[1]['total'], sort_key(pair[0])))

    out += [f'## Les {top} règles les plus citées', '',
            '**Ce classement est un résultat en soi** : ce sont les règles dont un changement '
            'coûte le plus cher, et elles ne sont pas celles qu\'on aurait nommées de mémoire.',
            '']
    out.extend(table(
        ['Règle', 'Nom', 'Total', 'S', 'D', 'H', 'Fichiers en tête'],
        [[number, cell(bucket['name'] or '—', 40), str(bucket['total']),
          str(bucket['structurelle']), str(bucket['documentaire']), str(bucket['historique']),
          cell(', '.join(f'`{path}`' for path in list(bucket['files'])[:2]), 110)]
         for number, bucket in ranking[:top]],
    ))
    out.append('')

    out += ['## Toutes les règles citées', '',
            'Par numéro. `S` / `D` / `H` sont les trois natures ; la colonne « Fichiers » en '
            'nomme au plus trois, et jamais une ligne — un numéro de ligne bouge à chaque '
            'paragraphe ajouté, donc un rapport ligne à ligne serait rouge en permanence. Le '
            'détail complet est dans `--format=json`, qui n\'est pas suivi.', '']
    out.extend(table(
        ['Règle', 'Nom', 'Total', 'S', 'D', 'H', 'Fichiers'],
        [[number, cell(bucket['name'] or '—', 40), str(bucket['total']),
          str(bucket['structurelle']), str(bucket['documentaire']), str(bucket['historique']),
          cell(', '.join(f'`{path}`' for path in list(bucket['files'])[:3]), 150)]
         for number, bucket in sorted(result['byRule'].items(),
                                      key=lambda pair: sort_key(pair[0]))],
    ))
    out.append('')

    out += ['## Citations vers un numéro que le règlement ne porte pas', '']
    if result['unknown']:
        out += ['Une par ligne, avec son fichier : c\'est la seule section de ce rapport où le '
                'numéro de ligne compte, parce qu\'il faut aller voir.', '']
        out.extend(table(
            ['Règle citée', 'Nature', 'Fichier', 'Ligne', 'Contexte'],
            [[row['number'], row['nature'], f"`{row['file']}`", str(row['line']),
              cell(row['text'], 80)]
             for row in sorted(result['unknown'],
                               key=lambda row: (row['file'], row['line']))],
        ))
    else:
        out.append('**Aucune.** Chaque numéro cité par ce dépôt existe dans le règlement suivi.')
    out.append('')

    out += ['## Ce que la grammaire ne sait pas classer', '',
            'Un nombre de trois chiffres qui **tombe dans la plage du règlement** mais qu\'aucune '
            'preuve n\'accompagne — ni segment, ni mot annonceur, ni parenthèse de citation. '
            'C\'est presque toujours un compte de mesure ; le lister plutôt que le jeter est ce '
            'qui permet d\'en juger. Groupé par nombre, les dix plus fréquents en tête.', '']
    grouped = collections.Counter(row['number'] for row in result['ambiguous'])
    samples = {}
    for row in result['ambiguous']:
        samples.setdefault(row['number'], row)
    out.extend(table(
        ['Nombre', 'Occurrences', 'Un exemple'],
        [[number, str(count), cell(f"`{samples[number]['file']}` — "
                                   f"{samples[number]['text']}", 110)]
         for number, count in grouped.most_common(top)],
    ))
    out.append('')

    out += ['## Le `CLAUDE.md` racine ne doit citer aucun numéro', '',
            'C\'est une règle du dépôt, écrite dans ce fichier même : « *le moment où la racine '
            'explique ce que fait telle règle numérotée, un second jeu hérite d\'une '
            'affirmation qui est fausse pour lui* ».', '']
    if result['rootClaude']:
        out += [f"**{len(result['rootClaude'])} écarts**, listés et **non corrigés ici** — les "
                'reprendre est un travail de rédaction, pas de recensement.', '']
        out.extend(table(
            ['Ligne', 'Règle', 'Contexte'],
            [[str(row['line']), row['number'], cell(row['text'], 100)]
             for row in sorted(result['rootClaude'], key=lambda row: row['line'])],
        ))
    else:
        out.append('**Aucun écart.**')
    out.append('')

    return '\n'.join(out)


REJECT_REASON = {
    'carte': 'un identifiant de carte (`ogn-039-298`) — son suffixe est le numéro du set',
    'url': 'une adresse',
    'date': 'une date `AAAA-MM-JJ`',
    'tableau-de-mesure': 'une cellule d\'une ligne de tableau à trois nombres nus ou plus',
    'millier': 'un séparateur de milliers (« 1 072 cartes »)',
    'pourcentage': 'un pourcentage',
    'unite': 'une unité collée (`px`, `ms`, `Mo`…)',
    'code-http': 'un code HTTP (`assertStatusCodeSame(422)`) — le seul faux ami à porter un '
                 'numéro RÉEL du règlement',
    'pas-un-numero-du-reglement': 'un nombre hors de toute plage du règlement, sans preuve',
    'flottant': 'un flottant PHP (`200.0`) — aucune règle ne porte un segment `0`',
}


def read(path: str) -> str:
    with open(path, encoding='utf-8') as handle:
        return handle.read()


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--root', default='.', help='la racine du dépôt (défaut : .)')
    parser.add_argument('--rulebook', default=RULEBOOK)
    parser.add_argument('--output', help=f'où écrire (défaut : la sortie standard, {OUTPUT})')
    parser.add_argument('--format', choices=('md', 'json'), default='md')
    parser.add_argument('--write', action='store_true', help='écrit --output')
    parser.add_argument('--check', action='store_true',
                        help='compare --output à ce qui serait écrit, et sort en 1 si ça diffère')
    parser.add_argument('--top', type=int, default=25,
                        help='lignes des tables de tête (défaut : 25)')
    args = parser.parse_args()

    result = census(args.root, args.rulebook)

    if args.format == 'json':
        rendered = json.dumps(result, ensure_ascii=False, indent=2) + '\n'
    else:
        command = 'make rules-index'
        rendered = render(result, command, args.top)

    if args.check:
        if not args.output:
            print('REFUS : --check demande --output.', file=sys.stderr)
            return 2

        path = os.path.join(args.root, args.output)
        if not os.path.exists(path):
            print(f'ECHEC : {args.output} est absent. `make rules-index`.', file=sys.stderr)
            return 1

        current = read(path)
        if current == rendered:
            print(f"OK : {args.output} à jour "
                  f"({result['summary']['citations']} citations, "
                  f"{result['summary']['rules']} règles).")
            return 0

        print(f'ECHEC : {args.output} ne correspond plus au dépôt. `make rules-index`.',
              file=sys.stderr)
        for line in difference(current, rendered)[:12]:
            print('  ' + line, file=sys.stderr)

        return 1

    if args.write:
        if not args.output:
            print('REFUS : --write demande --output.', file=sys.stderr)
            return 2

        with open(os.path.join(args.root, args.output), 'w', encoding='utf-8') as handle:
            handle.write(rendered)
        print(f"écrit : {args.output} — {result['summary']['citations']} citations, "
              f"{result['summary']['rules']} règles, "
              f"{result['summary']['unknown']} numéro(s) inexistant(s).")
        return 0

    sys.stdout.write(rendered)

    return 0


def difference(current: str, expected: str) -> list[str]:
    """Les premières lignes qui divergent — de quoi savoir quoi regarder sans ouvrir un diff."""
    out = []
    old, new = current.split('\n'), expected.split('\n')

    for index in range(max(len(old), len(new))):
        left = old[index] if index < len(old) else '<absente>'
        right = new[index] if index < len(new) else '<absente>'
        if left != right:
            out.append(f'ligne {index + 1} : suivi = {left[:80]}')
            out.append(f'{" " * 10}   dérivé = {right[:80]}')

    return out


if __name__ == '__main__':
    sys.exit(main())
