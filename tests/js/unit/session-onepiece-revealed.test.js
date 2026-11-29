/*
 * La carte révélée part de sa zone et va du panneau à la main (one-piece E6/4.13.1, ADR 0457 points 2 et 3) : tout
 * `reveal` sert `from: {seat, zone}` (E5/4.20.1, `state.md#recherche-revelee`), et le `reveal` d'une recherche précède
 * le `move` de sa carte vers la main sous le MÊME nom de carte — l'identité pour son propriétaire, la place de main
 * pour l'autre siège. L'écran compare deux noms servis, rien d'autre : la zone servie suivie, le lien suivi, et sans
 * `from` ni lien le geste de la 4.13.
 *
 * Les formes sont celles de l'exemple réel de la fiche E5/4.20.1 (`black_teach / koala` #1, rang 37, `[Jouée]`
 * d'`OP17-089`, la carte `s1-c18` — `OP17-083` — du siège 1), réduites à ce qu'on éprouve. Le DOM n'est pas ici.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { readBoard, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { planStep, playStep } from '../../../public/js/session-onepiece/board-step.js';
import { groupsOf } from '../../../public/js/session-onepiece/board-moved.js';

const card = (id, number, extra = {}) => ({ id, card: number, arrived: 0, ...extra });
const hiddenCards = (seat, zone, n) => Array.from({ length: n }, (_, i) => ({ id: `s${seat}-${zone}-${String(i)
    .padStart(2, '0')}`, hidden: true }));
const mv = (id, from, to, extra = {}) => ({ kind: 'move', card: id, from: { seat: from[0], zone: from[1] },
    to: { seat: to[0], zone: to[1] }, faceDown: false, ...extra });
const reveal = (name, from = { seat: 1, zone: 'deck' }, number = 'OP17-083') => ({ kind: 'reveal', seat: 1,
    ...(from ? { from } : {}), cards: [{ card: name, ...(number ? { number } : {}) }] });
const SHUFFLE = { kind: 'shuffle', seat: 1, zone: 'deck' };

/** Le rang reçu, servi au siège `forSeat` : `zones` remplace, par siège, les zones servies. */
function served({ forSeat = 0, step, zones = [{}, {}] } = {}) {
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
            state: { turn: 5, phase: 'main', activeSeat: 1, firstPlayer: 0, battle: null, seats: [seat(0), seat(1)] },
            awaiting: null, advance: true, outcome: null, step: { kind: 'imposed', seat: null, ...step }, journal: [],
            legalActions: [], derived: {},
        },
    };
}

function plan(data) {
    const model = readBoard(data, data.projection.forSeat);

    return planStep(readStep(data), model, model.viewer);
}

const ops = (beats) => beats.map((beat) => beat.map((call) => call.op));

/** Le rang 37 de l'exemple, vu par son propriétaire (siège 1) : l'identité dans le `reveal` et dans le `move`. */
const OWNER = served({ forSeat: 1, zones: [{ hand: hiddenCards(0, 'hand', 5) }, { hand: [card('s1-c18', 'OP17-083')] }],
    step: { sequence: 37, moves: [reveal('s1-c18'), mv('s1-c18', [1, 'deck'], [1, 'hand']), SHUFFLE] } });

/** Le même rang vu par le joueur (siège 0) : la place de main `s1-hand-09`, le `move` caché. */
const OTHER = served({ zones: [{}, { hand: hiddenCards(1, 'hand', 10) }], step: { sequence: 37, moves: [
    reveal('s1-hand-09'), mv('s1-hand-09', [1, 'deck'], [1, 'hand'], { hidden: true }), SHUFFLE] } });

/* --------------------------------------------------------------------------------------------------------- tests */

test('la zone servie : le `reveal` porte `from`, la main adverse comprise ; sans `from`, aucun (le deck, 4.13)', () => {
    const fromHand = served({ zones: [{}, { hand: hiddenCards(1, 'hand', 4) }], step: { sequence: 50, moves: [
        reveal('s1-hand-03', { seat: 1, zone: 'hand' })] } });
    const [[call]] = plan(fromHand);
    assert.deepEqual(call, { op: 'reveal', seat: 1, from: { seat: 1, zone: 'hand' },
        cards: [{ id: 's1-hand-03', number: 'OP17-083' }], index: 0 });

    const bare = served({ step: { sequence: 50, moves: [reveal('s1-c18', null)] } });
    assert.equal(plan(bare)[0][0].from, null, 'non servie : `board-moved-anim.js` prend le deck de son siège');
});

test('5.1.8 le lien, chez le propriétaire : la carte montrée va du panneau à sa main, sans `enter` depuis le deck', () => {
    const beats = plan(OWNER);
    assert.deepEqual(ops(beats), [['reveal'], ['shuffle']], 'le `move` relié est absorbé par le `reveal`');
    assert.deepEqual(beats[0][0].from, { seat: 1, zone: 'deck' });
    assert.deepEqual(beats[0][0].cards, [{ id: 's1-c18', number: 'OP17-083', to: { seat: 1, zone: 'hand' },
        faceDown: false }]);
});

test('5.1.8 le lien, chez l’autre siège : la place de main servie aux deux, la carte se retourne en entrant', () => {
    const beats = plan(OTHER);
    assert.deepEqual(ops(beats), [['reveal'], ['shuffle']]);
    assert.deepEqual(beats[0][0].cards, [{ id: 's1-hand-09', number: 'OP17-083', to: { seat: 1, zone: 'hand' },
        faceDown: true }], 'révélée à tous au panneau, de dos dans la main adverse');
});

test('sans lien : deux noms différents, le geste de la 4.13 — montrée, rendue, puis piochée de dos', () => {
    const step = { sequence: 37, moves: [reveal('s1-c18'), mv('s1-hand-09', [1, 'deck'], [1, 'hand'],
        { hidden: true }), SHUFFLE] };
    const beats = plan(served({ zones: [{}, { hand: hiddenCards(1, 'hand', 10) }], step }));
    assert.deepEqual(ops(beats), [['reveal'], ['enter'], ['shuffle']]);
    assert.deepEqual(beats[0][0].cards, [{ id: 's1-c18', number: 'OP17-083' }], 'aucune destination');
    assert.deepEqual([beats[1][0].card.faceDown, beats[1][0].card.number], [true, null]);
});

test('sans `from` servi, le même nom ne relie rien : le geste de la 4.13', () => {
    const step = { sequence: 37, moves: [reveal('s1-c18', null), mv('s1-c18', [1, 'deck'], [1, 'hand']), SHUFFLE] };
    const beats = plan(served({ forSeat: 1, zones: [{}, { hand: [card('s1-c18', 'OP17-083')] }], step }));
    assert.deepEqual(ops(beats), [['reveal'], ['enter'], ['shuffle']]);
    assert.equal(beats[0][0].cards[0].to, undefined);
});

test('le lien ne vaut que vers une main, depuis la zone servie : un autre trajet du même nom reste le sien', () => {
    const toTrash = { sequence: 38, moves: [reveal('s1-c18'), mv('s1-c18', [1, 'deck'], [1, 'trash'])] };
    const trash = [card('s1-c18', 'OP17-083')];
    assert.deepEqual(ops(plan(served({ forSeat: 1, zones: [{}, { trash }], step: toTrash }))), [['reveal'], ['mill']]);

    const elsewhere = { sequence: 39, moves: [reveal('s1-c18', { seat: 1, zone: 'hand' }),
        mv('s1-c18', [1, 'trash'], [1, 'hand'])] };
    const hand = [card('s1-c18', 'OP17-083')];
    assert.deepEqual(ops(plan(served({ forSeat: 1, zones: [{}, { hand }], step: elsewhere }))),
        [['reveal'], ['enter']], 'parti d’une autre zone que `from` : pas la carte révélée');
});

test('une carte sans numéro servi n’est pas montrée, donc ne relie rien : son `move` se joue', () => {
    const step = { sequence: 40, moves: [reveal('s1-hand-09', { seat: 1, zone: 'deck' }, null),
        mv('s1-hand-09', [1, 'deck'], [1, 'hand'], { hidden: true })] };
    assert.deepEqual(ops(plan(served({ zones: [{}, { hand: hiddenCards(1, 'hand', 10) }], step }))), [['enter']]);
});

test('le regroupement : le `reveal` garde son `move` relié par son nom, le rang du `move` est absorbé', () => {
    const read = readStep(OTHER);
    const { absorbed, groups } = groupsOf(read.moves, read.kind);
    assert.deepEqual([...absorbed], [1]);
    assert.equal(groups.get(0).links.get('s1-hand-09').card, 's1-hand-09');
});

test('un rang joué avec le lien : le `reveal`, le mélange, puis la pose — l’état posé est le rendu direct', async () => {
    for (const data of [OWNER, OTHER]) {
        const calls = [];
        const note = (name) => (call) => { calls.push([name, call?.op ?? null]); };
        const prims = { ...Object.fromEntries(['reveal', 'enter', 'shuffle', 'log', 'error'].map((name) => [name,
            note(name)])), pose: () => calls.push(['pose']) };
        await playStep(readStep(data), readBoard(data, data.projection.forSeat), data.projection.forSeat, [], prims);
        assert.deepEqual(calls, [['reveal', 'reveal'], ['shuffle', 'shuffle'], ['pose']]);
    }
});
