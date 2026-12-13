/*
 * Attaquer une Unit (cyberpunk E9/5.9, B6) : `board-attack.js`, éprouvé sans navigateur sur les pas que la partie de
 * fixture sert, relevés le 2026-12-13 depuis le point `attack-unit` de `cyberpunk-board` (le siège 0 attaque
 * Jacked-In Voodoo Boy avec Augmented Negotiators) : la réponse `attack`, `open_react_step`, la réponse
 * `end_react_step` du CPU, puis `fight`. L'attaque du CPU sur une Unit du joueur n'est portée par aucune partie de
 * fixture sans qu'une action soit envoyée : son pas est celui du joueur vu du siège 0, sièges échangés, et son Fight
 * celui qui défait les deux Units (l'égalité, 11.4.1.3). On éprouve que chaque lecteur nomme son pas et seulement le
 * sien, que l'issue est LUE dans `losers` et jamais comparée, et que le field peint les marques de l'attaque servie.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { attackGestureOf, fightGestureOf, outcomeOf, reactGestureOf }
    from '../../../public/js/session-cyberpunk/board-attack.js';
import { unitGestureOf } from '../../../public/js/session-cyberpunk/board-unit.js';
import { gearGestureOf } from '../../../public/js/session-cyberpunk/board-gear.js';
import { callGestureOf } from '../../../public/js/session-cyberpunk/board-call.js';
import { sellGestureOf } from '../../../public/js/session-cyberpunk/board-sell.js';
import { turnGestureOf } from '../../../public/js/session-cyberpunk/board-roll-in.js';
import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';
import { fieldZoneHtml } from '../../../public/js/session-cyberpunk/board-field.js';

const CARDS = {
    'augmented-negotiators': { name: 'Augmented Negotiators', type: 'Unit', cost: 3, power: 2 },
    'jacked-in-voodoo-boy': { name: 'Jacked-In Voodoo Boy', type: 'Unit', cost: 2, power: 2 },
};

/** Le pas servi au rang 80 de `cyberpunk-board` : la réponse `attack` du siège 0. */
const DECLARED = { kind: 'answer', seat: 0, request: 'main_phase', rule: '8.10', actionId: 'attack:s0-m04,s1-m01',
    decidedBy: null, attack: { attacker: 's0-m04', target: 's1-m01' }, skipped: [], pending: [],
    powers: { attacker: 3, target: 2 } };

/** Rang 81 : la React Step ouverte, la demande `react` au CPU. */
const OPENED = { kind: 'imposed', step: 'open_react_step', rules: ['9.6', '9.7'], seat: 1, revealed: [] };

/** Rang 82 : le CPU clôt sa React Step (sa réponse déclarée). */
const CLOSED = { kind: 'answer', seat: 1, request: 'react', rule: '9.7', actionId: 'end_react_step',
    decidedBy: 'declared', next: 'fight' };

/** Rang 83 : le Fight, Voodoo Boy vaincu au trash ; l'attaquant et la cible servis par le pas (E9/5.19). */
const FOUGHT = { kind: 'imposed', step: 'fight', rules: ['9.16', '11.4', '11.6', '9.17', '9.24'], seat: 0,
    fought: { attacker: 's0-m04', target: 's1-m01' },
    revealed: { powers: { attacker: 3, defender: 2 }, losers: ['s1-m01'],
        defeated: [{ card: 's1-m01', zone: 'trash', gears: [] }] }, skipped: [], pending: [] };

test('attackGestureOf : la déclaration nomme le geste, son joueur, l\'attaquant et la cible servis', () => {
    assert.deepEqual(attackGestureOf(DECLARED), { name: 'attack', seat: 0, attacker: 's0-m04', target: 's1-m01',
        step: DECLARED });
});

test('attackGestureOf : l\'attaque du CPU sur une Unit du joueur nomme le même geste, vue du siège 0', () => {
    const cpu = { ...DECLARED, seat: 1, actionId: 'attack:s1-m04,s0-m01', decidedBy: 'baseline',
        attack: { attacker: 's1-m04', target: 's0-m01' } };
    assert.deepEqual(attackGestureOf(cpu), { name: 'attack', seat: 1, attacker: 's1-m04', target: 's0-m01',
        step: cpu });
});

test('attackGestureOf : ni un pas sans attaque, ni un pas imposé (le Gig area est une cible depuis la 5.10)', () => {
    assert.equal(attackGestureOf({ ...DECLARED, attack: undefined }), null);
    assert.equal(attackGestureOf({ ...DECLARED, attack: { attacker: '', target: 's1-m01' } }), null);
    assert.equal(attackGestureOf({ ...DECLARED, kind: 'imposed' }), null);
    assert.equal(attackGestureOf(CLOSED), null);
    assert.equal(attackGestureOf(null), null);
});

test('reactGestureOf : seule l\'ouverture de la React Step, pas sa réponse (la fiche 5.11)', () => {
    assert.deepEqual(reactGestureOf(OPENED), { name: 'react', seat: 1, step: OPENED });
    assert.equal(reactGestureOf(CLOSED), null);
    assert.equal(reactGestureOf(FOUGHT), null);
    assert.equal(reactGestureOf(DECLARED), null);
});

test('fightGestureOf : les Power, les perdants et les vaincus servis, les combattants servis par le pas', () => {
    assert.deepEqual(fightGestureOf(FOUGHT), { name: 'fight', seat: 0, attacker: 's0-m04',
        defender: 's1-m01', powers: { attacker: 3, defender: 2 }, losers: ['s1-m01'],
        defeated: [{ card: 's1-m01', zone: 'trash' }], step: FOUGHT });
    // E9/5.19 : sans `fought` servi, l'écran ne connaît ni l'attaquant ni la cible (rien n'est repris d'un autre rang).
    const alone = fightGestureOf({ ...FOUGHT, fought: undefined });
    assert.equal(alone.attacker, null, 'sans `fought`, pas d\'attaquant');
    assert.equal(alone.defender, null);
    assert.deepEqual(alone.defeated, [{ card: 's1-m01', zone: 'trash' }]);
    assert.equal(fightGestureOf({ ...FOUGHT, fought: { attacker: 's0-m04', target: 's1-gig' } }).defender, null,
        'un Gig area n\'est pas un défenseur');
    assert.equal(fightGestureOf(OPENED), null);
    assert.equal(fightGestureOf(DECLARED), null);
});

test('fightGestureOf : le Fight du CPU qui défait les deux Units, l\'issue lue dans `losers`', () => {
    const tie = { ...FOUGHT, seat: 1, fought: { attacker: 's1-m04', target: 's0-m01' },
        revealed: { powers: { attacker: 2, defender: 2 }, losers: ['s1-m04', 's0-m01'],
            defeated: [{ card: 's1-m04', zone: 'trash', gears: [] }, { card: 's0-m01', zone: 'trash', gears: [] }] } };
    const gesture = fightGestureOf(tie);
    assert.equal(gesture.seat, 1);
    assert.deepEqual(gesture.defeated.map((one) => one.card), ['s1-m04', 's0-m01']);
    assert.equal(outcomeOf(gesture.losers, gesture.attacker), 'lose');
    assert.equal(outcomeOf(gesture.losers, gesture.defender), 'lose');
});

test('outcomeOf : un combattant absent des perdants servis gagne, même avec une Power plus basse', () => {
    // L'écran ne compare rien : une Power 0 qui n'est pas perdante (11.4.2.3.2) se lit gagnante si le pas le dit.
    assert.equal(outcomeOf(['s1-m01'], 's0-m04'), 'win');
    assert.equal(outcomeOf(['s1-m01'], 's1-m01'), 'lose');
});

test('aucun autre lecteur ne revendique les pas de l\'attaque', () => {
    for (const step of [DECLARED, OPENED, CLOSED, FOUGHT]) {
        assert.equal(unitGestureOf(step, CARDS), null);
        assert.equal(gearGestureOf(step), null);
        assert.equal(callGestureOf(step), null);
        assert.equal(sellGestureOf(step), null);
        assert.equal(turnGestureOf(step), null);
    }
});

test('readBoard recopie l\'attaque que l\'état sert, et `null` sans attaque', () => {
    const data = (attack) => ({ projection: { state: { seats: [], attack }, board: { seats: [] } } });
    // E9/5.19 : `toSteal` est le nombre servi par le plateau (`board.attack.toSteal`), `null` sans lui.
    assert.deepEqual(readBoard(data({ attacker: 's0-m04', target: 's1-m01', step: 'react', chosen: [] })).attack,
        { attacker: 's0-m04', target: 's1-m01', step: 'react', chosen: [], toSteal: null });
    assert.deepEqual(readBoard(data({ attacker: 's0-m04', target: null, step: 'declare', chosen: [] })).attack,
        { attacker: 's0-m04', target: null, step: 'declare', chosen: [], toSteal: null });
    assert.equal(readBoard(data(null)).attack, null);
    const stealing = { projection: { state: { seats: [], attack: { attacker: 's0-m04', target: null } },
        board: { seats: [], attack: { chosen: [], toSteal: 2 } } } };
    assert.equal(readBoard(stealing).attack.toSteal, 2);
});

test('le field peint ATTAQUE sur l\'attaquant et CIBLE sur la cible servis, rien sans attaque', () => {
    const mine = { zones: { field: [{ id: 's0-m04', card: 'augmented-negotiators', state: 'spent', lag: false }] },
        bodies: { 's0-m04': { id: 's0-m04', power: 3, state: 'spent', lag: false, gears: [] } } };
    const theirs = { zones: { field: [{ id: 's1-m01', card: 'jacked-in-voodoo-boy', state: 'spent', lag: false }] },
        bodies: { 's1-m01': { id: 's1-m01', power: 2, state: 'spent', lag: false, gears: [] } } };
    const t = { 'mark.attack': 'ATTAQUE', 'mark.target': 'CIBLE' };
    const attack = { attacker: 's0-m04', target: 's1-m01', step: 'react' };
    assert.match(fieldZoneHtml(mine, 'p1', { cards: CARDS, t, attack }),
        /<span class="cp-mark cp-mark--atk" data-attack-mark="attacker">ATTAQUE<\/span>/);
    assert.match(fieldZoneHtml(theirs, 'p2', { cards: CARDS, t, attack }),
        /<span class="cp-mark cp-mark--tgt" data-attack-mark="target">CIBLE<\/span>/);
    assert.doesNotMatch(fieldZoneHtml(mine, 'p1', { cards: CARDS, t, attack: null }), /data-attack-mark/);
    assert.doesNotMatch(fieldZoneHtml(mine, 'p1', { cards: CARDS, t }), /data-attack-mark/);
});
