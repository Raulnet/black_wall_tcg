/*
 * `public/js/simulation-cyberpunk/valuesread.js` — les values d'une campagne lues de leur réponse (cyberpunk E16/5.1) :
 * les nombres servis passent tels quels, un trou n'est pas un zéro, un petit échantillon garde son point.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import {
    curves, hasAny, places, poolText, readingName, spoken, statistics, ticks, turnsOf, valueName, views, wholeAt,
} from '../../../public/js/simulation-cyberpunk/valuesread.js';

const plugin = (path) => JSON.parse(readFileSync(
    new URL(`../../../src/Plugin/CyberpunkTCG/Resources/${path}`, import.meta.url), 'utf8',
));
const stat = (mean, margin = 1, spread = 2) => ({ mean, margin, spread });
const point = (turn, percent, games = 10, raw = stat(3)) => ({ turn, games, repeats: 2, raw, percent });
const seat = (power) => ({
    aggregated: [{ turn: 1, games: 10, repeats: 2, percent: null }],
    values: [
        { value: 'value_card', unit: 'cartes', aggregated: true, points: [point(1, stat(100)), point(2, stat(110))] },
        { value: 'value_power', unit: 'Power', aggregated: true, points: power },
        { value: 'value_gig_share', unit: 'part, en %', aggregated: false, points: [point(1, stat(50))] },
    ],
    ownTurnEnd: [{ reading: 'handSize', points: [{ turn: 1, games: 10, repeats: 2, raw: stat(6) }] }],
    rivalTurnEnd: [{ reading: 'gigs', points: [] }],
});
const references = [
    { value: 'value_power', kind: 'campaigns_mean', first: [{ turn: 1, amount: 0, campaigns: 9, marks: 9 }], second: [] },
];
const box = { left: 0, top: 0, width: 300, height: 100 };

test('every value and every reading the plugin declares has its English name', () => {
    for (const { id } of plugin('Values/values.json').values) {
        assert.notEqual(valueName({ value: id, unit: 'unité' }).title, id);
    }
    for (const reading of plugin('Schema/ValuesReading.schema.json').$defs.Readings.properties.reading.enum) {
        assert.notEqual(readingName(reading).title, reading);
    }
    assert.deepEqual(valueName({ value: 'value_new', unit: 'X' }).title, 'value_new');
    assert.equal(valueName({ value: 'value_new', unit: 'X' }).unit, 'X');
});

test('a level gives its views, each named', () => {
    const variant = { deckHand: 'keep', opponentHand: null, first: 'deck' };
    const levels = {
        all: { games: 4 }, byOpponent: [{ signature: 'bbg', games: 4 }], byPosition: [{ position: 'second', games: 2 }],
        byVariant: [{ variant, games: 1 }],
    };
    const named = (level) => views({ levels }, level).map(({ key, label, games }) => [key, label, games]);

    assert.deepEqual(named('all'), [['all', 'All matches', 4]]);
    assert.deepEqual(named('byOpponent'), [['bbg', 'Against bbg', 4]]);
    assert.deepEqual(named('byPosition'), [['second', 'Played second', 2]]);
    assert.deepEqual(named('byVariant'), [['keep//deck', 'deck keeps · opponent decides · deck first', 1]]);
});

test('the scenario and its pool are said, and why there is none', () => {
    const pool = { kind: 'studied_decks', members: 2, campaigns: 2, withoutValues: 1, sharedSignatures: [] };
    const scenario = { name: 'nine', decks: ['yyr', 'bbg'], withoutSynthesis: 2 };
    const nine = poolText(pool, scenario, (list) => list.toUpperCase());
    assert.equal(nine.missing, false);
    assert.equal(nine.text, 'Scenario “nine”: its pool is the studied decks of 2 campaigns, this one included: YYR, BBG. Each campaign '
        + 'weighs the same, and their mean is 100% of the Power. 1 other campaign of the scenario counted no values. 2 other campaigns '
        + 'of the scenario have no result yet, or failed.');

    const own = { name: null, decks: ['yyr', 'ggy', 'rry'], withoutSynthesis: 0 };
    const alone = { ...pool, kind: 'deck_and_opponents', members: 3, campaigns: 1, withoutValues: 0 };
    assert.equal(poolText(alone, own).text, 'This campaign is its own scenario: its pool is yyr and 2 opponents, ggy, rry, as they '
        + 'played in this campaign. Each deck weighs the same, and their mean is 100% of the Power.');

    const shared = poolText({ ...alone, members: 0, campaigns: 0, sharedSignatures: ['rrg'] }, own);
    assert.equal(shared.missing, true);
    assert.match(shared.text, /It has no pool: several opponents share the signature rrg/);
    assert.match(poolText({ ...pool, members: 0 }, scenario).text, /no deck but this one has a Power/);
});

test('the curves of a view: the aggregated one, the named ones, then the detail, a series per seat', () => {
    const groups = curves([{ label: 'Deck', seat: seat([point(1, null)]) }, { label: '#7', seat: null }], references);

    assert.deepEqual(groups.named.map(({ id }) => id), ['value_card', 'value_power']);
    assert.deepEqual(groups.detail.map(({ id }) => id), ['value_gig_share']);
    assert.deepEqual(groups.ownTurnEnd.map(({ id }) => id), ['handSize']);
    assert.deepEqual(groups.rivalTurnEnd.map(({ id }) => id), ['gigs']);
    assert.equal(groups.named[0].reference, null);
    assert.equal(groups.named[1].reference, references[0]);
    assert.deepEqual(groups.named[0].series.map(({ label, points }) => [label, points.length]), [['Deck', 2], ['#7', 0]]);
    assert.equal(hasAny(groups.aggregated, 'percent'), false);
    assert.equal(hasAny(groups.named[1].series, 'percent'), false);
    assert.equal(hasAny(groups.named[1].series, 'raw'), true);
});

test('a reference of zero is a reference, and one that is not served is none', () => {
    assert.equal(wholeAt(references[0], 'first', 1).amount, 0);
    assert.equal(wholeAt(references[0], 'first', 2), null);
    assert.equal(wholeAt(references[0], 'second', 1), null);
    assert.equal(wholeAt(null, 'first', 1), null);
});

test('a gap cuts the line and has no point; the turns stay on the axis', () => {
    const series = [{ label: 'Deck', points: [
        point(1, stat(100)), point(2, stat(120)), point(3, null), point(4, stat(0)), point(6, stat(90)),
    ] }];
    const turns = turnsOf(series);
    const [drawn] = places(series, 'percent', turns, box, 100).series;

    assert.deepEqual(turns, [1, 2, 3, 4, 5, 6]);
    assert.deepEqual(drawn.points.map(({ turn }) => turn), [1, 2, 4, 6]);
    assert.deepEqual(drawn.lines.map((line) => line.length), [2, 1, 1]);
    assert.equal(drawn.points[2].y, 100, 'a served zero is drawn, on the axis');
    assert.deepEqual(turnsOf([{ label: 'Deck', points: [] }]), []);
});

test('a point of few games is drawn, smaller, and a margin beyond the chart is said', () => {
    const series = [{ label: 'Deck', points: [
        point(1, stat(100, 10), 200), point(2, stat(110, 900), 2), point(3, stat(105, null, null), 1),
    ] }];
    const { series: [drawn], ticks: marks, line } = places(series, 'percent', [1, 2, 3], box, 100);

    assert.deepEqual(drawn.points.map(({ size }) => size), [1, 0.01, 0.005]);
    assert.deepEqual(drawn.points.map(({ margin }) => margin?.beyond ?? null), [false, true, null]);
    assert.equal(marks.at(-1).value, 200, 'one margin of 900 does not crush the other points');
    assert.equal(line, 50);
    assert.equal(drawn.points[1].margin.high, 0);
    assert.equal(drawn.points[1].margin.low, 100);
});

test('two seats of one turn stand beside each other', () => {
    const series = ['Deck', 'Opponent'].map((label) => ({ label, points: [point(1, stat(100))] }));
    const { series: [deck, opponent], turns } = places(series, 'percent', [1], box);

    assert.ok(deck.points[0].x < turns[0].x && turns[0].x < opponent.points[0].x);
});

test('the axis goes from zero to a round number', () => {
    assert.deepEqual(ticks(116), [0, 25, 50, 75, 100, 125]);
    assert.deepEqual(ticks(100), [0, 20, 40, 60, 80, 100]);
    assert.deepEqual(ticks(0), [0, 1]);
    assert.deepEqual(ticks(0.3), [0, 0.1, 0.2, 0.3]);
});

test('a number is written as it is served, with its margin and its spread', () => {
    assert.equal(statistics(stat(116.0417, 11.6036, 22.1513), 'percent'), '116.0% ± 11.6 (22.2)');
    assert.equal(statistics(stat(1234.5, null, null), 'raw'), '1,234.50 ± — (—)');
    assert.equal(statistics(null, 'percent'), '—');
    assert.equal(statistics(undefined, 'raw'), '—');
});

test('a turn is read in words, its games included', () => {
    const series = [
        { label: 'Deck', points: [point(5, stat(116, 11.6, 22.2), 1200)] },
        { label: 'Opponent', points: [point(5, null, 1)] },
        { label: '#7', points: [] },
    ];

    assert.deepEqual(spoken(series, 'percent', 5), [
        'Deck: 116.0% ± 11.6%, spread 22.2%, 1,200 games',
        'Opponent: no percentage, a reference is missing (1 game)',
        '#7: no game reached it',
    ]);
});
