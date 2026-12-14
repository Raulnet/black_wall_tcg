/*
 * Le journal qui défile (cyberpunk E9/5.24.1, ADR 0832) : `board-log-panel.js`, éprouvé sans navigateur sur une liste
 * factice dont chaque ligne mesure 20 px dans une boîte de 60 px.
 *
 * On éprouve les spécifications du journal de One Piece réécrites ici : calée en bas, la liste y reste à chaque ligne
 * neuve ; remontée, elle ne bouge pas et le bouton compte les lignes neuves dans la langue du catalogue ; le bouton et
 * `Fin` ramènent en bas, `Début` mène en haut ; une ligne ajoutée est insérée et animée, une liste changée autrement
 * est reposée sans toucher au défilement ; le fondu du haut suit les lignes au-dessus.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { addedHtml, jumpText, logPanel } from '../../../public/js/session-cyberpunk/board-log-panel.js';

const T = { 'log.jump_one': '↓ {n} nouveau', 'log.jump_other': '↓ {n} nouveaux' };
const ROW = 20;
const BOX = 60;

function classes() {
    const set = new Set();

    return { add: (c) => set.add(c), remove: (c) => set.delete(c), contains: (c) => set.has(c),
        toggle: (c, on) => (on ? set.add(c) : set.delete(c)) };
}

/** Une liste factice : ses `<li>` comptés dans le balisage, son défilement borné, ses écouteurs appelables. */
function fakeList() {
    const listeners = {};
    const list = {
        children: [], style: {}, classList: classes(), top: 0, clientHeight: BOX, focused: false,
        get scrollTop() { return this.top; },
        set scrollTop(value) { this.top = Math.max(0, Math.min(value, this.scrollHeight - BOX)); },
        get scrollHeight() { return Math.max(BOX, this.children.length * ROW); },
        set innerHTML(html) { this.children = rows(html); },
        insertAdjacentHTML(where, html) { this.children.push(...rows(html)); },
        addEventListener(kind, fn) { (listeners[kind] ??= []).push(fn); },
        removeEventListener() {},
        focus() { this.focused = true; },
        fire(kind, event = {}) { (listeners[kind] ?? []).forEach((fn) => fn(event)); },
    };

    return list;
}

function rows(html) {
    return html.split('</li>').filter(Boolean).map((html) => ({ html, classList: classes() }));
}

function fakeJump() {
    const listeners = [];

    return { hidden: true, textContent: '', addEventListener: (kind, fn) => listeners.push(fn),
        click: () => listeners.forEach((fn) => fn()) };
}

const li = (n) => Array.from({ length: n }, (_, i) => `<li data-sequence="${i + 1}"><span>l${i + 1}</span></li>`)
    .join('');

test('addedHtml / jumpText : le prolongement du balisage tenu, le libellé du catalogue', () => {
    assert.equal(addedHtml(li(2), li(3)), '<li data-sequence="3"><span>l3</span></li>');
    assert.equal(addedHtml('', li(3)), null, 'rien de tenu : une pose entière');
    assert.equal(addedHtml(li(3), li(2)), null, 'une ligne retirée : une pose entière');
    assert.equal(jumpText(1, T), '↓ 1 nouveau');
    assert.equal(jumpText(3, T), '↓ 3 nouveaux');
});

test('calée en bas, la liste y reste à chaque ligne neuve, insérée et animée', () => {
    const list = fakeList();
    const jump = fakeJump();
    const panel = logPanel(list, { t: T, jump });
    panel.paint(li(5));
    assert.equal(list.scrollTop, 5 * ROW - BOX);
    const first = list.children[0];
    panel.paint(li(7));
    assert.equal(list.children[0], first, 'les lignes d’avant ne sont pas réécrites');
    assert.equal(list.scrollTop, 7 * ROW - BOX);
    assert.deepEqual(list.children.map((row) => row.classList.contains('cp-log__new')),
        [false, false, false, false, false, true, true]);
    assert.equal(jump.hidden, true);
    assert.ok(list.classList.contains('is-scrolled'), 'des lignes au-dessus : le fondu du haut');
});

test('remontée, la liste ne bouge pas, le bouton compte ; un clic ou Fin ramène en bas, Début mène en haut', () => {
    const list = fakeList();
    const jump = fakeJump();
    const panel = logPanel(list, { t: T, jump });
    panel.paint(li(10));
    list.scrollTop = 40;
    list.fire('scroll');
    panel.paint(li(11));
    assert.equal(list.scrollTop, 40);
    assert.equal(jump.hidden, false);
    assert.equal(jump.textContent, '↓ 1 nouveau');
    panel.paint(li(13));
    assert.equal(jump.textContent, '↓ 3 nouveaux');
    assert.deepEqual(panel.state(), { stuck: false, unread: 3 });
    jump.click();
    assert.equal(list.scrollTop, 13 * ROW - BOX);
    assert.equal(jump.hidden, true);
    assert.ok(list.focused, 'le clic rend le focus à la liste');
    let prevented = 0;
    list.fire('keydown', { key: 'Home', preventDefault: () => { prevented += 1; } });
    assert.equal(list.scrollTop, 0);
    list.fire('scroll');
    assert.equal(list.classList.contains('is-scrolled'), false, 'en haut : aucun fondu');
    list.fire('keydown', { key: 'End', preventDefault: () => { prevented += 1; } });
    assert.equal(list.scrollTop, 13 * ROW - BOX);
    assert.equal(prevented, 2);
});

test('une liste changée autrement est reposée sans toucher au défilement ; inchangée, elle n’est pas reposée', () => {
    const list = fakeList();
    const panel = logPanel(list, { t: T });
    panel.paint(li(10));
    list.scrollTop = 20;
    list.fire('scroll');
    const before = list.children;
    panel.paint(li(10));
    assert.equal(list.children, before, 'inchangée : rien n’est reposé');
    panel.paint(li(8));
    assert.equal(list.children.length, 8);
    assert.equal(list.scrollTop, 20, 'remontée, elle reste où elle était');
    assert.equal(list.children.some((row) => row.classList.contains('cp-log__new')), false, 'rien n’entre');
    assert.deepEqual(logPanel(null, { t: T }).paint(li(1)), undefined, 'aucune liste : rien');
});

test('la police arrive après la pose : recalée en bas sans geste, laissée où elle est après un geste', async () => {
    let arrive;
    globalThis.document = { fonts: { ready: new Promise((resolve) => { arrive = resolve; }) } };
    try {
        const list = fakeList();
        const panel = logPanel(list, { t: T });
        panel.paint(li(6));
        list.children.push(...rows(li(2)));
        list.scrollTop = 40;
        arrive();
        await globalThis.document.fonts.ready;
        await new Promise((resolve) => setImmediate(resolve));
        assert.equal(list.scrollTop, 8 * ROW - BOX);

        let late;
        globalThis.document = { fonts: { ready: new Promise((resolve) => { late = resolve; }) } };
        const moved = fakeList();
        logPanel(moved, { t: T }).paint(li(6));
        moved.fire('wheel');
        moved.children.push(...rows(li(2)));
        moved.scrollTop = 40;
        late();
        await new Promise((resolve) => setImmediate(resolve));
        assert.equal(moved.scrollTop, 40);
    } finally {
        delete globalThis.document;
    }
});
