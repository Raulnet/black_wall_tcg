/*
 * `public/js/deckbuilder-onepiece/` — what the One Piece deck builder SHOWS from a state and a catalogue page
 * (one-piece E2/5.2), without a node of DOM (this runner has no jsdom, `make js-test`).
 *
 * What is held is the discipline « the screen renders, the server decides »: every maximum, failing mark, verdict
 * and rule number shown comes from the payload, and changing the payload changes the screen — never a rule
 * written in the module. The DOM placement is held by `tests/js/e2e/deck-build-onepiece.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { CATALOGUE, STATE } from './fixtures/onepiece-deck-build.js';
import {
    NO_RULE, barsView, catalogueCount, catalogueMode, checklistView, counterView, entryView, groupsView, leaderView,
    linesByNumber, pagerView, quotaView, verdictView,
} from '../../../public/js/deckbuilder-onepiece/view.js';
import { categoryLabel, colourLabel, formatCount, hiddenLabel } from '../../../public/js/deckbuilder-onepiece/labels.js';
import {
    colourButtons, initialFilters, pickingLeaderFilters, toQueryString, toggle, vocabularyOptions, withValue,
}
    from '../../../public/js/deckbuilder-onepiece/filters.js';

const state = () => structuredClone(STATE);

test('the step writes the maximum it is served — 4, ∞, and 5 / 4 over', () => {
    assert.deepEqual(quotaView(2, 4, { copiesRule: '5.1.2.3' }), {
        quantity: 2, max: '4', full: false, over: false, canAdd: true, canRemove: true, addTitle: null,
    });

    const full = quotaView(4, 4, { copiesRule: '5.1.2.3' });
    assert.equal(full.full, true);
    assert.equal(full.canAdd, false);
    assert.equal(full.addTitle, '4 copies per card number — rule 5.1.2.3');

    const unlimited = quotaView(7, null);
    assert.equal(unlimited.max, '∞');
    assert.equal(unlimited.canAdd, true, 'a card of the followed list never closes its step');

    const over = quotaView(5, 4);
    assert.equal(over.over, true);
    assert.equal(over.canAdd, false, 'the « + » is closed');
    assert.equal(over.canRemove, true, 'the « − » repairs');

    // The module does not know the rule of four: a limit of 2 served closes at 2.
    assert.equal(quotaView(2, 2).canAdd, false);
    assert.equal(quotaView(0, 4).canRemove, false);
});

test('a read-only deck offers neither button', () => {
    const quota = quotaView(2, 4, { writable: false });
    assert.equal(quota.canAdd, false);
    assert.equal(quota.canRemove, false);
});

test('the deck lines carry the server marks: failing, flagged with the printed phrase, printings summed', () => {
    const groups = groupsView(state());
    assert.deepEqual(groups.map((group) => [group.label, group.count, group.rule]), [
        ['Characters', 11, '5.1.2.1'], ['Events', 2, '5.1.2.1'], ['Stages', 0, '5.1.2.1'],
    ]);

    const [izo, mma] = groups[0].lines;
    assert.equal(izo.failing, true);
    assert.equal(izo.quota.max, '4');
    assert.equal(izo.quota.quantity, 5);
    assert.equal(izo.quota.over, true);
    assert.equal(izo.printings, '2 printings');
    assert.equal(izo.counter, '+1000');
    assert.equal(izo.quota.addTitle, '4 copies per card number — rule 5.1.2.3', 'the rule the checklist cites');

    assert.equal(mma.flagged, true);
    assert.equal(mma.quota.max, '∞');
    assert.equal(mma.counter, '—');
    assert.match(mma.printed, /autant d'exemplaires/);
    assert.equal(mma.overrideRule, '5.1.2.3');
});

test('a mark comes from the payload: clear `failing` and the line is no longer failing', () => {
    const payload = state();
    payload.groups[0].lines[0].failing = false;
    assert.equal(groupsView(payload)[0].lines[0].failing, false);
});

test('the Leader slot: colours in English, the rule from the colours check, the empty step without a Leader', () => {
    const leader = leaderView(state());
    assert.equal(leader.empty, false);
    assert.equal(leader.name, 'Portgas D. Ace');
    assert.deepEqual(leader.colours, [{ value: 'rouge', label: 'Red' }]);
    assert.equal(leader.life, 5);
    assert.equal(leader.power, 5000);
    assert.equal(leader.rule, '5.1.2.2');

    const payload = state();
    payload.leader = null;
    assert.deepEqual(leaderView(payload), { empty: true, rule: '5.1.2.2' });
});

test('the counter says what is left in the server words, and the Leader step without a Leader', () => {
    assert.deepEqual(counterView(state()), { count: 13, target: 50, todo: '37 more to add · DON!! deck 10', percent: 26 });

    const payload = state();
    payload.leader = null;
    payload.checklist[0].actual = 0;
    assert.equal(counterView(payload).todo, 'Leader 0 / 1');
});

test('the verdict recopies the server label and names the failing checks with their culprits', () => {
    const verdict = verdictView(state());
    assert.equal(verdict.modifier, 'fail');
    assert.equal(verdict.mark, '✕');
    assert.equal(verdict.title, 'Not legal — 2 checks failing');
    assert.deepEqual(verdict.items, [
        { subject: 'deckSize', text: 'Deck of 50 cards — 37 more to add', culprits: [] },
        { subject: 'copiesByNumber', text: 'At most 4 cards per card number', culprits: ['OP16-002'] },
    ]);
});

test('« to check » lists the open points, « legal » says nothing is open — the state is never inferred', () => {
    const payload = state();
    payload.verdict = { state: 'to_check', label: 'Construction holds — 2 points to check by hand' };
    const open = verdictView(payload);
    assert.equal(open.modifier, 'open');
    assert.equal(open.mark, '!');
    assert.deepEqual(open.items.map((item) => item.subject), ['formatLegality', 'constructionOverrides']);
    assert.deepEqual(open.items[1].culprits, ['OP18-093']);

    payload.verdict = { state: 'legal', label: 'Legal' };
    assert.equal(verdictView(payload).modifier, 'pass');
    assert.deepEqual(verdictView(payload).items, []);

    payload.verdict = { state: 'maybe', label: '?' };
    assert.throws(() => verdictView(payload), /Unknown verdict state: maybe/);
});

test('the checklist keeps the server order; format legality shows §20, never an invented rule', () => {
    const rows = checklistView(state());
    assert.deepEqual(rows.map((row) => row.subject), [
        'leaderCount', 'deckSize', 'deckCategories', 'deckColours', 'copiesByNumber', 'donDeckSize',
        'formatLegality', 'constructionOverrides',
    ]);
    assert.deepEqual(rows.map((row) => row.rule), [
        '5.1.2', '5.1.2', '5.1.2.1', '5.1.2.2', '5.1.2.3', '5.1.2', NO_RULE, '5.1.2.4',
    ]);
    const copies = rows[4];
    assert.equal(copies.modifier, 'rb-legality__row--fail');
    assert.deepEqual(copies.culprits, ['OP16-002']);
    assert.equal(rows[0].detail, null, 'a passing row says nothing more than its label');
    assert.equal(rows[6].modifier, 'rb-legality__row--warn');
});

test('the two counts: one series each, heights relative to the tallest bucket, counters signed', () => {
    const cost = barsView(STATE.counts.byCost);
    assert.equal(cost.length, 11);
    assert.deepEqual(cost.slice(0, 5).map((bar) => bar.height), [0, 83, 33, 0, 100]);
    assert.equal(cost[10].label, '10+');

    const counter = barsView(STATE.counts.byCounter, { counter: true });
    assert.deepEqual(counter.map((bar) => bar.label), ['none', '+1000', '+2000']);
    assert.deepEqual(barsView([{ bucket: '0', count: 0 }]).map((bar) => bar.height), [0]);
});

test('a catalogue tile is a card number, with its quantity in the deck and the limit served', () => {
    const payload = state();
    const quantities = linesByNumber(payload);
    const [izo, newgate, mma] = CATALOGUE.entries.map((entry) => entryView(entry, payload, { quantities }));

    assert.equal(izo.inDeck, true);
    assert.equal(izo.quota.quantity, 5);
    assert.equal(izo.category, 'Character');
    assert.equal(newgate.inDeck, false);
    assert.equal(newgate.quota.quantity, 0);
    assert.equal(newgate.quota.canRemove, false);
    assert.deepEqual(newgate.colours.map((colour) => colour.label), ['Red', 'Green']);
    assert.equal(newgate.counter, '—');
    assert.equal(mma.quota.max, '∞');

    payload.leader = null;
    const choosing = entryView(CATALOGUE.entries[0], payload, { quantities });
    assert.equal(choosing.choosing, true);
    assert.equal(choosing.quota, null, 'without a Leader the tile offers « Choose », not a step');
    assert.equal(entryView(CATALOGUE.entries[0], payload, { writable: false }).canChoose, false);
});

test('the hidden count is composed in English from the served counts, never from the French label', () => {
    assert.equal(hiddenLabel(CATALOGUE.hidden, true),
        "1 368 cards hidden: not in the Leader's colours, or not deck cards");
    assert.equal(hiddenLabel({ total: 71, reasons: [
        { reason: 'leaderColours', count: 0 }, { reason: 'category', count: 71 },
    ] }, true), '71 cards hidden: not deck cards');
    assert.equal(hiddenLabel({ total: 1576, reasons: [{ reason: 'category', count: 1576 }] }, false),
        '1 576 cards hidden: not Leaders — choose a Leader first');
    assert.equal(hiddenLabel({ total: 1, reasons: [{ reason: 'category', count: 1 }] }, true),
        '1 card hidden: not deck cards');
    assert.equal(hiddenLabel({ total: 0, reasons: [] }, true), null);
});

test('categories and colours are shown in English, an unknown value as served', () => {
    assert.deepEqual(['leader', 'personnage', 'evenement', 'lieu'].map(categoryLabel),
        ['Leader', 'Character', 'Event', 'Stage']);
    assert.deepEqual(['rouge', 'vert', 'bleu', 'violet', 'noir', 'jaune'].map(colourLabel),
        ['Red', 'Green', 'Blue', 'Purple', 'Black', 'Yellow']);
    assert.equal(colourLabel('orange'), 'orange');
    assert.equal(categoryLabel('constructor'), 'constructor', 'the table is closed, no inherited key');
    assert.equal(formatCount(2007), '2 007');
});

test('the catalogue count and the pager', () => {
    assert.equal(catalogueCount(CATALOGUE, true), '279 cards');
    assert.equal(catalogueCount({ total: 71 }, false), '71 Leaders');
    assert.deepEqual(pagerView(CATALOGUE), { text: '37–72 of 279', hasPrevious: true, hasNext: true });
    assert.deepEqual(pagerView({ total: 0, page: 1, perPage: 36, pages: 1 }),
        { text: '0–0 of 0', hasPrevious: false, hasNext: false });
});

test('the criteria go as the server reads them; any change goes back to page 1', () => {
    const filters = initialFilters();
    assert.equal(toQueryString(filters), '');

    let next = toggle(filters, 'color', 'rouge');
    next = toggle(next, 'cost', '10+');
    next = toggle(next, 'counter', 'none');
    next = withValue(next, 'leaderColoursOnly', false);
    next = withValue(next, 'sort', 'cost');
    assert.equal(toQueryString(next),
        'leader_colors_only=0&color%5B%5D=rouge&cost%5B%5D=10%2B&counter_value%5B%5D=none&sort=cost');

    const paged = withValue(next, 'page', 3);
    assert.equal(paged.page, 3);
    assert.equal(toggle(paged, 'color', 'rouge').page, 1);
    assert.deepEqual(toggle(paged, 'color', 'rouge').color, []);
    assert.throws(() => toggle(filters, 'set', '1'), /Unknown list criterion: set/);
});

test('with a Leader and « Leader\'s colours only », the other colours are disabled buttons', () => {
    const colours = [{ value: 'rouge', label: 'Red' }, { value: 'vert', label: 'Green' }];
    const filters = initialFilters();
    assert.deepEqual(colourButtons(colours, filters, ['rouge']).map((button) => button.disabled), [false, true]);
    assert.deepEqual(colourButtons(colours, { ...filters, leaderColoursOnly: false }, ['rouge'])
        .map((button) => button.disabled), [false, false]);
    assert.deepEqual(colourButtons(colours, filters, null).map((button) => button.disabled), [false, false],
        'without a Leader, nothing restricts the colours');
});

test('the Set and keyword lists are the served vocabulary, in its order, and go as `set` and `keyword`', () => {
    const { sets, keywords } = vocabularyOptions(CATALOGUE.vocabulary);
    assert.deepEqual(sets, [
        { value: '622116', label: "BOOSTER -L'HEURE DE LA BATAILLE DÉCISIVE- [OP-16]" },
        { value: '622701', label: 'PREMIUM BOOSTER -ONE PIECE CARD THE BEST- [PRB-01]' },
    ], 'the selector label, as is');
    assert.deepEqual(keywords, [
        { value: 'rush', label: '[Rush] · [Initiative]' },
        { value: 'trigger', label: '[Déclenchement]' },
    ], 'the English form when the dictionary records one, the French beside it');
    assert.deepEqual(vocabularyOptions(undefined), { sets: [], keywords: [] });

    let next = withValue(withValue(initialFilters(), 'set', '622116'), 'keyword', 'rush');
    assert.equal(toQueryString(next), 'set=622116&keyword=rush');
    next = withValue(next, 'set', '');
    assert.equal(toQueryString(next), 'keyword=rush', 'the « all » option sends nothing');
});

test('« Change Leader » asks for the Leaders and writes nothing; the Leader in place stays and reads « Current »', () => {
    const picking = pickingLeaderFilters();
    assert.equal(toQueryString(picking), 'pick=leader');
    assert.equal(toQueryString(toggle({ ...picking, cost: ['3'] }, 'color', 'noir')),
        'color%5B%5D=noir&cost%5B%5D=3&pick=leader');
    assert.equal(toQueryString({ ...initialFilters(), pickLeader: false }), '', 'without it, nothing changes');

    const payload = state();
    const leaders = { ...CATALOGUE, mode: 'leaders', leaderColors: null };
    assert.deepEqual(catalogueMode(leaders, payload), { choosing: true, replacing: true });
    assert.deepEqual(catalogueMode(CATALOGUE, payload), { choosing: false, replacing: false });
    assert.deepEqual(catalogueMode(leaders, { ...payload, leader: null }), { choosing: true, replacing: false });
    assert.deepEqual(catalogueMode(null, { ...payload, leader: null }), { choosing: true, replacing: false });

    const current = entryView({ ...CATALOGUE.entries[0], number: 'OP16-001', category: 'leader' }, payload,
        { choosing: true });
    assert.equal(current.choosing, true);
    assert.equal(current.current, true);
    assert.equal(current.canChoose, false, 'choosing the Leader in place would send nothing');
    assert.equal(current.quota, null);
    const other = entryView({ ...CATALOGUE.entries[0], number: 'OP16-022', category: 'leader' }, payload,
        { choosing: true });
    assert.equal(other.canChoose, true);

    assert.equal(hiddenLabel({ total: 9, reasons: [{ reason: 'category', count: 9 }] }, false, true),
        '9 cards hidden: not Leaders');
    assert.equal(catalogueCount({ total: 3 }, false), '3 Leaders');
});
