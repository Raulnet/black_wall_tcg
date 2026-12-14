/*
 * Passer le tour et la fin du tour (cyberpunk E9/5.12, la séquence B10) : `board-pass.js`, éprouvé sans navigateur sur
 * ce que `/state`, `/action` et `/advance` servent depuis le point `pass` de `cyberpunk-board` (rang 114, la demande
 * `main_phase` au siège 0) et le point `end-of-turn` de `cyberpunk-turn` (rang 16), relevés le 2026-12-13 ; et sur les
 * deux pas qu'aucune partie de fixture ne porte avec un contenu — `end_of_turn_triggers` (`pending`) et
 * `end_of_turn_effects` (`revealed.expired`) —, dont le geste ne s'éprouve qu'ici, jamais au navigateur.
 *
 * On éprouve que l'offre se reconnaît par son `kind` servi, que le bouton porte son libellé et son identifiant servis
 * et disparaît d'une lecture, que chaque pas de la fin du tour nomme son geste et ce qu'il touche, tels que servis, et
 * qu'aucun autre lecteur de pas ne revendique ces pas.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { endTurnGestureOf, isEndTurnKey, passAskHtml, passOf } from '../../../public/js/session-cyberpunk/board-pass.js';
import { askHtml } from '../../../public/js/session-cyberpunk/board-ask.js';
import { endGestureOf } from '../../../public/js/session-cyberpunk/board-end.js';
import { turnGestureOf } from '../../../public/js/session-cyberpunk/board-roll-in.js';
import { gestureOf } from '../../../public/js/session-cyberpunk/board-setup.js';
import { reactEndGestureOf } from '../../../public/js/session-cyberpunk/board-react.js';
import { sellGestureOf } from '../../../public/js/session-cyberpunk/board-sell.js';

const T = { 'ask.pass_key': 'Espace', 'ask.end_turn': 'Terminer le tour' };

/** Le modèle du point `pass` (siège 0 qui regarde), réduit à ce que la demande lit. */
const PASS_POINT = {
    viewer: 0, bottom: 0, top: 1, result: null,
    awaiting: { seat: 0, kind: 'main_phase', label: 'Main Phase · à vous', rule: '8.8' },
    legalActions: [
        { id: 'activate:s0-l1,l0', kind: 'activate', label: 'Activer', rule: '10.18', designates: ['s0-l1', 'l0'] },
        { id: 'call_legend:s0-legends-01', kind: 'call_legend', label: 'Call a Legend', rule: '11.14.2.1',
            designates: ['s0-legends-01'] },
        { id: 'pass_turn', kind: 'pass_turn', label: 'Passer le tour', rule: '8.9', designates: [] },
        { id: 'play_unit:s0-m02', kind: 'play_unit', label: 'Jouer sur le field', rule: '4.6', designates: ['s0-m02'] },
    ],
};

/** Les pas servis, mot pour mot. */
const PASSED = { kind: 'answer', seat: 0, request: 'main_phase', rule: '8.10', actionId: 'pass_turn', decidedBy: null };
const CPU_PASSED = { ...PASSED, seat: 1, decidedBy: 'declared' };
const EFFECTS = { kind: 'imposed', step: 'end_of_turn_effects', rules: ['8.16', '8.16.1', '8.16.2'], seat: 0,
    revealed: [] };
const LAG = { kind: 'imposed', step: 'lose_lag', rules: ['11.3.2'], seat: 0, revealed: [], unlagged: ['s0-m01'] };
const RESET = { kind: 'imposed', step: 'reset_turn_actions', rules: ['8.11.1', '11.12.1.1', '11.14.2'], seat: 0,
    revealed: [], flipped: ['s0-eddies-00'] };

test('passOf : l\'offre `pass_turn` posée au siège qui regarde, reconnue par son kind servi', () => {
    assert.deepEqual(passOf(PASS_POINT), { id: 'pass_turn', label: 'Passer le tour', rule: '8.9' });
    const elsewhere = { ...PASS_POINT, legalActions: [{ ...PASS_POINT.legalActions[2], id: 'autre', label: 'X' },
        ...PASS_POINT.legalActions.slice(0, 2)] };
    assert.deepEqual(passOf(elsewhere), { id: 'autre', label: 'X', rule: '8.9' });
});

test('passOf : rien hors de la demande `main_phase` du siège qui regarde', () => {
    assert.equal(passOf({ ...PASS_POINT, awaiting: { ...PASS_POINT.awaiting, seat: 1 } }), null);
    assert.equal(passOf({ ...PASS_POINT, awaiting: { ...PASS_POINT.awaiting, kind: 'react' } }), null);
    assert.equal(passOf({ ...PASS_POINT, awaiting: null }), null);
    assert.equal(passOf({ ...PASS_POINT, result: { winner: 0 } }), null);
    assert.equal(passOf({ ...PASS_POINT, viewer: null }), null);
    assert.equal(passOf({ ...PASS_POINT, legalActions: PASS_POINT.legalActions.filter((o) => o.kind !== 'pass_turn') }),
        null);
});

test('passAskHtml : le seul bouton « Terminer le tour », l\'offre servie et sa touche Espace ; rien en lecture', () => {
    const html = passAskHtml(PASS_POINT, { t: T });
    assert.match(html, /data-pass-ask/);
    assert.doesNotMatch(html, /cp-ask__q|Main Phase|Attaquer/, 'ADR 0828 : ni libellé de la demande ni « Attaquer »');
    assert.equal((html.match(/data-action=/g) ?? []).length, 1);
    assert.match(html, /data-action="pass_turn" data-pass>Terminer le tour <kbd>Espace<\/kbd><\/button>/);
    assert.equal(passAskHtml(PASS_POINT, { t: T, live: false }), '');
    assert.equal(passAskHtml({ ...PASS_POINT, awaiting: { ...PASS_POINT.awaiting, seat: 1 } }, { t: T }), '');
});

test('askHtml : la Demande ne porte que la boîte du tour, sauf dans une lecture qui garde le libellé', () => {
    const html = askHtml(PASS_POINT, T);
    assert.match(html, /^<div class="cp-ask" data-k="ask" data-pass-ask data-ask-kind="main_phase"><div class="cp-ask__btns">/);
    assert.doesNotMatch(html, /Main Phase/);
    const reading = askHtml(PASS_POINT, T, null, {}, false);
    assert.doesNotMatch(reading, /data-pass-ask/);
    assert.match(reading, /data-ask-kind="main_phase">Main Phase · à vous/);
});

test('isEndTurnKey : Espace, et rien d\'autre', () => {
    assert.ok(isEndTurnKey({ key: ' ' }));
    assert.ok(isEndTurnKey({ key: 'Unidentified', code: 'Space' }));
    assert.ok(!isEndTurnKey({ key: 'p' }));
    assert.ok(!isEndTurnKey({ key: 'P' }));
    assert.ok(!isEndTurnKey({ key: 'Enter' }));
});

test('endTurnGestureOf : le tour passé, du joueur ou du CPU', () => {
    assert.deepEqual(endTurnGestureOf(PASSED), { name: 'pass', seat: 0, cards: [], step: PASSED });
    assert.deepEqual(endTurnGestureOf(CPU_PASSED), { name: 'pass', seat: 1, cards: [], step: CPU_PASSED });
    assert.equal(endTurnGestureOf({ ...PASSED, actionId: 'play_unit:s0-m02' }), null);
    assert.equal(endTurnGestureOf({ ...PASSED, request: 'react' }), null);
});

test('endTurnGestureOf : chaque pas de la fin du tour et ce qu\'il nomme, tels que servis', () => {
    assert.deepEqual(endTurnGestureOf(EFFECTS), { name: 'endEffects', seat: 0, cards: [], step: EFFECTS });
    assert.deepEqual(endTurnGestureOf(LAG), { name: 'loseLag', seat: 0, cards: ['s0-m01'], step: LAG });
    assert.deepEqual(endTurnGestureOf({ ...LAG, unlagged: [] }).cards, []);
    assert.deepEqual(endTurnGestureOf(RESET), { name: 'resetTurn', seat: 0, cards: ['s0-eddies-00'], step: RESET });
    assert.deepEqual(endTurnGestureOf({ ...RESET, flipped: [] }).cards, []);
});

test('endTurnGestureOf : les déclencheurs et les effets finis, qu\'aucune fixture ne sert avec un contenu', () => {
    const fired = { kind: 'imposed', step: 'end_of_turn_triggers', seat: 1, revealed: [], skipped: [],
        pending: [{ effect: 2, card: 's1-m03', printed: 'x', line: 1 }, { effect: 3, card: 's1-m03', line: 2 }] };
    assert.deepEqual(endTurnGestureOf(fired), { name: 'endTriggers', seat: 1, cards: ['s1-m03'], step: fired });
    const expired = { ...EFFECTS, revealed: { expired: [{ source: 's0-m40', card: 's0-m04', duration: 'this_turn' },
        { source: 's0-m41', card: null, cards: ['s0-m01', 's0-m04'], duration: 'this_turn' }] } };
    assert.deepEqual(endTurnGestureOf(expired).cards, ['s0-m04', 's0-m01']);
});

test('endTurnGestureOf : un pas qu\'il ne connaît pas ne nomme rien', () => {
    assert.equal(endTurnGestureOf(null), null);
    assert.equal(endTurnGestureOf({ kind: 'imposed', step: 'begin_turn', seat: 1, revealed: [] }), null);
    assert.equal(endTurnGestureOf({ kind: 'imposed', step: 'begin_overtime', seat: 1, revealed: { gigs: [3, 3] } }),
        null);
    assert.equal(endTurnGestureOf({ kind: 'origin' }), null);
});

test('les pas de la fin du tour ne sont revendiqués par aucun autre lecteur', () => {
    for (const step of [PASSED, CPU_PASSED, EFFECTS, LAG, RESET]) {
        assert.equal(gestureOf(step), null, step.step ?? step.actionId);
        assert.equal(endGestureOf(step), null, step.step ?? step.actionId);
        assert.equal(turnGestureOf(step), null, step.step ?? step.actionId);
        assert.equal(reactEndGestureOf(step), null, step.step ?? step.actionId);
        assert.equal(sellGestureOf(step), null, step.step ?? step.actionId);
    }
});
