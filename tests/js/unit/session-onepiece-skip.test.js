/*
 * Passer un geste : sauter à la fin d'un pas (one-piece E6/4.24, ligne 8.6, § 7 bis). Le jeton éprouvé ici est le VRAI
 * `OpAnim.step` du kit (`public/onepiece/ink-panel/op-anim.js`, chargé tel quel dans un faux `window`) : ce que le saut
 * fait à `--op-speed`, aux attentes du kit et à la fin du pas est celui de l'épreuve, pas une imitation. Le plateau est
 * un faux, sans DOM : ce qu'il garde, c'est la vitesse posée, le bouton « Skip » et les écoutes. Le vrai plateau, le
 * clic et la page rechargée sont dans l'e2e `session-onepiece-skip.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { playStep } from '../../../public/js/session-onepiece/board-step.js';
import { REPLAY_SPEED, skipsOn, stepSkipper } from '../../../public/js/session-onepiece/board-skip.js';

/** Le kit, chargé tel quel : un script qui pose `window.OpAnim`. */
function kit() {
    const win = {};
    const source = readFileSync(new URL('../../../public/onepiece/ink-panel/op-anim.js', import.meta.url), 'utf8');
    new Function('window', source)(win);

    return win.OpAnim;
}

const OpAnim = kit();

/** Un faux plateau : son style en ligne, ses classes, ses écoutes et le bouton « Skip ». */
function fakeRoot() {
    const style = new Map();
    const classes = new Set();
    const listeners = {};
    const button = { hidden: true, listeners: {}, addEventListener(type, fn) { this.listeners[type] = fn; } };

    return {
        button,
        listeners,
        classes,
        style: {
            getPropertyValue: (name) => style.get(name) ?? '',
            setProperty: (name, value) => style.set(name, String(value)),
            removeProperty: (name) => style.delete(name),
        },
        classList: { add: (name) => classes.add(name), remove: (name) => classes.delete(name) },
        querySelector: (selector) => (selector === '[data-skip]' ? button : null),
        addEventListener(type, fn) {
            listeners[type] = fn;
        },
        speed: () => style.get('--op-speed') ?? null,
    };
}

/** Un élément cliqué : `closest()` répond par les sélecteurs qu'il porte. */
function target(...inside) {
    return { closest: (selector) => (selector.split(',').map((s) => s.trim()).some((s) => inside.includes(s)) ? {}
        : null) };
}

const card = (id, number) => ({ id, card: number, arrived: 0 });

/** Un rang servi au siège 0, avec son pas. */
function served(step) {
    const seat = (position) => ({ seat: position, don: [], zones: { deck: [], hand: [], trash: [], stage: [],
        character: [], life: [], leader: [card(`s${position}-c00`, 'OP16-001')] } });

    return {
        sequence: step.sequence,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat: 0, sequence: step.sequence,
            state: { turn: 3, phase: 'main', activeSeat: 1, firstPlayer: 1, seats: [seat(0), seat(1)] },
            awaiting: null, advance: true, outcome: null, step, journal: [], legalActions: [], derived: {},
        },
    };
}

/** Un pas du CPU : deux mélanges puis une bannière — trois appels de primitives, deux temps. */
const CPU_STEP = served({ sequence: 41, kind: 'decision', seat: 1, moves: [
    { kind: 'shuffle', seat: 0, zone: 'deck' }, { kind: 'shuffle', seat: 1, zone: 'deck' },
    { kind: 'designate', seat: 1 }] });

/** Des primitives qui notent leurs appels et attendent comme le kit (`OpAnim.wait`) ; la pose « rend » le rang. */
function slowPrims(ms, data) {
    const calls = [];
    const posed = [];
    const note = (name) => (call) => {
        calls.push([name, call?.op ?? null]);

        return OpAnim.wait(ms);
    };

    return {
        calls,
        posed,
        prims: { shuffle: note('shuffle'), banner: note('banner'), log: note('log'), error: note('error'),
            pose: () => posed.push(readBoard(data, 0)) },
    };
}

async function stepped(data, skipAfter = null) {
    const root = fakeRoot();
    const skipper = stepSkipper(root, OpAnim);
    const { calls, posed, prims } = slowPrims(400, data);
    const started = Date.now();
    const played = skipper.step(true, () => playStep(readStep(data), readBoard(data, 0), 0, [], prims));
    if (skipAfter !== null) {
        await new Promise((resolve) => setTimeout(resolve, skipAfter));
        root.button.listeners.click();
    }
    await played;

    return { calls, posed, root, elapsed: Date.now() - started };
}

test('un pas sauté laisse le plateau égal au rendu direct du rang : mêmes primitives, même pose, plus vite', async () => {
    const whole = await stepped(CPU_STEP);
    const skipped = await stepped(CPU_STEP, 50);
    assert.deepEqual(skipped.calls, whole.calls, 'chaque primitive file vers son état d’après : aucune n’est retirée');
    assert.deepEqual(skipped.posed, [readBoard(CPU_STEP, 0)], 'la pose est le rendu direct du rang servi');
    assert.deepEqual(skipped.posed, whole.posed);
    assert.ok(whole.elapsed >= 780, `joué en entier : deux temps de 400 ms (${whole.elapsed} ms)`);
    assert.ok(skipped.elapsed < whole.elapsed - 250, `sauté : le second temps tombe à 2 % (${skipped.elapsed} ms)`);
});

test('pendant un pas sauté : la vitesse du kit à 0,02 et la classe du saut ; à sa fin, la vitesse de la page', async () => {
    const root = fakeRoot();
    root.style.setProperty('--op-speed', '0.6');
    const skipper = stepSkipper(root, OpAnim);
    const seen = [];
    await skipper.step(false, async () => {
        seen.push(root.speed(), root.button.hidden);
        root.listeners.pointerdown({ target: target('.op-bd') });
        seen.push(root.speed(), root.classes.has('op-anim-skipping'));
    });
    assert.deepEqual(seen, ['0.6', false, '0.02', true]);
    assert.equal(root.speed(), '0.6', 'la vitesse de la page rendue');
    assert.equal(root.classes.has('op-anim-skipping'), false);
    assert.equal(root.button.hidden, true, '« Skip » n’est montré que le temps d’un pas');
});

test('un geste de l’adversaire se rejoue à 1,5, puis la page retrouve sa vitesse — sauté ou non', async () => {
    const root = fakeRoot();
    const skipper = stepSkipper(root, OpAnim);
    const seen = [];
    await skipper.step(true, async () => {
        seen.push(root.speed());
    });
    assert.deepEqual(seen, [REPLAY_SPEED]);
    assert.equal(REPLAY_SPEED, '1.5');
    assert.equal(root.speed(), null, 'aucune vitesse posée avant : aucune après');
    await skipper.step(true, async () => {
        root.button.listeners.click();
        seen.push(root.speed());
    });
    assert.deepEqual(seen, ['1.5', '0.02']);
    assert.equal(root.speed(), null);
    await skipper.step(false, async () => {
        seen.push(root.speed());
    });
    assert.deepEqual(seen, ['1.5', '0.02', null], 'un pas du joueur ou imposé garde la vitesse de la page');
});

test('la tenue « l’adversaire décide » s’abrège même commencée ; hors d’un saut elle dure', async () => {
    const root = fakeRoot();
    const skipper = stepSkipper(root, OpAnim);
    let elapsed = 0;
    await skipper.step(true, async () => {
        const started = Date.now();
        const held = skipper.wait(5000);
        setTimeout(() => root.button.listeners.click(), 30);
        await held;
        elapsed = Date.now() - started;
    });
    assert.ok(elapsed < 1000, `${elapsed} ms`);
    const started = Date.now();
    await skipper.step(true, () => skipper.wait(120));
    assert.ok(Date.now() - started >= 110, 'le saut d’un pas ne saute pas le suivant');
});

test('une question après un pas sauté ouvre un nouveau pas : le kit a rendu ses attentes', async () => {
    const root = fakeRoot();
    const skipper = stepSkipper(root, OpAnim);
    await skipper.step(true, async () => {
        root.button.listeners.click();
    });
    // Hors d'un pas (la question posée) : un clic sur le plateau ne saute rien, et une attente du kit dure.
    root.listeners.pointerdown({ target: target('.op-bd') });
    assert.equal(root.speed(), null);
    const started = Date.now();
    await OpAnim.wait(100);
    assert.ok(Date.now() - started >= 90, 'le facteur de hâte du kit est revenu à 1');
});

test('un clic qui est un geste ne saute rien : un bouton, une fenêtre ; hors du plateau non plus', async () => {
    assert.equal(skipsOn(target('.op-bd')), true);
    assert.equal(skipsOn(target('.op-bd', 'button')), false, 'un bouton');
    assert.equal(skipsOn(target('.op-bd', '.op-veil')), false, 'une fenêtre ouverte');
    assert.equal(skipsOn(target('.op-side')), false, 'le panneau, la Demande');
    assert.equal(skipsOn(null), false);
    const root = fakeRoot();
    const skipper = stepSkipper(root, OpAnim);
    await skipper.step(false, async () => {
        root.listeners.pointerdown({ target: target('.op-bd', 'button') });
        root.listeners.pointerdown({ target: target('.op-side') });
        assert.equal(root.speed(), null, 'rien de sauté');
    });
});
