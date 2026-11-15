/*
 * What the One Piece deck builder SHOWS, derived from what the API serves — pure functions, no DOM, no fetch.
 *
 * **The screen renders and sends; it decides nothing** (`.agent/plateau.md`, design spec §5.2). Every judgment
 * read here comes from the state (`DeckBuildState` 1.0, one-piece E2/3.5) or the catalogue page (E2/3.3):
 *
 *  - a step's maximum is the line's or entry's `limit` (`null` = no limit, written `∞`) — the screen does not know
 *    the rule of four, it reads a limit (spec §3);
 *  - a line is failing when the server says `failing`, flagged when it carries an `override` (spec §6);
 *  - the verdict, the checklist, the counter and the two counts are the server's, recopied;
 *  - every rule number shown is the one the checklist cites, never one written here; the format-legality row,
 *    which no rule grounds, shows `§20` as the deck page does (`templates/deck/show.html.twig`).
 *
 * What this module adds is wording and arrangement only, which is why it is the part unit-tested
 * (`tests/js/unit/deckbuilder-onepiece-view.test.js`) and the DOM placement is left to `render.js` and the e2e.
 */

import { categoryLabel, colourLabel, formatCount } from './labels.js';

/** The mention a check without a rule carries, as on the deck page (`check.rule ?? '§20'`). */
export const NO_RULE = '§20';

const MARKS = Object.freeze({ pass: '✓', fail: '✕', open: '!' });
const ROW_MODIFIERS = Object.freeze({ pass: '', fail: 'rb-legality__row--fail', open: 'rb-legality__row--warn' });
const VERDICT_MODIFIERS = Object.freeze({ legal: 'pass', not_legal: 'fail', to_check: 'open' });

/** The rule a checklist subject cites, or `null` when the state has no such row. */
export function ruleOf(state, subject) {
    const check = checkOf(state, subject);

    return check ? check.rule : null;
}

export function checkOf(state, subject) {
    return (state.checklist || []).find((check) => check.subject === subject) || null;
}

/** The deck's lines by card number (the main section; the Leader is `state.leader`). */
export function linesByNumber(state) {
    const lines = new Map();
    (state.groups || []).forEach((group) => group.lines.forEach((line) => lines.set(line.number, line)));

    return lines;
}

/**
 * The step `− n / max +`. `limit: null` reads `∞` and never closes; at the limit the `+` closes and its title
 * cites the rule of the copies check; above it (two printings summed, spec §6) the number reads as over.
 */
export function quotaView(quantity, limit, { writable = true, copiesRule = null } = {}) {
    const bounded = limit !== null && limit !== undefined;
    const full = bounded && quantity >= limit;

    return {
        quantity,
        max: bounded ? String(limit) : '∞',
        full,
        over: bounded && quantity > limit,
        canAdd: writable && !full,
        canRemove: writable && quantity > 0,
        addTitle: full ? copiesTitle(limit, copiesRule) : null,
    };
}

function copiesTitle(limit, rule) {
    const text = `${limit} ${limit === 1 ? 'copy' : 'copies'} per card number`;

    return rule ? `${text} — rule ${rule}` : text;
}

/** One line of the deck panel. */
export function lineView(line, state, { writable = true } = {}) {
    return {
        number: line.number,
        name: line.name,
        cost: line.cost === null ? '—' : String(line.cost),
        counter: counterValue(line.counter),
        image: line.image,
        quota: quotaView(line.quantity, line.limit, { writable, copiesRule: ruleOf(state, 'copiesByNumber') }),
        failing: line.failing === true,
        flagged: line.override !== null && line.override !== undefined,
        printed: line.override ? line.override.printed : null,
        overrideRule: line.override ? line.override.rule : null,
        printings: line.printings > 1 ? `${line.printings} printings` : null,
    };
}

/** `1000` → `+1000`; a card without counter → `—` (spec §4). */
export function counterValue(counter) {
    return counter === null || counter === undefined ? '—' : `+${counter}`;
}

/** The groups in the order the server serves them (`OnePieceCardCategory`), each with its rule. */
export function groupsView(state, options = {}) {
    const rule = ruleOf(state, 'deckCategories');

    return (state.groups || []).map((group) => ({
        category: group.category,
        label: group.label,
        count: group.count,
        rule,
        lines: group.lines.map((line) => lineView(line, state, options)),
    }));
}

/** The Leader slot: the card when set, the empty step with its rule otherwise (spec §2). */
export function leaderView(state) {
    const colourRule = ruleOf(state, 'deckColours');
    const leader = state.leader;
    if (!leader) {
        return { empty: true, rule: colourRule };
    }

    return {
        empty: false,
        rule: colourRule,
        number: leader.number,
        name: leader.name,
        colours: coloursView(leader.colors),
        life: leader.life,
        power: leader.power,
        image: leader.image,
        printed: leader.override ? leader.override.printed : null,
        overrideRule: leader.override ? leader.override.rule : null,
    };
}

/** `[{value: 'rouge', label: 'Rouge'}]` → `[{value: 'rouge', label: 'Red'}]`. */
export function coloursView(colours) {
    return (colours || []).map((colour) => ({ value: colour.value, label: colourLabel(colour.value) }));
}

/**
 * The counter: `47 / 50`, a gauge, and what is left to do in words — the server's `counter.label`. Without a
 * Leader it says the Leader step instead (`Leader 0 / 1`), read from the Leader check. The gauge is not coloured
 * by the state: the checklist judges (spec §4).
 */
export function counterView(state) {
    const counter = state.counter;
    const percent = counter.target > 0 ? Math.min(100, Math.round((counter.count / counter.target) * 100)) : 0;
    const don = checkOf(state, 'donDeckSize');
    const leader = checkOf(state, 'leaderCount');

    const todo = state.leader
        ? [counter.label, don ? `DON!! deck ${don.actual}` : null].filter(Boolean).join(' · ')
        : `Leader ${leader ? leader.actual : 0} / ${leader ? leader.expected : 1}`;

    return { count: counter.count, target: counter.target, todo, percent };
}

/** The verdict line, always visible: sign, the server's label, and what it rests on (spec §5.1). */
export function verdictView(state) {
    const verdict = state.verdict;
    const modifier = VERDICT_MODIFIERS[verdict.state];
    if (!modifier) {
        throw new Error(`Unknown verdict state: ${verdict.state}`);
    }

    const status = modifier === 'pass' ? null : modifier;
    const items = status === null ? [] : (state.checklist || [])
        .filter((check) => check.status === status)
        .map((check) => ({
            subject: check.subject,
            text: check.shortfall ? `${check.label} — ${check.shortfall}` : check.label,
            culprits: check.culprits || [],
        }));

    return {
        modifier,
        mark: MARKS[modifier],
        title: verdict.label,
        items,
        sub: modifier === 'pass' ? 'Every check holds and nothing is open.' : null,
    };
}

/** The checklist, in the server's order, one row per check with its rule chip (spec §5.2). */
export function checklistView(state) {
    return (state.checklist || []).map((check) => {
        if (!Object.hasOwn(MARKS, check.status)) {
            throw new Error(`Unknown check status: ${check.status}`);
        }

        return {
            subject: check.subject,
            status: check.status,
            mark: MARKS[check.status],
            modifier: ROW_MODIFIERS[check.status],
            label: check.label,
            shortfall: check.status === 'pass' ? null : check.shortfall,
            detail: check.status === 'pass' ? null : check.detail,
            rule: check.rule ?? NO_RULE,
            culprits: check.culprits || [],
        };
    });
}

/**
 * The two counts under the deck — counts of the list, not measures: one hue, no threshold (spec §4). Heights are
 * relative to the tallest bucket.
 */
export function barsView(buckets, { counter = false } = {}) {
    const max = Math.max(0, ...buckets.map((bucket) => bucket.count));

    return buckets.map((bucket) => ({
        label: counter && /^\d+$/.test(bucket.bucket) ? `+${bucket.bucket}` : bucket.bucket,
        count: bucket.count,
        height: max > 0 ? Math.round((bucket.count / max) * 100) : 0,
    }));
}

/**
 * What the catalogue page shows, as the server names it (`page.mode`, E2/5.2.1): `leaders` — the Leader step, or a
 * Leader being replaced under « Change Leader » —, `deck` — the cards a deck admits. `replacing` is the second
 * case: a Leader is in place and stays until another is chosen.
 */
export function catalogueMode(page, state) {
    const choosing = page && page.mode ? page.mode === 'leaders' : !state.leader;

    return { choosing, replacing: choosing && Boolean(state.leader) };
}

/**
 * One catalogue tile: a card NUMBER (spec §3), its quantity in the deck, and either the step (deck cards) or the
 * « Choose » of the Leader step — the Leader in place reads « Current », a button that sends nothing.
 */
export function entryView(entry, state, {
    writable = true, quantities = linesByNumber(state), choosing = !state.leader,
} = {}) {
    const line = quantities.get(entry.number);
    const quantity = line ? line.quantity : 0;
    const current = choosing && Boolean(state.leader) && state.leader.number === entry.number;

    return {
        number: entry.number,
        name: entry.name,
        image: entry.image,
        category: categoryLabel(entry.category),
        colours: coloursView(entry.colors),
        cost: entry.cost === null ? '—' : String(entry.cost),
        power: entry.power === null ? '—' : String(entry.power),
        counter: counterValue(entry.counter),
        inDeck: quantity > 0,
        choosing,
        current,
        canChoose: writable && choosing && !current,
        // A line of the deck already carries the server's limit for this number; the entry carries the same one.
        quota: choosing ? null : quotaView(quantity, line ? line.limit : entry.limit, {
            writable,
            copiesRule: ruleOf(state, 'copiesByNumber'),
        }),
    };
}

/** « 412 cards », « 71 Leaders » — what the catalogue currently shows. */
export function catalogueCount(page, hasLeader) {
    const noun = hasLeader ? (page.total === 1 ? 'card' : 'cards') : (page.total === 1 ? 'Leader' : 'Leaders');

    return `${formatCount(page.total)} ${noun}`;
}

/** « 1–36 of 412 », and whether the two page buttons work. */
export function pagerView(page) {
    const first = page.total === 0 ? 0 : (page.page - 1) * page.perPage + 1;
    const last = Math.min(page.total, page.page * page.perPage);

    return {
        text: `${first}–${last} of ${formatCount(page.total)}`,
        hasPrevious: page.page > 1,
        hasNext: page.page < page.pages,
    };
}
