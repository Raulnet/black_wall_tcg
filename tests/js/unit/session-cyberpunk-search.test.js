/*
 * Le siège qui cherche (cyberpunk E15/4.2) : `board-search.js` et ses deux portes, éprouvés sans navigateur — quand la page
 * dit que l'adversaire cherche, ce qu'une ligne du journal montre d'une recherche servie, et ce qu'elle dit d'une
 * recherche dont l'offre est tue.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { searchHtml, searchingHtml, searchingOf } from '../../../public/js/session-cyberpunk/board-search.js';
import { journalOf, logHtml } from '../../../public/js/session-cyberpunk/board-log.js';
import { stepReader } from '../../../public/js/session-cyberpunk/board-advance.js';

const T = { 'log.turn': 'T{n}', 'search.open': 'Recherche', 'search.budget': '{n} tirages', 'search.played': 'jouée',
    'search.hidden': 'Rien à lire', 'search.zero': 'zéro expliqué', 'ask.searching': 'Il <cherche>' };
const OFFERS = [
    { text: 'Joue <Floor It>', playouts: 1200, wins: 700, draws: 1, losses: 499, played: true },
    { text: 'Passe le tour', playouts: 34, wins: 10, draws: 0, losses: 24, played: false },
];
const line = (search) => ({ sequence: 9, seat: 1, name: 'CPU', turn: 2, outcome: 'accepted', text: 'Passe le tour',
    ...(search ? { search } : {}) });

test('searchingOf : une demande posée à un siège qui cherche, jamais au joueur, ni à un autre CPU, ni partie finie', () => {
    const model = { viewer: 0, awaiting: { seat: 1 }, result: null };
    assert.equal(searchingOf(model, [1]), true);
    assert.equal(searchingOf(model, []), false);
    assert.equal(searchingOf({ ...model, awaiting: { seat: 0 } }, [0, 1]), false);
    assert.equal(searchingOf({ ...model, awaiting: null }, [1]), false);
    assert.equal(searchingOf({ ...model, result: { winner: 0 } }, [1]), false);
    assert.equal(searchingOf(null, [1]), false);
    assert.match(searchingHtml(T), /role="status"[^>]*>Il &lt;cherche&gt;</);
});

test('searchHtml : une rangée par action offerte, dans l’ordre servi, les comptes recopiés, aucun taux', () => {
    const html = searchHtml({ playouts: 1234, offers: OFFERS }, T);
    const rows = html.split('<tbody>')[1].split('</tr>');
    const cells = (row) => [...row.matchAll(/<td>(.*?)<\/td>/g)].map((one) => one[1].replace(/\s/g, ' '));
    assert.match(rows[0], /aria-current="true".*Joue &lt;Floor It&gt; <b data-search-played>jouée</);
    assert.deepEqual(cells(rows[0]), ['1 200', '700', '1', '499']);
    assert.doesNotMatch(rows[1], /jouée|aria-current/);
    assert.deepEqual(cells(rows[1]), ['34', '10', '0', '24']);
    assert.doesNotMatch(html, /%|style=|data-search-zero|data-search-hidden/);
});

test('searchHtml : un zéro servi s’écrit et s’explique ; une offre tue dit rien à lire, sans aucun compte', () => {
    const zero = searchHtml({ playouts: 34, offers: [OFFERS[1], { ...OFFERS[1], playouts: 0, wins: 0, losses: 0 }] }, T);
    assert.match(zero, /<td>0<\/td><td>0<\/td><td>0<\/td><td>0<\/td>/);
    assert.match(zero, /data-search-zero>zéro expliqué/);
    const hidden = searchHtml({ playouts: 1000, offers: null }, T);
    assert.match(hidden, /data-search-hidden>Rien à lire/);
    assert.doesNotMatch(hidden, /<table|<td|>0</);
    assert.equal(searchHtml(undefined, T), '');
});

test('le journal : la recherche servie est pliée au bout de sa ligne, les autres lignes ne bougent pas', () => {
    const html = (one) => logHtml(journalOf({ success: true, data: [one] }), { sequence: 9, bottom: 0 }, T);
    assert.match(html(line({ playouts: 34, offers: OFFERS })), /<span>Passe le tour<\/span><details class="cp-log__search">/);
    assert.doesNotMatch(html(line(null)), /details/);
});

test('stepReader : `asking` s’ouvre à la demande d’un pas et se referme avant la peinture, panne comprise', async () => {
    const log = [];
    const model = { viewer: 0, sequence: 4, awaiting: { seat: 1 }, result: null };
    const read = (fetchImpl) => stepReader({ url: '/advance', show: async () => { log.push('peint'); }, fetchImpl,
        asking: (asked) => { log.push(`demande ${asked.sequence}`); return () => log.push('répondu'); } }).run(model);
    const projection = { viewer: 0, sequence: 5, awaiting: { seat: 0 }, state: { seats: [] } };
    await read(async () => ({ status: 200, json: async () => ({ success: true, data: { step: {}, projection } }) }));
    assert.deepEqual(log.splice(0), ['demande 4', 'répondu', 'peint']);
    const issue = await read(async () => { throw new Error('coupé'); });
    assert.equal(issue.unreached, true);
    assert.deepEqual(log, ['demande 4', 'répondu']);
});
