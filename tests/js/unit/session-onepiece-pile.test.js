/*
 * Consulter une pile (one-piece E6/4.23) : un clic sur un Trash ouvre la fenêtre de consultation en lecture seule. La
 * fenêtre porte EXACTEMENT les cartes du Trash servi, dans l'ordre servi — l'indice 0 est le dessus (`state.md`,
 * « zones ») —, celui du lecteur en bas, celui de l'adversaire en haut ; ses options n'ont qu'une case et un seul
 * bouton, « Close » (Échap), et aucune ne compose d'identifiant. Le DOM n'est pas ici : l'e2e
 * `session-onepiece-pile.spec.js` le tient.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard } from '../../../public/js/session-onepiece/board-read.js';
import { MINE, PILE, THEIRS, pileOf, pileOptions } from '../../../public/js/session-onepiece/board-pile.js';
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

const card = (id, number) => ({ id, card: number, arrived: 0 });
const hidden = (seat, zone, n) => Array.from({ length: n },
    (_, i) => ({ id: `s${seat}-${zone}-${String(i).padStart(2, '0')}`, hidden: true }));

const MY_TRASH = [card('s0-c31', 'OP16-008'), card('s0-c12', 'OP16-014'), card('s0-c07', 'OP16-005')];
const THEIR_TRASH = [card('s1-c40', 'OP16-118'), card('s1-c02', 'OP16-021')];

/** Un rang servi au siège `viewer` : deux Trash publics, le reste caché comme la projection le sert. */
function served(viewer, mine = MY_TRASH, theirs = THEIR_TRASH) {
    const seat = (position, trash) => ({ seat: position, don: [], zones: { leader: [card(`s${position}-c00`,
        'OP16-001')], deck: hidden(position, 'deck', 30), hand: hidden(position, 'hand', 5), trash, stage: [],
    character: [], life: hidden(position, 'life', 4) } });

    return {
        sequence: 77,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat: viewer, sequence: 77,
            state: { turn: 6, phase: 'main', activeSeat: 1, firstPlayer: 0, battle: null,
                resolution: { current: null, queue: [] }, seats: [seat(0, mine), seat(1, theirs)] },
            awaiting: null, legalActions: [], arrangements: [], journal: [],
        },
    };
}

test('le Trash du lecteur, en bas : ses cartes servies, dans l\'ordre servi (la n° 1 est le dessus)', () => {
    const pile = pileOf(readBoard(served(0), 0), MINE);
    assert.equal(pile.mine, true);
    assert.equal(pile.count, 3);
    assert.deepEqual(pile.cards, [{ id: 's0-c31', number: 'OP16-008' }, { id: 's0-c12', number: 'OP16-014' },
        { id: 's0-c07', number: 'OP16-005' }]);
});

test('le Trash de l\'adversaire, en haut : le sien, pas celui du lecteur', () => {
    const pile = pileOf(readBoard(served(0), 0), THEIRS);
    assert.equal(pile.mine, false);
    assert.deepEqual(pile.cards.map((one) => one.id), ['s1-c40', 's1-c02']);
});

test('le lecteur au siège 1 : le bas est SON Trash, le haut celui du siège 0', () => {
    const model = readBoard(served(1), 1);
    assert.deepEqual(pileOf(model, MINE).cards.map((one) => one.id), ['s1-c40', 's1-c02']);
    assert.deepEqual(pileOf(model, THEIRS).cards.map((one) => one.id), ['s0-c31', 's0-c12', 's0-c07']);
});

test('un Trash vide s\'ouvre vide ; une moitié inconnue, ou aucun état, n\'ouvre rien', () => {
    const empty = pileOf(readBoard(served(0, []), 0), MINE);
    assert.deepEqual([empty.count, empty.cards], [0, []]);
    assert.equal(pileOf(readBoard(served(0), 0), 'mid'), null);
    assert.equal(pileOf(null, MINE), null);
});

test('une carte servie sans numéro reste sans numéro : la fenêtre la dessinera de dos, sans la deviner', () => {
    const pile = pileOf(readBoard(served(0, [card('s0-c31', 'OP16-008'), { id: 's0-c99', hidden: true }]), 0), MINE);
    assert.deepEqual(pile.cards, [{ id: 's0-c31', number: 'OP16-008' }, { id: 's0-c99', number: null }]);
});

test('les options d\'OpLook : lecture seule, une case, « Close » (Échap), en anglais et en français', () => {
    const model = readBoard(served(0), 0);
    const options = pileOptions(pileOf(model, MINE), EN);
    assert.equal(options.readonly, true);
    assert.equal(options.title, 'Your Trash');
    assert.equal(options.source, 'Cards: 3');
    assert.match(options.lead, /^Read only: nothing moves, nothing is sent\./);
    assert.deepEqual(options.zones, [{ key: PILE, tag: 'Trash', rule: 'No. 1 = the top', ranked: true }]);
    assert.deepEqual(options.actions, [{ key: 'close', label: 'Close', kbd: 'Esc' }]);
    const theirs = pileOptions(pileOf(model, THEIRS), FR);
    assert.equal(theirs.title, 'Défausse adverse');
    assert.equal(theirs.source, 'Cartes : 2');
    assert.deepEqual(theirs.zones.map((zone) => [zone.tag, zone.rule]), [['Défausse', 'n° 1 = le dessus']]);
    assert.deepEqual(theirs.actions, [{ key: 'close', label: 'Fermer', kbd: 'Échap' }]);
});
