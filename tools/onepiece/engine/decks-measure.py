#!/usr/bin/env python3
"""What the One Piece decks in place ask of an engine, card by card (one-piece E5/0.1).

    python3 tools/onepiece/engine/decks-measure.py            # the measured block, in Markdown, on stdout
    python3 tools/onepiece/engine/decks-measure.py --write    # rewrite that block inside document/engine/decks.md
    python3 tools/onepiece/engine/decks-measure.py --check    # non-zero when decks.md is not what the inputs give

It reads, and only reads: the deck lists of `Resources/Decks/` (both forms of its CLAUDE.md), the tracked corpus
`Cards/cards.normalized.json`, the compiled artefacts `Resources/Knowledge/CardAst/*.json` (ignored by git:
`make onepiece-ast-generate` first) and the tracked ledger `resources/ast-coverage/one_piece.cards.json`. No database,
no network, no clock, no other plugin: the same inputs give the same bytes.

The measured block lives between two markers of `decks.md`; the prose around it is written by hand and never touched.
"""

import argparse
import glob
import json
import os
import re
import sys
from collections import Counter

ROOT = os.path.normpath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', '..'))
PLUGIN = os.path.join(ROOT, 'src', 'Plugin', 'OnePieceCardGame')
DECKS = os.path.join(PLUGIN, 'Resources', 'Decks')
CORPUS = os.path.join(PLUGIN, 'Cards', 'cards.normalized.json')
ARTEFACTS = os.path.join(PLUGIN, 'Resources', 'Knowledge', 'CardAst')
LEDGER = os.path.join(ROOT, 'resources', 'ast-coverage', 'one_piece.cards.json')
DOCUMENT = os.path.join(PLUGIN, 'document', 'engine', 'decks.md')
START = '<!-- decks-measure:start — généré par tools/onepiece/engine/decks-measure.py, ne pas éditer -->'
END = '<!-- decks-measure:end -->'
DONE = ('treated', 'no_text')
NUMBER = re.compile(r'^[A-Z0-9]+-\d+$')
LINE = re.compile(r'^\s*(\d+)\s*[xX ]\s*([A-Z0-9]+-\d+)\b')


# ---------------------------------------------------------------------------------------------------------- inputs

def read_list(path):
    """A deck list in either form of Resources/Decks/CLAUDE.md: {number: copies}, leader included, and its name."""
    text = open(path, encoding='utf-8').read()
    copies = Counter()
    if text.lstrip().startswith('['):
        items = json.loads(text)
        for number in items[1:]:
            if not NUMBER.match(number):
                raise ValueError('%s : %r n\'est pas un numéro' % (path, number))
            copies[number] += 1
        return items[0], copies
    name = None
    for line in text.splitlines():
        if line.strip().startswith('//') or not line.strip():
            continue
        if name is None and line.startswith('#'):
            name = line.lstrip('#').strip()
            continue
        match = LINE.match(line)
        if match is None:
            raise ValueError('%s : ligne illisible %r' % (path, line))
        copies[match.group(2)] += int(match.group(1))
    return name, copies


def load():
    corpus = {card['number']: card for card in json.load(open(CORPUS, encoding='utf-8'))['cards']}
    ledger = {row['number']: row for row in json.load(open(LEDGER, encoding='utf-8'))['cards']}
    decks = []
    for path in sorted(glob.glob(os.path.join(DECKS, '*.txt'))):
        stem = os.path.splitext(os.path.basename(path))[0]
        name, copies = read_list(path)
        decks.append({'slug': stem, 'name': name, 'copies': copies, 'demo': stem.startswith('demonstration-')})
    numbers = sorted({n for deck in decks for n in deck['copies']})
    artefacts = {}
    for number in numbers:
        path = os.path.join(ARTEFACTS, number + '.json')
        if not os.path.exists(path):
            raise SystemExit('Artefact absent : %s — lancer make onepiece-ast-generate d\'abord.' % number)
        artefacts[number] = json.load(open(path, encoding='utf-8'))
    return corpus, ledger, decks, artefacts


# ------------------------------------------------------------------------------------------------------- summaries

def esc(text):
    return str(text).replace('|', '\\|').replace('\n', ' ')


def has_unparsed(node):
    if isinstance(node, dict):
        if node.get('_unparsed') or node.get('resolved') is False:
            return True
        return any(has_unparsed(v) for k, v in node.items() if k != 'source')
    if isinstance(node, list):
        return any(has_unparsed(v) for v in node)
    return False


def value_text(value):
    if value is None:
        return '∅'
    if isinstance(value, dict):
        if 'reference' in value:
            return ('{%s}' if value['reference'] == 'type' else '[%s]') % value['text']
        if 'any' in value:
            return ' or '.join(value_text(v) for v in value['any'])
        if 'counted' in value:
            text = 'count(%s)' % selector(value['counted'])
            if value.get('divisor'):
                text += '/%s' % value['divisor']
            if value.get('multiplier'):
                text += '×%s' % value['multiplier']
            return text
        if 'verb' in value:
            return 'past:%s%s' % (value['verb'], ('/' + value['duration']) if value.get('duration') else '')
        for key in ('state', 'keyword', 'color', 'attribute'):
            if key in value:
                return str(value[key])
        if 'of' in value:
            return '%s of %s' % (value.get('characteristic', 'value'), selector(value['of']))
        return json.dumps(value, ensure_ascii=False, sort_keys=True)
    return str(value)


COMPARATORS = {'or_less': '≤', 'or_more': '≥', 'equal': '=', None: '='}


def filter_text(item):
    if 'any' in item:
        return '(' + ' or '.join(filter_text(f) for f in item['any']) + ')'
    name = item.get('filter')
    neg = '¬' if item.get('negated') else ''
    if name == 'other_than' and item.get('value') is None:
        return neg + 'other_than(∅)'
    if name in ('cost', 'power', 'base_power', 'base_cost', 'counter') and item.get('value') is not None:
        return '%s%s%s%s' % (neg, name, COMPARATORS.get(item.get('comparator'), item.get('comparator')),
                             value_text(item['value']))
    return '%s%s=%s' % (neg, name, value_text(item.get('value')))


def quantity_text(quantity):
    if quantity is None:
        return ''
    kind, value = quantity.get('quantity'), quantity.get('value')
    value = value_text(value) if isinstance(value, dict) else value
    if kind == 'up_to_n':
        return 'up to %s' % value
    if kind == 'all':
        return 'all' + (' (implicit)' if quantity.get('implicit') else '')
    if kind == 'exactly_n':
        if quantity.get('comparator'):
            return '%s %s' % (value, quantity['comparator'].replace('_', ' '))
        return '%s' % ('?' if value is None else value)
    return '%s %s' % (kind, '' if value is None else value)


def selector(sel):
    if sel is None:
        return '∅'
    if 'window' in sel and 'of' in sel:
        return 'effect[%s] of %s' % (sel['window'], selector(sel['of']))
    parts = [quantity_text(sel.get('quantity')), sel.get('owner') or '', '|'.join(sel.get('categories') or [])]
    text = ' '.join(p for p in parts if p)
    if sel.get('filters'):
        text += ' [' + ', '.join(filter_text(f) for f in sel['filters']) + ']'
    if sel.get('zone'):
        text += ' @' + zone_text(sel['zone'])
    if sel.get('refersTo'):
        text += ' →' + sel['refersTo']
    if sel.get('_unparsed'):
        text += ' ⚠«%s»' % ' '.join(u['text'] for u in sel['_unparsed'])
    return text or '∅'


def zone_text(zone):
    text = '%s/%s' % (zone.get('zone'), zone.get('owner'))
    if zone.get('position'):
        text += '/' + zone['position']
    if zone.get('order'):
        text += '/' + zone['order']
    return text


def condition_text(cond):
    if cond is None:
        return ''
    if 'operands' in cond:
        return (' %s ' % cond['operator']).join('(%s)' % condition_text(c) for c in cond['operands'])
    obj = cond.get('object')
    if isinstance(obj, dict) and 'filter' in obj:
        obj_text = filter_text(obj)
    elif isinstance(obj, dict) and 'any' in obj:
        obj_text = filter_text(obj)
    else:
        obj_text = selector(obj) if obj is not None else ''
    words = [selector(cond.get('subject')), ('not ' if cond.get('negated') else '') + (cond.get('predicate') or ''),
             cond.get('verb') or '', obj_text]
    text = ' '.join(w for w in words if w)
    for key in ('from', 'to'):
        if cond.get(key):
            text += ' %s %s' % (key, zone_text(cond[key]))
    if cond.get('cause'):
        text += ' by ' + cause_text(cond['cause'])
    if cond.get('duration'):
        text += ' /' + cond['duration']
    if cond.get('_unparsed'):
        text += ' ⚠«%s»' % ' '.join(u['text'] for u in cond['_unparsed'])
    return text


def cause_text(cause):
    text = cause.get('cause', '')
    if cause.get('owner'):
        text += ':' + cause['owner']
    if cause.get('author'):
        text += ':' + selector(cause['author'])
    return text


def head(ins):
    verb, predicate = ins.get('verb'), ins.get('predicate')
    if ins.get('choices') and verb is None and predicate is None:
        return 'alternative'
    if predicate in ('can', 'cannot', 'would') or (predicate and verb):
        return '%s %s' % (predicate, verb or ('(state %s)' % ins.get('state') if ins.get('state') else '∅'))
    return verb or predicate or '∅'


def instruction_text(ins):
    words = []
    if ins.get('link'):
        words.append(ins['link'])
    if ins.get('condition'):
        words.append('if{%s}' % condition_text(ins['condition']))
    if ins.get('optional'):
        words.append('may')
    if ins.get('also'):
        words.append('also')
    if ins.get('actor'):
        words.append('actor{%s}' % selector(ins['actor']))
    words.append('**%s**' % head(ins))
    if ins.get('target'):
        words.append(selector(ins['target']))
    if ins.get('recipient'):
        words.append('to{%s}' % selector(ins['recipient']))
    for key in ('from', 'to'):
        if ins.get(key):
            words.append('%s %s' % (key, zone_text(ins[key])))
    if ins.get('zone'):
        words.append('zone ' + zone_text(ins['zone']))
    if ins.get('modifier'):
        mod = ins['modifier']
        words.append('%s %s%s' % (mod.get('modifier'), value_text(mod.get('value')),
                                  ' additional' if mod.get('additional') else ''))
    if ins.get('grants'):
        words.append('grants ' + ','.join(g['keyword'] for g in ins['grants']))
    if ins.get('state') and ins.get('verb'):
        words.append('as ' + ins['state'])
    if ins.get('cause'):
        words.append('by ' + cause_text(ins['cause']))
    if ins.get('duration'):
        words.append('/' + ins['duration'])
    if ins.get('phase'):
        words.append('phase ' + json.dumps(ins['phase'], ensure_ascii=False, sort_keys=True))
    if ins.get('choices'):
        words.append('choices{ ' + ' ‖ '.join('; '.join(instruction_text(i) for i in option)
                                              for option in ins['choices']) + ' }')
    if ins.get('_unparsed'):
        words.append('⚠«%s»' % ' '.join(u['text'] for u in ins['_unparsed']))
    return ' '.join(words)


def cost_text(cost):
    if not cost:
        return ''
    parts = []
    for action in cost.get('actions', []):
        if 'keyword' in action:
            parts.append('%s %s' % (action['keyword'], action.get('value', '')))
        else:
            parts.append(instruction_text(action['instruction']))
    return ('may: ' if cost.get('optional') else '') + ' ; '.join(parts)


def window_text(window):
    if 'keyword' in window:
        return window['keyword']
    text = window.get('window', '?')
    if window.get('event'):
        text += '{%s}' % condition_text(window['event'])
    if window.get('phase'):
        text += '{%s}' % json.dumps(window['phase'], ensure_ascii=False, sort_keys=True)
    return text


def restriction_text(item):
    return item['keyword'] + ('×%s' % item['value'] if item.get('value') is not None else '')


# -------------------------------------------------------------------------------------------- what an effect needs

def instructions_of(effect):
    """Every instruction of an effect, options of a choice and the replaced event included, depth first."""
    stack = list(effect.get('instructions') or [])
    out = []
    while stack:
        ins = stack.pop(0)
        out.append(ins)
        for option in ins.get('choices') or []:
            stack.extend(option)
    return out


def capabilities(effect, section):
    """The capabilities an engine needs to execute this effect — the hypothesis of decks.md#executable."""
    caps = set()
    if section == 'trigger':
        caps.add('mot-clef:trigger')
    for keyword in effect.get('effectKeywords') or []:
        caps.add('mot-clef:' + keyword['keyword'])
    for window in effect.get('windows') or []:
        if 'keyword' in window:
            caps.add('fenêtre:' + window['keyword'])
        else:
            event = window.get('event') or {}
            caps.add('fenêtre:%s:%s' % (window.get('window'), event.get('verb') or event.get('predicate') or '?'))
    category = effect.get('category')
    if category == 'permanent' and effect.get('instructions'):
        caps.add('effet permanent')
    if category == 'replacement':
        caps.add('remplacement:' + head(effect.get('replaces') or {}))
    for item in effect.get('restrictions') or []:
        caps.add('restriction:' + item['keyword'])
    for action in (effect.get('cost') or {}).get('actions', []):
        caps.add('coût:' + (action['keyword'] if 'keyword' in action else head(action['instruction'])))
    if effect.get('condition'):
        caps.add('condition')
    if effect.get('duration'):
        caps.add('durée:' + effect['duration'])
    for ins in instructions_of(effect):
        caps.add('verbe:' + head(ins))
        if ins.get('condition'):
            caps.add('condition')
        if ins.get('modifier'):
            caps.add('modificateur:' + ins['modifier']['modifier'])
        for grant in ins.get('grants') or []:
            caps.add('mot-clef:' + grant['keyword'])
        if ins.get('duration'):
            caps.add('durée:' + ins['duration'])
    return caps


def effects(artefact):
    for section in ('text', 'trigger'):
        for effect in artefact[section]:
            yield section, effect


# ---------------------------------------------------------------------------------------------------- the model

class Model:
    def __init__(self, corpus, ledger, decks, artefacts):
        self.corpus, self.ledger, self.decks, self.artefacts = corpus, ledger, decks, artefacts
        self.real = [d for d in decks if not d['demo']]
        self.demo = [d for d in decks if d['demo']]
        self.real_numbers = sorted({n for d in self.real for n in d['copies']})
        self.demo_numbers = sorted({n for d in self.demo for n in d['copies']})
        self.all_numbers = sorted(set(self.real_numbers) | set(self.demo_numbers))

    def weight(self, number, demo=False):
        return sum(d['copies'].get(number, 0) for d in (self.demo if demo else self.real))

    def where(self, number):
        return ', '.join('%s ×%d' % (d['slug'], d['copies'][number]) for d in self.decks if number in d['copies'])

    def state(self, number):
        return self.ledger[number]['state']

    def is_leader(self, number):
        return self.corpus[number]['category'] == 'leader'

    def effect_complete(self, effect):
        return effect.get('resolved', True) and not has_unparsed(effect)


# ---------------------------------------------------------------------------------------------------- sections

def fmt(value):
    return '—' if value is None else str(value)


def section_decks(model):
    out = ['## 1. Les decks', '', '<a id="decks"></a>', '']
    out.append('| liste | forme | nom | Leader | Vie | couleurs | cartes du deck | distincts (Leader compris) |')
    out.append('|---|---|---|---|---|---|---|---|')
    for deck in model.decks:
        leaders = [n for n in deck['copies'] if model.is_leader(n)]
        leader = leaders[0] if len(leaders) == 1 else '%d Leaders' % len(leaders)
        card = model.corpus[leaders[0]] if len(leaders) == 1 else None
        main = sum(c for n, c in deck['copies'].items() if not model.is_leader(n))
        out.append('| `%s` | %s | %s | `%s` %s | %s | %s | %d | %d |' % (
            deck['slug'], 'lignes (démonstration)' if deck['demo'] else 'JSON', esc(deck['name']), leader,
            esc(card['english']['name']) if card else '', fmt(card['life']) if card else '—',
            ', '.join(card['colors']) if card else '—', main, len(deck['copies'])))
    out += ['', '### Cartes du deck par catégorie, Leader exclu', '']
    categories = sorted({model.corpus[n]['category'] for n in model.all_numbers if not model.is_leader(n)})
    out.append('| liste | ' + ' | '.join(categories) + ' |')
    out.append('|---|' + '---|' * len(categories))
    for deck in model.decks:
        counts = Counter()
        for number, copies in deck['copies'].items():
            if not model.is_leader(number):
                counts[model.corpus[number]['category']] += copies
        out.append('| `%s` | ' % deck['slug'] + ' | '.join(str(counts[c]) for c in categories) + ' |')
    out += ['', '### Courbe de coût, Leader exclu (exemplaires)', '']
    costs = sorted({model.corpus[n]['cost'] for n in model.all_numbers if not model.is_leader(n)},
                   key=lambda c: (c is None, c if c is not None else 0))
    out.append('| liste | ' + ' | '.join(fmt(c) for c in costs) + ' |')
    out.append('|---|' + '---|' * len(costs))
    for deck in model.decks:
        counts = Counter()
        for number, copies in deck['copies'].items():
            if not model.is_leader(number):
                counts[model.corpus[number]['cost']] += copies
        out.append('| `%s` | ' % deck['slug'] + ' | '.join(str(counts[c]) for c in costs) + ' |')
    missing = sorted(n for n in model.all_numbers if not model.is_leader(n) and model.corpus[n]['cost'] is None)
    out += ['', 'La colonne `—` compte les cartes **dont le corpus suivi ne porte pas de coût** : %s.' % (
        ', '.join('`%s` (%s)' % (n, model.corpus[n]['category']) for n in missing) or 'aucune'), '']
    return out


def section_cards(model):
    out = ['## 2. Les cartes, une par une', '', '<a id="cartes"></a>', '']
    real, demo = len(model.real_numbers), len(model.demo_numbers)
    leaders_real = sum(1 for n in model.real_numbers if model.is_leader(n))
    out.append('**%d numéros distincts dans les quatre listes réelles**, dont %d Leaders (un par deck) — %d sans '
               'eux ; **%d dans les deux listes de démonstration** (dont 2 Leaders) ; **%d en tout**, aucun commun '
               'aux deux groupes : %s.' % (real, leaders_real, real - leaders_real, demo, len(model.all_numbers),
                                           'vrai' if not set(model.real_numbers) & set(model.demo_numbers)
                                           else 'faux'))
    out += ['', 'Chaque nœud est résumé, jamais recopié : `up to 1 opponents character [cost≤3]` est un sélecteur, '
            '`→t0.i1.target` une anaphore, `if{…}` une condition, `⚠«…»` un texte que l\'artefact n\'a pas lu. '
            'L\'artefact entier reste la source.', '']
    for number in model.all_numbers:
        card = model.corpus[number]
        artefact = model.artefacts[number]
        out.append('### `%s` — %s' % (number, esc(card['english']['name'])))
        out.append('')
        keywords = ', '.join(k['id'] for k in card.get('keywords') or []) or '—'
        out.append('%s · coût %s · puissance %s · Contre %s · attribut %s · couleurs %s · mots-clefs imprimés %s · '
                   'registre **%s** · %s' % (
                       card['category'], fmt(card['cost']), fmt(card['power']), fmt(card['counter']),
                       ', '.join(card['attributes']) or '—', ', '.join(card['colors']), keywords,
                       model.state(number), model.where(number)))
        out.append('')
        rows = list(effects(artefact))
        if not rows:
            out += ['Aucun effet imprimé.', '']
            continue
        out.append('| id | section | catégorie | fenêtres | restrictions | mots-clefs | coût | condition | '
                   'instructions | lu |')
        out.append('|---|---|---|---|---|---|---|---|---|---|')
        for section, effect in rows:
            instructions = ' ; '.join(instruction_text(i) for i in effect.get('instructions') or [])
            if effect.get('replaces'):
                instructions = 'remplace{%s} → %s' % (instruction_text(effect['replaces']), instructions)
            if effect.get('duration'):
                instructions += ' /' + effect['duration']
            out.append('| %s | %s | %s | %s | %s | %s | %s | %s | %s | %s |' % (
                effect['id'], section, fmt(effect.get('category')),
                esc(', '.join(window_text(w) for w in effect.get('windows') or [])),
                esc(', '.join(restriction_text(r) for r in effect.get('restrictions') or [])),
                esc(', '.join(k['keyword'] for k in effect.get('effectKeywords') or [])),
                esc(cost_text(effect.get('cost'))), esc(condition_text(effect.get('condition'))),
                esc(instructions), 'oui' if model.effect_complete(effect) else '**non**'))
        out.append('')
    return out


def count_rows(model, numbers_by_column, extractor):
    """One Counter per column; a column is (numbers, weighted?, demo?)."""
    columns = []
    for numbers, weighted, demo in numbers_by_column:
        counter = Counter()
        for number in numbers:
            factor = model.weight(number, demo) if weighted else 1
            for key in extractor(model.artefacts[number]):
                counter[key] += factor
        columns.append(counter)
    return columns


def render_counts(title, anchor, columns, note=None):
    keys = sorted(set().union(*columns), key=lambda k: (-columns[1][k], -columns[0][k], -columns[2][k], k))
    out = ['### %s' % title, '', '<a id="%s"></a>' % anchor, '']
    if note:
        out += [note, '']
    out.append('| | 4 decks, cartes distinctes | 4 decks, pondéré par les exemplaires | démonstrations, distinctes |')
    out.append('|---|---|---|---|')
    for key in keys:
        out.append('| `%s` | %d | %d | %d |' % (esc(key), columns[0][key], columns[1][key], columns[2][key]))
    out.append('')
    return out


def ext_category(art):
    return [fmt(e.get('category')) for _, e in effects(art)]


def ext_windows(art):
    out = []
    for section, effect in effects(art):
        if section == 'trigger':
            out.append('[Trigger] (10.1.5)')
        for window in effect.get('windows') or []:
            out.append(window['keyword'] if 'keyword' in window else '%s:%s' % (
                window.get('window'), (window.get('event') or {}).get('verb')
                or (window.get('event') or {}).get('predicate')))
        if not effect.get('windows') and section == 'text':
            out.append('(aucune — %s)' % fmt(effect.get('category')))
    return out


def ext_keywords(art):
    out = []
    for _, effect in effects(art):
        out += ['imprimé seul : ' + k['keyword'] for k in effect.get('effectKeywords') or []]
        for ins in instructions_of(effect):
            out += ['donné (gains) : ' + g['keyword'] for g in ins.get('grants') or []]
    return out


def ext_restrictions(art):
    return [r['keyword'] for _, e in effects(art) for r in e.get('restrictions') or []]


def ext_costs(art):
    out = []
    for _, effect in effects(art):
        cost = effect.get('cost')
        if not cost:
            continue
        for action in cost.get('actions', []):
            if 'keyword' in action:
                out.append(action['keyword'])
            else:
                ins = action['instruction']
                target = ins.get('target') or {}
                what = 'this' if target.get('owner') == 'this' else '|'.join(target.get('categories') or [])
                origin = (ins.get('from') or {}).get('zone') or ''
                out.append('%s %s%s' % (head(ins), what, (' from ' + origin) if origin else ''))
        out.append('— dont « You may » (optional)' if cost.get('optional') else '— sans « You may »')
    return out


def ext_verbs(art):
    return [head(i) for _, e in effects(art) for i in instructions_of(e)]


def ext_durations(art):
    out = []
    for _, effect in effects(art):
        if effect.get('duration'):
            out.append(effect['duration'] + ' (effet entier)')
        for ins in instructions_of(effect):
            if ins.get('duration'):
                out.append(ins['duration'])
            elif ins.get('verb') in ('give_modifier',) or ins.get('predicate') in ('gains', 'cannot'):
                out.append('(aucune) sur %s, effet %s' % (head(ins), fmt(effect.get('category'))))
    return out


OWNER_SIDE = {'your': 'ses propres cartes', 'this': 'cette carte', 'opponents': 'celles de l\'adversaire',
              'their': 'celles de l\'adversaire', 'owners': 'du propriétaire', 'definite': 'déterminé (anaphore)',
              'indefinite': 'des deux côtés (indéfini)', 'demonstrative': 'démonstratif'}


def ext_targets(art):
    out = []
    for _, effect in effects(art):
        for ins in instructions_of(effect):
            for role in ('target', 'actor', 'recipient'):
                sel = ins.get(role)
                if not sel or 'categories' not in sel:
                    continue
                cats = sel.get('categories') or []
                if 'self_player' in cats or 'opponent_player' in cats:
                    side = 'un joueur'
                elif sel.get('refersTo'):
                    side = 'une anaphore (refersTo)'
                elif sel.get('owner') is None:
                    side = 'sans propriétaire (au choix des deux côtés)'
                else:
                    side = OWNER_SIDE.get(sel['owner'], sel['owner'])
                quantity = (sel.get('quantity') or {}).get('quantity') or 'sans quantité'
                if quantity == 'up_to_n':
                    quantity = 'jusqu\'à n'
                out.append('%s · %s · %s' % (role, side, quantity))
    return out


def section_counts(model):
    real, demo = model.real_numbers, model.demo_numbers
    columns = [(real, False, False), (real, True, False), (demo, False, True)]
    out = ['## 3. Les comptes', '', '<a id="comptes"></a>', '',
           'Un compte est un nombre d\'**occurrences** (d\'effets, de fenêtres, d\'instructions) sur les cartes '
           'distinctes, puis le même multiplié par les exemplaires que les quatre listes réelles jouent ; les '
           'démonstrations sont à part. Les options d\'un `choose` et d\'une alternative sont comptées comme des '
           'instructions ; l\'événement qu\'un remplacement remplace ne l\'est pas (il est compté sous '
           '« remplacement » au [§ 5](#executable)).', '']
    out += render_counts('Effets par catégorie', 'par-categorie', count_rows(model, columns, ext_category))
    out += render_counts('Par fenêtre', 'par-fenetre', count_rows(model, columns, ext_windows),
                         'Un effet à deux fenêtres (`[On Play]/[On K.O.]`) compte une fois par fenêtre.')
    out += render_counts('Par mot-clef d\'effet', 'par-mot-clef', count_rows(model, columns, ext_keywords))
    out += render_counts('Par restriction', 'par-restriction', count_rows(model, columns, ext_restrictions))
    out += render_counts('Par forme de coût', 'par-cout', count_rows(model, columns, ext_costs),
                         'Une ligne par action de coût, plus une ligne par coût qui dit s\'il est imprimé « You may ».')
    out += render_counts('Par verbe, avec ou sans prédicat', 'par-verbe', count_rows(model, columns, ext_verbs),
                         '`cannot attack`, `would ko` : le prédicat puis le verbe ; `gains` : un prédicat seul ; '
                         '`is negate` : le passif « are negated » ; `alternative` : une instruction faite de deux '
                         'options.')
    out += render_counts('Par durée', 'par-duree', count_rows(model, columns, ext_durations),
                         '« (aucune) » compte les `gains`, `cannot` et `give_modifier` qui n\'en portent pas.')
    out += render_counts('Par genre de cible', 'par-cible', count_rows(model, columns, ext_targets),
                         'Le rôle (`target` subit, `actor` accomplit, `recipient` reçoit), le côté (le '
                         'propriétaire du sélecteur) et la quantité (`up_to_n` = « jusqu\'à n »).')
    return out


def section_remainders(model):
    out = ['## 4. Les cartes à reste, par poids', '', '<a id="restes"></a>', '',
           'Les cartes dont l\'état au registre n\'est ni `treated` ni `no_text`, rangées par exemplaires joués '
           'dans les quatre listes réelles, puis par numéro. **C\'est la liste de travail de la session qui termine '
           'l\'AST.** Le texte est celui que le registre nomme (`kind` : `fragment` = un `_unparsed`, `cause` = un '
           'nœud non résolu qui porte son diagnostic).', '']
    for title, numbers, demo in (('Les quatre listes réelles', model.real_numbers, False),
                                 ('Les deux listes de démonstration', model.demo_numbers, True)):
        rows = [n for n in numbers if model.state(n) not in DONE]
        rows.sort(key=lambda n: (-model.weight(n, demo), n))
        total = sum(model.weight(n, demo) for n in numbers)
        weight = sum(model.weight(n, demo) for n in rows)
        out += ['### %s — %d cartes sur %d, %d exemplaires sur %d, Leader compris' % (
            title, len(rows), len(numbers), weight, total), '']
        out.append('| poids | numéro | nom | decks | état | nœud | genre | texte non lu | famille |')
        out.append('|---|---|---|---|---|---|---|---|---|')
        for number in rows:
            for i, rest in enumerate(model.ledger[number]['remainders']):
                families = rest['families'] if isinstance(rest['families'], str) else ', '.join(rest['families'])
                lead = ('%d | `%s` | %s | %s | %s' % (
                    model.weight(number, demo), number, esc(model.corpus[number]['english']['name']),
                    esc(model.where(number)), model.state(number))) if i == 0 else ' | | | | '
                out.append('| %s | `%s` | %s | %s | %s |' % (
                    lead, rest['node'], rest['kind'], esc(rest['text']), esc(families)))
        out.append('')
    return out


def learning_curve(model):
    """Greedy: at each step, add the missing capabilities of the card(s) that unlock the most copies per capability."""
    numbers = model.real_numbers
    needs, blocked = {}, set()
    for number in numbers:
        caps = set()
        for section, effect in effects(model.artefacts[number]):
            caps |= capabilities(effect, section)
        needs[number] = caps
        if model.state(number) not in DONE:
            blocked.add(number)
    learned, steps = set(), []

    def executable():
        return sorted(n for n in numbers if n not in blocked and needs[n] <= learned)

    steps.append(((), executable()))
    while True:
        candidates = {}
        for number in numbers:
            if number in blocked or needs[number] <= learned:
                continue
            missing = tuple(sorted(needs[number] - learned))
            candidates.setdefault(missing, None)
        if not candidates:
            break
        best = None
        for missing in candidates:
            trial = learned | set(missing)
            gained = [n for n in numbers if n not in blocked and needs[n] <= trial and not needs[n] <= learned]
            gain = sum(model.weight(n) for n in gained)
            key = (-gain / len(missing), len(missing), missing)
            if best is None or key < best[0]:
                best = (key, missing)
        learned |= set(best[1])
        steps.append((best[1], executable()))
    return steps, needs, blocked


def section_curve(model):
    steps, needs, blocked = learning_curve(model)
    numbers = model.real_numbers
    total_cards = len(numbers)
    total_copies = sum(model.weight(n) for n in numbers)
    out = ['## 5. L\'ordre d\'apprentissage proposé', '', '<a id="executable"></a>', '',
           '**L\'hypothèse.** Un effet est *exécutable* quand l\'artefact l\'a lu en entier (aucun nœud '
           '`resolved: false`, aucun `_unparsed`) et que le moteur sait chacune des **capacités** qu\'il nomme : '
           'sa fenêtre (`fenêtre:on_play`, `fenêtre:when:ko`), son mot-clef d\'effet imprimé seul ou donné '
           '(`mot-clef:blocker`, `mot-clef:trigger` pour la section `[Trigger]`), chaque action de son coût '
           '(`coût:don_minus_x`, `coût:trash`), chaque restriction (`restriction:once_per_turn`), le fait d\'avoir '
           'une condition (`condition`, une seule capacité : évaluer une condition), chaque verbe ou prédicat avec '
           'le prédicat qui le modalise (`verbe:draw`, `verbe:cannot attack`), chaque modificateur, chaque durée, '
           'l\'application continue d\'un effet permanent (`effet permanent`) et l\'événement remplacé '
           '(`remplacement:would ko`). Une **carte** est exécutable quand tous ses effets le sont ; une carte sans '
           'texte l\'est d\'emblée. Le socle de la vague 2 (jouer une carte, donner des DON!!, combattre, le '
           'symbole Contre, qui est une caractéristique et non un effet) est supposé acquis. Une carte à reste au '
           'registre n\'est **jamais** exécutable, quoi que le moteur apprenne : elle attend l\'AST.', '',
           '**Le calcul.** Glouton et déterministe : à chaque pas, parmi les cartes pas encore exécutables, on '
           'prend l\'ensemble des capacités qui manque à l\'une d\'elles, et on garde celui qui débloque le plus '
           'd\'exemplaires (des quatre listes réelles) **par capacité ajoutée** ; à égalité, le plus petit, puis '
           'l\'ordre alphabétique. Ce n\'est pas un optimum, c\'est un ordre qui se rejoue.', '',
           '| pas | capacités ajoutées | capacités sues | cartes exécutables (/%d) | exemplaires (/%d, Leaders compris) |' % (
               total_cards, total_copies),
           '|---|---|---|---|---|']
    known = 0
    for i, (added, done) in enumerate(steps):
        known += len(added)
        out.append('| %d | %s | %d | %d | %d |' % (
            i, ', '.join('`%s`' % a for a in added) or '(le socle)', known, len(done),
            sum(model.weight(n) for n in done)))
    final = steps[-1][1]
    never = sorted(blocked)
    out += ['', 'Au dernier pas, **%d cartes sur %d** (%d exemplaires sur %d) ont tous leurs effets exécutables ; '
            'les %d autres sont les cartes à reste du [§ 4](#restes), qu\'aucune capacité du moteur ne débloque.'
            % (len(final), total_cards, sum(model.weight(n) for n in final), total_copies, len(never)), '']
    out += ['### Ce que chaque carte demande', '',
            'Les capacités de chaque carte des quatre listes, et le pas à partir duquel elle est exécutable.', '',
            '| numéro | exemplaires | pas | capacités |', '|---|---|---|---|']
    first = {}
    for i, (_, done) in enumerate(steps):
        for number in done:
            first.setdefault(number, i)
    for number in sorted(numbers, key=lambda n: (first.get(n, 10 ** 6), -model.weight(n), n)):
        out.append('| `%s` | %d | %s | %s |' % (
            number, model.weight(number), first.get(number, 'jamais (reste AST)'),
            esc(', '.join('`%s`' % c for c in sorted(needs[number])) or '—')))
    out.append('')
    counter = Counter()
    for number in numbers:
        for cap in needs[number]:
            counter[cap] += model.weight(number)
    out += ['### Le poids de chaque capacité', '',
            'Exemplaires des quatre listes dont une carte au moins demande la capacité (cartes à reste comprises).',
            '', '| capacité | exemplaires | cartes |', '|---|---|---|']
    for cap, weight in sorted(counter.items(), key=lambda kv: (-kv[1], kv[0])):
        cards = sum(1 for n in numbers if cap in needs[n])
        out.append('| `%s` | %d | %d |' % (esc(cap), weight, cards))
    out.append('')
    return out


def render(model):
    out = [START, '']
    out += section_decks(model)
    out += section_cards(model)
    out += section_counts(model)
    out += section_remainders(model)
    out += section_curve(model)
    out.append(END)
    return '\n'.join(out) + '\n'


def main():
    parser = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    parser.add_argument('--write', action='store_true')
    parser.add_argument('--check', action='store_true')
    args = parser.parse_args()
    block = render(Model(*load()))
    if not args.write and not args.check:
        sys.stdout.write(block)
        return 0
    document = open(DOCUMENT, encoding='utf-8').read()
    start, end = document.find(START), document.find(END)
    if start < 0 or end < 0:
        raise SystemExit('%s : marqueurs absents.' % DOCUMENT)
    rewritten = document[:start] + block.rstrip('\n') + document[end + len(END):]
    if args.check:
        if rewritten != document:
            print('decks.md n\'est pas ce que les entrées donnent : python3 tools/onepiece/engine/decks-measure.py '
                  '--write, puis git diff.')
            return 1
        print('decks.md est ce que les entrées donnent.')
        return 0
    open(DOCUMENT, 'w', encoding='utf-8').write(rewritten)
    return 0


if __name__ == '__main__':
    sys.exit(main())
