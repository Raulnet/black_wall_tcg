#!/usr/bin/env python3
"""Compare deux règlements numérotés — PAR NUMÉRO DE RÈGLE, et nomme les DÉCALAGES.

Un nouveau PDF de règles arrive à chaque Set. Le risque n'est pas la conversion, c'est la
**renumérotation** : ce dépôt cite des centaines de numéros dans les docblocks du plugin, les
`.agent/*.md`, les dossiers de task et les dictionnaires fermés. Si la révision insère une
règle et décale `432 → 433`, chaque citation devient fausse **sans qu'une ligne ne plante** —
`grep -nE "^432\\."` rend toujours du texte, et c'est la mauvaise règle. Un diff par numéro est
la seule chose qui rende ce risque visible avant l'import.

    python3 tools/rules/riftbound/diff-rulebook.py ANCIEN.md NOUVEAU.md [--format=md|json]

## Les cinq classes, et ce qui les sépare

La classification par numéro est **exhaustive et disjointe** : chaque numéro de l'union des deux
documents tombe dans exactement une des cinq.

| Classe | Ce qu'elle dit |
|---|---|
| `added` | le numéro n'existe pas dans l'ancien |
| `removed` | le numéro n'existe plus dans le nouveau |
| `changed` | même numéro, texte différent |
| `renamed` | même numéro, seul le NOM change — le reste de l'entrée et tout son sous-arbre sont mot pour mot identiques |
| `unchanged` | même numéro, même texte |

La comparaison porte sur les **mots** et jamais sur les caractères, la stance de
`normalize-rulebook.py` : une conversion PDF change les guillemets droits en typographiques, les
tirets en tirets cadratins et l'emphase markdown sans que le règlement ait bougé d'un mot. Un
diff au caractère près rendrait 2 332 `changed` sur un document identique, c'est-à-dire aucune
information.

`renamed` est à part de `changed` parce que les deux appellent un travail différent : un nom qui
change casse une recherche par CONCEPT (l'index, les dictionnaires fermés), un texte qui change
casse une citation. Le critère est strict — le nom, et RIEN d'autre, y compris dans les
sous-règles.

## Les décalages — la seule sortie qui ne soit pas une classe

`shifted` **recouvre** `changed` / `added` / `removed` au lieu de les remplacer, et c'est
délibéré : un bloc décalé de `k` produit `N-1` `changed` (chaque numéro porte désormais le texte
de son voisin) plus un `added` en queue, et effacer ces lignes ferait mentir le compte. La
classification reste donc exhaustive, et les blocs sont une LECTURE posée par-dessus.

Un candidat au décalage est un numéro `n` de l'ancien dont le texte se retrouve mot pour mot à
`n + k` dans le nouveau, alors que `n` lui-même a bougé. Le `+ k` porte sur **n'importe quel
segment** du numéro et pas seulement sur le dernier, parce qu'une règle de tête insérée
renumérote aussi tout un sous-arbre : `432 → 433` emporte `432.1 → 433.1` et `432.1.a → 433.1.a`.
Une sous-règle insérée, elle, décale `431.3 → 431.4` sur le second segment. Les deux profondeurs
comptent, et n'en chercher qu'une raterait l'essentiel du bloc.

Les candidats consécutifs partageant décalage, rang de segment et préfixe sont groupés en un
BLOC, parce que c'est le bloc et non le numéro qui dit ce qu'il faut relire.

## Les renvois — une erreur de CONVERSION et pas une règle

Chaque `_See_ rule NNN_` du nouveau document est résolu contre ses propres numéros. Un renvoi qui
ne mène nulle part n'est pas un changement de règle : c'est le symptôme d'une conversion qui a
perdu un chiffre, ou d'une renumérotation que le document n'a pas suivie chez lui. Il est donc
listé **à part** des cinq classes, comme `RulebookImporter` le fait déjà côté PHP
(`danglingReferences`).

Le motif est celui de `RuleReferenceExtractor` au caractère près, y compris sa subtilité : la
frontière de mot est une anti-recherche `(?<![A-Za-z0-9])` et surtout pas `\\b`, parce que la
forme canonique écrit `**_rule 197._**` et que `\\b` ne voit aucune frontière avant un souligné.
Avec `\\b`, le compte tombe de 201 à 9 et la perte est SILENCIEUSE.

## Le schéma JSON — consommé par la task-47

```json
{
  "old":  {"path": "…", "version": "2026-07-16"|null, "entries": 2381},
  "new":  {"path": "…", "version": "…"|null,          "entries": 2381},
  "summary": {"added": 0, "removed": 0, "changed": 0, "renamed": 0,
              "unchanged": 2381, "shiftedBlocks": 0, "shiftedNumbers": 0,
              "referencesResolved": 201, "dangling": 0, "duplicates": 0},
  "added":   [{"number": "436",   "kind": "rule"|"heading", "name": "…"|null, "text": "…"}],
  "removed": [{"number": "436",   "kind": "…",              "name": "…"|null, "text": "…"}],
  "changed": [{"number": "432",   "kind": "…", "name": "…"|null,
               "old": "…", "new": "…"}],
  "renamed": [{"number": "431",   "kind": "…", "oldName": "…", "newName": "…"}],
  "unchanged": ["001", "001.1", "…"],
  "shifted": [{"k": 1, "from": "432", "to": "435", "newFrom": "433", "newTo": "436",
               "count": 4, "numbers": ["432", "433", "434", "435"]}],
  "dangling":  [{"from": "355.8", "to": "999"}],
  "duplicates": {"old": ["…"], "new": ["…"]}
}
```

`unchanged` est une liste de NUMÉROS nus et pas d'objets : elle porte l'essentiel des entrées, et
un consommateur qui s'y intéresse veut savoir qu'un numéro n'a pas bougé, pas le relire.

`version` est la date que le document déclare (`Last Updated:`, « Dernière mise à jour »), `null`
quand il n'en porte aucune — un aveu, pas un défaut : le règlement de tournoi n'en a pas.

`duplicates` est un contrôle de conversion et non un diff : un numéro imprimé deux fois est une
entrée que le parseur PHP écrase en silence, donc une règle perdue en base.
"""
import argparse
import json
import re
import sys

# `## 000. Titre` / `#### 101. Titre` — un titre NUMÉROTÉ, la même borne que
# `NumberedMarkdownRulebookParser::HEADING` : le numéro est requis, ce qui garde
# `#### Last Updated: 2026-07-16` hors de la numérotation.
HEADING = re.compile(r'^(#{1,6})\s+(\d+)\.\s+(.+?)\s*$')

# `103.2.b. corps` — une règle, à n'importe quelle profondeur.
RULE = re.compile(r'^(\d+(?:\.[0-9a-z]+)*)\.\s+(.+?)\s*$')

# Un nom en gras en tête de règle : `431. **Burn Out**`.
BOLD_NAME = re.compile(r'^\*\*([^*]+?)\*\*')

LEADING_BULLET = re.compile(r'^\*\s+')

# La date que le document déclare, dans les deux langues du dépôt. `RiftboundCoreRules_en_EN.md`
# écrit `#### Last Updated: 2026-07-16`, sa traduction `### Dernière mise à jour: 30/03/2026` —
# donc ni le rang du titre ni le format de date ne sont supposés.
VERSION = re.compile(
    r'^#{1,6}\s+(?:Last Updated|Derni[eè]re mise [aà] jour)\s*:\s*(.+?)\s*$',
    re.IGNORECASE,
)

# Le motif de `RuleReferenceExtractor`, recopié au caractère près — voir le docblock.
REFERENCE = re.compile(r'(?<![A-Za-z0-9])rules?\s+(\d+(?:\.[0-9a-z]+)*)', re.IGNORECASE)

# Jusqu'où chercher un décalage. Une révision qui insère plus de cinq règles d'affilée au même
# rang réécrit une section entière, et ce qu'un lecteur doit alors relire est la section — pas
# une liste de blocs. La borne est donc un choix d'AFFICHAGE et elle est exposée (`--shift`).
SHIFT_RANGE = 5


class Entry:
    """Une entrée numérotée du document — un titre ou une règle."""

    __slots__ = ('number', 'kind', 'text', 'position')

    def __init__(self, number, kind, text, position):
        self.number = number
        self.kind = kind
        self.text = text
        self.position = position

    @property
    def name(self):
        """Le nom de l'entrée : le titre d'un titre, le gras de tête d'une règle, sinon rien."""
        if self.kind == 'heading':
            return self.text

        match = BOLD_NAME.match(self.text)

        return match.group(1).strip(' ,.;:') if match else None

    @property
    def rest(self):
        """Le texte MOINS son nom — ce qu'un renommage ne doit pas avoir touché."""
        if self.kind == 'heading':
            return ''

        match = BOLD_NAME.match(self.text)

        return self.text[match.end():] if match else self.text


def words(text: str) -> list[str]:
    """Le texte réduit à ses mots, l'emphase markdown retirée.

    C'est l'unité de comparaison de tout ce fichier. Une conversion PDF déplace les guillemets,
    les tirets et le gras sans que le règlement ait bougé ; ce qui reste après ce passage est ce
    que le document DIT.
    """
    return re.sub(r'[*_`]', '', text).split()


def parse(text: str) -> tuple[dict[str, Entry], list[str]]:
    """Les entrées clefées par numéro, et les numéros imprimés PLUSIEURS fois.

    Le doublon est rendu plutôt que toléré : `RulebookImporter` clefe sur le numéro, donc une
    seconde occurrence écrase la première en base sans un mot.
    """
    entries: dict[str, Entry] = {}
    duplicates: list[str] = []
    position = 0

    for line in text.split('\n'):
        stripped = line.strip()

        heading = HEADING.match(stripped)
        if heading:
            entry = Entry(heading.group(2), 'heading', heading.group(3), position)
        else:
            rule = RULE.match(stripped)
            if not rule:
                continue
            entry = Entry(rule.group(1), 'rule',
                          LEADING_BULLET.sub('', rule.group(2)), position)

        position += 1
        if entry.number in entries:
            duplicates.append(entry.number)
            continue

        entries[entry.number] = entry

    return entries, duplicates


def version_of(text: str) -> str | None:
    for line in text.split('\n'):
        match = VERSION.match(line.strip())
        if match:
            return match.group(1)

    return None


def children(entries: dict[str, Entry], number: str) -> list[str]:
    """Les numéros du SOUS-ARBRE de `number`, à toute profondeur.

    `431` porte `431.1`, `431.2` et `431.2.a`. Le préfixe est comparé avec son point final,
    sans quoi `43` ramasserait `431`.
    """
    prefix = number + '.'

    return [key for key in entries if key.startswith(prefix)]


def is_renamed(old: dict[str, Entry], new: dict[str, Entry], number: str) -> bool:
    """Vrai quand SEUL le nom a changé — dans l'entrée comme dans tout son sous-arbre.

    Le critère est strict exprès. Un `renamed` dit « la recherche par concept est cassée, le
    texte ne l'est pas », et l'affirmer d'une entrée dont une sous-règle a bougé ferait manquer
    la moitié qui compte.
    """
    before, after = old[number], new[number]
    if before.name is None or after.name is None or before.name == after.name:
        return False

    if words(before.rest) != words(after.rest):
        return False

    keys = set(children(old, number)) | set(children(new, number))

    return all(
        key in old and key in new and words(old[key].text) == words(new[key].text)
        for key in keys
    )


def shifted_number(number: str, k: int, segment: int) -> str | None:
    """`number` dont le segment de rang `segment` est décalé de `k`, ou `None` si impossible.

    **Le décalage ne porte pas forcément sur le dernier segment**, et c'est le cas qui coûte le
    plus cher : une règle de tête insérée renumérote `432 → 433`, donc AUSSI `432.1 → 433.1` et
    `432.1.a → 433.1.a`. Ne décaler que la queue verrait la règle de tête bouger et laisserait
    tout son sous-arbre passer pour « modifié », c'est-à-dire raterait l'essentiel du bloc.

    Le rang est compté depuis la GAUCHE, donc `0` est la règle de tête. Un segment alphabétique
    (`431.2.a`) est décalé dans son propre alphabet, `a` et `z` étant les bornes.

    La largeur est CONSERVÉE : `009` décalé de 1 rend `010` et non `10`, le règlement Riftbound
    numérotant ses règles de tête sur trois chiffres.
    """
    segments = number.split('.')
    if not 0 <= segment < len(segments):
        return None

    token = segments[segment]

    if token.isdigit():
        value = int(token) + k
        if value < 0:
            return None
        segments[segment] = str(value).rjust(len(token), '0')
    elif len(token) == 1 and token.isalpha():
        value = ord(token) + k
        if not (ord('a') <= value <= ord('z')):
            return None
        segments[segment] = chr(value)
    else:
        return None

    return '.'.join(segments)


def steps(span: int) -> list[int]:
    """Les décalages cherchés, du plus petit au plus grand, positif avant négatif."""
    return [step for offset in range(1, span + 1) for step in (offset, -offset)]


def detect_shifts(old: dict[str, Entry], new: dict[str, Entry], span: int) -> list[dict]:
    """Les blocs de numéros dont le texte s'est déplacé de `k` rangs.

    Deux conditions, et la seconde évite le faux positif le plus courant : le numéro doit
    **avoir bougé chez lui**. Sans elle, deux règles voisines au texte identique — le règlement en
    a, les alinéas de mots-clés se ressemblent — se liraient comme un décalage sur un document
    que personne n'a touché.

    L'ordre d'essai est le plus PETIT décalage d'abord, et à décalage égal le segment le plus
    PROFOND : c'est l'explication la plus locale, donc celle qui décrit le mieux une insertion.
    """
    candidates: dict[str, tuple[int, int]] = {}

    for number, entry in old.items():
        if number in new and words(new[number].text) == words(entry.text):
            continue

        depth = number.count('.')
        found = None

        for k in steps(span):
            for segment in range(depth, -1, -1):
                target = shifted_number(number, k, segment)
                if target is None or target not in new:
                    continue
                if words(new[target].text) == words(entry.text):
                    found = (k, segment)
                    break
            if found:
                break

        if found:
            candidates[number] = found

    return group(old, candidates)


def group(old: dict[str, Entry], candidates: dict[str, tuple[int, int]]) -> list[dict]:
    """Regroupe les candidats consécutifs partageant décalage, rang de segment et préfixe.

    « Consécutif » se lit dans l'ordre du DOCUMENT et non dans celui des numéros : c'est ce que
    le lecteur relira, et deux numéros qui se suivent à la lecture se suivent aussi à la
    relecture. Le préfixe comparé est ce qui précède le segment décalé — sans lui, deux
    insertions dans deux règles voisines se liraient comme un seul bloc.
    """
    ordered = sorted(candidates, key=lambda number: old[number].position)
    blocks: list[dict] = []

    for number in ordered:
        k, segment = candidates[number]
        head = '.'.join(number.split('.')[:segment])
        previous = blocks[-1] if blocks else None

        if (previous
                and previous['k'] == k
                and previous['_segment'] == segment
                and previous['_head'] == head
                and old[previous['to']].position + 1 == old[number].position):
            previous['to'] = number
            previous['numbers'].append(number)
            continue

        blocks.append({'k': k, 'from': number, 'to': number, 'numbers': [number],
                       '_head': head, '_segment': segment})

    for block in blocks:
        segment = block.pop('_segment')
        block.pop('_head')
        block['count'] = len(block['numbers'])
        block['newFrom'] = shifted_number(block['from'], block['k'], segment)
        block['newTo'] = shifted_number(block['to'], block['k'], segment)

    return blocks


def references(entries: dict[str, Entry]) -> tuple[int, list[dict]]:
    """Les renvois RÉSOLUS, et ceux qui ne mènent nulle part — dans l'ordre de lecture.

    Le compte des résolus est rendu à côté des morts parce qu'un zéro tout seul ne dit pas la
    même chose selon ce qu'il y avait à résoudre : « 0 renvoi cassé sur 201 » est un contrôle
    vert, « 0 renvoi cassé sur 0 » est un motif qui n'a rien trouvé.

    Une règle qui se cite elle-même est écartée, comme le fait `RulebookImporter` : rendue, elle
    serait un lien vers le paragraphe que le lecteur est en train de lire.
    """
    dead: list[dict] = []
    resolved = 0
    seen: set[tuple[str, str]] = set()

    for number in sorted(entries, key=lambda key: entries[key].position):
        for target in REFERENCE.findall(entries[number].text):
            if target == number or (number, target) in seen:
                continue
            seen.add((number, target))
            if target in entries:
                resolved += 1
            else:
                dead.append({'from': number, 'to': target})

    return resolved, dead


def compare(old_text: str, new_text: str, old_path: str, new_path: str,
            span: int = SHIFT_RANGE) -> dict:
    old, old_duplicates = parse(old_text)
    new, new_duplicates = parse(new_text)

    added, removed, changed, renamed, unchanged = [], [], [], [], []

    def row(entry: Entry) -> dict:
        return {'number': entry.number, 'kind': entry.kind,
                'name': entry.name, 'text': entry.text}

    for number in sorted(new, key=lambda key: new[key].position):
        if number not in old:
            added.append(row(new[number]))

    for number in sorted(old, key=lambda key: old[key].position):
        entry = old[number]

        if number not in new:
            removed.append(row(entry))
            continue

        if words(entry.text) == words(new[number].text):
            unchanged.append(number)
            continue

        if is_renamed(old, new, number):
            renamed.append({'number': number, 'kind': entry.kind,
                            'oldName': entry.name, 'newName': new[number].name})
            continue

        changed.append({'number': number, 'kind': entry.kind, 'name': new[number].name,
                        'old': entry.text, 'new': new[number].text})

    shifts = detect_shifts(old, new, span)
    resolved, dead = references(new)

    return {
        'old': {'path': old_path, 'version': version_of(old_text), 'entries': len(old)},
        'new': {'path': new_path, 'version': version_of(new_text), 'entries': len(new)},
        'summary': {
            'added': len(added), 'removed': len(removed), 'changed': len(changed),
            'renamed': len(renamed), 'unchanged': len(unchanged),
            'shiftedBlocks': len(shifts),
            'shiftedNumbers': sum(block['count'] for block in shifts),
            'referencesResolved': resolved,
            'dangling': len(dead),
            'duplicates': len(old_duplicates) + len(new_duplicates),
        },
        'added': added,
        'removed': removed,
        'changed': changed,
        'renamed': renamed,
        'unchanged': unchanged,
        'shifted': shifts,
        'dangling': dead,
        'duplicates': {'old': old_duplicates, 'new': new_duplicates},
    }


def cell(text: str, width: int = 90) -> str:
    """Une cellule de tableau markdown : sur une ligne, tronquée, et sans `|` qui coupe.

    Un `|` non échappé dans un texte de règle couperait la colonne en deux, EN SILENCE — la
    stance de `index-rulebook.py`.
    """
    flat = re.sub(r'\s+', ' ', text).strip().replace('|', '\\|')

    return flat if len(flat) <= width else flat[:width].rsplit(' ', 1)[0] + '…'


def table(header: list[str], rows: list[list[str]]) -> list[str]:
    out = ['| ' + ' | '.join(header) + ' |', '|' + '---|' * len(header)]
    out.extend('| ' + ' | '.join(value or '—' for value in row) + ' |' for row in rows)

    return out


def render(result: dict, limit: int) -> str:
    summary = result['summary']
    out = [
        '# Diff de règlement',
        '',
        f"- **Ancien** : `{result['old']['path']}`"
        f" — {result['old']['entries']} numéros"
        + (f", `{result['old']['version']}`" if result['old']['version'] else ''),
        f"- **Nouveau** : `{result['new']['path']}`"
        f" — {result['new']['entries']} numéros"
        + (f", `{result['new']['version']}`" if result['new']['version'] else ''),
        '',
    ]

    out.extend(table(
        ['Classe', 'Numéros'],
        [[name, str(summary[key])] for name, key in (
            ('Ajoutés', 'added'), ('Retirés', 'removed'), ('Modifiés', 'changed'),
            ('Renommés', 'renamed'), ('Inchangés', 'unchanged'),
        )],
    ))
    out.append('')
    out.append(
        f"Renvois du nouveau document : **{summary['referencesResolved']} résolus**, "
        f"**{summary['dangling']} cassés**."
    )
    out.append('')

    if summary['shiftedBlocks']:
        out += ['## ⚠️ Décalages', '',
                'Un bloc décalé RECOUVRE les lignes « modifiées » et « ajoutées » ci-dessus : '
                'chaque numéro y porte le texte de son voisin. **C\'est la ligne à lire en '
                'premier** — toute citation de ces numéros est devenue fausse sans qu\'une '
                'ligne ne plante.', '']
        out.extend(table(
            ['Décalage', 'Ancien', 'Nouveau', 'Numéros'],
            [[f"{block['k']:+d}", f"{block['from']} → {block['to']}",
              f"{block['newFrom']} → {block['newTo']}", str(block['count'])]
             for block in result['shifted']],
        ))
        out.append('')

    for title, key, header, columns in (
        ('Ajoutés', 'added', ['Règle', 'Nom', 'Texte'],
         lambda row: [row['number'], row['name'], cell(row['text'])]),
        ('Retirés', 'removed', ['Règle', 'Nom', 'Texte'],
         lambda row: [row['number'], row['name'], cell(row['text'])]),
        ('Renommés', 'renamed', ['Règle', 'Avant', 'Après'],
         lambda row: [row['number'], row['oldName'], row['newName']]),
        ('Modifiés', 'changed', ['Règle', 'Avant', 'Après'],
         lambda row: [row['number'], cell(row['old'], 60), cell(row['new'], 60)]),
    ):
        rows = result[key]
        if not rows:
            continue
        out += [f'## {title} ({len(rows)})', '']
        out.extend(table(header, [columns(row) for row in rows[:limit]]))
        if len(rows) > limit:
            out.append('')
            out.append(f'_… et {len(rows) - limit} de plus — `--format=json` les porte tous._')
        out.append('')

    if result['dangling']:
        out += [f"## Renvois cassés ({len(result['dangling'])})", '',
                'Une **erreur de conversion**, pas un changement de règle : le nouveau document '
                'cite un numéro qu\'il ne porte pas.', '']
        out.extend(table(['Depuis', 'Cite'],
                         [[ref['from'], ref['to']] for ref in result['dangling'][:limit]]))
        out.append('')

    duplicates = result['duplicates']
    if duplicates['old'] or duplicates['new']:
        out += [f"## Numéros en double ({summary['duplicates']})", '',
                'Un numéro imprimé deux fois est une entrée que l\'import écrase en silence.', '']
        out.extend(table(['Document', 'Numéros'], [
            ['Ancien', ', '.join(duplicates['old'])],
            ['Nouveau', ', '.join(duplicates['new'])],
        ]))
        out.append('')

    if summary['added'] == summary['removed'] == summary['changed'] == summary['renamed'] == 0:
        out += ['**Aucun écart** : les deux documents portent les mêmes numéros et les mêmes '
                'mots.', '']

    return '\n'.join(out)


def read(path: str) -> str:
    with open(path, encoding='utf-8') as handle:
        return handle.read()


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('old', help="le règlement suivi (l'ancien)")
    parser.add_argument('new', help='le règlement candidat (le nouveau)')
    parser.add_argument('--format', choices=('md', 'json'), default='md')
    parser.add_argument('--output', help='où écrire (défaut : la sortie standard)')
    parser.add_argument('--limit', type=int, default=200,
                        help='lignes par table en --format=md (défaut : 200)')
    parser.add_argument('--shift', type=int, default=SHIFT_RANGE,
                        help=f'amplitude de décalage cherchée (défaut : {SHIFT_RANGE})')
    parser.add_argument('--fail-on-diff', action='store_true',
                        help='sort en 1 dès qu\'un écart ou un renvoi cassé est trouvé')
    args = parser.parse_args()

    result = compare(read(args.old), read(args.new), args.old, args.new, args.shift)

    if args.format == 'json':
        rendered = json.dumps(result, ensure_ascii=False, indent=2) + '\n'
    else:
        rendered = render(result, args.limit)

    if args.output:
        open(args.output, 'w', encoding='utf-8').write(rendered)
        print(f'écrit : {args.output}')
    else:
        sys.stdout.write(rendered)

    summary = result['summary']
    if args.fail_on_diff and any(summary[key] for key in
                                 ('added', 'removed', 'changed', 'renamed',
                                  'dangling', 'duplicates')):
        return 1

    return 0


if __name__ == '__main__':
    sys.exit(main())
