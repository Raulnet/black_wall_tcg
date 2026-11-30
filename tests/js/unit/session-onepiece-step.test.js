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
import { KNOWN_UNPLAYED, MOVE_KINDS, planStep, playStep } from '../../../public/js/session-onepiece/board-step.js';
import { DON_KIND, GIVE_DON, giveDrag, giveLabel, giveTargets, offersGive } from
    '../../../public/js/session-onepiece/board-give.js';
import { cardHtml } from '../../../public/js/session-onepiece/board-view.js';
import { dragBoard } from '../../../public/js/session-onepiece/board-drag.js';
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
function served({ step = null, journal = [], hand = [], theirs = 0, firstPlayer = null, awaiting = null,
    legalActions = [], derived = {}, characters = [[], []] } = {}) {
    const seat = (position, zones) => ({
        seat: position,
        zones: { deck: [], hand: [], trash: [], leader: [card(`s${position}-c00`, 'OP16-001')],
            character: characters[position], stage: [], life: [], ...zones },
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
            awaiting, advance: awaiting === null, outcome: null, step, journal, legalActions, derived,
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

test('le vocabulaire de l’écran : celui des E5/4.6, 4.8, 4.9, 4.13 à 4.16, 4.19 à 4.21, 4.23, 4.27, 4.28, 5.2.2 — 25 genres',
    () => {
    assert.deepEqual(MOVE_KINDS, ['move', 'shuffle', 'designate', 'turn_order', 'turn_start', 'phase', 'don', 'ready',
        'no_draw', 'expire', 'rest', 'attack', 'power', 'clash', 'game_over', 'effect', 'ko', 'reveal', 'flip', 'cost',
        'mark', 'choose', 'replace', 'prevent', 'battle_step']);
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

test('rang 6 : la Vie une carte à la fois, les deux sièges ensemble (5 et 4), le score, puis « Game start »', () => {
    const moves = [...[3, 2, 1, 0].map((n) => deckTo(1, 'life', `s1-life-0${n}`, { hidden: true, faceDown: true })),
        ...[4, 3, 2, 1, 0].map((n) => deckTo(0, 'life', `s0-life-0${n}`, { hidden: true, faceDown: true })),
        { kind: 'turn_start', turn: 1, seat: 1 }, { kind: 'phase', phase: 'refresh' }];
    const data = served({ step: { sequence: 6, kind: 'imposed', seat: null, moves }, firstPlayer: 1 });
    data.projection.state.seats[0].zones.life = [4, 3, 2, 1, 0].map((n) => hidden(`s0-life-0${n}`));
    data.projection.state.seats[1].zones.life = [3, 2, 1, 0].map((n) => hidden(`s1-life-0${n}`));
    const beats = plan(data);
    assert.deepEqual(beats.map((beat) => beat.map((call) => [call.op, call.card?.id ?? call.seat ?? null])), [
        [['enter', 's1-life-03'], ['enter', 's0-life-04']],
        [['enter', 's1-life-02'], ['enter', 's0-life-03']],
        [['enter', 's1-life-01'], ['enter', 's0-life-02']],
        [['enter', 's1-life-00'], ['enter', 's0-life-01']],
        [['enter', 's0-life-00']],
        [['score', 0], ['score', 1]],
        [['banner', null]],
        [['phase', null]],
    ]);
    assert.ok(beats.slice(0, 5).flat().every((call) => call.card.faceDown && call.to.zone === 'life'
        && call.index === 0), 'de dos, sans décalage : la paire part ensemble');
    assert.deepEqual(beats[5].map((call) => call.n), [5, 4], 'le score est celui que l’état reçu sert');
    assert.deepEqual(beats[6][0], { op: 'banner', key: 'banner.game_start', sub: 'banner.start_theirs',
        subHoles: { turn: 1 }, gutter: { turn: 1, seat: 1, who: 'turn.theirs_first' }, index: 0 });
    assert.deepEqual(beats[7][0], { op: 'phase', phase: 'refresh', at: 0, index: 0 });
    assert.equal(EN.text(beats[6][0].key), 'Game start');
    assert.equal(EN.text(beats[6][0].sub, beats[6][0].subHoles), 'Turn 1 · opponent’s turn'.replace('’', "'"));
    assert.equal(FR.text(beats[6][0].key), 'Début de partie');
});

/** Un mouvement `don` tel que la E5/4.8 le sert. */
const don = (seat, count, from, to, onto = null) => ({ kind: 'don', seat, count, from, to, card: onto });

test('rang 7, premier tour du premier joueur : la Pioche sautée sur le deck, une DON!!, la phase Principale', () => {
    const moves = [{ kind: 'phase', phase: 'draw' }, { kind: 'no_draw', seat: 0 }, { kind: 'phase', phase: 'don' },
        don(0, 1, 'don_deck', 'active'), { kind: 'phase', phase: 'main' }];
    const beats = plan(served({ step: { sequence: 7, kind: 'imposed', seat: null, moves }, firstPlayer: 0 }));
    assert.deepEqual(brief(beats), [[['phase', 'draw', 0]], [['no_draw', 0, 0]], [['phase', 'don', 0]],
        [['don', 0, 0]], [['phase', 'main', 0]]]);
    assert.deepEqual(beats[3][0], { op: 'don', seat: 0, count: 1, from: 'don_deck', to: 'active', card: null,
        index: 0 });
    assert.equal(EN.text('turn.no_draw'), 'No draw · first turn');
    assert.equal(FR.text('turn.no_draw'), 'Pas de pioche · premier tour');
});

test('rang 9, enchaîné : la Fin, « Turn 2 », Recharge, une pioche de dos chez l’adversaire, deux DON!!', () => {
    const moves = [{ kind: 'phase', phase: 'end' }, { kind: 'turn_start', turn: 2, seat: 1 },
        { kind: 'phase', phase: 'refresh' }, { kind: 'phase', phase: 'draw' },
        deckTo(1, 'hand', 's1-hand-05', { hidden: true }), { kind: 'phase', phase: 'don' },
        don(1, 2, 'don_deck', 'active'), { kind: 'phase', phase: 'main' }];
    const beats = plan(served({ step: { sequence: 9, kind: 'imposed', seat: null, moves }, firstPlayer: 0,
        theirs: 6 }));
    assert.deepEqual(brief(beats), [[['phase', 'end', 0]], [['banner', 'turn.number', 0]], [['phase', 'refresh', 0]],
        [['phase', 'draw', 0]], [['enter', 's1-hand-05', 0]], [['phase', 'don', 0]], [['don', 1, 0]],
        [['phase', 'main', 0]]]);
    assert.equal(beats[1][0].sub, 'banner.turn_theirs');
    assert.deepEqual(beats[1][0].gutter, { turn: 2, seat: 1, who: 'turn.theirs' });
    assert.deepEqual(beats[4][0].card, { id: 's1-hand-05', number: null, faceDown: true }, 'de dos pour l’adversaire');
    assert.equal(beats[6][0].count, 2);
});

test('rang 129 de la graine 7 : la DON!! donnée revient épuisée, puis tout se redresse en un temps, la pioche', () => {
    const moves = [{ kind: 'phase', phase: 'end' }, { kind: 'turn_start', turn: 16, seat: 0 },
        { kind: 'phase', phase: 'refresh' }, don(0, 1, 'given', 'rested', 's0-c14'),
        { kind: 'ready', seat: 0, cards: ['s0-c18'] }, don(0, 1, 'rested', 'active'), { kind: 'phase', phase: 'draw' },
        deckTo(0, 'hand', 's0-c35'), { kind: 'phase', phase: 'don' }, { kind: 'phase', phase: 'main' }];
    const beats = plan(served({ step: { sequence: 129, kind: 'imposed', seat: null, moves }, firstPlayer: 1,
        hand: [card('s0-c35', 'OP16-002')] }));
    assert.deepEqual(brief(beats), [[['phase', 'end', 0]], [['banner', 'turn.number', 0]], [['phase', 'refresh', 0]],
        [['don', 0, 0]], [['ready', 0, 0], ['don', 0, 1]], [['phase', 'draw', 0]], [['enter', 's0-c35', 0]],
        [['phase', 'don', 0]], [['phase', 'main', 0]]]);
    assert.deepEqual(beats[3][0], { op: 'don', seat: 0, count: 1, from: 'given', to: 'rested', card: 's0-c14',
        index: 0 });
    assert.deepEqual(beats[4][0].cards, ['s0-c18']);
    assert.deepEqual([beats[4][1].from, beats[4][1].to], ['rested', 'active']);
    assert.deepEqual(beats[6][0].card, { id: 's0-c35', number: 'OP16-002', faceDown: false }, 'de face pour le joueur');
    assert.equal(beats[1][0].sub, 'banner.turn_mine');
    assert.equal(EN.text('banner.turn_mine'), 'Your turn');
});

test('un pas `partial` ne fait voyager aucune carte ni aucune DON!! : la bannière et la phase seules', () => {
    const moves = [{ kind: 'turn_start', turn: 2, seat: 0 }, { kind: 'phase', phase: 'main' },
        deckTo(0, 'hand', 's0-c48'), don(0, 2, 'don_deck', 'active'), { kind: 'ready', seat: 0, cards: ['s0-c18'] }];
    const beats = plan(served({ step: { sequence: 9, kind: 'imposed', seat: null, partial: true, moves },
        firstPlayer: 1 }));
    assert.deepEqual(brief(beats), [[['banner', 'turn.number', 0]], [['phase', 'main', 0]]]);
    assert.equal(beats[0][0].sub, 'banner.turn_mine');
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
            leave: note('leave'), move: note('move'), count: note('count'), don: note('don'), ready: note('ready'),
            no_draw: note('no_draw'), expire: note('expire'), score: note('score'), log: note('log'), error: note('error'),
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

test('un début de tour joué : chaque temps dans l’ordre servi, le journal, puis la pose en dernier', async () => {
    const data = served({ step: { sequence: 129, kind: 'imposed', seat: null, moves: [
        { kind: 'turn_start', turn: 16, seat: 0 }, { kind: 'phase', phase: 'refresh' },
        don(0, 1, 'given', 'rested', 's0-c14'), { kind: 'ready', seat: 0, cards: ['s0-c18'] },
        don(0, 1, 'rested', 'active'), { kind: 'phase', phase: 'draw' }, { kind: 'no_draw', seat: 0 }] } });
    const { calls, prims } = recorder();
    await playStep(readStep(data), readBoard(data, 0), 0, [{ id: '129:0' }], prims);
    assert.deepEqual(calls, [['banner', 'banner'], ['phase', 'phase'], ['don', 'don'], ['ready', 'ready'],
        ['don', 'don'], ['phase', 'phase'], ['no_draw', 'no_draw'], ['log', ['129:0']], ['pose']]);
});

test('un genre inconnu : une erreur en console et l’état posé, sans aucune animation', async () => {
    const data = served({ step: { sequence: 9, kind: 'imposed', seat: null, moves: [
        { kind: 'shuffle', seat: 0, zone: 'deck' }, { kind: 'teleport' }] } });
    const { calls, prims } = recorder();
    await playStep(readStep(data), readBoard(data, 0), 0, [{ id: '9:0' }], prims);
    assert.deepEqual(calls, [['error', null], ['pose']]);
});

test('`game_over` se joue depuis la 4.22, en dernier ; `choose` se joue depuis la 4.16', async () => {
    // `rest`, `attack` et `power` se jouent depuis la 4.8, `clash` depuis la 4.9, `game_over` depuis la 4.22, `effect`
    // depuis la 4.12, `ko`, `reveal` et `flip` depuis la 4.13.
    // `cost` et `mark` (E5/4.21) se jouent depuis la 4.14.
    // `choose` (E5/4.23) se joue depuis la 4.16 : la liste est vide.
    assert.deepEqual(KNOWN_UNPLAYED, []);
    assert.ok(MOVE_KINDS.includes('game_over'));
    const over = served({ step: { sequence: 22, kind: 'imposed', seat: null,
        moves: [{ kind: 'phase', phase: 'main' }, { kind: 'game_over', result: 'draw', winner: null,
            causes: ['loop', 'loop'] }] } });
    assert.deepEqual(plan(over).map((beat) => beat.map((call) => call.op)), [['phase'], ['end']]);
    const { calls, prims } = recorder();
    prims.end = (call) => calls.push(['end', call.op]);
    const data = served({ step: { sequence: 23, kind: 'imposed', seat: null, moves: [{ kind: 'game_over',
        result: 'victory', winner: 1, causes: ['deck_out', null] }] } });
    await playStep(readStep(data), readBoard(data, 0), 0, [{ id: '23:0' }], prims);
    assert.deepEqual(calls, [['end', 'end'], ['log', ['23:0']], ['pose']]);
    assert.throws(() => plan(served({ step: { sequence: 23, kind: 'imposed', seat: null,
        moves: [{ kind: 'game_over' }, { kind: 'teleport' }] } })), /unknown_move:teleport/,
    'hors des deux listes : lève toujours');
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
    assert.equal((html.match(/<li>/g) ?? []).length, 2);
    assert.equal((html.match(/<li class="op-log__newturn">/g) ?? []).length, 1, 'le trait du tour 1 (E6/4.6.2)');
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

/*
 * FINIR SA PHASE PRINCIPALE ET LA FIN DE TOUR (one-piece E6/4.5) : la demande `main` et son bouton « End turn » pris
 * dans `legalActions` ; le fait `end_main_phase` (E5/4.9, `phase` Fin seule) ; la fin de tour et ses `expire`.
 */

const END = { id: 'end_main_phase', kind: 'end_main_phase', label: 'End Main Phase', designates: [], value: null };
const MAIN = (seat) => ({ kind: 'main', seat, about: [], amount: null });

test('la demande `main` : « Your turn · Main Phase. » et « End turn » touche F, l’identifiant pris dans legalActions', () => {
    const model = readBoard(served({ awaiting: MAIN(0), legalActions: [
        { id: 'give_don:s0-c00', kind: 'give_don', designates: ['s0-c00'] }, END] }), 0);
    assert.deepEqual(model.actions, [{ id: 'give_don:s0-c00', kind: 'give_don', designates: ['s0-c00'], value: null },
        { id: 'end_main_phase', kind: 'end_main_phase', designates: [], value: null }]);
    for (const [t, words] of [[EN, ['Your turn', 'Main Phase.', 'End turn']],
        [FR, ['À vous de jouer', 'Phase Principale.', 'Fin du tour']]]) {
        const html = askHtml(model, t, { live: true });
        for (const word of words) {
            assert.ok(html.includes(word), word);
        }
        assert.match(html, /data-ask-kind="main"/);
        assert.match(html, /<button[^>]* data-answer="end_main_phase" data-key="f">[^<]*<kbd>F<\/kbd><\/button>/);
        assert.equal((html.match(/<button/g) ?? []).length, 1, 'aucune autre réponse posée');
        assert.doesNotMatch(html, /give_don/);
    }
});

test('la demande `main` sans « End turn » offert : la question, aucun bouton ; relue hors partie : imprimée', () => {
    const bare = readBoard(served({ awaiting: MAIN(0), legalActions: [{ id: 'give_don:s0-c00', kind: 'give_don' }] }),
        0);
    const html = askHtml(bare, EN, { live: true });
    assert.ok(html.includes('Your turn'));
    assert.doesNotMatch(html, /<button|data-answer/);

    const offered = readBoard(served({ awaiting: MAIN(0), legalActions: [END] }), 0);
    assert.match(askHtml(offered, EN), /Your decision: <span class="op-num">main/, 'page en lecture seule');
    assert.doesNotMatch(askHtml(offered, EN), /<button/);
});

test('la demande `main` de l’adversaire : son tour, la phase Principale, l’attente — aucun bouton', () => {
    const model = readBoard(served({ awaiting: MAIN(1) }), 0);
    const en = askHtml(model, EN, { live: true });
    assert.match(en, /is-theirs" data-ask-kind="main"/);
    assert.ok(en.includes('Opponent&#39;s turn') && en.includes('Main Phase.'));
    assert.match(en, /op-wait/);
    assert.doesNotMatch(en, /<button/);
    assert.ok(askHtml(model, FR, { live: true }).includes('Tour de l&#39;adversaire'));
});

test('le fait `end_main_phase` : la phase de Fin seule, puis la ligne « end the turn », puis la pose', async () => {
    const journal = [{ sequence: 8, turn: 1, seat: 0, key: 'turn.end', text: 'human end the turn' }];
    const data = served({ step: { sequence: 8, kind: 'end_main_phase', seat: 0,
        moves: [{ kind: 'phase', phase: 'end' }] }, journal });
    assert.deepEqual(brief(plan(data)), [[['phase', 'end', 0]]]);
    assert.equal(plan(data)[0][0].at, 4, 'la cinquième phase : l’indicateur passe à la Fin');

    const { calls, prims } = recorder();
    const lines = readJournal(data);
    await playStep(readStep(data), readBoard(data, 0), 0, lines, prims);
    assert.deepEqual(calls, [['phase', 'phase'], ['log', ['8:0']], ['pose']]);
    assert.equal(logLine(lines[0], EN).what, 'human end the turn');
});

test('la fin de tour : la Fin, un `expire` par siège de l’effet (l’actif d’abord), puis le début du tour suivant', async () => {
    const moves = [{ kind: 'phase', phase: 'end' },
        { kind: 'expire', seat: 0, cards: ['s0-c00', 's1-c03'] }, { kind: 'expire', seat: 1, cards: ['s1-c00'] },
        { kind: 'turn_start', turn: 4, seat: 1 }, { kind: 'phase', phase: 'refresh' }];
    const data = served({ step: { sequence: 40, kind: 'imposed', seat: null, moves }, firstPlayer: 0,
        characters: [[], [card('s1-c03', 'OP16-002')]],
        derived: { 's0-c00': { power: 5000 }, 's1-c00': { power: 5000, keywords: [] }, 's1-c03': { power: 2000 } } });
    const beats = plan(data);
    assert.deepEqual(brief(beats), [[['phase', 'end', 0]], [['expire', 0, 0]], [['expire', 1, 0]],
        [['banner', 'turn.number', 0]], [['phase', 'refresh', 0]]]);
    assert.deepEqual(beats[1][0].cards, [{ id: 's0-c00', power: 5000 }, { id: 's1-c03', power: 2000 }],
        'la puissance SERVIE après, une carte de l’autre terrain comprise');
    assert.deepEqual(beats[2][0].cards, [{ id: 's1-c00', power: 5000 }]);

    const { calls, prims } = recorder();
    await playStep(readStep(data), readBoard(data, 0), 0, [], prims);
    assert.deepEqual(calls, [['phase', 'phase'], ['expire', 'expire'], ['expire', 'expire'], ['banner', 'banner'],
        ['phase', 'phase'], ['pose']]);
});

test('`expire` d’une carte sans puissance servie : `null`, la primitive ne joue rien ; un pas `partial` le retire', () => {
    const moves = [{ kind: 'phase', phase: 'end' }, { kind: 'expire', seat: 0, cards: ['s0-c00'] }];
    const bare = plan(served({ step: { sequence: 40, kind: 'imposed', seat: null, moves } }));
    assert.deepEqual(bare[1][0].cards, [{ id: 's0-c00', power: null }]);

    const partial = plan(served({ step: { sequence: 40, kind: 'imposed', seat: null, partial: true, moves },
        derived: { 's0-c00': { power: 5000 } } }));
    assert.deepEqual(brief(partial), [[['phase', 'end', 0]]]);
});

test('le tour de l’adversaire sans demande servie au joueur : « Opponent’s turn », la phase Principale, sa décision', () => {
    const data = served();
    data.projection.state = { ...data.projection.state, turn: 2, phase: 'main', activeSeat: 1, firstPlayer: 0 };
    const model = readBoard(data, 0);
    const posed = askHtml(model, EN, { live: true });
    assert.match(posed, /is-theirs" data-ask-kind="theirs"/);
    assert.ok(posed.includes('Opponent&#39;s turn') && posed.includes('Main Phase.'));
    const deciding = askHtml(model, FR, { live: true, deciding: true });
    assert.match(deciding, /data-ask-kind="opponent"/);
    assert.ok(deciding.includes('Tour de l&#39;adversaire') && deciding.includes('L&#39;adversaire décide.'));
    data.projection.state.activeSeat = 0;
    assert.match(askHtml(readBoard(data, 0), EN, { live: true }), /data-ask-kind="none"/, 'son propre tour');
});

/*
 * DONNER DES DON!! À L'ÉCRAN (one-piece E6/4.6, E6/4.6.1) : le geste branché sur `op-dnd.js` (le glisser, le lâcher,
 * le branchement), les destinations allumées pour le nombre sélectionné, l'identifiant envoyé, le fait `give_don` (E5/4.10) et sa suite de primitives.
 */

/** L'offre d'une demande `main` du tour 4 : deux DON!! redressées, le Leader et un Personnage, puis la fin. */
const GIVE_OFFER = [
    { id: 'give_don:s0-c00=1', kind: 'give_don', label: 'Give DON!!', designates: ['s0-c00'], value: 1 },
    { id: 'give_don:s0-c00=2', kind: 'give_don', label: 'Give DON!!', designates: ['s0-c00'], value: 2 },
    { id: 'give_don:s0-c07=1', kind: 'give_don', label: 'Give DON!!', designates: ['s0-c07'], value: 1 },
    { id: 'give_don:s0-c07=2', kind: 'give_don', label: 'Give DON!!', designates: ['s0-c07'], value: 2 },
    END,
];

/**
 * Le geste de don aux options d'`op-dnd.js` (E6/4.6.1), sur des éléments opaques : deux DON!! redressées, le Leader et
 * un Personnage, la sélection d'`op-dnd.js` tenue par le test.
 */
function giving(offer = GIVE_OFFER) {
    const dons = [{ don: 0 }, { don: 1 }];
    const cards = { 's0-c00': { card: 's0-c00' }, 's0-c07': { card: 's0-c07' } };
    const sel = [];
    const sent = [];
    const model = readBoard(served({ awaiting: MAIN(0), legalActions: offer }), 0);
    const gesture = giveDrag({ actions: model.actions, dons, cardOf: (id) => cards[id] ?? null, selection: () => sel,
        label: (n) => giveLabel(n, EN), drop: (answer) => sent.push(answer) });

    return { dons, cards, sel, sent, gesture };
}

test('le glisser : une DON!! seule ouvre les cartes offertes pour 1, une de la sélection celles pour toute la sélection', () => {
    const { dons, cards, sel, gesture } = giving();
    assert.equal(gesture.claims(dons[0]), true);
    assert.equal(gesture.claims(cards['s0-c00']), false, 'le Leader n’est pas une DON!! que ce geste prend');
    assert.equal(gesture.kindOf(dons[0]), DON_KIND);
    assert.deepEqual(gesture.kinds, [DON_KIND]);

    assert.deepEqual(gesture.targets(dons[0], DON_KIND), [cards['s0-c00'], cards['s0-c07']]);
    assert.equal(gesture.label(dons[0], DON_KIND, cards['s0-c00']), 'DON!! ×1 · +1000', 'le clavier ne nomme pas n');

    sel.push(dons[0], dons[1]);
    assert.deepEqual(gesture.targets(dons[1], DON_KIND), [cards['s0-c00'], cards['s0-c07']]);
    assert.equal(gesture.label(dons[1], DON_KIND, cards['s0-c00'], 2), 'DON!! ×2 · +2000');
    assert.equal(gesture.label(null, DON_KIND, cards['s0-c00'], 2), 'DON!! ×2 · +2000', 'le cartouche d’une sélection');

    sel.splice(0, 2, dons[1]);
    gesture.targets(dons[0], DON_KIND);
    assert.equal(gesture.label(dons[0], DON_KIND, cards['s0-c00']), 'DON!! ×1 · +1000',
        'une DON!! hors sélection part seule');
});

test('le glisser : une carte que le serveur n’offre pas pour ce nombre n’est pas ouverte', () => {
    const offer = GIVE_OFFER.filter((action) => action.id !== 'give_don:s0-c07=2');
    const { dons, cards, sel, gesture } = giving(offer);
    sel.push(dons[0], dons[1]);
    assert.deepEqual(gesture.targets(dons[0], DON_KIND), [cards['s0-c00']]);
    assert.deepEqual(giving([END]).gesture.targets(dons[0], DON_KIND), [], 'rien d’offert, rien d’ouvert');
    const unseen = giving(GIVE_OFFER.map((action) => ({ ...action, designates: ['s0-c99'] })));
    assert.deepEqual(unseen.gesture.targets(unseen.dons[0], DON_KIND), [], 'une carte non dessinée n’est pas ouverte');
});

test('le lâcher : sur une destination ouverte, l’identifiant servi part ; ailleurs, rien', () => {
    const { dons, cards, sel, sent, gesture } = giving();
    const back = () => 'back';
    gesture.targets(dons[0], DON_KIND);
    gesture.onDrop(dons[0], cards['s0-c07'], DON_KIND, back);
    assert.deepEqual(sent, [{ actionId: 'give_don:s0-c07=1', target: cards['s0-c07'], group: [dons[0]], back }]);

    sel.push(dons[0], dons[1]);
    gesture.targets(dons[1], DON_KIND);
    gesture.onDrop(dons[1], cards['s0-c00'], DON_KIND, back, [dons[0], dons[1]]);
    assert.equal(sent[1].actionId, 'give_don:s0-c00=2', 'la sélection emmenée : n = 2');
    assert.deepEqual(sent[1].group, [dons[0], dons[1]]);

    gesture.targets(dons[1], DON_KIND);
    gesture.onDrop(dons[1], cards['s0-c00'], DON_KIND, undefined);
    assert.equal(sent[2].back, null, 'sans retour donné');
    assert.deepEqual(sent[2].group, [dons[0], dons[1]], 'sans groupe donné : celui de la prise');

    assert.equal(gesture.onDrop(dons[0], { elsewhere: true }, DON_KIND, back), 'back', 'ailleurs : la DON!! revient');
    assert.equal(gesture.onDrop(dons[0], { elsewhere: true }, DON_KIND, null), null);
    assert.equal(sent.length, 3, 'rien n’est envoyé');
});

/** Un `op-dnd.js` de test : ce que `dragBoard()` lui passe et ce qu'il lui demande. */
class FakeDnD {
    constructor(root, options) {
        this.root = root;
        this.o = options;
        this.enabled = true;
        this.sel = [];
        this.s = null;
        this.cleared = 0;
        this.ended = [];
    }

    draggable(element) {
        return element?.draggable ? element : null;
    }

    isDon(element) {
        return element?.don !== undefined ? element : null;
    }

    clearSel() {
        this.cleared += 1;
        this.sel = [];
        this.o.onSelect(this.sel);
    }

    kbdEnd(target) {
        this.ended.push(target);
        this.s = null;
    }
}

function fakeRoot() {
    const listeners = [];

    return {
        listeners,
        addEventListener: (type, listener, capture) => listeners.push({ type, listener, capture }),
        fire(type, target, extra = {}) {
            let stopped = false;
            const event = { target, ...extra, stopPropagation: () => { stopped = true; } };
            listeners.filter((one) => one.type === type).forEach((one) => one.listener(event));

            return stopped;
        },
    };
}

test('le branchement : op-dnd.js posé éteint, allumé tant qu’un geste est branché, ses options rendues au geste', () => {
    const root = fakeRoot();
    const board = dragBoard(root, FakeDnD);
    const { dnd } = board;
    assert.equal(dnd.root, root);
    assert.equal(dnd.enabled, false, 'aucune demande : rien ne se glisse');
    assert.equal(dnd.o.kindOf({}), null);
    assert.deepEqual(dnd.o.targets({}, DON_KIND), []);

    const { dons, cards, sent, gesture } = giving();
    const selected = [];
    gesture.onSelect = (sel) => selected.push(sel.length);
    const close = board.open(gesture);
    assert.equal(dnd.enabled, true);
    assert.equal(dnd.o.kindOf(dons[0]), DON_KIND);
    assert.deepEqual(dnd.o.targets(dons[0], DON_KIND), [cards['s0-c00'], cards['s0-c07']]);
    assert.equal(dnd.o.label(null, DON_KIND, cards['s0-c00'], 1), 'DON!! ×1 · +1000', 'sans carte : par le genre');
    dnd.o.onDrop(dons[0], cards['s0-c00'], DON_KIND, null, [dons[0]]);
    assert.equal(sent[0].actionId, 'give_don:s0-c00=1');

    dnd.sel = [dons[1]];
    dnd.s = { kbd: true, card: dons[1] };
    close();
    assert.equal(dnd.cleared, 1, 'la sélection qu’il prenait se vide');
    assert.deepEqual(dnd.ended, [null], 'la DON!! tenue au clavier est reposée');
    assert.deepEqual(selected, [], 'retiré avant : le vidage ne lui est plus rapporté');
    assert.equal(dnd.enabled, false);
    close();
    assert.equal(dnd.cleared, 1, 'un second retrait ne fait rien');
});

test('le branchement : ce qu’aucun geste ne prend ne se glisse pas, ne se range pas, ne se sélectionne pas', () => {
    const root = fakeRoot();
    const { open, dnd } = dragBoard(root, FakeDnD);
    assert.ok(root.listeners.every((one) => one.capture === true), 'avant op-dnd.js : en capture');
    const hand = { draggable: true };
    const { dons, gesture } = giving();
    dons.forEach((don) => {
        don.draggable = true;
    });
    const lone = { draggable: true, don: 9 };

    assert.equal(root.fire('pointerdown', hand), false, 'éteint : op-dnd.js ne fait rien de toute façon');
    open(gesture);
    assert.equal(root.fire('pointerdown', hand), true, 'une carte de la main : pas de glisser');
    assert.equal(root.fire('pointerdown', dons[0]), false, 'une DON!! prise : le glisser passe');
    assert.equal(root.fire('keydown', hand, { altKey: true, key: 'ArrowLeft' }), true, 'pas de rangement');
    assert.equal(root.fire('keydown', hand, { altKey: false, key: 'Enter' }), false, 'Entrée : op-dnd.js n’y ouvre rien');
    assert.equal(root.fire('click', lone), true, 'une DON!! qu’aucun geste ne prend : pas de sélection');
    assert.equal(root.fire('click', dons[1]), false);
    assert.equal(root.fire('click', hand), false, 'un clic reste un clic');

    dnd.s = { kbd: true, card: dons[0] };
    const other = open({ ...gesture, claims: () => false, kinds: [] });
    other();
    assert.deepEqual(dnd.ended, [], 'la carte tenue n’est pas à lui');
    assert.equal(dnd.enabled, true, 'un geste reste branché');
});

test('les destinations : exactement les cartes offertes pour le nombre sélectionné, avec l’identifiant à envoyer', () => {
    const model = readBoard(served({ awaiting: MAIN(0), legalActions: GIVE_OFFER }), 0);
    assert.equal(offersGive(model.actions), true);
    assert.deepEqual(giveTargets(model.actions, 0), [], 'aucune sélection, rien d’allumé');
    assert.deepEqual(giveTargets(model.actions, 1), [{ card: 's0-c00', id: 'give_don:s0-c00=1' },
        { card: 's0-c07', id: 'give_don:s0-c07=1' }]);
    assert.deepEqual(giveTargets(model.actions, 2), [{ card: 's0-c00', id: 'give_don:s0-c00=2' },
        { card: 's0-c07', id: 'give_don:s0-c07=2' }]);
    assert.deepEqual(giveTargets(model.actions, 3), [], 'trois DON!! : le serveur n’offre rien, rien ne s’allume');
    assert.deepEqual(giveTargets(model.actions.filter((action) => action.designates[0] !== 's0-c07'), 2),
        [{ card: 's0-c00', id: 'give_don:s0-c00=2' }], 'une carte que le serveur n’offre pas ne s’allume pas');

    const ended = readBoard(served({ awaiting: MAIN(0), legalActions: [END] }), 0);
    assert.equal(offersGive(ended.actions), false, 'aucune DON!! redressée : aucun don offert');
    assert.equal(GIVE_DON, 'give_don');
});

test('le cartouche de survol : « DON!! ×n · +n000 », dans les deux langues', () => {
    assert.equal(giveLabel(2, EN), 'DON!! ×2 · +2000');
    assert.equal(giveLabel(1, FR), 'DON!! ×1 · +1000');
    assert.equal(giveLabel(10, EN), 'DON!! ×10 · +10000');
});

test('la demande `main` avec le don offert : la question et « End turn » seuls, aucune carte en bouton', () => {
    const model = readBoard(served({ awaiting: MAIN(0), legalActions: GIVE_OFFER }), 0);
    const html = askHtml(model, EN, { live: true });
    assert.ok(html.includes('Your turn') && html.includes('Main Phase.'), 'la Demande ne change pas (écart 3)');
    assert.equal((html.match(/<button/g) ?? []).length, 1);
    assert.doesNotMatch(html, /give_don/);
});

/** Le rang 16 de la graine 7 (E5/4.10) : le siège 0 donne deux DON!! à son Leader. */
function given({ seat = 0, count = 2, card: holder = 's0-c00', derived = { 's0-c00': { power: 7000, don: 2 } },
    partial = false } = {}) {
    const journal = [{ sequence: 16, turn: 4, seat, key: 'main.give_don', text: 'Player 1 give 2 DON!! to Ace' }];

    return served({ step: { sequence: 16, kind: 'give_don', seat, partial,
        moves: [{ kind: 'don', seat, count, from: 'active', to: 'given', card: holder }] }, journal, derived });
}

test('le fait `give_don` : un temps `don` (les DON!! partent, la languette, la puissance), la ligne, la pose', async () => {
    const data = given();
    const beats = plan(data);
    assert.deepEqual(brief(beats), [[['don', 0, 0]]]);
    assert.deepEqual(beats[0][0], { op: 'don', seat: 0, count: 2, from: 'active', to: 'given', card: 's0-c00',
        total: 2, power: 7000, index: 0 }, 'la languette et la puissance que l’état reçu SERT');

    const { calls, prims } = recorder();
    await playStep(readStep(data), readBoard(data, 0), 0, readJournal(data), prims);
    assert.deepEqual(calls, [['don', 'don'], ['log', ['16:0']], ['pose']]);
    assert.equal(logLine(readJournal(data)[0], EN).what, 'Player 1 give 2 DON!! to Ace');
});

test('un second don à la même carte : le mouvement porte le compte du fait, la languette le total servi', () => {
    const beats = plan(given({ count: 1, derived: { 's0-c00': { power: 8000, don: 3 } } }));
    assert.equal(beats[0][0].count, 1);
    assert.equal(beats[0][0].total, 3);
    assert.equal(beats[0][0].power, 8000);
});

test('le don de l’adversaire se planifie pareil ; un pas `partial` ne fait voyager aucune DON!!', () => {
    const theirs = plan(given({ seat: 1, card: 's1-c00', derived: { 's1-c00': { power: 5000, don: 1 } }, count: 1 }));
    assert.deepEqual(theirs[0][0].seat, 1);
    assert.equal(theirs[0][0].total, 1);
    assert.equal(theirs[0][0].power, 5000);
    assert.deepEqual(plan(given({ partial: true })), []);
});

test('la languette posée par le rendu direct : le nombre seul, `is-live` quand la puissance servie dépasse l’imprimée', () => {
    const catalogue = { 'OP16-001': { name: 'Ace', category: 'leader', power: 5000 } };
    const up = cardHtml({ id: 's0-c00', number: 'OP16-001', power: 7000, don: 2 }, catalogue, EN, { inPlay: true });
    assert.match(up, /<span class="op-card__don is-live">DON!! <b>×2<\/b><\/span>/);
    assert.doesNotMatch(up, /\+2000/, 'aucun bonus écrit sur la languette');
    const flat = cardHtml({ id: 's1-c00', number: 'OP16-001', power: 5000, don: 1 }, catalogue, EN, { inPlay: true });
    assert.match(flat, /<span class="op-card__don">DON!! <b>×1<\/b><\/span>/, 'hors de son tour : pas de bonus actif');
    const bare = cardHtml({ id: 's1-c00', number: 'OP16-001', power: null, don: 1 }, catalogue, EN, { inPlay: true });
    assert.doesNotMatch(bare, /is-live/, 'puissance non servie : rien n’est comparé');
});
