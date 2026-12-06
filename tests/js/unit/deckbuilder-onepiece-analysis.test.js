/*
 * `public/js/deckbuilder-onepiece/analysisview.js` — what the analysis drawer of the One Piece deck builder SHOWS
 * (one-piece E2/5.4), without a node of DOM.
 *
 * What is held: the three states are the server's (`analysed`, `never`, `refused`) and only the analysed one carries
 * numbers; the freshness and its causes are recopied, never derived from two revisions; a position is written as a
 * rank and its denominator, never a share or a grade; a KPI « not measured » says so with its reason. The placement
 * in the page is held by `tests/js/e2e/deck-build-onepiece-analysis.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import {
    analysisView, formatValue, handleText, kpiView, rankText, shownTab, tabsView,
} from '../../../public/js/deckbuilder-onepiece/analysisview.js';

/** The shape `OnePieceBuildAnalysisView::view()` serves, trimmed to two KPI. */
const ANALYSED = Object.freeze({
    status: 'analysed',
    revision: 3,
    refusal: null,
    analysis: {
        version: 1, algorithmVersion: '1.3', currentAlgorithmVersion: '1.3', computedAt: '2026-12-05T10:00:00+00:00',
        analysedRevision: 3, stale: false, staleBecause: [], onThePlay: true,
    },
    baseline: {
        deckCount: 6, generatedAt: '2026-11-23T01:01:16+00:00', algorithmVersion: '1.3', algorithmDrift: false,
        provenance: '6 liste(s) mesurée(s)',
    },
    families: [
        {
            label: 'Draw',
            kpis: [{
                id: 'opening_hand', status: null, reason: null, unsituated: 0,
                fields: [{
                    path: 'blocker.at_least_one', value: 0.712345678, atOrBelow: 4, of: 6, undefined: 0,
                    outsideRange: false, min: 0.5, median: 0.7, max: 0.9,
                }],
            }],
        },
        {
            label: 'Removal by effect',
            kpis: [{
                id: 'effect_removal', status: 'not_measured', reason: 'no_artifacts', unsituated: 2, fields: [],
            }],
        },
    ],
});

const copy = () => structuredClone(ANALYSED);

test('an analysed deck shows its families, KPI and positions as the server serves them', () => {
    const view = analysisView(copy());

    assert.equal(view.status, 'analysed');
    assert.equal(view.handle, 'Analysis up to date');
    assert.deepEqual(view.families.map((family) => family.label), ['Draw', 'Removal by effect']);
    assert.deepEqual(view.families[0].kpis[0].rows, [{
        path: 'blocker.at_least_one', value: '0.7123', rank: '4 / 6', range: '0.5 · 0.7 · 0.9', outside: false,
    }]);
    assert.match(view.baseline.text, /6 decks of the corpus baseline/);
    assert.equal(view.freshness.stale, false);
    assert.equal(view.freshness.text, 'Up to date');
});

test('a position is a rank and its denominator — never a share, never a grade', () => {
    assert.equal(rankText({ atOrBelow: 1, of: 6, undefined: 0 }), '1 / 6');
    assert.equal(rankText({ atOrBelow: 2, of: 4, undefined: 2 }), '2 / 4 (+2 without answer)');
    const outside = kpiView({ id: 'x', status: null, reason: null, unsituated: 0, fields: [{
        path: 'p', value: 12, atOrBelow: 6, of: 6, undefined: 0, outsideRange: true, min: 1, median: 2, max: 3,
    }] });
    assert.equal(outside.rows[0].rank, '6 / 6 · outside the corpus range');
    assert.doesNotMatch(JSON.stringify(analysisView(copy())), /%|good|bad|score/i);
});

test('the staleness is recopied with its causes, and the numbers stay shown marked as outdated', () => {
    const payload = copy();
    payload.analysis.stale = true;
    payload.analysis.staleBecause = ['deck', 'algorithm'];

    const view = analysisView(payload);

    assert.equal(view.handle, 'Analysis outdated');
    assert.equal(view.freshness.text,
        'Outdated — the deck changed since; the analysis code changed since');
    assert.equal(view.families.length, 2);
});

test('the staleness is never computed here: two revisions that differ do not make the view stale', () => {
    const payload = copy();
    payload.revision = 9;

    assert.equal(analysisView(payload).freshness.stale, false);
});

test('a refused deck shows its refusal and its reason, never numbers', () => {
    const payload = {
        ...copy(), status: 'refused', analysis: null, baseline: null, families: [],
        refusal: { code: 'no_leader', message: 'Le deck « x » n\'a pas de Leader (5.1.2, 2.2.3).' },
    };

    const view = analysisView(payload);

    assert.equal(view.handle, 'Analysis refused');
    assert.equal(view.refusal.code, 'no_leader');
    assert.deepEqual(view.families, []);
    assert.equal(view.freshness, null);
});

test('a deck never analysed says so', () => {
    const payload = { ...copy(), status: 'never', analysis: null, baseline: null, families: [] };

    assert.equal(handleText(payload), 'Analysis not computed');
    assert.deepEqual(analysisView(payload).families, []);
});

test('a KPI not measured says so with its reason, and what the baseline cannot situate is counted', () => {
    const view = analysisView(copy());

    assert.deepEqual(view.families[1].kpis[0].notes, [
        'not_measured — no_artifacts',
        '2 field(s) the baseline does not situate',
    ]);
    assert.equal(formatValue(null), '—');
});

test('one tab per family the server serves, in its order and under its label — nothing grouped here', () => {
    const tabs = tabsView(analysisView(copy()));

    assert.deepEqual(tabs.map((tab) => tab.label), ['Draw', 'Removal by effect']);
    assert.deepEqual(tabs.map((tab) => tab.id), ['family:Draw', 'family:Removal by effect']);
    assert.equal(tabs[0].family.kpis[0].id, 'opening_hand');
});

test('a mounted tab closes the bar, and stays in it for a refused or never analysed deck', () => {
    const mounted = [{ id: 'interactions', label: 'Interactions', mount: () => ({ reload() {} }) }];
    const refused = analysisView({
        ...copy(), status: 'refused', analysis: null, baseline: null, families: [],
        refusal: { code: 'no_leader', message: 'x' },
    });

    assert.deepEqual(tabsView(analysisView(copy()), mounted).map((tab) => tab.id),
        ['family:Draw', 'family:Removal by effect', 'interactions']);
    assert.deepEqual(tabsView(refused, mounted), [{ id: 'interactions', label: 'Interactions', mounted: true }]);
    assert.deepEqual(tabsView(refused), []);
});

test('the tab shown survives a re-read while it is served, and gives way to the first one otherwise', () => {
    const tabs = tabsView(analysisView(copy()));

    assert.equal(shownTab(tabs, 'family:Removal by effect'), 'family:Removal by effect');
    assert.equal(shownTab(tabs, 'family:Gone'), 'family:Draw');
    assert.equal(shownTab(tabs, null), 'family:Draw');
    assert.equal(shownTab([], 'family:Draw'), null);
});
