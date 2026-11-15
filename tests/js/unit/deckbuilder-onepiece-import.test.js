/*
 * `public/js/deckbuilder-onepiece/importview.js` and `layout.js` — what « Import a list » and the tabs under 1200 px
 * SHOW (one-piece E2/5.3), without a node of DOM.
 *
 * What is held: the zone recopies the served review (`OnePieceImportReviewResult::toArray()`, E2/3.6) — its `ok`,
 * each diagnostic at its served `locus`, blocking and warning told apart by sign AND word —, and « Apply » opens only
 * on a review that said `ok` for the very text in the field. The placement in the page is held by
 * `tests/js/e2e/deck-build-onepiece.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import {
    canApply, diagnosticView, gutterText, messageWithoutLocus, previewView, reviewView,
} from '../../../public/js/deckbuilder-onepiece/importview.js';
import { MEDIUM, nextTab, tierOf } from '../../../public/js/deckbuilder-onepiece/layout.js';

/** The shape of the review, as E2/3.6 serves it — a JSON array with one printing id and one unknown number. */
const BLOCKED = Object.freeze({
    ok: false,
    form: 'json_array',
    name: 'faulty',
    diagnostics: [
        {
            position: 3, locus: 'element 3', kind: 'printing_id', blocking: true, text: 'OP16-001_p1',
            message: 'element 3 — OP16-001_p1 names a printing, not a card',
        },
        {
            position: 4, locus: 'element 4', kind: 'unknown_card', blocking: true, text: 'OP99-999',
            message: 'element 4 — OP99-999 is not in the card list',
        },
    ],
    preview: {
        leader: { card_number: 'OP12-081', name: 'Koala' }, copies: 1, main_copies: 0, numbers: 1,
        lines: [{ card_number: 'OP12-081', name: 'Koala', quantity: 1, section: 'leader', position: 2 }],
    },
});

const CLEAN = Object.freeze({
    ok: true,
    form: 'lines',
    name: null,
    diagnostics: [
        {
            position: 3, locus: 'line 3', kind: 'merged', blocking: false, text: '2xOP17-084',
            message: 'line 3 — OP17-084 is listed twice; the quantities are summed',
        },
    ],
    preview: {
        leader: { card_number: 'OP12-081', name: 'Koala' }, copies: 51, main_copies: 50, numbers: 14,
        lines: [
            { card_number: 'OP12-081', name: 'Koala', quantity: 1, section: 'leader', position: 1 },
            { card_number: 'OP17-084', name: 'Hack', quantity: 4, section: 'main', position: 2 },
        ],
    },
});

test('a diagnostic is placed by its served locus — element N for the array, line N for the lines', () => {
    const rows = reviewView(BLOCKED).diagnostics;
    assert.deepEqual(rows.map((row) => row.locus), ['element 3', 'element 4']);
    assert.equal(rows[0].message, 'OP16-001_p1 names a printing, not a card', 'the place is written apart, once');
    assert.equal(rows[0].text, 'OP16-001_p1');
    assert.equal(reviewView(CLEAN).diagnostics[0].locus, 'line 3');
    assert.equal(diagnosticView({ kind: 'empty_list', blocking: true, locus: null, message: 'The list is empty' })
        .locus, 'list', 'a diagnostic without a place reads « list »');
});

test('blocking and warning differ by sign and word, never by colour alone', () => {
    const blocking = diagnosticView(BLOCKED.diagnostics[0]);
    const warning = diagnosticView(CLEAN.diagnostics[0]);
    assert.deepEqual([blocking.mark, blocking.word, blocking.modifier], ['✕', 'Blocking', 'error']);
    assert.deepEqual([warning.mark, warning.word, warning.modifier], ['!', 'Warning', 'warning']);
});

test('the verdict line is the served ok, counted in words', () => {
    const blocked = reviewView(BLOCKED);
    assert.equal(blocked.ok, false);
    assert.equal(blocked.mark, '✕');
    assert.equal(blocked.title, 'The list does not apply — 2 blocking diagnostics');

    const clean = reviewView(CLEAN);
    assert.equal(clean.ok, true);
    assert.equal(clean.title, 'The list applies — 1 warning');
    assert.equal(reviewView({ ...CLEAN, diagnostics: [] }).title, 'The list applies');

    // Changing the payload changes the screen: the module never decides that a list applies.
    assert.equal(reviewView({ ...BLOCKED, ok: true }).ok, true);
});

test('the preview recopies the Leader and the counts, and lists the deck lines without the Leader', () => {
    const preview = previewView(CLEAN.preview);
    assert.deepEqual(preview.leader, { number: 'OP12-081', name: 'Koala' });
    assert.equal(preview.cards, 50);
    assert.equal(preview.summary, 'Leader OP12-081 · 50 cards · 14 card numbers');
    assert.deepEqual(preview.lines.map((line) => line.number), ['OP17-084']);
    assert.equal(previewView({ ...CLEAN.preview, leader: null, main_copies: 1, numbers: 1 }).summary,
        'No Leader · 1 card · 1 card number');
    assert.equal(previewView(null), null);
});

test('« Apply » opens only on an ok review of the text still in the field', () => {
    const text = '["koala","OP12-081"]';
    assert.equal(canApply({ text, review: CLEAN }, text), true);
    assert.equal(canApply({ text, review: BLOCKED }, text), false, 'a review that does not apply');
    assert.equal(canApply({ text, review: CLEAN }, `${text} `), false, 'an edit since the review');
    assert.equal(canApply(null, text), false, 'no review yet');
    assert.equal(canApply({ text, review: CLEAN }, text, { busy: true }), false, 'a request in flight');
    assert.equal(canApply({ text, review: CLEAN }, text, { writable: false }), false, 'a deck the user cannot write');
});

test('the gutter numbers the lines of the field — one for a JSON array on one line', () => {
    assert.equal(gutterText(''), '1');
    assert.equal(gutterText('["koala","OP12-081","OP17-084"]'), '1');
    assert.equal(gutterText('1xOP12-081\n4xOP17-084\n'), '1\n2\n3');
    assert.equal(gutterText(null), '1');
});

test('the served message keeps its text when it does not start with its place', () => {
    assert.equal(messageWithoutLocus({ locus: 'line 2', message: 'something else' }), 'something else');
    assert.equal(messageWithoutLocus({ locus: null, message: 'The list is empty' }), 'The list is empty');
});

test('under 1200 px the builder is in tabs, and the arrows move between them', () => {
    assert.equal(MEDIUM, 1200, 'the threshold of the theme (`max-width: 1199.98px`)');
    assert.equal(tierOf(1000), 'compact');
    assert.equal(tierOf(1199), 'compact');
    assert.equal(tierOf(1200), 'wide');
    const tabs = ['catalogue', 'deck'];
    assert.equal(nextTab(tabs, 'catalogue', 'ArrowRight'), 'deck');
    assert.equal(nextTab(tabs, 'deck', 'ArrowRight'), 'catalogue', 'wraps around');
    assert.equal(nextTab(tabs, 'catalogue', 'ArrowLeft'), 'deck');
    assert.equal(nextTab(tabs, 'deck', 'Enter'), 'deck');
});
