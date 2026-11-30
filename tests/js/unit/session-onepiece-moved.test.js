/*
 * Les cartes déplacées par un effet, à l'écran (one-piece E6/4.13) : un rang imposé où un effet travaille sert ses
 * cartes dans l'ordre d'`EffectCards` (E5/4.20) — `reveal`, chaque carte (`ko`, le `don` de ses DON!!, son `move`), les
 * cartes reposées dans leur deck, `flip`, `shuffle`. Pour chaque verbe : la suite de primitives attendue, vue par les
 * deux sièges et pour chaque visibilité, puis la pose en dernier — l'état posé après animation est le rendu direct.
 *
 * Les formes sont celles des exemples servis de la fiche E5/4.20 (rang 220 de la graine 7, le K.O. d'`OP09-090`, la
 * recherche d'`OP17-089`, le jeu par effet d'`EB05-016`, la Vie d'`OP17-112`), réduites à ce qu'on éprouve. Le DOM
 * n'est pas ici : l'e2e `session-onepiece-moved.spec.js` le tient.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { KNOWN_UNPLAYED, MOVE_KINDS, planStep, playStep } from '../../../public/js/session-onepiece/board-step.js';
import { groupsOf } from '../../../public/js/session-onepiece/board-moved.js';
import { handDelta } from '../../../public/js/session-onepiece/board-moved-anim.js';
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

const card = (id, number, extra = {}) => ({ id, card: number, arrived: 0, ...extra });
const hiddenCards = (seat, zone, n) => Array.from({ length: n }, (_, i) => ({ id: `s${seat}-${zone}-0${i}`,
    hidden: true }));
const mv = (id, from, to, extra = {}) => ({ kind: 'move', card: id, from: { seat: from[0], zone: from[1] },
    to: { seat: to[0], zone: to[1] }, faceDown: false, ...extra });

/**
 * Le rang reçu, servi au siège `forSeat` (0 le joueur, 1 le CPU) : chaque siège a son Leader ; `zones` remplace, par
 * siège, les zones servies — la main et la Vie de l'autre siège cachées, comme le serveur les sert.
 */
function served({ forSeat = 0, step, zones = [{}, {}], turn = 5, kind = 'imposed' } = {}) {
    const seat = (position) => ({ seat: position, don: [],
        zones: { deck: [], hand: [], trash: [], stage: [], character: [], life: [],
            leader: [card(`s${position}-c00`, position === 0 ? 'OP16-001' : 'OP15-001')], ...zones[position] } });

    return {
        sequence: step.sequence,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat,
            sequence: step.sequence,
            state: { turn, phase: 'main', activeSeat: 0, firstPlayer: 0, battle: null, seats: [seat(0), seat(1)] },
            awaiting: null, advance: true, outcome: null, step: { kind, seat: null, ...step }, journal: [],
            legalActions: [], derived: {},
        },
    };
}

function plan(data) {
    const model = readBoard(data, data.projection.forSeat);

    return planStep(readStep(data), model, model.viewer);
}

const ops = (beats) => beats.map((beat) => beat.map((call) => call.op));

function recorder() {
    const calls = [];
    const note = (name) => (call) => { calls.push(name === 'log' ? ['log'] : [name, call?.op ?? null]); };
    const names = ['shuffle', 'banner', 'phase', 'enter', 'leave', 'move', 'count', 'don', 'ready', 'no_draw',
        'expire', 'score', 'rest', 'attack', 'power', 'present', 'band', 'clash', 'life', 'ko', 'trigger', 'release',
        'shown', 'end', 'effect', 'waiting', 'mill', 'reveal', 'flip', 'log', 'error'];

    return { calls, prims: { ...Object.fromEntries(names.map((name) => [name, note(name)])),
        pose: () => calls.push(['pose']) } };
}

/* --------------------------------------------------------------------------------------------------------- tests */

test('le vocabulaire : `ko`, `reveal` et `flip` (E5/4.20) se jouent ; `choose` se joue depuis la 4.16', () => {
    for (const kind of ['ko', 'reveal', 'flip']) {
        assert.ok(MOVE_KINDS.includes(kind), kind);
    }
    // `cost` et `mark` (E5/4.21) se jouent depuis la 4.14.
    // `choose` (E5/4.23) se joue depuis la 4.16 : la liste est vide.
    assert.deepEqual(KNOWN_UNPLAYED, []);
});

test('5.1.1 piocher par un effet : deck → main en lot, de face pour le joueur, de dos chez l’adversaire', () => {
    const step = { sequence: 40, moves: [mv('s0-c30', [0, 'deck'], [0, 'hand']), mv('s0-c31', [0, 'deck'], [0, 'hand'])] };
    const mine = plan(served({ step, zones: [{ hand: [card('s0-c30', 'OP09-090'), card('s0-c31', 'OP15-020')] }, {}] }));
    assert.deepEqual(ops(mine), [['enter', 'enter']], 'un temps : le lot');
    assert.deepEqual(mine[0].map((call) => [call.card.number, call.card.faceDown, call.index]),
        [['OP09-090', false, 0], ['OP15-020', false, 1]]);

    const hidden = { sequence: 40, moves: [mv('s0-hand-05', [0, 'deck'], [0, 'hand'], { hidden: true }),
        mv('s0-hand-06', [0, 'deck'], [0, 'hand'], { hidden: true })] };
    const theirs = plan(served({ forSeat: 1, step: hidden, zones: [{ hand: hiddenCards(0, 'hand', 7) }, {}] }));
    assert.deepEqual(ops(theirs), [['enter', 'enter']]);
    assert.ok(theirs[0].every((call) => call.card.faceDown && call.card.number === null), 'le privé reste privé');
});

test('5.1.8 chercher puis mélanger : la carte montrée au panneau, deck → main, puis le mélange — aux deux sièges', () => {
    const reveal = { kind: 'reveal', seat: 1, cards: [{ card: 's1-c18', number: 'OP17-089' }] };
    const mine = plan(served({ forSeat: 1, zones: [{}, { hand: [card('s1-c18', 'OP17-089')] }], step: { sequence: 37,
        moves: [reveal, mv('s1-c18', [1, 'deck'], [1, 'hand']), { kind: 'shuffle', seat: 1, zone: 'deck' }] } }));
    assert.deepEqual(ops(mine), [['reveal'], ['enter'], ['shuffle']]);
    assert.deepEqual(mine[0][0].cards, [{ id: 's1-c18', number: 'OP17-089' }], 'l’identité et le numéro SERVIS');
    assert.equal(mine[1][0].card.faceDown, false);

    // Servi au joueur (siège 0) : la même carte révélée, puis elle entre DE DOS dans la main adverse (`hidden`).
    const theirs = plan(served({ zones: [{}, { hand: hiddenCards(1, 'hand', 10) }], step: { sequence: 37, moves: [
        reveal, mv('s1-hand-09', [1, 'deck'], [1, 'hand'], { hidden: true }),
        { kind: 'shuffle', seat: 1, zone: 'deck' }] } }));
    assert.deepEqual(ops(theirs), [['reveal'], ['enter'], ['shuffle']]);
    assert.deepEqual(theirs[0][0].cards, [{ id: 's1-c18', number: 'OP17-089' }], 'révélée à tous');
    assert.deepEqual([theirs[1][0].card.faceDown, theirs[1][0].card.number], [true, null]);
});

test('5.1.9 révéler : une carte sans numéro servi n’est pas montrée ; les cartes d’un même `reveal` font un temps', () => {
    const step = { sequence: 50, moves: [{ kind: 'reveal', seat: 0, cards: [{ card: 's0-c40', number: 'OP09-090' },
        { card: 's0-c41', number: 'OP15-020' }] }] };
    assert.deepEqual(ops(plan(served({ step }))), [['reveal']]);
    assert.equal(plan(served({ step }))[0][0].cards.length, 2);
    const blank = { sequence: 50, moves: [{ kind: 'reveal', seat: 0, cards: [{ card: 's0-c40' }] }] };
    assert.deepEqual(plan(served({ step: blank })), []);
});

test('5.1.4 défausser du dessus du deck : chaque carte née de dos sur le deck, retournée au Trash, en lot', () => {
    const step = { sequence: 60, moves: [mv('s1-c20', [1, 'deck'], [1, 'trash']), mv('s1-c21', [1, 'deck'], [1, 'trash'])] };
    const trash = [card('s1-c20', 'OP09-090'), card('s1-c21', 'OP15-020')];
    for (const forSeat of [0, 1]) {
        const beats = plan(served({ forSeat, step, zones: [{}, { trash }] }));
        assert.deepEqual(ops(beats), [['mill', 'mill']], `siège ${forSeat}`);
        assert.deepEqual(beats[0].map((call) => [call.card.number, call.index]), [['OP09-090', 0], ['OP15-020', 1]],
            'le Trash est vu des deux sièges : la carte s’y retourne à son numéro');
    }
});

test('5.1.3 l’adversaire défausse par un effet : la carte part de sa place, se retourne en route — sans « En jeu »', () => {
    const step = { sequence: 61, moves: [mv('s1-c22', [1, 'hand'], [1, 'trash'], { revealed: 's1-hand-03' })] };
    const beats = plan(served({ step, zones: [{}, { hand: hiddenCards(1, 'hand', 4), trash: [card('s1-c22',
        'OP09-090')] }] }));
    assert.deepEqual(ops(beats), [['leave']], 'un départ, jamais le `present` du Contre');
    assert.deepEqual(beats[0][0].card, { id: 's1-c22', hidden: false, at: 3, reveal: 'OP09-090' });
    // Le même départ hors d'un rang imposé (le Contre, l'Événement) passe toujours par « En jeu » (4.8, 4.19).
    const counter = plan(served({ kind: 'counter', step, zones: [{}, { trash: [card('s1-c22', 'OP09-090')] }] }));
    assert.deepEqual(ops(counter), [['present']]);
});

test('5.1.10 reprendre du Trash : Trash → main, de face pour le joueur, de dos chez l’adversaire', () => {
    const step = { sequence: 62, moves: [mv('s0-c09', [0, 'trash'], [0, 'hand'])] };
    const mine = plan(served({ step, zones: [{ hand: [card('s0-c09', 'OP09-090')] }, {}] }));
    assert.deepEqual([ops(mine), mine[0][0].card.faceDown, mine[0][0].card.number], [[['enter']], false, 'OP09-090']);
    const theirs = plan(served({ forSeat: 1, step, zones: [{ hand: hiddenCards(0, 'hand', 1) }, {}] }));
    assert.equal(theirs[0][0].card.faceDown, true, 'dans la main adverse, elle se cache');
});

test('5.2.1 K.O. par un effet, la carte portant huit DON!! : un seul temps — le tampon, et ses DON!! en même temps', () => {
    const moves = [{ kind: 'ko', card: 's1-c08' },
        { kind: 'don', seat: 1, count: 8, from: 'given', to: 'rested', card: 's1-c08' },
        mv('s1-c08', [1, 'character'], [1, 'trash'])];
    for (const forSeat of [0, 1]) {
        const beats = plan(served({ forSeat, step: { sequence: 229, moves },
            zones: [{}, { trash: [card('s1-c08', 'EB05-033')] }] }));
        assert.deepEqual(ops(beats), [['ko']], `siège ${forSeat} : identique pour tous les lecteurs`);
        const [ko] = beats[0];
        assert.deepEqual([ko.card.id, ko.from.zone, ko.to.zone], ['s1-c08', 'character', 'trash']);
        assert.deepEqual(ko.returning, { op: 'don', seat: 1, count: 8, from: 'given', to: 'rested', card: 's1-c08' });
    }
});

test('5.2.6 défausser un Personnage du terrain : un simple départ, sans tampon — c’est le `ko` servi qui les distingue', () => {
    const step = { sequence: 70, moves: [mv('s1-c08', [1, 'character'], [1, 'trash'])] };
    const beats = plan(served({ step, zones: [{}, { trash: [card('s1-c08', 'EB05-033')] }] }));
    assert.deepEqual(ops(beats), [['leave']]);
    assert.equal(beats[0][0].flip, false);
});

test('5.2.4 renvoyer en main : terrain → main de son propriétaire, retournée chez l’adversaire ; ses DON!! en même temps', () => {
    const moves = [{ kind: 'don', seat: 1, count: 2, from: 'given', to: 'rested', card: 's1-c05' },
        mv('s1-c05', [1, 'character'], [1, 'hand'])];
    const mine = plan(served({ step: { sequence: 71, moves }, zones: [{}, { hand: hiddenCards(1, 'hand', 3) }] }));
    assert.deepEqual(ops(mine), [['move']], 'un temps : le départ et ses DON!! (5.3.9)');
    assert.equal(mine[0][0].flip, true, 'le joueur ne la voit plus dans la main adverse');
    assert.equal(mine[0][0].returning.count, 2);

    const theirs = plan(served({ forSeat: 1, step: { sequence: 71, moves },
        zones: [{}, { hand: [card('s1-c05', 'OP09-090')] }] }));
    assert.deepEqual([ops(theirs), theirs[0][0].flip], [[['move']], false], 'son propriétaire la voit');

    // Hors d'un rang imposé (le sixième Personnage, 4.11), la DON!! revient avant le départ, comme avant.
    const sixth = plan(served({ kind: 'discard_character', step: { sequence: 71, moves },
        zones: [{}, { hand: hiddenCards(1, 'hand', 3) }] }));
    assert.deepEqual(ops(sixth), [['don'], ['move']]);
});

test('5.2.5 et 5.1.7 sous le deck : la carte se retourne en route, `position` servie ; reposées, la position seule', () => {
    const step = { sequence: 72, moves: [mv('s1-c05', [1, 'character'], [1, 'deck'], { faceDown: true,
        position: 'bottom' })] };
    const beats = plan(served({ step }));
    assert.deepEqual(ops(beats), [['leave']]);
    assert.deepEqual([beats[0][0].flip, beats[0][0].position], [true, 'bottom']);

    // Le rang 220 de la graine 7 : trois cartes du deck reposées au-dessous, vues par le siège 1 puis le siège 0.
    const reposed = { sequence: 220, moves: [mv('s1-c14', [1, 'deck'], [1, 'deck'], { faceDown: true,
        position: 'bottom' }), mv('s1-deck-28', [1, 'deck'], [1, 'deck'], { hidden: true, faceDown: true,
        position: 'bottom' })] };
    const kept = plan(served({ step: reposed }));
    assert.deepEqual(ops(kept), [['count', 'count']], 'un temps, sans voyage : la carte reste dans son deck');
    assert.ok(kept[0].every((call) => call.position === 'bottom'));
});

test('5.2.9 jouer par un effet : la main → le terrain, `[Jouée]` marquée ; du Trash, posée épuisée (`rested`)', () => {
    const fromHand = { sequence: 106, moves: [mv('s1-c02', [1, 'hand'], [1, 'character'], { revealed: 's1-hand-00' }),
        { kind: 'effect', seat: 1, card: 's1-c02', effect: 't0', window: 'on_play', outcome: 'executed' }] };
    const beats = plan(served({ step: fromHand, zones: [{}, { character: [card('s1-c02', 'OP09-106', { arrived: 5 })],
        hand: hiddenCards(1, 'hand', 2) }] }));
    assert.deepEqual(ops(beats), [['move'], ['effect']], 'l’arrivée, puis son `[Jouée]` qui s’illumine');
    assert.deepEqual([beats[0][0].card.at, beats[0][0].card.reveal, beats[0][0].played], [0, 'OP09-106', true]);

    const fromTrash = { sequence: 107, moves: [mv('s0-c07', [0, 'trash'], [0, 'character'], { rested: true })] };
    const rested = plan(served({ step: fromTrash, zones: [{ character: [card('s0-c07', 'OP15-020',
        { arrived: 5, state: 'rested' })] }, {}] }));
    assert.deepEqual(ops(rested), [['enter']]);
    assert.deepEqual([rested[0][0].rested, rested[0][0].played, rested[0][0].card.number], [true, true, 'OP15-020']);
});

test('5.4.1 une carte du deck ajoutée à la Vie : de dos, sur le dessus, puis le score servi', () => {
    const step = { sequence: 204, moves: [mv('s1-life-00', [1, 'deck'], [1, 'life'], { hidden: true, faceDown: true,
        position: 'top' })] };
    const beats = plan(served({ step, zones: [{}, { life: hiddenCards(1, 'life', 4) }] }));
    assert.deepEqual(ops(beats), [['enter'], ['score']]);
    assert.deepEqual([beats[0][0].card.faceDown, beats[0][0].position, beats[1][0].n], [true, 'top', 4]);
});

test('5.4.3 et 5.4.4 la Vie prise ou défaussée par un effet : la primitive de la Vie, puis le score', () => {
    const take = { sequence: 80, moves: [mv('s0-c33', [0, 'life'], [0, 'hand'])] };
    const beats = plan(served({ step: take, zones: [{ hand: [card('s0-c33', 'OP09-090')],
        life: hiddenCards(0, 'life', 2) }, {}] }));
    assert.deepEqual(ops(beats), [['life'], ['score']]);
    const trashed = { sequence: 81, moves: [mv('s1-c34', [1, 'life'], [1, 'trash'])] };
    assert.deepEqual(ops(plan(served({ step: trashed, zones: [{}, { trash: [card('s1-c34', 'OP09-090')] }] }))),
        [['life'], ['score']]);
});

test('5.4.7 jouer depuis la Vie : la carte part de sa place, se retourne à l’arrivée sur le terrain', () => {
    const step = { sequence: 82, moves: [mv('s1-c35', [1, 'life'], [1, 'character'], { revealed: 's1-life-01' })] };
    const beats = plan(served({ step, zones: [{}, { character: [card('s1-c35', 'OP09-090', { arrived: 5 })],
        life: hiddenCards(1, 'life', 2) }] }));
    assert.deepEqual(ops(beats), [['move']]);
    assert.deepEqual([beats[0][0].card.at, beats[0][0].card.reveal, beats[0][0].from.zone], [1, 'OP09-090', 'life']);
});

test('5.4.5 et `flip` : la carte se retourne sur place — face visible avec son numéro servi, cachée sans', () => {
    const up = { sequence: 90, moves: [{ kind: 'flip', card: 's0-c40', faceUp: true }] };
    const beats = plan(served({ step: up, zones: [{ life: [card('s0-c40', 'OP09-090')] }, {}] }));
    assert.deepEqual(beats, [[{ op: 'flip', card: { id: 's0-c40', number: 'OP09-090' }, faceUp: true, index: 0 }]]);
    const down = { sequence: 91, moves: [{ kind: 'flip', card: 's0-c40', faceUp: false }] };
    assert.deepEqual(plan(served({ step: down }))[0][0].card, { id: 's0-c40', number: null });
});

test('un rang `partial` : aucune carte ne voyage, aucun K.O. ni aucune révélation ne se joue', () => {
    const step = { sequence: 92, partial: true, moves: [{ kind: 'reveal', seat: 0, cards: [{ card: 's0-c40',
        number: 'OP09-090' }] }, { kind: 'ko', card: 's1-c08' }, mv('s1-c08', [1, 'character'], [1, 'trash']),
    { kind: 'flip', card: 's0-c41', faceUp: false }, mv('s0-c42', [0, 'deck'], [0, 'trash'])] };
    assert.deepEqual(plan(served({ step })), []);
});

test('le regroupement suit l’ordre servi : le `don` et le `move` de LA carte du `ko`, jamais ceux d’une autre', () => {
    const read = readStep(served({ step: { sequence: 93, moves: [{ kind: 'ko', card: 's1-c08' },
        { kind: 'don', seat: 1, count: 1, from: 'given', to: 'rested', card: 's1-c09' },
        mv('s1-c09', [1, 'character'], [1, 'trash']), mv('s1-c08', [1, 'character'], [1, 'trash'])] } }));
    const { absorbed, groups } = groupsOf(read.moves, read.kind);
    assert.deepEqual([...absorbed].sort(), [1, 3]);
    assert.equal(groups.get(0).move.card, 's1-c08');
    assert.equal(groups.get(0).don, null);
    assert.equal(groups.get(2).don.card, 's1-c09', 'l’autre carte part avec ses DON!!, dans son temps');
});

test('la barre de la main suit le trajet : +1 vers la main, −1 depuis elle, rien d’une main à la même', () => {
    const route = (from, to) => ({ from: { seat: 0, zone: from }, to: { seat: 0, zone: to } });
    assert.equal(handDelta(route('deck', 'hand'), 0), 1);
    assert.equal(handDelta(route('hand', 'trash'), 0), -1);
    assert.equal(handDelta(route('hand', 'hand'), 0), 0);
    assert.equal(handDelta(route('deck', 'hand'), 1), 0, 'l’autre siège ne bouge pas');
});

test('un rang joué : chaque temps dans l’ordre servi, puis la pose — l’état posé est le rendu direct', async () => {
    const data = served({ zones: [{ hand: [card('s0-c18', 'OP17-089')] }, { trash: [card('s1-c08', 'EB05-033')] }],
        step: { sequence: 95, moves: [{ kind: 'reveal', seat: 0, cards: [{ card: 's0-c18', number: 'OP17-089' }] },
            { kind: 'ko', card: 's1-c08' }, mv('s1-c08', [1, 'character'], [1, 'trash']),
            mv('s0-c18', [0, 'deck'], [0, 'hand']), { kind: 'flip', card: 's0-c00', faceUp: false },
            { kind: 'shuffle', seat: 0, zone: 'deck' }] } });
    const { calls, prims } = recorder();
    await playStep(readStep(data), readBoard(data, 0), 0, [], prims);
    assert.deepEqual(calls, [['reveal', 'reveal'], ['ko', 'ko'], ['enter', 'enter'], ['flip', 'flip'],
        ['shuffle', 'shuffle'], ['pose']]);
});

test('les textes neufs ont leur forme dans les deux langues', () => {
    assert.equal(EN.text('in_play.reveal'), 'Revealed');
    assert.equal(FR.text('in_play.reveal'), 'Révélée');
    assert.deepEqual([EN.text('deck.placed_top'), EN.text('deck.placed_bottom')], ['Top of deck', 'Bottom of deck']);
    assert.deepEqual([FR.text('deck.placed_top'), FR.text('deck.placed_bottom')], ['Dessus du deck',
        'Dessous du deck']);
});
