/*
 * Call a Legend (cyberpunk E9/5.6, la seconde moitié de B4) : `board-call.js` et la cible que `board-legends.js` pose
 * sur le dos d'une Legend face cachée, éprouvés sans navigateur — sur le pas que `/state` sert au rang 1 de la copie du
 * point `call-legend` de `cyberpunk-board`, juste après l'appel de Hanako Arasaka: Daughter of the Emperor par le siège 0
 * (relevé le 2026-12-13) ; et sur le MÊME pas porté par le siège 1, l'appel du CPU, qu'aucun point de fixture ne laisse
 * lire sans envoyer d'action : son geste ne s'éprouve qu'ici, jamais au navigateur.
 *
 * On éprouve que seule une réponse qui sert `called` nomme le geste, sans rien lire de l'identifiant de l'action (une
 * place) ; que les autres lecteurs de pas ne le revendiquent pas ; que le dos d'une Legend cachée du siège qui regarde
 * porte sa place servie et que celui de l'adversaire ne porte rien ; et que le menu de ce dos est l'offre servie.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { callGestureOf } from '../../../public/js/session-cyberpunk/board-call.js';
import { sellGestureOf } from '../../../public/js/session-cyberpunk/board-sell.js';
import { unitGestureOf } from '../../../public/js/session-cyberpunk/board-unit.js';
import { endGestureOf } from '../../../public/js/session-cyberpunk/board-end.js';
import { turnGestureOf } from '../../../public/js/session-cyberpunk/board-roll-in.js';
import { gestureOf } from '../../../public/js/session-cyberpunk/board-setup.js';
import { legendsZoneHtml } from '../../../public/js/session-cyberpunk/board-legends.js';
import { menuOf } from '../../../public/js/session-cyberpunk/board-menu.js';
import { readBoard, seatAt } from '../../../public/js/session-cyberpunk/board-read.js';

/** Le pas servi au rang 1 de la copie du point `call-legend` (compte `player`, siège 0). */
const CALLED = { kind: 'answer', seat: 0, request: 'main_phase', rule: '8.10', actionId: 'call_legend:s0-legends-00',
    decidedBy: null, paid: ['s0-eddies-00'], called: { card: 's0-l1', state: 'ready' }, skipped: [], pending: [] };

const CARDS = { 'hanako-arasaka-daughter-of-the-emperor': { name: 'Hanako Arasaka', type: 'Legend' } };
const T = { 'card.legend_facedown': 'Legend face cachée', 'card.legend_place': 'Votre Legend face cachée, emplacement {n}',
    'zone.legends': 'Legends', 'zone.legends_p1': 'Vos Legends', 'zone.legends_p2': 'Legends adverses' };
const CTX = { cards: CARDS, t: T };

const hidden = (seat, rank, state = 'ready') => ({ id: `s${seat}-legends-0${rank}`, hidden: true, state });

/** La projection du point `call-legend`, réduite à ce que le Legends area et le menu lisent. */
const POINT = readBoard({ sequence: 0, projection: {
    viewer: 0, sequence: 0, turn: 3, phase: 'main', activeSeat: 0, awaiting: { seat: 0, kind: 'main_phase' },
    legalActions: [0, 1, 2].map((rank) => ({ id: `call_legend:s0-legends-0${rank}`, label: 'Call a Legend',
        rule: '8.12', designates: [`s0-legends-0${rank}`] })).concat([{ id: 'pass_turn', label: 'Passer le tour',
        rule: '8.13', designates: [] }]),
    step: null,
    board: { seats: [{ seat: 0, bodies: [] }, { seat: 1, bodies: [] }] },
    state: { seats: [
        { seat: 0, zones: { legends: [hidden(0, 0), hidden(0, 1), hidden(0, 2)] } },
        { seat: 1, zones: { legends: [hidden(1, 0, 'spent'), hidden(1, 1, 'spent'), hidden(1, 2)] } },
    ] },
} });

test('callGestureOf : la réponse qui a appelé une Legend nomme le geste, la Legend et ce qui a payé', () => {
    assert.deepEqual(callGestureOf(CALLED),
        { name: 'call', seat: 0, card: 's0-l1', paid: ['s0-eddies-00'], step: CALLED });
});

test('callGestureOf : l\'appel du CPU nomme le même geste, côté adverse', () => {
    const cpu = { ...CALLED, seat: 1, actionId: 'call_legend:s1-legends-02', decidedBy: 'baseline',
        paid: ['s1-legends-00'], called: { card: 's1-l3', state: 'ready' } };
    assert.deepEqual(callGestureOf(cpu),
        { name: 'call', seat: 1, card: 's1-l3', paid: ['s1-legends-00'], step: cpu });
});

test('callGestureOf : une Legend qui paie son propre appel (ADR 0695) est dans `paid`, retournée dépensée', () => {
    const self = { ...CALLED, paid: ['s0-l1'], called: { card: 's0-l1', state: 'spent' } };
    assert.deepEqual(callGestureOf(self).paid, ['s0-l1']);
});

test('callGestureOf : sans `called` servi, aucun geste — l\'identifiant de l\'action ne se lit pas', () => {
    assert.equal(callGestureOf(null), null);
    assert.equal(callGestureOf({ ...CALLED, called: undefined }), null);
    assert.equal(callGestureOf({ ...CALLED, called: { card: '' } }), null);
    assert.equal(callGestureOf({ ...CALLED, called: 's0-l1' }), null);
    assert.equal(callGestureOf({ ...CALLED, kind: 'imposed' }), null);
    assert.equal(callGestureOf({ kind: 'answer', seat: 0, actionId: 'sell_for_turn:s0-m37', sold: 's0-m37' }), null);
    assert.deepEqual(callGestureOf({ ...CALLED, paid: undefined }).paid, []);
});

test('les autres lecteurs de pas ne revendiquent pas l\'appel', () => {
    assert.equal(sellGestureOf(CALLED), null);
    assert.equal(unitGestureOf(CALLED, CARDS), null);
    assert.equal(endGestureOf(CALLED), null);
    assert.equal(turnGestureOf(CALLED), null);
    assert.equal(gestureOf(CALLED), null);
});

test('le dos d\'une Legend cachée du siège qui regarde est une cible, celui de l\'adversaire reste nu', () => {
    const mine = legendsZoneHtml(seatAt(POINT, 'p1'), 'p1', CTX);
    assert.deepEqual([...mine.matchAll(/<div class="cp-back cp-back--legend" data-place="([^"]+)" tabindex="0" role="img"(?: aria-label="([^"]+)")/g)]
        .map((one) => [one[1], one[2]]), [
        ['s0-legends-00', 'Votre Legend face cachée, emplacement 1'],
        ['s0-legends-01', 'Votre Legend face cachée, emplacement 2'],
        ['s0-legends-02', 'Votre Legend face cachée, emplacement 3'],
    ]);
    const theirs = legendsZoneHtml(seatAt(POINT, 'p2'), 'p2', CTX);
    assert.doesNotMatch(theirs, /data-place|tabindex|legends-0|s1-l/);
    assert.equal(theirs.split('aria-label="Legend face cachée"').length - 1, 3);
    assert.equal(theirs.split('cp-spot is-spent').length - 1, 2, 'l\'orientation servie reste peinte');
});

test('le menu du dos désigné est l\'offre servie qui le désigne, sans « Info »', () => {
    const menu = menuOf(POINT, { kind: 'zone', key: 's0-legends-00' }, CTX);
    assert.deepEqual(menu.actions.map((entry) => [entry.key, entry.label]),
        [['call_legend:s0-legends-00', 'Call a Legend']]);
    assert.deepEqual(menuOf(POINT, { kind: 'zone', key: 's0-legends-00' }, CTX, false).actions, [],
        'une page ouverte à un rang passé n\'offre rien');
});

test('la Legend appelée se peint face visible, à sa place, dans son orientation servie', () => {
    const after = readBoard({ sequence: 1, projection: { ...POINT, viewer: 0,
        board: { seats: [{ seat: 0, bodies: [{ id: 's0-l1', power: null, state: 'ready', gears: [] }] },
            { seat: 1, bodies: [] }] },
        state: { seats: [
            { seat: 0, zones: { legends: [{ id: 's0-l1', card: 'hanako-arasaka-daughter-of-the-emperor', owner: 0,
                faceUp: true, state: 'ready', lag: false, equippedTo: null }, hidden(0, 1), hidden(0, 2)] } },
            { seat: 1, zones: { legends: [hidden(1, 0, 'spent'), hidden(1, 1, 'spent'), hidden(1, 2)] } },
        ] } } });
    const html = legendsZoneHtml(seatAt(after, 'p1'), 'p1', CTX);
    assert.match(html, /^<section[^>]*><span[^>]*>[^<]*<\/span><div class="cp-legend-slot"><div class="cp-spot"><div class="cp-card"[^>]* data-id="s0-l1"/);
    assert.deepEqual([...html.matchAll(/data-place="([^"]+)"/g)].map((one) => one[1]),
        ['s0-legends-01', 's0-legends-02']);
});
