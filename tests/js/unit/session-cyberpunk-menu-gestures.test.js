/*
 * Chaque action du menu prend la forme d'un bouton de VOS GESTES (cyberpunk E9/5.4.1, ADR 0842), éprouvé sans
 * navigateur sur les projections que `/state` sert (`fixtures/cyberpunk-projections.json`).
 *
 * On éprouve que le geste d'une entrée se lit dans la table `ACTS` de `board-acts.js` par le genre servi de son offre,
 * jamais par un libellé ; qu'un genre que cette table ne nomme pas n'a pas de geste ; que « Info » n'en a pas ; que
 * l'attaque éteinte porte le geste `attack` et en sous-texte la raison servie (`cannotAttackReason.text`), sa règle
 * seule quand la raison n'est pas servie ; que le libellé et le prix restent ceux que le serveur sert.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';
import { BARRED_ATTACK, INFO, TURN, gestureOf, menuOf } from '../../../public/js/session-cyberpunk/board-menu.js';
import { ACTS, actIconHtml } from '../../../public/js/session-cyberpunk/board-acts.js';

const FIXTURE = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-projections.json', import.meta.url), 'utf8'));
const T = { 'menu.info': 'Info', 'menu.attack': 'Attaquer', 'menu.cannot_attack': 'ne peut pas attaquer · {rule}',
    'gigs.p1': 'Friendly Gigs', 'gigs.p2': 'Rival Gigs', 'card.facedown': 'Carte cachée' };
const CTX = { cards: {}, t: T };
const card = (key) => ({ kind: 'card', key });

function pointOf(name, change = (projection) => projection) {
    const entry = FIXTURE.points[name];

    return readBoard({ sequence: entry.sequence, projection: change(structuredClone(entry.projection)) });
}

/** Les genres que le moteur sert (`ActionKind`), et le geste que chacun reçoit. */
const KINDS = {
    play_unit: 'play', play_gear: 'play', play_program: 'play', play_legend: 'play', sell_for_turn: 'sell',
    call_legend: 'call', react_call_legend: 'call', attack: 'attack', activate: 'activate',
    go_first: null, go_second: null, keep_hand: null, use_mulligan: null, roll_gig: null, pass_turn: null,
    go_solo: null, end_react_step: null, block: null, react_play_program: null, react_activate: null,
    steal_gig: null, apply_effect: null, decline_effect: null, choose_targets: null, choose_no_target: null,
    choose_option: null, choose_number: null, resolve_effect: null, apply_replacement: null,
};

test('gestureOf : le geste d’un genre servi est celui de `ACTS`, l’appel en réaction celui de l’appel, sinon rien', () => {
    for (const [kind, gesture] of Object.entries(KINDS)) {
        assert.equal(gestureOf(kind), gesture, kind);
    }
    for (const act of ACTS) {
        for (const kind of act.kinds) {
            assert.equal(gestureOf(kind), act.name, `${kind} suit la table de VOS GESTES`);
        }
    }
    assert.equal(gestureOf(undefined), null);
});

test('main-phase : chaque action de jeu porte son geste, son libellé et son prix servis ; « Info » n’en porte pas', () => {
    const model = pointOf('cyberpunk-turn/main-phase');
    for (const offer of model.legalActions) {
        const targets = offer.designates.length === 0 ? [TURN] : offer.designates.map((key) => ({
            kind: /^s\d+-(gig|legends-\d+)$/.test(key) ? 'zone' : 'card', key }));
        for (const target of targets) {
            const entry = menuOf(model, target, CTX).actions.find((one) => one.key === offer.id);
            assert.ok(entry, `${offer.id} au menu de ${target.key}`);
            assert.equal(entry.gesture, KINDS[offer.kind] ?? undefined, offer.id);
            assert.ok(entry.label.startsWith(offer.label), `${offer.id} : le libellé servi`);
            assert.equal(entry.ok, true);
        }
    }
    const hand = menuOf(model, card('s0-m38'), CTX).actions;
    assert.deepEqual(hand.map((one) => [one.key, one.gesture ?? null, one.cost]),
        [['play_program:s0-m38', 'play', 2], ['sell_for_turn:s0-m38', 'sell', null], [INFO, null, null]]);
    assert.equal(actIconHtml(hand[0].gesture), actIconHtml('play'), 'le symbole est celui du bouton de VOS GESTES');
    assert.deepEqual(menuOf(model, TURN, CTX).actions.map((one) => [one.key, one.gesture ?? null]),
        [['pass_turn', null]], 'Passer le tour : aucun geste, aucun symbole');
});

test('react : Bloquer et Jouer en réaction n’ont pas de geste, l’appel en réaction a celui de l’appel', () => {
    const model = pointOf('cyberpunk-turn/react');
    const gestures = model.legalActions.map((offer) => [offer.kind, gestureOf(offer.kind)]);
    assert.deepEqual(Object.fromEntries(gestures), { block: null, end_react_step: null, react_call_legend: 'call',
        react_play_program: null });
});

test('l’attaque éteinte : le geste `attack`, la raison servie en sous-texte, sa règle seule sans raison servie', () => {
    const plain = menuOf(pointOf('cyberpunk-turn/main-phase'), card('s0-m01'), CTX).actions[0];
    assert.deepEqual(plain, { key: BARRED_ATTACK, label: 'Attaquer', cost: null, ok: 'ne peut pas attaquer · 2.6',
        rule: '2.6', gesture: 'attack' });
    const served = pointOf('cyberpunk-turn/main-phase', (projection) => {
        const body = projection.board.seats.find((seat) => seat.seat === 0).bodies.find((one) => one.id === 's0-m01');
        body.cannotAttackReason = { cause: 'lag', card: null, text: 'LAG' };

        return projection;
    });
    assert.deepEqual(menuOf(served, card('s0-m01'), CTX).actions[0], { key: BARRED_ATTACK, label: 'Attaquer',
        cost: null, ok: 'LAG', rule: '2.6', gesture: 'attack' });
});
