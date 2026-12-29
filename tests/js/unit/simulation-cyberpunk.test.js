/*
 * `public/js/simulation-cyberpunk/read.js` — une campagne Cyberpunk lue (cyberpunk E14/5.1), sur la synthèse que le
 * moteur rend dans son propre test (`native/cyberpunk/tests/campaign-vector.json`).
 */

import { readFileSync } from 'node:fs';
import test from 'node:test';
import assert from 'node:assert/strict';

import {
    byGames, byTurn, composed, describe, estimate, gamesPerDeal, handLabel, handRow, isImposed, leftOut, linkLabels, losses, MEASURES, namedShape,
    namedVariant, pair, rowNames, seatedLabel, shapeLabel, suiteLabel, suitesBy, suitesOfBoth, variantLabel, wayLabel,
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

test('an estimate is written with its decisions and its playouts, and none tried is not 0%', () => {
    assert.equal(estimate({ decisions: 2, playouts: 41, won: 11, drawn: 0, estimates: 12500 }), '62.5% · 2 decisions · 41 playouts');
    assert.equal(estimate({ decisions: 1, playouts: 1, won: 0, drawn: 0, estimates: 0 }), '0.0% · 1 decision · 1 playout');
    assert.equal(estimate({ decisions: 0, playouts: 0, won: 0, drawn: 0, estimates: 0 }), '—');
});

test('the searched choices of a real synthesis are all there, turn by turn', () => {
    const searched = JSON.parse(
        readFileSync(new URL('../../../native/cyberpunk/tests/campaign-search-vector.json', import.meta.url), 'utf8'),
    ).synthesis;
    const { choices, requests } = searched.opponents[0].first.search.opponent;
    const turns = byTurn(choices);

    assert.deepEqual(turns.flatMap(([, rows]) => rows), choices);
    assert.equal(new Set(turns.map(([turn]) => turn)).size, turns.length);
    assert.equal(choices.reduce((sum, { chosen }) => sum + chosen.decisions, 0),
        requests.reduce((sum, { decisions }) => sum + decisions, 0));
});

const combos = JSON.parse(
    readFileSync(new URL('../../../src/Plugin/CyberpunkTCG/document/engine/combos-example.json', import.meta.url), 'utf8'),
);

test('the combos of the contract are ranked by what they dig, and none is dropped', () => {
    const { suites } = combos.deck.graph;
    const two = suitesBy(suites, 'value', 2);

    assert.deepEqual(two.map(({ value }) => value.total), [43, 38, 30, 23, 15, 13, 10, 5]);
    assert.equal(suiteLabel(two[0].cards, names), '6th-street-recruits → zetatech-faceplate');
    for (const order of ['value', 'mean', 'games', 'gap']) {
        assert.equal(suitesBy(suites, order).length, suites.length);
    }
    assert.equal(suitesBy(suites, 'mean', 2)[1].value.total, 43, '43 over two games comes after 23 over one');
    const [widest] = suitesBy(suites, 'gap', 2);
    assert.equal(widest.gap.total / widest.games, 3, 'the widest gap a combo may have');
});

test('a play nobody played is ranked last, whatever the order, and breaks none', () => {
    const { suites } = combos.deck.graph;
    const unplayed = { ...suites[0], games: 0, value: { total: 0, inWins: 0 }, gap: { total: 0, inWins: 0 } };

    for (const order of ['mean', 'gap', 'games']) {
        const ranked = suitesBy([unplayed, ...suites, unplayed], order);
        assert.deepEqual(ranked.slice(-2), [unplayed, unplayed], order);
        assert.deepEqual(ranked.slice(0, -2), suitesBy(suites, order), order);
    }
});

test('a way says the turn where nothing was played', () => {
    assert.equal(wayLabel([['sketchy-ripper', 'sketchy-ripper'], [], ['yyr']], names), '2× Sketchy Ripper | nothing | yyr');
});

test('a suite only one campaign writes is counted apart, never as a zero', () => {
    const { suites } = combos.deck.graph;
    const { pairs, alone } = suitesOfBoth(suites.slice(0, 10), suites.slice(4, 20));

    assert.equal(pairs.length, 6);
    assert.ok(pairs.every(([one, other]) => one.cards.join() === other.cards.join()));
    assert.deepEqual(alone, [4, 10]);
});

const { combos: chains } = JSON.parse(
    readFileSync(new URL('../../../src/Plugin/CyberpunkTCG/document/engine/chains-example.json', import.meta.url), 'utf8'),
);

test('the links of a chain are said card by card, whichever acted', () => {
    const cards = ['yyr', 'sketchy-ripper', 'yyr'];
    const links = [
        { from: 0, to: 1, form: 'played' }, { from: 1, to: 0, form: 'equipped' },
        { from: 2, to: 0, form: 'targeted' }, { from: 1, to: 2, form: 'triggered' },
    ];

    assert.deepEqual(linkLabels({ cards, links }, names), [
        'Sketchy Ripper (2) played by yyr (1)', 'Sketchy Ripper (2) equipped to yyr (1)',
        'yyr (1) targeted by yyr (3)', 'yyr (3) triggered by Sketchy Ripper (2)',
    ]);
});

test('the same cards linked otherwise are another chain in the two campaigns', () => {
    const { suites } = chains.deck.chains;
    const [first, ...rest] = suites;
    const otherwise = [{ ...first, links: [{ from: 0, to: 1, form: 'played' }] }, ...rest];

    assert.equal(suites.length, 9);
    assert.deepEqual(suitesOfBoth(suites, suites).alone, [0, 0]);
    assert.deepEqual(suitesOfBoth(suites, otherwise).alone, [1, 1]);
});

test('what is not compared is said with its reason, a part this screen does not know included', () => {
    const [measures, hands, values, combos, unknown] = leftOut(['measures', 'openingHand.hands', 'values', 'combos', 'plans']);

    assert.match(measures, /^the four measures: only one/);
    assert.match(hands, /^the exact hands: .*read them in each/);
    assert.match(values, /^the values of both seats: only one/);
    assert.match(combos, /^the combos: .*not in the same points/);
    assert.match(unknown, /^plans: only one/);
    assert.match(leftOut(['search.opponent'])[0], /^the searches of the opponent: only one/);
});
