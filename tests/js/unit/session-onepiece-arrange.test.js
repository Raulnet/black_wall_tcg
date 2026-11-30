/*
 * Ranger sa main et ses Personnages (one-piece E6/4.25, gestes 2 et 3 d'`op-dnd.js`). Ce qui est éprouvé sans DOM :
 * le rangement gardé (sa forme, un stockage qui lève), l'ordre gardé appliqué au rendu direct de la main, le geste aux
 * options d'`op-dnd.js` et sa place dans `board-drag.js` — consulté en dernier, seulement au repos — et qu'aucun de ces
 * chemins n'envoie rien. Le vrai plateau, le glisser et la page rechargée sont dans l'e2e
 * `session-onepiece-arrange.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { ARRANGE, HAND, arrangeDrag, layoutKey, layoutStore, orderHand, placedOf, readLayout, writeLayout } from
    '../../../public/js/session-onepiece/board-arrange.js';
import { dragBoard } from '../../../public/js/session-onepiece/board-drag.js';
import { handHtml } from '../../../public/js/session-onepiece/board-view.js';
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

/** Un stockage du navigateur en mémoire. */
class MemoryStorage {
    constructor() {
        this.items = new Map();
    }

    getItem(key) {
        return this.items.has(key) ? this.items.get(key) : null;
    }

    setItem(key, value) {
        this.items.set(key, String(value));
    }
}

/** Un stockage refusé : chaque accès lève (navigation privée, données bloquées). */
const REFUSED = {
    getItem() {
        throw new Error('refusé');
    },
    setItem() {
        throw new Error('refusé');
    },
};

/** Aucun envoi : `fetch` lève s'il est appelé. */
function forbidFetch() {
    const before = globalThis.fetch;
    const calls = [];
    globalThis.fetch = (...args) => {
        calls.push(args);
        throw new Error('un rangement n’envoie rien');
    };

    return {
        calls,
        restore: () => {
            globalThis.fetch = before;
        },
    };
}

const card = (id) => ({ id, number: 'OP09-090', faceUp: true });

/** Un `op-dnd.js` de test : ce que `dragBoard()` lui passe. */
class FakeDnD {
    constructor(root, options) {
        this.root = root;
        this.o = options;
        this.enabled = true;
        this.sel = [];
        this.s = null;
        this.ended = 0;
    }

    draggable(element) {
        return element;
    }

    isDon() {
        return null;
    }

    kbdEnd() {
        this.ended += 1;
        this.s = null;
    }
}

/** Des éléments opaques : une main d'une carte, une rangée de cinq emplacements dont deux occupés. */
function arrangement() {
    const slots = [0, 1, 2, 3, 4].map((at) => ({ slot: at, card: null }));
    const marco = { id: 's0-c07', home: slots[0] };
    slots[0].card = marco;
    const usopp = { id: 's0-c08', home: slots[1] };
    slots[1].card = usopp;
    const inHand = { id: 'c1', inHand: true };
    const moved = [];
    let kept = 0;
    const gesture = arrangeDrag({
        inHand: (one) => one?.inHand === true,
        inChars: (one) => Boolean(one?.home),
        slots: () => slots,
        home: (one) => one.home,
        occupied: (slot) => slot.card !== null,
        label: (swap) => EN.text(swap ? 'arrange.swap' : 'arrange.move'),
        move: (one, from, target) => {
            moved.push([one.id, from.slot, target.slot]);

            return Promise.resolve();
        },
        keepHand: () => {
            kept += 1;
        },
    });

    return { gesture, slots, marco, usopp, inHand, moved, kept: () => kept };
}

test('la main rangée : les cartes gardées dans leur ordre, les piochées depuis à la suite dans l’ordre servi', () => {
    const served = [card('c1'), card('c2'), card('c3'), card('c4')];
    assert.deepEqual(orderHand(served, ['c3', 'c1', 'c2']).map((one) => one.id), ['c3', 'c1', 'c2', 'c4']);
    assert.deepEqual(orderHand(served, []).map((one) => one.id), ['c1', 'c2', 'c3', 'c4'], 'rien gardé : l’ordre servi');
    assert.deepEqual(orderHand(served, ['gone', 'c4']).map((one) => one.id), ['c4', 'c1', 'c2', 'c3'],
        'une carte partie depuis ne compte plus');
    assert.deepEqual(served.map((one) => one.id), ['c1', 'c2', 'c3', 'c4'], 'l’ordre servi n’est pas touché');
});

test('l’ordre gardé est appliqué au rendu direct de la main', () => {
    const seat = { hand: { count: 3, cards: [card('c1'), card('c2'), card('c3')] } };
    const ranged = { ...seat, hand: { ...seat.hand, cards: orderHand(seat.hand.cards, ['c2', 'c3', 'c1']) } };
    const { n, html } = handHtml(ranged, { 'OP09-090': { name: 'Marco', category: 'personnage' } }, true, EN);
    assert.equal(n, 3);
    assert.deepEqual([...html.matchAll(/data-id="([^"]+)"/g)].map((match) => match[1]), ['c2', 'c3', 'c1']);
    assert.deepEqual([...html.matchAll(/--i:(\d)/g)].map((match) => match[1]), ['0', '1', '2'],
        'chaque carte prend le rang de son affichage');
});

test('le rangement se garde par partie et par siège, et se relit après rechargement', () => {
    const storage = new MemoryStorage();
    const key = layoutKey('/api/sessions/42/state', 0);
    assert.notEqual(key, layoutKey('/api/sessions/43/state', 0), 'une autre partie a son rangement');
    assert.notEqual(key, layoutKey('/api/sessions/42/state', 1), 'un autre siège a le sien');
    const store = layoutStore(storage, key);
    store.keepHand(['c3', 'c1']);
    store.place('s0-c07', 2);
    assert.deepEqual(store.chars(), { 's0-c07': 2 }, 'l’emplacement d’un Personnage joué (E6/4.7) s’ajoute');
    store.keepChars({ 's0-c07': 3, 's0-c08': 0 });
    const reloaded = layoutStore(storage, key);
    assert.deepEqual(reloaded.hand(), ['c3', 'c1']);
    assert.deepEqual(reloaded.chars(), { 's0-c07': 3, 's0-c08': 0 });
    assert.deepEqual(placedOf([null, 's0-c08', null, 's0-c07']), { 's0-c08': 1, 's0-c07': 3 });
});

test('un stockage refusé ou illisible ne casse rien : la page repart de l’ordre servi', () => {
    assert.deepEqual(readLayout(REFUSED, 'k'), { hand: [], chars: {} });
    assert.doesNotThrow(() => writeLayout(REFUSED, 'k', { hand: ['c1'], chars: {} }));
    const store = layoutStore(REFUSED, 'k');
    store.keepHand(['c2']);
    assert.deepEqual(store.hand(), ['c2'], 'la page garde son rangement le temps de la page');
    const storage = new MemoryStorage();
    storage.setItem('bad', '{pas du json');
    storage.setItem('odd', JSON.stringify({ hand: ['c1', 7], chars: { a: 1, b: -1, c: 'x' } }));
    assert.deepEqual(readLayout(storage, 'bad'), { hand: [], chars: {} });
    assert.deepEqual(readLayout(storage, 'odd'), { hand: ['c1'], chars: { a: 1 } });
    assert.deepEqual(readLayout(null, 'k'), { hand: [], chars: {} });
});

test('ranger les Personnages : les autres emplacements, « Swap » sur une carte, « Move here » sur un vide', async () => {
    const { gesture, slots, marco, inHand, moved } = arrangement();
    assert.equal(gesture.kindOf(marco), ARRANGE);
    assert.equal(gesture.kindOf(inHand), HAND);
    assert.deepEqual(gesture.targets(marco, ARRANGE).map((slot) => slot.slot), [1, 2, 3, 4], 'pas le sien');
    assert.deepEqual(gesture.targets(inHand, HAND), [], 'la main n’a de destination qu’elle-même');
    assert.equal(gesture.label(marco, ARRANGE, slots[1]), 'Swap');
    assert.equal(gesture.label(marco, ARRANGE, slots[3]), 'Move here');
    assert.equal(FR.text('arrange.swap'), 'Échanger');
    assert.equal(FR.text('arrange.move'), 'Déplacer ici');
    await gesture.onDrop(marco, slots[3], ARRANGE, null);
    assert.deepEqual(moved, [['s0-c07', 0, 3]]);
    let back = 0;
    await gesture.onDrop(inHand, slots[3], HAND, () => {
        back += 1;
    });
    assert.equal(back, 1, 'une carte de la main lâchée hors de la main revient');
});

test('un rangement ne déclenche aucun envoi, au glisser comme par Alt + ← →', async () => {
    const fetch = forbidFetch();
    try {
        const { gesture, slots, marco, moved, kept } = arrangement();
        const board = dragBoard({ addEventListener: () => {} }, FakeDnD);
        board.arrange(gesture);
        board.rest(true);
        // Le glisser et Alt + ← → finissent par le même `onDrop(…, 'arrange')` (`op-dnd.js`, `kbdShift`).
        await board.dnd.o.onDrop(marco, slots[2], ARRANGE, null, [marco]);
        board.dnd.o.onReorder({});
        assert.deepEqual(moved, [['s0-c07', 0, 2]]);
        assert.equal(kept(), 1, 'la main rangée est gardée');
        assert.equal(fetch.calls.length, 0);
    } finally {
        fetch.restore();
    }
});

test('board-drag.js : le rangement est consulté en dernier, et seulement quand l’écran attend le joueur', () => {
    const { gesture, slots, marco, inHand, kept } = arrangement();
    const board = dragBoard({ addEventListener: () => {} }, FakeDnD);
    const { dnd } = board;
    assert.equal(dnd.enabled, false);
    board.arrange(gesture);
    assert.equal(dnd.enabled, false, 'branché, mais l’écran joue un pas : rien ne se glisse');
    assert.equal(dnd.o.kindOf(marco), null);
    board.rest(true);
    assert.equal(dnd.enabled, true);
    assert.equal(dnd.o.kindOf(inHand), HAND);
    // Un geste qui prend le Personnage sans genre de glisser (attaquer) : de côté, il se range quand même.
    const close = board.open({ claims: (one) => one === marco, kindOf: () => null, targets: () => [], label: () => '',
        onDrop: () => 'attack', canAttack: () => true });
    assert.equal(dnd.o.kindOf(marco), ARRANGE);
    assert.equal(dnd.o.canAttack(marco), true, 'vers le haut, c’est toujours une attaque');
    assert.deepEqual(dnd.o.targets(marco, ARRANGE).map((slot) => slot.slot), [1, 2, 3, 4]);
    // Un geste qui prend la carte de la main avec un genre (jouer) passe avant le rangement.
    const play = board.open({ claims: (one) => one === inHand, kindOf: () => 'character', targets: () => [slots[4]],
        label: () => 'Play here', onDrop: () => 'played' });
    assert.equal(dnd.o.kindOf(inHand), 'character');
    play();
    close();
    // Une carte tenue au clavier pour la ranger est reposée quand un pas commence.
    dnd.s = { kbd: true, card: marco, kind: ARRANGE };
    board.rest(false);
    assert.equal(dnd.ended, 1);
    assert.equal(dnd.enabled, false);
    dnd.o.onReorder({});
    assert.equal(kept(), 0, 'hors du repos, rien n’est gardé');
    assert.equal(dnd.o.kindOf(inHand), null, 'hors du repos, la main ne se range pas');
});

test('le rangement seul branché ne retient pas le clic d’une DON!! : le tampon de paiement le reçoit', async () => {
    const listeners = [];
    const root = { addEventListener: (type, fn, capture) => listeners.push({ type, fn, capture }) };
    class DonDnD extends FakeDnD {
        draggable(element) {
            return element?.don ? element : null;
        }

        isDon(element) {
            return element?.don ? element : null;
        }
    }
    const { gesture } = arrangement();
    const board = dragBoard(root, DonDnD);
    board.arrange(gesture);
    board.rest(true);
    const click = listeners.find((one) => one.type === 'click' && one.capture).fn;
    const don = { don: true };
    let stopped = 0;
    const event = () => ({
        target: don,
        stopPropagation: () => {
            stopped += 1;
        },
    });
    click(event());
    assert.equal(stopped, 0, 'le geste de la question (le tampon) reçoit le clic');
    assert.equal(board.dnd.enabled, false, '`op-dnd.js` ne le voit pas : aucune DON!! sélectionnée');
    await new Promise((resolve) => {
        setTimeout(resolve, 0);
    });
    assert.equal(board.dnd.enabled, true, 'rallumé après la diffusion');
    const close = board.open({ claims: () => false, kindOf: () => null, targets: () => [], label: () => '',
        onDrop: () => null });
    click(event());
    assert.equal(stopped, 1, 'un geste de question branché : la DON!! qu’il ne prend pas reste retenue, comme avant');
    close();
});
