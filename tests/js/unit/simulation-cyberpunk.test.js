/*
 * `public/js/simulation-cyberpunk/read.js` — une campagne Cyberpunk lue (cyberpunk E14/5.1), sur la synthèse que le
 * moteur rend dans son propre test (`native/cyberpunk/tests/campaign-vector.json`).
 */

import { readFileSync } from 'node:fs';
import test from 'node:test';
import assert from 'node:assert/strict';

import {
    byGames, composed, describe, gamesPerDeal, handLabel, handRow, isImposed, leftOut, losses, MEASURES, namedShape,
    namedVariant, pair, rowNames, seatedLabel, shapeLabel, variantLabel,
} from '../../../public/js/simulation-cyberpunk/read.js';

const { configuration, synthesis } = JSON.parse(
    readFileSync(new URL('../../../native/cyberpunk/tests/campaign-vector.json', import.meta.url), 'utf8'),
);
const names = { lists: { yyr: 'YYR' }, cards: { 'sketchy-ripper': 'Sketchy Ripper' } };
const eight = ['keep', 'mulligan'].flatMap((deckHand) => ['keep', 'mulligan'].flatMap((opponentHand) => (
    ['deck', 'opponent'].map((first) => ({ deckHand, opponentHand, first })))));

test('the fields compose the configuration the engine played, key by key', () => {
    const { deck, opponents, behaviours, seeds, variants, synthesis: parts, threads } = configuration;
    const fields = { deck, by: 'lists', lists: opponents.lists, signature: 'bbb', behaviours, seeds, variants, synthesis: parts, threads };

    assert.deepEqual(composed(fields), configuration);
    assert.deepEqual(composed({ ...fields, by: 'signature' }).opponents, { signature: 'bbb' });
});

test('a configuration in short names its lists, and a list without a name keeps its own', () => {
    assert.deepEqual(describe(configuration, names), {
        title: 'YYR vs ola_rry, gig_control_ggy, ideal_blue_mono_bbb',
        detail: '3 seeds · 4 variants · baseline vs random',
    });
    const alone = { ...configuration, opponents: { signature: 'bbg' }, seeds: 1, variants: [eight[1]] };
    assert.deepEqual(describe(alone, names), {
        title: 'YYR vs every bbg list',
        detail: '1 seed · deck keeps · opponent keeps · opponent first · baseline vs random',
    });
});

test('a variant that imposes nothing says who decided, and the position it gave', () => {
    const free = { deckHand: null, opponentHand: null, first: null, position: 'second' };

    assert.equal(eight.filter(isImposed).length, 8);
    assert.equal(isImposed(free), false);
    assert.equal(variantLabel(free), 'deck decides · opponent decides · first player decided');
    assert.equal(seatedLabel(free), 'deck decides · opponent decides · first player decided · played second');
    assert.equal(seatedLabel({ ...eight[0], position: 'first' }), 'deck keeps · opponent keeps · deck first');
});

test('keeping and changing are compared only when every start is played both ways', () => {
    assert.equal(gamesPerDeal({ variants: eight }, 'first', 3), 6, 'three lists, two answers of the opponent');
    assert.equal(gamesPerDeal({ variants: eight }, 'second', 1), 2);
    assert.equal(gamesPerDeal({ variants: eight.slice(1) }, 'first', 1), null, 'one start is not played both ways');
    assert.equal(gamesPerDeal(configuration, 'first', 1), null, 'a variant leaves a choice free');
    assert.equal(gamesPerDeal({ variants: eight.filter(({ first }) => first === 'deck') }, 'second', 1), null);
});

test('the gap of a hand is its changed wins minus its kept wins, over its kept games', () => {
    const row = { kept: { games: 12, wins: 5 }, mulliganed: { games: 12, wins: 8 }, received: { games: 4, wins: 1 } };

    assert.deepEqual(handRow(row, 6).gap, { wins: 3, games: 12, deals: 2 });
    assert.deepEqual(handRow(row, 6).played, { games: 16, wins: 6 });
    assert.equal(handRow(row, null).gap, null);
    assert.equal(handRow({ ...row, kept: { games: 0, wins: 0 } }, 6).gap, null);
});

test('no row of a real synthesis is dropped, and what is played makes the games of the position', () => {
    for (const opponent of synthesis.opponents) {
        for (const position of ['first', 'second']) {
            const { games, wins, openingHand, measures } = opponent[position];
            assert.ok(losses(opponent[position]) >= 0);
            assert.deepEqual(Object.keys(measures).sort(), Object.keys(MEASURES).sort());
            for (const grain of ['shapes', 'hands']) {
                const rows = byGames(openingHand[grain]).map((row) => handRow(row, null).played);
                assert.equal(rows.length, openingHand[grain].length);
                assert.equal(rows.reduce((sum, row) => sum + row.games, 0), games);
                assert.equal(rows.reduce((sum, row) => sum + row.wins, 0), wins);
            }
        }
    }
});

test('a shape and a hand are written with their copies', () => {
    assert.equal(shapeLabel({ units: 3, gears: 1, programs: 2 }), '3 Units · 1 Gear · 2 Programs');
    assert.equal(handLabel(['sketchy-ripper', 'sketchy-ripper', 'unknown-card'], names), '2× Sketchy Ripper · unknown-card');
});

test('a path of the comparison gives back its rows, its pairs, and zero when absent', () => {
    const counts = {
        'opponents[bbg].first.games': [8, 4],
        'opponents[bbg].first.openingHand.shapes[3/1/2].kept.games': [2, 0],
        'opponents[yyr].first.games': [0, 4],
        'opponents[bbg].variants.results[keep/null/null/second].games': [1, 1],
    };

    assert.deepEqual(rowNames(counts, 'opponents'), ['bbg', 'yyr']);
    assert.deepEqual(rowNames(counts, 'opponents[bbg].first.openingHand.shapes').map(namedShape), [
        { units: 3, gears: 1, programs: 2 },
    ]);
    assert.deepEqual(rowNames(counts, 'opponents[bbg].variants.results').map(namedVariant), [
        { deckHand: 'keep', opponentHand: null, first: null, position: 'second' },
    ]);
    assert.deepEqual(rowNames(counts, 'opponents[yyr].variants.results'), []);
    assert.deepEqual(pair(counts, 'opponents[bbg].first.games'), [8, 4]);
    assert.deepEqual(pair(counts, 'opponents[yyr].second.games'), [0, 0]);
});

test('what is not compared is said with its reason, a part this screen does not know included', () => {
    const [measures, hands, values, unknown] = leftOut(['measures', 'openingHand.hands', 'values', 'combos']);

    assert.match(measures, /^the four measures: only one/);
    assert.match(hands, /^the exact hands: .*read them in each/);
    assert.match(values, /^the values of both seats: only one/);
    assert.match(unknown, /^combos: /);
});
