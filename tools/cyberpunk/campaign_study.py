#!/usr/bin/env python3
"""The first study of the nine Cyberpunk TCG lists (cyberpunk E14/5.2): its campaigns, and the tables read from them.

    make cyberpunk-study-play       plays every campaign the study has not in the database yet, one short pass at a time
    make cyberpunk-study-replay     plays one stored campaign per list again and compares it to the byte
    make cyberpunk-study-tables     rewrites `document/study/tables.md` from the stored syntheses

    make cyberpunk-values-study-play, -replay       the same two for the study of the values (cyberpunk E16/5.2), nine
                                                    campaigns of its own; PHP writes its tables, which read curves

Host Python, standard library only, like `tools/docs/`. It counts nothing the engine did not count: it adds the rows of
the stored syntheses (`document/engine/synthesis.md`) over the campaign seeds. No threshold: every row is written with
its sample.
"""

from __future__ import annotations

import argparse
import base64
import hashlib
import json
import pathlib
import subprocess
import sys
import time
from collections import defaultdict
from dataclasses import dataclass, field

ROOT = pathlib.Path(__file__).resolve().parents[2]
STUDY = ROOT / 'src/Plugin/CyberpunkTCG/document/study'
CAMPAIGNS = STUDY / 'campaigns'
TABLES = STUDY / 'tables.md'
SEEDS = (11, 12, 13, 14, 15)
# Raulnet stopped the campaigns before this list had its other four: one campaign, said as such wherever it is read.
SHORT = {'yyr_river': (11,)}
VALUES_CAMPAIGNS = STUDY / 'values' / 'campaigns'
POSITIONS = (('first', 'premier'), ('second', 'second'))
PASS_LIMIT = 15.0
FEW = 10


@dataclass(frozen=True)
class Plan:
    """The campaigns of one study: a directory with one configuration per list, the campaign seeds played, and the
    scenario they are stored under, when it has one."""

    directory: pathlib.Path
    seeds: tuple[int, ...]
    short: dict[str, tuple[int, ...]] = field(default_factory=dict)
    scenario: str | None = None

    def seeds_of(self, deck: str) -> tuple[int, ...]:
        return self.short.get(deck, self.seeds)

    def configurations(self) -> dict[str, dict]:
        return {path.stem: json.loads(path.read_text()) for path in sorted(self.directory.glob('*.json'))}


FIRST_STUDY = Plan(CAMPAIGNS, SEEDS, SHORT)
# One seed, played once: the volume Raulnet agreed to (cyberpunk E16/5.2).
VALUES_STUDY = Plan(VALUES_CAMPAIGNS, (11,), scenario='nine-lists-values')


def sql(query: str) -> list[str]:
    done = subprocess.run(
        ['docker', 'compose', 'exec', '-T', 'database', 'psql', '-U', 'black_wall_tcg', '-d', 'black_wall_tcg',
         '-At', '-F', '\t', '-v', 'ON_ERROR_STOP=1', '-c', query],
        cwd=ROOT, check=True, capture_output=True, text=True,
    )
    return [line for line in done.stdout.split('\n') if line]


def seeds_of(deck: str) -> tuple[int, ...]:
    return FIRST_STUDY.seeds_of(deck)


def stored(plan: Plan, in_scenario: bool = False) -> dict[tuple[str, int], int]:
    """The finished campaigns of the study: (list, seed) -> id, the oldest when one was played twice.

    `in_scenario`: only those stored under the scenario of the study. The others hold the same games, and no pool."""
    wanted = plan.configurations()
    found: dict[tuple[str, int], int] = {}
    for line in sql(
        "SELECT c.id, c.seed, replace(encode(convert_to(c.configuration::text, 'UTF8'), 'base64'), E'\\n', '') "
        "FROM simulation_campaigns c JOIN game g ON g.id = c.game_id "
        "WHERE g.slug = 'cyberpunk_tcg' AND c.status = 'finished' "
        + (f"AND c.scenario = '{plan.scenario}' " if in_scenario and plan.scenario else '') + 'ORDER BY c.id'
    ):
        identifier, seed, encoded = line.split('\t')
        configuration = json.loads(base64.b64decode(encoded))
        deck = configuration['deck']
        if int(seed) in plan.seeds_of(deck) and wanted.get(deck) == configuration:
            found.setdefault((deck, int(seed)), int(identifier))
    return found


def one_pass(label: str, arguments: list[str], pause: float, rank: str | None) -> None:
    """One launch, its duration, then the pause: twelve threads heat the machine to 100 °C in twenty seconds.

    `rank`: which pass of how many, under `-v`; the command then writes on this terminal, its progress bar included."""
    start = time.monotonic()
    console = ['php', 'php', 'bin/console', 'cyberpunk:campaign:launch', *arguments]
    if rank is None:
        done = subprocess.run(
            ['docker', 'compose', 'exec', '-T', *console], cwd=ROOT, capture_output=True, text=True,
        )
    else:
        print(f'Campagne {rank} : {label}', flush=True)
        terminal = [] if sys.stdout.isatty() and sys.stdin.isatty() else ['-T']
        done = subprocess.run(['docker', 'compose', 'exec', *terminal, *console, '-v'], cwd=ROOT)
    lasted = time.monotonic() - start
    print(f'{label} : sortie {done.returncode}, {lasted:.1f} s', flush=True)
    if done.returncode != 0:
        sys.exit((done.stdout or '') + (done.stderr or '') or done.returncode)
    if lasted > PASS_LIMIT:
        sys.exit(f'Une passe a duré plus de {PASS_LIMIT:.0f} s : arrêt, la machine doit refroidir.')
    time.sleep(pause)


def play(plan: Plan, pause: float, limit: int | None, only: int | None, verbose: bool) -> None:
    known = stored(plan, in_scenario=True)
    named = [f'--scenario={plan.scenario}'] if plan.scenario else []
    missing = [
        (deck, seed) for deck in plan.configurations() for seed in plan.seeds_of(deck)
        if (deck, seed) not in known and only in (None, seed)
    ]
    for rank, (deck, seed) in enumerate(missing[:limit], 1):
        file = (plan.directory / f'{deck}.json').relative_to(ROOT)
        one_pass(f'{deck}, graine {seed}', [str(file), f'--seed={seed}', *named], pause,
                 f'{rank} sur {len(missing[:limit])}' if verbose else None)


def replay(plan: Plan, pause: float, limit: int | None, verbose: bool) -> None:
    known = stored(plan)
    chosen = [
        (deck, plan.seeds_of(deck)[rank % len(plan.seeds_of(deck))])
        for rank, deck in enumerate(plan.configurations())
    ]
    for rank, (deck, seed) in enumerate(chosen[:limit], 1):
        if (deck, seed) not in known:
            sys.exit(f'{deck}, graine {seed} : pas en base, la cible `-play` de son étude d\'abord.')
        one_pass(f'{deck}, graine {seed}, rejouée', [f'--replay={known[deck, seed]}'], pause,
                 f'{rank} sur {len(chosen[:limit])}' if verbose else None)


# ---- the tables ----


def signed(value: float, digits: int = 0) -> str:
    text = f'{abs(value):.{digits}f}'.replace('.', ',')
    return text if 0 == float(f'{value:.{digits}f}') else ('+' if value > 0 else '−') + text


def percent(wins: int, games: int) -> str:
    return '—' if 0 == games else f'{100 * wins / games:.1f}'.replace('.', ',') + ' %'


def points(value: int, sample: int) -> str:
    return '—' if 0 == sample else signed(100 * value / sample, 1)


def table(head: list[str], rows: list[list[str]], left: int = 1) -> str:
    rule = ['---'] * left + ['---:'] * (len(head) - left)
    return '\n'.join('| ' + ' | '.join(row) + ' |' for row in (head, rule, *rows))


class Study:
    """The syntheses of the study, by list then by seed, and what the tables ask of them."""

    def __init__(self) -> None:
        self.configurations = FIRST_STUDY.configurations()
        self.decks = list(self.configurations)
        self.ids = stored(FIRST_STUDY)
        missing = [f'{deck}/{seed}' for deck in self.decks for seed in seeds_of(deck) if (deck, seed) not in self.ids]
        if missing:
            sys.exit('Campagnes absentes de la base : ' + ', '.join(missing))
        self.fingerprints: dict[tuple[str, int], str] = {}
        self.syntheses: dict[tuple[str, int], dict] = {}
        for key, identifier in self.ids.items():
            encoded = ''.join(sql(
                "SELECT replace(encode(convert_to(synthesis::text, 'UTF8'), 'base64'), E'\\n', '') "
                f'FROM simulation_campaigns WHERE id = {identifier}'
            ))
            text = base64.b64decode(encoded)
            self.fingerprints[key] = hashlib.sha256(text).hexdigest()
            self.syntheses[key] = json.loads(text)
        self.signatures = [row['signature'] for row in self.syntheses[self.decks[0], SEEDS[0]]['opponents']]
        self.lists = {
            row['signature']: row['lists'] for row in self.syntheses[self.decks[0], SEEDS[0]]['opponents']
        }

    def opponents(self, deck: str, seed: int, signature: str | None = None) -> list[dict]:
        return [
            row for row in self.syntheses[deck, seed]['opponents'] if signature is None or signature == row['signature']
        ]

    def rate(self, deck: str, position: str, signature: str | None, seeds: tuple[int, ...] = ()) -> tuple[int, int]:
        rows = [row[position] for seed in seeds or seeds_of(deck) for row in self.opponents(deck, seed, signature)]
        return sum(row['wins'] for row in rows), sum(row['games'] for row in rows)

    def draws(self) -> int:
        return sum(
            row[position]['draws'] for key in self.syntheses for row in self.opponents(*key) for position, _ in POSITIONS
        )

    def kept_both(self, deck: str, position: str, signature: str | None) -> tuple[int, int]:
        wins = games = 0
        for seed in seeds_of(deck):
            for row in self.opponents(deck, seed, signature):
                for result in row['variants']['results']:
                    variant = result['variant']
                    if 'keep' == variant['deckHand'] == variant['opponentHand'] and position == variant['position']:
                        wins += result['wins']
                        games += result['games']
        return wins, games

    def starting(self, deck: str, signature: str | None, seeds: tuple[int, ...] = ()) -> tuple[int, int, int]:
        """The same start played first then second: won first only, won second only, the starts compared."""
        first = second = pairs = 0
        for seed in seeds or seeds_of(deck):
            for row in self.opponents(deck, seed, signature):
                for gap in row['variants']['gaps']:
                    one, two = gap['from'], gap['to']
                    if (one['deckHand'], one['opponentHand']) != (two['deckHand'], two['opponentHand']):
                        continue
                    if ('first', 'second') != (one['position'], two['position']):
                        raise ValueError('a gap that does not go from first to second')
                    first += gap['fromOnly']
                    second += gap['toOnly']
                    pairs += gap['pairs']
        return first, second, pairs

    def changing(self, deck: str, position: str, seed: int, signature: str | None = None) -> tuple[int, int, int]:
        """Every hand of one seed: kept and won, changed and won, the games of each."""
        rows = [
            shape for row in self.opponents(deck, seed, signature) for shape in row[position]['openingHand']['shapes']
        ]
        return (
            sum(row['kept']['wins'] for row in rows),
            sum(row['mulliganed']['wins'] for row in rows),
            sum(row['kept']['games'] for row in rows),
        )

    def hands(self, deck: str, grain: str) -> dict[str, dict[str, dict[int, dict[str, list[int]]]]]:
        """name -> position -> seed -> fate -> [wins, games], every opponent together."""
        found: dict = defaultdict(lambda: defaultdict(lambda: defaultdict(lambda: defaultdict(lambda: [0, 0]))))
        for seed in seeds_of(deck):
            for row in self.opponents(deck, seed):
                for position, _ in POSITIONS:
                    for line in row[position]['openingHand'][grain]:
                        name = (
                            f"{line['units']} · {line['gears']} · {line['programs']}" if 'shapes' == grain
                            else line['card'] if 'presence' == grain else ' + '.join(line['hand'])
                        )
                        for fate in ('kept', 'mulliganed', 'received'):
                            found[name][position][seed][fate][0] += line[fate]['wins']
                            found[name][position][seed][fate][1] += line[fate]['games']
        return found

    def per_hand(self, deck: str) -> int:
        """The games one hand gives at one position: the lists, times the two cases of the opponent's hand."""
        return len(self.configurations[deck]['opponents']['lists']) * 2


class Line:
    """One shape, or one card, of one list, over the seeds."""

    def __init__(self, name: str, positions: dict, per_hand: int, seeds: tuple[int, ...]) -> None:
        self.name = name
        self.seeds = seeds
        self.positions = positions
        self.dealt = self.total('first', 'kept')[1] // per_hand
        self.received = self.total('first', 'received')[1] // per_hand

    def total(self, position: str, fate: str) -> tuple[int, int]:
        rows = [self.positions[position][seed][fate] for seed in self.seeds]
        return sum(row[0] for row in rows), sum(row[1] for row in rows)

    def played(self, position: str) -> tuple[int, int]:
        kept, received = self.total(position, 'kept'), self.total(position, 'received')
        return kept[0] + received[0], kept[1] + received[1]

    def gap(self, position: str) -> tuple[int, int]:
        kept, changed = self.total(position, 'kept'), self.total(position, 'mulliganed')
        return changed[0] - kept[0], kept[1]

    def signs(self, position: str) -> tuple[int, int, int]:
        """The campaigns where changing won more, where keeping did, and those that dealt the hand."""
        gaps = [
            self.positions[position][seed]['mulliganed'][0] - self.positions[position][seed]['kept'][0]
            for seed in self.seeds if self.positions[position][seed]['kept'][1]
        ]
        return sum(gap > 0 for gap in gaps), sum(gap < 0 for gap in gaps), len(gaps)

    def everywhere(self, side: int) -> bool:
        """The same side, 0 for changing and 1 for keeping, in five campaigns out of five and at both positions."""
        return all(len(SEEDS) == self.signs(position)[side] for position, _ in POSITIONS)


def lines(study: Study, deck: str, grain: str) -> list[Line]:
    per_hand = study.per_hand(deck)
    made = [Line(name, positions, per_hand, seeds_of(deck)) for name, positions in study.hands(deck, grain).items()]
    return sorted(made, key=lambda line: (-line.dealt, line.name))


def matrix(study: Study, cell) -> str:
    head = ['Deck étudié', 'Campagnes', *(f'`{signature}`' for signature in study.signatures), 'Les neuf listes']
    return table(head, [
        [f'`{deck}`', str(len(seeds_of(deck))), *(cell(deck, signature) for signature in (*study.signatures, None))] for deck in study.decks
    ])


def spread(values: list[float]) -> str:
    return f'{signed(min(values), 1)} à {signed(max(values), 1)}'


def dealt(line: Line) -> str:
    """The hands behind a line, marked when they are very few: a mark, never a filter."""
    return f'{line.dealt} †' if line.dealt <= FEW else str(line.dealt)


def hand_table(made: list[Line], title: str) -> str:
    head = [title, 'Mains', 'Reçues']
    for _, name in POSITIONS:
        head += [f'{name.capitalize()}, jouée', 'gardée', 'changée', 'Écart', 'Campagnes']
    rows = []
    for line in made:
        row = [line.name if 'Forme' == title else f'`{line.name}`', dealt(line), str(line.received)]
        for position, _ in POSITIONS:
            gap, sample = line.gap(position)
            more, less, seen = line.signs(position)
            row += [
                percent(*line.played(position)), percent(*line.total(position, 'kept')),
                percent(*line.total(position, 'mulliganed')), points(gap, sample), f'{more}+ {less}− / {seen}',
            ]
        rows.append(row)
    return table(head, rows)


def by_position(study: Study, position: str) -> str:
    return matrix(study, lambda deck, signature: percent(*study.rate(deck, position, signature)))


def section_seeds(study: Study) -> str:
    rows = []
    for deck in study.decks:
        row = [f'`{deck}`']
        for position, _ in POSITIONS:
            row += [
                percent(*study.rate(deck, position, None, (seed,))) if seed in seeds_of(deck) else '—' for seed in SEEDS
            ]
        rows.append(row)
    return table(['Deck étudié', *(f'{name}, {seed}' for _, name in POSITIONS for seed in SEEDS)], rows)


def section_widest(study: Study) -> str:
    """How far one cell of the matrices moves from one seed to another."""
    rows = []
    for deck in study.decks:
        if deck in SHORT:
            continue
        row = [f'`{deck}`']
        for position, _ in POSITIONS:
            moved = []
            for signature in study.signatures:
                rates = [100 * wins / games for wins, games in (
                    study.rate(deck, position, signature, (seed,)) for seed in SEEDS
                )]
                moved.append((max(rates) - min(rates), signature, min(rates), max(rates)))
            width, signature, low, high = max(moved)
            row += [f'`{signature}`', f'{low:.1f} à {high:.1f} %'.replace('.', ','), f'{width:.1f}'.replace('.', ',')]
        rows.append(row)
    return table(['Deck étudié', *(['Premier : contre', 'Taux', 'Écart', 'Second : contre', 'Taux', 'Écart'])], rows)


def section_starting(study: Study) -> str:
    def cell(deck: str, signature: str | None) -> str:
        first, second, pairs = study.starting(deck, signature)
        by_seed = []
        for seed in seeds_of(deck):
            one, two, sample = study.starting(deck, signature, (seed,))
            by_seed.append(100 * (one - two) / sample)
        total = points(first - second, pairs)
        return total if deck in SHORT else f'{total} ({spread(by_seed)})'

    return matrix(study, cell)


def section_starting_counts(study: Study) -> str:
    rows = []
    for deck in study.decks:
        for signature in study.signatures:
            first, second, pairs = study.starting(deck, signature)
            rows.append([
                f'`{deck}`', f'`{signature}`', str(pairs), str(first), str(second), points(first - second, pairs),
            ])
    return table(['Deck étudié', 'Contre', 'Départs', 'Gagnés premier seul', 'Gagnés second seul', 'Écart'], rows, 2)


def section_changing(study: Study) -> str:
    rows = []
    for deck in study.decks:
        for position, name in POSITIONS:
            made = [study.changing(deck, position, seed) for seed in seeds_of(deck)]
            kept, changed, games = (sum(column) for column in zip(*made))
            rows.append([
                f'`{deck}`', name, str(games), percent(kept, games), percent(changed, games),
                points(changed - kept, games), *(points(two - one, sample) for one, two, sample in made), *['—'] * (len(SEEDS) - len(made)),
            ])
    head = ['Deck étudié', 'Position', 'Parties', 'Gardée', 'Changée', 'Écart', *(f'graine {seed}' for seed in SEEDS)]
    return table(head, rows, 2)


def section_exact(study: Study) -> str:
    rows = []
    for deck in study.decks:
        made = lines(study, deck, 'hands')
        seen = [line for line in made if line.dealt]
        rows.append([
            f'`{deck}`', str(sum(line.dealt for line in seen)), str(len(seen)),
            str(sum(1 == line.dealt for line in seen)), str(max(line.dealt for line in seen)),
        ])
    return table(['Deck étudié', 'Mains distribuées', 'Différentes', 'Vues une fois', 'La plus vue'], rows)


def section_everywhere(study: Study, grain: str, side: int) -> str:
    rows = []
    for deck in study.decks:
        for line in lines(study, deck, grain):
            if not line.everywhere(side):
                continue
            row = [f'`{deck}`', line.name if 'shapes' == grain else f'`{line.name}`', dealt(line)]
            for position, _ in POSITIONS:
                gap, sample = line.gap(position)
                row += [
                    str(sample), percent(*line.total(position, 'kept')), percent(*line.total(position, 'mulliganed')),
                    points(gap, sample),
                ]
            rows.append(row)
    head = ['Deck étudié', 'Forme' if 'shapes' == grain else 'Carte', 'Mains']
    for _, name in POSITIONS:
        head += [f'{name.capitalize()} : parties', 'gardée', 'changée', 'Écart']
    return table(head, rows, 2) if rows else 'Aucune.'


def section_best(study: Study) -> str:
    """The three shapes that win most once played, both positions together, among those every campaign dealt."""
    rows = []
    for deck in study.decks:
        ranked = []
        for line in lines(study, deck, 'shapes'):
            if any(0 == line.positions['first'][seed]['kept'][1] for seed in seeds_of(deck)):
                continue
            wins, games = (sum(pair) for pair in zip(*(line.played(position) for position, _ in POSITIONS)))
            ranked.append((wins / games, line, wins, games))
        ranked.sort(key=lambda entry: -entry[0])
        for rank, (_, line, wins, games) in enumerate(ranked[:3], 1):
            rows.append([
                f'`{deck}`', str(rank), line.name, dealt(line), str(line.received), str(games),
                percent(wins, games), *(percent(*line.played(position)) for position, _ in POSITIONS),
            ])
    return table(
        ['Deck étudié', 'Rang', 'Forme', 'Mains', 'Reçues', 'Parties', 'Victoires', 'Premier', 'Second'], rows,
    )


def section_both_sides(study: Study) -> str:
    """One pair seen from its two decks: A first against B, and B second against A, are the same situation."""
    def rate(signature: str, position: str, against: str) -> float:
        pairs = [study.rate(deck, position, against) for deck in study.lists[signature]]
        return sum(100 * wins / games for wins, games in pairs) / len(pairs)

    rows = [
        [f'`{one}`', *(
            signed(rate(one, 'first', two) - (100 - rate(two, 'second', one)), 1) for two in study.signatures
        )] for one in study.signatures
    ]
    return table(['Premier', *(f'`{signature}` second' for signature in study.signatures)], rows)


def section_campaigns(study: Study) -> str:
    return table(['Campagne', 'Graine', 'Parties', 'Empreinte SHA-256 de la synthèse'], [
        [f'`{deck}`', str(seed), str(study.syntheses[deck, seed]['games']), f'`{study.fingerprints[deck, seed]}`']
        for deck in study.decks for seed in seeds_of(deck)
    ])


def tables(study: Study) -> str:
    sample = study.rate(study.decks[0], 'first', study.signatures[0])[1]
    widths = ', '.join(f'`{signature}` {len(names)}' for signature, names in study.lists.items())
    hands = sum(study.configurations[study.decks[0]]['seeds'] for _ in SEEDS)
    per_hand = study.per_hand(study.decks[0])
    short = ', '.join(f'`{deck}`' for deck in SHORT)
    fifth = f'**{short} n\'a qu\'une campagne sur cinq** : ses échantillons sont le cinquième de ceux annoncés.'
    kept_sample = study.kept_both(study.decks[0], 'first', study.signatures[0])[1]
    parts = [
        '# La première étude des neuf listes — les tables',
        '<!-- Généré par `make cyberpunk-study-tables` depuis les campagnes en base ; ne pas éditer à la main. -->',
        'Ce que disent ces tables, et ce qu\'elles ne disent pas : [l\'étude](README.md). Tout se lit du deck étudié, '
        f'sur les graines de campagne {", ".join(map(str, SEEDS))} additionnées, `baseline` des deux côtés. '
        f'Parties : {sum(row["games"] for row in study.syntheses.values())} ; égalités : {study.draws()}.',
        f'**Listes derrière chaque signature** : {widths}. Un échantillon donné « par liste » se multiplie par ce nombre, '
        'et par neuf dans la dernière colonne.',
        fifth,
        '<a id="victoires"></a>\n## Le taux de victoire, les huit variantes ensemble',
        f'Échantillon : **{sample} parties par liste** adverse et par position.',
        '### Premier', by_position(study, 'first'),
        '### Second', by_position(study, 'second'),
        '<a id="gardees"></a>\n## Le taux de victoire, les deux mains gardées',
        'Les seules variantes où aucun siège ne change sa main. '
        f'Échantillon : **{kept_sample} parties par liste** adverse et par position.',
        '### Premier', matrix(study, lambda deck, name: percent(*study.kept_both(deck, 'first', name))),
        '### Second', matrix(study, lambda deck, name: percent(*study.kept_both(deck, 'second', name))),
        '<a id="commencer"></a>\n## La valeur de commencer',
        'Le même départ joué premier, puis second : (gagnés premier seul − gagnés second seul) ÷ départs comparés, en points. '
        f'Entre parenthèses, la plus basse et la plus haute des {len(SEEDS)} graines de campagne. '
        f'Échantillon : **{sample} départs comparés par liste** adverse ({hands} graines × 4 cas de mulligan).',
        section_starting(study),
        '### Les comptes', section_starting_counts(study),
        '<a id="graines"></a>\n## Ce que la graine de campagne fait bouger',
        f'Contre les neuf listes, les huit variantes : {sample * 9 // len(SEEDS)} parties par case.',
        section_seeds(study),
        'La case des tables par adversaire qui bouge le plus, de la graine la plus basse à la plus haute : '
        f'{sample // len(SEEDS)} parties par liste et par graine.',
        section_widest(study),
        '### La même paire vue de ses deux decks',
        'Le taux de la ligne jouant premier, moins ce que les campagnes de la colonne, jouant second, lui laissent. Sans hasard ce serait '
        'zéro partout : les deux nombres décrivent la même situation, sur d\'autres mains. En points.',
        section_both_sides(study),
        '<a id="changer"></a>\n## Garder ou changer, toutes mains',
        'L\'écart est changée moins gardée, en points ; les dernières colonnes le donnent graine par graine, sur un '
        'cinquième des parties.',
        section_changing(study),
        f'**†** marque partout ci-dessous une ligne qui repose sur très peu de mains, {FEW} ou moins : elle est écrite et ne dit '
        'presque rien. La marque n\'écarte aucune ligne.',
        '<a id="gagnent"></a>\n## Les trois formes de main qui gagnent le plus',
        'Une forme est Units · Gears · Programs. **Mains** : les mains distribuées de cette forme ; **Reçues** : celles arrivées par le '
        'mulligan. Le taux est celui des mains jouées, gardées et reçues ensemble. Seules les formes distribuées par '
        'chaque campagne du deck sont classées ; les autres sont dans les tables par deck.',
        section_best(study),
        '<a id="mieux-changer"></a>\n## Ce qui gagne plus une fois changé, dans les cinq campagnes et aux deux positions',
        'Un critère de signe, sans taille ni seuil : l\'écart est positif dans chaque campagne, premier et second. '
        f'{short}, avec une seule campagne, n\'y entre pas.',
        '### Formes', section_everywhere(study, 'shapes', 0),
        '### Cartes présentes', section_everywhere(study, 'presence', 0),
        '<a id="mieux-garder"></a>\n## Ce qui gagne plus gardé, dans les cinq campagnes et aux deux positions',
        '### Formes', section_everywhere(study, 'shapes', 1),
        '### Cartes présentes', section_everywhere(study, 'presence', 1),
        '<a id="exactes"></a>\n## Les mains exactes', section_exact(study),
        '<a id="par-deck"></a>\n## Toutes les formes et toutes les cartes, deck par deck',
        f'Une main distribuée donne {per_hand} parties gardées et {per_hand} changées à chaque position (neuf listes × deux mains '
        f'adverses) : l\'échantillon de « gardée » et de « changée » est Mains × {per_hand}, celui de « jouée » '
        f'(Mains + Reçues) × {per_hand}. **Campagnes** : celles où changer a gagné plus (+), moins (−), sur celles qui ont '
        'distribué la main.',
    ]
    for deck in study.decks:
        parts += [
            f'### `{deck}`', hand_table(lines(study, deck, 'shapes'), 'Forme'),
            hand_table(lines(study, deck, 'presence'), 'Carte présente'),
        ]
    parts += [
        '<a id="empreintes"></a>\n## Les campagnes et leur empreinte',
        'L\'empreinte est celle du texte stocké dans `simulation_campaigns.synthesis`.',
        section_campaigns(study),
    ]
    return '\n\n'.join(parts) + '\n'


def main() -> None:
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    parser.add_argument('action', choices=('play', 'replay', 'tables'))
    parser.add_argument('--pause', type=float, default=60.0, help='seconds between two passes')
    parser.add_argument('--limit', type=int, help='at most this many passes')
    parser.add_argument('--seed', type=int, help='play: only the campaigns of this seed')
    parser.add_argument('--check', action='store_true', help='tables: write nothing, fail when the tracked file differs')
    parser.add_argument('--values', action='store_true', help='play, replay: the study of the values')
    parser.add_argument('-v', '--verbose', action='store_true',
                        help='play, replay: which campaign of how many, and its progress bar')
    asked = parser.parse_args()
    if asked.values and 'tables' == asked.action:
        parser.error('the tables of the values are written by `cyberpunk:values:study`')
    plan = VALUES_STUDY if asked.values else FIRST_STUDY
    if 'play' == asked.action:
        play(plan, asked.pause, asked.limit, asked.seed, asked.verbose)
        return
    if 'replay' == asked.action:
        replay(plan, asked.pause, asked.limit, asked.verbose)
        return
    made = tables(Study())
    if not asked.check:
        TABLES.write_text(made)
    elif made != TABLES.read_text():
        sys.exit(f'{TABLES.relative_to(ROOT)} ne correspond pas aux campagnes en base.')


if __name__ == '__main__':
    main()
