/*
 * What KIND of value a served cell is, and how it is written (cyberpunk E5/5.6) — the one table KPI → kind of value,
 * pure, tested by `tests/js/unit/deckbuilder-cyberpunk-analysis.test.js`.
 *
 * A PROBABILITY is written as a percentage with one decimal (`0.901849` → `90.2%`), the served value staying readable
 * in the cell's title: a mise en forme of the value, never a new number. Only the values the payload designates as
 * probabilities are: a value under a `probability` or `dice_probability` key, whatever the KPI, and the tables of
 * probabilities by turn of the KPI named below. Everything else — `curve_top`, the expectation of Street Cred, the €$
 * of a turn, a count, a cost, a face-up share of `face_up_after_calls` — stays the number served.
 */

const PROBABILITY_KEYS = new Set(['probability', 'dice_probability']);

const under = (field) => (keys) => keys.includes(field);
const last = (...fields) => (keys) => fields.includes(String(keys[keys.length - 1]));
const first = (field) => (keys) => String(keys[0]) === field;
const either = (...tests) => (keys) => tests.some((test) => test(keys));

/**
 * The KPI whose probabilities are not under a `probability` key: each with the test its keys pass. A KPI absent here
 * has its probabilities under a `probability` key, or none.
 */
export const PROBABILITY_TABLES = Object.freeze({
    // Draw: having seen a card by a turn (« avoir vu »), the opening hand and the mulligan, by type.
    seen_by_turn: under('by_turn'),
    mulligan_gain: last('opening', 'with_mulligan', 'gain'),
    // Sell: a Sell Tag in the opening hand and by turn; a card sold on curve by turn.
    sell_supply: either(under('by_turn'), last('opening')),
    eddies_on_curve: under('by_turn'),
    // Playability: spending all the €$ of a turn — its `curve_top` is a cost, not a probability.
    playability: first('spend_all'),
    // Attack: an attacker ready by turn.
    attackers: first('by_seat'),
});

/** `probability` or `number`: the kind of the value at `keys` in the payload of KPI `kpi`. */
export function valueKind(kpi, keys) {
    if (keys.some((key) => PROBABILITY_KEYS.has(String(key)))) {
        return 'probability';
    }
    const table = PROBABILITY_TABLES[kpi];

    return table && table(keys.map(String)) ? 'probability' : 'number';
}

/** A probability as a percentage with one decimal; anything else is not touched. */
export function percentText(value) {
    return `${(value * 100).toFixed(1)}%`;
}

/** The text of a served value of KPI `kpi` at `keys`, and its exact served form when the text is not it. */
export function formatValue(kpi, keys, value, plain) {
    if (typeof value === 'number' && valueKind(kpi, keys) === 'probability') {
        return { text: percentText(value), exact: plain, kind: 'probability' };
    }

    return { text: plain, exact: null, kind: 'number' };
}
