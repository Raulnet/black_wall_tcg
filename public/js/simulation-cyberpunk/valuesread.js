/*
 * LES VALUES D'UNE CAMPAGNE, lues de ce que leur API sert (`document/engine/campaign.md#api-values`), sans DOM
 * (`tests/js/unit/simulation-cyberpunk-values.test.js`).
 *
 * <a id="rien-ne-se-calcule"></a>
 * **Aucun nombre n'est calculé ici** : chaque moyenne, écart, marge, pourcentage et référence est celui de la réponse.
 * Seules les places du dessin se calculent. Un `percent: null` est un TROU, jamais un zéro ; un petit échantillon se
 * montre avec son nombre de parties ; aucun nom de comportement n'est donné à une courbe.
 */

import { number } from '../simulation/read.js';
import { POSITIONS, variantLabel } from './read.js';

/** Les niveaux de l'API, un à la fois. */
export const LEVELS = {
    all: 'All matches',
    byOpponent: 'By opponent signature',
    byPosition: 'By position',
    byVariant: 'By variant',
};

/**
 * Ce que chaque value mesure et ce que vaut 100 %, en anglais : l'API sert `unit` dans la langue de `values.json`.
 * `unit` est ici celle du relevé brut.
 */
const VALUES = {
    value_resource: {
        title: 'Resources', unit: '€$', measures: 'The €$ the player could pay during the turn.',
        whole: 'what the rules give by that turn',
    },
    value_card: {
        title: 'Cards received', unit: 'cards',
        measures: 'Every card that reached the hand since the start, opening hand included.',
        whole: 'what the rules give by that turn',
    },
    value_power: {
        title: 'Power', unit: 'Power',
        measures: 'The Power of the Units nothing prevented from attacking during the turn, whether they attacked or not.',
        whole: 'the mean of the pool, at the same turn and position',
    },
    value_gig: {
        title: 'Gigs', unit: 'Gigs', measures: 'The Gigs held at the end of the turn.',
        whole: 'what the rules give by that turn, with no Gig stolen',
    },
    value_gig_share: {
        title: 'Share of the Gigs', unit: 'Gigs', measures: 'The Gigs held, out of those both players hold.',
        whole: 'every Gig in play: an even split is 50%',
    },
    value_gig_victory: {
        title: 'Distance to victory', unit: 'Gigs', measures: 'The Gigs held, out of those that win the game.',
        whole: 'the Gigs that win the game',
    },
};

const READINGS = {
    eddies: { title: '€$ that could be paid', unit: '€$' },
    cardsReceived: { title: 'Cards received', unit: 'cards' },
    handSize: { title: 'Hand size', unit: 'cards' },
    attackPower: { title: 'Power that could attack', unit: 'Power' },
    gigs: { title: 'Gigs held', unit: 'Gigs' },
    gigsInPlay: { title: 'Gigs in play, both players', unit: 'Gigs' },
};

/** Une value que cet écran ne connaît pas garde son identifiant et l'unité servie. */
export function valueName({ value, unit }) {
    return VALUES[value] ?? { title: value, unit, measures: '', whole: 'its reference' };
}

export function readingName(reading) {
    return READINGS[reading] ?? { title: reading, unit: '' };
}

/** Les vues d'un niveau : `[{key, label, games, deck, opponent}]`, une seule pour `all`. */
export function views({ levels }, level) {
    if (level === 'all') {
        return [{ ...levels.all, key: 'all', label: LEVELS.all }];
    }
    const named = {
        byOpponent: ({ signature }) => [signature, `Against ${signature}`],
        byPosition: ({ position }) => [position, POSITIONS[position]],
        byVariant: ({ variant }) => [
            [variant.deckHand, variant.opponentHand, variant.first].join('/'), variantLabel(variant),
        ],
    }[level];

    return levels[level].map((view) => {
        const [key, label] = named(view);

        return { ...view, key, label };
    });
}

/**
 * Les courbes d'une vue, en quatre groupes, chaque siège étant une série. `seats` : `[{label, seat}]`, où `seat` est un
 * siège de la réponse, ou `null` quand sa campagne n'a pas cette vue.
 */
export function curves(seats, references) {
    const series = (find) => seats.map(({ label, seat }) => ({ label, points: seat === null ? [] : find(seat) ?? [] }));
    const known = seats.map(({ seat }) => seat).filter((seat) => seat !== null);
    const names = (list, key) => [...new Set(known.flatMap((seat) => seat[list].map((row) => row[key])))];
    const value = (id) => {
        const served = known.flatMap((seat) => seat.values).find((curve) => curve.value === id);

        return {
            id,
            ...valueName(served),
            aggregated: served.aggregated,
            reference: references.find((reference) => reference.value === id) ?? null,
            series: series((seat) => seat.values.find((curve) => curve.value === id)?.points),
        };
    };
    const reading = (moment) => (id) => ({
        id, ...readingName(id), reference: null,
        series: series((seat) => seat[moment].find((row) => row.reading === id)?.points),
    });
    const values = names('values', 'value').map(value);

    return {
        aggregated: series((seat) => seat.aggregated),
        named: values.filter((curve) => curve.aggregated),
        detail: values.filter((curve) => !curve.aggregated),
        ownTurnEnd: names('ownTurnEnd', 'reading').map(reading('ownTurnEnd')),
        rivalTurnEnd: names('rivalTurnEnd', 'reading').map(reading('rivalTurnEnd')),
    };
}

/** Une série a-t-elle au moins un point dans cette mesure ? */
export function hasAny(series, measure) {
    return series.some(({ points }) => points.some((point) => (point[measure] ?? null) !== null));
}

/** Tous les tours de ces séries : le même axe pour toutes les courbes d'une vue. */
export function turnsOf(series) {
    const turns = series.flatMap(({ points }) => points.map(({ turn }) => turn));

    return turns.length === 0 ? [] : Array.from(
        { length: Math.max(...turns) - Math.min(...turns) + 1 },
        (_, rank) => Math.min(...turns) + rank,
    );
}

export const counted = (count, one, many = `${one}s`) => `${number(count)} ${count === 1 ? one : many}`;

/**
 * Le scénario d'une campagne et le pool dont la moyenne vaut 100 % de la Power (`document/values/README.md#scenario`),
 * en toutes lettres. `missing` : il n'y a pas de pool, et le texte dit pourquoi.
 */
export function poolText(pool, scenario, named = (list) => list) {
    const of = scenario.name === null ? 'This campaign is its own scenario' : `Scenario “${scenario.name}”`;
    const decks = scenario.decks.map(named);
    const left = [
        pool.withoutValues === 0 ? '' : ` ${counted(pool.withoutValues, 'other campaign')} of the scenario counted no values.`,
        scenario.withoutSynthesis === 0 ? ''
            : ` ${counted(scenario.withoutSynthesis, 'other campaign')} of the scenario ${scenario.withoutSynthesis === 1 ? 'has' : 'have'} no result yet, or failed.`,
    ].join('');
    if (pool.members === 0) {
        const why = pool.sharedSignatures.length > 0
            ? `several opponents share the signature ${pool.sharedSignatures.join(', ')}, and a campaign adds their readings `
                + 'together: none of them has a Power of its own'
            : 'no deck but this one has a Power to be compared with';

        return {
            missing: true,
            text: `${of}. It has no pool: ${why}. The Power has no percentage and is shown as read, and the aggregated curve, `
                + `which needs it, is absent.${left}`,
        };
    }
    const measured = pool.kind === 'studied_decks'
        ? `its pool is the studied decks of ${counted(pool.campaigns, 'campaign')}, this one included: ${decks.join(', ')}. Each campaign weighs`
        : `its pool is ${decks[0]} and ${counted(decks.length - 1, 'opponent')}, ${decks.slice(1).join(', ')}, as they played `
            + `${pool.campaigns === 1 ? 'in this campaign' : `in its ${counted(pool.campaigns, 'campaign')}`}. Each deck weighs`;

    return { missing: false, text: `${of}: ${measured} the same, and their mean is 100% of the Power.${left}` };
}

/** Ce qui vaut 100 % à un tour, pour qui joue premier ou second ; `null` quand rien n'est servi. */
export function wholeAt(reference, position, turn) {
    return reference?.[position].find((row) => row.turn === turn) ?? null;
}

const written = { percent: 1, raw: 2 };

/** `116.0%`, `11.95` */
export function amount(value, measure) {
    const digits = written[measure];
    const text = value.toLocaleString('en', { minimumFractionDigits: digits, maximumFractionDigits: digits });

    return measure === 'percent' ? `${text}%` : text;
}

/** `116.0% ± 11.6 (22.2)` : la moyenne, sa marge, l'écart entre les parties ; `—` pour ce qui n'est pas servi. */
export function statistics(stat, measure) {
    if ((stat ?? null) === null) {
        return '—';
    }
    const plain = (value) => (value === null ? '—' : amount(value, measure).replace('%', ''));

    return `${amount(stat.mean, measure)} ± ${plain(stat.margin)} (${plain(stat.spread)})`;
}

/** Un tour, dit en toutes lettres pour toutes les séries. */
export function spoken(series, measure, turn) {
    return series.map(({ label, points }) => {
        const point = points.find((other) => other.turn === turn);
        if (point === undefined) {
            return `${label}: no game reached it`;
        }
        const games = `${number(point.games)} ${point.games === 1 ? 'game' : 'games'}`;
        const stat = point[measure] ?? null;
        if (stat === null) {
            return `${label}: no percentage, a reference is missing (${games})`;
        }
        const margin = stat.margin === null ? 'no margin' : `± ${amount(stat.margin, measure)}`;
        const spread = stat.spread === null ? 'no spread' : `spread ${amount(stat.spread, measure)}`;

        return `${label}: ${amount(stat.mean, measure)} ${margin}, ${spread}, ${games}`;
    });
}

/** Des graduations rondes de 0 jusqu'à couvrir `top`, cinq intervalles au plus. */
export function ticks(top) {
    if (top <= 0) {
        return [0, 1];
    }
    const rough = top / 5;
    const power = 10 ** Math.floor(Math.log10(rough));
    const step = [1, 2, 2.5, 5, 10].map((times) => times * power).find((size) => size >= rough);

    return Array.from({ length: Math.ceil(top / step - 1e-9) + 1 }, (_, rank) => Number((rank * step).toPrecision(6)));
}

/**
 * <a id="places"></a>
 * Où chaque chose se dessine, dans une boîte `{left, top, width, height}`. L'axe part de 0 et couvre toutes les
 * moyennes et `line` ; une marge le tire jusqu'à moitié plus haut que la plus grande moyenne, pas au-delà, sinon un point
 * de trois parties écraserait les autres : `beyond` dit alors que sa barre dépasse. `size` est la part de l'échantillon
 * dans le plus grand du dessin. Un trou coupe le trait en `lines`.
 */
export function places(series, measure, turns, box, line = null) {
    const stats = series.flatMap(({ points }) => points.map((point) => point[measure] ?? null)).filter(Boolean);
    const highest = Math.max(line ?? 0, ...stats.map(({ mean }) => mean));
    const marks = ticks(Math.min(1.5 * highest, Math.max(highest, ...stats.map(({ mean, margin }) => mean + margin))));
    const top = marks.at(-1);
    const step = box.width / turns.length;
    const x = (turn) => box.left + (turns.indexOf(turn) + 0.5) * step;
    const y = (value) => box.top + box.height * (1 - value / top);
    const most = Math.max(...series.flatMap(({ points }) => points.map(({ games }) => games)));
    const aside = Math.min(5, step / 8);

    return {
        step,
        line: line === null ? null : y(line),
        ticks: marks.map((value) => ({ value, y: y(value) })),
        turns: turns.map((turn) => ({ turn, x: x(turn) })),
        series: series.map(({ points }, rank) => {
            const lines = [];
            const drawn = [];
            let before = null;
            for (const point of points) {
                const stat = point[measure] ?? null;
                if (stat === null) {
                    before = null;
                    continue;
                }
                const at = { x: x(point.turn) + (rank - (series.length - 1) / 2) * 2 * aside, y: y(stat.mean) };
                drawn.push({
                    ...at,
                    turn: point.turn,
                    size: point.games / most,
                    margin: stat.margin === null ? null : {
                        high: y(Math.min(top, stat.mean + stat.margin)),
                        low: y(Math.max(0, stat.mean - stat.margin)),
                        beyond: stat.mean + stat.margin > top,
                    },
                });
                if (before === null || point.turn !== before + 1) {
                    lines.push([]);
                }
                lines.at(-1).push(at);
                before = point.turn;
            }

            return { points: drawn, lines };
        }),
    };
}
