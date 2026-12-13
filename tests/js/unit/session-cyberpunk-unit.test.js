/*
 * Jouer une Unit (cyberpunk E9/5.7, B3) : `board-unit.js`, éprouvé sans navigateur sur les deux pas que la partie de
 * fixture sert, relevés le 2026-12-13 : le rang 15 de `cyberpunk-board` (le siège 0 joue Corpo Security depuis le point
 * `play-unit`) et le rang 32 de `cyberpunk-turn` (le CPU joue Jacked-In Voodoo Boy, son identifiant d'action masqué par
 * la place). On éprouve que seule une carte jouée SUR LE FIELD, sans porteur, et que le catalogue dit Unit nomme le
 * geste, sans rien lire de l'identifiant de l'action ; que les autres lecteurs de pas ne le revendiquent pas ; et que le
 * field peint la Unit avec le Lag servi.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { unitGestureOf } from '../../../public/js/session-cyberpunk/board-unit.js';
import { sellGestureOf } from '../../../public/js/session-cyberpunk/board-sell.js';
import { endGestureOf } from '../../../public/js/session-cyberpunk/board-end.js';
import { turnGestureOf } from '../../../public/js/session-cyberpunk/board-roll-in.js';
import { gestureOf } from '../../../public/js/session-cyberpunk/board-setup.js';
import { fieldZoneHtml } from '../../../public/js/session-cyberpunk/board-field.js';

const CARDS = {
    'corpo-security': { name: 'Corpo Security', type: 'Unit', cost: 2, power: 2 },
    'jacked-in-voodoo-boy': { name: 'Jacked-In Voodoo Boy', type: 'Unit', cost: 2, power: 2 },
    'a-gear': { name: 'A Gear', type: 'Gear' },
    'a-legend': { name: 'A Legend', type: 'Legend' },
};

/** Le pas servi au rang 15 de `cyberpunk-board` (compte `player`, siège 0). */
const PLAYED = { kind: 'answer', seat: 0, request: 'main_phase', rule: '8.10', actionId: 'play_unit:s0-m01',
    decidedBy: null, paid: ['s0-m37', 's0-legends-02'],
    played: { card: 's0-m01', printed: 'corpo-security', zone: 'field', state: 'ready', lag: true, holder: null,
        gears: [] },
    skipped: [], pending: [], powers: { played: 2, holder: null } };

/** Le pas servi au rang 32 de `cyberpunk-turn`, vu du siège 0 : le CPU joue une Unit. */
const CPU = { kind: 'answer', seat: 1, request: 'main_phase', rule: '8.10', actionId: 'play_unit:s1-hand-00',
    decidedBy: 'declared', paid: ['s1-legends-00', 's1-legends-01'],
    played: { card: 's1-m01', printed: 'jacked-in-voodoo-boy', zone: 'field', state: 'ready', lag: true, holder: null,
        gears: [] },
    skipped: [], pending: [], powers: { played: 2, holder: null } };

test('unitGestureOf : la Unit jouée nomme le geste, sa carte, son joueur et ce qui a payé, dans l\'ordre servi', () => {
    assert.deepEqual(unitGestureOf(PLAYED, CARDS),
        { name: 'unit', seat: 0, card: 's0-m01', paid: ['s0-m37', 's0-legends-02'], step: PLAYED });
});

test('unitGestureOf : la Unit du CPU nomme le même geste, son identifiant d\'action masqué ne se lit pas', () => {
    assert.deepEqual(unitGestureOf(CPU, CARDS),
        { name: 'unit', seat: 1, card: 's1-m01', paid: ['s1-legends-00', 's1-legends-01'], step: CPU });
});

test('unitGestureOf : ni un Gear, ni un Program, ni une Legend, ni un pas sans `played`', () => {
    const gear = { ...PLAYED, played: { ...PLAYED.played, printed: 'a-gear', holder: 's0-m01' } };
    const program = { ...PLAYED, played: { ...PLAYED.played, zone: 'trash' } };
    const legend = { ...PLAYED, played: { ...PLAYED.played, printed: 'a-legend' } };
    assert.equal(unitGestureOf(gear, CARDS), null);
    assert.equal(unitGestureOf(program, CARDS), null);
    assert.equal(unitGestureOf(legend, CARDS), null);
    assert.equal(unitGestureOf({ ...PLAYED, played: undefined }, CARDS), null);
    assert.equal(unitGestureOf({ ...PLAYED, kind: 'imposed' }, CARDS), null);
    assert.equal(unitGestureOf(null, CARDS), null);
    assert.equal(unitGestureOf(PLAYED, {}), null, 'sans le catalogue, aucun type deviné');
});

test('unitGestureOf : un `paid` absent est une liste vide, jamais un montant deviné', () => {
    assert.deepEqual(unitGestureOf({ ...PLAYED, paid: undefined }, CARDS).paid, []);
});

test('le pas de la Unit jouée n\'est revendiqué par aucun autre lecteur', () => {
    assert.equal(gestureOf(PLAYED), null);
    assert.equal(endGestureOf(PLAYED), null);
    assert.equal(turnGestureOf(PLAYED), null);
    assert.equal(sellGestureOf(PLAYED), null);
});

test('fieldZoneHtml : la Unit jouée ready, avec le Lag servi', () => {
    const ctx = { cards: CARDS, t: { 'mark.lag': 'LAG' } };
    const seat = {
        seat: 0,
        zones: { field: [{ id: 's0-m01', card: 'corpo-security', owner: 0, faceUp: true, state: 'ready', lag: true,
            equippedTo: null }] },
        bodies: { 's0-m01': { id: 's0-m01', zone: 'field', power: 2, state: 'ready', lag: true, gears: [] } },
    };
    const html = fieldZoneHtml(seat, 'p1', ctx);
    assert.match(html, /<div class="cp-spot"><div class="cp-card[^"]*"[^>]*data-id="s0-m01"/);
    assert.match(html, /<span class="cp-mark cp-mark--lag">LAG<\/span>/);
    const lagless = fieldZoneHtml({ ...seat, bodies: { 's0-m01': { ...seat.bodies['s0-m01'], lag: false } } }, 'p1', ctx);
    assert.doesNotMatch(lagless, /cp-mark--lag/, 'le Lag est celui de `board`, jamais celui de l\'état brut');
});
