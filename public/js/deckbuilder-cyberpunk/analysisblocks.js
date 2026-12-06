/*
 * A KPI payload turned into BLOCKS the drawer draws (cyberpunk E5/5.1) — pure functions, no DOM, tested by
 * `tests/js/unit/deckbuilder-cyberpunk-analysis.test.js`.
 *
 * The payload is the server's and its shape is never assumed beyond what it says of itself: a node keyed by seat
 * (`{first, second}`) is read for the seat the drawer shows, a `by_turn` is a row of turns, an object of numbers is a
 * table, a list of cards is a list of cards. Each value carries the position the server situated at its keys, or none.
 * Nothing is computed: a cell is the served value, a rank is the served rank.
 *
 * Block kinds: `facts` (label · value · rank), `turns` (one row per series, one column per turn), `table` (rows and
 * columns of values), `cards`, `note`, `pair` (two blocks side by side), `section` (a titled group of blocks).
 */

import { formatValue } from './analysisformat.js';
import { LABELS, wordFor } from './analysislabels.js';
import { bySeat, humanize, isSeatKeyed, positionAt, positionView, valueText } from './analysisview.js';

const GROUNDS = new Set(['rules', 'assumptions']);
const ROW_FIELDS = new Set(['label', 'rule', 'copies', 'cards', 'legends', 'probability', 'by_seat', 'by_turn']);

const isObject = (node) => Boolean(node) && typeof node === 'object' && !Array.isArray(node);
const isScalar = (node) => node === null || ['number', 'string', 'boolean'].includes(typeof node);
const isCardList = (node) => Array.isArray(node) && node.length > 0 && isObject(node[0]) && 'card_id' in node[0];

/**
 * A cell: the served value — a probability as a percentage, its served form kept in `exact` (`analysisformat.js`), an
 * identifier in its words (`analysislabels.js`) — and its position when the server situated it.
 */
export function cell(value, ctx, keys) {
    const plain = typeof value === 'string' ? wordFor(value) : valueText(value);
    const { text, exact } = formatValue(ctx.kpi || null, keys, value, plain);

    return { value, text, exact, position: positionView(positionAt(ctx.index, keys)) };
}

/** A served identifier in words: its label, or the identifier made readable. */
function words(id) {
    return Object.prototype.hasOwnProperty.call(LABELS, id) ? wordFor(id) : humanize(id);
}

/** Where a node keeps its turns, for the seat shown: `[by_turn, keys]`, or `null` when it has none. */
export function seriesOf(node, ctx, keys) {
    if (!isObject(node)) {
        return null;
    }
    if (isObject(node.by_turn)) {
        return [node.by_turn, [...keys, 'by_turn']];
    }
    for (const field of ['by_seat', 'probability']) {
        if (isObject(node[field])) {
            const inner = seriesOf(bySeat(node[field], ctx.seat), ctx, seatKeys(node[field], ctx, [...keys, field]));
            if (inner) {
                return inner;
            }
        }
    }
    if (isSeatKeyed(node)) {
        return seriesOf(node[ctx.seat], ctx, [...keys, ctx.seat]);
    }

    return null;
}

function seatKeys(node, ctx, keys) {
    return isSeatKeyed(node) ? [...keys, ctx.seat] : keys;
}

/** A row of turns from a node: its label, rule, copies, cards, and one cell per served turn. */
export function rowOf(label, node, ctx, keys) {
    const series = seriesOf(node, ctx, keys);
    const turns = series ? Object.keys(series[0]) : [];
    const extras = Object.entries(node).filter(([key, value]) => !ROW_FIELDS.has(key) && isScalar(value)
        && key !== 'reason' && key !== 'printed');
    const cards = Array.isArray(node.cards) ? node.cards : [];
    const legends = Array.isArray(node.legends) ? node.legends : [];
    const copies = 'copies' in node ? cell(node.copies, ctx, [...keys, 'copies']) : null;
    const reason = typeof node.reason === 'string' ? node.reason : null;

    return {
        label: node.label ? String(node.label) : label,
        rule: typeof node.rule === 'string' ? node.rule : null,
        copies,
        turns,
        cells: series && !reason ? turns.map((turn) => cell(series[0][turn], ctx, [...series[1], turn])) : [],
        cards,
        legends,
        reason: reason ? words(reason) : null,
        notes: extras.map(([key, value]) => `${humanize(key)}: ${typeof value === 'string' ? wordFor(value)
            : valueText(value)}`),
        zero: copies !== null && node.copies === 0 && cards.length === 0 && legends.length === 0,
    };
}

/** The turns of a list of rows: those of the first that has any — every row of a KPI is served on the same turns. */
export function turnsBlock(title, rows, options = {}) {
    const withTurns = rows.find((row) => row.turns.length > 0);

    return { kind: 'turns', title, turns: withTurns ? withTurns.turns : [], rows, hideZero: Boolean(options.hideZero) };
}

/** Whether a node is a row of turns (it has a series, by seat or not). */
export function isSeriesNode(node, ctx) {
    return seriesOf(node, ctx, []) !== null;
}

function factsBlock(title, entries, ctx, keys) {
    return {
        kind: 'facts',
        title,
        rows: entries.map(([key, value]) => ({ label: humanize(key), ...cell(value, ctx, [...keys, key]) })),
    };
}

/** An object of objects of values, as a table: one row per key, one column per field (`by_type`, `colors`). */
function matrixBlock(title, node, ctx, keys) {
    const columns = [];
    Object.values(node).forEach((row) => Object.keys(row).forEach((column) => {
        if (!columns.includes(column) && column !== 'card_id') {
            columns.push(column);
        }
    }));

    return {
        kind: 'table',
        title,
        columns: columns.map(humanize),
        rows: Object.entries(node).map(([key, row]) => ({
            label: key,
            cells: columns.map((column) => cell(row[column], ctx, [...keys, key, column])),
        })),
    };
}

/** A list of objects with a card, as a table (the Legends of `legend_profile`). */
function listTable(title, list, ctx, keys) {
    const columns = [];
    list.forEach((row) => Object.keys(row).forEach((column) => {
        if (!columns.includes(column) && !['card_id', 'name'].includes(column)) {
            columns.push(column);
        }
    }));

    return {
        kind: 'table',
        title,
        columns: columns.map(humanize),
        rows: list.map((row, index) => ({
            label: row.name || String(index + 1),
            cardId: row.card_id || null,
            cells: columns.map((column) => cell(row[column], ctx, [...keys, index, column])),
        })),
    };
}

function objectBlocks(key, node, ctx, keys) {
    const title = humanize(key);
    const children = Object.values(node);
    if (children.length === 0) {
        return [{ kind: 'facts', title: null, rows: [{ label: title, text: 'none', position: null }] }];
    }
    if (children.every(isScalar)) {
        return [factsBlock(title, Object.entries(node), ctx, keys)];
    }
    if (children.every((child) => isObject(child) && isSeriesNode(child, ctx))) {
        return [turnsBlock(title, Object.entries(node).map(([k, v]) => rowOf(wordFor(k), v, ctx, [...keys, k])))];
    }
    if (children.every((child) => isObject(child) && Object.values(child).every(isScalar))) {
        return [matrixBlock(title, node, ctx, keys)];
    }

    return [{ kind: 'section', title, blocks: walk(node, ctx, keys) }];
}

function arrayBlocks(key, list, ctx, keys) {
    if (list.length === 0 || list.every(isScalar)) {
        return [factsBlock(null, [[key, list]], ctx, keys.slice(0, -1))];
    }
    if (isCardList(list) && list.every((item) => Object.keys(item).length <= 3)) {
        return [{ kind: 'cards', title: humanize(key), cards: list }];
    }

    return [listTable(humanize(key), list, ctx, keys)];
}

/**
 * Every block of a payload node, in its served order: scalars gathered as facts, rows of turns gathered as one table.
 */
export function walk(node, ctx, keys = []) {
    const blocks = [];
    const facts = [];
    const rows = [];
    Object.entries(node).forEach(([key, value]) => {
        if (keys.length === 0 && GROUNDS.has(key)) {
            return;
        }
        if (isScalar(value)) {
            facts.push([key, value]);
        } else if (isObject(value) && isSeriesNode(value, ctx)) {
            rows.push(rowOf(humanize(key), value, ctx, [...keys, key]));
        } else if (Array.isArray(value)) {
            blocks.push(...arrayBlocks(key, value, ctx, [...keys, key]));
        } else {
            blocks.push(...objectBlocks(key, value, ctx, [...keys, key]));
        }
    });
    if (rows.length > 0) {
        blocks.unshift(turnsBlock(null, rows));
    }
    if (facts.length > 0) {
        blocks.unshift(factsBlock(null, facts, ctx, keys));
    }

    return blocks;
}
