/*
 * Jouer un Program (cyberpunk E9/5.30, B5) : `board-program.js`, éprouvé sans navigateur sur les pas que la partie de
 * fixture sert, relevés le 2026-12-14 depuis le point `activate` de `cyberpunk-effects` (rang 94) : le siège 0 joue
 * Safety Override (`play_program:s0-m32`, rang 95), puis, son choix répondu, le pas imposé qui finit son effet et le met
 * au trash. Le pas du CPU est celui du joueur vu du siège 0, l'identifiant d'action masqué par la place. On éprouve que
 * seule une carte jouée hors de toute zone et que le catalogue dit Program nomme le geste, que seule la fin d'un effet
 * qui envoie le Program au trash nomme le second, et qu'aucun autre lecteur ne revendique ces pas.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { programGestureOf, programTrashGestureOf } from '../../../public/js/session-cyberpunk/board-program.js';
import { unitGestureOf } from '../../../public/js/session-cyberpunk/board-unit.js';
import { gearGestureOf } from '../../../public/js/session-cyberpunk/board-gear.js';
import { callGestureOf } from '../../../public/js/session-cyberpunk/board-call.js';
import { sellGestureOf } from '../../../public/js/session-cyberpunk/board-sell.js';
import { dropsOf } from '../../../public/js/session-cyberpunk/board-drop.js';

const CARDS = {
    'safety-override': { name: 'Safety Override', type: 'Program', cost: 2, power: null },
    'augmented-negotiators': { name: 'Augmented Negotiators', type: 'Unit', cost: 3, power: 2 },
};

/** Le pas servi au rang 95 de `cyberpunk-effects` rejoué depuis `activate` (compte `player`, siège 0). */
const PLAYED = { kind: 'answer', seat: 0, request: 'main_phase', rule: '4.14', actionId: 'play_program:s0-m32',
    decidedBy: null, paid: ['s0-eddies-00', 's0-eddies-01'],
    played: { card: 's0-m32', printed: 'safety-override', zone: null, state: null, lag: false, holder: null, gears: [] },
    skipped: [], pending: [{ effect: 4, card: 's0-m32', printed: 'safety-override', line: 0 }] };

/** Le même pas joué par le CPU, vu du siège 0. */
const CPU = { ...PLAYED, seat: 1, actionId: 'play_program:s1-hand-03', decidedBy: 'declared',
    paid: ['s1-legends-00', 's1-eddies-00'], played: { ...PLAYED.played, card: 's1-m32' },
    pending: [{ effect: 9, card: 's1-m32', printed: 'safety-override', line: 0 }] };

/** Le pas imposé qui finit l'effet de Safety Override et la met au trash. */
const FINISHED = { kind: 'imposed', step: 'finish_effect', rules: ['10.11.3', '10.2.5'], seat: 0,
    revealed: { effect: 4, card: 's0-m32', printed: 'safety-override',
        program: { card: 's0-m32', printed: 'safety-override', to: 'trash' } } };

test('programGestureOf : le Program joué nomme le geste, sa carte, son joueur, ce qui a payé et ses effets', () => {
    assert.deepEqual(programGestureOf(PLAYED, CARDS), { name: 'program', seat: 0, card: 's0-m32',
        printed: 'safety-override', paid: ['s0-eddies-00', 's0-eddies-01'], pending: [4], step: PLAYED });
});

test('programGestureOf : le Program du CPU nomme le même geste, son identifiant d’action masqué ne se lit pas', () => {
    assert.deepEqual(programGestureOf(CPU, CARDS), { name: 'program', seat: 1, card: 's1-m32',
        printed: 'safety-override', paid: ['s1-legends-00', 's1-eddies-00'], pending: [9], step: CPU });
});

test('programGestureOf : ni une carte posée dans une zone, ni un porteur, ni un autre type, ni une demande', () => {
    assert.equal(programGestureOf({ ...PLAYED, played: { ...PLAYED.played, zone: 'field' } }, CARDS), null);
    assert.equal(programGestureOf({ ...PLAYED, played: { ...PLAYED.played, holder: 's0-m04' } }, CARDS), null);
    assert.equal(programGestureOf({ ...PLAYED, played: { ...PLAYED.played, printed: 'augmented-negotiators' } },
        CARDS), null);
    assert.equal(programGestureOf(PLAYED, {}), null, 'un type que le catalogue ne sert pas ne se devine pas');
    assert.equal(programGestureOf({ ...PLAYED, played: undefined }, CARDS), null);
    assert.equal(programGestureOf({ ...PLAYED, kind: 'imposed' }, CARDS), null);
    assert.equal(programGestureOf(null, CARDS), null);
});

test('programTrashGestureOf : la fin de l’effet qui met le Program au trash nomme le geste et sa carte', () => {
    assert.deepEqual(programTrashGestureOf(FINISHED), { name: 'programTrash', seat: 0, card: 's0-m32',
        printed: 'safety-override', step: FINISHED });
});

test('programTrashGestureOf : ni un Program envoyé ailleurs, ni la fin d’un effet sans Program, ni une réponse', () => {
    const under = { ...FINISHED, revealed: { ...FINISHED.revealed, program: { ...FINISHED.revealed.program,
        to: 'deck_bottom' } } };
    assert.equal(programTrashGestureOf(under), null);
    assert.equal(programTrashGestureOf({ ...FINISHED, revealed: { effect: 4, card: 's0-m04' } }), null);
    assert.equal(programTrashGestureOf({ ...FINISHED, step: 'resolve_instruction' }), null);
    assert.equal(programTrashGestureOf({ ...FINISHED, kind: 'answer' }), null);
    assert.equal(programTrashGestureOf(PLAYED), null);
    assert.equal(programTrashGestureOf(null), null);
});

test('les autres lecteurs ne revendiquent ni le Program joué, ni sa fin', () => {
    for (const step of [PLAYED, CPU, FINISHED]) {
        assert.equal(unitGestureOf(step, CARDS), null);
        assert.equal(gearGestureOf(step), null);
        assert.equal(callGestureOf(step), null);
        assert.equal(sellGestureOf(step), null);
    }
    assert.equal(programGestureOf(FINISHED, CARDS), null);
});

test('dropsOf : un Program de la main offert se lâche au centre de la table, sous le libellé et le prix servis', () => {
    const offer = { id: 'play_program:s0-m32', kind: 'play_program', label: 'Jouer', rule: '4.14',
        designates: ['s0-m32'], cost: 2, gain: null };
    const model = { viewer: 0, result: null, awaiting: { kind: 'main_phase', seat: 0 }, legalActions: [offer],
        seats: [] };
    const ctx = { cards: CARDS, t: { 'offer.priced': '{label} · {cost} €$' } };
    assert.deepEqual(dropsOf(model, 's0-m32', ctx), [{ key: offer.id, kind: 'center', place: 'center',
        label: 'Jouer · 2 €$', ok: true, action: offer.id }]);
    assert.deepEqual(dropsOf(model, 's0-m32', ctx, false), [], 'une page qui ne joue pas');
});
