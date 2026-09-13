#!/usr/bin/env python3
"""Découpe un règlement numéroté en UN FICHIER PAR SECTION — le règlement recopié, jamais réécrit.

⚖️ n°1 de la task-45, ÉCARTÉ le 2026-08-26 et ROUVERT le 2026-08-29 (décision Raulnet). Le motif
de la réouverture n'est **pas** celui que la condition d'origine écrivait (« *se rouvre si la
lecture par `grep` s'avère insuffisante en pratique* ») : le `grep` par numéro suffit et reste le
premier accès. Ce qui a changé est le **coût d'un accident** — un `Read` du règlement entier coûte
~35 k tokens à un agent, un fichier de section ~700. Le découpage borne cet accident par la
STRUCTURE plutôt que par une consigne, et il ouvre un `Read` direct quand on connaît le chapitre
mais pas le numéro.

**Le document d'origine ne bouge pas d'un caractère.** `NumberedMarkdownRulebookParser` (PHP) est
strictement ligne à ligne sur le fichier UNIQUE, `make rules-import` continue de le lire, et rien
de ce qui suit ne le touche : ce script LIT et écrit ailleurs, comme `index-rulebook.py`.

**Un script FRÈRE et non une option de l'index**, et les trois raisons sont des différences de
nature plutôt que de taille :

- il écrit un **répertoire** de ~45 fichiers là où l'index écrit un fichier, donc son `--output`
  et son `--check` ne veulent pas dire la même chose ;
- il doit **RETIRER ce qu'il ne dérive plus** — une section renommée ou disparue laisserait
  derrière elle un fichier qui se lit comme une section courante, exactement le défaut que
  `riftbound:playbook:derive` a payé une fois ;
- il **REFUSE** au lieu de rapporter quand une ligne numérotée tombe hors de toute section : là où
  l'index tolère de la prose qu'il n'indexe pas, une règle hors section serait une règle **perdue**
  par le découpage, en silence.

Ce qu'il partage avec l'index — la grammaire des titres et la ligne de révision — est **importé**
et jamais recopié : deux motifs à tenir d'accord seraient deux vérités.

    python3 tools/rules/riftbound/split-rulebook.py REGLEMENT.md --output DOSSIER [--write|--check]
"""
import argparse
import os
import re
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

index_rulebook = __import__('index-rulebook')

# La MÊME grammaire que l'index, importée : `#### 101. Deck Construction` et
# `#### Last Updated: 2026-07-16`, dont seul le premier est numéroté.
HEADING = index_rulebook.HEADING
UPDATED = index_rulebook.UPDATED
RULE = index_rulebook.RULE

# Une SECTION est un titre numéroté de rang 3 ou plus — `### 193. Winning` et `#### 301. The Turn`
# en sont toutes deux, « *with no difference in meaning* » dit `NumberedMarkdownRulebookParser`.
# C'est exactement le critère de `index-rulebook.sections_of()`, et il le reste : deux découpages
# du même document sous deux définitions de « section » donneraient un index qui ne parle pas des
# mêmes fichiers que le répertoire.
SECTION_LEVEL = 3

# Le nom d'un fichier : `{numéro}-{titre en minuscules}.md`. Le numéro est recopié TEL QU'IL EST
# ÉCRIT (`001`, `050`, `800`) et jamais normalisé — c'est l'identité de la section dans le
# document, et un rembourrage inventé ici produirait un nom que `grep` ne retrouve pas.
SLUG_STRIP = re.compile(r'[^a-z0-9]+')


class Section:
    """Une section du règlement, et l'intervalle de lignes qu'elle occupe (0-indexé, fin exclue)."""

    __slots__ = ('number', 'level', 'title', 'start', 'end')

    def __init__(self, number, level, title, start, end):
        self.number = number
        self.level = level
        self.title = title
        self.start = start
        self.end = end


def slug(title: str) -> str:
    return SLUG_STRIP.sub('-', title.lower()).strip('-')


def filename(section: Section) -> str:
    return f'{section.number}-{slug(section.title)}.md'


def cut(lines: list[str]) -> tuple[list[Section], list[tuple[int, str]]]:
    """Les sections du document, et les lignes NUMÉROTÉES tombées hors de toute section.

    Une section court de son titre jusqu'au **titre numéroté suivant**, quel que soit son rang :
    un titre de rang inférieur ouvre une autre section, un titre de rang supérieur ouvre une
    PARTIE (`## 300. Playing the Game`) qui referme celle en cours. Prendre « le prochain titre
    de rang ≤ le mien » aurait rangé le titre de partie DANS la section qui le précède.

    Ce qui reste dehors est le titre du document, sa ligne de révision, les titres de partie et
    les lignes vides — et **rien d'autre**. Une ligne numérotée qui y tomberait serait une règle
    que le découpage perd ; c'est ce que le second retour existe pour dire.
    """
    starts: list[tuple[int, re.Match]] = []
    for offset, line in enumerate(lines):
        match = HEADING.match(line.strip())
        if match:
            starts.append((offset, match))

    sections: list[Section] = []
    for position, (offset, match) in enumerate(starts):
        level = len(match.group(1))
        if level < SECTION_LEVEL:
            continue

        end = starts[position + 1][0] if position + 1 < len(starts) else len(lines)
        sections.append(Section(match.group(2), level, match.group(3), offset, end))

    covered = set()
    for section in sections:
        covered.update(range(section.start, section.end))

    orphans = [(offset + 1, line.strip())
               for offset, line in enumerate(lines)
               if offset not in covered and RULE.match(line.strip())]

    return sections, orphans


def body(lines: list[str], section: Section) -> str:
    """Les lignes de la section, VERBATIM — les vides de queue retirées et rien d'autre.

    La convention « une règle = une ligne » (`normalize-rulebook.py`) est donc préservée par
    construction : le découpage ne réécrit aucune ligne, il en choisit un intervalle.
    """
    chunk = lines[section.start:section.end]
    while chunk and not chunk[-1].strip():
        chunk.pop()

    return '\n'.join(chunk)


def header(section: Section, source: str, updated: str | None, command: str) -> str:
    """L'en-tête généré — trois lignes, et la RÉVISION du document parmi elles.

    C'est le témoin de fraîcheur que l'index porte déjà : un fichier de section sans sa date se
    lirait comme le règlement courant longtemps après avoir cessé de l'être.
    """
    return '\n'.join([
        f'> **Généré — ne pas éditer à la main.** Source : `{source}`'
        + (f', `Last Updated: {updated}`.' if updated else '.'),
        f'> Section `{section.number}` du règlement ; le document entier reste la source unique.',
        f'> Régénérer : `{command}`. Vérifier : la même commande avec `--check`.',
        '',
        '',
    ])


def revision(text: str) -> str | None:
    for line in text.split('\n'):
        match = UPDATED.match(line.strip())
        if match:
            return match.group(1)

    return None


def derive(path: str, command: str) -> tuple[dict[str, str], list[tuple[int, str]], list[Section]]:
    """Le contenu de chaque fichier de section, par nom de fichier."""
    text = index_rulebook.read(path)
    lines = text.split('\n')
    sections, orphans = cut(lines)

    source = path.rsplit('/', 1)[-1]
    updated = revision(text)

    files: dict[str, str] = {}
    for section in sections:
        name = filename(section)
        # Deux sections d'un même numéro sont impossibles (un numéro EST l'identité), mais un
        # nom écrasé en silence ferait disparaître une section du répertoire sans qu'aucun compte
        # ne bouge : le découpage rendrait 44 fichiers pour 45 sections, et `--check` serait vert.
        if name in files:
            raise SystemExit(f'REFUS : deux sections produisent « {name} ».')
        files[name] = header(section, source, updated, command) + body(lines, section) + '\n'

    return files, orphans, sections


def on_disk(directory: str) -> dict[str, str]:
    if not os.path.isdir(directory):
        return {}

    out: dict[str, str] = {}
    for name in sorted(os.listdir(directory)):
        if not name.endswith('.md'):
            continue
        with open(os.path.join(directory, name), encoding='utf-8') as handle:
            out[name] = handle.read()

    return out


def write(directory: str, files: dict[str, str]) -> tuple[int, list[str]]:
    """Écrit les fichiers dérivés et RETIRE ceux qui ne le sont plus.

    Le retrait n'est pas du ménage : un fichier de section qui survit à sa dérivation se lit
    exactement comme une section courante, et rien dans son en-tête ne dirait qu'il décrit un
    règlement qui ne l'écrit plus.
    """
    os.makedirs(directory, exist_ok=True)

    stale = [name for name in on_disk(directory) if name not in files]
    for name in stale:
        os.remove(os.path.join(directory, name))

    for name, content in files.items():
        with open(os.path.join(directory, name), 'w', encoding='utf-8') as handle:
            handle.write(content)

    return len(files), stale


def check(directory: str, files: dict[str, str]) -> list[str]:
    """Les écarts entre ce que le document dérive et ce que le répertoire porte."""
    actual = on_disk(directory)
    problems: list[str] = []

    for name in sorted(set(files) - set(actual)):
        problems.append(f'manquant : {name}')
    for name in sorted(set(actual) - set(files)):
        problems.append(f'en trop (plus dérivé) : {name}')
    for name in sorted(set(files) & set(actual)):
        if files[name] != actual[name]:
            problems.append(f'périmé : {name}')

    return problems


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('path', help='le règlement au format numéroté')
    parser.add_argument('--output', required=True, help='le répertoire des sections')
    parser.add_argument('--write', action='store_true', help='écrit --output')
    parser.add_argument('--check', action='store_true',
                        help='régénère en mémoire et échoue si --output diffère')
    args = parser.parse_args()

    # La commande imprimée dans l'en-tête doit REPRODUIRE les fichiers, sinon `--check` rougirait
    # chez qui la recopie — la leçon que l'index a payée sur son `--title` (task-45, tranche 2).
    command = (f'python3 tools/rules/riftbound/split-rulebook.py {args.path} '
               f'--output {args.output} --write')

    files, orphans, sections = derive(args.path, command)

    if orphans:
        print(f'REFUS : {len(orphans)} ligne(s) numérotée(s) hors de toute section — '
              'le découpage les perdrait.', file=sys.stderr)
        for line, content in orphans[:5]:
            print(f'  {line}: {content[:70]}', file=sys.stderr)
        return 1

    if args.check:
        problems = check(args.output, files)
        if problems:
            print(f'REFUS : {args.output} ne correspond plus à {args.path} — régénérer.',
                  file=sys.stderr)
            for problem in problems[:10]:
                print(f'  {problem}', file=sys.stderr)
            return 1
        print(f'{args.output} : à jour ({len(files)} sections).')
        return 0

    if args.write:
        count, stale = write(args.output, files)
        removed = f', {len(stale)} retiré(s)' if stale else ''
        print(f'écrit : {args.output} ({count} sections{removed}).')
        return 0

    for section in sections:
        print(f'{filename(section)}\t{section.end - section.start} lignes')

    return 0


if __name__ == '__main__':
    sys.exit(main())
