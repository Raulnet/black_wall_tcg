/*
 * L'overtime (cyberpunk E9/5.15) : `board-overtime.js` et l'état allumé de la barre du tour (`board-turn.js`), éprouvés
 * sans navigateur sur les projections que `/state` sert aux points `overtime-begins`, `overtime-steal` et
 * `overtime-won` de `cyberpunk-overtime` (`fixtures/cyberpunk-projections.json`), et sur le pas que `/advance` sert
 * depuis `overtime-begins` (relevé le 2026-12-13, compte `player`, siège 0).
 *
 * On éprouve que seul le pas `begin_overtime` nomme le geste de la bannière, que le pas qui ouvre l'overtime ET le
 * gagne reste à la fin (5.14), que l'état allumé est `state.overtime` servi et rien d'autre, et que le compte des Gigs
 * redit sous la bannière est celui que le pas révèle, lu du côté du siège qui regarde.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';
import { inOvertime, overtimeGestureOf, overtimeGigsOf, stealWonGestureOf } from '../../../public/js/session-cyberpunk/board-overtime.js';
import { turnbarHtml } from '../../../public/js/session-cyberpunk/board-turn.js';
import { endGestureOf } from '../../../public/js/session-cyberpunk/board-end.js';
import { turnGestureOf } from '../../../public/js/session-cyberpunk/board-roll-in.js';
import { endTurnGestureOf } from '../../../public/js/session-cyberpunk/board-pass.js';

const FIXTURE = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-projections.json', import.meta.url), 'utf8'));
const point = (name, viewer) => {
    const entry = structuredClone(FIXTURE.points[name]);
    if (viewer !== undefined) {
        entry.projection.viewer = viewer;
    }

    return readBoard({ sequence: entry.sequence, projection: entry.projection });
};
const T = { 'turn.overtime': 'OVERTIME', 'turn.over_p1': 'PARTIE TERMINÉE · VOUS GAGNEZ' };

/** Le pas servi par `/advance` depuis `overtime-begins` : l'overtime s'ouvre à la fin du tour 14 (8.17, 1.11.1). */
const BEGIN = { kind: 'imposed', step: 'begin_overtime', rules: ['8.17', '1.11.1', '1.11.2'], seat: 1,
    revealed: { gigs: [6, 6] } };

test('overtimeGestureOf : seul le pas begin_overtime nomme la bannière, et aucun autre lecteur ne le prend', () => {
    assert.deepEqual(overtimeGestureOf(BEGIN), { name: 'overtime', seat: 1, step: BEGIN });
    assert.equal(overtimeGestureOf({ kind: 'imposed', step: 'begin_turn', seat: 0 }), null);
    assert.equal(overtimeGestureOf({ kind: 'answer', step: 'begin_overtime' }), null);
    assert.equal(overtimeGestureOf({ kind: 'origin' }), null);
    assert.equal(overtimeGestureOf(null), null);
    assert.equal(endGestureOf(BEGIN), null);
    assert.equal(turnGestureOf(BEGIN), null);
    assert.equal(endTurnGestureOf(BEGIN), null);
});

test('overtimeGestureOf : le pas qui ouvre l\'overtime ET le gagne (sept Gigs déjà là) est le geste de la fin', () => {
    const won = { ...BEGIN, revealed: { gigs: [7, 5] }, ended: { winner: 0, cause: 'overtime' } };
    // `board.js` lit la fin avant l'overtime : la bannière de fin, qui reste, est celle qui se joue.
    assert.equal(endGestureOf(won)?.name, 'end');
});

/** Le pas servi par `/advance` après le vol du d4 à `overtime-steal` : le septième Gig gagne sur le champ (1.11). */
const WON = { kind: 'imposed', step: 'steal', rules: ['11.5.1.6', '9.20.2', '9.24', '1.11', '1.13'], seat: 0,
    revealed: { stolen: [{ die: 's1-d4', owner: 1, value: 2 }] }, ended: { winner: 0, cause: 'overtime' },
    skipped: [], pending: [] };

test('stealWonGestureOf : le Steal qui écrit la fin joue le vol servi puis la fin ; un vol ordinaire, non', () => {
    assert.deepEqual(stealWonGestureOf(WON), { name: 'stealWon', seat: 0, count: false, step: WON,
        stolen: [{ die: 's1-d4', owner: 1, value: 2 }] });
    const plainSteal = { ...WON };
    delete plainSteal.ended;
    assert.equal(stealWonGestureOf(plainSteal), null);
    assert.equal(stealWonGestureOf(BEGIN), null);
    assert.equal(stealWonGestureOf({ kind: 'imposed', step: 'check_seven_gigs', ended: { winner: 0 } }), null);
});

test('inOvertime : state.overtime servi, et lui seul', () => {
    assert.equal(inOvertime(point('cyberpunk-overtime/overtime-begins')), false);
    assert.equal(inOvertime(point('cyberpunk-overtime/overtime-steal')), true);
    assert.equal(inOvertime(point('cyberpunk-overtime/overtime-won')), true);
    assert.equal(inOvertime(point('cyberpunk-turn/main-phase')), false);
    assert.equal(inOvertime({ overtime: 'true' }), false);
    assert.equal(inOvertime(null), false);
});

test('turnbarHtml : l\'état OVERTIME allumé en overtime, fin comprise, absent avant', () => {
    assert.doesNotMatch(turnbarHtml(point('cyberpunk-overtime/overtime-begins'), T), /data-overtime/);
    const steal = turnbarHtml(point('cyberpunk-overtime/overtime-steal'), T);
    assert.match(steal, /<span class="cp-turnbar__state cp-turnbar__overtime is-lit" data-overtime>OVERTIME<\/span>/);
    const won = turnbarHtml(point('cyberpunk-overtime/overtime-won'), T);
    assert.match(won, /PARTIE TERMINÉE · VOUS GAGNEZ/);
    assert.match(won, /data-overtime>OVERTIME/);
});

test('overtimeGigsOf : le compte révélé, du côté du siège qui regarde ; null s\'il n\'est pas servi', () => {
    const model = point('cyberpunk-overtime/overtime-begins');
    const uneven = { ...BEGIN, revealed: { gigs: [6, 5] } };
    assert.deepEqual(overtimeGigsOf(model, BEGIN), { p1: 6, p2: 6 });
    assert.deepEqual(overtimeGigsOf(model, uneven), { p1: 6, p2: 5 });
    assert.deepEqual(overtimeGigsOf(point('cyberpunk-overtime/overtime-begins', 1), uneven), { p1: 5, p2: 6 });
    assert.equal(overtimeGigsOf(model, { ...BEGIN, revealed: {} }), null);
    assert.equal(overtimeGigsOf(model, { ...BEGIN, revealed: { gigs: 6 } }), null);
});
