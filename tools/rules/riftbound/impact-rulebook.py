#!/usr/bin/env python3
"""Croise un DIFF de règlement avec le RECENSEMENT des citations — ce que la révision touche.

`diff-rulebook.py` dit **ce qui a changé** dans le règlement, `cite-rulebook.py` dit **qui cite
quoi** dans le dépôt. Ni l'un ni l'autre ne répond à la seule question qui décide d'un import :
*qu'est-ce qu'il faut relire avant de servir cette numérotation-là ?* Ce fichier fait le produit
des deux.

    python3 tools/rules/riftbound/impact-rulebook.py ANCIEN.md NOUVEAU.md --date 2026-09-15
    make rules-impact NEW=var/rules-convert/candidate.md DATE=2026-09-15

## Le rapport ne juge pas, il n'oublie pas

C'est la même stance que `report-gaps` du côté CardAst : il ne dit pas si un changement casse
quelque chose — il garantit qu'aucune citation touchée ne passe sous le radar. Les trois natures
appellent trois travaux **différents**, et le rapport les sépare pour cette raison seule :

| Nature touchée | Ce que le rapport produit | Ce qu'il ne fait PAS |
|---|---|---|
| **documentaire** | le renommage mécanique, `sed` avec les **couples exacts** | il ne l'applique pas — la proposition se relit, puis s'applique en un commit à part |
| **structurelle** | une ligne dans la **task d'accompagnement du Set**, dont il écrit le squelette | il ne tarife pas la tranche : une ligne = une règle = un travail à cadrer |
| **historique** | une **note datée** à poser en tête du fichier | il ne touche pas au texte de la task : une task fermée cite la règle telle qu'elle était |

## Le décalage est la ligne à lire en premier

Un bloc décalé (`432 → 433`, `k = +1`) est le cas dangereux, et c'est **le seul que rien d'autre
ne voit** : chaque numéro y porte désormais le texte de son voisin, donc toute citation de ces
numéros est devenue fausse **sans qu'une ligne ne plante**. Les autres classes se voient au moins
en lisant le diff.

**Le `sed` proposé va du numéro le plus HAUT au plus BAS** quand le décalage est positif, et
l'inverse quand il est négatif. Ce n'est pas une élégance : renommer `432 → 433` avant
`433 → 434` renommerait deux fois les mêmes lignes, et le bloc entier finirait à `436`.

**Et il ne porte JAMAIS une regex large.** `s/432/433/g` renommerait un compte de cartes, une
largeur en pixels et le suffixe d'un identifiant de carte ; le motif écrit ici borne le numéro
des deux côtés et n'est proposé que pour les fichiers dont le recensement a **effectivement**
retenu une citation documentaire.

## La date est une OPTION, jamais `date.today()`

Le rapport s'appelle `docs/rules-impact-AAAA-MM-JJ.md` et il est destiné à être suivi. Une date
implicite ferait qu'un même rejeu produirait deux fichiers à deux jours d'écart — la discipline
de `derivedAt` dans les `.playbook.json`, appliquée à un rapport.
"""
import argparse
import collections
import importlib.util
import json
import os
import sys

HERE = os.path.dirname(os.path.abspath(__file__))


def load(name: str):
    """Charge un module frère dont le nom porte un tiret."""
    spec = importlib.util.spec_from_file_location(
        name.replace('-', '_'), os.path.join(HERE, name + '.py'))
    module = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(module)

    return module


diff_rulebook = load('diff-rulebook')
cite_rulebook = load('cite-rulebook')

OUTPUT = 'docs/rules-impact-{date}.md'


def touched(result: dict) -> dict[str, list[str]]:
    """Les numéros que la révision touche, par motif — `shifted` recouvrant les autres."""
    families: dict[str, list[str]] = {
        'shifted': [],
        'changed': [],
        'removed': [],
        'renamed': [],
        'added': [],
    }

    for block in result['shifted']:
        families['shifted'].extend(block['numbers'])

    inside = set(families['shifted'])
    families['changed'] = [row['number'] for row in result['changed']
                           if row['number'] not in inside]
    families['removed'] = [row['number'] for row in result['removed']]
    families['renamed'] = [row['number'] for row in result['renamed']]
    families['added'] = [row['number'] for row in result['added']]

    return families


def citations_of(census: dict, numbers: set[str]) -> list[dict]:
    """Les citations dont le numéro, ou l'un de ses parents, est touché.

    Le parcours remonte les segments : une révision qui déplace `432` déplace `432.1` et
    `432.1.a` avec elle, et une citation de `432.1.a` est donc touchée même si le diff ne nomme
    que la tête. Ne comparer que les numéros exacts raterait l'essentiel d'un bloc.
    """
    found = []

    for citation in census['citations']:
        number = citation['number']
        parents = {'.'.join(number.split('.')[:size])
                   for size in range(1, number.count('.') + 2)}

        if parents & numbers:
            found.append(citation)

    return found


def shifted_segment(block: dict) -> int:
    """Le rang du segment qui a bougé, DÉRIVÉ du bloc plutôt que lu dedans.

    `diff-rulebook.py` le retire de sa sortie (`group()` fait un `pop`), et le lui faire porter
    élargirait le schéma JSON que son docblock publie pour un consommateur unique. Il se retrouve
    en comparant `from` à `newFrom` : c'est le premier segment qui diffère, par construction le
    seul.
    """
    before, after = block['from'].split('.'), block['newFrom'].split('.')

    return next((index for index, pair in enumerate(zip(before, after)) if pair[0] != pair[1]), 0)


def rename_couples(block: dict) -> list[tuple[str, str]]:
    """Les couples `(ancien, nouveau)` d'un bloc, dans l'ordre qui ne s'applique pas deux fois."""
    segment = shifted_segment(block)
    couples = [(number, diff_rulebook.shifted_number(number, block['k'], segment))
               for number in block['numbers']]

    return sorted([(old, new) for old, new in couples if new],
                  key=lambda pair: pair[0], reverse=block['k'] > 0)


def sed_script(couples: list[tuple[str, str]]) -> list[str]:
    """Une substitution par ligne — des couples EXACTS, bornés des deux côtés.

    Trois choses que ce motif fait et qu'une regex large ne ferait pas :

    - **il borne à gauche** par `[^0-9.]`, donc il ne touche ni `1 432` (un compte), ni `2.432`
      (une version de schéma), ni le milieu d'un `ogn-432-298` ;
    - **il borne à droite** par `[^0-9]`, donc `432` ne renomme pas `4321` ;
    - **il ÉCHAPPE le point**, ce que la première rédaction avait oublié : un `485.7` non échappé
      renomme aussi `485X7`, et c'est exactement le genre de dégât qu'un renommage mécanique ne
      doit jamais pouvoir faire.
    """
    escaped = [(old.replace('.', r'\.'), new) for old, new in couples]

    return [f's/(^|[^0-9.]){old}([^0-9]|$)/\\1{new}\\2/g' for old, new in escaped]


def cell(text: str, width: int = 90) -> str:
    return cite_rulebook.cell(text, width)


def table(header: list[str], rows: list[list[str]]) -> list[str]:
    return cite_rulebook.table(header, rows)


def group_by_file(citations: list[dict]) -> dict[str, list[dict]]:
    grouped: dict[str, list[dict]] = collections.defaultdict(list)
    for citation in citations:
        grouped[citation['file']].append(citation)

    return dict(sorted(grouped.items()))


def task_skeleton(result: dict, structural: list[dict], added: list[str], name: str) -> str:
    """Le squelette de la task d'accompagnement du Set — une ligne par règle à tarifer.

    Il est **rendu dans le rapport** et non écrit dans `docs/tasks/` : une task se crée quand on
    décide de la faire, et un fichier posé par un script serait une task que personne n'a cadrée.
    `--task-out` l'écrit pour qui veut la relire à côté, jamais dans `docs/` par défaut.
    """
    by_rule: dict[str, list[dict]] = collections.defaultdict(list)
    for citation in structural:
        by_rule[citation['number']].append(citation)

    lines = [
        f'# Task NN — accompagner le Set « {name} »',
        '',
        f"**Cadrée le {result['date']}.** Produite par `make rules-impact` : une ligne par règle "
        'que la révision déplace et que le code CITE de façon structurelle, plus une par règle '
        'nouvelle. **Le rapport ne tarife rien** — il garantit que rien ne manque.',
        '',
        '## Le fait',
        '',
        f"| Ancien | `{result['old']['path']}` — révision `{result['old']['version'] or '—'}` |",
        '|---|---|',
        f"| Nouveau | `{result['new']['path']}` — révision `{result['new']['version'] or '—'}` |",
        '',
        '## Une ligne = une règle = une tranche à tarifer',
        '',
    ]

    if by_rule:
        lines.extend(table(
            ['Règle', 'Citations structurelles', 'Fichiers'],
            [[number, str(len(rows)),
              cell(', '.join(f'`{path}`' for path in sorted({row['file'] for row in rows})), 120)]
             for number, rows in sorted(by_rule.items(), key=lambda pair: pair[0])],
        ))
    else:
        lines.append('**Aucune règle modifiée n\'est citée de façon structurelle.**')

    lines += ['', '## Les règles NOUVELLES', '',
              'Une règle ajoutée est une task, tarifée par `riftbound:effects:coverage` comme les '
              'précédentes : elle n\'a aucune citation à corriger, elle a un comportement à '
              'écrire — ou à écarter nommément.', '']

    if added:
        lines.extend(table(['Règle', 'À faire'],
                           [[number, 'à tarifer'] for number in sorted(added)]))
    else:
        lines.append('**Aucune.**')

    lines += ['', '## Critères d\'acceptation', '',
              '- chaque ligne ci-dessus est cochée, renumérotée ou ouverte en tranche ;',
              '- `make rules-check` vert, `docs/rules-citations.md` régénéré ;',
              '- `riftbound:rules:import --dry-run` annonce la révision attendue et **0 renvoi '
              'cassé**.', '']

    return '\n'.join(lines)


def render(result: dict, census: dict, name: str, top: int) -> str:
    families = touched(result)
    summary = census['summary']

    out = [
        f"# Impact d'un diff de règlement — {result['date']}",
        '',
        f"- **Ancien** : `{result['old']['path']}`"
        + (f" (révision `{result['old']['version']}`)" if result['old']['version'] else '')
        + f" — {result['old']['entries']} numéros",
        f"- **Nouveau** : `{result['new']['path']}`"
        + (f" (révision `{result['new']['version']}`)" if result['new']['version'] else '')
        + f" — {result['new']['entries']} numéros",
        f"- **Recensement** : {cite_rulebook.number(summary['citations'])} citations sur "
        f"{cite_rulebook.number(summary['rules'])} règles "
        f"(`docs/rules-citations.md`)",
        '',
        "**Ce rapport ne juge pas, il n'oublie pas.** Il est *traité* quand chacune de ses lignes "
        'est cochée, renumérotée ou ouverte en task — et **aucun import en base ne se fait avant** '
        '(`src/Plugin/Riftbound/CLAUDE.md` § « Mettre à jour le règlement », étape 5).',
        '',
    ]

    rows = []
    for family in ('shifted', 'changed', 'removed', 'renamed', 'added'):
        numbers = set(families[family])
        hits = citations_of(census, numbers) if numbers else []
        natures = collections.Counter(hit['nature'] for hit in hits)
        rows.append([
            FAMILY_LABEL[family], str(len(numbers)), str(len(hits)),
            str(natures['structurelle']), str(natures['documentaire']),
            str(natures['historique']),
        ])

    out.extend(table(
        ['Ce que la révision fait', 'Règles', 'Citations', 'S', 'D', 'H'], rows))
    out.append('')

    # ---- 1. les décalages ---------------------------------------------------------------------
    out += ['## 1. Décalages — le renommage mécanique, PROPOSÉ et non appliqué', '']

    if result['shifted']:
        out += ['Un bloc décalé rend fausse **toute** citation de ces numéros sans qu\'une ligne '
                'ne plante. Les commandes ci-dessous portent des **couples exacts**, bornés des '
                'deux côtés, et vont du numéro le plus haut au plus bas — l\'ordre inverse '
                'renommerait deux fois les mêmes lignes.', '']

        for block in result['shifted']:
            couples = rename_couples(block)
            numbers = {number for number, _ in couples}
            documentary = [hit for hit in citations_of(census, numbers)
                           if hit['nature'] == 'documentaire']

            out += [f"### `{block['from']} → {block['to']}` devient "
                    f"`{block['newFrom']} → {block['newTo']}` (k = {block['k']:+d}, "
                    f"{block['count']} numéros)", '']
            out.extend(table(['Avant', 'Après'], [[old, new] for old, new in couples[:top]]))
            if len(couples) > top:
                out += ['', f'_… et {len(couples) - top} couples de plus — le script `sed` '
                            'ci-dessous les porte tous._']
            out.append('')

            if not documentary:
                out += ['**Aucune citation documentaire.** Rien à renommer.', '']
                continue

            paths = list(group_by_file(documentary))
            out += [f'**{len(documentary)} citations documentaires**, {len(paths)} fichiers.',
                    '',
                    'Le script est écrit **une fois** et appliqué à la liste de fichiers. Le '
                    'répéter fichier par fichier produisait un rapport de **442 Ko** pour un bloc '
                    'de 364 numéros — mesuré, sur le rejeu à blanc de la task-47.',
                    '', '```bash', "sed -E -i '"]
            out.extend(f'    {line}' for line in sed_script(couples))
            out.append("' \\")
            out.extend(f'    {path} \\' for path in paths[:-1])
            out.append(f'    {paths[-1]}')
            out += ['```', '']

        out += ['**À relire avant d\'appliquer**, puis à committer à part — « *renumérotation '
                'NNN–MMM (Set X)* ». Un renommage mêlé à autre chose est un diff que personne ne '
                'peut relire.', '']

        shifted_structural = [hit for hit in citations_of(census, set(families['shifted']))
                              if hit['nature'] == 'structurelle']

        if shifted_structural:
            out += ['### Les citations STRUCTURELLES du bloc — jamais par `sed`', '',
                    'Un numéro qui vit dans un `match`, dans un enum ou dans un dictionnaire '
                    'fermé ne se renomme pas par la même main qu\'un docblock : ce que le code '
                    'en fait doit être relu. Elles sont donc **exclues** du script ci-dessus et '
                    'listées ici, par fichier.', '']
            grouped = group_by_file(shifted_structural)
            out.extend(table(
                ['Fichier', 'Citations', 'Numéros'],
                [[f'`{path}`', str(len(rows)),
                  cell(', '.join(sorted({row['number'] for row in rows})), 90)]
                 for path, rows in list(grouped.items())[:top]],
            ))
            if len(grouped) > top:
                out += ['', f'_… et {len(grouped) - top} fichiers de plus._']
            out.append('')
    else:
        out.append('**Aucun décalage.** Aucun numéro n\'a changé de sens en gardant son texte.')
        out.append('')

    # ---- 2. le structurel ---------------------------------------------------------------------
    #
    # ⚠️ `changed` SEUL, et surtout pas `changed | shifted` : une règle décalée n'a pas changé de
    # TEXTE, elle a changé de NUMÉRO, et son travail est le renommage de la section 1. Les mélanger
    # noyait la seule règle réellement réécrite (une, sur le rejeu à blanc) sous quatre cents
    # numéros déplacés — mesuré : la 819 tombait hors de la table tronquée.
    structural = [hit for hit in citations_of(census, set(families['changed']))
                  if hit['nature'] == 'structurelle']

    out += ['## 2. Règles dont le TEXTE change et que le code cite — une task', '']

    if structural:
        out += ['Le code *dépend* de ces règles : un texte qui change est peut-être un '
                'comportement qui change. Chaque ligne ouvre une tranche à tarifer, et le '
                'squelette de la task est en fin de rapport.', '']
        by_rule: dict[str, list[dict]] = collections.defaultdict(list)
        for hit in structural:
            by_rule[hit['number']].append(hit)

        # Par NOMBRE DE CITATIONS et non par numéro : une table tronquée par numéro coupe les
        # `8xx`, c'est-à-dire les mots-clés — les plus cités de tout le dossier. Le rejeu à blanc
        # de la task-47 l'a montré en perdant la 819, la règle même que le scénario réécrit.
        ranked = sorted(by_rule.items(), key=lambda pair: (-len(pair[1]), pair[0]))

        out.extend(table(
            ['Règle', 'Citations', 'Où'],
            [[number, str(len(rows)),
              cell(', '.join(f"`{row['file']}`:{row['line']}" for row in rows[:4]), 130)]
             for number, rows in ranked[:top]],
        ))
        if len(ranked) > top:
            out += ['', f'_… et {len(ranked) - top} règles de plus._']
        out.append('')
    else:
        out.append('**Aucune.** Aucune règle modifiée n\'est citée hors commentaire.')
        out.append('')

    # ---- 3. l'historique ----------------------------------------------------------------------
    disturbed = set(families['changed']) | set(families['shifted']) | set(families['removed'])
    historical = [hit for hit in citations_of(census, disturbed)
                  if hit['nature'] == 'historique']

    out += ['## 3. Citations HISTORIQUES — une note datée, le texte ne bouge pas', '']

    if historical:
        out += ['Une task fermée cite la règle **telle qu\'elle était** ; la réécrire effacerait '
                'ce qu\'elle avait mesuré. La note se pose en tête du fichier :', '']
        for path, rows in list(group_by_file(historical).items())[:top]:
            numbers = sorted({row['number'] for row in rows})
            out += [f'`{path}` — {len(rows)} citations :', '', '```markdown',
                    f"> ⚠️ **Numéros renumérotés le {result['date']} (Set « {name} »)** : "
                    f"{', '.join(numbers[:10])}"
                    + ('…' if len(numbers) > 10 else '')
                    + '. Les numéros ci-dessous sont ceux de la révision '
                    f"`{result['old']['version'] or '—'}`.",
                    '```', '']
    else:
        out.append('**Aucune.** Aucune task fermée ne cite une règle touchée.')
        out.append('')

    # ---- 4. les retraits ----------------------------------------------------------------------
    removed = citations_of(census, set(families['removed']))

    out += ['## 4. Règles RETIRÉES et encore citées', '']

    if removed:
        out += ['Une règle qui disparaît laisse ses citations pointer sur rien. C\'est le seul '
                'cas où `cite-rulebook.py --check` rougira tout seul au prochain passage.', '']
        ranked = sorted(group_by_number(removed).items(),
                        key=lambda pair: (-len(pair[1]), pair[0]))

        out.extend(table(
            ['Règle', 'Citations', 'S', 'D', 'H', 'Où'],
            [[number, str(len(rows)),
              str(sum(1 for row in rows if row['nature'] == 'structurelle')),
              str(sum(1 for row in rows if row['nature'] == 'documentaire')),
              str(sum(1 for row in rows if row['nature'] == 'historique')),
              cell(', '.join(f'`{path}`'
                             for path in sorted({row['file'] for row in rows})[:3]), 120)]
             for number, rows in ranked[:top]],
        ))
        if len(ranked) > top:
            out += ['', f'_… et {len(ranked) - top} règles de plus._']
        out.append('')
    else:
        out.append('**Aucune.** Aucune règle retirée n\'est citée.')
        out.append('')

    # ---- 5. la task ---------------------------------------------------------------------------
    out += ['## 5. La task d\'accompagnement du Set — squelette', '',
            'Elle **n\'est pas écrite dans `docs/tasks/`** : une task se crée quand on décide de '
            'la faire, et un fichier posé par un script serait une task que personne n\'a cadrée. '
            'À coller dans `docs/tasks/task-NN-set-<nom>.md` une fois le rapport lu.', '',
            '```markdown',
            task_skeleton(result, structural, families['added'], name),
            '```', '']

    return '\n'.join(out)


def group_by_number(citations: list[dict]) -> dict[str, list[dict]]:
    grouped: dict[str, list[dict]] = collections.defaultdict(list)
    for citation in citations:
        grouped[citation['number']].append(citation)

    return dict(grouped)


FAMILY_LABEL = {
    'shifted': '**décale** un bloc',
    'changed': 'modifie un texte',
    'removed': 'retire',
    'renamed': 'renomme',
    'added': 'ajoute',
}


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('old', help="le règlement suivi (l'ancien)")
    parser.add_argument('new', help='le règlement candidat (le nouveau)')
    parser.add_argument('--date', required=True,
                        help='la date du rapport, AAAA-MM-JJ (jamais implicite)')
    parser.add_argument('--set', dest='set_name', default='sans nom',
                        help='le nom du Set, pour la task d\'accompagnement')
    parser.add_argument('--root', default='.', help='la racine du dépôt (défaut : .)')
    parser.add_argument('--rulebook', default=cite_rulebook.RULEBOOK,
                        help='le règlement contre lequel le recensement vérifie')
    parser.add_argument('--output', help='où écrire (défaut : la sortie standard)')
    parser.add_argument('--task-out', help='où écrire le squelette de task (défaut : nulle part)')
    parser.add_argument('--format', choices=('md', 'json'), default='md')
    parser.add_argument('--top', type=int, default=40, help='lignes par table (défaut : 40)')
    args = parser.parse_args()

    result = diff_rulebook.compare(
        diff_rulebook.read(args.old), diff_rulebook.read(args.new), args.old, args.new)
    result['date'] = args.date

    census = cite_rulebook.census(args.root, args.rulebook)

    if args.format == 'json':
        rendered = json.dumps(
            {'date': args.date, 'diff': result['summary'],
             'census': census['summary'], 'touched': touched(result)},
            ensure_ascii=False, indent=2) + '\n'
    else:
        rendered = render(result, census, args.set_name, args.top)

    if args.task_out:
        families = touched(result)
        structural = [hit for hit in citations_of(
            census, set(families['changed']) | set(families['shifted']))
            if hit['nature'] == 'structurelle']
        with open(args.task_out, 'w', encoding='utf-8') as handle:
            handle.write(task_skeleton(result, structural, families['added'], args.set_name)
                         + '\n')
        print(f'écrit : {args.task_out}')

    if args.output:
        with open(args.output, 'w', encoding='utf-8') as handle:
            handle.write(rendered)
        print(f'écrit : {args.output}')
    else:
        sys.stdout.write(rendered)

    return 0


if __name__ == '__main__':
    sys.exit(main())
