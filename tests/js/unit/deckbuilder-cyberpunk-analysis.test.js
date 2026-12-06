/*
 * `public/js/deckbuilder-cyberpunk/analysis*.js` — what the analysis drawer of the Cyberpunk TCG deck builder SHOWS
 * (cyberpunk E5/5.1), without a node of DOM (`make js-test`).
 *
 * What is held is « the JS renders and sends, it computes nothing »: a cell is the served value, a rank is the served
 * `atOrBelow / of` (change it and the screen changes, whatever the value), the seat picks a branch of the payload, the
 * five tables keyed by value (`cost:1`, `power:none`, `steals:1`, `calls:0`) keep their served keys, the freshness and
 * its causes are recopied, a refusal is the server's words. The placement is held by
 * `tests/js/e2e/deck-build-cyberpunk-analysis.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { walk } from '../../../public/js/deckbuilder-cyberpunk/analysisblocks.js';
import { budgetBlocks, readingsBlocks } from '../../../public/js/deckbuilder-cyberpunk/analysisfamilies.js';
import { ANALYSIS_TABS, kpiSection, tabSections, tabsOf } from '../../../public/js/deckbuilder-cyberpunk/analysistabs.js';
import {
    failureView, freshnessView, groundsView, positionIndex, positionView, verdictView,
} from '../../../public/js/deckbuilder-cyberpunk/analysisview.js';
import { ApiError, createApi } from '../../../public/js/deckbuilder-cyberpunk/api.js';

const turns = (values) => ({ by_turn: Object.fromEntries(values.map((value, index) => [String(index + 1), value])) });
const position = (keys, value, atOrBelow, extra = {}) => ({
    keys, value, atOrBelow, of: 8, undefined: 0, outsideRange: false, min: 0, median: 1, max: 2, ...extra,
});

const SELL = {
    id: 'sell_supply',
    unsituated: 0,
    payload: {
        rules: ['3.12.1'], assumptions: ['adr-0593'], population: 40,
        by_seat: { first: turns([0.5, 0.75]), second: turns([0.6, 0.8]) },
    },
    positions: [
        position(['population'], 40, 3),
        position(['by_seat', 'first', 'by_turn', '1'], 0.5, 2),
        position(['by_seat', 'second', 'by_turn', '1'], 0.6, 7),
    ],
};

const ctx = (kpi, seat = 'first') => ({ seat, index: positionIndex(kpi) });

test('a position is the served rank over the served denominator, never a share or a grade', () => {
    const view = positionView(position(['x'], 0.9, 3, { outsideRange: true, undefined: 2, min: 0.1, max: 0.95 }));
    assert.equal(view.rank, '3 / 8');
    assert.equal(view.range, 'min 0.1 · median 1 · max 0.95');
    assert.match(view.title, /outside the range of the corpus/);
    assert.match(view.title, /undefined for 2 decks/);
    assert.equal(positionView(null), null);
});

test('a table by turn is the seat the drawer shows, each cell with the position served at its keys', () => {
    const [facts, series] = walk(SELL.payload, ctx(SELL));
    assert.equal(facts.kind, 'facts');
    assert.deepEqual(facts.rows.map((row) => [row.label, row.text, row.position.rank]), [['Population', '40', '3 / 8']]);
    assert.equal(series.kind, 'turns');
    assert.deepEqual(series.turns, ['1', '2']);
    assert.deepEqual(series.rows[0].cells.map((cell) => cell.text), ['0.5', '0.75']);
    assert.equal(series.rows[0].cells[0].position.rank, '2 / 8');
    assert.equal(series.rows[0].cells[1].position, null, 'a value the baseline does not situate has no rank');

    const second = walk(SELL.payload, ctx(SELL, 'second'))[1];
    assert.deepEqual(second.rows[0].cells.map((cell) => cell.text), ['0.6', '0.8']);
    assert.equal(second.rows[0].cells[0].position.rank, '7 / 8');
});

test('the five tables keyed by value keep their served keys and their positions', () => {
    const payload = {
        cost_curve: { by_cost: { 'cost:1': 12, 'cost:7': 2 } },
        composition: { by_cost: { 'cost:1': 12, 'cost:none': 1 }, by_power: { 'power:0': 3, 'power:none': 13 } },
        steal_power: { by_steals: { 'steals:1': 17, 'steals:2': 2 } },
        legend_profile: { face_up_after_calls: { 'calls:0': 0, 'calls:3': 1 } },
    };
    Object.entries(payload).forEach(([id, body]) => {
        const keyed = Object.entries(body);
        const kpi = { id, payload: body, positions: keyed.map(([table, values]) => position(
            [table, Object.keys(values)[0]], Object.values(values)[0], 5,
        )) };
        const blocks = walk(body, ctx(kpi));
        keyed.forEach(([table, values], index) => {
            const block = blocks[index];
            assert.equal(block.kind, 'facts', `${id}.${table}`);
            assert.deepEqual(block.rows.map((row) => row.label), Object.keys(values));
            assert.deepEqual(block.rows.map((row) => row.text), Object.values(values).map(String));
            assert.equal(block.rows[0].position.rank, '5 / 8');
            assert.equal(block.rows[1].position, null);
        });
    });
});

test('the freshness is the server\'s: an outdated analysis says its causes and stays readable', () => {
    const fresh = freshnessView({ stale: false, staleBecause: [], algorithmVersion: '1.1', computedAt: 'T',
        analysedRevision: 3 });
    assert.equal(fresh.stale, false);
    assert.equal(fresh.meta, 'algorithm 1.1 · revision 3');
    const stale = freshnessView({ stale: true, staleBecause: ['deck', 'algorithm'], algorithmVersion: '1.0',
        analysedRevision: null });
    assert.equal(stale.stale, true);
    assert.deepEqual(stale.causes.map((cause) => cause.cause), ['deck', 'algorithm']);
    assert.match(stale.text, /deck changed/);
    assert.match(stale.text, /stays shown/);
    assert.equal(stale.meta, 'algorithm 1.0', 'a revision never noted is not written');
    assert.equal(freshnessView(null), null);
});

test('a refused, stale or unauthenticated run says the server\'s answer, in its words', () => {
    const refused = failureView(new ApiError('ANALYSIS_REFUSED', 'Le deck a 2 Legends, il en faut 3.', 422, null, null,
        { code: 'ANALYSIS_REFUSED', reason: 'legends', count: 2, rule: '7.3' }));
    assert.deepEqual([refused.kind, refused.text, refused.rule, refused.reason],
        ['refused', 'Le deck a 2 Legends, il en faut 3.', '7.3', 'legends']);
    const stale = failureView(new ApiError('STALE_REVISION', 'stale', 409, null, null, { revision: 9 }));
    assert.deepEqual([stale.kind, stale.revision], ['stale', 9]);
    const account = failureView(new ApiError('NOT_AUTHENTICATED', 'x', 401));
    assert.equal(account.kind, 'account');
    assert.match(account.text, /Reading it stays possible/);
});

test('the legality verdict recopies the served counts; an illegal deck keeps its numbers, said as such', () => {
    const kpis = [{ id: 'legality', payload: { statuses: { pass: 5, fail: 2, open: 0 } } }];
    const verdict = verdictView(kpis);
    assert.equal(verdict.status, 'fail');
    assert.match(verdict.text, /5 pass · 2 fail · 0 open/);
    assert.match(verdict.text, /illegal deck/);
    assert.equal(verdictView([]), null);
});

test('€$: the two tables side by side, the second a sentence when no Legend can go to the field', () => {
    const row = (legends, ceiling) => ({ legends, eddies: 1, ceiling });
    const kept = { by_seat: { first: turns([row(1, 2)]), second: turns([row(3, 4)]) } };
    const kpi = { id: 'budget_by_turn', payload: { legends_kept: kept, legend_gone: null }, positions: [] };
    const [pair] = budgetBlocks(kpi.payload, ctx(kpi, 'second'));
    assert.equal(pair.kind, 'pair');
    assert.equal(pair.items[0][0].title, 'Legends kept');
    assert.deepEqual(pair.items[0][0].rows[0].cells.map((cell) => cell.text), ['3', '1', '4']);
    assert.equal(pair.items[1][0].kind, 'note');
    assert.match(pair.items[1][0].text, /no Legend of this deck has a cost/);

    const gone = { legend: { card_id: 'u', name: 'Rogue', cost: 7 },
        by_seat: { first: { gone_on: 4, ...turns([row(1, 2)]) }, second: { gone_on: 5, ...turns([row(3, 4)]) } } };
    const withGone = budgetBlocks({ legends_kept: kept, legend_gone: gone }, ctx(kpi, 'first'))[0];
    assert.match(withGone.items[1][0].text, /Rogue \(cost 7\) goes to the field on turn 4/);
    assert.equal(withGone.items[1][1].title, 'A Legend gone to the field');
});

test('a reading without a probability shows its reason; its dice-only rows follow it', () => {
    const payload = { readings: [
        { printed: 'its value is even', copies: 2, probability: { first: turns([0.3]), second: turns([0.4]) },
            cards: [{ card_id: 'a', name: 'Jackie', copies: 2 }], legends: [],
            dice_probability: { ascending: turns([0.5]), descending: turns([0.5]) }, reason: null },
        { printed: "it's a d20", copies: 0, probability: { first: turns([0]), second: turns([0]) }, cards: [],
            legends: [], dice_probability: null, reason: 'reads_a_gig_designated_by_reference' },
    ] };
    const block = readingsBlocks(payload, ctx({ positions: [] })).at(-1);
    assert.deepEqual(block.rows.map((row) => row.label.trim()),
        ['its value is even', 'dice only, ascending', 'dice only, descending', "it's a d20"]);
    assert.deepEqual(block.rows[0].cells.map((cell) => cell.text), ['0.3']);
    assert.equal(block.rows[3].reason, 'Reads a gig designated by reference');
    assert.deepEqual(block.rows[3].cells, [], 'no number is shown for a reading without a probability');
});

test('the effects hide their rows at zero by default; a row with cards is never at zero', () => {
    const row = (copies, cards) => ({ label: 'x', rule: '11.8', copies, probability: { first: turns([0]),
        second: turns([0]) }, cards, legends: [] });
    const kpi = { id: 'verbs', unsituated: 0, positions: [], payload: { rules: ['11.8'], by_verb: {
        draw: row(13, [{ card_id: 'a', name: 'A', copies: 3 }]), ready: row(0, []) } } };
    const section = kpiSection(kpi, 'first', '/rules/__RULE__', { hideZero: true });
    const table = section.blocks.find((block) => block.kind === 'turns');
    assert.equal(table.hideZero, true);
    assert.deepEqual(table.rows.map((r) => r.zero), [false, true]);
    assert.equal(table.rows[0].rule, '11.8');
    assert.deepEqual(section.grounds.rules, [{ rule: '11.8', href: '/rules/11.8' }]);
});

test('the grounds of a KPI: each rule with its page, each assumption with its words', () => {
    const grounds = groundsView({ rules: ['7.3.4'], assumptions: ['adr-0593', 'adr-9999'] }, '/rules/__RULE__?game=3');
    assert.deepEqual(grounds.rules, [{ rule: '7.3.4', href: '/rules/7.3.4?game=3' }]);
    assert.equal(grounds.assumptions[0].label, 'The first player draws on their first turn');
    assert.equal(grounds.assumptions[1].label, 'adr-9999', 'an unknown assumption is shown as served');
});

test('the tabs: one per family; a KPI no tab names lands in « Other »; a tab is added by one entry', () => {
    const response = { kpis: [SELL, { id: 'brand_new', payload: { count: 3 }, positions: [] }] };
    const tabs = tabsOf(response);
    assert.deepEqual(tabs.map((tab) => tab.id), [...ANALYSIS_TABS.map((tab) => tab.id), 'other']);
    assert.deepEqual(tabs.at(-1).kpis, ['brand_new']);
    const sell = tabSections(tabs.find((tab) => tab.id === 'sell'), response, 'first', '/rules/__RULE__');
    assert.deepEqual(sell.map((section) => section.id), ['sell_supply', 'eddies_on_curve']);
    assert.equal(sell[1].blocks[0].text, 'Not in this analysis.');

    const added = { id: 'interactions', label: 'Interactions', sections: () => [{ id: 'graph' }] };
    const more = tabsOf({ kpis: [] }, [...ANALYSIS_TABS, added]);
    assert.equal(more.at(-1).label, 'Interactions');
    assert.deepEqual(tabSections(added, {}, 'first', ''), [{ id: 'graph' }]);
});

test('the analysis is read without a write header and run with the revision the screen holds', async () => {
    const calls = [];
    const answers = [
        { status: 200, body: { success: true, data: null } },
        { status: 409, body: { success: false, error: { code: 'STALE_REVISION', message: 'stale', revision: 5 } } },
    ];
    const api = createApi('/api/cyberpunk/decks/7', async (url, init) => {
        calls.push({ url, init });
        const answer = answers.shift();

        return { ok: answer.status < 300, status: answer.status, json: async () => answer.body };
    });
    assert.equal(await api.analysis(), null, '`data: null` is an analysis never run');
    assert.equal(calls[0].url, '/api/cyberpunk/decks/7/analysis');
    assert.equal(calls[0].init.method, 'GET');
    await assert.rejects(api.runAnalysis(4), (error) => {
        assert.equal(error.status, 409);
        assert.equal(error.details.revision, 5);

        return true;
    });
    assert.equal(calls[1].init.method, 'POST');
    assert.deepEqual(JSON.parse(calls[1].init.body), { revision: 4 });
    assert.equal(calls[1].init.headers['If-Match'], undefined);
});
