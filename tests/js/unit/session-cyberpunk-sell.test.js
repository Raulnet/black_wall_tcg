/*
 * Sell for Turn (cyberpunk E9/5.5, la première moitié de B4) : `board-sell.js`, éprouvé sans navigateur sur le pas que
 * `/state` sert au rang 14 de `cyberpunk-board`, juste après la vente de Take Control par le siège 0 (point `sell`),
 * relevé le 2026-12-13 ; et sur le MÊME pas porté par le siège 1, la vente du CPU, qu'aucune partie de fixture ne porte
 * (aucune déclaration ne fait vendre le CPU) : son geste ne s'éprouve qu'ici, jamais au navigateur.
 *
 * On éprouve que seule une réponse qui sert `sold` nomme le geste, sans rien deviner de l'identifiant de l'action ; que
 * les autres lecteurs de pas ne le revendiquent pas ; et que l'Eddies area peint la carte vendue FACE VISIBLE (ADR 0667)
 * et le nombre d'Eddies tel que servi, sans l'additionner.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { sellGestureOf } from '../../../public/js/session-cyberpunk/board-sell.js';
import { endGestureOf } from '../../../public/js/session-cyberpunk/board-end.js';
import { turnGestureOf } from '../../../public/js/session-cyberpunk/board-roll-in.js';
import { gestureOf } from '../../../public/js/session-cyberpunk/board-setup.js';
import { eddiesZoneHtml } from '../../../public/js/session-cyberpunk/board-eddies.js';

/** Le pas servi au rang 14 de `cyberpunk-board` (compte `player`, siège 0). */
const SOLD = { kind: 'answer', seat: 0, request: 'main_phase', rule: '8.11', actionId: 'sell_for_turn:s0-m37',
    decidedBy: null, sold: 's0-m37' };

test('sellGestureOf : la réponse qui a vendu nomme le geste, sa carte et son vendeur', () => {
    assert.deepEqual(sellGestureOf(SOLD), { name: 'sell', seat: 0, card: 's0-m37', step: SOLD });
});

test('sellGestureOf : la vente du CPU nomme le même geste, côté adverse', () => {
    const cpu = { ...SOLD, seat: 1, actionId: 'sell_for_turn:s1-m05', decidedBy: 'baseline', sold: 's1-m05' };
    assert.deepEqual(sellGestureOf(cpu), { name: 'sell', seat: 1, card: 's1-m05', step: cpu });
});

test('sellGestureOf : sans `sold` servi, aucun geste — l\'identifiant de l\'action ne se lit pas', () => {
    assert.equal(sellGestureOf(null), null);
    assert.equal(sellGestureOf({ ...SOLD, sold: undefined }), null);
    assert.equal(sellGestureOf({ ...SOLD, sold: '' }), null);
    assert.equal(sellGestureOf({ ...SOLD, kind: 'imposed' }), null);
    assert.equal(sellGestureOf({ kind: 'answer', seat: 0, request: 'main_phase', actionId: 'play_unit:s0-m01',
        paid: ['s0-m37'], played: 's0-m01' }), null);
});

test('le pas de la vente n\'est revendiqué par aucun autre lecteur', () => {
    assert.equal(gestureOf(SOLD), null);
    assert.equal(endGestureOf(SOLD), null);
    assert.equal(turnGestureOf(SOLD), null);
});

test('eddiesZoneHtml : la carte vendue face visible, les Eddies prêts / total tels que servis', () => {
    const ctx = { cards: { 'take-control': { name: 'Take Control' } }, t: {} };
    const seat = {
        seat: 0,
        zones: { eddies: [{ id: 's0-m37', card: 'take-control', owner: 0, faceUp: true, state: 'ready' }] },
        counts: { eddies: 1 },
        eddies: { ready: 1, total: 1 },
        bodies: {},
    };
    const html = eddiesZoneHtml(seat, 'p1', ctx);
    assert.match(html, /data-k="p1-eddies"/);
    assert.match(html, /class="cp-card[^"]*"[^>]*data-id="s0-m37"/);
    assert.doesNotMatch(html, /cp-back/);
    // E9/5.19 : « prêts / total » servis (`board.seats[].eddies`) au lieu du seul compte.
    assert.match(html, /<div class="cp-eddies__sum">€\$ <b>1<\/b><small>\/ 1<\/small><\/div>/);

    const shown = eddiesZoneHtml({ ...seat, eddies: { ready: 4, total: 6 } }, 'p1', ctx);
    assert.match(shown, /<b>4<\/b><small>\/ 6<\/small>/, 'les nombres servis, jamais recomptés depuis la zone');
});
