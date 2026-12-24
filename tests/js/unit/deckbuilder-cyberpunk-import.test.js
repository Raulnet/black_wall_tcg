/*
 * `public/js/deckbuilder-cyberpunk/importview.js` — what the import zone shows of a SERVED review (cyberpunk E4/5.3).
 * Whether a list applies is the review's `ok`, never a count made by the module; every message is the server's.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { MODES, reviewView } from '../../../public/js/deckbuilder-cyberpunk/importview.js';

const preview = (legends, main) => ({
    legends: { count: legends.reduce((n, l) => n + l.quantity, 0), lines: legends },
    main: { count: main.reduce((n, l) => n + l.quantity, 0), lines: main },
    sideboard: { count: 0, lines: [] },
});

test('an applicable review shows its preview by section and a gap without blocking', () => {
    const view = reviewView({
        ok: true,
        name: 'gig control GGY',
        issues: [],
        refusals: [],
        gaps: [{ line: 7, heading: 'Units', announced: 15, read: 14 }],
        preview: preview(
            [{ cardId: 1, displayName: 'Padre: Man of the Cross', quantity: 1 }],
            [{ cardId: 2, displayName: 'Corpo Security', quantity: 3 }],
        ),
    });

    assert.equal(view.ok, true);
    assert.equal(view.summary, 'The list applies — Legends 1 · Main deck 3 · Sideboard 0.');
    assert.deepEqual(view.sections[1].lines, ['3 Corpo Security']);
    assert.deepEqual(view.gaps, ['line 7: « Units » announces 15, 14 read']);
    assert.deepEqual(view.diagnostics, []);
});

test('a refused review shows every refused line in the order of the list, with the served words, and no preview', () => {
    const view = reviewView({
        ok: false,
        issues: [
            { line: 9, text: 'Unknown', reason: 'unknown_card', message: 'line 9 (« Unknown »): no card of the game carries this name' },
            { line: 4, text: 'Padre', reason: 'legend_in_sideboard', message: 'line 4 (« Padre »): a Legend under « Sideboard » (ADR 0566)' },
        ],
        refusals: [{ line: 6, text: 'Riot Shield', reason: 'not_a_legend', rule: '7.3', message: 'refused' }],
        gaps: [],
        preview: preview([], []),
    });

    assert.equal(view.ok, false);
    assert.equal(view.summary, '3 lines refused — nothing can be written.');
    assert.deepEqual(view.diagnostics.map((d) => d.line), [4, 6, 9]);
    assert.equal(view.diagnostics[1].rule, '7.3');
    assert.match(view.diagnostics[2].message, /no card of the game carries this name/);
    assert.deepEqual(view.sections, []);
});

test('the served ok decides, even against what the lines would suggest', () => {
    assert.equal(reviewView({ ok: false, issues: [], refusals: [], gaps: [], preview: {} }).ok, false);
    assert.ok(MODES.replace.startsWith('Replace'));
    assert.ok(MODES.merge.startsWith('Merge'));
});
