#!/usr/bin/env python3
"""Convertit le PDF de la FAQ officielle de Cyberpunk TCG (« Rules FAQ ») en markdown cherchable.

Le PDF est la page officielle (`cyberpunktcg.com/rules-faq`) imprimée par un navigateur : une
section « GENERAL FAQS », puis « CARD FAQS » et une sous-section par carte, chaque entrée étant une
question et sa réponse. La sortie est `FAQ_Cyberpunk_TCG_EN.md` :

    # RULES FAQ
    ## NOVEMBER 9, 2026
    ## GENERAL FAQS
    ### 6TH STREET RECRUITS          (une carte, sous `## CARD FAQS`)
    Q12 la question, sur une ligne
    A12 la réponse, sur une ligne

Les questions sont numérotées dans l'ordre du document (`Q1` … `Qn`), la réponse porte le même
numéro : `grep -n "^Q12 "` et `grep -n "^A12 "` les retrouvent.

**Deux lectures du même PDF, et chacune pour ce qu'elle sait faire** — la leçon de
`convert-rulebook.py`, prise ici dans l'autre sens :

- `pdfinfo -struct-text` donne la STRUCTURE et la place des ICÔNES : la page est balisée proprement
  (`H2` par section, `H3` par carte, `LI` par entrée, la question dans son `P`, la réponse après),
  et chaque mot-clef imprimé en image y est une `Figure`, dont le texte alternatif est lu dans le
  PDF lui-même par `pdf_figures.py` (`Figure ["Go Solo"]`), un désaccord arrêtant la conversion.
  Mais poppler y COLLE les lignes d'un paragraphe sans espace (« redirectthat ») ;
- `pdftotext -layout` donne les ESPACES : il sait où une ligne a été coupée, mais laisse un blanc à
  la place de chaque icône (« If a Unit has            , can I use its      … »).

Le texte de chaque entrée est donc celui de l'arbre, et une espace y est rendue là où la mise en
page coupe une ligne entre deux caractères que l'arbre a collés. Une icône s'écrit `{ALT}`, son
texte alternatif tel quel entre accolades, avec les espaces que l'arbre lui donne — la notation du
corpus de cartes (`{Go Solo}`, `{Spend}`).

**Rien n'est deviné, rien n'est corrigé** : une faute du document (« mulitple », « it's own ») est
gardée ; un texte de l'arbre que la mise en page ne retrouve pas est écrit tel quel et LISTÉ ; une
feuille de texte hors de toute forme connue est écrite telle quelle et LISTÉE ; un mot coupé après
son trait d'union est recollé sans espace et LISTÉ ; une icône que l'arbre colle à son texte là
où la ligne est coupée reste collée et est LISTÉE (un navigateur coupe aussi contre une image sans
espace : rien ne dit si la page en portait une). Ce qui est RETIRÉ est compté : en-têtes et
pieds de page de l'impression.

**N'importe rien d'un autre plugin, ni de `convert-rulebook.py`** ([ADR 0064]) : écrit pour CE
document, qui n'a pas la forme du règlement. Il partage avec lui `pdf_figures.py`, qui lit le PDF
et non la forme d'un document.

    python3 tools/rules/cyberpunk/convert-faq.py FAQ.pdf --output FAQ.md [--write|--check] [--report]

[ADR 0064]: ../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md
"""
import argparse
import re
import subprocess
import sys

import pdf_figures

# L'en-tête et le pied de chaque page imprimée par le navigateur.
PAGE_HEADER = re.compile(r'^\d{1,2}/\d{1,2}/\d{2}, \d{1,2}:\d{2} [AP]M\s+Rules FAQ \| Cyberpunk TCG$')
PAGE_FOOTER = re.compile(r'^https://cyberpunktcg\.com/rules-faq\s+\d+/\d+$')

# `NOVEMBER 9, 2026`, la date imprimée sous `LAST UPDATED`.
REVISION = re.compile(r'^[A-Z]+ \d{1,2}, \d{4}$')
LAST_UPDATED = 'LAST UPDATED'

FIGURE = re.compile(r'^Figure \["(.*)"\]$')
TEXT = re.compile(r'^"(.*)"$')


class Node:
    """Un nœud de l'arbre balisé : son étiquette (`LI (block)`, `Figure ["Spend"]`, `"texte"`)."""

    __slots__ = ('label', 'children', 'depth')

    def __init__(self, label: str, depth: int):
        self.label = label
        self.children: list['Node'] = []
        self.depth = depth

    def tag(self) -> str:
        return self.label.split(' ', 1)[0]

    def text(self) -> str | None:
        match = TEXT.match(self.label)
        return match.group(1) if match else None

    def figure(self) -> str | None:
        match = FIGURE.match(self.label)
        return match.group(1) if match else None


class Entry:
    """Une ligne du document converti : `title`, `revision`, `section`, `card`, `prose` ou `qa`."""

    __slots__ = ('kind', 'text', 'answer')

    def __init__(self, kind: str, text: str, answer: str = ''):
        self.kind = kind
        self.text = text
        self.answer = answer


class Report:
    """Ce que la conversion a retiré, posé et n'a pas su ranger — publié, jamais tu."""

    def __init__(self):
        self.dropped_page_lines = 0
        self.icons: dict[str, int] = {}
        self.line_breaks = 0
        self.hyphen_joins: list[str] = []
        self.layout_only_spaces: list[str] = []
        self.icon_line_breaks: list[str] = []
        self.unmatched: list[str] = []
        self.unranged: list[str] = []
        self.sections = 0
        self.cards = 0
        self.questions = 0

    def lines(self) -> list[str]:
        out = [f'Retiré : en-tête/pied de page {self.dropped_page_lines}',
               f'Sections : {self.sections} ; sections de carte : {self.cards} ; questions : {self.questions}',
               f'Icônes posées : {sum(self.icons.values())} ('
               + ', '.join(f'{{{alt}}} {count}' for alt, count in sorted(self.icons.items())) + ')',
               f'Coupures de ligne rendues par une espace : {self.line_breaks}']
        out += [f'Coupure après trait d\'union recollée : {item}' for item in self.hyphen_joins]
        out += [f'Espace de la mise en page absente de l\'arbre, gardée : {item}'
                for item in self.layout_only_spaces]
        out += [f'Icône collée à son texte sur une coupure de ligne, gardée collée : {item}'
                for item in self.icon_line_breaks]
        out += [f'TEXTE NON RETROUVÉ DANS LA MISE EN PAGE (écrit tel quel) : {item}' for item in self.unmatched]
        out += [f'NON RANGÉE : {item}' for item in self.unranged]

        return out


def tree(struct: str) -> Node:
    """L'arbre de `pdfinfo -struct-text`, reconstruit par son indentation (deux espaces par rang)."""
    root = Node('ROOT', -1)
    stack = [root]
    for raw in struct.split('\n'):
        if not raw.strip():
            continue
        depth = (len(raw) - len(raw.lstrip(' '))) // 2
        node = Node(raw.strip(), depth)
        while stack[-1].depth >= depth:
            stack.pop()
        stack[-1].children.append(node)
        stack.append(node)

    return root


def tokens(node: Node) -> list[tuple[str, str]]:
    """Les feuilles d'un sous-arbre dans l'ordre : `('text', s)` non vide, `('figure', alt)`."""
    out: list[tuple[str, str]] = []
    alt = node.figure()
    if alt is not None:
        return [('figure', alt)]
    text = node.text()
    if text is not None:
        return [('text', text)] if text else []
    for child in node.children:
        out += tokens(child)

    return out


class Layout:
    """La mise en page sans en-têtes ni pieds, lue caractère par caractère : pour chaque caractère
    visible, s'il est précédé d'un blanc et si ce blanc contient une fin de ligne."""

    def __init__(self, layout: str, report: Report):
        kept = []
        for raw in layout.replace('\f', '\n').split('\n'):
            if PAGE_HEADER.match(raw.strip()) or PAGE_FOOTER.match(raw.strip()):
                report.dropped_page_lines += 1
                continue
            kept.append(raw)
        chars, gaps = [], []
        gap = ''
        for char in '\n'.join(kept):
            if char.isspace():
                gap += char
                continue
            chars.append(char)
            gaps.append('newline' if '\n' in gap else 'space' if gap else '')
            gap = ''
        self.flat = ''.join(chars)
        self.gaps = gaps
        self.cursor = 0
        self.last_found: int | None = None


def spaced(text: str, layout: Layout, report: Report) -> str:
    """Le texte de l'arbre, avec une espace là où la mise en page coupe une ligne entre deux
    caractères que l'arbre a collés. Le texte non retrouvé reste tel quel, et listé."""
    visible = re.sub(r'\s+', '', text)
    if not visible:
        return text
    found = layout.flat.find(visible, layout.cursor)
    layout.last_found = found if found >= 0 else None
    if found < 0:
        report.unmatched.append(text.strip()[:100])
        return text
    layout.cursor = found + len(visible)
    out = ''
    index = 0
    for position, char in enumerate(text):
        if char.isspace():
            out += char
            continue
        gap = layout.gaps[found + index] if index else ''
        if gap and not out[-1:].isspace() and position:
            word = (out.rsplit(' ', 1)[-1] + text[position:].split(' ', 1)[0])
            if gap == 'newline' and out.endswith('-'):
                report.hyphen_joins.append(word)
            elif gap == 'newline':
                report.line_breaks += 1
                out += ' '
            else:
                report.layout_only_spaces.append(word)
                out += ' '
        out += char
        index += 1

    return out


def render_tokens(items: list[tuple[str, str]], layout: Layout, report: Report) -> str:
    """Le texte d'une entrée, icônes posées. Une icône COLLÉE à son texte (aucune espace dans l'arbre)
    là où la mise en page coupe la ligne est gardée collée et LISTÉE : un navigateur peut couper une
    ligne contre une image sans espace, donc rien ne dit si la page en portait une."""
    out = ''
    glued: list[int] = []
    for index, (kind, value) in enumerate(items):
        if kind == 'figure':
            report.icons[value] = report.icons.get(value, 0) + 1
            out += '{' + value + '}'
            continue
        before = items[index - 1] if index else None
        text = spaced(value, layout, report)
        if before is not None and before[0] == 'figure' and layout.last_found is not None \
                and layout.gaps[layout.last_found] == 'newline' and index >= 2 \
                and (not value[:1].isspace() or not items[index - 2][1][-1:].isspace()):
            glued.append(len(out))
        out += text
    rendered = re.sub(r'\s+', ' ', out).strip()
    for _ in glued:
        report.icon_line_breaks.append(rendered[:120])

    return rendered


def walk(node: Node, layout: Layout, report: Report, out: list[Entry], state: dict) -> None:
    """Range chaque bloc de l'arbre : titre, révision, section, carte, description, entrée."""
    tag = node.tag()
    if tag in ('H1', 'H2', 'H3'):
        text = render_tokens(tokens(node), layout, report)
        kind = {'H1': 'title', 'H2': 'section', 'H3': 'card'}[tag]
        report.sections += kind == 'section'
        report.cards += kind == 'card'
        out.append(Entry(kind, text))
        return
    if tag == 'LI':
        parts = [child for child in node.children if child.text() is None or child.text()]
        if len(parts) != 2 or parts[0].tag() != 'P':
            report.unranged.append('entrée de forme inattendue : '
                                   + render_tokens(tokens(node), layout, report)[:100])
            return
        report.questions += 1
        out.append(Entry('qa', render_tokens(tokens(parts[0]), layout, report),
                         render_tokens(tokens(parts[1]), layout, report)))
        return
    if tag == 'P':
        out.append(Entry('prose', render_tokens(tokens(node), layout, report)))
        return
    text = node.text()
    if text is not None:
        if not text:
            return
        if text == LAST_UPDATED:
            state['revision'] = True
            return
        if state.get('revision') and REVISION.match(text):
            state['revision'] = False
            out.append(Entry('revision', render_tokens([('text', text)], layout, report)))
            return
        report.unranged.append(text[:100])
        out.append(Entry('unranged', render_tokens([('text', text)], layout, report)))
        return
    for child in node.children:
        walk(child, layout, report, out, state)


def render(entries: list[Entry]) -> str:
    """Le markdown : un titre par section et par carte, une entrée en deux lignes `Qn` / `An`."""
    out: list[str] = []
    number = 0
    for entry in entries:
        if entry.kind == 'qa':
            number += 1
            out += [f'Q{number} {entry.text}', '', f'A{number} {entry.answer}', '']
            continue
        prefix = {'title': '# ', 'revision': '## ', 'section': '## ', 'card': '### '}.get(entry.kind, '')
        out += [prefix + entry.text, '']

    return '\n'.join(out).rstrip('\n') + '\n'


def convert(layout: str, struct: str) -> tuple[str, Report]:
    report = Report()
    entries: list[Entry] = []
    walk(tree(struct), Layout(layout, report), report, entries, {})
    if not any(entry.kind == 'revision' for entry in entries):
        raise ValueError('aucune révision « MONTH D, YYYY » après « LAST UPDATED »')
    if report.questions == 0:
        raise ValueError('aucune entrée (LI) dans l\'arbre balisé')

    return render(entries), report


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
