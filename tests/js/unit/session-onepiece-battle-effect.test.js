/*
 * Le combat et son effet dans un même rang, à l'écran (one-piece E6/4.40, E5/5.2.3, E5/5.2.4) : les temps que le
 * lecteur de pas donne aux rangs relevés par la fiche, joués par la page au siège 0 dans les parties de
 * `session-onepiece-battle-effect.spec.js`. Les mouvements sont recopiés de ces rangs, relevés par une sonde jetée
 * après lecture (`/state?sequence=`), et lus aux deux sièges : au siège qui ne voit pas une carte, elle est servie
 * cachée (`hidden`), renommée par sa place, et une carte de sa main révélée par le fait porte `revealed`.
 *
 * Le DOM n'est pas ici : l'e2e le tient.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { readBoard, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { planStep } from '../../../public/js/session-onepiece/board-step.js';
import { effectInPlayHtml } from '../../../public/js/session-onepiece/board-effect.js';

const card = (id, number) => ({ id, card: number, arrived: 0 });
const hidden = (id) => ({ id, hidden: true });

/**
 * Un rang servi au siège `forSeat` : les deux Leaders, les Personnages, mains, Défausses et le combat donnés ; une
 * carte d'une main est vue de son seul siège.
 */
function served({ forSeat, battle = null, moves = [], kind = 'imposed', sequence = 120, seats }) {
    const zones = (position) => {
        const own = seats[position];
        const hand = (own.hand ?? []).map(([id, number], at) => (position === forSeat ? card(id, number)
            : hidden(`s${position}-hand-${String(at).padStart(2, '0')}`)));

        return { leader: [card(`s${position}-c00`, own.leader)], character: (own.characters ?? [])
            .map(([id, number]) => card(id, number)), hand, trash: (own.trash ?? []).map(([id, number]) =>
            card(id, number)), deck: [], stage: [], life: (own.life ?? []).map((id) => hidden(id)) };
    };
    const step = { sequence, kind, seat: kind === 'imposed' ? null : (kind === 'play_card' ? 0 : 1), moves };

    return {
        sequence,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat, sequence,
            state: { turn: 8, phase: 'main', activeSeat: 1, firstPlayer: 0, battle,
                seats: [0, 1].map((position) => ({ seat: position, zones: zones(position), don: [] })) },
            awaiting: null, advance: false, outcome: null, step, journal: [], legalActions: [], derived: {},
        },
    };
}

function plan(after, before, viewer) {
    const model = readBoard(after, viewer);

    return planStep(readStep(after), model, model.viewer, before ? readBoard(before, viewer) : null);
}

/** Un temps réduit à ce qu'on compare : la primitive, et l'étape d'une bande. */
const brief = (beats) => beats.map((beat) => beat.map((call) => (call.op === 'band'
    ? `band:${call.battle?.step ?? 'null'}` : call.op)));

/** Un mouvement vu du siège `viewer` : la carte d'une main adverse, cachée, renommée par sa place. */
function seen(move, viewer, place) {
    if (move.kind !== 'move' || move.from.seat === viewer || !place) {
        return move;
    }

    return { ...move, card: place, hidden: true };
}

// BLACK contre ROBIN, graine 2, rang 120 : Ochoku (OP09-090) du joueur mis K.O. par l'attaque du CPU, son
// `[En cas de KO]` pioche une carte.
const ON_KO = [
    { kind: 'effect', seat: 0, card: 's0-c15', effect: 't1', window: 'on_ko', outcome: 'executed' },
    { kind: 'clash', attacker: 's1-c20', target: 's0-c15', attack: 6000, defense: 0, won: true },
    { kind: 'ko', card: 's0-c15' },
    { kind: 'move', card: 's0-c15', from: { seat: 0, zone: 'character' }, to: { seat: 0, zone: 'trash' },
        faceDown: false },
    { kind: 'move', card: 's0-c02', from: { seat: 0, zone: 'deck' }, to: { seat: 0, zone: 'hand' }, faceDown: false },
];

test('sous-cas 5 : l’`[En cas de KO]` en tête, puis la comparaison, le K.O., la pioche et la flèche — deux sièges',
    () => {
        for (const viewer of [0, 1]) {
            const moves = ON_KO.map((move, at) => (at === 4 ? seen(move, viewer, 's0-hand-00') : move));
            const seats = [{ leader: 'OP09-081', trash: [['s0-c15', 'OP09-090']], hand: [['s0-c02', 'OP09-089']] },
                { leader: 'EB05-010', characters: [['s1-c20', 'EB05-052']] }];
            const after = served({ forSeat: viewer, moves, seats });
            const before = served({ forSeat: viewer, kind: 'imposed', sequence: 119, seats: [
                { ...seats[0], characters: [['s0-c15', 'OP09-090']], trash: [], hand: [] }, seats[1]],
            battle: { step: 'attack', attacker: 's1-c20', target: 's0-c15' } });
            const beats = plan(after, before, viewer);
            assert.deepEqual(brief(beats), [['effect'], ['clash'], ['ko'], ['enter'], ['band:null']], `siège ${viewer}`);
            assert.equal(beats[1][0].verdict.key, 'clash.ko');
            assert.equal(beats[3][0].card.faceDown, viewer === 1, 'la pioche est de dos chez l’adversaire');
        }
    });

// ROBIN contre BLACK, graine 2, rangs 58 et 60 : le Leader du joueur (EB05-010) « quand un de vos Personnages est mis
// K.O. » ; le combat reste à l'étape de Fin pendant la demande, puis l'effet ajoute une carte à la Vie et le lève.
const HELD = [
    { kind: 'effect', seat: 0, card: 's0-c00', effect: 't0', window: 'when', outcome: 'executed' },
    { kind: 'mark', seat: 0, cards: [{ card: 's0-c00' }], modifies: 'once_per_turn', name: 't0', until: 'this_turn' },
    { kind: 'clash', attacker: 's1-c00', target: 's0-c06', attack: 5000, defense: 2000, won: true },
    { kind: 'ko', card: 's0-c06' },
    { kind: 'move', card: 's0-c06', from: { seat: 0, zone: 'character' }, to: { seat: 0, zone: 'trash' },
        faceDown: false },
];
const LIFTED = [{ kind: 'move', card: 's0-c24', from: { seat: 0, zone: 'deck' }, to: { seat: 0, zone: 'life' },
    faceDown: true, position: 'top' }];
const HELD_SEATS = [{ leader: 'EB05-010', trash: [['s0-c06', 'EB05-050']], life: ['s0-life-00'] },
    { leader: 'OP09-081' }];
const AT_END = { step: 'end', attacker: 's1-c00', target: 's0-c06' };

test('sous-cas 6 : le combat gardé à la Fin — après le K.O., la flèche se rétracte et la bande passe à « Fin » — deux sièges',
    () => {
        for (const viewer of [0, 1]) {
            const after = served({ forSeat: viewer, moves: HELD, seats: HELD_SEATS, battle: AT_END, sequence: 58 });
            const before = served({ forSeat: viewer, sequence: 57, battle: { ...AT_END, step: 'damage' }, seats: [
                { ...HELD_SEATS[0], characters: [['s0-c06', 'EB05-050']], trash: [] }, HELD_SEATS[1]] });
            const beats = plan(after, before, viewer);
            assert.deepEqual(brief(beats), [['effect'], ['mark'], ['clash'], ['ko'], ['band:end']], `siège ${viewer}`);
            assert.deepEqual(beats[4][0].battle, { step: 'end', attacker: 's1-c00', target: 's0-c06' });
            // La cible mise K.O. dans ce rang : la flèche se rétracte avant que la bande n'écrive « Fin » (démo B6).
            assert.equal(beats[4][0].retract, true);
        }
    });

test('un combat gardé dont la cible reste en jeu : la bande sans rétraction', () => {
    const moves = HELD.filter((move) => !['ko', 'move'].includes(move.kind));
    const seats = [{ ...HELD_SEATS[0], characters: [['s0-c06', 'EB05-050']], trash: [] }, HELD_SEATS[1]];
    const after = served({ forSeat: 0, moves, seats, battle: AT_END, sequence: 58 });
    const before = served({ forSeat: 0, sequence: 57, battle: { ...AT_END, step: 'damage' }, seats });
    const band = plan(after, before, 0).flat().find((call) => call.op === 'band');
    assert.equal(band.battle.step, 'end');
    assert.equal(band.retract, undefined);
});

test('le panneau d’un effet dont la carte n’est pas sur le terrain (l’Événement au Trash) : aucune valeur servie',
    () => {
        const after = served({ forSeat: 0, seats: [{ leader: 'OP17-058' },
            { leader: 'EB05-010', trash: [['s1-c47', 'OP06-115']] }] });
        after.projection.state.resolution = { current: { effect: { card: 's1-c47', number: 'OP06-115', effect: 't0',
            seat: 1 } }, queue: [],
            outcomes: [] };
        const model = readBoard(after, 0);
        const drawn = [];
        effectInPlayHtml(model, null, {}, (card) => {
            drawn.push(card);

            return '';
        });
        assert.equal(drawn.length, 1);
        assert.equal(drawn[0].power, null);
        assert.equal(drawn[0].don, 0);
    });

test('sous-cas 6, la page rechargée au rang gardé : la bande à « Fin », sans comparaison rejouée', () => {
    const after = served({ forSeat: 0, moves: HELD, seats: HELD_SEATS, battle: AT_END, sequence: 58 });
    assert.deepEqual(brief(plan(after, null, 0)), [['effect'], ['mark'], ['clash'], ['ko'], ['band:end']]);
});

test('sous-cas 7 : le rang qui lève le combat gardé — la carte ajoutée à la Vie, le score, la flèche rétractée, '
    + 'aucun choc rejoué — deux sièges', () => {
    for (const viewer of [0, 1]) {
        const lifted = served({ forSeat: viewer, moves: LIFTED, sequence: 60, seats: [
            { ...HELD_SEATS[0], life: ['s0-life-00', 's0-life-01'] }, HELD_SEATS[1]] });
        const held = served({ forSeat: viewer, kind: 'respond_to_effect', sequence: 59, battle: AT_END,
            seats: HELD_SEATS });
        const beats = plan(lifted, held, viewer);
        assert.deepEqual(brief(beats), [['enter'], ['score'], ['band:null']], `siège ${viewer}`);
        assert.ok(!beats.flat().some((call) => call.op === 'clash'));
        assert.equal(beats[0][0].card.faceDown, true, 'la carte entre face cachée dans la Vie');
    }
});

// KAIDO contre ROBIN, graine 3, rang 136 : le CPU contre par OP06-115, dont le coût défausse une seconde carte de sa
// main (EB05-052) — l'Événement, puis la carte défaussée, posée sur lui dans le Trash.
const DISCARD = [
    { kind: 'move', card: 's1-c47', revealed: 's1-hand-03', from: { seat: 1, zone: 'hand' },
        to: { seat: 1, zone: 'trash' }, faceDown: false },
    { kind: 'move', card: 's1-c19', revealed: 's1-hand-02', from: { seat: 1, zone: 'hand' },
        to: { seat: 1, zone: 'trash' }, faceDown: false },
];

test('E5/5.2.4 sous-cas 1 : l’Événement passe par « En jeu », la carte de son coût part au Trash après lui, par un '
    + 'simple départ — deux sièges', () => {
    for (const viewer of [0, 1]) {
        const moves = viewer === 1 ? DISCARD.map(({ revealed, ...move }) => move) : DISCARD;
        const seats = [{ leader: 'OP17-058' },
            { leader: 'EB05-010', trash: [['s1-c47', 'OP06-115'], ['s1-c19', 'EB05-052']] }];
        const after = served({ forSeat: viewer, kind: 'counter', moves, seats, sequence: 136,
            battle: { step: 'counter', attacker: 's0-c15', target: 's1-c00' } });
        const beats = plan(after, null, viewer);
        assert.deepEqual(brief(beats).slice(0, 2), [['present'], ['leave']], `siège ${viewer}`);
        const [event, cost] = [beats[0][0], beats[1][0]];
        assert.equal(event.card.id, 's1-c47');
        assert.equal(event.counter, true);
        assert.equal(cost.card.id, 's1-c19');
        assert.deepEqual([cost.from.zone, cost.to.zone], ['hand', 'trash']);
        // Chez l'adversaire, la carte défaussée part de sa place servie et se retourne en route (5.1.3).
        assert.equal(cost.card.reveal ?? null, viewer === 0 ? 'EB05-052' : null);
        assert.equal(cost.card.at ?? null, viewer === 0 ? 2 : null);
    }
});

test('un Contre de Personnage reste UN `present` (la carte du fait est le premier départ de la main)', () => {
    const moves = [{ kind: 'move', card: 's1-c19', revealed: 's1-hand-02', from: { seat: 1, zone: 'hand' },
        to: { seat: 1, zone: 'trash' }, faceDown: false }];
    const after = served({ forSeat: 0, kind: 'counter', moves, sequence: 90, battle: { step: 'counter',
        attacker: 's0-c15', target: 's1-c00' }, seats: [{ leader: 'OP17-058' },
        { leader: 'EB05-010', trash: [['s1-c19', 'EB05-052']] }] });
    assert.deepEqual(brief(plan(after, null, 0)).slice(0, 1), [['present']]);
});

// ROBIN contre KAIDO, graine 2, rang 153 : le CPU contre par OP07-076 (coût 2, `DON!! −1`).
const DON_BACK = [
    { kind: 'don', seat: 1, count: 2, from: 'active', to: 'rested', card: null },
    { kind: 'move', card: 's1-c44', revealed: 's1-hand-05', from: { seat: 1, zone: 'hand' },
        to: { seat: 1, zone: 'trash' }, faceDown: false },
    { kind: 'don', seat: 1, count: 1, from: 'active', to: 'don_deck', card: null },
];

test('E5/5.2.4 sous-cas 2 : le paiement, l’Événement au panneau, puis la DON!! rendue au deck DON!! — deux sièges',
    () => {
        for (const viewer of [0, 1]) {
            const moves = viewer === 1 ? DON_BACK.map(({ revealed, ...move }) => move) : DON_BACK;
            const after = served({ forSeat: viewer, kind: 'counter', moves, sequence: 153, seats: [
                { leader: 'EB05-010' }, { leader: 'OP17-058', trash: [['s1-c44', 'OP07-076']] }],
            battle: { step: 'counter', attacker: 's0-c13', target: 's1-c00' } });
            const beats = plan(after, null, viewer);
            assert.deepEqual(brief(beats).slice(0, 3), [['don'], ['present'], ['don']], `siège ${viewer}`);
            assert.deepEqual([beats[2][0].from, beats[2][0].to, beats[2][0].count], ['active', 'don_deck', 1]);
        }
    });

// KAIDO contre BLACK, graine 1, politique `give`, rang 107 : le joueur joue OP15-078 (`DON!! −2`), ses deux DON!!
// données repartent au deck DON!!, une de chacune des deux cartes qui les portaient.
const TWO_CARDS = [
    { kind: 'move', card: 's0-c43', from: { seat: 0, zone: 'hand' }, to: { seat: 0, zone: 'trash' }, faceDown: false },
    { kind: 'don', seat: 0, count: 1, from: 'given', to: 'don_deck', card: 's0-c06' },
    { kind: 'don', seat: 0, count: 1, from: 'given', to: 'don_deck', card: 's0-c15' },
];

test('E5/5.2.4 sous-cas 3 : OP15-078, l’Événement puis deux DON!! rendues ensemble depuis deux cartes — deux sièges',
    () => {
        for (const viewer of [0, 1]) {
            const moves = viewer === 1 ? [{ ...TWO_CARDS[0], revealed: 's0-hand-04' }, ...TWO_CARDS.slice(1)]
                : TWO_CARDS;
            const after = served({ forSeat: viewer, kind: 'play_card', moves, sequence: 107, seats: [
                { leader: 'OP17-058', characters: [['s0-c06', 'EB05-033'], ['s0-c15', 'OP17-073']],
                    trash: [['s0-c43', 'OP15-078']] }, { leader: 'OP09-081' }] });
            const beats = plan(after, null, viewer);
            assert.deepEqual(brief(beats).slice(0, 2), [['present'], ['don', 'don']], `siège ${viewer}`);
            assert.deepEqual(beats[1].map((call) => [call.card, call.from, call.to, call.index]),
                [['s0-c06', 'given', 'don_deck', 0], ['s0-c15', 'given', 'don_deck', 1]]);
        }
    });
