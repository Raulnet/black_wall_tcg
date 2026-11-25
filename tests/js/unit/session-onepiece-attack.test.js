/*
 * Attaquer à l'écran : l'attaquant, la cible, la validation (one-piece E6/4.10). Les attaquants marqués sont exactement
 * ceux de l'offre (`declare_attack` et ses `targets`, E5/4.13.1) ; les cibles allumées exactement celles servies ; les
 * trois chemins d'`op-dnd.js` (clic, glisser, clavier) finissent par le même `onAttack`, donc par la même validation et
 * les mêmes identifiants ; ce que l'écran fait de la cible visée au rang que la déclaration rend (`afterDeclare()`) ;
 * `board-drag.js` transmet les cinq options du geste 4 ; les mains abaissées reviennent dans leur état réglé.
 *
 * Le DOM n'est pas ici : l'e2e `session-onepiece-attack.spec.js` le tient (le clic, le glisser, le clavier, annuler).
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readActions, readBoard } from '../../../public/js/session-onepiece/board-read.js';
import { askHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { ATTACK_TARGET, DECLARE_ATTACK, KEY_ATTACK, KEY_CANCEL, afterDeclare, attackAskHtml, attackDrag, attackLabel,
    attackOffers, goneText, offersAttack, targetAskHtml, targetOffers } from
    '../../../public/js/session-onepiece/board-attack.js';
import { dragBoard } from '../../../public/js/session-onepiece/board-drag.js';
import { nextHands, restoredHands } from '../../../public/js/session-onepiece/board-hands.js';
import { boardText } from '../../../public/js/session-onepiece/board-text.js';

function messages(locale) {
    const file = new URL(`../../../src/Plugin/OnePieceCardGame/Resources/translations/onepiece_board+intl-icu.${locale}`
        + '.yaml', import.meta.url);
    const out = {};
    for (const line of readFileSync(file, 'utf8').split('\n')) {
        const match = line.match(/^([a-z_.]+): "(.*)"$/);
        if (match) {
            out[match[1]] = match[2].replace(/\\(["\\])/g, '$1');
        }
    }

    return out;
}

const EN = boardText(messages('en'));
const FR = boardText(messages('fr'));

const CATALOGUE = {
    'OP16-001': { name: 'Ace', category: 'leader', life: 5, power: 5000 },
    'OP15-001': { name: 'Luffy', category: 'leader', life: 4, power: 5000 },
    'OP09-090': { name: 'Marco', category: 'personnage', cost: 2, power: 3000 },
    'OP15-020': { name: 'Usopp', category: 'personnage', cost: 2, power: 2000 },
};

const card = (id, number, extra = {}) => ({ id, card: number, arrived: 0, ...extra });

/**
 * Le tour 5 du joueur (siège 0) : son Leader et Marco peuvent attaquer ; Usopp, joué ce tour, est servi sans
 * `declare_attack`. En face : le Leader et un Personnage épuisé (`s1-c03`), un Personnage redressé (`s1-c04`).
 */
function served({ awaiting = { kind: 'main', seat: 0 }, legalActions = MAIN, battle = null, sequence = 40 } = {}) {
    const seat = (position, zones) => ({ seat: position,
        zones: { deck: [], trash: [], stage: [], life: [], hand: [], ...zones }, don: [] });

    return {
        sequence,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat: 0,
            sequence,
            state: { turn: 5, phase: 'main', activeSeat: 0, firstPlayer: 0, battle,
                seats: [
                    seat(0, { leader: [card('s0-c00', 'OP16-001')],
                        character: [card('s0-c05', 'OP09-090'), card('s0-c06', 'OP15-020', { arrived: 5 })] }),
                    seat(1, { leader: [card('s1-c00', 'OP15-001')],
                        character: [card('s1-c03', 'OP09-090', { state: 'rested' }), card('s1-c04', 'OP15-020')] }),
                ] },
            awaiting, advance: false, outcome: null, step: null, journal: [], legalActions,
            derived: { 's0-c00': { power: 5000 }, 's0-c05': { power: 3000 }, 's0-c06': { power: 2000 },
                's1-c00': { power: 5000 }, 's1-c03': { power: 3000 }, 's1-c04': { power: 2000 } },
        },
    };
}

const MAIN = [
    { id: 'declare_attack:s0-c00', kind: DECLARE_ATTACK, designates: ['s0-c00'], value: null,
        targets: ['s1-c00', 's1-c03'] },
    { id: 'declare_attack:s0-c05', kind: DECLARE_ATTACK, designates: ['s0-c05'], value: null, targets: ['s1-c00'] },
    { id: 'declare_attack:s0-c09', kind: DECLARE_ATTACK, designates: ['s0-c09'], value: null, targets: [] },
    { id: 'give_don:s0-c00=1', kind: 'give_don', designates: ['s0-c00'], value: 1 },
    { id: 'end_main_phase', kind: 'end_main_phase', designates: [], value: null },
];

const TARGET = [
    { id: 'attack_target:s1-c00', kind: ATTACK_TARGET, designates: ['s1-c00'], value: null },
    { id: 'attack_target:s1-c03', kind: ATTACK_TARGET, designates: ['s1-c03'], value: null },
];

test('les cibles servies avec `declare_attack` sont lues, absentes des autres actions', () => {
    const actions = readActions(MAIN);
    assert.deepEqual(actions[0].targets, ['s1-c00', 's1-c03']);
    assert.equal(Object.hasOwn(actions[3], 'targets'), false, 'une clef absente reste absente');
    assert.deepEqual(readActions([{ id: 'x', kind: DECLARE_ATTACK, designates: ['a'], targets: ['b', 3] }])[0].targets,
        ['b'], 'seules les identités');
});

test('les attaquants marqués sont exactement ceux de l’offre, avec leurs cibles ; un attaquant sans cible n’en est pas', () => {
    const model = readBoard(served(), 0);
    const offers = attackOffers(model.actions);
    assert.deepEqual([...offers.keys()], ['s0-c00', 's0-c05'], 'Usopp (sans offre) et s0-c09 (sans cible) exclus');
    assert.deepEqual(offers.get('s0-c00'), { actionId: 'declare_attack:s0-c00', targets: ['s1-c00', 's1-c03'] });
    assert.equal(offersAttack(model), true);
    assert.equal(offersAttack(readBoard(served({ legalActions: MAIN.slice(3) }), 0)), false);
});

test('le cartouche nomme le combat par les deux puissances servies, dans les deux langues', () => {
    const model = readBoard(served(), 0);
    assert.equal(attackLabel(model, 's0-c00', 's1-c00', EN), 'Attack · 5000 vs 5000');
    assert.equal(attackLabel(model, 's0-c05', 's1-c03', FR), 'Attaquer · 3000 contre 3000');
    assert.equal(attackLabel(model, 's0-c00', 's9-c99', EN), 'Attack · 5000 vs —', 'une puissance non servie');
});

test('la validation : « Attack X with Y? », les deux puissances, Attack (Entrée) et Cancel (Échap), aucune réponse', () => {
    const model = readBoard(served(), 0);
    const html = attackAskHtml(model, { attacker: 's0-c00', target: 's1-c03' }, EN, CATALOGUE);
    assert.match(html, /data-ask-kind="attack"/);
    assert.match(html, /Attack <b>Marco<\/b> with <b>Ace<\/b>\?/);
    assert.match(html, /<b>5000<\/b> against <b>3000<\/b>/);
    assert.match(html, new RegExp(`data-attack="go" data-key="${KEY_ATTACK}">Attack <kbd>Enter</kbd>`));
    assert.match(html, new RegExp(`data-attack="cancel" data-key="${KEY_CANCEL}">Cancel <kbd>Esc</kbd>`));
    assert.doesNotMatch(html, /data-answer/, 'rien ne répond à la demande `main` avant « Attack »');
    assert.match(attackAskHtml(model, { attacker: 's0-c05', target: 's1-c00' }, FR, CATALOGUE),
        /Attaquer <b>Luffy<\/b> avec <b>Marco<\/b> \?/);
});

test('les trois chemins d’op-dnd.js mènent à la même validation, et aux mêmes identifiants', async () => {
    const model = readBoard(served(), 0);
    const elements = Object.fromEntries(['s0-c00', 's0-c05', 's0-c06', 's1-c00', 's1-c03', 's1-c04']
        .map((id) => [id, { id }]));
    const validated = [];
    const gesture = attackDrag({
        offers: attackOffers(model.actions),
        idOf: (element) => element?.id ?? null,
        cardOf: (id) => elements[id] ?? null,
        label: (attacker, target) => attackLabel(model, attacker, target, EN),
        validate: (aimed) => {
            validated.push(aimed);

            return Promise.resolve();
        },
    });
    assert.equal(gesture.claims(elements['s0-c00']), true);
    assert.equal(gesture.claims(elements['s0-c06']), false, 'une carte qui ne peut pas attaquer n’est pas prise');
    assert.equal(gesture.canAttack(elements['s0-c06']), false, 'tirée vers le haut, elle ne part pas');
    assert.deepEqual(gesture.attackTargets(elements['s0-c00']), [elements['s1-c00'], elements['s1-c03']]);
    assert.deepEqual(gesture.attackTargets(elements['s0-c05']), [elements['s1-c00']], 'celles de cet attaquant');
    assert.equal(gesture.attackLabel(elements['s0-c00'], elements['s1-c03']), 'Attack · 5000 vs 3000');
    assert.equal(gesture.kindOf(elements['s0-c05']), null, 'glissé dans sa rangée, il ne se range pas (écart 3)');
    assert.deepEqual(gesture.targets(elements['s0-c05'], null), []);

    // Le clic (`pickAttacker` puis `aimDrop`), le glisser (`aimStart` puis `aimDrop`) et le clavier (`A`, ← →, Entrée)
    // appellent tous `onAttack(carte, cible, svg)` : un seul point d'arrivée.
    for (const path of ['click', 'drag', 'keyboard']) {
        await gesture.onAttack(elements['s0-c00'], elements['s1-c03'], { path });
    }
    assert.equal(validated.length, 3);
    validated.forEach((aimed) => assert.deepEqual({ ...aimed, card: aimed.card.id, element: aimed.element.id },
        { attacker: 's0-c00', target: 's1-c03', actionId: 'declare_attack:s0-c00', card: 's0-c00',
            element: 's1-c03' }));
    assert.equal(gesture.onAttack(elements['s0-c05'], elements['s1-c03']), null, 'une cible non servie : rien');
    assert.equal(validated.length, 3);
});

test('après la déclaration : la cible visée part si la demande `attack_target` l’offre', () => {
    const aimed = { attacker: 's0-c00', target: 's1-c03' };
    const battle = { step: 'attack', attacker: 's0-c00', target: null };
    const asked = readBoard(served({ awaiting: { kind: ATTACK_TARGET, seat: 0 }, legalActions: TARGET, battle }), 0);
    assert.deepEqual(afterDeclare(asked, aimed), { plan: 'send', actionId: 'attack_target:s1-c03' });
    assert.deepEqual(targetOffers(asked.actions), new Map([['s1-c00', 'attack_target:s1-c00'],
        ['s1-c03', 'attack_target:s1-c03']]));

    // Plus offerte : la bulle de refus, puis la demande telle que servie.
    const gone = readBoard(served({ awaiting: { kind: ATTACK_TARGET, seat: 0 }, legalActions: TARGET.slice(0, 1),
        battle }), 0);
    assert.deepEqual(afterDeclare(gone, aimed), { plan: 'gone' });
    assert.equal(goneText(gone, aimed, EN, CATALOGUE), 'Marco can no longer be attacked: choose another target.');

    // Une autre question entre les deux (un effet), ou la partie qui avance : la cible visée attend.
    const effect = readBoard(served({ awaiting: { kind: 'choose_target', seat: 0 }, legalActions: [], battle }), 0);
    assert.deepEqual(afterDeclare(effect, aimed), { plan: 'wait' });
    assert.deepEqual(afterDeclare(readBoard(served({ awaiting: { kind: ATTACK_TARGET, seat: 1 }, battle }), 0), aimed),
        { plan: 'wait' }, 'la demande d’un autre siège');
    assert.deepEqual(afterDeclare(readBoard(served({ awaiting: null, battle }), 0), aimed), { plan: 'wait' });
});

test('la demande `attack_target` posée telle que servie, dans les deux langues ; une question inconnue reste imprimée', () => {
    const battle = { step: 'attack', attacker: 's0-c00', target: null };
    const model = readBoard(served({ awaiting: { kind: ATTACK_TARGET, seat: 0 }, legalActions: TARGET, battle }), 0);
    assert.match(targetAskHtml(model, EN, CATALOGUE), /Choose the target.*<b>Ace<\/b> attacks/s);
    assert.match(askHtml(model, FR, { live: true, catalogue: CATALOGUE }),
        /data-ask-kind="attack_target".*Choisissez la cible.*<b>Ace<\/b> attaque/s);
    const effect = readBoard(served({ awaiting: { kind: 'choose_target', seat: 0 }, legalActions: [], battle }), 0);
    assert.match(askHtml(effect, EN, { live: true, catalogue: CATALOGUE }),
        /data-ask-kind="choose_target".*Your decision: <span class="op-num">choose_target<\/span>/s,
        'l’écran s’arrête dessus, imprimée par son genre');
});

/** Un `op-dnd.js` de test : ce que `dragBoard()` lui passe et ce qu'il lui demande. */
class FakeDnD {
    constructor(root, options) {
        this.root = root;
        this.o = options;
        this.enabled = true;
        this.sel = [];
        this.s = null;
        this.dropped = [];
    }

    draggable(element) {
        return element?.draggable ? element : null;
    }

    isDon() {
        return null;
    }

    aimDrop(target) {
        this.dropped.push(target);
        this.s = null;
    }
}

const fakeRoot = () => ({ addEventListener: () => {} });

test('board-drag.js transmet les cinq options du geste 4 au geste qui prend l’attaquant, et rétracte une visée', () => {
    const board = dragBoard(fakeRoot(), FakeDnD);
    const { dnd } = board;
    assert.equal(dnd.o.canAttack({ id: 'a' }), false, 'aucun geste : rien n’attaque');
    assert.deepEqual(dnd.o.attackTargets({ id: 'a' }), []);
    const leader = { id: 's0-c00', draggable: true };
    const target = { id: 's1-c00' };
    const calls = [];
    const close = board.open({
        claims: (one) => one === leader,
        kindOf: () => null,
        targets: () => [],
        label: () => '',
        onDrop: () => null,
        canAttack: (one) => one === leader,
        attackTargets: () => [target],
        attackLabel: () => 'Attack · 5000 vs 5000',
        onAttack: (one, aimed, svg) => calls.push(['attack', one.id, aimed.id, svg]),
        onCannotAttack: (one) => calls.push(['cannot', one.id]),
    });
    assert.equal(dnd.o.canAttack(leader), true);
    assert.equal(dnd.o.canAttack({ id: 's0-c06' }), false, 'une carte qu’aucun geste ne prend');
    assert.deepEqual(dnd.o.attackTargets(leader), [target]);
    assert.equal(dnd.o.attackLabel(leader, target), 'Attack · 5000 vs 5000');
    dnd.o.onAttack(leader, target, 'svg');
    dnd.o.onCannotAttack(leader);
    dnd.o.onCannotAttack({ id: 'other' });
    assert.deepEqual(calls, [['attack', 's0-c00', 's1-c00', 'svg'], ['cannot', 's0-c00']]);

    dnd.s = { card: leader, aim: true, picking: true };
    close();
    assert.deepEqual(dnd.dropped, [null], 'une visée non validée se rétracte au retrait du geste');
    assert.equal(dnd.enabled, false);
});

test('les mains abaissées pendant un ciblage reviennent dans l’état réglé par Espace', () => {
    assert.equal(restoredHands('shown', 'lowered'), 'shown');
    assert.equal(restoredHands('hidden', 'lowered'), 'hidden');
    assert.equal(restoredHands('hidden', 'shown'), 'shown', 'Espace pendant le ciblage les a remontées');
    assert.equal(nextHands('lowered'), 'shown', 'Espace les remonte');
});
