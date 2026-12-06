/*
 * `public/js/deckbuilder-cyberpunk/` — what the Cyberpunk TCG deck builder SHOWS from a state and a catalogue page
 * (cyberpunk E4/5.2), without a node of DOM (`make js-test`).
 *
 * What is held is « the screen renders, the server decides »: a count turns red because a served checklist line fails,
 * a card is refused because the server says so and in its words, every bound and rule comes from the payload — change
 * the payload and the screen changes; no rule of construction, RAM or legality is written in the module. The DOM
 * placement is held by `tests/js/e2e/deck-build-cyberpunk.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import {
    catalogueQuery, catalogueRamText, checklistView, entryView, heldBySection, lineView, pagerView, ramView, ruleHref,
    sectionsView, verdictView,
} from '../../../public/js/deckbuilder-cyberpunk/view.js';
import { ApiError, createApi } from '../../../public/js/deckbuilder-cyberpunk/api.js';

const line = (cardId, displayName, quantity, extra = {}) => ({
    cardId, displayName, name: displayName, quantity, type: 'Unit', color: 'Green', ram: 1, failing: false, ...extra,
});

const STATE = {
    version: '1.0',
    deck: { id: 7, name: 'draft', revision: 3 },
    etag: '"abc"',
    sections: {
        legends: { label: 'Legends', rule: '7.3', count: 1, expected: 3, lines: [line(1, 'Padre: Man of the Cross', 1, { type: 'Legend', ram: 2 })] },
        main: {
            label: 'Main deck', rule: '7.3.2', count: 4, min: 40, max: 50,
            groups: [
                { heading: 'Units', count: 3, lines: [line(2, 'Corpo Security', 3)] },
                { heading: 'Gears', count: 1, lines: [line(3, "Guts: Rebecca's Carnage", 1, { type: 'Gear', color: 'Red', ram: null, failing: true })] },
                { heading: 'Programs', count: 0, lines: [] },
            ],
        },
        sideboard: { label: 'Sideboard', rule: '1.7.1', count: 0, min: 0, max: 7, lines: [] },
    },
    ramLimits: { rule: '3.20.5.1', limits: { Red: 0, Green: 2, Blue: 0, Yellow: 0 } },
    checklist: [
        { subject: 'legends', label: 'Legends : 1 (exactement 3)', status: 'fail', rule: '7.3', cardIds: [] },
        { subject: 'mainSize', label: 'Main deck : 4 cartes (40 à 50)', status: 'fail', rule: '7.3.2', cardIds: [] },
        { subject: 'ramLimits', label: 'Limites de RAM …', status: 'fail', rule: '7.3.4', cardIds: [3] },
        { subject: 'unread', label: '1 carte(s) hors des sections', status: 'open', rule: null, cardIds: [] },
    ],
    status: 'fail',
};

const state = () => structuredClone(STATE);

test('the verdict is the served status, its failing lines counted', () => {
    assert.deepEqual(verdictView(state()), {
        status: 'fail', mark: '✕', label: 'Not legal — 3 lines of the checklist fail', severity: 'error',
    });
    const green = { ...state(), status: 'pass', checklist: [] };
    assert.equal(verdictView(green).label, 'Legal — every line of the checklist holds');
    assert.equal(verdictView(green).severity, 'ok');
});

test('a section is red because a served checklist line of its own fails — never because of a count', () => {
    const [legends, main, sideboard] = sectionsView(state());
    assert.equal(legends.countText, '1 / 3');
    assert.equal(legends.bad, true);
    assert.equal(main.countText, '4 / 40–50');
    assert.deepEqual(main.groups.map((group) => group.heading), ['Units', 'Gears'], 'an empty group is not drawn');
    assert.equal(sideboard.countText, '0 / 0–7');
    assert.equal(sideboard.bad, false);

    // The same counts, the checklist now passing: nothing turns red — the module has no threshold of its own.
    const passing = state();
    passing.checklist = passing.checklist.map((check) => ({ ...check, status: 'pass' }));
    assert.deepEqual(sectionsView(passing).map((section) => section.bad), [false, false, false]);

    // A sideboard line served failing turns its section red, whatever its count.
    const side = state();
    side.checklist.push({ subject: 'sideboard', status: 'fail', label: 'Sideboard : 8', rule: '1.7.1' });
    assert.equal(sectionsView(side)[2].bad, true);
});

test('a line says what the checklist accuses, as served', () => {
    const guts = lineView(STATE.sections.main.groups[1].lines[0]);
    assert.equal(guts.failing, true);
    assert.equal(guts.meta, 'Gear · Red · no RAM');
    assert.equal(lineView(STATE.sections.main.groups[0].lines[0]).failing, false);
});

test('the checklist keeps its order, its rules and its links; a line without a rule says §20', () => {
    const rows = checklistView(state(), '/rules/__RULE__?game=4');
    assert.deepEqual(rows.map((row) => row.subject), ['legends', 'mainSize', 'ramLimits', 'unread']);
    assert.equal(rows[2].href, '/rules/7.3.4?game=4');
    assert.equal(rows[3].ruleText, '§20');
    assert.equal(rows[3].href, null);
    assert.equal(ruleHref('/rules/__RULE__?game=4', null), null);
});

test('the RAM Limits are the served ones, colour by colour', () => {
    assert.deepEqual(ramView(state()).map((ram) => [ram.colour, ram.limit, ram.modifier]), [
        ['Red', 0, 'red'], ['Green', 2, 'green'], ['Blue', 0, 'blue'], ['Yellow', 0, 'yellow'],
    ]);
});

test('a refused card is shown refused with the served reason, and still offered', () => {
    const held = heldBySection(state());
    assert.deepEqual(held.get(2), { main: 3 });

    const refused = entryView({
        id: 9, displayName: 'Adam Smasher: Metal Over Meat', type: 'Unit', color: 'Yellow', ram: 6,
        sections: ['main', 'sideboard'], admitted: false, refusal: 'RAM 6 Yellow au-dessus de la limite Yellow 0 (règle 3.20.5.2)',
    }, held);
    assert.equal(refused.refused, true);
    assert.equal(refused.refusal, 'RAM 6 Yellow au-dessus de la limite Yellow 0 (règle 3.20.5.2)');
    assert.deepEqual(refused.buttons.map((button) => button.section), ['main', 'sideboard']);

    const corpo = entryView({ id: 2, displayName: 'Corpo Security', sections: ['main', 'sideboard'], admitted: true }, held);
    assert.equal(corpo.refused, false);
    assert.equal(corpo.refusal, null);
    assert.equal(corpo.buttons[0].label, '+ Main deck (3)');
    assert.equal(corpo.buttons[1].label, '+ Sideboard');

    const legend = entryView({ id: 1, displayName: 'Padre', sections: ['legends'], admitted: true }, held);
    assert.deepEqual(legend.buttons.map((button) => button.label), ['+ Legend (1)']);
});

test('the pager and the RAM sentence follow the page', () => {
    assert.deepEqual(pagerView({ page: 1, pages: 3, total: 154 }), { text: 'page 1 of 3 · 154 cards', previous: false, next: true });
    assert.deepEqual(pagerView({ page: 3, pages: 3, total: 154 }).next, false);
    assert.equal(
        catalogueRamText({ ramLimits: { rule: '3.20.5.1', limits: { Red: 0, Green: 4 } } }),
        "Judged against this deck's RAM Limits: Red 0, Green 4 (rule 3.20.5.1).",
    );
});

test('the catalogue query is the filter bar\'s own fields, empty ones and the game left out', () => {
    const query = catalogueQuery([
        ['game', '4'], ['q', ''], ['color[]', 'green'], ['color[]', 'red'], ['cost_min', ''], ['type[]', 'unit'],
    ], 2);
    assert.equal(query, 'color%5B%5D=green&color%5B%5D=red&type%5B%5D=unit&page=2');
    assert.equal(catalogueQuery([['q', 'Guts']]), 'q=Guts');
});

test('a write carries the last ETag as If-Match and a fresh Idempotency-Key; a 409 keeps the served state', async () => {
    const calls = [];
    const answers = [
        { status: 200, body: { success: true, data: { ...STATE, etag: '"one"' } } },
        { status: 409, body: { success: false, error: { code: 'STALE_VERSION', message: 'stale' }, data: { ...STATE, etag: '"two"' } } },
    ];
    const fetcher = async (url, init) => {
        calls.push({ url, init });
        const answer = answers.shift();

        return { ok: answer.status < 300, status: answer.status, json: async () => answer.body };
    };
    const api = createApi('/api/cyberpunk/decks/7', fetcher);

    await api.state();
    assert.equal(calls[0].init.headers['If-Match'], undefined, 'a read is not conditional');
    await assert.rejects(api.add(2, 'main', 1), (error) => {
        assert.ok(error instanceof ApiError);
        assert.equal(error.code, 'STALE_VERSION');
        assert.equal(error.data.etag, '"two"');

        return true;
    });
    assert.equal(calls[1].init.headers['If-Match'], '"one"');
    assert.ok(calls[1].init.headers['Idempotency-Key']);
    assert.deepEqual(JSON.parse(calls[1].init.body), { cardId: 2, section: 'main', delta: 1 });
    assert.equal(api.etag(), '"two"', 'the next write is conditional on the state the 409 served');
});
