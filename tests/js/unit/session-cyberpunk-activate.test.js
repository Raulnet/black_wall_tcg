/*
 * Activer un effet (cyberpunk E9/5.37, ligne 3.12 du document des actions) : `board-activate.js`, éprouvé sans
 * navigateur sur le pas que la partie de fixture sert, relevé le 2026-12-15 depuis le point `activate` de
 * `cyberpunk-effects` : le siège 0 active `activate:s0-l1,l2` (Muamar Reyes, Legend face visible du Legends area,
 * « {Spend} Adjust a Gig by 1. »), et le pas d'après sert `paid: ['s0-l1']` (la source s'est dépensée) et `activated`.
 *
 * Les deux autres sources de la fiche — une carte du field et un Gear équipé — ne sont offertes à aucun des 32 points des
 * cinq parties de fixture (sondés par l'API : seules Hanako Arasaka et Muamar Reyes, toutes deux du Legends area, le
 * sont) ; elles sont éprouvées ici sur la même forme de pas, la source dans sa zone, sans rien réenregistrer.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { activateGestureOf } from '../../../public/js/session-cyberpunk/board-activate.js';
import { programGestureOf, programTrashGestureOf } from '../../../public/js/session-cyberpunk/board-program.js';
import { unitGestureOf } from '../../../public/js/session-cyberpunk/board-unit.js';
import { gearGestureOf } from '../../../public/js/session-cyberpunk/board-gear.js';
import { callGestureOf } from '../../../public/js/session-cyberpunk/board-call.js';
import { sellGestureOf } from '../../../public/js/session-cyberpunk/board-sell.js';
import { attackGestureOf } from '../../../public/js/session-cyberpunk/board-attack.js';
import { gestureOf } from '../../../public/js/session-cyberpunk/board-setup.js';
import { turnGestureOf } from '../../../public/js/session-cyberpunk/board-roll-in.js';

const CARDS = {
    'muamar-reyes-el-capita-n': { name: 'Muamar Reyes: El Capitán', type: 'Legend' },
    'augmented-negotiators': { name: 'Augmented Negotiators', type: 'Unit' },
    'zetatech-faceplate': { name: 'Zetatech Faceplate', type: 'Gear' },
};

/** Le pas servi au rang de la réponse, rejoué depuis `activate` (compte `player`, siège 0) : la Legend source. */
const LEGEND = { kind: 'answer', seat: 0, request: 'main_phase', rule: '10.18', actionId: 'activate:s0-l1,l2',
    decidedBy: null, paid: ['s0-l1'],
    activated: { effect: 4, card: 's0-l1', printed: 'muamar-reyes-el-capita-n', line: 2 }, skipped: [], pending: [] };

/** La même forme, la source une Unit du field dont le coût est deux Eddies. */
const FIELD = { ...LEGEND, actionId: 'activate:s0-m04,l0', paid: ['s0-eddies-00', 's0-eddies-01'],
    activated: { effect: 6, card: 's0-m04', printed: 'augmented-negotiators', line: 0 } };

/** La même forme, la source un Gear équipé (`equippedTo` servi dans l'état), dont le coût ne dépense rien. */
const GEAR = { ...LEGEND, actionId: 'activate:s0-m25,l0', paid: [],
    activated: { effect: 7, card: 's0-m25', printed: 'zetatech-faceplate', line: 0 } };

/** Le pas du CPU, vu du siège 0 : son identifiant d'action masqué ne se lit pas. */
const CPU = { ...LEGEND, seat: 1, actionId: 'activate:s1-legends-00,l0', decidedBy: 'declared', paid: ['s1-l1'],
    activated: { effect: 9, card: 's1-l1', printed: 'muamar-reyes-el-capita-n', line: 2 } };

test('activateGestureOf : la Legend du Legends area nomme le geste, sa source, son effet et ce qui a payé', () => {
    assert.deepEqual(activateGestureOf(LEGEND), { name: 'activate', seat: 0, card: 's0-l1',
        printed: 'muamar-reyes-el-capita-n', effect: 4, paid: ['s0-l1'], step: LEGEND });
});

test('activateGestureOf : une carte du field et un Gear équipé nomment le même geste, leur paiement tel que servi', () => {
    assert.deepEqual(activateGestureOf(FIELD), { name: 'activate', seat: 0, card: 's0-m04',
        printed: 'augmented-negotiators', effect: 6, paid: ['s0-eddies-00', 's0-eddies-01'], step: FIELD });
    assert.deepEqual(activateGestureOf(GEAR), { name: 'activate', seat: 0, card: 's0-m25',
        printed: 'zetatech-faceplate', effect: 7, paid: [], step: GEAR });
});

test('activateGestureOf : l’effet activé par le CPU nomme le même geste, de son côté', () => {
    assert.deepEqual(activateGestureOf(CPU), { name: 'activate', seat: 1, card: 's1-l1',
        printed: 'muamar-reyes-el-capita-n', effect: 9, paid: ['s1-l1'], step: CPU });
});

test('activateGestureOf : ni une réponse sans activation, ni un pas imposé, ni une source vide', () => {
    assert.equal(activateGestureOf({ ...LEGEND, activated: undefined }), null);
    assert.equal(activateGestureOf({ ...LEGEND, activated: { ...LEGEND.activated, card: '' } }), null);
    assert.equal(activateGestureOf({ ...LEGEND, kind: 'imposed' }), null);
    assert.equal(activateGestureOf({ kind: 'answer', seat: 0, played: { card: 's0-m32', zone: null } }), null);
    assert.equal(activateGestureOf(null), null);
});

test('activateGestureOf : un paiement mal formé se réduit aux identités servies', () => {
    assert.deepEqual(activateGestureOf({ ...LEGEND, paid: ['s0-l1', '', 3, null] }).paid, ['s0-l1']);
    assert.deepEqual(activateGestureOf({ ...LEGEND, paid: undefined }).paid, []);
});

test('les lecteurs lus avant lui ne revendiquent pas l’effet activé', () => {
    for (const step of [LEGEND, FIELD, GEAR, CPU]) {
        assert.equal(gestureOf(step), null);
        assert.equal(turnGestureOf(step), null);
        assert.equal(sellGestureOf(step), null);
        assert.equal(unitGestureOf(step, CARDS), null);
        assert.equal(callGestureOf(step), null);
        assert.equal(gearGestureOf(step), null);
        assert.equal(attackGestureOf(step), null);
        assert.equal(programGestureOf(step, CARDS), null);
        assert.equal(programTrashGestureOf(step), null);
    }
});
