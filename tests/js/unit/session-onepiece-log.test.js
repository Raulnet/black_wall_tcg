/*
 * LE JOURNAL QUI DÉFILE (one-piece E6/4.6.2) et la touche qui masque les mains.
 *
 * Le journal est écrit par l'épreuve elle-même : `public/onepiece/ink-panel/op-anim.js`, copié tel quel, est exécuté
 * ici sur un DOM minimal (une liste, ses lignes, son défilement), si bien que ce qui est éprouvé est la fonction que la
 * page charge — et le lien du plateau avec la FORME de son bouton « ↓ N nouveaux » (ADR 0387) : si l'épreuve change
 * ce bouton, ce test rougit.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

import { logHtml } from '../../../public/js/session-onepiece/board-mid.js';
import {
    LOG_KEEP, appendLog, fillLog, holdJournal, jumpText,
} from '../../../public/js/session-onepiece/board-log.js';
import { nextHands, togglesHands } from '../../../public/js/session-onepiece/board-hands.js';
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

/* ----------------------------------------------------------------------- un DOM minimal, ce qu'op-anim.js touche */

const LINE = 20;

class Classes {
    constructor() { this.set = new Set(); }
    add(name) { this.set.add(name); }
    remove(name) { this.set.delete(name); }
    contains(name) { return this.set.has(name); }
    toggle(name, on) { if (on ?? !this.set.has(name)) { this.set.add(name); } else { this.set.delete(name); } }
}

class Node {
    constructor(tag) {
        this.tagName = tag.toUpperCase();
        this.classList = new Classes();
        this.children = [];
        this.parentElement = null;
        this.listeners = {};
        this.style = {};
        this.hidden = false;
        this.html = '';
        this.text = '';
        this.top = 0;
        this.clientHeight = 0;
    }

    set className(value) { this.classList = new Classes(); value.split(' ').filter(Boolean).forEach((c) => this.classList.add(c)); }
    get className() { return [...this.classList.set].join(' '); }
    set innerHTML(value) {
        this.html = value;
        if (this.tagName === 'OL') {
            this.children = [];
            for (const match of value.matchAll(/<li(?: class="([^"]*)")?>(.*?)<\/li>/g)) {
                const li = new Node('li');
                li.className = match[1] ?? '';
                li.innerHTML = match[2];
                this.appendChild(li);
            }
            this.scrollTop = this.top;
        }
    }
    get innerHTML() { return this.html; }
    set textContent(value) { this.text = String(value); }
    get textContent() { return this.text; }
    get firstElementChild() { return this.children[0] ?? null; }
    get lastElementChild() { return this.children.at(-1) ?? null; }
    get offsetWidth() { return 0; }
    get scrollHeight() { return this.children.length * LINE; }
    get scrollTop() { return this.top; }
    set scrollTop(value) { this.top = Math.max(0, Math.min(value, this.scrollHeight - this.clientHeight)); }
    appendChild(child) { child.parentElement = this; this.children.push(child); return child; }
    removeChild(child) { this.children.splice(this.children.indexOf(child), 1); return child; }
    addEventListener(kind, fn) { (this.listeners[kind] ??= []).push(fn); }
    removeEventListener(kind, fn) { this.listeners[kind] = (this.listeners[kind] ?? []).filter((one) => one !== fn); }
    fire(kind) { (this.listeners[kind] ?? []).forEach((fn) => fn({ target: this, key: kind, preventDefault() {} })); }
    focus() {}
    closest() { return null; }
    querySelector(selector) {
        if (selector === '.op-log__turn') {
            const match = /<span class="op-log__turn">(.*?)<\/span>/.exec(this.html);
            return match ? { textContent: match[1] } : null;
        }
        return this.children.find((child) => selector === `.${[...child.classList.set][0]}`) ?? null;
    }
    querySelectorAll(selector) {
        return this.children.filter((child) => child.classList.contains(selector.slice(1)));
    }
    /** La liste telle que le rendu direct l'écrirait. */
    serialized() {
        return this.children.map((li) => `<li${li.className ? ` class="${li.className}"` : ''}>${li.html}</li>`)
            .join('');
    }
}

function page() {
    const context = {
        document: {
            createElement: (tag) => new Node(tag),
            querySelector: () => null,
            documentElement: new Node('html'),
        },
        getComputedStyle: () => ({ getPropertyValue: () => '' }),
        setTimeout,
        Map,
        Promise,
    };
    context.window = context;
    vm.createContext(context);
    vm.runInContext(readFileSync(new URL('../../../public/onepiece/ink-panel/op-anim.js', import.meta.url), 'utf8'),
        context);
    globalThis.window = { OpAnim: context.OpAnim };
    const section = new Node('section');
    const list = section.appendChild(new Node('ol'));
    list.className = 'op-log';
    list.clientHeight = 3 * LINE;

    return { anim: context.OpAnim, section, list };
}

const line = (sequence, turn, text, position = 0) => ({ id: `${sequence}:${position}`, sequence, turn, seat: 0,
    key: 'k', text });

const GAME = [
    line(1, 0, 'Both decks are shuffled'), line(2, 0, 'Player 1 keeps'), line(6, 1, 'Player 1 start turn 1'),
    line(7, 1, 'Player 1 end the turn'), line(8, 2, 'Player 2 start turn 2'), line(9, 2, 'Player 2 draw'),
    line(12, 3, 'Player 1 start turn 3'),
];

/* --------------------------------------------------------------------------------------------------------- tests */

test('le lecteur de pas écrit par OpAnim.log exactement ce que le rendu direct pose, traits de tour compris', async () => {
    const { list } = page();
    await appendLog(list, GAME, EN);

    assert.equal(list.serialized(), logHtml({ journal: GAME }, EN));
    assert.equal(list.children.length, GAME.length, 'aucune ligne retirée du haut');
    const marked = list.children.map((li) => li.classList.contains('op-log__newturn'));
    assert.deepEqual(marked, [false, false, true, false, true, false, true], '— → T1 → T2 → T3, jamais la première');
});

test('posé par le rendu direct puis complété par le lecteur de pas : le même balisage', async () => {
    const { list } = page();
    fillLog(list, logHtml({ journal: GAME.slice(0, 3) }, EN));
    await appendLog(list, GAME.slice(3), EN);

    assert.equal(list.serialized(), logHtml({ journal: GAME }, EN));
    assert.equal(list.scrollTop, list.scrollHeight - list.clientHeight, 'calé sur la ligne la plus récente');
});

test('remonté, le journal ne bouge plus ; le bouton de l’épreuve compte, le plateau le traduit ; un clic ramène en bas',
    async () => {
        const { anim, section, list } = page();
        fillLog(list, logHtml({ journal: GAME.slice(0, 5) }, EN));
        list.scrollTop = 0;
        list.fire('scroll');

        // La forme que le plateau lit (ADR 0387) : l'épreuve écrit « ↓ N nouveau(x) » sur `.op-log__jump`.
        await anim.log(list, 'T2', '', 'raw');
        const jump = section.querySelector('.op-log__jump');
        assert.equal(jump.hidden, false);
        assert.equal(jump.textContent, '↓ 1 nouveau', 'la forme du bouton de l’épreuve');
        assert.equal(jumpText(jump.textContent, EN), '↓ 1 new');
        list.removeChild(list.lastElementChild);

        await appendLog(list, GAME.slice(5), EN);
        assert.equal(list.scrollTop, 0, 'le journal n’a pas bougé');
        assert.equal(jump.textContent, '↓ 3 new', 'compté depuis la remontée, dans la langue rendue');
        assert.equal(jumpText('↓ 3 nouveaux', FR), '↓ 3 nouveaux');
        assert.equal(jumpText('↓ 1 nouveau', FR), '↓ 1 nouveau');

        // Le rang suivant posé par le rendu direct : la position est gardée, le bouton aussi.
        fillLog(list, logHtml({ journal: GAME }, EN));
        assert.equal(list.scrollTop, 0);
        assert.equal(jump.hidden, false);

        jump.fire('click');
        assert.equal(jump.hidden, true);
        assert.equal(list.scrollTop, list.scrollHeight - list.clientHeight);
    });

/*
 * LA POLICE QUI ARRIVE APRÈS LA POSE (one-piece E6/4.32.1) : la liste est posée calée en bas dans la police de repli,
 * puis Inter arrive — les lignes se recoupent, la hauteur défilable grandit sous une boîte inchangée, et l'ancrage de
 * défilement du navigateur déplace `scrollTop` sans le mener en bas (mesuré : 52 → 69 au lieu de 105). Ce qui est
 * éprouvé : sans geste du joueur, la liste est recalée une fois les polices prêtes et l'épreuve la retient « calée » ;
 * avec un geste, elle ne bouge pas.
 */
async function lateFont(gesture) {
    let ready;
    const fonts = { ready: new Promise((resolve) => { ready = resolve; }) };
    const before = globalThis.document;
    globalThis.document = { fonts };
    try {
        const { section, list } = page();
        fillLog(list, logHtml({ journal: GAME }, EN));
        assert.equal(list.scrollTop, list.scrollHeight - list.clientHeight, 'posée calée en bas');

        // Inter arrive : 34 px de plus sous la même boîte, et l'ancrage déplace `scrollTop` de 17 px seulement.
        const grown = list.scrollHeight + 34;
        Object.defineProperty(list, 'scrollHeight', { get: () => grown + (list.children.length - GAME.length) * LINE });
        list.scrollTop += 17;
        list.fire('scroll');
        if (gesture) {
            list.fire(gesture);
        }
        ready();
        await fonts.ready;
        await Promise.resolve();
        list.fire('scroll'); // le défilement que le navigateur rapporte après un `scrollTop` posé

        return { section, list, moved: list.scrollHeight - list.clientHeight - list.scrollTop };
    } finally {
        globalThis.document = before;
    }
}

test('la police arrive après la pose, sans geste : la liste est recalée en bas et l’épreuve la tient pour calée',
    async () => {
        const { section, list, moved } = await lateFont(null);
        assert.equal(moved, 0, 'recalée sur la ligne la plus récente');

        await appendLog(list, [line(13, 3, 'Player 1 draw')], EN);
        assert.equal(list.scrollTop, list.scrollHeight - list.clientHeight, 'une ligne neuve la garde en bas');
        assert.equal(section.querySelector('.op-log__jump').hidden, true, 'aucun « ↓ N nouveaux »');
    });

test('la police arrive après la pose, le joueur a fait défiler : la liste ne bouge pas', async () => {
    for (const gesture of ['wheel', 'keydown', 'pointerdown', 'touchstart']) {
        const { list, moved } = await lateFont(gesture);
        assert.equal(moved, 17, `${gesture} : laissée où l’ancrage l’a mise`);
        assert.equal(list.scrollTop, list.scrollHeight - list.clientHeight - 17);
    }
});

test('fusion des lignes tenues et servies : rien ne tombe du haut, un rang coupé garde ses lignes, un retour arrière',
    () => {
        const held = GAME.slice(0, 5);
        assert.deepEqual(holdJournal(held, GAME.slice(2)), GAME);
        const cut = [line(4, 0, 'a'), line(4, 0, 'b', 1), line(5, 1, 'c')];
        assert.deepEqual(holdJournal(cut, [line(4, 0, 'b'), line(5, 1, 'c'), line(6, 1, 'd')]).map((one) => one.text),
            ['a', 'b', 'c', 'd'], 'le rang 4 coupé par le serveur : la version tenue, plus longue');
        assert.deepEqual(holdJournal(GAME, GAME.slice(1, 3)), GAME.slice(0, 3), 'repris au rang 6 : la suite tombe');
        assert.deepEqual(holdJournal(GAME, []), [], 'repris à l’origine');
        assert.deepEqual(holdJournal([], GAME.slice(4)), GAME.slice(4), 'une page ouverte : ce que le serveur sert');
        const many = Array.from({ length: LOG_KEEP + 3 }, (_, i) => line(i + 1, 1, `l${i}`));
        assert.equal(holdJournal([], many).length, LOG_KEEP, 'le plafond de l’épreuve');
    });

test('Espace bascule les mains, sauf dans un champ ou sur un bouton', () => {
    assert.equal(togglesHands({ code: 'Space', target: { tagName: 'DIV' } }), true);
    assert.equal(togglesHands({ code: 'Space', target: { tagName: 'OL' } }), true);
    assert.equal(togglesHands({ code: 'Space', target: { tagName: 'BUTTON' } }), false);
    assert.equal(togglesHands({ code: 'Space', target: { tagName: 'INPUT' } }), false);
    assert.equal(togglesHands({ code: 'Enter', target: { tagName: 'DIV' } }), false);
    assert.equal(nextHands('shown'), 'hidden');
    assert.equal(nextHands('hidden'), 'shown');
});
