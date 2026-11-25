/*
 * Jouer un Événement et contrer par un Événement à l'écran (one-piece E6/4.19) : un Événement offert par `play_card`
 * est jouable, au clic ou glissé sur le panneau « En jeu » (sa seule destination), par le tampon de la 4.7 ; son fait
 * (E5/4.25) donne le paiement puis UN `move {hand → trash}` — la carte passe par « En jeu » (`present`), s'y illumine
 * de « Main » (démo B4), part au Trash ; le même fait de l'adversaire part de dos de sa place servie et se retourne ;
 * le `[Contre]` d'un Événement de l'adversaire passe par « En jeu » et s'y tient (démo B5), sans `power`. Son effet se
 * résout au rang suivant : servi vide et sans `partial` quand il n'applique rien — aucun appel, la pose seule —,
 * `partial` sinon — ses cartes posées sans voyage. Pendant la demande `counter`, un Événement `[Contre]` offert reste
 * éteint : son tampon n'est pas servi (`payment_not_served`). Les formes sont celles que le serveur sert
 * (`state.md#step`), réduites à ce qu'on éprouve ; le DOM est tenu par l'e2e `session-onepiece-event.spec.js`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readJournal, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { planStep, playStep } from '../../../public/js/session-onepiece/board-step.js';
import { EVENT_KIND, PAYING, UNPLAYABLE, handMarks, offersPlay, playDrag, playKind, playLabel, playOffers } from
    '../../../public/js/session-onepiece/board-character.js';
import { GLOW, HOLD, presentShape } from '../../../public/js/session-onepiece/board-anim.js';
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
    'OP15-001': { name: 'Luffy', category: 'leader', life: 4, power: 5000 },
    'OP16-046': { name: 'Jinbe', category: 'personnage', cost: 5, power: 6000, counter: 1000 },
    'OP17-019': { name: 'I Don\'t Have Time to Chat with Snot-Nosed Brats', category: 'evenement', cost: 1 },
    'OP17-017': { name: 'Ga Ha Ha Ha!!', category: 'evenement', cost: 1 },
    'OP16-058': { name: 'The Prisoners Are Rioting!!', category: 'evenement', cost: 1 },
};

const card = (id, number) => ({ id, card: number, arrived: 0 });
const action = (kind, designates = []) => ({ id: designates.length ? `${kind}:${designates.join(',')}` : kind, kind,
    designates, value: null });
const dons = (seat, count) => ({ kind: 'don', seat, count, from: 'active', to: 'rested', card: null });
const toTrash = (id, seat, extra = {}) => ({ kind: 'move', card: id, from: { seat, zone: 'hand' },
    to: { seat, zone: 'trash' }, faceDown: false, ...extra });

/**
 * Le tour 5 servi au siège 0 : sa main en clair (Jinbe, l'Événement `[Principale]` OP17-019, l'Événement `[Contre]`
 * OP17-017), cinq DON!! ; la main de l'adversaire de dos. `trash` : les défausses servies après le fait.
 */
function served({ awaiting = { kind: 'main', seat: 0 }, legalActions = [], step = null, journal = [], battle = null,
    trash = [[], []], hand = null, payment = null } = {}) {
    const mine = hand ?? [card('s0-c10', 'OP16-046'), card('s0-c12', 'OP17-019'), card('s0-c14', 'OP17-017')];
    const seat = (position, zones) => ({
        seat: position,
        zones: { deck: [], hand: [], trash: trash[position], leader: [card(`s${position}-c00`,
            position === 0 ? 'OP16-001' : 'OP15-001')], character: [], stage: [], life: [], ...zones },
        don: [1, 2, 3, 4, 5].map((i) => ({ id: `s${position}-d0${i}`, state: 'active' })),
    });

    return {
        sequence: step?.sequence ?? 30,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat: 0,
            sequence: step?.sequence ?? 30,
            state: { turn: 5, phase: 'main', activeSeat: battle ? 1 : 0, firstPlayer: 1, battle,
                seats: [seat(0, { hand: mine }), seat(1, { hand: [{ id: 's1-hand-00', hidden: true },
                    { id: 's1-hand-01', hidden: true }] })] },
            awaiting, advance: false, outcome: null, step, journal, legalActions,
            derived: { 's0-c00': { power: 5000 }, 's1-c00': { power: 5000 } }, payment,
        },
    };
}

const plan = (data, before = null) => {
    const model = readBoard(data, 0);

    return planStep(readStep(data), model, model.viewer, before);
};
const ops = (beats) => beats.map((beat) => beat.map((call) => call.op));

function recorder() {
    const calls = [];
    const note = (name) => (call) => {
        calls.push(name === 'log' ? ['log', call.map((line) => line.id)] : [name, call?.op ?? null]);
    };
    const names = ['shuffle', 'banner', 'phase', 'enter', 'leave', 'move', 'count', 'don', 'ready', 'no_draw', 'expire',
        'score', 'rest', 'attack', 'power', 'present', 'band', 'clash', 'life', 'ko', 'trigger', 'release', 'log',
        'error'];

    return { calls, prims: { ...Object.fromEntries(names.map((name) => [name, note(name)])),
        pose: () => calls.push(['pose']) } };
}

const MAIN_OFFER = [action('play_card', ['s0-c10']), action('play_card', ['s0-c12']), action('end_main_phase')];

test('un Événement offert par `play_card` est jouable, son geste `event` ; un Événement non offert, éteint', () => {
    const model = readBoard(served({ legalActions: MAIN_OFFER }), 0);
    const offers = playOffers(model.actions, model.seats[0].hand.cards, CATALOGUE);
    assert.deepEqual([...offers], [['s0-c10', 'play_card:s0-c10'], ['s0-c12', 'play_card:s0-c12']]);
    assert.equal(playKind(model.seats[0].hand.cards[1], CATALOGUE), EVENT_KIND);
    assert.deepEqual(handMarks(model, CATALOGUE), { 's0-c14': UNPLAYABLE }, 'le `[Contre]` n’est pas offert en `main`');
    const alone = readBoard(served({ legalActions: [action('play_card', ['s0-c12']), action('end_main_phase')] }), 0);
    assert.equal(offersPlay(alone, CATALOGUE), true, 'un Événement seul offert : la demande `main` se pose');
});

test('le glisser d’un Événement : le panneau « En jeu » seul, « Play the Event » ; lâché ailleurs, il revient', () => {
    const [event, jinbe, slotA, stage, panel] = [{ id: 's0-c12' }, { id: 's0-c10' }, { s: 'a' }, { st: 1 }, { p: 1 }];
    const sent = [];
    const offers = new Map([['s0-c12', 'play_card:s0-c12'], ['s0-c10', 'play_card:s0-c10']]);
    const gesture = playDrag({ offers, idOf: (el) => el.id, kindOf: (el) => (el === event ? EVENT_KIND : 'character'),
        slots: () => [slotA], stage: () => stage, panel, label: (kind) => playLabel(EN, kind),
        drop: (answer) => sent.push(answer) });
    assert.ok(gesture.kinds.includes(EVENT_KIND));
    assert.equal(gesture.kindOf(event), EVENT_KIND);
    assert.deepEqual(gesture.targets(event), [panel], 'ni un emplacement de Personnage, ni celui de Lieu');
    assert.equal(gesture.label(event, EVENT_KIND), 'Play the Event');
    assert.equal(playLabel(FR, EVENT_KIND), 'Jouer l\'Événement');
    gesture.onDrop(event, panel, EVENT_KIND, 'back');
    assert.deepEqual(sent, [{ actionId: 'play_card:s0-c12', card: event, slot: null, back: 'back' }]);
    let backed = 0;
    gesture.targets(event);
    gesture.onDrop(event, slotA, EVENT_KIND, () => { backed += 1; });
    assert.equal(backed, 1, 'lâché sur un emplacement, l’Événement revient en main');
    assert.deepEqual(gesture.targets(jinbe), [slotA, panel], 'un Personnage garde les siennes');
});

test('le tampon d’un Événement : la carte payée levée, les autres éteintes — le tampon de la 4.7, rien de plus', () => {
    const payment = { seat: 0, for: { kind: 'play_card', card: 's0-c12' }, due: { rest: 1 }, engaged: [] };
    const model = readBoard(served({ awaiting: { kind: 'pay', seat: 0, about: ['s0-c12'], amount: 1 },
        legalActions: [action('decline_play', ['s0-c12']), action('engage_don', ['s0-d01']), action('pay_cost')],
        payment }), 0);
    assert.deepEqual(handMarks(model, CATALOGUE), { 's0-c10': UNPLAYABLE, 's0-c12': PAYING, 's0-c14': UNPLAYABLE });
});

/** Le fait `play_card` d'un Événement (E5/4.25) : le paiement, puis la carte de la main au Trash. */
function playedEvent({ seat = 0, revealed = null } = {}) {
    const id = `s${seat}-c12`;
    const moves = [dons(seat, 1), toTrash(id, seat, { revealed })];
    const trash = [[], []];
    trash[seat] = [card(id, 'OP17-019')];
    const journal = [{ id: '72:0', sequence: 72, turn: 5, seat, key: 'main.play_event',
        text: `Player ${seat + 1} play I Don't Have Time to Chat with Snot-Nosed Brats (1)` }];

    return served({ step: { sequence: 72, kind: 'play_card', seat, moves }, trash, journal,
        hand: seat === 0 ? [card('s0-c10', 'OP16-046')] : null });
}

test('jouer un Événement (3.8) : le paiement, « En jeu » puis le Trash (`present`), la ligne, la pose', async () => {
    const data = playedEvent();
    const beats = plan(data);
    assert.deepEqual(ops(beats), [['don'], ['present']]);
    assert.deepEqual(beats[1][0].card, { id: 's0-c12', hidden: false, number: 'OP17-019' });
    assert.deepEqual([beats[1][0].from.zone, beats[1][0].to.zone, beats[1][0].counter], ['hand', 'trash', false]);
    const { calls, prims } = recorder();
    await playStep(readStep(data), readBoard(data, 0), 0, readJournal(data), prims);
    assert.deepEqual(calls, [['don', 'don'], ['present', 'present'], ['log', ['72:0']], ['pose']]);
});

test('l’Événement de l’adversaire : la même suite, la carte part de dos de sa place servie et se retourne', () => {
    const beats = plan(playedEvent({ seat: 1, revealed: 's1-hand-01' }));
    assert.deepEqual(ops(beats), [['don'], ['present']]);
    assert.deepEqual(beats[1][0].card, { id: 's1-c12', hidden: false, number: 'OP17-019', at: 1,
        reveal: 'OP17-019' });
});

test('dans « En jeu » : un Événement joué s’illumine de « Main », un `[Contre]` se tient, un Personnage passe', () => {
    assert.deepEqual(presentShape({ counter: false }, CATALOGUE['OP17-019']),
        { hint: 'in_play.event', act: GLOW, keyword: 'in_play.event_main' });
    assert.deepEqual(presentShape({ counter: true }, CATALOGUE['OP17-017']),
        { hint: 'in_play.counter', act: HOLD, keyword: null });
    assert.deepEqual(presentShape({ counter: true }, CATALOGUE['OP16-046']),
        { hint: 'in_play.counter', act: null, keyword: null }, 'le Contre d’un Personnage : la 4.8, inchangée');
    assert.deepEqual(presentShape({ counter: false }, null), { hint: 'in_play.to_trash', act: null, keyword: null });
    assert.deepEqual([EN.text('in_play.event'), EN.text('in_play.event_main')], ['Event', 'Main']);
    assert.deepEqual([FR.text('in_play.event'), FR.text('in_play.event_main')], ['Événement', 'Principale']);
});

const BATTLE = { step: 'counter', attacker: 's0-c00', target: 's1-c00' };

test('le `[Contre]` d’un Événement adverse (4.9) : « En jeu », retourné, au Trash ; aucun `power`', () => {
    const step = { sequence: 185, kind: 'counter', seat: 1, moves: [dons(1, 1),
        toTrash('s1-c45', 1, { revealed: 's1-hand-04' })] };
    const data = served({ step, battle: BATTLE, awaiting: null, trash: [[], [card('s1-c45', 'OP17-017')]] });
    const before = readBoard(served({ battle: BATTLE, awaiting: null }), 0);
    const beats = plan(data, before);
    assert.deepEqual(ops(beats), [['don'], ['present']], 'la bande déjà montrée ne se rejoue pas');
    assert.deepEqual(beats[1][0].card, { id: 's1-c45', hidden: false, number: 'OP17-017', at: 4,
        reveal: 'OP17-017' });
    assert.equal(beats[1][0].counter, true);
});

test('l’effet d’un Événement qui n’applique rien : un rang vide sans `partial`, la pose seule', async () => {
    const step = { sequence: 67, kind: 'imposed', seat: null, moves: [] };
    const data = served({ step, trash: [[card('s0-c12', 'OP16-058')], []] });
    assert.deepEqual(plan(data, readBoard(served(), 0)), []);
    const { calls, prims } = recorder();
    await playStep(readStep(data), readBoard(data, 0), 0, [], prims, readBoard(served(), 0));
    assert.deepEqual(calls, [['pose']]);
    const countered = served({ step: { ...step, sequence: 186 }, battle: BATTLE, awaiting: null });
    assert.deepEqual(plan(countered, readBoard(served({ battle: BATTLE, awaiting: null }), 0)), [],
        'à l’étape de Contre, la bande montrée ne se rejoue pas');
});

test('le rang où l’effet applique quelque chose (`partial`) : ses cartes se posent sans voyage', () => {
    const step = { sequence: 73, kind: 'imposed', seat: null, partial: true, moves: [
        { kind: 'move', card: 's0-c30', from: { seat: 0, zone: 'deck' }, to: { seat: 0, zone: 'hand' },
            faceDown: false }] };
    assert.deepEqual(plan(served({ step }), readBoard(served(), 0)), []);
});

test('pendant la demande `counter`, un Événement `[Contre]` offert reste éteint : son tampon n’est pas servi', () => {
    const offer = [action('counter_character', ['s0-c10', 's0-c00']), action('counter_event', ['s0-c14']),
        action('no_counter')];
    const model = readBoard(served({ awaiting: { kind: 'counter', seat: 0 }, legalActions: offer,
        battle: { step: 'counter', attacker: 's1-c00', target: 's0-c00' } }), 0);
    const marks = handMarks(model, CATALOGUE);
    assert.equal(marks['s0-c14'], UNPLAYABLE, 'offert `counter_event`, refusé `payment_not_served` : éteint');
    assert.equal(marks['s0-c10'], 'fx-select');
});
