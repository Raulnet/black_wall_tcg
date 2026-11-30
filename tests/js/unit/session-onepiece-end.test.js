/*
 * La fin de partie et concéder, à l'écran (one-piece E6/4.22) : une suite par résultat et par cause. Les formes servies
 * sont celles de la E5/4.28 (`game_over {result, winner, causes}`, recopié d'`outcome`) et de la E5/4.35 (la
 * concession) ; l'écran les lit du point de vue du siège en bas, la forme de l'épreuve (démos B10 à B10d,
 * `op-anim.css` § 17). Le DOM n'est pas ici (`board-end-gesture.js`) : l'e2e `session-onepiece-concede.spec.js` le tient.
 */

import test, { describe } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { CAUSES, GAME_OVER, concedeOffered, emptiedText, endCall, endShape, koHtml, readOutcome } from
    '../../../public/js/session-onepiece/board-end.js';
import { planStep } from '../../../public/js/session-onepiece/board-step.js';
import { askHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { concedeRequest } from '../../../public/js/session-onepiece/board-play.js';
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

const victory = (winner, causes) => ({ result: 'victory', winner, causes });

/** Un état servi au siège 0, la partie finie ou non. */
function served({ turn = 5, outcome = null, step = null, battle = null } = {}) {
    const seat = (position) => ({ seat: position, zones: { deck: [], hand: [], trash: [], character: [], stage: [],
        life: [], leader: [{ id: `s${position}-c00`, card: 'OP16-001', arrived: 0 }] }, don: [] });
    const state = { turn, phase: 'main', activeSeat: 0, firstPlayer: 0, battle, outcome, seats: [seat(0), seat(1)] };

    return {
        sequence: step?.sequence ?? 40,
        status: outcome ? 'finished' : 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        state,
        projection: { forSeat: 0, state, awaiting: null, advance: false, outcome, step, journal: [], legalActions: [] },
    };
}

const plan = (data) => planStep(readStep(data), readBoard(data, 0), 0, null);

describe('la victoire (7.5) : la bannière d’encre pleine, la marque du perdant seul (démo B10)', () => {
    const expected = {
        no_life: 'The opposing Leader took damage with no Life card',
        deck_out: 'Deck out: your opponent could not draw',
        concession: 'Your opponent conceded',
        card_effect: 'A card effect ended the game',
    };
    for (const [cause, sentence] of Object.entries(expected)) {
        test(`cause ${cause}`, () => {
            const shape = endShape(victory(0, [null, cause]), 0, EN);
            assert.equal(shape.banner.cls, 'is-victory');
            assert.equal(shape.banner.html, `Victory<small>${sentence}</small>`);
            assert.deepEqual(shape.marks.map((mark) => mark.seat), [1], 'le perdant seul');
            assert.match(shape.marks[0].html, /^<div class="op-bp__end" role="status">Defeat<small>/);
            assert.equal(shape.why, `Victory: ${sentence}.`);
            assert.deepEqual(shape.struck, cause === 'no_life' ? [1] : []);
            assert.deepEqual(shape.emptied, cause === 'deck_out' ? [1] : []);
        });
    }
});

describe('la défaite : la bannière de papier (`is-defeat`), la cause du joueur', () => {
    const expected = {
        no_life: ['Your Leader took damage with no Life card', 'Leader hit with no Life'],
        deck_out: ['Deck out: you could not draw', 'Deck out'],
        concession: ['You conceded', 'Conceded'],
        card_effect: ['A card effect ended the game', 'Card effect'],
    };
    for (const [cause, [sentence, short]] of Object.entries(expected)) {
        test(`cause ${cause}`, () => {
            const shape = endShape(victory(1, [cause, null]), 0, EN);
            assert.equal(shape.banner.cls, 'is-defeat');
            assert.equal(shape.banner.html, `Defeat<small>${sentence}</small>`);
            assert.deepEqual(shape.marks, [{ seat: 0,
                html: `<div class="op-bp__end" role="status">Defeat<small>${short}</small></div>` }]);
            assert.equal(shape.why, `Defeat: ${sentence}.`);
        });
    }

    test('le coup final (7.1) frappe le Leader du siège sans Vie ; le deck vide (7.2) secoue celui qui ne pioche pas', () => {
        assert.deepEqual(endShape(victory(1, ['no_life', null]), 0, EN).struck, [0]);
        assert.deepEqual(endShape(victory(1, ['deck_out', null]), 0, EN).emptied, [0]);
        assert.equal(koHtml(EN), '<span class="op-ko" aria-hidden="true">KO!</span>');
        assert.equal(emptiedText(0, 0, EN), 'Your deck is empty: you must draw and cannot.');
        assert.equal(emptiedText(1, 0, EN), "Your opponent&#39;s deck is empty: they must draw and cannot.");
    });

    test('en français', () => {
        const shape = endShape(victory(1, ['concession', null]), 0, FR);
        assert.equal(shape.banner.html, 'Défaite<small>Vous avez concédé</small>');
        assert.equal(shape.why, 'Défaite : Vous avez concédé.');
        assert.match(shape.marks[0].html, />Défaite<small>Concession<\/small>/);
        assert.equal(endShape(victory(0, [null, 'no_life']), 0, FR).banner.html,
            'Victoire<small>Le Leader adverse a pris un dégât sans carte de Vie</small>');
    });
});

test('la double défaite (7.7, démo B10c) : le double trait, chaque côté SA cause — pas un nul', () => {
    const shape = endShape({ result: 'double_defeat', winner: null, causes: ['deck_out', 'no_life'] }, 0, EN);
    assert.equal(shape.banner.cls, 'is-double');
    assert.equal(shape.banner.html, 'Double defeat<small>Both players lose at the same time — this is not a draw</small>');
    assert.deepEqual(shape.marks.map((mark) => mark.html), [
        '<div class="op-bp__end" role="status">Defeat<small>Deck out</small></div>',
        '<div class="op-bp__end" role="status">Defeat<small>Leader hit with no Life</small></div>']);
    assert.deepEqual(shape.struck, [1]);
    assert.deepEqual(shape.emptied, [0]);
    assert.equal(endShape({ result: 'double_defeat', winner: null, causes: ['no_life', 'no_life'] }, 0, FR).banner.html,
        'Double défaite<small>Les deux joueurs perdent en même temps — ce n&#39;est pas un match nul</small>');
});

test('le match nul (7.8, démo B10d) : la trame, la même marque des deux côtés, `is-draw`', () => {
    const shape = endShape({ result: 'draw', winner: null, causes: ['loop', 'loop'] }, 0, EN);
    assert.equal(shape.banner.cls, 'is-draw');
    assert.equal(shape.banner.html, 'Draw<small>A loop no player can stop</small>');
    assert.deepEqual(shape.marks.map((mark) => mark.html), Array(2)
        .fill('<div class="op-bp__end is-draw" role="status">Draw<small>Infinite loop</small></div>'));
    assert.deepEqual([shape.struck, shape.emptied], [[], []]);
    assert.equal(endShape({ result: 'draw', winner: null, causes: ['loop', 'loop'] }, 0, FR).banner.html,
        'Match nul<small>Une boucle qu&#39;aucun joueur ne peut arrêter</small>');
});

test('une cause inconnue de l’écran, ou absente : rien de plus que le titre ; la forme se recopie', () => {
    const shape = endShape(victory(0, [null, 'teleport']), 0, EN);
    assert.equal(shape.banner.html, 'Victory');
    assert.equal(shape.why, 'Victory.');
    assert.equal(shape.marks[0].html, '<div class="op-bp__end" role="status">Defeat</div>');
    assert.equal(endShape(null, 0, EN), null, 'pas de fin servie, rien');
    assert.deepEqual(readOutcome({ result: 'victory', winner: 1, causes: ['concession', 'x'] }),
        { result: 'victory', winner: 1, causes: ['concession', null] });
    assert.deepEqual(CAUSES, ['no_life', 'deck_out', 'concession', 'card_effect', 'loop', 'idle_turns']);
    assert.notEqual(endShape(victory(0, [null, 'no_life']), 0, EN).key, endShape(victory(1, ['no_life', null]), 0, EN).key);
});

test('`game_over` dans un pas : le DERNIER temps, ses champs recopiés ; aussi dans un rang `partial`', () => {
    const move = { kind: GAME_OVER, result: 'victory', winner: 1, causes: ['concession', null] };
    const conceded = served({ outcome: victory(1, ['concession', null]),
        step: { sequence: 10, kind: 'concede', seat: 0, moves: [move] } });
    assert.deepEqual(plan(conceded), [[{ op: 'end', result: 'victory', winner: 1, causes: ['concession', null],
        index: 0 }]]);
    const partial = served({ outcome: victory(1, ['no_life', null]),
        step: { sequence: 275, kind: 'imposed', seat: null, partial: true, moves: [{ ...move, causes: ['no_life', null] }] } });
    assert.deepEqual(plan(partial).map((beat) => beat.map((call) => call.op)), [['end']]);
    assert.deepEqual(endCall({ kind: GAME_OVER }, readBoard(conceded, 0)).causes, ['concession', null],
        'un mouvement sans champ : `outcome` de l’état reçu');
});

test('la Demande d’une partie concédée : « Game over. », la cause, aucun bouton', () => {
    const html = askHtml(readBoard(served({ outcome: victory(1, ['concession', null]) }), 0), EN, { live: true });
    assert.match(html, /data-ask-kind="outcome"/);
    assert.match(html, /Game over\.<\/p><p class="op-side__why">Defeat: You conceded\.<\/p>/);
    assert.doesNotMatch(html, /data-answer/);
});

test('le tour supplémentaire (7.6) : la variante de la bannière de tour', () => {
    const turn = (extra) => served({ step: { sequence: 50, kind: 'imposed', seat: null,
        moves: [{ kind: 'turn_start', turn: 6, seat: 0, ...(extra ? { extra: true } : {}) }] } });
    const [[extra]] = plan(turn(true));
    assert.equal(extra.key, 'banner.extra_turn');
    assert.equal(EN.html(extra.key), 'Extra turn');
    assert.equal(FR.html(extra.key), 'Tour supplémentaire');
    assert.equal(EN.html(extra.sub, extra.subHoles), 'Turn 6 · your turn');
    assert.equal(plan(turn(false))[0][0].key, 'turn.number', 'sans `extra`, la bannière de tour');
});

test('« Concéder » : offert à l’écran qui joue, du premier tour à la fin seulement', () => {
    const model = (turn, outcome = null) => readBoard(served({ turn, outcome }), 0);
    assert.equal(concedeOffered(model(1), true), true);
    assert.equal(concedeOffered(model(0), true), false, 'la mise en place : `game_not_started`');
    assert.equal(concedeOffered(model(4, victory(1, ['no_life', null])), true), false, 'la partie finie');
    assert.equal(concedeOffered(model(4), false), false, 'une page en lecture seule, un spectateur');
});

test('la requête de concession : `POST`, sans corps ni `seq` (E5/4.35, option A)', async () => {
    const sent = [];
    const original = globalThis.fetch;
    globalThis.fetch = async (url, init) => {
        sent.push({ url, init });

        return { ok: true, status: 200, json: async () => ({ success: true, data: { sequence: 10 } }) };
    };
    try {
        const response = await concedeRequest('/api/sessions/7/concede');
        assert.deepEqual(response, { ok: true, status: 200, body: { success: true, data: { sequence: 10 } } });
    } finally {
        globalThis.fetch = original;
    }
    assert.deepEqual(sent, [{ url: '/api/sessions/7/concede',
        init: { method: 'post', headers: { Accept: 'application/json' } } }]);
});
