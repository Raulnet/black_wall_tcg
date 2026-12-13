/*
 * Jouer un Gear (cyberpunk E9/5.8, B5) : `board-gear.js`, éprouvé sans navigateur sur le pas que la partie de fixture
 * sert, relevé le 2026-12-13 : le rang 79 de `cyberpunk-board` (le siège 0 équipe Riot Shield à Augmented Negotiators
 * depuis le point `play-gear`). Aucune des quatre parties de fixture ne fait équiper un Gear au CPU : son pas est celui du
 * joueur vu du siège 0, l'identifiant d'action masqué par la place comme au rang 32 de `cyberpunk-turn`. On éprouve que
 * seule une carte jouée AVEC un porteur nomme le geste, sans rien lire de l'identifiant de l'action ; que le lecteur de
 * la Unit ne le revendique pas, ni lui celui de la Unit ; et que le field peint le Gear sous son porteur, avec la Power
 * servie.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { gearGestureOf } from '../../../public/js/session-cyberpunk/board-gear.js';
import { unitGestureOf } from '../../../public/js/session-cyberpunk/board-unit.js';
import { callGestureOf } from '../../../public/js/session-cyberpunk/board-call.js';
import { sellGestureOf } from '../../../public/js/session-cyberpunk/board-sell.js';
import { fieldZoneHtml } from '../../../public/js/session-cyberpunk/board-field.js';

const CARDS = {
    'riot-shield': { name: 'Riot Shield', type: 'Gear', cost: 2, power: 1 },
    'augmented-negotiators': { name: 'Augmented Negotiators', type: 'Unit', cost: 3, power: 2 },
};

/** Le pas servi au rang 79 de `cyberpunk-board` (compte `player`, siège 0). */
const EQUIPPED = { kind: 'answer', seat: 0, request: 'main_phase', rule: '8.10', actionId: 'play_gear:s0-m19,s0-m04',
    decidedBy: null, paid: ['s0-eddies-00', 's0-l1'],
    played: { card: 's0-m19', printed: 'riot-shield', zone: 'field', state: null, lag: false, holder: 's0-m04',
        gears: [] },
    skipped: [], pending: [], powers: { played: null, holder: 3, holderBefore: 2 } };

/** Le même pas joué par le CPU, vu du siège 0 : l'identifiant d'action masqué par la place, ce qui a payé aussi. */
const CPU = { ...EQUIPPED, seat: 1, actionId: 'play_gear:s1-hand-02,s1-m04', decidedBy: 'declared',
    paid: ['s1-legends-00', 's1-eddies-00'], played: { ...EQUIPPED.played, card: 's1-m19', holder: 's1-m04' } };

test('gearGestureOf : le Gear équipé nomme le geste, sa carte, son porteur, son joueur et ce qui a payé', () => {
    // E9/5.19 : la Power du porteur avant le Gear est celle que le pas sert (`powers.holderBefore`), jamais recomposée.
    assert.deepEqual(gearGestureOf(EQUIPPED), { name: 'gear', seat: 0, card: 's0-m19', holder: 's0-m04',
        paid: ['s0-eddies-00', 's0-l1'], before: 2, step: EQUIPPED });
    assert.equal(gearGestureOf({ ...EQUIPPED, powers: { played: null, holder: 3 } }).before, null,
        'sans `holderBefore`, aucune Power d\'avant');
});

test('gearGestureOf : le Gear du CPU nomme le même geste, son identifiant d\'action masqué ne se lit pas', () => {
    assert.deepEqual(gearGestureOf(CPU), { name: 'gear', seat: 1, card: 's1-m19', holder: 's1-m04',
        paid: ['s1-legends-00', 's1-eddies-00'], before: 2, step: CPU });
});

test('gearGestureOf : ni une carte sans porteur, ni un pas sans `played`, ni une demande', () => {
    const unit = { ...EQUIPPED, played: { ...EQUIPPED.played, printed: 'augmented-negotiators', holder: null } };
    assert.equal(gearGestureOf(unit), null);
    assert.equal(gearGestureOf({ ...EQUIPPED, played: { ...EQUIPPED.played, holder: '' } }), null);
    assert.equal(gearGestureOf({ ...EQUIPPED, played: undefined }), null);
    assert.equal(gearGestureOf({ ...EQUIPPED, kind: 'imposed' }), null);
    assert.equal(gearGestureOf(null), null);
});

test('les autres lecteurs ne revendiquent pas le Gear équipé, et le Gear ne revendique pas la Unit', () => {
    assert.equal(unitGestureOf(EQUIPPED, CARDS), null);
    assert.equal(callGestureOf(EQUIPPED), null);
    assert.equal(sellGestureOf(EQUIPPED), null);
    const unit = { ...EQUIPPED, played: { ...EQUIPPED.played, card: 's0-m04', printed: 'augmented-negotiators',
        holder: null } };
    assert.equal(unitGestureOf(unit, CARDS)?.name, 'unit');
    assert.equal(gearGestureOf(unit), null);
});

test('le field peint le Gear sous son porteur, la Power du porteur étant celle que `board` sert', () => {
    const seat = {
        zones: { field: [
            { id: 's0-m04', card: 'augmented-negotiators', state: 'ready', lag: false, equippedTo: null },
            { id: 's0-m19', card: 'riot-shield', state: null, lag: false, equippedTo: 's0-m04' },
        ] },
        bodies: { 's0-m04': { id: 's0-m04', power: 3, state: 'ready', lag: false, gears: ['s0-m19'] } },
    };
    const html = fieldZoneHtml(seat, 'p1', { cards: CARDS, t: {} });
    assert.match(html, /<div class="cp-equip" data-cp-g="1">/);
    assert.match(html, /data-id="s0-m19" data-gear data-cp-k="1"/);
    assert.match(html, /data-id="s0-m04"[^>]*>.*cp-card__power is-up">3</s);
    assert.equal((html.match(/class="cp-spot/g) ?? []).length, 1, 'un Gear équipé ne prend pas d\'emplacement');
});
