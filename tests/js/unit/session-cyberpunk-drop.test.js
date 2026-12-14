/*
 * Les destinations du glisser (cyberpunk E9/5.17, B3b) : `board-drop.js`, éprouvé sans navigateur sur la projection que
 * `/state` sert au point `main-phase` de `cyberpunk-turn` (`fixtures/cyberpunk-projections.json`), et sur une offre
 * `play_gear` posée à la main (aucun point de la fixture unitaire n'en sert).
 *
 * On éprouve qu'une carte n'a de destination que pour une offre servie qui la désigne et que le tableau du kit sait
 * poser (une Unit au field, une vente aux Eddies, un Gear sur son porteur, un Program au centre — E9/5.30), dans l'ordre
 * servi, sous le libellé servi, l'identifiant servi en `action` ; qu'une demande posée à
 * l'autre siège, une partie finie ou une page qui ne joue pas n'en ont aucune.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';
import { dropsOf } from '../../../public/js/session-cyberpunk/board-drop.js';

const FIXTURE = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-projections.json', import.meta.url), 'utf8'));
const MAIN = (() => {
    const entry = FIXTURE.points['cyberpunk-turn/main-phase'];

    return readBoard({ sequence: entry.sequence, projection: entry.projection });
})();
const CTX = { cards: { 'augmented-negotiators': { name: 'Augmented Negotiators', type: 'Unit' } },
    t: { 'card.facedown': 'Carte cachée', 'offer.priced': '{label} · {cost} €$' } };

test('une Unit de la main offerte au field : un emplacement neuf du field, l’offre servie', () => {
    const offer = MAIN.legalActions.find((one) => one.id === 'play_unit:s0-m02');
    // E9/5.19 : le cartouche porte le prix servi de l'offre (`legalActions[].cost`), la forme de l'épreuve.
    assert.equal(offer.cost, 2);
    assert.deepEqual(dropsOf(MAIN, 's0-m02', CTX), [{ key: offer.id, kind: 'slot', place: 'field',
        label: `${offer.label} · 2 €$`, ok: true, action: offer.id }]);
});

test('une carte offerte au Program et à la vente : le centre de la table, puis l’Eddies area entière', () => {
    const served = MAIN.legalActions.filter((one) => one.designates.includes('s0-m38')).map((one) => one.kind);
    assert.deepEqual(served, ['play_program', 'sell_for_turn']);
    // La vente est servie `cost: null` : son cartouche n'écrit aucun prix.
    assert.equal(MAIN.legalActions.find((one) => one.kind === 'sell_for_turn').cost, null);
    // E9/5.30 : le Program a sa destination, le centre de la table (B5), sous le libellé et le prix servis.
    const program = MAIN.legalActions.find((one) => one.id === 'play_program:s0-m38');
    assert.ok(Number.isInteger(program.cost));
    assert.deepEqual(dropsOf(MAIN, 's0-m38', CTX), [
        { key: program.id, kind: 'center', place: 'center', label: `${program.label} · ${program.cost} €$`, ok: true,
            action: program.id },
        { key: 'sell_for_turn:s0-m38', kind: 'zone', place: 'eddies', label: 'Sell for Turn', ok: true,
            action: 'sell_for_turn:s0-m38' }]);
});

test('un Gear offert à un porteur : la carte du porteur, nommée comme au menu', () => {
    const holder = MAIN.seats.find((seat) => seat.seat === 0).zones.field.find((card) => !card.hidden && card.card);
    assert.ok(holder, 'une carte face visible sur le field du siège 0');
    const gear = { id: `play_gear:s0-m19,${holder.id}`, kind: 'play_gear', label: 'Équiper', rule: '4.10',
        designates: ['s0-m19', holder.id] };
    const model = { ...MAIN, legalActions: [...MAIN.legalActions, gear] };
    const name = CTX.cards[holder.card]?.name ?? holder.card;
    assert.deepEqual(dropsOf(model, 's0-m19', CTX), [{ key: gear.id, kind: 'card', place: holder.id,
        label: `Équiper · ${name}`, ok: true, action: gear.id }]);
    assert.deepEqual(dropsOf(model, holder.id, CTX).map((drop) => drop.key), [],
        'le porteur désigné en second n’est pas une carte qu’on glisse');
    const priced = { ...MAIN, legalActions: [...MAIN.legalActions, { ...gear, cost: 1 }] };
    assert.equal(dropsOf(priced, 's0-m19', CTX)[0].label, `Équiper · ${name} · 1 €$`, 'le prix suit le porteur');
});

test('une carte sans offre, une demande à l’autre siège, une partie finie, une page qui ne joue pas : rien', () => {
    assert.deepEqual(dropsOf(MAIN, 's0-m01', CTX), []);
    assert.deepEqual(dropsOf({ ...MAIN, awaiting: { ...MAIN.awaiting, seat: 1 } }, 's0-m02', CTX), []);
    assert.deepEqual(dropsOf({ ...MAIN, result: { winner: 0 } }, 's0-m02', CTX), []);
    assert.deepEqual(dropsOf(MAIN, 's0-m02', CTX, false), []);
    assert.deepEqual(dropsOf(MAIN, '', CTX), []);
});
