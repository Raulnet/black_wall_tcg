/*
 * Les valeurs, les marques et les durées, à l'écran (one-piece E6/4.14) : ce que la E5/4.21 sert — `power` et `cost`
 * avec leur durée, `mark` (un par `modifies`), `expire` coupé par ce qui tombe, `rest` et `ready` d'un effet — devient
 * une suite de primitives ; le rendu direct pose, depuis `effects[]` et `resolution.activated`, les étiquettes que
 * l'animation laisse. Une suite par genre et par valeur de `modifies`, chaque durée d'`EffectDuration` écrite.
 *
 * Les formes sont celles des exemples servis de la fiche E5/4.21 (section « Pour l'écran ») : la puissance `-3000` de
 * `OP17-087`, le coût `-3` d'`OP09-083`, le `[Rush]` d'`EB04-030`, l'interdiction d'attaquer d'`OP14-118`, les `[Jouée]`
 * d'un joueur annulés par `OP09-081`, le `[Une fois par tour]` utilisé. Le DOM n'est pas ici : l'e2e
 * `session-onepiece-values.spec.js` le tient.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readStep, readValues } from '../../../public/js/session-onepiece/board-read.js';
import { KNOWN_UNPLAYED, MOVE_KINDS, planStep, playStep } from '../../../public/js/session-onepiece/board-step.js';
import { DURATIONS, KEYWORDS, LASTING, MARKED, VERBS, calcHtml, cardMarks, cardValuesHtml, flagHtml, formOf,
    lastingOf, markKey, markLabel, negatedOf, playerMarks, playerValuesHtml, untilHtml, valueText } from
    '../../../public/js/session-onepiece/board-values.js';
import { cardTextHtml, effectInPlayHtml } from '../../../public/js/session-onepiece/board-effect.js';
import { cardHtml, powerTrend, slotHtml } from '../../../public/js/session-onepiece/board-view.js';
import { boardText } from '../../../public/js/session-onepiece/board-text.js';

function messages(locale) {
    const file = new URL(`../../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_board+intl-icu.${locale}`
        + '.yaml', import.meta.url);
    const out = {};
    for (const line of readFileSync(file, 'utf8').split('\n')) {
        const match = line.match(/^([a-z_.]+): "(.*)"$/);
        if (match) {
            out[match[1]] = match[2].replace(/\\(["\\])/g, '$1');
        }
    }

    return out;
}

const EN = boardText(messages('en'));
const FR = boardText(messages('fr'));

const CATALOGUE = {
    'OP16-001': { name: 'Leader A', category: 'leader', power: 5000 },
    'OP15-001': { name: 'Leader B', category: 'leader', power: 5000 },
    'OP17-087': { name: 'Guard', category: 'personnage', power: 4000, cost: 4, text: 'Blocker' },
    'OP09-083': { name: 'Pricey', category: 'personnage', power: 6000, cost: 7 },
    'EB04-030': { name: 'Runner', category: 'personnage', power: 3000, cost: 3 },
};

const card = (id, number, extra = {}) => ({ id, card: number, arrived: 0, ...extra });

/**
 * Le rang reçu : chaque siège a son Leader et les cartes de `zones` ; `effects` les effets en cours, `activated` les
 * `[Une fois par tour]` utilisés, `derived` les valeurs servies, `forSeat` le siège qui regarde.
 */
function served({ forSeat = 0, step, zones = [{}, {}], effects = [], activated = [], derived = {}, turn = 5 } = {}) {
    const seat = (position) => ({ seat: position, don: [],
        zones: { deck: [], hand: [], trash: [], stage: [], character: [], life: [],
            leader: [card(`s${position}-c00`, position === 0 ? 'OP16-001' : 'OP15-001')], ...zones[position] } });

    return {
        sequence: step.sequence,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat,
            sequence: step.sequence,
            state: { turn, phase: 'main', activeSeat: 0, firstPlayer: 0, battle: null, seats: [seat(0), seat(1)],
                effects, resolution: activated.length > 0 ? { activated } : null },
            awaiting: null, advance: true, outcome: null, step: { kind: 'imposed', seat: null, ...step }, journal: [],
            legalActions: [], derived,
        },
    };
}

function plan(data) {
    const model = readBoard(data, data.projection.forSeat);

    return planStep(readStep(data), model, model.viewer);
}

const ops = (beats) => beats.map((beat) => beat.map((call) => call.op));

const GUARD = { character: [card('s0-c27', 'OP17-087')] };
const POWER = { seat: 1, source: { card: 's1-c40', effect: 't1' }, modifies: 'power', amount: -3000,
    cards: ['s0-c27'], until: 'this_turn' };
const RUSH = { seat: 1, source: { card: 's1-c25', effect: 't1' }, modifies: 'keyword', amount: 0, keyword: 'rush',
    cards: ['s1-c25'], until: 'this_turn' };
const NO_ATTACK = { seat: 0, source: { card: 's0-c30', effect: 't0' }, modifies: 'cannot', amount: 0, verb: 'attack',
    cards: ['s1-c39'], until: 'this_turn' };
const NEGATE_PLAYER = { seat: 0, source: { card: 's0-c31', effect: 't1' }, modifies: 'negate', amount: 0,
    window: 'on_play', cards: [], until: 'until_end_of_opponents_next_turn', player: 1 };

/* ------------------------------------------------------------------------------------------------- vocabulaire */

test('`cost` et `mark` se jouent depuis la 4.14 ; `choose` se joue depuis la 4.16', () => {
    assert.ok(MOVE_KINDS.includes('cost') && MOVE_KINDS.includes('mark'));
    // `choose` (E5/4.23) se joue depuis la 4.16 : la liste est vide.
    assert.deepEqual(KNOWN_UNPLAYED, []);
    assert.deepEqual(MARKED, ['keyword', 'cannot', 'negate', 'can', 'deferred', 'once_per_turn']);
});

test('`effects[]` lu tel que servi : le nom pris à `keyword`, `window` ou `verb`, la base fixée, le joueur', () => {
    const values = readValues([POWER, RUSH, NO_ATTACK, NEGATE_PLAYER,
        { seat: 0, source: {}, modifies: 'base_power', amount: 0, cards: ['s0-c27'], until: 'this_turn' },
        { seat: 0, source: {}, modifies: 'power', count: 'x', cards: ['s0-c27'], until: 'this_turn' }]);
    assert.deepEqual(values.map((one) => [one.modifies, one.name, one.amount, one.set, one.player]), [
        ['power', null, -3000, null, null], ['keyword', 'rush', 0, null, null], ['cannot', 'attack', 0, null, null],
        ['negate', 'on_play', 0, null, 1], ['base_power', null, null, 0, null], ['power', null, null, null, null]]);
    assert.deepEqual(values[3].cards, []);
});

test('un `mark` servi : ses cartes `{card}` lues par identité, `modifies`, `name`, `until`, `player` recopiés', () => {
    const step = readStep(served({ step: { sequence: 66, moves: [{ kind: 'mark', seat: 1,
        cards: [{ card: 's1-c25' }], modifies: 'keyword', name: 'rush', until: 'this_turn' }] } }));
    const [move] = step.moves;
    assert.deepEqual([move.cards, move.modifies, move.name, move.until, move.player],
        [['s1-c25'], 'keyword', 'rush', 'this_turn', null]);
});

/* ---------------------------------------------------------------------------------------------------- power */

test('`power` d’un effet (rang 304) : la puissance servie, l’écart signé, la durée, le numéro, un temps à lui', () => {
    const data = served({ step: { sequence: 304, moves: [{ kind: 'power', seat: 1, card: 's0-c27', amount: -3000,
        until: 'this_turn' }] }, zones: [GUARD, {}], effects: [POWER], derived: { 's0-c27': { power: 1000 } } });
    const beats = plan(data);
    assert.deepEqual(ops(beats), [['power']]);
    const [[call]] = beats;
    assert.deepEqual([call.card, call.amount, call.power, call.until, call.number, call.lasting],
        ['s0-c27', -3000, 1000, 'this_turn', 'OP17-087', []]);
    assert.equal(calcHtml(call, 'Guard', EN), 'Guard: −3000 · this turn');
    assert.equal(calcHtml(call, 'Guard', FR), 'Guard : −3000 · ce tour');
});

test('`power` fixée (5.2.11) : « = 0 », sans écart chiffré ; le Contre d’un Personnage garde son panneau (`quiet`)', () => {
    assert.equal(valueText({ modifies: 'base_power', amount: null, set: 0 }, EN), '= 0');
    const counter = served({ step: { sequence: 32, kind: 'counter', moves: [{ kind: 'power', seat: 0, card: 's0-c00',
        amount: 2000, until: 'this_battle' }] }, derived: { 's0-c00': { power: 7000 } } });
    const [[call]] = plan(counter);
    assert.equal(call.quiet, true);
});

test('`power` dans un pas `partial` : posé sans voyage, comme une carte', () => {
    const data = served({ step: { sequence: 304, partial: true, moves: [{ kind: 'power', seat: 1, card: 's0-c27',
        amount: -3000, until: 'this_turn' }] }, zones: [GUARD, {}] });
    assert.deepEqual(plan(data), []);
});

/* ----------------------------------------------------------------------------------------------------- cost */

test('`cost` (rang 268) : le coût servi de la carte, l’écart signé, « Cost −3 · this turn » au panneau', () => {
    const data = served({ step: { sequence: 268, moves: [{ kind: 'cost', seat: 0, card: 's1-c46', amount: -3,
        until: 'this_turn' }] }, zones: [{}, { character: [card('s1-c46', 'OP09-083')] }], derived: {
        's1-c46': { power: 6000, cost: 4 } } });
    const [[call]] = plan(data);
    assert.deepEqual([call.op, call.card, call.amount, call.cost, call.until, call.number],
        ['cost', 's1-c46', -3, 4, 'this_turn', 'OP09-083']);
    assert.equal(calcHtml(call, 'Pricey', EN), 'Pricey: Cost −3 · this turn');
    assert.equal(calcHtml(call, 'Pricey', FR), 'Pricey : Coût −3 · ce tour');
});

test('`cost` d’une carte cachée (la main adverse) : nommée par sa place, sans numéro', () => {
    const data = served({ step: { sequence: 9, moves: [{ kind: 'cost', seat: 0, card: 's1-hand-02', hidden: true,
        amount: -1, until: 'this_turn' }] } });
    const [[call]] = plan(data);
    assert.deepEqual([call.card, call.number, call.cost], ['s1-hand-02', null, null]);
});

test('le coût courant du rendu direct : la pastille en main et l’étiquette « Cost N » du terrain, s’il diffère', () => {
    const data = served({ step: { sequence: 1, moves: [] }, zones: [{ hand: [card('s0-c50', 'OP09-083')] },
        { character: [card('s1-c46', 'OP09-083')] }], derived: { 's0-c50': { cost: 6, power: 6000 },
        's1-c46': { cost: 4, power: 6000 } } });
    const model = readBoard(data, 0);
    const hand = cardHtml(model.seats[0].hand.cards[0], CATALOGUE, EN, { chips: true });
    assert.match(hand, /<span class="op-cost is-down">6<\/span>/);
    const field = model.seats[1].characters[0];
    assert.match(cardValuesHtml(model, field, CATALOGUE['OP09-083'], EN), /data-cost>Cost <b>4<\/b>/);
    const same = { ...field, cost: 7 };
    assert.equal(cardValuesHtml(model, same, CATALOGUE['OP09-083'], EN), '');
});

/* ----------------------------------------------------------------------------------------------------- mark */

test('`mark` `keyword` (rang 66) : l’étiquette du mot-clef sur la carte, dans les deux langues', () => {
    const data = served({ step: { sequence: 66, moves: [{ kind: 'mark', seat: 1, cards: [{ card: 's1-c25' }],
        modifies: 'keyword', name: 'rush', until: 'this_turn' }] }, zones: [{}, { character: [card('s1-c25',
        'EB04-030')] }], effects: [RUSH] });
    const [[call]] = plan(data);
    assert.deepEqual([call.op, call.cards, call.modifies, call.name, call.player], ['mark', ['s1-c25'], 'keyword',
        'rush', null]);
    assert.equal(markLabel(call, EN), '[Rush]');
    assert.equal(markLabel(call, FR), '[Initiative]');
    for (const keyword of KEYWORDS) {
        assert.notEqual(markLabel({ modifies: 'keyword', name: keyword }, FR), keyword, keyword);
    }
});

test('`mark` `cannot` : un bouclier pour « ne peut pas être épuisé / K.O. », un verrou pour le reste', () => {
    assert.equal(formOf('cannot', 'rest'), 'shield');
    assert.equal(formOf('cannot', 'ko_by_opponents'), 'shield');
    assert.equal(formOf('cannot', 'attack'), 'lock');
    assert.equal(formOf('cannot', 'set_active'), 'lock');
    assert.equal(markLabel({ modifies: 'cannot', name: 'attack' }, EN), 'Lock · cannot attack');
    assert.equal(markLabel({ modifies: 'cannot', name: 'ko' }, FR), 'Bouclier · ne peut pas être mis K.O.');
    assert.equal(markLabel({ modifies: 'cannot', name: 'set_active' }, EN), 'Lock · cannot become active');
    for (const verb of VERBS) {
        assert.doesNotMatch(markLabel({ modifies: 'cannot', name: verb }, EN), /_/, verb);
    }
    // Un verbe que le pool ne nomme pas s'imprime tel que servi.
    assert.equal(markLabel({ modifies: 'cannot', name: 'fly' }, EN), 'Lock · cannot fly');
});

test('`mark` `negate` : « Effect negated » pour une carte, la fenêtre nommée pour les `[Jouée]` d’un joueur', () => {
    assert.equal(markLabel({ modifies: 'negate', name: 'all' }, EN), 'Effect negated');
    assert.equal(markLabel({ modifies: 'negate', name: 'all' }, FR), 'Effet annulé');
    assert.equal(markLabel({ modifies: 'negate', name: 'on_play' }, EN), '<span class="op-kw">On Play</span> negated');
});

test('`mark` sur un JOUEUR (rang 85, ADR 0456 point 3) : `player`, aucune carte ; l’étiquette sur son Leader', () => {
    const data = served({ step: { sequence: 85, moves: [{ kind: 'mark', seat: 0, cards: [], modifies: 'negate',
        name: 'on_play', until: 'until_end_of_opponents_next_turn', player: 1 }] }, effects: [NEGATE_PLAYER] });
    const [[call]] = plan(data);
    assert.deepEqual([call.player, call.cards], [1, []]);
    const model = readBoard(data, 0);
    assert.deepEqual(playerMarks(model, 1).map(markKey), ['negate:on_play']);
    assert.deepEqual(playerMarks(model, 0), []);
    assert.equal(playerValuesHtml(model, 1, EN), '<span class="op-until op-until--top" data-player-mark="negate"'
        + ' data-mark-key="negate:on_play">'
        + '<span class="op-kw">On Play</span> negated · until the end of your opponent&#39;s next turn</span>');
});

test('`mark` `can` et `deferred` : « Can attack », « At the end of this turn: pending » sur le joueur', () => {
    assert.equal(markLabel({ modifies: 'can', name: 'attack' }, EN), 'Can attack');
    assert.equal(markLabel({ modifies: 'deferred', name: 'at_end_of_turn' }, EN), 'At the end of this turn: pending');
    assert.equal(markLabel({ modifies: 'deferred', name: 'at_end_of_turn' }, FR), 'À la fin de ce tour : en attente');
    const data = served({ step: { sequence: 174, moves: [{ kind: 'mark', seat: 0, cards: [], modifies: 'deferred',
        name: 'at_end_of_turn', until: 'this_turn', player: 0 }] }, effects: [{ seat: 0, source: {},
        modifies: 'deferred', amount: 0, window: 'at_end_of_turn', cards: [], until: 'this_turn', player: 0 }] });
    assert.deepEqual(ops(plan(data)), [['mark']]);
    assert.match(playerValuesHtml(readBoard(data, 0), 0, EN), /data-player-mark="deferred"/);
});

test('`mark` `once_per_turn` (rang 211, ADR 0456 point 5) : joué aussi dans un rang `partial`, « 1×/turn · used »', () => {
    const data = served({ step: { sequence: 211, kind: 'activate_effect', partial: true, moves: [{ kind: 'mark',
        seat: 0, cards: [{ card: 's0-c38' }], modifies: 'once_per_turn', name: 't1', until: 'this_turn' }] },
    zones: [{ character: [card('s0-c38', 'EB04-030')] }, {}], activated: [{ card: 's0-c38', effect: 't1' }] });
    assert.deepEqual(ops(plan(data)), [['mark']]);
    assert.equal(markLabel({ modifies: 'once_per_turn', name: 't1' }, EN), '1×/turn · used');
    const model = readBoard(data, 0);
    assert.deepEqual(cardMarks(model, 's0-c38').map(markKey), ['once_per_turn:t1']);
});

test('`activated` : une entrée `end_of_your_turn:` n’est pas un `[Une fois par tour]` et ne marque rien', () => {
    const data = served({ step: { sequence: 1, moves: [] }, activated: [{ card: 's0-c00', effect: 'end_of_your_turn:t0' }] });
    assert.deepEqual(cardMarks(readBoard(data, 0), 's0-c00'), []);
});

/* --------------------------------------------------------------------------------------------------- expire */

test('`expire` `power` (fin de tour) : la puissance servie, comme à la 4.9, et `modifies` en plus', () => {
    const data = served({ step: { sequence: 310, moves: [{ kind: 'phase', phase: 'end' }, { kind: 'expire', seat: 1,
        cards: ['s0-c27'], modifies: 'power' }] }, zones: [GUARD, {}], derived: { 's0-c27': { power: 4000 } } });
    const beats = plan(data);
    assert.deepEqual(ops(beats), [['phase'], ['expire']]);
    assert.deepEqual([beats[1][0].modifies, beats[1][0].cards[0].power], ['power', 4000]);
});

test('`expire` d’une marque : ce que la carte garde (`keep`) — une autre marque du même genre reste', () => {
    const still = { ...RUSH, keyword: 'blocker' };
    const data = served({ step: { sequence: 70, moves: [{ kind: 'expire', seat: 1, cards: ['s1-c25'],
        modifies: 'keyword' }] }, zones: [{}, { character: [card('s1-c25', 'EB04-030')] }], effects: [still] });
    const [[call]] = plan(data);
    assert.deepEqual(call.cards[0].keep, ['keyword:blocker']);
});

test('`expire` `once_per_turn` (rang 218) et `negate` d’un joueur (rang 117) : un par `modifies`', () => {
    const once = served({ step: { sequence: 218, moves: [{ kind: 'expire', seat: 0, cards: ['s0-c38'],
        modifies: 'once_per_turn' }] }, zones: [{ character: [card('s0-c38', 'EB04-030')] }, {}] });
    assert.deepEqual(plan(once)[0][0].cards[0].keep, []);
    const player = served({ step: { sequence: 117, moves: [{ kind: 'expire', seat: 0, cards: [], modifies: 'negate',
        player: 1 }] } });
    const [[call]] = plan(player);
    assert.deepEqual([call.modifies, call.player, call.keepPlayer, call.cards], ['negate', 1, [], []]);
});

/* -------------------------------------------------------------------------------------------- rest et ready */

test('`rest` et `ready` d’un effet (rang 344) : la rotation, un temps chacun, avant les valeurs', () => {
    const data = served({ step: { sequence: 344, moves: [{ kind: 'rest', seat: 0, cards: ['s0-c35'] },
        { kind: 'ready', seat: 1, cards: ['s1-c00'] }, { kind: 'mark', seat: 0, cards: [{ card: 's0-c35' }],
            modifies: 'cannot', name: 'set_active', until: 'next_refresh_phase' }] },
    zones: [{ character: [card('s0-c35', 'EB04-030', { state: 'rested' })] }, {}] });
    assert.deepEqual(ops(plan(data)), [['rest'], ['ready'], ['mark']]);
});

/* ------------------------------------------------------------------------------------------------- durées */

test('chaque durée d’`EffectDuration` s’écrit, dans les deux langues, sans clef imprimée', () => {
    assert.equal(DURATIONS.length, 6);
    for (const until of DURATIONS) {
        for (const t of [EN, FR]) {
            const text = calcHtml({ modifies: 'power', amount: 1000, until }, 'X', t);
            assert.doesNotMatch(text, /_/, until);
        }
    }
    assert.equal(calcHtml({ modifies: 'power', amount: 1000, until: 'until_end_of_opponents_next_turn' }, 'X', FR),
        'X : +1000 · jusqu&#39;à la fin du prochain tour adverse');
});

test('une durée qui DURE s’écrit sur la carte (`.op-until`, démo B9) ; « ce tour » et « ce combat » non', () => {
    const lasting = { ...POWER, amount: 1000, until: 'until_end_of_opponents_next_turn' };
    const data = served({ step: { sequence: 1, moves: [] }, zones: [GUARD, {}], effects: [POWER, lasting] });
    const model = readBoard(data, 0);
    assert.deepEqual(lastingOf(model, 's0-c27').map((one) => one.until), ['until_end_of_opponents_next_turn']);
    assert.equal(untilHtml(lastingOf(model, 's0-c27'), EN), '<span class="op-until" data-until>'
        + '+1000 · until the end of your opponent&#39;s next turn</span>');
    assert.deepEqual(LASTING.filter((until) => ['this_turn', 'this_battle'].includes(until)), []);
    assert.equal(untilHtml([], EN), '');
});

/* -------------------------------------------------------------------------------- le rendu direct, l'animation */

/** Les étiquettes qu'une suite d'appels laisse sur une carte, jouées comme `board-values-anim.js` les pose. */
function animate(before, beats, id) {
    let keys = cardMarks(before, id).map(markKey);
    for (const call of beats.flat()) {
        if (call.op === 'mark' && call.cards.includes(id)) {
            const key = markKey(call);
            keys = keys.includes(key) ? keys : [...keys, key];
        }
        if (call.op === 'expire') {
            const mine = call.cards.find((one) => one.id === id);
            if (mine?.keep) {
                keys = keys.filter((key) => !key.startsWith(`${call.modifies}:`) || mine.keep.includes(key));
            }
        }
    }

    return keys;
}

test('les étiquettes du rendu direct sont celles que l’animation laisse : posées puis retombées', () => {
    const runner = { character: [card('s1-c25', 'EB04-030')] };
    const before = readBoard(served({ step: { sequence: 65, moves: [] }, zones: [{}, runner] }), 0);
    const posed = served({ step: { sequence: 66, moves: [{ kind: 'mark', seat: 1, cards: [{ card: 's1-c25' }],
        modifies: 'keyword', name: 'rush', until: 'this_turn' }, { kind: 'mark', seat: 0, cards: [{ card: 's1-c25' }],
        modifies: 'cannot', name: 'attack', until: 'this_turn' }] }, zones: [{}, runner], effects: [RUSH,
        { ...NO_ATTACK, cards: ['s1-c25'] }] });
    const after = readBoard(posed, 0);
    assert.deepEqual(animate(before, plan(posed), 's1-c25'), cardMarks(after, 's1-c25').map(markKey));
    const html = cardValuesHtml(after, after.seats[1].characters[0], CATALOGUE['EB04-030'], EN);
    assert.equal(html, flagHtml({ modifies: 'keyword', name: 'rush' }, EN, 0)
        + flagHtml({ modifies: 'cannot', name: 'attack' }, EN, 1));
    const fallen = served({ step: { sequence: 90, moves: [{ kind: 'expire', seat: 1, cards: ['s1-c25'],
        modifies: 'keyword' }, { kind: 'expire', seat: 0, cards: ['s1-c25'], modifies: 'cannot' }] }, zones: [{}, runner] });
    const end = readBoard(fallen, 0);
    assert.deepEqual(animate(after, plan(fallen), 's1-c25'), []);
    assert.equal(cardValuesHtml(end, end.seats[1].characters[0], CATALOGUE['EB04-030'], EN), '');
});

test('une carte « Played this turn » : les marques montent au-dessus de son étiquette', () => {
    const model = readBoard(served({ step: { sequence: 1, moves: [] }, zones: [{}, { character: [card('s1-c25',
        'EB04-030')] }], effects: [RUSH] }), 0);
    assert.match(cardValuesHtml(model, model.seats[1].characters[0], null, EN, true),
        /style="translate: 0 -115%">\[Rush\]/);
});

/* ------------------------------------------------------------------------------ 8.4, la puissance courante */

test('8.4 : la puce dit « en hausse » ou « en baisse » quand la puissance servie diffère de l’imprimée', () => {
    assert.equal(powerTrend(5000, 4000), 'is-up');
    assert.equal(powerTrend(1000, 4000), 'is-down');
    assert.equal(powerTrend(4000, 4000), '');
    assert.equal(powerTrend(null, 4000), '');
    const model = readBoard(served({ step: { sequence: 1, moves: [] }, zones: [GUARD, {}],
        derived: { 's0-c27': { power: 1000 } } }), 0);
    assert.match(slotHtml(model.seats[0].characters[0], CATALOGUE, EN), /<span class="op-card__pow is-down">1000/);
});

/* ------------------------------------------------------------------------------ 5.2.17, le texte barré */

test('5.2.17 : des effets annulés barrent le texte de la carte au panneau « En jeu »', () => {
    const negated = { seat: 1, source: {}, modifies: 'negate', amount: 0, window: 'all', cards: ['s0-c27'],
        until: 'this_turn' };
    const data = served({ step: { sequence: 1, moves: [] }, zones: [GUARD, {}], effects: [negated] });
    const model = readBoard(data, 0);
    assert.equal(negatedOf(model, 's0-c27'), true);
    assert.equal(negatedOf(model, 's0-c00'), false);
    assert.match(cardTextHtml(CATALOGUE['OP17-087'], true), /data-negated="" style="[^"]*line-through/);
    assert.doesNotMatch(cardTextHtml(CATALOGUE['OP17-087']), /line-through/);
    const current = { ...model, effects: { ...model.effects, current: { card: 's0-c27', number: 'OP17-087' } } };
    const panel = effectInPlayHtml(current, model.seats[0].characters[0], CATALOGUE,
        (shown) => cardHtml(shown, CATALOGUE, EN), true);
    assert.match(panel, /line-through/);
});

/* ----------------------------------------------------------------------------------------------- lecture */

test('un pas joué : `cost` et `mark` traversent leurs primitives, puis la pose — rien ne lève', async () => {
    const calls = [];
    const note = (name) => (call) => { calls.push(name === 'log' ? ['log'] : [name, call?.op ?? null]); };
    const names = ['shuffle', 'banner', 'phase', 'enter', 'leave', 'move', 'count', 'don', 'ready', 'no_draw',
        'expire', 'score', 'rest', 'attack', 'power', 'present', 'band', 'clash', 'life', 'ko', 'trigger', 'release',
        'shown', 'end', 'effect', 'waiting', 'mill', 'reveal', 'flip', 'cost', 'mark', 'log', 'error'];
    const prims = { ...Object.fromEntries(names.map((name) => [name, note(name)])), pose: () => calls.push(['pose']) };
    const data = served({ step: { sequence: 268, moves: [{ kind: 'cost', seat: 0, card: 's1-c46', amount: -3,
        until: 'this_turn' }, { kind: 'mark', seat: 1, cards: [{ card: 's1-c46' }], modifies: 'keyword', name: 'rush',
        until: 'this_turn' }] }, zones: [{}, { character: [card('s1-c46', 'OP09-083')] }] });
    const model = readBoard(data, 0);
    await playStep(readStep(data), model, 0, [], prims);
    assert.deepEqual(calls, [['cost', 'cost'], ['mark', 'mark'], ['pose']]);
});
