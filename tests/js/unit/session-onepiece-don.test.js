/*
 * LES DON!! PAR EFFET, À L'ÉCRAN (one-piece E6/4.15) : chaque route du genre `don` que la E5/4.22 sert dans un rang
 * d'effet → l'appel planifié (`planStep`), puis la primitive et le bilan de la zone de Coût qui le jouent
 * (`donRoute`) — une suite par route, pour les deux sièges. Les mouvements sont ceux que les parties réelles servent
 * (fiche E5/4.22, « Pour l'écran ») ; ceux qu'aucune partie ne joue (`… → don_deck` par une instruction, 5.3.5, 5.3.7)
 * le sont sur la forme que la fiche sert.
 *
 * Le DOM n'est pas ici (`board-anim.js`) : l'e2e `session-onepiece-don.spec.js` le tient sur des parties réelles.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { readBoard, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { planStep } from '../../../public/js/session-onepiece/board-step.js';
import { donRoute, donSelector } from '../../../public/js/session-onepiece/board-don.js';

const card = (id, number) => ({ id, card: number, arrived: 0 });

/** Un rang imposé d'un effet, servi au siège 0 : l'`effect` de sa carte, puis ses `don`. */
function served(seat, dons, derived = {}) {
    const zones = (position) => ({ deck: [], hand: [], trash: [], leader: [card(`s${position}-c00`, 'OP16-001')],
        character: [card(`s${position}-c10`, 'EB05-057')], stage: [], life: [] });
    const step = { sequence: 169, kind: 'imposed', seat: null, moves: [
        { kind: 'effect', seat, card: `s${seat}-c10`, effect: 't0', window: 'on_play', outcome: 'executed' },
        ...dons] };

    return {
        sequence: 169,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat: 0,
            sequence: 169,
            state: { turn: 7, phase: 'main', activeSeat: seat, firstPlayer: 0,
                seats: [0, 1].map((position) => ({ seat: position, zones: zones(position), don: [] })) },
            awaiting: null, advance: true, outcome: null, step, journal: [], legalActions: [], derived,
        },
    };
}

const don = (seat, count, from, to, onto = null) => ({ kind: 'don', seat, count, from, to, card: onto });

/** Les appels `don` du pas planifié, dans l'ordre. */
function dons(data) {
    const model = readBoard(data, 0);

    return planStep(readStep(data), model, model.viewer).flat().filter((call) => call.op === 'don');
}

for (const seat of [0, 1]) {
    const who = seat === 0 ? 'le joueur' : 'l’adversaire';

    test(`5.3.1 ajoutées actives (EB04-031), ${who} : du deck DON!! vers la zone, à la fin des redressées`, () => {
        const [call] = dons(served(seat, [don(seat, 1, 'don_deck', 'active')]));
        assert.deepEqual([call.seat, call.count, call.from, call.to], [seat, 1, 'don_deck', 'active']);
        assert.deepEqual(donRoute(call), { route: 'add', pick: null, rested: false, place: 'before_rested',
            shift: { 1: -1 } });
    });

    test(`5.3.1 ajoutées épuisées (OP17-074), ${who} : couchées d’emblée, à la fin de la zone`, () => {
        const [call] = dons(served(seat, [don(seat, 1, 'don_deck', 'rested')]));
        assert.deepEqual([call.seat, call.from, call.to], [seat, 'don_deck', 'rested']);
        assert.deepEqual(donRoute(call), { route: 'add', pick: null, rested: true, place: 'end', shift: { 1: -1 } });
    });

    test(`5.3.3 DON!! −X depuis la zone, ${who} : redressées ou épuisées vers le deck DON!!, le deck monte`, () => {
        const calls = dons(served(seat, [don(seat, 1, 'active', 'don_deck'), don(seat, 2, 'rested', 'don_deck')]));
        assert.deepEqual(calls.map((call) => [call.seat, call.count, call.from, call.to]),
            [[seat, 1, 'active', 'don_deck'], [seat, 2, 'rested', 'don_deck']]);
        assert.deepEqual(calls.map(donRoute), [
            { route: 'back', pick: 'active', rested: false, place: null, shift: { 1: 1 } },
            { route: 'back', pick: 'rested', rested: false, place: null, shift: { 1: 2 } }]);
    });

    test(`5.3.3 DON!! −X depuis une carte, ${who} : sa languette et sa puissance servies, le deck monte`, () => {
        const holder = `s${seat}-c00`;
        const [call] = dons(served(seat, [don(seat, 1, 'given', 'don_deck', holder)],
            { [holder]: { power: 5000, don: 1 } }));
        assert.deepEqual([call.card, call.total, call.power], [holder, 1, 5000], 'une DON!! reste : la languette descend');
        const [last] = dons(served(seat, [don(seat, 1, 'given', 'don_deck', holder)],
            { [holder]: { power: 5000, don: 0 } }));
        assert.equal(last.total, 0, 'plus aucune : la languette s’efface');
        assert.deepEqual(donRoute(call), { route: 'back', pick: null, rested: false, place: null,
            shift: { 0: -1, 1: 1 } });
    });

    test(`5.3.4 données épuisées (EB05-057), ${who} : la languette et la puissance que l’état SERT`, () => {
        const holder = `s${seat}-c10`;
        const [call] = dons(served(seat, [don(seat, 1, 'rested', 'given', holder)],
            { [holder]: { power: 6000, don: 1 } }));
        assert.deepEqual([call.from, call.to, call.card, call.total, call.power], ['rested', 'given', holder, 1, 6000]);
        assert.deepEqual(donRoute(call), { route: 'give', pick: 'rested', rested: true, place: null,
            shift: { 0: 1 } });
    });

    test(`5.3.5 données à un Personnage adverse, ${who} : le siège des DON!!, la carte de l’autre moitié`, () => {
        const other = `s${1 - seat}-c10`;
        const [call] = dons(served(seat, [don(seat, 1, 'rested', 'given', other)],
            { [other]: { power: 3000, don: 1 } }));
        assert.deepEqual([call.seat, call.card, call.total, call.power], [seat, other, 1, 3000]);
        assert.equal(donRoute(call).route, 'give');
    });

    test(`5.3.6 redressées (OP16-022, 2 DON!!), ${who} : un temps de redressement`, () => {
        const [call] = dons(served(seat, [don(seat, 2, 'rested', 'active')]));
        assert.equal(call.count, 2);
        assert.deepEqual(donRoute(call), { route: 'turn', pick: 'rested', rested: false, place: null, shift: {} });
    });

    test(`5.3.7 épuisées hors d’un paiement, ${who} : elles se couchent puis rejoignent les épuisées`, () => {
        const [call] = dons(served(1 - seat, [don(seat, 1, 'active', 'rested')]));
        assert.equal(call.seat, seat, 'le siège servi est celui des DON!!, pas celui de l’effet');
        assert.deepEqual(donRoute(call), { route: 'pay', pick: 'active', rested: true, place: null, shift: {} });
    });
}

test('l’ordre servi est gardé : OP17-022 redresse puis épuise les Personnages adverses', () => {
    const data = served(1, [don(1, 1, 'rested', 'active'), { kind: 'rest', seat: 0, cards: ['s0-c10'] }]);
    const model = readBoard(data, 0);
    const ops = planStep(readStep(data), model, model.viewer).map((beat) => beat.map((call) => call.op));
    assert.deepEqual(ops.filter((beat) => beat.includes('don') || beat.includes('rest')), [['don'], ['rest']]);
});

test('un rang `partial` ne fait voyager aucune DON!! : la pose les montre', () => {
    const data = served(0, [don(0, 1, 'don_deck', 'rested')]);
    data.projection.step.partial = true;
    assert.deepEqual(dons(data), []);
});

test('une route que la table ne connaît pas n’est pas jouée, un compte nul non plus', () => {
    assert.equal(donRoute({ from: 'given', to: 'active', count: 1, card: 's0-c00' }), null);
    assert.equal(donRoute({ from: 'active', to: 'active', count: 1, card: null }), null);
    assert.equal(donRoute({ from: 'don_deck', to: 'active', count: 0, card: null }), null);
    assert.deepEqual(donRoute({ from: 'given', to: 'rested', count: 2, card: 's0-c00' }),
        { route: 'home', pick: null, rested: true, place: null, shift: { 0: -2 } }, '5.3.9 inchangé');
    assert.equal(donSelector('rested'), '.op-don__card.is-rested');
    assert.equal(donSelector('active'), '.op-don__card:not(.is-rested)');
});
