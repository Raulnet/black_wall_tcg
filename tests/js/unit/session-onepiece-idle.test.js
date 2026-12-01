/*
 * Les tours passés à l'écran (one-piece E6/4.38, ADR 0472) : le compte près du nom de chaque joueur, l'avertissement du
 * dernier tour avant la nulle, le bouton « Je continue » à côté de « Fin du tour », et la nulle `idle_turns` à l'écran
 * de fin. Les formes servies sont celles de la E5/4.36 (`projection.idleTurns`, l'issue `draw` de cause `idle_turns`)
 * et des E5/4.36.1 et 4.36.2 (l'action `reset_idle_turns` dans l'offre `main`, son identifiant nu et sans `value` —
 * ADR 0481, point 3 —, le rang `reset_idle_turns` sans mouvement). L'avertissement unique est celui de l'ADR 0483.
 * Le DOM n'est pas ici : l'e2e `session-onepiece-idle.spec.js` le tient.
 */

import test, { describe } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { RESET_IDLE, idleHtml, idleShown, idleWarned, keepPlayingHtml, readIdleTurns } from
    '../../../public/js/session-onepiece/board-idle.js';
import { askHtml, scoreHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { CAUSES, endShape } from '../../../public/js/session-onepiece/board-end.js';
import { planStep } from '../../../public/js/session-onepiece/board-step.js';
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

const idle = (turns, seats) => ({ turns, limit: 6, seats, seatLimit: 3 });
const END = { id: 'end_main_phase', kind: 'end_main_phase', label: 'End Main Phase', designates: [], value: null };
const RESET = { id: 'reset_idle_turns', kind: 'reset_idle_turns', label: 'Remettre à zéro les tours passés',
    designates: [], value: null };
const MAIN = (seat) => ({ kind: 'main', seat, about: [], amount: null });

/** Un état servi au siège 0 (ou au lecteur sans siège), le tour du siège `active`, le compte servi. */
function served({ idleTurns = idle(0, [0, 0]), active = 0, awaiting = null, legalActions = [], step = null,
    forSeat = 0 } = {}) {
    const seat = (position) => ({ seat: position, zones: { deck: [], hand: [], trash: [], character: [], stage: [],
        life: [{ id: `s${position}-l0`, hidden: true }], leader: [{ id: `s${position}-c00`, card: 'OP16-001', arrived: 0 }] },
    don: [] });
    const state = { turn: 5, phase: 'main', activeSeat: active, firstPlayer: 1, battle: null, outcome: null,
        seats: [seat(0), seat(1)] };

    return {
        sequence: step?.sequence ?? 40,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        state,
        projection: { forSeat, state, awaiting, advance: awaiting === null, outcome: null, step, journal: [],
            legalActions, idleTurns },
    };
}

describe('le compte servi, recopié', () => {
    test('ses quatre champs entiers ; absent ou mal formé, `null`', () => {
        assert.deepEqual(readIdleTurns(idle(3, [1, 2])), idle(3, [1, 2]));
        assert.equal(readIdleTurns(undefined), null);
        assert.equal(readIdleTurns({ turns: '3', limit: 6, seats: [1, 2], seatLimit: 3 }), null);
        assert.equal(readIdleTurns({ turns: 3, limit: 6, seats: [1, 'x'], seatLimit: 3 }), null);
        assert.deepEqual(readBoard(served({ idleTurns: idle(5, [2, 3]) }), 0).idleTurns, idle(5, [2, 3]));
        assert.equal(readBoard(served({ idleTurns: null }), 0).idleTurns, null);
    });

    test('montré seulement quand il a commencé : `turns` ≥ 1', () => {
        assert.equal(idleShown(idle(0, [0, 0])), false);
        assert.equal(idleShown(null), false);
        assert.equal(idleShown(idle(1, [0, 1])), true);
    });
});

describe('le compte près du nom de chaque joueur (ADR 0472, point 1)', () => {
    test('rien d’affiché à `turns` 0 : ni part, ni avertissement', () => {
        const model = readBoard(served(), 0);
        assert.equal(idleHtml(model, 0, EN), '');
        assert.doesNotMatch(scoreHtml(model, {}, EN), /op-score__idle/);
    });

    test('les deux parts rendues depuis `seats`, chacune sur sa ligne, sur la limite du siège', () => {
        // Le tour 4 de l'exemple réel de la E5/4.36 : le siège 1 a passé deux tours, le siège 0 un.
        const model = readBoard(served({ idleTurns: idle(3, [1, 2]), active: 0 }), 0);
        const html = scoreHtml(model, {}, EN);
        assert.match(html, /data-side="opp">.*"op-score__who">Opp\.<\/span><span class="op-score__idle" data-idle="1"[^>]*>2 \/ 3<\/span>/);
        assert.match(html, /data-side="me">.*"op-score__who">You<\/span><span class="op-score__idle" data-idle="0"[^>]*>1 \/ 3<\/span>/);
        assert.match(idleHtml(model, 1, EN), /title="Turns passed in a row: 2 of 3\. At 3 for each player, the game is a draw\."/);
        assert.match(idleHtml(model, 1, FR), /title="Tours passés de suite : 2 sur 3\. À 3 pour chaque joueur, la partie est nulle\."/);
    });

    test('la même au lecteur sans siège : le compte n’est pas un secret', () => {
        const model = readBoard(served({ idleTurns: idle(1, [0, 1]), active: 0, forSeat: null }), null);
        assert.match(scoreHtml(model, {}, EN), /data-idle="1"[^>]*>1 \/ 3</);
        assert.match(scoreHtml(model, {}, EN), /data-idle="0"[^>]*>0 \/ 3</);
    });
});

describe('l’avertissement : le dernier tour avant la nulle, une couleur ET un texte', () => {
    test('la part à `seatLimit − 1` pendant le tour du siège', () => {
        // Le tour 6 de l'exemple réel : le siège 0 joue son troisième tour passé, l'autre est à 3 / 3.
        const model = readBoard(served({ idleTurns: idle(5, [2, 3]), active: 0 }), 0);
        assert.equal(idleWarned(model.idleTurns, 0, 0), true);
        assert.equal(idleHtml(model, 0, EN), '<span class="op-score__idle is-warn" data-idle="0" title="Turns passed in'
            + ' a row: 2 of 3. At 3 for each player, the game is a draw.">2 / 3<small class="op-score__warn">Last turn'
            + ' before the draw</small></span>');
        assert.match(idleHtml(model, 0, FR), /2 \/ 3<small class="op-score__warn">Dernier tour avant la nulle<\/small>/);
        assert.doesNotMatch(idleHtml(model, 1, EN), /is-warn|op-score__warn/, 'à 3 / 3, rien à prévenir');
    });

    test('pas hors de son tour, ni à une autre part', () => {
        assert.equal(idleWarned(idle(5, [2, 3]), 0, 1), false, 'le tour de l’autre');
        assert.equal(idleWarned(idle(2, [1, 1]), 0, 0), false, 'à 1 / 3');
        const theirs = readBoard(served({ idleTurns: idle(5, [3, 2]), active: 1 }), 0);
        assert.match(idleHtml(theirs, 1, EN), /is-warn/, 'l’adversaire prévenu pendant son tour, à l’écran du joueur');
        assert.doesNotMatch(idleHtml(theirs, 0, EN), /is-warn/);
    });

    test('un seul avertissement (ADR 0483, point 1) : à « 2 / 3 » contre « 2 / 3 », la part seule, sans marque ni'
        + ' texte', () => {
        const even = readBoard(served({ idleTurns: idle(4, [2, 2]), active: 0 }), 0);
        assert.equal(idleWarned(even.idleTurns, 0, 0), false, 'passer ce tour ne fait pas la nulle');
        for (const t of [EN, FR]) {
            assert.equal(idleHtml(even, 0, t).replace(/ title="[^"]*"/, ''),
                '<span class="op-score__idle" data-idle="0">2 / 3</span>');
        }
        assert.doesNotMatch(scoreHtml(even, {}, EN), /is-warn|op-score__warn/);
    });
});

describe('« Je continue » (ADR 0472, points 2 et 3)', () => {
    test('absent quand l’offre ne porte pas l’action ; la Demande n’a que « Fin du tour »', () => {
        const model = readBoard(served({ idleTurns: idle(2, [1, 1]), awaiting: MAIN(0), legalActions: [END] }), 0);
        assert.equal(keepPlayingHtml(model.actions, EN), '');
        const html = askHtml(model, EN, { live: true });
        assert.equal((html.match(/<button/g) ?? []).length, 1);
        assert.doesNotMatch(html, /data-keep-playing/);
    });

    test('présent sinon, à côté de « Fin du tour », l’identifiant servi recopié et son infobulle', () => {
        const model = readBoard(served({ idleTurns: idle(4, [2, 2]), awaiting: MAIN(0),
            legalActions: [RESET, END] }), 0);
        assert.equal(RESET_IDLE, 'reset_idle_turns');
        for (const [t, label, title] of [[EN, 'Keep playing', 'Resets the count of turns passed to zero'],
            [FR, 'Je continue', 'Remet à zéro le compte des tours passés']]) {
            const html = askHtml(model, t, { live: true });
            const actions = html.match(/<div class="op-side__actions">(.*)<\/div>/)[1];
            const buttons = actions.match(/<button[^>]*>.*?<\/button>/g);
            assert.equal(buttons.length, 2, 'les deux boutons, dans la même rangée');
            assert.equal(buttons[0], `<button type="button" class="op-btn" data-answer="reset_idle_turns"`
                + ` data-keep-playing title="${title}">${label}</button>`);
            assert.match(buttons[1], /data-answer="end_main_phase" data-key="f"/);
        }
    });

    test('un clic sur « Je continue » ne finit jamais la phase : son identifiant n’est pas celui de la fin, et il ne'
        + ' porte aucune touche — `F` reste à « Fin du tour » seul', () => {
        const model = readBoard(served({ idleTurns: idle(4, [2, 2]), awaiting: MAIN(0),
            legalActions: [RESET, END] }), 0);
        const html = askHtml(model, EN, { live: true });
        const keep = html.match(/<button[^>]*data-keep-playing[^>]*>/)[0];
        assert.match(keep, /data-answer="reset_idle_turns"/);
        assert.doesNotMatch(keep, /end_main_phase|data-key/);
        assert.equal((html.match(/data-key="f"/g) ?? []).length, 1);
    });

    test('l’action trouvée par son GENRE, son identifiant servi recopié tel quel, sans compte composé', () => {
        assert.equal(keepPlayingHtml([END, { ...RESET, id: 'served-as-is' }], EN).match(/data-answer="([^"]*)"/)[1],
            'served-as-is', 'le genre trouve l’action, l’identifiant n’est jamais composé');
        assert.equal(keepPlayingHtml([END, { ...RESET, kind: 'other' }], EN), '', 'l’identifiant seul ne suffit pas');
        assert.match(keepPlayingHtml([RESET], EN), /data-answer="reset_idle_turns" /);
        assert.doesNotMatch(keepPlayingHtml([RESET], EN), /reset_idle_turns=/);
    });

    test('pas au tour de l’adversaire : sa demande n’est pas servie, l’offre non plus', () => {
        const model = readBoard(served({ idleTurns: idle(4, [2, 2]), active: 1, awaiting: MAIN(1),
            legalActions: [] }), 0);
        assert.doesNotMatch(askHtml(model, EN, { live: true }), /data-keep-playing/);
    });

    test('le rang de l’action (le CPU comme le joueur) ne joue rien d’autre que sa ligne : aucun mouvement', () => {
        const data = served({ idleTurns: idle(0, [0, 0]), active: 1,
            step: { sequence: 41, kind: 'reset_idle_turns', seat: 1, moves: [] } });
        const model = readBoard(data, 0);
        assert.deepEqual(planStep(readStep(data), model, 0), []);
        assert.doesNotMatch(scoreHtml(model, {}, EN), /op-score__idle/, 'le compte disparaît au rang suivant');
    });
});

describe('la nulle par tours passés à l’écran de fin', () => {
    const draw = { result: 'draw', winner: null, causes: ['idle_turns', 'idle_turns'] };

    test('la cause `idle_turns` rend son texte et non celui de la boucle, sans numéro de règle', () => {
        assert.ok(CAUSES.includes('idle_turns'));
        const shape = endShape(draw, 0, EN);
        assert.equal(shape.banner.cls, 'is-draw');
        assert.equal(shape.banner.html, 'Draw<small>Each player passed three turns in a row</small>');
        assert.deepEqual(shape.marks.map((mark) => mark.html), Array(2)
            .fill('<div class="op-bp__end is-draw" role="status">Draw<small>Three turns passed</small></div>'));
        assert.equal(shape.why, 'Draw: Each player passed three turns in a row.');
        assert.equal(endShape(draw, 0, FR).banner.html,
            'Match nul<small>Chaque joueur a passé trois tours de suite</small>');
        for (const t of [EN, FR]) {
            const all = JSON.stringify(endShape(draw, 0, t));
            assert.doesNotMatch(all, /loop|boucle|\d+\.\d|ADR/i);
        }
    });

    test('la boucle garde la sienne', () => {
        assert.equal(endShape({ result: 'draw', winner: null, causes: ['loop', 'loop'] }, 0, EN).banner.html,
            'Draw<small>A loop no player can stop</small>');
    });
});
