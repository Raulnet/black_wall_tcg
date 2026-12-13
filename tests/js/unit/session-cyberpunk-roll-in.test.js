/*
 * Le début du tour et le roll in (cyberpunk E9/5.3, B2) : `board-roll-in.js`, éprouvé sans navigateur sur la projection
 * que `/state` sert au point `roll-in` de `cyberpunk-turn` (`fixtures/cyberpunk-projections.json`) et sur des pas
 * recopiés de ce que `/advance` et `/action` ont servi le 2026-12-13 depuis `end-of-turn` et `roll-in`.
 *
 * On éprouve que les dés offerts sont ceux de `legalActions`, dans l'ordre et sous le libellé servis, chacun avec le
 * dé qu'il désigne ; que la boîte ne porte un bouton qu'une fois un dé choisi, celui de son offre ; que chaque pas du
 * début du tour nomme son geste, et le roll in le dé et la valeur que le serveur sert ; que le fixer et le Gig area
 * marquent un dé de son identité.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, seatAt } from '../../../public/js/session-cyberpunk/board-read.js';
import { drawnOf, readiedOf, rolledOf, rollInAskHtml, rollInOf, turnGestureOf }
    from '../../../public/js/session-cyberpunk/board-roll-in.js';
import { askHtml } from '../../../public/js/session-cyberpunk/board-ask.js';
import { fixerZoneHtml } from '../../../public/js/session-cyberpunk/board-fixer.js';
import { gigAreaHtml } from '../../../public/js/session-cyberpunk/board-gigs.js';

const FIXTURE = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-projections.json', import.meta.url), 'utf8'));
const point = (name) => {
    const entry = FIXTURE.points[name];

    return readBoard({ sequence: entry.sequence, projection: entry.projection });
};
const T = { 'ask.roll_in_pick': 'Choisissez un dé.' };
const CTX = { cards: {}, t: T };
const ids = (html, attr) => [...html.matchAll(new RegExp(`${attr}="([^"]+)"`, 'g'))].map((m) => m[1]);

/** Les pas tels que le serveur les a servis au compte `player` (siège 0). */
const STEPS = {
    begin: { kind: 'imposed', step: 'begin_turn', rules: ['8.18'], seat: 1, revealed: [] },
    check: { kind: 'imposed', step: 'check_seven_gigs', rules: ['1.11.1', '8.6.1', '1.10', '1.10.1'], seat: 0,
        revealed: { gigs: 1 } },
    ready: { kind: 'imposed', step: 'ready', rules: ['8.6.3', '7.7.4'], seat: 0, revealed: [],
        readied: ['s0-legends-00', 's0-legends-01', 's0-legends-02', 's0-eddies-00'] },
    draw: { kind: 'imposed', step: 'draw', rules: ['8.6.4', '8.6.4.1', '1.14'], seat: 1, revealed: [],
        drawn: [{ seat: 1, cards: ['s1-hand-06'] }] },
    mine: { kind: 'answer', seat: 0, request: 'roll_in', rule: '8.6.5.1', actionId: 'roll_gig:s0-d4', decidedBy: null,
        rolled: { die: 's0-d4', value: 3 } },
    theirs: { kind: 'answer', seat: 1, request: 'roll_in', rule: '8.6.5.1', actionId: 'roll_gig:s1-d4',
        decidedBy: 'declared', rolled: { die: 's1-d4', value: 2 } },
    open: { kind: 'imposed', step: 'open_main_phase', rules: ['8.8'], seat: 1, revealed: [] },
};

test('rollInOf : les offres servies, dans leur ordre et sous leur libellé, chacune avec le dé qu\'elle désigne', () => {
    const m = point('cyberpunk-turn/roll-in');
    const question = rollInOf(m);
    assert.equal(question.rule, '8.6.5.1');
    assert.deepEqual(question.offers.map((offer) => offer.id), m.legalActions.map((offer) => offer.id));
    assert.deepEqual(question.offers[0], { id: 'roll_gig:s0-d10', label: 'Lancer ce dé', die: 's0-d10' });
    assert.ok(!question.offers.some((offer) => offer.die === 's0-d20'), 'le d20 n\'est pas offert tant qu\'il reste un dé');
});

test('rollInOf : rien hors d\'un roll in posé au siège qui regarde', () => {
    assert.equal(rollInOf(point('cyberpunk-turn/main-phase')), null);
    assert.equal(rollInOf(point('cyberpunk-turn/end-of-turn')), null);
    const m = point('cyberpunk-turn/roll-in');
    assert.equal(rollInOf({ ...m, awaiting: { ...m.awaiting, seat: 1 } }), null, 'posé au CPU : il lance sans choix');
    assert.equal(rollInOf({ ...m, viewer: null }), null);
    assert.equal(rollInOf({ ...m, result: { winner: 0 } }), null);
});

test('rollInAskHtml : la consigne avant un choix, puis le bouton de l\'offre choisie seulement', () => {
    const m = point('cyberpunk-turn/roll-in');
    const before = rollInAskHtml(m, T, null);
    assert.match(before, /data-roll-hint>Choisissez un dé\. <span class="cp-ask__rule">8\.6\.5\.1<\/span>/);
    assert.deepEqual(ids(before, 'data-action'), []);
    const after = rollInAskHtml(m, T, 'roll_gig:s0-d4');
    assert.deepEqual(ids(after, 'data-action'), ['roll_gig:s0-d4']);
    assert.match(after, />Lancer ce dé<\/button>/);
    assert.deepEqual(ids(rollInAskHtml(m, T, 'roll_gig:s0-d20'), 'data-action'), [], 'une offre non servie : rien');
    assert.deepEqual(ids(askHtml(m, T, 'roll_gig:s0-d6'), 'data-action'), ['roll_gig:s0-d6']);
    assert.equal(rollInAskHtml(point('cyberpunk-turn/main-phase'), T, null), '');
});

test('turnGestureOf : chaque pas du début du tour nomme son geste, le roll in quel que soit le siège', () => {
    assert.deepEqual(turnGestureOf(STEPS.begin), { name: 'turn', seat: 1, step: STEPS.begin });
    assert.equal(turnGestureOf(STEPS.check).name, 'count');
    assert.equal(turnGestureOf(STEPS.ready).name, 'ready');
    assert.equal(turnGestureOf(STEPS.draw).name, 'draw');
    assert.deepEqual(turnGestureOf(STEPS.mine), { name: 'rollIn', seat: 0, step: STEPS.mine });
    assert.equal(turnGestureOf(STEPS.theirs).seat, 1);
    assert.equal(turnGestureOf(STEPS.open), null, '2.11 : le segment MAIN s\'allume au repeint, sans geste');
    assert.equal(turnGestureOf({ kind: 'origin' }), null);
    assert.equal(turnGestureOf({ ...STEPS.mine, rolled: { die: '', value: null } }), null);
    assert.equal(turnGestureOf(null), null);
});

test('rolledOf, drawnOf, readiedOf : ce que le pas sert, recopié', () => {
    assert.deepEqual(rolledOf(STEPS.mine), { die: 's0-d4', value: 3 });
    assert.deepEqual(drawnOf(STEPS.draw, 1), ['s1-hand-06']);
    assert.deepEqual(drawnOf(STEPS.draw, 0), []);
    assert.deepEqual(readiedOf(STEPS.ready), STEPS.ready.readied);
    assert.deepEqual(readiedOf(STEPS.begin), []);
});

test('le fixer et le Gig area : un dé porte l\'identité servie (E9/4.2), un emplacement vide n\'en porte pas', () => {
    const m = point('cyberpunk-turn/roll-in');
    const served = FIXTURE.points['cyberpunk-turn/roll-in'].projection.board.seats[0].dice.fixer.map((die) => die.id);
    assert.deepEqual(seatAt(m, 'p1').zones.fixer.map((die) => die.id), served, 'recopiée du plateau, jamais composée');
    assert.deepEqual(ids(fixerZoneHtml(seatAt(m, 'p1'), 'p1', CTX), 'data-die'),
        ['s0-d20', 's0-d12', 's0-d10', 's0-d8', 's0-d6', 's0-d4']);
    const seat = { ...seatAt(m, 'p1'), zones: { ...seatAt(m, 'p1').zones,
        fixer: [{ id: 's0-d20', owner: 0, shape: 'd20', value: 20 }],
        gig: [{ id: 's1-d4', owner: 1, shape: 'd4', value: 2 }, { owner: 1, shape: 'd6', value: 3 }] } };
    assert.deepEqual(ids(fixerZoneHtml(seat, 'p1', CTX), 'data-die'), ['s0-d20']);
    assert.deepEqual(ids(gigAreaHtml(seat, 'p1', m, T), 'data-die'), ['s1-d4'],
        'un dé volé garde son identité ; un dé sans identité servie n\'en reçoit aucune de l\'écran');
});
