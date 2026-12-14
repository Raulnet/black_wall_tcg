/*
 * Ce que la 5.25.1 (cyberpunk E9) fait lire au plateau, éprouvé sans navigateur : la raison servie pour laquelle une
 * Unit ne peut pas attaquer, écrite au survol telle quelle (`bodies[].cannotAttackReason.text`, ADR 0830), et la ligne
 * de pioche qu'un pas imposé sert (`step.label`, ADR 0823), rangée par son rang entre les lignes du journal. Les
 * projections sont celles des points des parties de fixture (`fixtures/cyberpunk-projections.json`), complétées à la
 * main des seules clefs que la 5.25.1 sert.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, seatAt } from '../../../public/js/session-cyberpunk/board-read.js';
import { fieldZoneHtml } from '../../../public/js/session-cyberpunk/board-field.js';
import { imposedLineOf, journalOf, logHtml, mergedLines } from '../../../public/js/session-cyberpunk/board-log.js';

const POINTS = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-projections.json', import.meta.url), 'utf8')).points;
const read = (point, change) => readBoard({ sequence: POINTS[point].sequence,
    projection: change(structuredClone(POINTS[point].projection)) });
const T = { 'menu.cannot_attack': 'ne peut pas attaquer · {rule}', 'log.turn': 'T{n}', 'log.turn_none': '—', 'log.p1': 'Vous',
    'log.p2': 'Adv.', 'card.facedown': 'Carte face cachée' };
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

const DRAW = { kind: 'imposed', step: 'draw', seat: 0, drawn: [{ seat: 0, cards: ['s0-m12'] }], label: 'Pioche 1' };

test('imposedLineOf : la ligne d\'un pas qui pioche et sert son libellé, au rang du pas', () => {
    assert.deepEqual(imposedLineOf({ sequence: 62, turn: 6, step: DRAW }), { sequence: 62, seat: 0, turn: 6,
        text: 'Pioche 1', outcome: null, masked: false, imposed: true });
    const both = { ...DRAW, step: 'shuffle_and_draw', drawn: [{ seat: 0, cards: [] }, { seat: 1, cards: [] }],
        label: 'Pioche 6' };
    assert.equal(imposedLineOf({ sequence: 3, turn: 0, step: both }).seat, null, 'les deux sièges piochent');
    assert.equal(imposedLineOf({ sequence: 62, turn: 6, step: { ...DRAW, label: null } }), null, 'rien de servi');
    assert.equal(imposedLineOf({ sequence: 62, turn: 6, step: { ...DRAW, step: 'ready', label: 'x' } }), null);
    assert.equal(imposedLineOf({ sequence: 62, turn: 6, step: { ...DRAW, kind: 'answer' } }), null);
    assert.equal(imposedLineOf({ sequence: 2, turn: 0, step: { kind: 'imposed', step: 'roll_for_chooser',
        label: 'Égalité · on relance' } }), null, 'l\'égalité reste à la Demande');
});

test('mergedLines / logHtml : la pioche entre deux décisions, par son rang, du côté du siège qui pioche', () => {
    const journal = journalOf({ success: true, data: [
        { sequence: 61, seat: 0, text: 'Passe le tour', outcome: 'accepted', masked: false, turn: 5 },
        { sequence: 70, seat: 1, text: 'Vend X', outcome: 'accepted', masked: false, turn: 6 },
    ] });
    const draw = imposedLineOf({ sequence: 66, turn: 6, step: { ...DRAW, seat: 1, drawn: [{ seat: 1,
        cards: ['s1-hand-04'] }] } });
    const lines = mergedLines(journal, [draw]);
    assert.deepEqual(lines.map((one) => one.sequence), [61, 66, 70]);
    const html = logHtml(lines, { sequence: 80, bottom: 0 }, T);
    assert.match(html,
        /<li data-sequence="66" data-imposed class="cp-log__newturn"><span>T6<\/span><span data-seat="p2">Adv\.<\/span>/);
    assert.match(html, /<span>Pioche 1<\/span>/);
    assert.doesNotMatch(html, /s1-hand-04/, 'la carte piochée n\'est jamais écrite');
    assert.doesNotMatch(logHtml(lines, { sequence: 65, bottom: 0 }, T), /Pioche/, 'pas avant son rang');
});
