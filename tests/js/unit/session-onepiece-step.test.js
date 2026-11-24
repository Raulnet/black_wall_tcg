/*
 * Le lecteur de pas du plateau One Piece (one-piece E6/4.3) : un pas servi (`projection.step`, E5/4.6) → la suite
 * d'appels de primitives attendue, genre par genre ; le journal léger (`projection.journal`, E5/4.7) → ses lignes et
 * leur clef d'écran ; les deux questions de la mise en place dans la Demande. Les pas sont ceux qu'une partie réelle
 * sert (graines 3 et 7, les deux listes de démonstration, le siège 0 humain), réduits à ce qu'on éprouve.
 *
 * Le DOM n'est pas ici (`board-anim.js`, `board-play.js`) : l'e2e `session-onepiece-setup.spec.js` le tient, et
 * compare le plateau posé après les animations au rendu direct du même rang.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readJournal, readRefusal, readStep, withProjection } from
    '../../../public/js/session-onepiece/board-read.js';
import { ANSWERS, askHtml, logHtml, logLine } from '../../../public/js/session-onepiece/board-mid.js';
import { MOVE_KINDS, planStep, playStep } from '../../../public/js/session-onepiece/board-step.js';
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

const card = (id, number) => ({ id, card: number, arrived: 0 });
const hidden = (id) => ({ id, hidden: true });

/** Un état servi au siège 0 : sa main en clair, la main adverse cachée. */
function served({ step = null, journal = [], hand = [], theirs = 0, firstPlayer = null, awaiting = null } = {}) {
    const seat = (position, zones) => ({
        seat: position,
        zones: { deck: [], hand: [], trash: [], leader: [card(`s${position}-c00`, 'OP16-001')], character: [],
            stage: [], life: [], ...zones },
        don: [],
    });

    return {
        sequence: step?.sequence ?? 0,
        status: 'setup',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat: 0,
            sequence: step?.sequence ?? 0,
            state: {
                turn: 0, phase: null, activeSeat: null, firstPlayer,
                seats: [seat(0, { hand }), seat(1, { hand: Array.from({ length: theirs }, (_, i) => hidden(`s1-hand-0${i}`)) })],
            },
            awaiting, advance: awaiting === null, outcome: null, step, journal,
        },
    };
}

const deckTo = (seat, zone, id, extra = {}) => ({ kind: 'move', card: id, from: { seat, zone: 'deck' },
    to: { seat, zone }, faceDown: false, ...extra });
const toDeck = (seat, id, extra = {}) => ({ kind: 'move', card: id, from: { seat, zone: 'hand' },
    to: { seat, zone: 'deck' }, faceDown: true, ...extra });

function plan(data) {
    const model = readBoard(data, 0);

    return planStep(readStep(data), model, model.viewer);
}

/** Un temps réduit à ce qu'on compare : la primitive, la carte, le rang. */
const brief = (beats) => beats.map((beat) => beat.map((call) => [call.op, call.card?.id ?? call.key ?? call.phase
    ?? call.seat, call.index]));

test('le vocabulaire de l’écran est celui de la E5/4.6, six genres', () => {
    assert.deepEqual(MOVE_KINDS, ['move', 'shuffle', 'designate', 'turn_order', 'turn_start', 'phase']);
});

test('rang 1 : les deux mélanges ENSEMBLE, puis la bannière du tirage, vue par le siège qui regarde', () => {
    const moves = [{ kind: 'shuffle', seat: 0, zone: 'deck' }, { kind: 'shuffle', seat: 1, zone: 'deck' },
        { kind: 'designate', seat: 0 }];
    const mine = plan(served({ step: { sequence: 1, kind: 'imposed', seat: null, moves } }));
    assert.deepEqual(brief(mine), [[['shuffle', 0, 0], ['shuffle', 1, 0]], [['banner', 'banner.designated_mine', 0]]]);
    assert.deepEqual(mine[0].map((call) => call.zone), ['deck', 'deck']);

    const theirs = plan(served({ step: { sequence: 1, kind: 'imposed', seat: null,
        moves: [{ kind: 'designate', seat: 1 }] } }));
    assert.deepEqual(brief(theirs), [[['banner', 'banner.designated_theirs', 0]]]);
});

test('rang 2 : l’ordre annoncé du point de vue du joueur — premier, ou second', () => {
    const first = plan(served({ step: { sequence: 2, kind: 'choose_turn_order', seat: 0,
        moves: [{ kind: 'turn_order', first: 0 }] } }));
    assert.deepEqual(brief(first), [[['banner', 'banner.first_mine', 0]]]);
    const second = plan(served({ step: { sequence: 2, kind: 'choose_turn_order', seat: 1,
        moves: [{ kind: 'turn_order', first: 1 }] } }));
    assert.deepEqual(brief(second), [[['banner', 'banner.second_mine', 0]]]);
});

test('rang 3 : les deux mains de départ dans UN temps, une à une par siège, de face pour le joueur, de dos en face', () => {
    const mine = ['s0-c44', 's0-c19', 's0-c27', 's0-c08', 's0-c35'];
    const moves = [...mine.map((id) => deckTo(0, 'hand', id)),
        ...[0, 1, 2, 3, 4].map((i) => deckTo(1, 'hand', `s1-hand-0${i}`, { hidden: true }))];
    const beats = plan(served({ step: { sequence: 3, kind: 'imposed', seat: null, moves },
        hand: mine.map((id) => card(id, 'OP16-002')), theirs: 5 }));
    assert.equal(beats.length, 1);
    assert.deepEqual(beats[0].map((call) => [call.op, call.to.seat, call.index]), [
        ['enter', 0, 0], ['enter', 0, 1], ['enter', 0, 2], ['enter', 0, 3], ['enter', 0, 4],
        ['enter', 1, 0], ['enter', 1, 1], ['enter', 1, 2], ['enter', 1, 3], ['enter', 1, 4],
    ]);
    assert.deepEqual(beats[0][0].card, { id: 's0-c44', number: 'OP16-002', faceDown: false });
    assert.deepEqual(beats[0][5].card, { id: 's1-hand-00', number: null, faceDown: true });
});

test('un mulligan gardé ne joue rien ; repioché : retournées puis au deck, le mélange, cinq pioches', () => {
    assert.deepEqual(plan(served({ step: { sequence: 4, kind: 'mulligan', seat: 0, moves: [] } })), []);

    const old = ['s0-c44', 's0-c19', 's0-c27', 's0-c08', 's0-c35'];
    const fresh = ['s0-c01', 's0-c02', 's0-c03', 's0-c04', 's0-c05'];
    const moves = [...old.map((id) => toDeck(0, id)), { kind: 'shuffle', seat: 0, zone: 'deck' },
        ...fresh.map((id) => deckTo(0, 'hand', id))];
    const beats = plan(served({ step: { sequence: 4, kind: 'mulligan', seat: 0, moves },
        hand: fresh.map((id) => card(id, 'OP16-002')) }));
    assert.deepEqual(beats.map((beat) => [beat[0].op, beat.length]), [['leave', 5], ['shuffle', 1], ['enter', 5]]);
    assert.ok(beats[0].every((call) => call.flip === true && call.to.zone === 'deck'), 'face visible → retournée');
    assert.deepEqual(beats[0].map((call) => call.index), [0, 1, 2, 3, 4]);
    assert.ok(beats[2].every((call) => call.card.faceDown === false && call.card.number === 'OP16-002'));
});

test('le mulligan adverse se voit : cinq dos qui partent sans se retourner, puis reviennent de dos', () => {
    const moves = [...[45, 46, 47, 48, 49].map((n) => toDeck(1, `s1-deck-${n}`, { hidden: true })),
        { kind: 'shuffle', seat: 1, zone: 'deck' },
        ...[0, 1, 2, 3, 4].map((i) => deckTo(1, 'hand', `s1-hand-0${i}`, { hidden: true }))];
    const beats = plan(served({ step: { sequence: 5, kind: 'mulligan', seat: 1, moves }, theirs: 5 }));
    assert.ok(beats[0].every((call) => call.op === 'leave' && call.flip === false && call.card.hidden));
    assert.ok(beats[2].every((call) => call.op === 'enter' && call.card.faceDown && call.card.number === null));
});

test('rang 6 : la Vie des deux sièges dans un temps, face cachée, puis la bannière du tour et la phase', () => {
    const moves = [...[3, 2, 1, 0].map((n) => deckTo(1, 'life', `s1-life-0${n}`, { hidden: true, faceDown: true })),
        ...[4, 3, 2, 1, 0].map((n) => deckTo(0, 'life', `s0-life-0${n}`, { hidden: true, faceDown: true })),
        { kind: 'turn_start', turn: 1, seat: 1 }, { kind: 'phase', phase: 'refresh' }];
    const beats = plan(served({ step: { sequence: 6, kind: 'imposed', seat: null, moves }, firstPlayer: 1 }));
    assert.deepEqual(beats.map((beat) => [beat[0].op, beat.length]), [['enter', 9], ['banner', 1], ['phase', 1]]);
    assert.ok(beats[0].every((call) => call.card.faceDown && call.to.zone === 'life'));
    assert.deepEqual(beats[1][0], { op: 'banner', key: 'turn.number', holes: { turn: 1 }, sub: 'turn.theirs_first',
        index: 0 });
    assert.deepEqual(beats[2][0], { op: 'phase', phase: 'refresh', index: 0, });
});

test('un pas `partial` ne fait voyager aucune carte : la bannière et la phase seules', () => {
    const moves = [{ kind: 'turn_start', turn: 2, seat: 0 }, { kind: 'phase', phase: 'main' },
        deckTo(0, 'hand', 's0-c48')];
    const beats = plan(served({ step: { sequence: 9, kind: 'imposed', seat: null, partial: true, moves },
        firstPlayer: 1 }));
    assert.deepEqual(brief(beats), [[['banner', 'turn.number', 0]], [['phase', 'main', 0]]]);
    assert.equal(beats[0][0].sub, 'turn.mine');
});

test('un genre de mouvement inconnu lève, nommé', () => {
    assert.throws(() => plan(served({ step: { sequence: 9, kind: 'imposed', seat: null,
        moves: [{ kind: 'teleport' }] } })), /unknown_move:teleport/);
});

/** Des primitives qui notent leurs appels, dans l'ordre. */
function recorder() {
    const calls = [];
    const note = (name) => (call) => { calls.push(name === 'log' ? ['log', call.map((line) => line.id)] : [name,
        call?.op ?? null]); };

    return {
        calls,
        prims: { shuffle: note('shuffle'), banner: note('banner'), phase: note('phase'), enter: note('enter'),
            leave: note('leave'), move: note('move'), count: note('count'), log: note('log'), error: note('error'),
            pose: () => calls.push(['pose']) },
    };
}

test('un pas se joue temps par temps, puis le journal neuf, puis l’état reçu POSÉ — toujours en dernier', async () => {
    const data = served({ step: { sequence: 1, kind: 'imposed', seat: null, moves: [
        { kind: 'shuffle', seat: 0, zone: 'deck' }, { kind: 'shuffle', seat: 1, zone: 'deck' },
        { kind: 'designate', seat: 0 }] } });
    const { calls, prims } = recorder();
    const after = readBoard(data, 0);
    await playStep(readStep(data), after, 0, [{ id: '1:0' }, { id: '1:1' }], prims);
    assert.deepEqual(calls, [['shuffle', 'shuffle'], ['shuffle', 'shuffle'], ['banner', 'banner'],
        ['log', ['1:0', '1:1']], ['pose']]);
});

test('un genre inconnu : une erreur en console et l’état posé, sans aucune animation', async () => {
    const data = served({ step: { sequence: 9, kind: 'imposed', seat: null, moves: [
        { kind: 'shuffle', seat: 0, zone: 'deck' }, { kind: 'teleport' }] } });
    const { calls, prims } = recorder();
    await playStep(readStep(data), readBoard(data, 0), 0, [{ id: '9:0' }], prims);
    assert.deepEqual(calls, [['error', null], ['pose']]);
});

test('le journal : chaque ligne a sa clef d’écran (rang:position), le tour `—` pendant la mise en place', () => {
    const data = served({ journal: [
        { sequence: 1, turn: 0, seat: null, key: 'setup.decks_shuffled', text: 'Both decks are shuffled' },
        { sequence: 1, turn: 0, seat: 0, key: 'setup.designated', text: 'Ann win the draw' },
        { sequence: 8, turn: 1, seat: 1, key: 'end_main_phase', text: null },
    ] });
    const lines = readJournal(data);
    assert.deepEqual(lines.map((line) => line.id), ['1:0', '1:1', '8:0']);
    assert.deepEqual(logLine(lines[0], EN), { turn: '—', what: 'Both decks are shuffled' });
    assert.deepEqual(logLine(lines[2], EN), { turn: 'T1', what: 'end_main_phase' }, 'sans gabarit : la clef');
    const html = logHtml(readBoard(data, 0), EN);
    assert.equal((html.match(/<li>/g) ?? []).length, 3);
    assert.match(html, /<span class="op-log__who"><\/span>/, 'option A : la colonne « qui » reste vide');
});

test('la réponse d’une action ou d’un pas reprend la forme de /state ; un refus se lit mot pour mot', () => {
    const before = served();
    const next = withProjection({ ...before, state: { stale: true } }, { sequence: 4, lifecycle: 'in_progress',
        state: { turn: 1 } });
    assert.equal(next.sequence, 4);
    assert.equal(next.status, 'in_progress');
    assert.deepEqual(next.seats, before.seats);
    assert.equal(next.state, undefined);
    assert.deepEqual(readRefusal({ success: false, error: { code: 'STALE_SEQUENCE',
        message: 'This game is at sequence 3, not 2.' } }), { code: 'STALE_SEQUENCE',
        message: 'This game is at sequence 3, not 2.' });
});

test('« premier ou second » dans la Demande : deux boutons, touches 1 et 2, l’identifiant composé depuis le genre', () => {
    const model = readBoard(served({ awaiting: { kind: 'first_or_second', seat: 0, about: [], amount: null } }), 0);
    for (const [t, words] of [[EN, ['Play first or second?', 'Play first', 'Play second']],
        [FR, ['Jouer en premier ou en second ?', 'En premier', 'En second']]]) {
        const html = askHtml(model, t, { live: true });
        for (const word of words) {
            assert.ok(html.includes(word), word);
        }
        assert.match(html, /data-answer="play_first" data-key="1">.*<kbd>1<\/kbd>/);
        assert.match(html, /data-answer="play_second"\s+data-key="2">.*<kbd>2<\/kbd>/);
        assert.doesNotMatch(html, /Read-only|lecture seule/);
    }
    assert.deepEqual(ANSWERS, { first_or_second: { first: 'play_first', second: 'play_second' },
        mulligan: { keep: 'keep_hand', redraw: 'redraw_hand' } });
    assert.match(askHtml(model, EN), /Your decision: <span class="op-num">first_or_second/, 'relu : imprimée');
});

test('le mulligan : la Demande porte la question, sans bouton (ils sont dans la fenêtre) ; l’adversaire qui décide', () => {
    const model = readBoard(served({ awaiting: { kind: 'mulligan', seat: 0, about: [], amount: null } }), 0);
    const html = askHtml(model, EN, { live: true });
    assert.ok(html.includes('Keep this hand?'));
    assert.doesNotMatch(html, /<button/);

    const waiting = askHtml(readBoard(served(), 0), FR, { live: true, deciding: true });
    assert.match(waiting, /data-ask-kind="opponent"/);
    assert.ok(waiting.includes('L&#39;adversaire décide.'));
});
