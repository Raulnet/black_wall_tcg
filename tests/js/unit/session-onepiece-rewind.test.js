/*
 * Reprendre la partie, à l'écran (one-piece E6/4.27) : les points de reprise lus depuis ce que le serveur sert
 * (`GET /rollback` pour les rangs, `GET /state?sequence=N` pour le siège dont c'est le tour), dessinés du plus récent au
 * plus ancien dans les deux langues, et le rang envoyé — celui du point choisi. Le DOM n'est pas ici
 * (`board-rewind-gesture.js`) : l'e2e `session-onepiece-rewind.spec.js` le tient.
 */

import test, { describe } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { activeSeatOf, checkedPoint, readTargets, rewindPoints, rewindRequest } from
    '../../../public/js/session-onepiece/board-rewind.js';
import { opensRewind, pointHtml } from '../../../public/js/session-onepiece/board-rewind-gesture.js';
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

/** La réponse de `GET /rollback` relevée au tour 3 de la graine 3 (fiche 4.27, le relevé). */
const SERVED = {
    success: true,
    data: { targets: [
        { sequence: 0, turn: 0, setup: true, current: false },
        { sequence: 6, turn: 1, setup: false, current: false },
        { sequence: 9, turn: 2, setup: false, current: false },
        { sequence: 13, turn: 3, setup: false, current: true },
    ] },
    meta: { latestSequence: 15 },
};
const SEATS = new Map([[6, 0], [9, 1], [13, 0]]);

describe('les points de reprise servis', () => {
    test('recopiés tels quels, avec le rang depuis lequel le retour part', () => {
        const { points, latest } = readTargets(SERVED);
        assert.equal(latest, 15);
        assert.deepEqual(points.map((one) => one.sequence), [0, 6, 9, 13]);
        assert.deepEqual(points[0], { sequence: 0, turn: 0, setup: true, current: false });
    });

    test('rien de servi, rien d’inventé', () => {
        assert.deepEqual(readTargets({ success: false }), { points: [], latest: null });
        assert.deepEqual(readTargets({ data: { targets: [{ sequence: 'x', turn: 1 }] } }).points, []);
    });

    test('du plus récent au plus ancien, le tour courant marqué, « Avant le mulligan » en bas', () => {
        const drawn = rewindPoints(readTargets(SERVED).points, SEATS, 0, FR);
        assert.deepEqual(drawn.map((one) => [one.rank, one.what, one.note]), [
            ['#13', 'Tour 3 · début (vous)', 'tour courant'],
            ['#9', 'Tour 2 · début (adversaire)', ''],
            ['#6', 'Tour 1 · début (vous)', ''],
            ['#0', 'Avant le mulligan', 'mise en place'],
        ]);
        assert.deepEqual(drawn.map((one) => one.confirm), ['Reprendre au tour 3', 'Reprendre au tour 2',
            'Reprendre au tour 1', 'Reprendre avant le mulligan']);
    });

    test('en anglais, et vu du siège 1 : « you » et « opponent » s’échangent', () => {
        const drawn = rewindPoints(readTargets(SERVED).points, SEATS, 1, EN);
        assert.deepEqual(drawn.slice(0, 2).map((one) => one.what),
            ['Turn 3 · start (opponent)', 'Turn 2 · start (you)']);
        assert.equal(drawn[0].note, 'current turn');
        assert.equal(drawn[3].what, 'Before the mulligan');
        assert.equal(drawn[1].confirm, 'Resume at turn 2');
    });

    test('un siège que l’état ne nomme pas : la ligne ne nomme personne', () => {
        const drawn = rewindPoints([{ sequence: 9, turn: 2, setup: false, current: false }], new Map(), 0, EN);
        assert.equal(drawn[0].what, 'Turn 2 · start');
    });

    test('le point coché : le tour courant, sinon le plus récent ; aucun sans point', () => {
        const drawn = rewindPoints(readTargets(SERVED).points, SEATS, 0, EN);
        assert.equal(checkedPoint(drawn).sequence, 13);
        const none = drawn.map((one) => ({ ...one, current: false }));
        assert.equal(checkedPoint(none).sequence, 13);
        assert.equal(checkedPoint([]), null);
    });

    test('après un retour arrière, les points servis au-delà du tour courant restent listés, tels que servis', () => {
        const after = { data: { targets: [
            { sequence: 0, turn: 0, setup: true, current: false },
            { sequence: 9, turn: 2, setup: false, current: true },
            { sequence: 13, turn: 3, setup: false, current: false },
        ] }, meta: { latestSequence: 14 } };
        const drawn = rewindPoints(readTargets(after).points, SEATS, 0, EN);
        assert.deepEqual(drawn.map((one) => one.sequence), [13, 9, 0]);
        assert.equal(checkedPoint(drawn).sequence, 9, 'le tour courant, pas le plus récent');
    });
});

describe('le rang envoyé', () => {
    test('celui du point choisi, depuis le rang servi avec la liste', () => {
        const drawn = rewindPoints(readTargets(SERVED).points, SEATS, 0, EN);
        assert.deepEqual(rewindRequest(15, drawn[1]), { seq: 15, target: 9 });
        assert.deepEqual(rewindRequest(15, drawn[3]), { seq: 15, target: 0 });
    });

    test('le siège dont c’est le tour, lu dans l’état servi à ce rang', () => {
        assert.equal(activeSeatOf({ projection: { state: { activeSeat: 1 } } }), 1);
        assert.equal(activeSeatOf({ state: { activeSeat: 0 } }), 0);
        assert.equal(activeSeatOf({ projection: { state: { activeSeat: null } } }), null);
        assert.equal(activeSeatOf(null), null);
    });
});

describe('la touche et la ligne', () => {
    const key = (props) => ({ key: 'r', altKey: false, ctrlKey: false, metaKey: false, repeat: false,
        defaultPrevented: false, target: { tagName: 'DIV' }, ...props });

    test('`R` seule ouvre ; pas avec un modificateur, ni répétée, ni prise par une fenêtre, ni dans un champ', () => {
        assert.equal(opensRewind(key()), true);
        assert.equal(opensRewind(key({ key: 'R' })), true);
        assert.equal(opensRewind(key({ ctrlKey: true })), false);
        assert.equal(opensRewind(key({ repeat: true })), false);
        assert.equal(opensRewind(key({ defaultPrevented: true })), false, 'le « Redraw » du mulligan la prend');
        assert.equal(opensRewind(key({ target: { tagName: 'INPUT' } })), false);
        assert.equal(opensRewind(key({ key: 'f' })), false);
    });

    test('la ligne de l’épreuve : le radio, le rang, ce que dit le point, sa note — échappés', () => {
        const html = pointHtml({ sequence: 9, rank: '#9', what: 'Turn 2 · start (<you>)', note: '' }, true);
        assert.equal(html, '<label class="op-rewind__opt"><input type="radio" name="op-rewind" value="9" checked>'
            + '<span class="op-rewind__n">#9</span><span class="op-rewind__what">Turn 2 · start (&lt;you&gt;)</span>'
            + '<span class="op-rewind__note"></span></label>');
    });
});
