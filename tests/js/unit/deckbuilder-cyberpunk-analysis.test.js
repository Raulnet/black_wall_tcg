/*
 * `public/js/deckbuilder-cyberpunk/analysis*.js` — what is left to the browser of the analysis drawer of the Cyberpunk
 * TCG deck builder since its drawing comes from the server (cyberpunk E6/5.1, ADR 0633), without a node of DOM
 * (`make js-test`).
 *
 * What is held is « the JS renders and sends, it computes nothing »: the drawing is read as served HTML and a refusal
 * stays the project's envelope; the state line recopies the served state and causes; a refused, stale or
 * unauthenticated run says the server's answer; a tab only picks a served panel; the seat shown is one the drawing
 * publishes; « Analyse » posts the revision the screen holds and reads again; `data-goto` hands the served value over;
 * a view's button opens only the place of its own view, titled by what the server wrote (cyberpunk E7/5.1).
 * The placement is held by `tests/js/e2e/deck-build-cyberpunk-analysis.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { installGoto } from '../../../public/js/deckbuilder-cyberpunk/analysisgoto.js';
import { installRun } from '../../../public/js/deckbuilder-cyberpunk/analysisrun.js';
import { seatToShow, seatsOf } from '../../../public/js/deckbuilder-cyberpunk/analysisseat.js';
import { tabPlan } from '../../../public/js/deckbuilder-cyberpunk/analysistabs.js';
import { failureView, stateView } from '../../../public/js/deckbuilder-cyberpunk/analysisview.js';
import { viewOf, viewTitle } from '../../../public/js/deckbuilder-cyberpunk/analysisviews.js';
import { ApiError, createApi } from '../../../public/js/deckbuilder-cyberpunk/api.js';

/** A stand-in for a DOM node: its listeners, its text, its `disabled`. */
function node(text = '') {
    const listeners = {};

    return {
        textContent: text,
        disabled: false,
        addEventListener: (type, listener) => { listeners[type] = listener; },
        fire: (type, event) => listeners[type](event),
    };
}

test('the drawing is read as served HTML, without a write header; a refusal stays the JSON envelope', async () => {
    const calls = [];
    const answers = [
        { ok: true, status: 200, text: async () => '<div data-cp-drawing></div>' },
        { ok: false, status: 422, json: async () => ({ success: false,
            error: { code: 'ANALYSIS_REFUSED', message: 'Le deck a 2 Legends.', reason: 'legends', rule: '7.3' } }) },
    ];
    const api = createApi('/api/cyberpunk/decks/7', async (url, init) => {
        calls.push({ url, init });

        return answers.shift();
    });
    assert.equal(await api.drawing(), '<div data-cp-drawing></div>');
    assert.equal(calls[0].url, '/api/cyberpunk/decks/7/analysis/drawing');
    assert.equal(calls[0].init.method, 'GET');
    assert.equal(calls[0].init.headers.Accept, 'text/html');
    assert.equal(calls[0].init.headers['Idempotency-Key'], undefined);
    await assert.rejects(api.drawing(), (error) => {
        assert.ok(error instanceof ApiError);
        assert.deepEqual([error.status, error.code, error.rule, error.details.reason],
            [422, 'ANALYSIS_REFUSED', '7.3', 'legends']);

        return true;
    });
});

test('the run posts the revision the screen holds, without If-Match; a 409 keeps the served revision', async () => {
    const calls = [];
    const api = createApi('/api/cyberpunk/decks/7', async (url, init) => {
        calls.push({ url, init });

        return { ok: false, status: 409, json: async () => ({ success: false,
            error: { code: 'STALE_REVISION', message: 'stale', revision: 5 } }) };
    });
    await assert.rejects(api.runAnalysis(4), (error) => error.status === 409 && error.details.revision === 5);
    assert.equal(calls[0].url, '/api/cyberpunk/decks/7/analysis');
    assert.equal(calls[0].init.method, 'POST');
    assert.deepEqual(JSON.parse(calls[0].init.body), { revision: 4 });
    assert.equal(calls[0].init.headers['If-Match'], undefined);
});

test('the state line recopies the served state and causes; an unknown cause is written as served', () => {
    assert.deepEqual([stateView('none').text, stateView('none').stale], ['No stored analysis', false]);
    assert.equal(stateView('current').text, 'Up to date with the deck');
    const stale = stateView('stale', 'deck algorithm');
    assert.equal(stale.stale, true);
    assert.deepEqual(stale.causes, ['deck', 'algorithm']);
    assert.match(stale.text, /^Outdated — the deck changed since it was analysed; the analysis has changed/);
    assert.equal(stateView('stale', 'brand_new').text, 'Outdated — brand_new');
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

test('a tab picks a served panel: a family alone under the head, « Interactions » without it', () => {
    assert.deepEqual(tabPlan('summary'), { panel: 'summary', family: null, head: false });
    assert.deepEqual(tabPlan('legal'), { panel: 'legal', family: null, head: false });
    assert.deepEqual(tabPlan('cost'), { panel: 'families', family: 'cost', head: true });
    assert.deepEqual(tabPlan('inter'), { panel: 'families', family: 'inter', head: false });
});

test('the seat shown is one the drawing publishes; without a seat, none', () => {
    assert.deepEqual(seatsOf('first second'), ['first', 'second']);
    assert.deepEqual(seatsOf(undefined), []);
    assert.equal(seatToShow(['first', 'second'], 'second'), 'second');
    assert.equal(seatToShow(['first'], 'second'), 'first', 'a seat no longer published falls back to the first');
    assert.equal(seatToShow([], 'first'), null);
});

test('« Analyse » posts the revision held, then reads again; a 409 reloads before saying so', async () => {
    const button = node('Analyse');
    const log = [];
    let answer = null;
    installRun(button, {
        run: async (revision) => {
            log.push(`run ${revision}`);
            if (answer) {
                throw answer;
            }
        },
        revision: () => 12,
        onDone: async () => log.push('read'),
        onStale: async () => log.push('reload'),
        onMessage: (view) => log.push(view ? `say ${view.kind}` : 'clear'),
    });
    await button.fire('click');
    assert.deepEqual(log, ['clear', 'run 12', 'read']);
    assert.deepEqual([button.textContent, button.disabled], ['Analyse', false]);
    log.length = 0;
    answer = new ApiError('STALE_REVISION', 'stale', 409, null, null, { revision: 13 });
    await button.fire('click');
    assert.deepEqual(log, ['clear', 'run 12', 'reload', 'say stale']);
    log.length = 0;
    answer = new ApiError('ANALYSIS_REFUSED', 'no', 422);
    await button.fire('click');
    assert.deepEqual(log, ['clear', 'run 12', 'say refused'], 'a refusal reads nothing again');
});

test('data-goto hands the served value over; a Ctrl+click keeps the link\'s anchor', () => {
    const scope = node();
    scope.contains = () => true;
    const seen = [];
    installGoto(scope, (part) => seen.push(part));
    const link = { dataset: { goto: 'inter' } };
    let prevented = 0;
    const event = (extra) => ({ target: { closest: () => link }, button: 0, preventDefault: () => { prevented += 1; },
        ...extra });
    scope.fire('click', event({}));
    scope.fire('click', event({ ctrlKey: true }));
    scope.fire('click', { ...event({}), target: { closest: () => null } });
    assert.deepEqual(seen, ['inter']);
    assert.equal(prevented, 1);
});

test('a view\'s button opens only the place of its view, titled by the server (cyberpunk E7/5.1)', () => {
    const matrix = { dataset: { cpView: 'matrix' } };
    const sankey = { dataset: { cpView: 'sankey' } };
    const opener = { dataset: { cpViewOpen: 'matrix', cpViewTitle: 'Cards × keys' }, textContent: ' Open the matrix ' };
    assert.equal(viewOf(opener, matrix), 'matrix');
    assert.equal(viewOf(opener, sankey), null, 'a button never opens another view\'s place');
    assert.equal(viewOf(opener, null), null);
    assert.equal(viewOf({ dataset: {} }, matrix), null);
    assert.equal(viewTitle(opener), 'Cards × keys');
    assert.equal(viewTitle({ dataset: {}, textContent: ' Open the matrix ' }), 'Open the matrix');
});
