/*
 * Une Legend au field, et {Go Solo} (cyberpunk E9/5.38, séquence B13) : `board-legend.js`, éprouvé sans navigateur sur
 * les pas que la partie de fixture sert, relevés le 2026-12-15 par l'API (compte `player`, siège 0) :
 *
 *   - depuis le point `go-solo` de `cyberpunk-effects` (tour 7), la réponse `go_solo:s0-l3` : Rogue Amendiares, face
 *     visible dans le Legends area, paie 7 €$ (trois Eddies, une carte vendue, deux Legends dépensées et elle-même) et
 *     arrive au field ready, avec Lag ; le plateau sert son badge (`bodies[].goSolo`) et sa place (`legendsAway`) ;
 *   - depuis le point `defeat-choice` (tour 8), le pas qui suit la réponse `choose_targets:s0-l3` : l'instruction
 *     `defeat` de Live with the Aftermath, Rogue au Removed from game (`zone: removed`), une Unit adverse au trash.
 *
 * `play_legend` n'est offert à aucun des points des cinq parties de fixture : sa forme est celle de `go_solo`
 * (`CyberpunkStepView`), éprouvée ici sans badge ; le geste du CPU de même.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { defeatGestureOf, legendGestureOf } from '../../../public/js/session-cyberpunk/board-legend.js';
import { unitGestureOf } from '../../../public/js/session-cyberpunk/board-unit.js';
import { gearGestureOf } from '../../../public/js/session-cyberpunk/board-gear.js';
import { callGestureOf } from '../../../public/js/session-cyberpunk/board-call.js';
import { sellGestureOf } from '../../../public/js/session-cyberpunk/board-sell.js';
import { programGestureOf, programTrashGestureOf } from '../../../public/js/session-cyberpunk/board-program.js';
import { activateGestureOf } from '../../../public/js/session-cyberpunk/board-activate.js';
import { attackGestureOf, fightGestureOf, reactGestureOf } from '../../../public/js/session-cyberpunk/board-attack.js';
import { adjustGestureOf } from '../../../public/js/session-cyberpunk/board-gesture-adjust.js';
import { endGestureOf } from '../../../public/js/session-cyberpunk/board-end.js';
import { gestureOf } from '../../../public/js/session-cyberpunk/board-setup.js';
import { turnGestureOf } from '../../../public/js/session-cyberpunk/board-roll-in.js';
import { legendsZoneHtml } from '../../../public/js/session-cyberpunk/board-legends.js';
import { bodySpotHtml } from '../../../public/js/session-cyberpunk/board-spot.js';
import { readBoard, seatAt } from '../../../public/js/session-cyberpunk/board-read.js';

const CARDS = {
    'rogue-amendiares-preem-solo': { name: 'Rogue Amendiares', type: 'Legend' },
    'muamar-reyes-el-capita-n': { name: 'Muamar Reyes', type: 'Legend' },
    'augmented-negotiators': { name: 'Augmented Negotiators', type: 'Unit' },
};
const T = { 'card.legend_facedown': 'Legend face cachée', 'card.legend_place': 'Votre Legend face cachée, emplacement {n}',
    'zone.legends': 'Legends', 'zone.legends_p1': 'Vos Legends', 'zone.legends_p2': 'Legends adverses',
    'mark.lag': 'LAG' };
const CTX = { cards: CARDS, t: T };

/** Le pas servi au rang de la réponse `go_solo:s0-l3`, depuis `go-solo`. */
const SOLO = { kind: 'answer', seat: 0, request: 'main_phase', rule: '11.29.1', actionId: 'go_solo:s0-l3',
    decidedBy: null, paid: ['s0-eddies-00', 's0-eddies-01', 's0-eddies-02', 's0-m40', 's0-l1', 's0-legends-01', 's0-l3'],
    played: { card: 's0-l3', printed: 'rogue-amendiares-preem-solo', zone: 'field', state: 'ready', lag: true,
        holder: null, gears: [] }, skipped: [], pending: [], powers: { played: 7, holder: null, holderBefore: null } };

/** `play_legend` : la même forme (`CyberpunkStepView`), la Legend dans son orientation gardée (4.5.1). */
const PLAY = { ...SOLO, rule: '4.5', actionId: 'play_legend:s0-l3', paid: ['s0-eddies-00'],
    played: { ...SOLO.played, state: 'spent' } };

/** Le pas servi après la réponse `choose_targets:s0-l3`, depuis `defeat-choice`. */
const DEFEAT = { kind: 'imposed', step: 'resolve_instruction', rules: ['10.2', '10.2.1', '10.3.3', '10.6', '10.7'],
    seat: 1, revealed: { effect: 10, at: 'effects.0', verb: 'defeat', done: true, defeated: [
        { card: 's1-m05', zone: 'trash', gears: [], seat: 1 }, { card: 's0-l3', zone: 'removed', gears: [], seat: 0 }],
    pending: 1 }, drawn: [], skipped: [], pending: [{ effect: 11, card: 's1-m05',
        printed: 'dexter-deshawn-one-last-chance', line: 1 }] };

test('legendGestureOf : {Go Solo} nomme le geste, la Legend et tout ce qui a payé, dans l’ordre servi', () => {
    assert.deepEqual(legendGestureOf(SOLO, CARDS), { name: 'legend', seat: 0, card: 's0-l3', paid: SOLO.paid,
        step: SOLO });
});

test('legendGestureOf : `play_legend` et le CPU nomment le même geste ; l’identifiant de l’action ne se lit pas', () => {
    assert.equal(legendGestureOf(PLAY, CARDS).card, 's0-l3');
    const cpu = { ...SOLO, seat: 1, actionId: 'go_solo:s1-legends-00', decidedBy: 'baseline', paid: ['s1-eddies-00'],
        played: { ...SOLO.played, card: 's1-l2' } };
    assert.deepEqual(legendGestureOf(cpu, CARDS), { name: 'legend', seat: 1, card: 's1-l2', paid: ['s1-eddies-00'],
        step: cpu });
});

test('legendGestureOf : une Unit, un Gear, un Program, un autre pas ne sont pas ce geste', () => {
    assert.equal(legendGestureOf(null, CARDS), null);
    assert.equal(legendGestureOf({ ...SOLO, kind: 'imposed' }, CARDS), null);
    assert.equal(legendGestureOf({ ...SOLO, played: { ...SOLO.played, printed: 'augmented-negotiators' } }, CARDS),
        null);
    assert.equal(legendGestureOf({ ...SOLO, played: { ...SOLO.played, holder: 's0-m04' } }, CARDS), null);
    assert.equal(legendGestureOf({ ...SOLO, played: { ...SOLO.played, zone: 'trash' } }, CARDS), null);
    assert.equal(legendGestureOf(SOLO, {}), null, 'sans catalogue, aucun type : rien');
    assert.deepEqual(legendGestureOf({ ...SOLO, paid: undefined }, CARDS).paid, []);
});

test('aucun lecteur lu avant lui ne revendique la Legend jouée ni les vaincus', () => {
    for (const step of [SOLO, PLAY, DEFEAT]) {
        for (const reader of [gestureOf, endGestureOf, turnGestureOf, sellGestureOf, callGestureOf, gearGestureOf,
            attackGestureOf, programTrashGestureOf, activateGestureOf, reactGestureOf, fightGestureOf,
            adjustGestureOf]) {
            assert.equal(reader(step), null, `${reader.name} ${step.actionId ?? step.step}`);
        }
        assert.equal(unitGestureOf(step, CARDS), null);
        assert.equal(programGestureOf(step, CARDS), null);
    }
    assert.equal(defeatGestureOf(SOLO), null);
    assert.equal(legendGestureOf(DEFEAT, CARDS), null);
});

test('defeatGestureOf : l’instruction `defeat` d’un effet nomme chaque vaincu et où il va', () => {
    assert.deepEqual(defeatGestureOf(DEFEAT), { name: 'defeat', seat: 1, defeated: [
        { card: 's1-m05', zone: 'trash', seat: 1 }, { card: 's0-l3', zone: 'removed', seat: 0 }], step: DEFEAT });
});

test('defeatGestureOf : une autre instruction, ou une défaite sans vaincu servi, n’est pas ce geste', () => {
    assert.equal(defeatGestureOf({ ...DEFEAT, revealed: { ...DEFEAT.revealed, verb: 'draw' } }), null);
    assert.equal(defeatGestureOf({ ...DEFEAT, revealed: { ...DEFEAT.revealed, defeated: [] } }), null);
    assert.equal(defeatGestureOf({ ...DEFEAT, step: 'fight' }), null);
    assert.equal(defeatGestureOf({ ...DEFEAT, kind: 'answer' }), null);
});

/** Le plateau servi après {Go Solo}, réduit à ce que le Legends area et le field lisent. */
const AFTER = readBoard({ sequence: 1, projection: {
    viewer: 0, sequence: 1, turn: 7, phase: 'main', activeSeat: 0, awaiting: { seat: 0, kind: 'main_phase' },
    legalActions: [], step: SOLO,
    board: { seats: [
        { seat: 0, bodies: [{ id: 's0-l3', zone: 'field', power: 7, modifiers: [], state: 'ready', lag: true, gears: [],
            cannotAttack: null, cannotAttackReason: null,
            goSolo: { text: 'GO SOLO · PEUT ATTAQUER', rule: '11.29.1' } }],
        legendsAway: [{ card: 's0-l3', zone: 'field', text: 'sur le field · Go Solo' }] },
        { seat: 1, bodies: [], legendsAway: [] }] },
    state: { seats: [
        { seat: 0, zones: { field: [{ id: 's0-l3', card: 'rogue-amendiares-preem-solo', owner: 0, faceUp: true,
            state: 'ready', lag: true }], legends: [{ id: 's0-l1', card: 'muamar-reyes-el-capita-n', owner: 0,
            faceUp: true, state: 'spent' }, { id: 's0-legends-01', hidden: true, state: 'spent' }] } },
        { seat: 1, zones: { legends: [] } },
    ] },
} });

test('readBoard recopie les Legends hors du Legends area servies, rien d’autre', () => {
    assert.deepEqual(seatAt(AFTER, 'p1').legendsAway,
        [{ card: 's0-l3', zone: 'field', text: 'sur le field · Go Solo' }]);
    assert.deepEqual(seatAt(AFTER, 'p2').legendsAway, []);
    const none = readBoard({ projection: { state: { seats: [{ seat: 0 }, { seat: 1 }] },
        board: { seats: [{ legendsAway: [{ card: '' }, { card: 's0-l3' }, 'x'] }, {}] } } });
    assert.deepEqual(seatAt(none, 'p1').legendsAway, [], 'une entrée sans carte ou sans texte n’est pas peinte');
});

test('le Legends area peint la place que la Legend a laissée, après les Legends encore là, son texte servi', () => {
    const html = legendsZoneHtml(seatAt(AFTER, 'p1'), 'p1', CTX);
    const slots = [...html.matchAll(/<div class="cp-legend-slot"( data-legend-away="([^"]+)")?>/g)];
    assert.equal(slots.length, 3);
    assert.equal(slots[2][2], 's0-l3');
    assert.match(html, /<div class="cp-legend-slot" data-legend-away="s0-l3"><div class="cp-pile__empty">sur le field · Go Solo<\/div><\/div>/);
    const removed = { ...seatAt(AFTER, 'p1'), legendsAway: [{ card: 's0-l3', zone: 'removed', text: 'hors du jeu' }] };
    assert.match(legendsZoneHtml(removed, 'p1', CTX), /cp-pile__empty">hors du jeu</);
    assert.doesNotMatch(legendsZoneHtml(seatAt(AFTER, 'p2'), 'p2', CTX), /data-legend-away/);
});

test('le badge de {Go Solo} est peint seulement quand le plateau le sert, son texte tel quel', () => {
    const seat = seatAt(AFTER, 'p1');
    const card = seat.zones.field[0];
    const html = bodySpotHtml(card, seat, seat.zones.field, CTX);
    assert.match(html, /<span class="cp-mark cp-mark--lag">LAG<\/span><span class="cp-mark cp-mark--solo" data-go-solo>GO SOLO · PEUT ATTAQUER<\/span>/);
    const plain = { ...seat, bodies: { 's0-l3': { ...seat.bodies['s0-l3'], goSolo: null } } };
    assert.doesNotMatch(bodySpotHtml(card, plain, seat.zones.field, CTX), /cp-mark--solo|PEUT ATTAQUER/);
});
