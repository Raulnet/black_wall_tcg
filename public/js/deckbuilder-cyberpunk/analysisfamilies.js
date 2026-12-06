/*
 * The KPI whose reading needs a layout of its own (cyberpunk E5/5.1) — pure functions, no DOM. Every other KPI is
 * drawn by the generic walk of `analysisblocks.js`.
 *
 * - `budget_by_turn`: « Legends kept » and « A Legend gone to the field » side by side, the second replaced by a
 *   sentence when the server sends `legend_gone: null`, its Legend and its turn named (ADR 0582);
 * - `street_cred_by_turn`: the two orders of dice side by side, labelled « dice only » (ADR 0587, 0588);
 * - `street_cred_conditions`, `gig_conditions`: one row per reading, its dice-only rows under it, a reading without a
 *   probability showing its served reason instead of numbers;
 * - `keywords`: a row per keyword carried, and per keyword named;
 * - `legality`: the checklist the analysis saw, line by line.
 *
 * Nothing is computed: each cell is a served value with its served position.
 */

import { cell, rowOf, turnsBlock, walk } from './analysisblocks.js';
import { bySeat, humanize, valueText } from './analysisview.js';

/** A `by_turn` of objects or values as a table: one row per turn, one column per field. */
function turnTable(title, byTurn, ctx, keys) {
    const turns = Object.keys(byTurn || {});
    const first = turns.length ? byTurn[turns[0]] : null;
    const fields = first && typeof first === 'object' ? Object.keys(first) : null;

    return {
        kind: 'table',
        title,
        corner: 'Turn',
        columns: fields ? fields.map(humanize) : ['Value'],
        rows: turns.map((turn) => ({
            label: turn,
            cells: fields
                ? fields.map((field) => cell(byTurn[turn][field], ctx, [...keys, turn, field]))
                : [cell(byTurn[turn], ctx, [...keys, turn])],
        })),
    };
}

function legendGoneBlocks(gone, ctx) {
    if (!gone) {
        return [{ kind: 'note', tone: 'muted', title: 'A Legend gone to the field',
            text: 'No table: no Legend of this deck has a cost, so none can join the field (ADR 0582).' }];
    }
    const seat = bySeat(gone.by_seat, ctx.seat) || {};
    const legend = gone.legend || {};
    const keys = ['legend_gone', 'by_seat', ctx.seat];

    return [
        { kind: 'note', tone: 'muted', text: `${legend.name || 'A Legend'} (cost ${valueText(legend.cost)}) goes to `
            + `the field on turn ${valueText(seat.gone_on)}.`, cardId: legend.card_id || null },
        turnTable('A Legend gone to the field', seat.by_turn, ctx, [...keys, 'by_turn']),
    ];
}

export function budgetBlocks(payload, ctx) {
    const kept = bySeat(payload.legends_kept ? payload.legends_kept.by_seat : null, ctx.seat) || {};

    return [{
        kind: 'pair',
        items: [
            [turnTable('Legends kept', kept.by_turn, ctx, ['legends_kept', 'by_seat', ctx.seat, 'by_turn'])],
            legendGoneBlocks(payload.legend_gone, ctx),
        ],
    }];
}

export function streetCredBlocks(payload, ctx) {
    const orders = payload.by_order || {};
    const rest = Object.fromEntries(Object.entries(payload).filter(([key]) => key !== 'by_order'));

    return [
        ...walk(rest, ctx),
        {
            kind: 'pair',
            items: Object.entries(orders).map(([order, node]) => [
                { kind: 'note', tone: 'muted', text: `Dice in: ${valueText(node.dice)}` },
                turnTable(`${humanize(order)} order — dice only`, node.by_turn, ctx, ['by_order', order, 'by_turn']),
            ]),
        },
    ];
}

/** One row per reading, its dice-only rows under it; a reading without a probability shows its reason. */
export function readingsBlocks(payload, ctx) {
    const rows = [];
    (payload.readings || []).forEach((reading, index) => {
        const keys = ['readings', index];
        rows.push(rowOf(reading.printed || reading.form, reading, ctx, keys));
        Object.entries(reading.dice_probability || {}).forEach(([order, node]) => {
            const row = rowOf(`  dice only, ${order}`, node, ctx, [...keys, 'dice_probability', order]);
            rows.push({ ...row, sub: true });
        });
    });
    const rest = Object.fromEntries(Object.entries(payload).filter(([key]) => key !== 'readings'));
    const blocks = walk(rest, ctx);
    blocks.push(rows.length
        ? turnsBlock('Readings', rows)
        : { kind: 'note', tone: 'muted', text: 'No card of this deck prints such a condition.' });

    return blocks;
}

export function keywordBlocks(payload, ctx) {
    const rows = [];
    Object.entries(payload.by_keyword || {}).forEach(([keyword, node]) => {
        ['carried', 'named'].forEach((way) => {
            if (node[way]) {
                const row = rowOf(`${node.label || keyword} · ${way}`, node[way], ctx, ['by_keyword', keyword, way]);
                rows.push({ ...row, rule: node.rule || null });
            }
        });
    });
    const rest = Object.fromEntries(Object.entries(payload).filter(([key]) => key !== 'by_keyword'));

    return [...walk(rest, ctx), turnsBlock('By keyword', rows, { hideZero: true })];
}

export function legalityBlocks(payload, ctx) {
    const rest = Object.fromEntries(Object.entries(payload).filter(([key]) => key !== 'checks'));

    return [
        ...walk(rest, ctx),
        { kind: 'checks', rows: (payload.checks || []).map((check) => ({
            status: check.status, label: check.label, rule: check.rule || null,
        })) },
    ];
}

/** The rows at zero are hidden by default in the effects (ADR 0590): every turns table of these KPI. */
export function hidingZero(blocks) {
    return blocks.map((block) => {
        if (block.kind === 'turns') {
            return { ...block, hideZero: true };
        }
        if (block.kind === 'section') {
            return { ...block, blocks: hidingZero(block.blocks) };
        }

        return block;
    });
}
