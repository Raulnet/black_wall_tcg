/*
 * `public/js/simulation/read.js` — ce que les écrans de campagnes lisent, commun à tous les jeux (cyberpunk E14/5.1).
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import {
    average, flattened, gamesOf, nested, placed, share, sideBySide, signed, standing, ticked,
} from '../../../public/js/simulation/read.js';

test('a rate is never written without its two counts, and no game gives no rate', () => {
    assert.equal(share(12, 40), '12 / 40 (30.0%)');
    assert.equal(share(1, 1500), '1 / 1,500 (0.1%)');
    assert.equal(share(0, 0), '0 / 0');
    assert.equal(average(123, 40), '123 / 40 = 3.08');
    assert.equal(average(0, 0), '0 / 0');
    assert.deepEqual([3, 0, -3].map(signed), ['+3', '0', '−3']);
});

test('a violation goes to its field or to the longest one above it, and none is lost', () => {
    const at = (path) => ({ path, message: path });
    const { fields, rest } = placed(['$.deck', '$.opponents', '$.behaviours.deck', '$.seeds'], [
        '$.opponents.lists[0]', '$.behaviours.deck', '$.seedsOfAnother', '$', '$.opponents',
    ].map(at));

    assert.deepEqual(fields.get('$.opponents').map(({ path }) => path), ['$.opponents.lists[0]', '$.opponents']);
    assert.equal(fields.get('$.behaviours.deck').length, 1);
    assert.equal(fields.get('$.deck').length, 0);
    assert.deepEqual(rest.map(({ path }) => path), ['$.seedsOfAnother', '$']);
});

test('settings go flat and back', () => {
    const settings = { maxThreads: 12, search: { playouts: null } };

    assert.deepEqual(flattened(settings), [['maxThreads', 12], ['search.playouts', null]]);
    assert.deepEqual(nested(flattened(settings)), settings);
    assert.deepEqual(flattened(null), []);
});

test('a written value waits when the engine applies another, and never when it said nothing', () => {
    const written = { maxThreads: 5, search: { playouts: null } };
    const applied = { serviceThreads: 1, maxThreads: 12, search: { playouts: null } };
    const waits = (rows) => rows.filter((row) => row.waits).map(({ key }) => key);

    assert.deepEqual(waits(sideBySide(written, applied)), ['maxThreads']);
    assert.deepEqual(sideBySide(written, applied).at(-1), {
        key: 'serviceThreads', written: undefined, applied: 1, waits: false,
    });
    assert.deepEqual(waits(sideBySide(written, null)), []);
    assert.deepEqual(waits(sideBySide(null, applied)), []);
});

test('a running campaign that nobody started names the worker', () => {
    assert.match(standing({ status: 'running', settings: null }).text, /no process has started it/);
    assert.equal(standing({ status: 'running', settings: null }).command, 'docker compose ps worker');
    assert.match(standing({ status: 'running', settings: {}, progress: null }).text, /nothing says how far it is/);
    assert.equal(standing({ status: 'running', settings: {}, progress: null }).command, 'docker compose ps worker');
    assert.match(standing({ status: 'failed', settings: {} }).command, /messenger:failed:show/);
    assert.equal(standing({ status: 'finished', settings: {} }), null);
});

test('a running campaign says its games done, a silent one since when, and a hole is no zero', () => {
    const at = '2026-12-27T14:03:59+00:00';
    const running = (progress) => ({ status: 'running', settings: {}, games: 7200, progress });

    assert.equal(gamesOf({ games: null, progress: null }), '—');
    assert.equal(gamesOf({ games: 7200, progress: null }), '7,200');
    assert.equal(gamesOf(running({ games: 0, at, silent: false })), '0 / 7,200');
    assert.equal(gamesOf(running({ games: 1200, at, silent: false })), '1,200 / 7,200');
    assert.equal(gamesOf(running({ games: 1200, at, silent: true })), '1,200 / 7,200, no news since 2026-12-27 14:03');

    assert.equal(standing(running({ games: 1200, at, silent: false })).command, undefined);
    assert.match(standing(running({ games: 1200, at, silent: true })).text, /since 2026-12-27 14:03.*probably stopped/);
    assert.equal(standing(running({ games: 1200, at, silent: true })).command, 'docker compose ps worker');
});

test('two campaigns at most are ticked, a third chases nobody', () => {
    assert.deepEqual(ticked([], 3, true), [3]);
    assert.deepEqual(ticked([3], 5, true), [3, 5]);
    assert.deepEqual(ticked([3, 5], 7, true), [3, 5]);
    assert.deepEqual(ticked([3, 5], 3, false), [5]);
});
