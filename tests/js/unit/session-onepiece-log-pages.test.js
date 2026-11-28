/*
 * LE JOURNAL CHARGÉ AU DÉFILEMENT (one-piece E6/4.32, ADR 0426) : la fusion d'une page avec les lignes tenues, sans
 * doublon ni trou ; la ligne lue gardée à sa place ; une demande à la fois ; `before: null` qui arrête ; une page
 * `null` qui ne casse rien ; et la seule fonction qui sait l'adresse et la forme du curseur.
 *
 * Le « journal entier » est une partie fictive de 57 lignes ; le serveur y est simulé par la règle de la E5/4.34
 * (`state.md#journal-par-pages`) : les six dernières lignes et leur curseur `{sequence, skip}`, puis des pages de vingt
 * lignes au plus, chacune avec le curseur de la suivante.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { logHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { readBoard, readPage } from '../../../public/js/session-onepiece/board-read.js';
import { LOG_KEEP } from '../../../public/js/session-onepiece/board-log.js';
import {
    NO_LOG, fetchPage, holdLog, logPages, prependLog, sameCursor, withPage,
} from '../../../public/js/session-onepiece/board-log-pages.js';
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

/* ---------------------------------------------------------------------------------- la partie et son serveur */

/** Une partie : 30 rangs, des rangs à zéro, une ou trois lignes ; le tour change tous les quatre rangs. */
const WHOLE = (() => {
    const lines = [];
    for (let sequence = 1; sequence <= 30; sequence++) {
        const count = sequence % 5 === 0 ? 0 : (sequence % 3 === 0 ? 3 : 1);
        for (let i = 0; i < count; i++) {
            lines.push({ sequence, turn: Math.floor(sequence / 4), seat: 0, key: 'k', text: `r${sequence}.${i}` });
        }
    }

    return lines;
})();

/** Les lignes servies (forme de l'API), avec le curseur de ce qui les précède. */
function cursorOf(lines, upto) {
    if (upto === 0) {
        return null;
    }
    const first = lines[0];

    return { sequence: first.sequence, skip: lines.filter((one) => one.sequence === first.sequence).length };
}

/** `GET /state` : les six dernières lignes jusqu'au rang `rank`. */
function served(rank) {
    const upto = WHOLE.filter((line) => line.sequence <= rank);
    const journal = upto.slice(-6);

    return { projection: { journal, journalBefore: cursorOf(journal, upto.length - journal.length) } };
}

/** `?journalBefore=S&journalSkip=K` : les vingt lignes qui précèdent les `K` plus récentes du rang `S`. */
function pageFor(before) {
    const upto = WHOLE.filter((line) => line.sequence <= before.sequence);
    const end = upto.length - before.skip;
    if (end < 0 || before.skip < 0) {
        return null;
    }
    const lines = upto.slice(Math.max(0, end - 20), end);

    return { lines, before: cursorOf(lines, end - lines.length) };
}

const texts = (lines) => lines.map((one) => one.text);

/* ------------------------------------------------------------------------------- un DOM minimal, une liste */

const LINE = 20;

class Item {
    constructor(className, html) {
        this.classes = new Set(className ? className.split(' ') : []);
        this.html = html;
        this.classList = {
            add: (name) => this.classes.add(name),
            contains: (name) => this.classes.has(name),
        };
    }

    querySelector(selector) {
        const match = selector === '.op-log__turn' ? /<span class="op-log__turn">(.*?)<\/span>/.exec(this.html) : null;

        return match ? { textContent: match[1] } : null;
    }

    serialized() {
        return `<li${this.classes.size ? ` class="${[...this.classes].join(' ')}"` : ''}>${this.html}</li>`;
    }
}

function parse(html) {
    return [...html.matchAll(/<li(?: class="([^"]*)")?>(.*?)<\/li>/g)].map((m) => new Item(m[1] ?? '', m[2]));
}

class List {
    constructor() {
        this.children = [];
        this.top = 0;
        this.clientHeight = 3 * LINE;
        this.style = {};
        this.attributes = {};
        this.listeners = {};
    }

    get firstElementChild() { return this.children[0] ?? null; }
    get scrollHeight() { return this.children.length * LINE; }
    get scrollTop() { return this.top; }
    set scrollTop(value) { this.top = Math.max(0, Math.min(value, this.scrollHeight - this.clientHeight)); }
    set innerHTML(html) { this.children = parse(html); }
    insertAdjacentHTML(where, html) {
        assert.equal(where, 'afterbegin');
        this.children = [...parse(html), ...this.children];
    }
    append(html) { this.children.push(...parse(html)); }
    setAttribute(name, value) { this.attributes[name] = value; }
    addEventListener(kind, fn) { (this.listeners[kind] ??= []).push(fn); }
    fire(kind, event = {}) { (this.listeners[kind] ?? []).forEach((fn) => fn(event)); }
    serialized() { return this.children.map((one) => one.serialized()).join(''); }
    /** Le texte de la ligne en haut de la boîte : celle que le joueur lit. */
    reading() { return this.children[Math.floor(this.top / LINE)]?.html; }
}

/** Un plateau : la liste posée par le rendu direct au rang `rank`, et le journal tenu. */
function board(rank, fetch) {
    const list = new List();
    let log = holdLog(NO_LOG, readBoard(served(rank)).journal, readBoard(served(rank)).journalBefore);
    list.innerHTML = logHtml({ journal: log.lines }, EN);
    list.scrollTop = list.scrollHeight;
    const more = { hidden: true };
    const hint = { hidden: false };
    const calls = [];
    const load = logPages(list, {
        t: EN,
        get: () => log,
        set: (next) => { log = next; },
        fetch: (before) => { calls.push(before); return fetch(before); },
        marks: { more, hint },
    });

    return { list, load, more, hint, calls, log: () => log, render: (next) => {
        const model = readBoard(served(next));
        log = holdLog(log, model.journal, model.journalBefore);
        list.innerHTML = logHtml({ journal: log.lines }, EN);
    } };
}

/** Le serveur, réponse immédiate : la page lue comme `fetchPage` la lit. */
const server = (before) => Promise.resolve(readPage({ projection: { journalPage: pageFor(before) } }));

/** Une réponse que le test libère à la main. */
function deferred() {
    let release;
    const promise = new Promise((resolve) => { release = resolve; });

    return { promise, release };
}

/* --------------------------------------------------------------------------------------------------------- tests */

test('la lecture : le curseur recopié tel quel, une page lue comme le journal, une page absente ou nulle', () => {
    const model = readBoard(served(30));
    assert.deepEqual(model.journalBefore, { sequence: 26, skip: 1 });
    assert.equal(readBoard(served(2)).journalBefore, null, 'six lignes qui remontent à l’origine');
    assert.equal(readBoard({ projection: { journal: [] } }).journalBefore, null);

    const page = readPage({ projection: { journalPage: pageFor(model.journalBefore) } });
    assert.equal(page.lines.length, 20);
    assert.deepEqual(Object.keys(page.lines[0]), ['id', 'sequence', 'turn', 'seat', 'key', 'text', 'params']);
    assert.equal(readPage({ projection: {} }), null, 'sans `journalBefore`, aucune clef');
    assert.equal(readPage({ projection: { journalPage: null } }), null, 'un curseur faux');
});

test('remonter toute la partie depuis six lignes : ni doublon ni trou, la plus récente en dernier', () => {
    let log = holdLog(NO_LOG, readBoard(served(30)).journal, readBoard(served(30)).journalBefore);
    assert.equal(log.lines.length, 6);
    let pages = 0;
    while (log.before !== null) {
        log = withPage(log, readPage({ projection: { journalPage: pageFor(log.before) } }));
        pages++;
    }
    assert.deepEqual(texts(log.lines), texts(WHOLE));
    assert.equal(pages, Math.ceil((WHOLE.length - 6) / 20));
});

test('la pose d’un rang garde le curseur de la plus ancienne ligne tenue ; une page ouverte prend celui servi',
    () => {
        const open = holdLog(NO_LOG, readBoard(served(20)).journal, readBoard(served(20)).journalBefore);
        assert.deepEqual(open.before, readBoard(served(20)).journalBefore);
        const climbed = withPage(open, readPage({ projection: { journalPage: pageFor(open.before) } }));

        // Le plateau en direct pose chaque rang (le lecteur de pas) : du rang 21 au rang 30.
        let later = climbed;
        for (let rank = 21; rank <= 30; rank++) {
            later = holdLog(later, readBoard(served(rank)).journal, readBoard(served(rank)).journalBefore);
        }
        assert.deepEqual(later.before, climbed.before, 'le curseur tenu, pas celui des six nouvelles lignes');
        assert.deepEqual(texts(later.lines), texts(WHOLE).slice(-later.lines.length), 'ni doublon ni trou');
        assert.ok(sameCursor(later.before, structuredClone(climbed.before)), 'le même curseur s’écrit pareil');

        const same = holdLog(open, readBoard(served(20)).journal, { ...readBoard(served(20)).journalBefore });
        assert.ok(sameCursor(same.before, open.before), 'rien de nouveau : le même curseur');
        assert.deepEqual(holdLog(climbed, [], null), NO_LOG, 'repris à l’origine : rien de tenu, rien à demander');
    });

test('le plafond de l’épreuve : une page ne fait tomber aucune ligne tenue ; une pose qui coupe le haut l’arrête',
    () => {
        const many = Array.from({ length: LOG_KEEP - 5 }, (_, i) => ({ id: `${i + 100}:0`, sequence: i + 100,
            turn: 9, seat: 0, key: 'k', text: `n${i}` }));
        const log = { lines: many, before: { sequence: 100, skip: 1 } };
        const page = { lines: WHOLE.slice(0, 20), before: { sequence: 1, skip: 1 } };
        const next = withPage(log, page);
        assert.equal(next.lines.length, LOG_KEEP);
        assert.deepEqual(next.lines.slice(5), many, 'toutes les lignes tenues');
        assert.equal(next.before, null, 'le haut s’arrête au plafond');

        const fresh = [{ id: '999:0', sequence: 999, turn: 9, seat: 0, key: 'k', text: 'neuve' }];
        const full = holdLog(next, [...many.slice(-5), ...fresh], { sequence: many.at(-5).sequence, skip: 1 });
        assert.equal(full.lines.length, LOG_KEEP);
        assert.equal(full.lines.at(-1).text, 'neuve');
        assert.equal(full.before, null);
    });

test('poser une page au-dessus : le balisage du rendu direct, traits de tour compris, la ligne lue à sa place', () => {
    const { list, log } = board(30, server);
    list.scrollTop = 0;
    const reading = list.reading();
    const page = readPage({ projection: { journalPage: pageFor(log().before) } });
    prependLog(list, page.lines, EN);

    assert.equal(list.serialized(), logHtml({ journal: [...page.lines, ...log().lines] }, EN));
    assert.equal(list.reading(), reading, 'la ligne lue n’a pas bougé');
    assert.equal(list.scrollTop, page.lines.length * LINE);
});

test('une demande à la fois ; le repère pendant la demande ; une ligne arrivée en bas ne décale rien', async () => {
    const answer = deferred();
    const { list, load, more, hint, calls, log } = board(30, () => answer.promise);
    list.scrollTop = 0;
    const reading = list.reading();

    list.fire('scroll');
    list.fire('wheel', { deltaY: -40 });
    list.fire('keydown', { key: 'Home' });
    await load();
    assert.equal(calls.length, 1, 'une seule demande en vol');
    assert.equal(more.hidden, false);
    assert.equal(hint.hidden, true);
    assert.equal(list.attributes['aria-busy'], 'true');

    // Une ligne neuve écrite en bas pendant la demande (le lecteur de pas) : la liste n'a pas bougé.
    list.append('<li class="op-log__newturn"><span class="op-log__turn">T9</span>neuve</li>');
    answer.release(readPage({ projection: { journalPage: pageFor(calls[0]) } }));
    await new Promise((resolve) => setImmediate(resolve));

    assert.equal(list.reading(), reading, 'la ligne lue est restée à sa place');
    assert.equal(list.children.at(-1).html.endsWith('neuve'), true);
    assert.equal(more.hidden, true);
    assert.equal(hint.hidden, false);
    assert.equal(list.attributes['aria-busy'], 'false');
    assert.equal(log().lines.length, 26);
});

test('ce qui ne déclenche rien : loin du haut, une molette qui descend, une touche qui descend', async () => {
    const { list, calls } = board(30, server);
    list.scrollTop = 40;
    list.fire('scroll');
    list.fire('wheel', { deltaY: -40 });
    list.scrollTop = 0;
    list.fire('wheel', { deltaY: 40 });
    list.fire('keydown', { key: 'ArrowDown' });
    assert.equal(calls.length, 0);
});

test('`before: null` arrête tout ; une page `null` ne casse rien et arrête ; une erreur garde le curseur', async () => {
    const whole = board(2, server);
    whole.list.scrollTop = 0;
    await whole.load();
    assert.equal(whole.calls.length, 0, 'six lignes qui remontent à l’origine : rien à demander');

    const refused = board(30, () => Promise.resolve(null));
    const before = refused.list.serialized();
    await refused.load();
    await refused.load();
    assert.equal(refused.calls.length, 1, 'une page nulle : plus rien n’est demandé');
    assert.equal(refused.list.serialized(), before, 'rien de posé');
    assert.equal(refused.log().before, null);
    assert.equal(refused.more.hidden, true);

    const failing = board(30, () => Promise.reject(new Error('500')));
    await failing.load();
    assert.deepEqual(failing.log().before, { sequence: 26, skip: 1 }, 'gardé : la remontée suivante redemande');
    assert.equal(failing.more.hidden, true);
});

test('une page arrivée après une pose qui a changé le curseur (un retour à l’origine) est laissée', async () => {
    const answer = deferred();
    const { load, render, log, calls } = board(30, () => answer.promise);
    const loading = load();
    render(0);
    answer.release(readPage({ projection: { journalPage: pageFor(calls[0]) } }));
    await loading;
    assert.deepEqual(log(), NO_LOG);
});

test('remonter toute la partie par les écouteurs, après douze rangs posés : le journal entier', async () => {
    const { list, load, render, log } = board(18, server);
    for (let rank = 19; rank <= 30; rank++) {
        render(rank);
    }
    let guard = 0;
    while (log().before !== null && guard++ < 10) {
        list.scrollTop = 0;
        await load();
    }
    assert.deepEqual(texts(log().lines), texts(WHOLE));
    assert.equal(list.serialized(), logHtml({ journal: log().lines }, EN), 'la liste égale le rendu direct');
});

test('la seule fonction qui sait l’adresse : `?journalBefore=S&journalSkip=K`, la page lue, un refus qui lève',
    async () => {
        const asked = [];
        const original = globalThis.fetch;
        globalThis.fetch = async (url) => {
            asked.push(String(url));

            return { ok: true, status: 200, json: async () => ({ success: true,
                data: { projection: { journalPage: pageFor({ sequence: 28, skip: 1 }) } } }) };
        };
        try {
            const page = await fetchPage('/api/sessions/7/state', { sequence: 28, skip: 1 });
            assert.deepEqual(asked, ['http://localhost/api/sessions/7/state?journalBefore=28&journalSkip=1']);
            assert.equal(page.lines.length, 20);

            globalThis.fetch = async () => ({ ok: true, json: async () => ({ success: true,
                data: { projection: { journalPage: null } } }) });
            assert.equal(await fetchPage('/api/sessions/7/state', { sequence: 99, skip: 0 }), null);

            globalThis.fetch = async () => ({ ok: false, status: 401, json: async () => ({ success: false,
                error: { code: 'UNAUTHENTICATED', message: 'no' } }) });
            await assert.rejects(fetchPage('/api/sessions/7/state', { sequence: 1, skip: 0 }), /no/);
        } finally {
            globalThis.fetch = original;
        }
    });
