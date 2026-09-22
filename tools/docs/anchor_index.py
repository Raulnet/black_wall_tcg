#!/usr/bin/env python3
"""Index d'ANCRES d'un répertoire de Markdown découpé — le `RULES_INDEX.md` d'une doctrine.

Écrit pour la task-146 (ADR 0076). Un document de doctrine découpé en un fichier par mécanique se
consulte PAR ANCRE, jamais entier : cet index donne, pour chaque ancre `<a id="…">` et chaque titre
`###` de chaque fichier, le fichier qui la porte, ce que la section ANNONCE (le premier membre de
phrase en gras qui la suit) et les numéros cités dans son bloc. Il est DÉRIVÉ : il se régénère, il
ne se corrige pas à la main, et `--check` rougit quand il ne correspond plus aux fichiers.

L'outil est GÉNÉRIQUE — il lit n'importe quel répertoire de Markdown et ne nomme aucun jeu. Ce qui
est propre à un plugin (quel répertoire, quel titre, quel document numéroté filtre les citations)
vit dans la recette de ce plugin (`tools/rules/{plugin}/rules.mk`, ADR 0064).

Un NUMÉRO CITÉ est une suite `NNN` ou `NNN.x.y` ; quand `--numbered` nomme un document dont les
lignes commencent par leur numéro (`NNN.x. …`), seuls les numéros que ce document porte sont
gardés — ce qui écarte un compte (« 461 offerts ») sans rien deviner.

Usage: tools/docs/anchor_index.py DIR --output FICHIER --title TITRE [--numbered DOC] (--write|--check)
"""
import argparse
import os
import re
import sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

ANCHOR_RE = re.compile(r'<a id="([^"]+)"></a>')
HEADING_RE = re.compile(r'^(#{2,4})\s+(.+?)\s*$')
BOLD_RE = re.compile(r'\*\*(.+?)\*\*')
NUMBER_RE = re.compile(r'(?<!task-)(?<![\d.,])(?<!\d )\b(\d{3}(?:\.[0-9a-z]+)*)\b(?![\d,])(?! \d)')
DEFINED_RE = re.compile(r'^(\d{3}(?:\.[0-9a-z]+)*)\.\s')
MARKER = "<!-- fin de l'en-tête"
ANNOUNCE_MAX = 110
NUMBERS_MAX = 12


def numbers_defined_by(path):
    if not path:
        return None
    defined = set()
    with open(os.path.join(ROOT, path), encoding='utf-8') as handle:
        for line in handle:
            m = DEFINED_RE.match(line)
            if m:
                defined.add(m.group(1))
    return defined


def body_of(text):
    """Le corps d'un fichier déménagé commence après le marqueur d'en-tête, s'il y en a un."""
    lines = text.split('\n')
    for i, line in enumerate(lines):
        if line.startswith(MARKER):
            return lines[i + 1:]
    return lines


def entries_of(lines):
    """Une entrée par ancre et par titre, dans l'ordre du fichier, avec son bloc."""
    marks = []
    in_code = False
    for i, line in enumerate(lines):
        if line.startswith('```'):
            in_code = not in_code
            continue
        if in_code:
            continue
        m = ANCHOR_RE.search(line)
        if m and line.strip() == m.group(0):
            marks.append((i, 'ancre', m.group(1), None))
            continue
        h = HEADING_RE.match(line)
        if h and len(h.group(1)) == 3:
            # Une ancre posée juste au-dessus d'un titre NOMME ce titre : une seule entrée, qui
            # porte les deux — sinon l'ancre aurait un bloc vide et le titre un nom sans ancre.
            if marks and marks[-1][1] == 'ancre' and marks[-1][0] == i - 1 and marks[-1][3] is None:
                marks[-1] = (i, 'ancre', marks[-1][2], h.group(2))
                continue
            marks.append((i, 'titre', h.group(2), None))
    out = []
    for k, (i, kind, name, title) in enumerate(marks):
        end = marks[k + 1][0] if k + 1 < len(marks) else len(lines)
        out.append((kind, name, title, lines[i + 1:end]))
    return out


def announce(block):
    """Le premier paragraphe qui S'OUVRE en gras — la phrase-titre de la section —, sinon le
    premier gras d'un paragraphe, sinon « — ». Les tableaux et les blocs de code ne comptent pas."""
    prose = []
    in_code = False
    for line in block:
        if line.startswith('```'):
            in_code = not in_code
            continue
        if in_code or not line.strip() or line.lstrip().startswith(('|', '#', '<a id=')):
            continue
        prose.append(line.strip())
    lead = next((l for l in prose if l.startswith('**')), None)
    candidates = [lead] if lead else prose
    for line in candidates:
        m = BOLD_RE.search(line)
        if m:
            text = m.group(1).strip().replace('|', '\\|')
            return text if len(text) <= ANNOUNCE_MAX else text[:ANNOUNCE_MAX - 1].rstrip() + '…'
    return '—'


def numbers(block, defined):
    seen = []
    in_code = False
    for line in block:
        if line.startswith('```'):
            in_code = not in_code
        for n in NUMBER_RE.findall(re.sub(r'\([^)]*\.md[^)]*\)|`[^`]*`|<a id="[^"]*">', '', line)):
            if defined is not None and n not in defined:
                continue
            if n not in seen:
                seen.append(n)
    if not seen:
        return '—'
    shown = seen[:NUMBERS_MAX]
    return ', '.join(shown) + (f' (+{len(seen) - NUMBERS_MAX})' if len(seen) > NUMBERS_MAX else '')


def render(directory, output, title, numbered, command):
    defined = numbers_defined_by(numbered)
    out_dir = os.path.dirname(os.path.join(ROOT, output))
    files = sorted(f for f in os.listdir(os.path.join(ROOT, directory)) if f.endswith('.md'))
    rows = []
    table = []
    for name in files:
        path = os.path.join(ROOT, directory, name)
        with open(path, encoding='utf-8') as handle:
            text = handle.read()
        link = os.path.relpath(path, out_dir)
        entries = entries_of(body_of(text))
        anchors = sum(1 for e in entries if e[0] == 'ancre')
        table.append(f'| [`{name}`]({link}) | {round(len(text.encode("utf-8")) / 1024)} Ko '
                     f'| ~{round(len(text) / 4)} | {anchors} |')
        for kind, label, title, block in entries:
            target = f'{link}#{label}' if kind == 'ancre' else link
            heading = (title if kind == 'ancre' else label) or ''
            escaped = heading.replace('|', '\\|')
            if kind == 'titre':
                shown = f'### {escaped}'
            else:
                shown = f'`#{label}`' + (f' — ### {escaped}' if title else '')
            rows.append(f'| {shown} | [`{name}`]({target}) | {announce(block)} | {numbers(block, defined)} |')
    head = [
        f'# {title}',
        '',
        '> **Généré — ne pas éditer à la main.** Source : `' + directory + '/`.',
        f'> Régénérer : `{command} --write`. Vérifier : la même commande avec `--check`.',
        '',
        '## Comment chercher',
        '',
        '- **Ancre connue** — `grep -rn \'<a id="ANCRE"\' ' + directory + '/`, puis `sed -n` sur la plage.',
        '- **Sujet ou numéro** — les tables ci-dessous donnent le fichier ; un fichier se lit seul, '
        'le répertoire jamais en entier.',
        '',
        '## Fichiers',
        '',
        '| Fichier | Taille | Tokens | Ancres |',
        '|---|---|---|---|',
    ]
    body = ['', '## Ancres et titres', '', '| Ancre ou titre | Fichier | Ce que la section annonce | Numéros cités |',
            '|---|---|---|---|']
    return '\n'.join(head + table + body + rows) + '\n'


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('directory')
    ap.add_argument('--output', required=True)
    ap.add_argument('--title', required=True)
    ap.add_argument('--numbered')
    mode = ap.add_mutually_exclusive_group(required=True)
    mode.add_argument('--write', action='store_true')
    mode.add_argument('--check', action='store_true')
    args = ap.parse_args()
    command = (f'python3 tools/docs/anchor_index.py {args.directory} --output {args.output} '
               f'--title "{args.title}"' + (f' --numbered {args.numbered}' if args.numbered else ''))
    text = render(args.directory, args.output, args.title, args.numbered, command)
    target = os.path.join(ROOT, args.output)
    if args.check:
        current = open(target, encoding='utf-8').read() if os.path.exists(target) else None
        if current != text:
            print(f'ECHEC : {args.output} ne correspond plus à {args.directory}/ — `make moteur-index`.')
            sys.exit(1)
        print(f'OK : {args.output} correspond à {args.directory}/')
        return
    with open(target, 'w', encoding='utf-8') as handle:
        handle.write(text)
    print(f'écrit {args.output} ({text.count(chr(10))} lignes)')


if __name__ == '__main__':
    main()
