/*
 * Attaquer un Gig, le Steal (cyberpunk E9/5.10, B8) : `board-steal.js`, éprouvé sans navigateur sur les pas que la
 * partie de fixture sert, relevés le 2026-12-13 depuis le point `attack-gig` de `cyberpunk-board` (le siège 0 attaque
 * le Gig area du CPU avec Augmented Negotiators, Power 3) : la réponse `attack`, `open_react_step`, `end_react_step`
 * (`next: steal`), `open_steal_step`, la réponse `steal_gig:s1-d4` du joueur, puis `steal`. Le vol du CPU n'est porté
 * par aucun point de fixture sans qu'une action hors de la fixture soit envoyée : son pas est celui du joueur, sièges
 * échangés. On éprouve que chaque lecteur nomme son pas et seulement le sien, que le nombre de Gigs, les Gigs
 * volables et la valeur d'un Gig volé sont LUS, et que la bande des Gigs peint la sélection servie.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { STEAL, stealAskHtml, stealGestureOf, stealOf, stealOpenGestureOf }
    from '../../../public/js/session-cyberpunk/board-steal.js';
import { attackGestureOf, fightGestureOf, isGigArea, reactGestureOf }
    from '../../../public/js/session-cyberpunk/board-attack.js';
import { unitGestureOf } from '../../../public/js/session-cyberpunk/board-unit.js';
import { gearGestureOf } from '../../../public/js/session-cyberpunk/board-gear.js';
import { callGestureOf } from '../../../public/js/session-cyberpunk/board-call.js';
import { sellGestureOf } from '../../../public/js/session-cyberpunk/board-sell.js';
import { turnGestureOf } from '../../../public/js/session-cyberpunk/board-roll-in.js';
import { readBoard, seatAt } from '../../../public/js/session-cyberpunk/board-read.js';
import { gigAreaHtml } from '../../../public/js/session-cyberpunk/board-gigs.js';
import { menuOf } from '../../../public/js/session-cyberpunk/board-menu.js';
import { askHtml } from '../../../public/js/session-cyberpunk/board-ask.js';

const T = { 'ask.steal_pick': 'Choisissez un Gig dans le Gig area visé : rien ne bouge avant le vol.',
    'die.gig': '{d}, valeur {v}', 'gigs.empty': 'Aucun Gig', 'gigs.p1': 'Friendly Gigs', 'gigs.p2': 'Rival Gigs',
    'gigs.title_p1': 'Friendly Gigs', 'gigs.title_p2': 'Rival Gigs', 'ask.who_p1': 'à vous', 'ask.who_p2': 'adversaire' };

/** Rang 109 (+1) : la réponse `attack` du siège 0, la cible le Gig area du CPU. */
const DECLARED = { kind: 'answer', seat: 0, request: 'main_phase', rule: '8.10', actionId: 'attack:s0-m04,s1-gig',
    decidedBy: null, attack: { attacker: 's0-m04', target: 's1-gig' }, skipped: [], pending: [],
    powers: { attacker: 3, target: null } };

/** Rang 111 (+3) : le CPU clôt sa React Step, l'étape suivante est le Steal. */
const CLOSED = { kind: 'answer', seat: 1, request: 'react', rule: '9.7', actionId: 'end_react_step',
    decidedBy: 'declared', next: 'steal' };

/** Rang 112 (+4) : le Steal Step ouvert, un Gig à voler, la demande `steal` au siège 0. */
const OPENED = { kind: 'imposed', step: 'open_steal_step', rules: ['9.20', '9.20.1'], seat: 0,
    revealed: { power: 3, steals: 1, toChoose: 1 } };

/** Rang 113 (+5) : la réponse du joueur, le d4 du CPU choisi. */
const CHOSEN = { kind: 'answer', seat: 0, request: 'steal', rule: '11.5.1.4', actionId: 'steal_gig:s1-d4',
    decidedBy: null, chosen: 's1-d4' };

/** Rang 114 (+6) : le vol, le d4 du CPU (valeur 2) au Gig area du siège 0, l'attaque finie. */
const STOLEN = { kind: 'imposed', step: 'steal', rules: ['11.5.1.6', '9.20.2', '9.24', '1.11', '1.13'], seat: 0,
    revealed: { stolen: [{ die: 's1-d4', owner: 1, value: 2 }] }, skipped: [], pending: [] };

/** La projection servie au rang 112, réduite à ce que la page lit. */
function opened(chosen = []) {
    const die = (owner, shape, value) => ({ id: `s${owner}-${shape}`, owner, shape, value });
    const gigs = [[die(0, 'd6', 5), die(0, 'd8', 7), die(0, 'd10', 9)],
        [die(1, 'd4', 2), die(1, 'd6', 4), die(0, 'd4', 3), die(1, 'd8', 6)]];
    const strip = (list) => list.map(({ id, ...rest }) => rest);
    return readBoard({ projection: {
        sequence: 4, viewer: 0, turn: 7, phase: 'main', activeSeat: 0,
        awaiting: { seat: 0, kind: 'steal', label: 'Choisissez les Gigs à voler', rule: '11.5.1.4' },
        legalActions: ['s0-d4', 's1-d4', 's1-d6', 's1-d8'].map((one) => ({ id: `steal_gig:${one}`, label: 'Voler',
            rule: '11.5.1.4.2', designates: [one] })),
        step: OPENED,
        state: { attack: { attacker: 's0-m04', target: null, step: 'steal', chosen }, seats: [
            { seat: 0, zones: { gig: strip(gigs[0]) } }, { seat: 1, zones: { gig: strip(gigs[1]) } }] },
        // E9/4.2 : le plateau sert les dés avec leur identifiant et les Gigs choisis par lui.
        board: { attack: { attacker: 3, target: null, chosen: chosen.map((one) => `s${one.owner}-${one.shape}`),
            toSteal: 1 }, seats: [
            { seat: 0, gigs: 3, streetCred: 21, bodies: [], dice: { fixer: [], gig: gigs[0] } },
            { seat: 1, gigs: 4, streetCred: 15, bodies: [], dice: { fixer: [], gig: gigs[1] } }] },
    } });
}

test('attackGestureOf : l\'attaque d\'un Gig area nomme la déclaration, la cible étant la zone servie', () => {
    assert.deepEqual(attackGestureOf(DECLARED), { name: 'attack', seat: 0, attacker: 's0-m04', target: 's1-gig',
        step: DECLARED });
    assert.equal(isGigArea('s1-gig'), true);
    assert.equal(isGigArea('s1-m01'), false);
    assert.equal(isGigArea(null), false);
});

test('stealOpenGestureOf : la Power, le nombre de Gigs à voler et à choisir servis, rien de calculé', () => {
    assert.deepEqual(stealOpenGestureOf(OPENED), { name: 'stealOpen', seat: 0, power: 3, steals: 1, toChoose: 1,
        step: OPENED });
    const bare = stealOpenGestureOf({ ...OPENED, revealed: [] });
    assert.equal(bare.steals, null, 'un nombre non servi reste `null`, jamais déduit de la Power');
    assert.equal(stealOpenGestureOf(STOLEN), null);
    assert.equal(stealOpenGestureOf(CHOSEN), null);
});

test('stealGestureOf : chaque dé volé, son propriétaire et sa valeur servis', () => {
    assert.deepEqual(stealGestureOf(STOLEN), { name: 'steal', seat: 0,
        stolen: [{ die: 's1-d4', owner: 1, value: 2 }], step: STOLEN });
    assert.deepEqual(stealGestureOf({ ...STOLEN, revealed: { stolen: [] } }).stolen, [], 'un vol vide ne bouge rien');
    assert.equal(stealGestureOf(OPENED), null);
    assert.equal(stealGestureOf(CHOSEN), null);
    assert.equal(stealGestureOf(null), null);
});

test('stealGestureOf : le vol du CPU, vu du siège 0, nomme le même geste et son siège', () => {
    const cpu = { ...STOLEN, seat: 1, revealed: { stolen: [{ die: 's0-d4', owner: 0, value: 3 }] } };
    assert.deepEqual(stealGestureOf(cpu), { name: 'steal', seat: 1, stolen: [{ die: 's0-d4', owner: 0, value: 3 }],
        step: cpu });
    assert.equal(stealOf({ ...opened(), awaiting: { seat: 1, kind: STEAL } }), null, 'sa demande n\'est pas la nôtre');
});

test('stealOf : les offres servies dans leur ordre, le dé que chacune désigne — le d4 volé à l\'humain compris', () => {
    const question = stealOf(opened());
    assert.equal(question.label, 'Choisissez les Gigs à voler');
    assert.equal(question.rule, '11.5.1.4');
    assert.deepEqual(question.offers.map((one) => one.die), ['s0-d4', 's1-d4', 's1-d6', 's1-d8']);
    assert.deepEqual(question.offers[1], { id: 'steal_gig:s1-d4', label: 'Voler', die: 's1-d4' });
    assert.equal(stealOf({ ...opened(), awaiting: { seat: 0, kind: 'main_phase' } }), null);
    assert.equal(stealOf({ ...opened(), viewer: null }), null);
});

test('stealAskHtml : la consigne avant un choix, puis le bouton de l\'offre choisie, son libellé servi', () => {
    const model = opened();
    assert.match(stealAskHtml(model, T, null), /data-steal-hint>Choisissez un Gig/);
    assert.doesNotMatch(stealAskHtml(model, T, null), /data-action/);
    const html = stealAskHtml(model, T, 'steal_gig:s1-d4');
    assert.match(html, /<button type="button" class="cp-ask__btn cp-ask__btn--primary" data-action="steal_gig:s1-d4">Voler<\/button>/);
    assert.match(askHtml(model, T, 'steal_gig:s1-d4'), /data-steal-ask/);
    assert.equal(stealAskHtml({ ...model, awaiting: null }, T, null), '');
});

test('la bande des Gigs : un Gig choisi porte la sélection servie, les autres non', () => {
    const model = opened([{ owner: 1, shape: 'd4' }]);
    assert.deepEqual(model.attack.chosen, ['s1-d4']);
    const html = gigAreaHtml(seatAt(model, 'p2'), 'p2', model, T);
    assert.equal((html.match(/class="cp-gig is-picked"/g) ?? []).length, 1);
    assert.match(html, /class="cp-gig is-picked" data-owner="p2"><span class="cp-pick-n">✓<\/span><div class="cp-die" data-d="4" data-die="s1-d4"/);
    assert.match(html, /data-owner="p1"><span class="cp-pick-n">✓<\/span><div class="cp-die" data-d="4" data-die="s0-d4"/,
        'le d4 volé à l\'humain garde la couleur de son propriétaire');
    assert.doesNotMatch(gigAreaHtml(seatAt(opened(), 'p2'), 'p2', opened(), T), /is-picked/);
});

test('menuOf : un Gig est une cible, son menu porte l\'offre `steal_gig` qui le désigne, sans « Info »', () => {
    const menu = menuOf(opened(), { kind: 'die', key: 's1-d4' }, { cards: {}, t: { 'menu.info': 'Info' } });
    assert.deepEqual(menu.actions.map((one) => [one.key, one.label]), [['steal_gig:s1-d4', 'Voler']]);
    assert.deepEqual(menuOf(opened(), { kind: 'die', key: 's0-d6' }, { cards: {}, t: {} }).actions, []);
});

test('aucun autre lecteur ne revendique les pas du Steal, et le Steal ne revendique pas ceux du Fight', () => {
    for (const step of [OPENED, CHOSEN, STOLEN]) {
        assert.equal(attackGestureOf(step), null);
        assert.equal(reactGestureOf(step), null);
        assert.equal(fightGestureOf(step, null), null);
        assert.equal(unitGestureOf(step, {}), null);
        assert.equal(gearGestureOf(step), null);
        assert.equal(callGestureOf(step), null);
        assert.equal(sellGestureOf(step), null);
        assert.equal(turnGestureOf(step), null);
    }
    for (const step of [DECLARED, CLOSED]) {
        assert.equal(stealOpenGestureOf(step), null);
        assert.equal(stealGestureOf(step), null);
    }
});
