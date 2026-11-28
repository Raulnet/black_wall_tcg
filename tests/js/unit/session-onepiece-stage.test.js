/*
 * Jouer un Lieu et le sixième Personnage à l'écran (one-piece E6/4.11) : un Lieu offert est jouable, au clic et au
 * glisser vers l'emplacement de Lieu (vide ou occupé) ou le panneau ; ses rangs (E5/4.17) donnent le paiement,
 * l'ancien Lieu au Trash par un simple trajet, puis la pose ; la demande `discard_character` (E5/4.18) est posée — la
 * Demande, les Personnages offerts ; la carte payée au panneau depuis la 4.31 — et son rang joue la défausse en `leave`, JAMAIS en `ko`,
 * puis la pose de la carte payée ; les mêmes gestes de l'adversaire par leurs mouvements. Chaque pas finit par `pose` :
 * l'état posé après l'animation est celui du rendu direct. Les formes sont celles que le serveur sert (`state.md#step`),
 * réduites à ce qu'on éprouve ; le DOM est tenu par l'e2e `session-onepiece-stage.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readJournal, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { askHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { planStep, playStep } from '../../../public/js/session-onepiece/board-step.js';
import { PAYING, STAGE_KIND, UNPLAYABLE, handMarks, playDrag, playKind, playLabel, playOffers } from
    '../../../public/js/session-onepiece/board-character.js';
import { discardAskHtml, discardOffers, waitingCard } from '../../../public/js/session-onepiece/board-discard.js';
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

const CATALOGUE = {
    'OP16-001': { name: 'Ace', category: 'leader', life: 5, power: 5000 },
    'OP16-046': { name: 'Jinbe', category: 'personnage', cost: 5, power: 6000 },
    'OP09-090': { name: 'Marco', category: 'personnage', cost: 2, power: 3000 },
    'OP09-096': { name: 'Fire Fist', category: 'evenement', cost: 1 },
    'OP16-021': { name: 'Moby Dick', category: 'lieu', cost: 1 },
};

const card = (id, number, arrived = 0) => ({ id, card: number, arrived });
const action = (kind, target) => ({ id: target ? `${kind}:${target}` : kind, kind, designates: target ? [target] : [],
    value: null });
const don = (seat, i, state) => ({ id: `s${seat}-d0${i}`, state });

/** Cinq Personnages du siège 0 (`s0-c20` à `s0-c24`), Marco sur le deuxième portant deux DON!! données. */
const FIVE = [0, 1, 2, 3, 4].map((i) => ({ ...card(`s0-c2${i}`, 'OP09-090', 3), state: 'active' }));

/** Un état du tour 5 servi au siège 0 : sa main en clair (Jinbe, Marco, un Événement, Moby Dick). */
function served({ awaiting = { kind: 'main', seat: 0 }, legalActions = [], step = null, journal = [],
    characters = [[], []], stage = [[], []], hand = null, turn = 5, battle = null } = {}) {
    const mine = hand ?? [card('s0-c10', 'OP16-046'), card('s0-c11', 'OP09-090'), card('s0-c12', 'OP09-096'),
        card('s0-c13', 'OP16-021')];
    const seat = (position, zones) => ({
        seat: position,
        zones: { deck: [], hand: [], trash: [], leader: [card(`s${position}-c00`, 'OP16-001')],
            character: characters[position], stage: stage[position], life: [], ...zones },
        don: [1, 2, 3, 4, 5].map((i) => don(position, i, 'active')),
    });

    return {
        sequence: step?.sequence ?? 30,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat: 0,
            sequence: step?.sequence ?? 30,
            state: { turn, phase: 'main', activeSeat: 0, firstPlayer: 1, battle,
                seats: [seat(0, { hand: mine }), seat(1, { hand: [{ id: 's1-hand-00', hidden: true },
                    { id: 's1-hand-01', hidden: true }] })] },
            awaiting, advance: false, outcome: null, step, journal, legalActions, derived: {}, payment: null,
        },
    };
}

const plan = (data) => {
    const model = readBoard(data, 0);

    return planStep(readStep(data), model, model.viewer);
};
const ops = (data) => plan(data).map((beat) => beat.map((call) => call.op));

function recorder() {
    const calls = [];
    const note = (name) => (call) => {
        calls.push(name === 'log' ? ['log', call.map((line) => line.id)] : [name, call?.op ?? null]);
    };
    const names = ['shuffle', 'banner', 'phase', 'enter', 'leave', 'move', 'count', 'don', 'ready', 'no_draw', 'expire',
        'score', 'rest', 'attack', 'power', 'present', 'band', 'clash', 'life', 'ko', 'log', 'error'];

    return { calls, prims: { ...Object.fromEntries(names.map((name) => [name, note(name)])),
        pose: () => calls.push(['pose']) } };
}

const dons = (seat, count) => ({ kind: 'don', seat, count, from: 'active', to: 'rested', card: null });
const move = (id, from, to, extra = {}) => ({ kind: 'move', card: id, from, to, faceDown: false, ...extra });

test('un Lieu offert est jouable — un Événement offert aussi depuis la 4.19 ; son genre de geste est `stage`', () => {
    const offer = [action('play_card', 's0-c10'), action('play_card', 's0-c12'), action('play_card', 's0-c13'),
        action('end_main_phase', null)];
    const model = readBoard(served({ legalActions: offer }), 0);
    const offers = playOffers(model.actions, model.seats[0].hand.cards, CATALOGUE);
    assert.deepEqual([...offers.keys()], ['s0-c10', 's0-c12', 's0-c13']);
    assert.equal(playKind(model.seats[0].hand.cards[3], CATALOGUE), STAGE_KIND);
    assert.equal(playKind(model.seats[0].hand.cards[2], CATALOGUE), 'event', 'l’Événement : E6/4.19');
    assert.deepEqual(handMarks(model, CATALOGUE), { 's0-c11': UNPLAYABLE });
});

test('le glisser d’un Lieu : l’emplacement de Lieu (vide ou occupé) et le panneau, « Play the Stage » ; aucun rang', () => {
    const [moby, jinbe, slotA, stage, panel] = [{ id: 's0-c13' }, { id: 's0-c10' }, { s: 'a' }, { st: 1 }, { p: 1 }];
    const sent = [];
    const offers = new Map([['s0-c13', 'play_card:s0-c13'], ['s0-c10', 'play_card:s0-c10']]);
    const gesture = playDrag({ offers, idOf: (el) => el.id, kindOf: (el) => (el === moby ? STAGE_KIND : 'character'),
        slots: () => [slotA], stage: () => stage, panel, label: (kind) => playLabel(EN, kind),
        drop: (answer) => sent.push(answer) });
    assert.equal(gesture.kindOf(moby), STAGE_KIND);
    assert.deepEqual(gesture.targets(moby), [stage, panel], 'jamais un emplacement de Personnage');
    assert.equal(gesture.label(moby, STAGE_KIND), 'Play the Stage');
    assert.equal(playLabel(FR, STAGE_KIND), 'Poser le Lieu');
    gesture.onDrop(moby, stage, STAGE_KIND, 'back');
    assert.deepEqual(sent, [{ actionId: 'play_card:s0-c13', card: moby, slot: null, back: 'back' }]);
    assert.deepEqual(gesture.targets(jinbe), [slotA, panel], 'un Personnage garde les siennes');
    assert.equal(gesture.label(jinbe, 'character'), 'Play here');
    let backed = 0;
    gesture.targets(moby);
    gesture.onDrop(moby, slotA, STAGE_KIND, () => { backed += 1; });
    assert.equal(backed, 1, 'lâché sur un emplacement de Personnage, le Lieu revient');
});

/** Le rang d'un Lieu joué (E5/4.17), sur une zone vide ou en remplaçant `s{seat}-c50`. */
function playedStage({ seat = 0, replaces = false, revealed = null } = {}) {
    const moves = [dons(seat, 1)];
    if (replaces) {
        moves.push(move(`s${seat}-c50`, { seat, zone: 'stage' }, { seat, zone: 'trash' }));
    }
    moves.push(move(`s${seat}-c13`, { seat, zone: 'hand' }, { seat, zone: 'stage' }, revealed ? { revealed } : {}));
    const stage = [[], []];
    stage[seat] = [{ ...card(`s${seat}-c13`, 'OP16-021', 5), state: 'active' }];
    const journal = [{ id: '72:0', sequence: 72, turn: 5, seat, key: 'main.play_stage',
        text: `Player ${seat + 1} play Moby Dick (1)` }];

    return served({ step: { sequence: 72, kind: 'play_card', seat, moves }, stage, journal,
        hand: [card('s0-c11', 'OP09-090')] });
}

test('jouer un Lieu (3.6) : le paiement, puis la pose sur la zone de Lieu avec sa marque, la ligne, la pose', async () => {
    const data = playedStage();
    assert.deepEqual(ops(data), [['don'], ['move']]);
    const placed = plan(data)[1][0];
    assert.deepEqual([placed.from.zone, placed.to.zone, placed.played], ['hand', 'stage', true]);
    const { calls, prims } = recorder();
    await playStep(readStep(data), readBoard(data, 0), 0, readJournal(data), prims);
    assert.deepEqual(calls, [['don', 'don'], ['move', 'move'], ['log', ['72:0']], ['pose']]);
});

test('remplacer un Lieu (3.7) : l’ancien au Trash par un simple trajet, PUIS le nouveau se pose', () => {
    const beats = plan(playedStage({ replaces: true }));
    assert.deepEqual(beats.map((beat) => beat.map((call) => call.op)), [['don'], ['leave'], ['move']]);
    assert.deepEqual([beats[1][0].card.id, beats[1][0].from.zone, beats[1][0].to.zone], ['s0-c50', 'stage', 'trash']);
});

test('le Lieu de l’adversaire : l’ancien au Trash, le nouveau part de dos de sa place servie et se retourne', () => {
    const beats = plan(playedStage({ seat: 1, replaces: true, revealed: 's1-hand-01' }));
    assert.deepEqual(beats.map((beat) => beat.map((call) => call.op)), [['don'], ['leave'], ['move']]);
    assert.deepEqual(beats[2][0].card, { id: 's1-c13', hidden: false, at: 1, reveal: 'OP16-021' });
    assert.equal(beats[2][0].played, true);
});

const DISCARD_OFFER = FIVE.map((one) => action('discard_character', one.id));
const asking = () => served({ awaiting: { kind: 'discard_character', seat: 0, about: ['s0-c10'] },
    legalActions: DISCARD_OFFER, characters: [FIVE, []] });

test('la demande `discard_character` posée : la Demande, les cinq offerts ; la carte payée au panneau (E6/4.31)', () => {
    const model = readBoard(asking(), 0);
    assert.equal(waitingCard(model), 's0-c10');
    assert.deepEqual([...discardOffers(model.actions)], FIVE.map((one) => [one.id, `discard_character:${one.id}`]));
    const marks = handMarks(model, CATALOGUE);
    assert.equal(marks['s0-c10'], undefined, 'payée, elle attend au panneau « En jeu » (E6/4.31), pas dans la main');
    assert.ok(!Object.values(marks).includes(PAYING));
    assert.equal(Object.values(marks).filter((mark) => mark === UNPLAYABLE).length, 3);
    const html = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
    assert.match(html, /data-ask-kind="discard_character"/);
    assert.match(html, /<p class="op-side__q">Trash a Character<\/p>/);
    assert.match(html, /trash one of your Characters before playing <b>Jinbe<\/b>\. They are marked: a click trashes it\. This is not a K\.O\./);
    assert.doesNotMatch(html, /data-answer/, 'aucun refus offert : la règle oblige à défausser');
    const fr = discardAskHtml(model, FR, CATALOGUE);
    assert.match(fr, /Défaussez un Personnage/);
    assert.match(fr, /défaussez un de vos Personnages avant de poser <b>Jinbe<\/b>\. Ils sont marqués : un clic le défausse\. Ce n(&#39;|&#x27;|')est pas un K\.O\./);
});

test('sans demande servie, le tour de l’adversaire : la Demande dit son tour', () => {
    const data = served({ awaiting: null });
    data.projection.state.activeSeat = 1;
    const html = askHtml(readBoard(data, 0), EN, { live: true });
    assert.match(html, /data-ask-kind="theirs"/);
    assert.deepEqual(handMarks(readBoard(data, 0), CATALOGUE), {});
});

/** Le rang du fait `discard_character` (E5/4.18) : les DON!! de la défaussée, son départ, puis la pose. */
function discarded({ seat = 0, given = 0, revealed = null, clash = false, ko = false } = {}) {
    const moves = [];
    if (clash) {
        moves.push({ kind: 'clash', attacker: 's1-c00', target: `s${seat}-c21`, attack: 6000, defense: 3000, won: true });
    }
    if (ko) {
        moves.push({ kind: 'ko', card: `s${seat}-c21` });
    }
    if (given > 0) {
        moves.push({ kind: 'don', seat, count: given, from: 'given', to: 'rested', card: `s${seat}-c21` });
    }
    moves.push(move(`s${seat}-c21`, { seat, zone: 'character' }, { seat, zone: 'trash' }));
    if (!clash) {
        moves.push(move(`s${seat}-c10`, { seat, zone: 'hand' }, { seat, zone: 'character' },
            revealed ? { revealed } : {}));
    }
    const characters = [[], []];
    characters[seat] = [...FIVE.filter((one) => one.id !== 's0-c21'), { ...card('s0-c10', 'OP16-046', 5),
        state: 'active' }].map((one) => ({ ...one, id: one.id.replace('s0-', `s${seat}-`) }));
    const journal = [{ id: '340:0', sequence: 340, turn: 5, seat, key: 'main.discard_character',
        text: `Player ${seat + 1} trash Marco to make room` }];

    return served({ step: { sequence: 340, kind: clash ? 'imposed' : 'discard_character', seat, moves }, characters,
        journal, hand: [card('s0-c11', 'OP09-090')] });
}

test('le rang de la défausse (3.5) : un simple départ au Trash — JAMAIS le tampon du K.O. —, puis la pose', async () => {
    const data = discarded();
    assert.deepEqual(ops(data), [['leave'], ['move']]);
    assert.ok(!plan(data).flat().some((call) => call.op === 'ko'), 'aucun `ko` : il n’y a pas de `clash` dans ce rang');
    const placed = plan(data)[1][0];
    assert.deepEqual([placed.card.id, placed.from.zone, placed.to.zone, placed.played], ['s0-c10', 'hand', 'character',
        true]);
    const { calls, prims } = recorder();
    await playStep(readStep(data), readBoard(data, 0), 0, readJournal(data), prims);
    assert.deepEqual(calls, [['leave', 'leave'], ['move', 'move'], ['log', ['340:0']], ['pose']],
        'la pose en dernier : l’état après animation est le rendu direct');
});

test('le même départ est le K.O. quand le serveur sert `ko` (E5/4.20) : la différence est le `ko`, ni le `clash` ni la zone', () => {
    // Depuis la 4.13, le `clash` du rang ne devine plus le K.O. : un départ sans `ko` reste un simple départ.
    assert.deepEqual(ops(discarded({ clash: true })).flat().filter((op) => ['ko', 'leave'].includes(op)), ['leave']);
    assert.deepEqual(ops(discarded({ clash: true, ko: true })).flat().filter((op) => ['ko', 'leave'].includes(op)),
        ['ko']);
});

test('la défausse d’une carte qui portait des DON!! : elles reviennent épuisées d’abord, puis le départ, puis la pose', () => {
    const beats = plan(discarded({ given: 2 }));
    assert.deepEqual(beats.map((beat) => beat.map((call) => call.op)), [['don'], ['leave'], ['move']]);
    assert.deepEqual([beats[0][0].from, beats[0][0].to, beats[0][0].card], ['given', 'rested', 's0-c21']);
});

test('la défausse de l’adversaire : le même départ, la carte payée part de dos de sa place et se retourne', () => {
    const beats = plan(discarded({ seat: 1, revealed: 's1-hand-00' }));
    assert.deepEqual(beats.map((beat) => beat.map((call) => call.op)), [['leave'], ['move']]);
    assert.deepEqual(beats[1][0].card, { id: 's1-c10', hidden: false, at: 0, reveal: 'OP16-046' });
});
