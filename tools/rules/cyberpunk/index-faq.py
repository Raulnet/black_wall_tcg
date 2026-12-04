#!/usr/bin/env python3
"""L'index de la FAQ officielle de Cyberpunk TCG : chaque section de carte rattachée à sa carte.

Lit `FAQ_Cyberpunk_TCG_EN.md` (la conversion de `convert-faq.py`) et le corpus suivi
`Cards/cards.json`, et écrit `FAQ_INDEX.md` :

- **les sections de carte**, chacune rattachée à la carte du corpus dont le nom, suivi de son
  sous-titre (`NAME: SUBTITLE`), est le titre de la section ; le slug de la carte est le nom de son
  artefact CardAst ; ses questions par numéro ;
- **les sections que rien ne rattache**, avec leur motif et, quand il en existe, les cartes du
  corpus qui portent le même NOM — nommées, jamais choisies ;
- **les questions générales par mot-clef** : chaque icône (`{Blocker}`) que porte une question
  ou sa réponse, et les questions qui n'en portent aucune.

**Le rattachement ne devine rien.** Le titre et la carte se comparent sans la casse, sans la
ponctuation (apostrophes, trait d'union, deux-points) et sans les espaces en trop — la casse et la
ponctuation ne portent aucune information, les lettres si. Un titre que deux cartes portent, ou
qu'aucune ne porte, reste NON RATTACHÉ ; un rattachement qui a eu besoin d'ignorer la ponctuation
le dit dans sa colonne.

**N'importe rien d'un autre plugin** ([ADR 0064]).

    python3 tools/rules/cyberpunk/index-faq.py FAQ.md --cards cards.json --output FAQ_INDEX.md [--write|--check]

[ADR 0064]: ../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md
"""
import argparse
import json
import re
import sys
import unicodedata

QUESTION = re.compile(r'^Q(\d+) (.*)$')
ANSWER = re.compile(r'^A(\d+) (.*)$')
ICON = re.compile(r'\{([^{}]+)\}')
GENERAL = 'GENERAL FAQS'


class Faq:
    """Le document lu : sa révision, et chaque section avec ses questions (numéro, question, réponse)."""

    def __init__(self, text: str):
        self.revision = None
        self.sections: list[dict] = []
        current = None
        for line in text.split('\n'):
            if line.startswith('### '):
                current = {'title': line[4:].strip(), 'card': True, 'entries': []}
                self.sections.append(current)
                continue
            if line.startswith('## '):
                title = line[3:].strip()
                if self.revision is None and re.fullmatch(r'[A-Z]+ \d{1,2}, \d{4}', title):
                    self.revision = title
                    continue
                current = {'title': title, 'card': False, 'entries': []}
                self.sections.append(current)
                continue
            match = QUESTION.match(line)
            if match and current is not None:
                current['entries'].append({'number': int(match.group(1)), 'question': match.group(2),
                                           'answer': ''})
                continue
            match = ANSWER.match(line)
            if match and current is not None and current['entries'] \
                    and current['entries'][-1]['number'] == int(match.group(1)):
                current['entries'][-1]['answer'] = match.group(2)

    def cards(self) -> list[dict]:
        return [section for section in self.sections if section['card']]

    def general(self) -> list[dict]:
        return [entry for section in self.sections if section['title'] == GENERAL
                for entry in section['entries']]


def loose(text: str) -> str:
    """Sans casse, sans ponctuation, espaces réduites : ce que le rattachement compare."""
    text = unicodedata.normalize('NFC', text).casefold()
    text = ''.join(char if char.isalnum() or char.isspace() else '' for char in text)

    return re.sub(r'\s+', ' ', text).strip()


def strict(text: str) -> str:
    """Sans casse, l'apostrophe typographique ramenée à la droite, espaces réduites."""
    text = unicodedata.normalize('NFC', text).casefold().replace('’', "'")

    return re.sub(r'\s+', ' ', text).strip()


def corpus_titles(cards: list[dict]) -> list[dict]:
    """Chaque carte du corpus avec son titre `NAME: SUBTITLE` (ou `NAME` sans sous-titre)."""
    out = []
    for card in cards:
        name = card.get('name') or ''
        title = f"{name}: {card['subname']}" if card.get('subname') else name
        default = next((printing for printing in card.get('printings', []) if printing.get('is_default')), {})
        out.append({'title': title, 'name': name, 'slug': card.get('slug'), 'type': card.get('card_type'),
                    'number': default.get('collector_number') or card.get('print_number')})

    return out


def attach(sections: list[dict], cards: list[dict]) -> list[dict]:
    """Chaque section de carte et ce qui la rattache : `exact`, `ponctuation`, ou un motif de refus."""
    out = []
    for section in sections:
        exact = [card for card in cards if strict(card['title']) == strict(section['title'])]
        loosened = [card for card in cards if loose(card['title']) == loose(section['title'])]
        found, how = (exact, 'exact') if exact else (loosened, 'ponctuation ignorée')
        if len(found) == 1:
            out.append({**section, 'match': found[0], 'how': how})
            continue
        if found:
            reason = f'{len(found)} cartes portent ce titre'
        else:
            reason = 'aucune carte du corpus ne porte ce titre'
        name = loose(section['title'].split(':', 1)[0])
        same_name = [card for card in cards if loose(card['name']) == name]
        out.append({**section, 'match': None, 'reason': reason, 'same_name': same_name})

    return out


def numbers(entries: list[dict]) -> str:
    """`Q3–Q5, Q9` : les numéros de questions, contigus regroupés."""
    values = [entry['number'] for entry in entries]
    groups: list[list[int]] = []
    for value in values:
        if groups and value == groups[-1][-1] + 1:
            groups[-1].append(value)
        else:
            groups.append([value])

    return ', '.join(f'Q{group[0]}' if len(group) == 1 else f'Q{group[0]}–Q{group[-1]}' for group in groups)


def cell(text: str) -> str:
    return text.replace('|', '\\|')


def render(faq: Faq, attached: list[dict], cards: list[dict], title: str) -> str:
    general = faq.general()
    linked = [section for section in attached if section['match'] is not None]
    unlinked = [section for section in attached if section['match'] is None]
    card_questions = sum(len(section['entries']) for section in attached)
    covered = {section['match']['slug'] for section in linked}
    out = [f'# {title}', '',
           f'Généré par `tools/rules/cyberpunk/index-faq.py` depuis `FAQ_Cyberpunk_TCG_EN.md` (révision '
           f'« {faq.revision} ») et `Cards/cards.json` — **ne pas éditer à la main** : '
           f'`make rules-index GAME=cyberpunk` le régénère, `make rules-check` rougit quand il ne correspond '
           f'plus.', '',
           '| | Compte |', '|---|---|',
           f'| questions | **{len(general) + card_questions}** — {len(general)} générales, '
           f'{card_questions} de carte |',
           f'| sections de carte | **{len(attached)}** |',
           f'| rattachées à une carte du corpus | **{len(linked)}** |',
           f'| non rattachées | **{len(unlinked)}** |',
           f'| cartes du corpus sans section | {len(cards) - len(covered)} sur {len(cards)} |', '',
           '## Sections de carte', '',
           'Le slug est le nom de l\'artefact CardAst (`Resources/Knowledge/CardAst/{slug}.json`).', '',
           '| Section | Carte du corpus | Slug | Rattachement | Questions |', '|---|---|---|---|---|']
    for section in attached:
        if section['match'] is None:
            continue
        card = section['match']
        out.append(f"| {cell(section['title'])} | {cell(card['title'])} ({card['number']}, {card['type']}) "
                   f"| `{card['slug']}` | {section['how']} | {numbers(section['entries'])} |")
    out += ['', '## Sections que rien ne rattache', '']
    if not unlinked:
        out.append('Aucune.')
    else:
        out += ['| Section | Questions | Motif | Cartes du corpus de même nom |', '|---|---|---|---|']
        for section in unlinked:
            same = ', '.join(f"{card['title']} (`{card['slug']}`)" for card in section['same_name']) or '—'
            out.append(f"| {cell(section['title'])} | {numbers(section['entries'])} | {section['reason']} "
                       f"| {cell(same)} |")
    out += ['', '## Questions générales par mot-clef', '',
            'Un mot-clef est une icône imprimée dans la question ou dans sa réponse, écrite `{ALT}`.', '',
            '| Mot-clef | Questions |', '|---|---|']
    by_icon: dict[str, list[dict]] = {}
    bare = []
    for entry in general:
        found = sorted(set(ICON.findall(entry['question'] + ' ' + entry['answer'])))
        for icon in found:
            by_icon.setdefault(icon, []).append(entry)
        if not found:
            bare.append(entry)
    for icon in sorted(by_icon):
        out.append(f'| `{{{icon}}}` | {numbers(by_icon[icon])} |')
    out.append(f"| (aucun) | {numbers(bare) or '—'} |")

    return '\n'.join(out) + '\n'


def build(faq_text: str, cards_json: str, title: str) -> str:
    faq = Faq(faq_text)
    if faq.revision is None:
        raise ValueError('la FAQ ne porte pas de révision « ## MONTH D, YYYY »')
    data = json.loads(cards_json)
    cards = corpus_titles(data['cards'] if isinstance(data, dict) else data)

    return render(faq, attach(faq.cards(), cards), cards, title)


def main() -> int:
    parser = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    parser.add_argument('faq')
    parser.add_argument('--cards', required=True)
    parser.add_argument('--output', required=True)
    parser.add_argument('--title', default='Index de la FAQ Cyberpunk TCG')
    mode = parser.add_mutually_exclusive_group()
    mode.add_argument('--write', action='store_true')
    mode.add_argument('--check', action='store_true')
    args = parser.parse_args()

    with open(args.faq, encoding='utf-8') as handle:
        faq_text = handle.read()
    with open(args.cards, encoding='utf-8') as handle:
        cards_json = handle.read()
    rendered = build(faq_text, cards_json, args.title)

    if args.check:
        try:
            with open(args.output, encoding='utf-8') as handle:
                current = handle.read()
        except FileNotFoundError:
            current = None
        if current != rendered:
            print(f'PÉRIMÉ : {args.output} ne correspond plus à {args.faq} et {args.cards}. '
                  f'Régénérer : make rules-index GAME=cyberpunk', file=sys.stderr)
            return 1
        print(f'OK : {args.output} correspond à {args.faq}.')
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
