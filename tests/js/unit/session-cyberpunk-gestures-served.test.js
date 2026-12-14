/*
 * Ce que la 5.25.1 (cyberpunk E9) fait lire au plateau, éprouvé sans navigateur : la raison servie pour laquelle une
 * Unit ne peut pas attaquer, écrite au survol telle quelle (`bodies[].cannotAttackReason.text`, ADR 0830), et (depuis
 * la 5.24.2, ADR 0835) les lignes des pas imposés que la projection sert (`journalSteps`), rangées par leur rang entre
 * les lignes du journal. Les
 * projections sont celles des points des parties de fixture (`fixtures/cyberpunk-projections.json`), complétées à la
 * main des seules clefs que la 5.25.1 sert.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, seatAt } from '../../../public/js/session-cyberpunk/board-read.js';
import { fieldZoneHtml } from '../../../public/js/session-cyberpunk/board-field.js';
import { journalOf, logHtml, mergedLines, stepLinesOf } from '../../../public/js/session-cyberpunk/board-log.js';

const POINTS = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-projections.json', import.meta.url), 'utf8')).points;
const read = (point, change) => readBoard({ sequence: POINTS[point].sequence,
    projection: change(structuredClone(POINTS[point].projection)) });
const T = { 'menu.cannot_attack': 'ne peut pas attaquer · {rule}', 'log.turn': 'T{n}', 'log.turn_none': '—',
    'card.facedown': 'Carte face cachée' };
const CTX = { cards: {}, t: T, attack: null };

function barred(reasons) {
    return read('cyberpunk-turn/main-phase', (p) => {
        const seat = p.board.seats.find((one) => one.seat === 0);
        seat.bodies = seat.bodies.map((body, i) => ({ ...body, cannotAttack: reasons[i]?.[0] ?? null,
            ...(reasons[i]?.[1] === undefined ? {} : { cannotAttackReason: reasons[i][1] }) }));

        return p;
    });
}

test('la raison servie s\'écrit au survol telle quelle : « LAG », « ne peut pas attaquer · carte »', () => {
    const m = barred([
        ['2.6', { cause: 'prohibition', card: 'corpo-security', text: 'ne peut pas attaquer · Corpo Security' }],
        ['9.3.1.1', { cause: 'lag', card: null, text: 'LAG' }],
    ]);
    const html = fieldZoneHtml(seatAt(m, 'p1'), 'p1', CTX);
    assert.match(html,
        /title="ne peut pas attaquer · Corpo Security" data-cannot-attack="2\.6" data-cannot-attack-cause="prohibition"/);
    assert.match(html, /title="LAG" data-cannot-attack="9\.3\.1\.1" data-cannot-attack-cause="lag"/);
    assert.doesNotMatch(html, /· 2\.6|· 9\.3\.1\.1/, 'la règle n\'est plus le mot écrit');
});

test('sans raison servie, la règle comme avant ; sans `cannotAttack`, rien', () => {
    const html = fieldZoneHtml(seatAt(barred([['2.6', undefined]]), 'p1'), 'p1', CTX);
    assert.match(html, /title="ne peut pas attaquer · 2\.6" data-cannot-attack="2\.6">/);
    const none = fieldZoneHtml(seatAt(barred([]), 'p1'), 'p1', CTX);
    assert.doesNotMatch(none, /data-cannot-attack/);
});

const STEPS = [
    { sequence: 2, seat: null, name: null, turn: 0, step: 'shuffle_and_draw', text: 'Decks et Legends mélangés' },
    { sequence: 66, seat: 1, name: 'CPU', turn: 6, step: 'draw', text: 'Pioche 1' },
    { sequence: 67, seat: 1, turn: 6, step: 'draw', text: '' },
];

test('stepLinesOf : les lignes servies par la projection, recopiées, sans texte rien', () => {
    assert.deepEqual(stepLinesOf({ journalSteps: STEPS }), [
        { sequence: 2, seat: null, name: null, turn: 0, text: 'Decks et Legends mélangés', outcome: null,
            masked: false, imposed: true },
        { sequence: 66, seat: 1, name: 'CPU', turn: 6, text: 'Pioche 1', outcome: null, masked: false, imposed: true },
    ]);
    assert.deepEqual(stepLinesOf({}), []);
    assert.deepEqual(stepLinesOf(null), []);
    const step = { kind: 'imposed', step: 'draw', label: 'Pioche 1', drawn: [{ seat: 0, cards: ['s0-m12'] }] };
    assert.deepEqual(stepLinesOf({ sequence: 62, step }), [], 'le libellé du pas n\'écrit plus de ligne (5.25.1)');
});

test('readBoard sert `journalSteps` tel quel', () => {
    const m = read('cyberpunk-turn/main-phase', (p) => ({ ...p, journalSteps: STEPS.slice(0, 2) }));
    assert.deepEqual(m.journalSteps, STEPS.slice(0, 2));
});

test('mergedLines / logHtml : la pioche entre deux décisions, par son rang, avec le nom servi', () => {
    const journal = journalOf({ success: true, data: [
        { sequence: 61, seat: 0, name: 'Ana', text: 'Passe le tour', outcome: 'accepted', masked: false, turn: 5 },
        { sequence: 70, seat: 1, name: 'CPU', text: 'Vend X', outcome: 'accepted', masked: false, turn: 6 },
    ] });
    const lines = mergedLines(journal, stepLinesOf({ journalSteps: STEPS }));
    assert.deepEqual(lines.map((one) => one.sequence), [2, 61, 66, 70]);
    const html = logHtml(lines, { sequence: 80, bottom: 0 }, T);
    assert.match(html, /<li data-sequence="2" data-imposed><span>—<\/span><span><\/span><span>Decks et Legends/);
    assert.match(html,
        /<li data-sequence="66" data-imposed class="cp-log__newturn"><span>T6<\/span><span data-seat="p2" title="CPU">CPU<\/span>/);
    assert.doesNotMatch(logHtml(lines, { sequence: 65, bottom: 0 }, T), /Pioche/, 'pas avant son rang');
});
