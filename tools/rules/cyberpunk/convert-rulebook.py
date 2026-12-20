#!/usr/bin/env python3
"""Convertit le PDF des Comprehensive Rules de Cyberpunk TCG dans la forme du document suivi.

Le PDF est une page web imprimée (`cyberpunktcg.com/comprehensive-rules`) : la sortie est
`RULE_Cyberpunk_TCG_EN_2026.md` dans la forme que l'index, le découpage et le recensement lisent
déjà — `## 01 GAME OVERVIEW`, `##### TITRE`, `##### 3.9 NAME`, une règle par ligne `1.4.1 texte`
(une ESPACE après le numéro), un bloc `EXAMPLE:`/`TIP:` par ligne.

**Deux lectures du même PDF, et chacune pour ce qu'elle sait faire** :

- `pdftotext -layout` donne le TEXTE et sa mise en page : le numéro dans sa colonne, le texte
  dans la sienne, les sous-titres en retrait, les espaces entre les mots ;
- `pdfinfo -struct-text` donne l'arbre BALISÉ de la page, et une chose que la première ne voit
  pas : **la place des icônes**, une `Figure` entre deux feuilles de texte. Elle n'est pas la
  source du texte : poppler n'y rend pas les éléments `Strong`/`Em` (l'étiquette `EXAMPLE:` y
  manque) et y colle les lignes sans espace.

**Le texte alternatif d'une icône est lu dans le PDF lui-même** (`pdf_figures.py`) : le `/Alt` de
chaque `/Figure`, dans l'ordre de l'arbre, posé sur la n-ième `Figure` de l'arbre de `pdfinfo`
(`Figure ["BLOCKER"]`), quelle que soit la forme que la version de poppler lui donne. Huit
sous-titres du glossaire ne sont QUE une icône (`11.22`, `11.27`…) ; sans lui, ils n'auraient pas de
titre. Un désaccord — un compte de `Figure` différent, un objet introuvable — arrête la conversion.

Une icône s'écrit `{ALT}` dans le texte, son texte alternatif tel quel entre accolades — la
notation des icônes du corpus de cartes. Un sous-titre qui n'est qu'une icône prend son texte
alternatif nu pour titre (`##### 11.27 ADRENALINE`) ; un sous-titre qui a un texte à lui le garde
et l'icône qui le précède est retirée (`##### 11.19 (SPEND ICON)`), son texte la nommant déjà.

**Rien n'est deviné** : une icône que le contexte ne place pas, une ligne qu'aucune forme ne range,
un sous-titre numéroté sans titre sont LISTÉS dans le rapport, et une ligne non rangée est écrite
telle quelle pour que l'index la publie en anomalie. Ce qui est RETIRÉ est compté : en-têtes et
pieds de page de l'impression, table des matières, légendes de figure, crédits.

**N'importe rien d'un autre plugin** ([ADR 0064]) : écrit pour CE format.

    python3 tools/rules/cyberpunk/convert-rulebook.py REGLEMENT.pdf --output REGLEMENT.md [--write|--check]

[ADR 0064]: ../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md
"""
import argparse
import re
import subprocess
import sys

import pdf_figures

# L'en-tête et le pied de chaque page imprimée par le navigateur.
PAGE_HEADER = re.compile(r'^\d{1,2}/\d{1,2}/\d{2}, \d{1,2}:\d{2} [AP]M\s+Official Comprehensive Rules \| '
                         r'Cyberpunk TCG$')
PAGE_FOOTER = re.compile(r'^https://cyberpunktcg\.com/comprehensive-rules\s+\d+/\d+$')

# `LAST UPDATED` est imprimé lettre à lettre (`L A S T U P D AT E D`) ; la date est à droite.
REVISION = re.compile(r'\b([A-Z]{3} \d{1,2}, \d{4})\b')

# `01        GAME OVERVIEW` — deux chiffres, puis le titre en capitales.
CHAPTER = re.compile(r'^\s*(\d{2})\s{2,}([^a-z]*[A-Z][^a-z]*?)\s*$')
# `1.4.1            The Official Rules…` — le numéro, au moins deux espaces, le texte.
RULE = re.compile(r'^\s*(\d+(?:\.\d+)+)\s{2,}(\S.*?)\s*$')
# `3.9` seul sur sa ligne : un sous-titre numéroté, son titre sur la ligne suivante.
NUMBER_ALONE = re.compile(r'^\s*(\d+(?:\.\d+)+)\s*$')
PROSE = re.compile(r'^\s*(EXAMPLE|TIP):\s+(\S.*?)\s*$')
CAPTION = re.compile(r'^\s*(?:Fig\.|Figure)\s+\d+\s+–\s+\S.*$')
TOC_END = re.compile(r'^\s*§\s+CREDITS\s*$')
CREDITS = re.compile(r'^\s*CREDITS\s*$')
# Un sous-titre nu : en retrait de colonne de numéro (pas de texte), sans aucune minuscule.
SUBTITLE_INDENT = 14
TITLE_CASE = re.compile(r'^[^a-z]*[A-Z][^a-z]*$')

# L'arbre balisé : `Figure ["ALT"]`, une feuille de texte `"…"`, un bloc `P (block)`.
FIGURE = re.compile(r'^Figure \["(.*)"\]$')
TEXT = re.compile(r'^"(.*)"$')
BLOCKS = ('P (block)', 'H1 (block)', 'H2 (block)', 'H3 (block)', 'H4 (block)', 'BlockQuote', 'Art')
# Les quatre schémas de la page (`Figure 1 — Card Diagram`) : des légendes, pas des icônes.
DIAGRAM = re.compile(r'^Figure \d+ ')
CONTEXT = 24


class Paragraph:
    """Une entrée du document converti : `chapter`, `subtitle`, `rule`, `prose` ou `unranged`."""

    __slots__ = ('kind', 'number', 'text', 'line')

    def __init__(self, kind, line, number=None, text=''):
        self.kind = kind
        self.line = line
        self.number = number
        self.text = text


class Report:
    """Ce que la conversion a retiré, inséré et n'a pas su ranger — publié, jamais tu."""

    def __init__(self):
        self.dropped: dict[str, int] = {'en-tête/pied de page': 0, 'table des matières': 0,
                                        'légende de figure': 0, 'crédits': 0}
        self.captions: list[str] = []
        self.icons_placed = 0
        self.icons_unplaced: list[str] = []
        self.heading_icons: list[str] = []
        self.heading_icons_dropped: list[str] = []
        self.hyphen_joins: list[str] = []
        self.unranged: list[str] = []
        self.heading_prose: list[str] = []
        self.untitled: list[str] = []

    def lines(self) -> list[str]:
        out = ['Retiré : ' + ', '.join(f'{name} {count}' for name, count in self.dropped.items())]
        out += [f'  légende : {caption}' for caption in self.captions]
        out.append(f'Icônes placées dans le texte : {self.icons_placed}')
        out += [f'  NON PLACÉE : {item}' for item in self.icons_unplaced]
        out += [f'Sous-titre tiré d\'une icône : {item}' for item in self.heading_icons]
        out += [f'Icône retirée d\'un sous-titre qui a son texte : {item}' for item in self.heading_icons_dropped]
        out += [f'Coupure après trait d\'union recollée : {item}' for item in self.hyphen_joins]
        out += [f'Phrase sans numéro sous un sous-titre numéroté : {item}' for item in self.heading_prose]
        out += [f'NON RANGÉE : {item}' for item in self.unranged]
        out += [f'SOUS-TITRE SANS TITRE : {item}' for item in self.untitled]

        return out


def body_lines(layout: str, report: Report) -> tuple[str, list[tuple[int, str]]]:
    """La révision, et les lignes du corps — sans en-têtes, pieds, table des matières ni crédits."""
    lines: list[tuple[int, str]] = []
    for number, raw in enumerate(layout.replace('\f', '\n').split('\n'), start=1):
        if PAGE_HEADER.match(raw.strip()) or PAGE_FOOTER.match(raw.strip()):
            report.dropped['en-tête/pied de page'] += 1
            continue
        lines.append((number, raw.rstrip()))

    revision = None
    for _, raw in lines:
        match = REVISION.search(raw)
        if match:
            revision = match.group(1)
            break
    if revision is None:
        raise ValueError('aucune révision « MMM D, YYYY » sur la première page')

    toc_end = next((i for i, (_, raw) in enumerate(lines) if TOC_END.match(raw)), None)
    if toc_end is None:
        raise ValueError('table des matières introuvable (aucune ligne « § CREDITS »)')
    start = next((i for i in range(toc_end + 1, len(lines)) if CHAPTER.match(lines[i][1])), None)
    if start is None:
        raise ValueError('aucun chapitre après la table des matières')
    end = next((i for i in range(start, len(lines)) if CREDITS.match(lines[i][1])), len(lines))

    report.dropped['table des matières'] = sum(1 for _, raw in lines[:start] if raw.strip())
    report.dropped['crédits'] = sum(1 for _, raw in lines[end:] if raw.strip())

    return revision, [(number, raw) for number, raw in lines[start:end] if raw.strip()]


def join(text: str, line: str, report: Report) -> str:
    """Recolle une ligne de suite. Un mot coupé APRÈS un trait d'union (`value-` / `pair`) se
    recolle sans espace — le trait d'union est imprimé, la coupure ne l'est pas."""
    line = line.strip()
    if not text:
        return line
    if re.search(r'[A-Za-z]-$', text) and re.match(r'[A-Za-z]', line):
        report.hyphen_joins.append(text.rsplit(' ', 1)[-1] + line.split(' ', 1)[0])
        return text + line

    return text + ' ' + line


def paragraphs(body: list[tuple[int, str]], report: Report) -> list[Paragraph]:
    """Range chaque ligne du corps : une ligne de suite s'ajoute à l'entrée ouverte."""
    out: list[Paragraph] = []
    current: Paragraph | None = None
    pending: Paragraph | None = None

    for number, raw in body:
        indent = len(raw) - len(raw.lstrip())
        if pending is not None:
            pending_heading = pending
            pending = None
            if TITLE_CASE.match(raw.strip()) and not RULE.match(raw):
                pending_heading.text = raw.strip()
                current = None
                continue
            # Le numéro seul est suivi d'une règle : le titre n'est pas du texte (une icône).
        if CAPTION.match(raw):
            report.dropped['légende de figure'] += 1
            report.captions.append(raw.strip())
            current = None
            continue
        match = CHAPTER.match(raw)
        if match and indent <= SUBTITLE_INDENT:
            out.append(Paragraph('chapter', number, match.group(1), match.group(2)))
            current = None
            continue
        match = NUMBER_ALONE.match(raw)
        if match:
            pending = Paragraph('subtitle', number, match.group(1))
            out.append(pending)
            current = None
            continue
        match = RULE.match(raw)
        if match:
            current = Paragraph('rule', number, match.group(1), match.group(2))
            out.append(current)
            continue
        match = PROSE.match(raw)
        if match:
            current = Paragraph('prose', number, match.group(1), f'{match.group(1)}: {match.group(2)}')
            out.append(current)
            continue
        if indent <= SUBTITLE_INDENT and TITLE_CASE.match(raw.strip()):
            out.append(Paragraph('subtitle', number, None, raw.strip()))
            current = None
            continue
        if current is not None and indent > SUBTITLE_INDENT:
            current.text = join(current.text, raw, report)
            continue
        if current is None and indent > SUBTITLE_INDENT and out and out[-1].kind == 'subtitle' \
                and out[-1].number is not None:
            # `8.11 SELL FOR TURN` puis une phrase SANS numéro : le corps du sous-titre. Écrite
            # telle quelle, une ligne, et publiée par l'index comme prose hors EXAMPLE/TIP.
            current = Paragraph('heading-prose', number, out[-1].number, raw.strip())
            report.heading_prose.append(f'{out[-1].number} : ligne {number}')
            out.append(current)
            continue
        report.unranged.append(f'ligne {number} : {raw.strip()}')
        out.append(Paragraph('unranged', number, None, raw.strip()))
        current = None

    return out


def struct_tokens(struct: str) -> list[tuple[str, str]]:
    """L'arbre balisé à plat : `('text', s)`, `('figure', alt)`, `('break', bloc)` à chaque bloc."""
    tokens: list[tuple[str, str]] = []
    for raw in struct.split('\n'):
        line = raw.strip()
        figure = FIGURE.match(line)
        if figure:
            tokens.append(('figure', figure.group(1)))
            continue
        text = TEXT.match(line)
        if text:
            if text.group(1):
                tokens.append(('text', text.group(1)))
            continue
        if line in BLOCKS:
            tokens.append(('break', line))

    return tokens


def icons(tokens: list[tuple[str, str]]) -> tuple[list[dict], dict[str, dict]]:
    """Chaque icône avec son contexte dans son bloc, et les sous-titres numérotés qui en portent.

    Un sous-titre `H3` qui suit un numéro (`"11.22"`) et ne porte que des icônes a pour titre le
    texte alternatif ; s'il porte aussi un texte, il le garde.
    """
    inline: list[dict] = []
    headings: dict[str, dict] = {}
    last_number = None
    block = None
    for index, (kind, value) in enumerate(tokens):
        if kind == 'break':
            block = value
            continue
        if kind == 'text' and re.fullmatch(r'\d+(?:\.\d+)+', value.strip()):
            last_number = value.strip()
            continue
        if kind != 'figure' or DIAGRAM.match(value):
            continue
        before = after = ''
        for prev_kind, prev in reversed(tokens[:index]):
            if prev_kind == 'break':
                break
            before = (prev if prev_kind == 'text' else '') + before
        for next_kind, nxt in tokens[index + 1:]:
            if next_kind == 'break':
                break
            after += nxt if next_kind == 'text' else ''
        if block == 'H3 (block)' and last_number is not None:
            entry = headings.setdefault(last_number, {'alts': [], 'text': ''})
            entry['alts'].append(value)
            entry['text'] = (before + after).strip()
            continue
        previous = tokens[index - 1] if index else ('break', '')
        following = tokens[index + 1] if index + 1 < len(tokens) else ('break', '')
        # L'espace autour de l'icône est celle de l'arbre balisé : `with {ADRENALINE}, which`,
        # `“{Spend Icon} Draw 1.”`, `"{PLAY}{ATTACK} Adjust` — deux icônes contiguës le restent.
        # Un numéro seul est le texte d'un lien de renvoi (`See 11.22` puis l'icône) : l'arbre ne
        # porte pas l'espace qui les sépare à l'écran, et un numéro n'est jamais collé à une icône.
        lead = (previous[0] == 'break' or previous[0] == 'text' and (
            previous[1][-1].isspace() or re.fullmatch(r'\d+(?:\.\d+)+', previous[1]) is not None))
        trail = (following[0] == 'break' or following[0] == 'text' and following[1][0].isspace())
        inline.append({'alt': value, 'before': before, 'after': after, 'lead': lead, 'trail': trail})

    return inline, headings


def place_icons(entries: list[Paragraph], inline: list[dict], report: Report) -> None:
    """Pose chaque icône où son contexte la désigne — ou la LISTE si le contexte ne la trouve pas.

    Le texte de `pdftotext` n'a pas l'icône : le dernier texte avant elle et le premier après y
    sont donc CONTIGUS, une fois les blancs retirés. La recherche avance dans l'ordre du document.
    """
    stream, where = [], []
    for position, entry in enumerate(entries):
        for offset, char in enumerate(entry.text):
            if not char.isspace():
                stream.append(char)
                where.append((position, offset))
    flat = ''.join(stream)
    inserts: dict[int, list[tuple[int, str]]] = {}
    cursor = 0
    for icon in inline:
        before = re.sub(r'\s+', '', icon['before'])[-CONTEXT:]
        after = re.sub(r'\s+', '', icon['after'])[:CONTEXT]
        found = flat.find(before + after, cursor) if before + after else -1
        if found < 0:
            report.icons_unplaced.append(f"{{{icon['alt']}}} entre « {icon['before'][-40:]} » "
                                         f"et « {icon['after'][:40]} »")
            continue
        point = found + len(before)
        if point < len(where):
            position, offset = where[point]
        else:
            position, offset = where[point - 1][0], where[point - 1][1] + 1
        if after == '':
            position, offset = where[point - 1][0], where[point - 1][1] + 1
        marker = (' ' if icon['lead'] else '') + '{' + icon['alt'] + '}' + (' ' if icon['trail'] else '')
        inserts.setdefault(position, []).append((offset, len(inserts.get(position, [])), marker))
        report.icons_placed += 1
        # Le curseur reste au DÉBUT du contexte : deux icônes voisines partagent le leur.
        cursor = found

    for position, items in inserts.items():
        entries[position].text = splice(entries[position].text, sorted(items))


def splice(text: str, items: list[tuple[int, int, str]]) -> str:
    """Pose les marques dans le texte ORIGINAL, d'un seul passage et dans l'ordre : le blanc qui
    tenait la place de l'icône est retiré, la marque porte l'espace que l'arbre balisé lui donne.
    Deux icônes au même point se suivent dans leur ordre."""
    out = ''
    last = 0
    for offset, _, marker in items:
        out = out + text[last:offset].strip() if out else text[last:offset].rstrip()
        out += marker if out else marker.lstrip()
        last = offset

    return out + text[last:].lstrip()


def title_headings(entries: list[Paragraph], headings: dict[str, dict], report: Report) -> None:
    """Le titre d'un sous-titre numéroté qui n'est qu'une icône est son texte alternatif."""
    for entry in entries:
        if entry.kind != 'subtitle' or entry.number is None:
            continue
        found = headings.get(entry.number)
        if found is None:
            if not entry.text:
                report.untitled.append(f'ligne {entry.line} : {entry.number}')
            continue
        if entry.text:
            report.heading_icons_dropped.append(
                f"{entry.number} {entry.text} — {', '.join('{' + alt + '}' for alt in found['alts'])}")
            continue
        entry.text = ' '.join(found['alts'])
        report.heading_icons.append(f'{entry.number} {entry.text}')


def render(title: str, revision: str, entries: list[Paragraph]) -> str:
    """Le markdown : titres entourés d'une ligne vide, règles à la suite, `EXAMPLE:` isolés."""
    out = [f'# {title}', '', f'## {revision}']
    previous = 'heading'
    for entry in entries:
        text = re.sub(r'\s+', ' ', entry.text).strip()
        if entry.kind in ('chapter', 'subtitle'):
            hashes = '##' if entry.kind == 'chapter' else '#####'
            out += ['', f'{hashes} {entry.number} {text}'.rstrip() if entry.number
                    else f'{hashes} {text}']
            previous = 'heading'
            continue
        if entry.kind == 'rule':
            if previous != 'rule':
                out.append('')
            out.append(f'{entry.number} {text}')
            previous = 'rule'
            continue
        out += ['', text]
        previous = entry.kind

    return '\n'.join(out) + '\n'


def convert(layout: str, struct: str) -> tuple[str, Report]:
    report = Report()
    revision, body = body_lines(layout, report)
    entries = paragraphs(body, report)
    inline, headings = icons(struct_tokens(struct))
    place_icons(entries, inline, report)
    title_headings(entries, headings, report)
    title = 'COMPREHENSIVE RULES' if 'COMPREHENSIVE RULES' in layout else 'RULES'

    return render(title, revision, entries), report


def extract(pdf: str) -> tuple[str, str]:
    layout = subprocess.run(['pdftotext', '-layout', '-enc', 'UTF-8', pdf, '-'],
                            check=True, capture_output=True, text=True).stdout
    struct = subprocess.run(['pdfinfo', '-struct-text', pdf],
                            check=True, capture_output=True, text=True).stdout

    return layout, pdf_figures.read(pdf, struct)


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    parser.add_argument('pdf')
    parser.add_argument('--output', required=True)
    mode = parser.add_mutually_exclusive_group()
    mode.add_argument('--write', action='store_true')
    mode.add_argument('--check', action='store_true')
    parser.add_argument('--report', action='store_true', help='imprime le rapport de conversion')
    args = parser.parse_args()

    try:
        rendered, report = convert(*extract(args.pdf))
    except pdf_figures.FigureAltError as error:
        print(f'ÉCHEC : {args.pdf} — {error}', file=sys.stderr)
        return 2
    if args.report or args.write:
        print('\n'.join(report.lines()), file=sys.stderr)

    if args.check:
        try:
            with open(args.output, encoding='utf-8') as handle:
                current = handle.read()
        except FileNotFoundError:
            current = None
        if current != rendered:
            print(f'PÉRIMÉ : {args.output} ne correspond plus à la conversion de {args.pdf}. '
                  f'Régénérer : make rules-index GAME=cyberpunk', file=sys.stderr)
            return 1
        print(f'OK : {args.output} est la conversion de {args.pdf}.')
        return 0

    if args.write:
        with open(args.output, 'w', encoding='utf-8') as handle:
            handle.write(rendered)
        print(f'Écrit : {args.output}')
        return 0

    sys.stdout.write(rendered)
    return 0


if __name__ == '__main__':
    sys.exit(main())
