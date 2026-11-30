/*
 * Jouer un Personnage à l'écran, et le tampon de paiement (one-piece E6/4.7) : les cartes jouables de la main sont
 * exactement les Personnages offerts ; le tampon se rend depuis `payment` (la Demande, les DON!! engagées) ; chaque
 * clic envoie l'identifiant servi ; le fait `play_card` donne la suite de primitives attendue pour le joueur et pour
 * l'adversaire, la marque « Played this turn » comprise ; ce que l'écran ne joue pas encore (un Lieu, le sixième
 * Personnage, la place `outside`, `game_over`) ne lève pas. Les formes sont celles que le serveur sert (E5/4.11,
 * E5/4.12, `state.md#payment`, `#step`), réduites à ce qu'on éprouve.
 *
 * Le DOM n'est pas ici : l'e2e `session-onepiece-play.spec.js` le tient.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readJournal, readPayment, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { askHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { KNOWN_UNPLAYED, planStep, playStep } from '../../../public/js/session-onepiece/board-step.js';
import { CHARACTER_KIND, PAYING, UNPLAYABLE, handMarks, offersPlay, playDrag, playLabel, playOffers } from
    '../../../public/js/session-onepiece/board-character.js';
import { donGesture, payAskHtml, payOffers } from '../../../public/js/session-onepiece/board-pay.js';
import { arrivedThisTurn, costZoneHtml, halfHtml, handHtml } from '../../../public/js/session-onepiece/board-view.js';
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
    'OP09-099': { name: 'Moby Dick', category: 'lieu', cost: 1 },
};

const card = (id, number, arrived = 0) => ({ id, card: number, arrived });
const action = (kind, target, extra = {}) => ({ id: target ? `${kind}:${target}` : kind, kind,
    designates: target ? [target] : [], value: null, ...extra });
const don = (seat, i, state) => ({ id: `s${seat}-d0${i}`, state });

/** Un état du tour 5 servi au siège 0 : sa main en clair (Jinbe, Marco, un Événement, un Lieu), cinq DON!! redressées. */
function served({ awaiting = { kind: 'main', seat: 0 }, legalActions = [], payment = null, step = null, journal = [],
    characters = [[], []], stage = [[], []], hand = null, turn = 5, dons = null } = {}) {
    const mine = hand ?? [card('s0-c10', 'OP16-046'), card('s0-c11', 'OP09-090'), card('s0-c12', 'OP09-096'),
        card('s0-c13', 'OP09-099')];
    const seat = (position, zones) => ({
        seat: position,
        zones: { deck: [], hand: [], trash: [], leader: [card(`s${position}-c00`, 'OP16-001')],
            character: characters[position], stage: stage[position], life: [], ...zones },
        don: dons?.[position] ?? [1, 2, 3, 4, 5].map((i) => don(position, i, 'active')),
    });

    return {
        sequence: step?.sequence ?? 30,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat: 0,
            sequence: step?.sequence ?? 30,
            state: { turn, phase: 'main', activeSeat: 0, firstPlayer: 1,
                seats: [seat(0, { hand: mine }), seat(1, { hand: [{ id: 's1-hand-00', hidden: true },
                    { id: 's1-hand-01', hidden: true }] })] },
            awaiting, advance: false, outcome: null, step, journal, legalActions, derived: {}, payment,
        },
    };
}

const MAIN_OFFER = [action('play_card', 's0-c10'), action('play_card', 's0-c12'), action('play_card', 's0-c13'),
    action('give_don', 's0-c00', { id: 'give_don:s0-c00=1', value: 1 }), action('end_main_phase', null)];

/** Le tampon ouvert pour Jinbe (coût 5), deux DON!! engagées — la forme de la E5/4.11. */
const PAYMENT = { seat: 0, for: { kind: 'play_card', card: 's0-c10' }, due: { rest: 5 }, engaged: ['s0-d01', 's0-d03'] };
const PAY_OFFER = [action('decline_play', 's0-c10'), action('disengage_don', 's0-d01'),
    action('engage_don', 's0-d02'), action('disengage_don', 's0-d03'), action('engage_don', 's0-d04'),
    action('engage_don', 's0-d05'), action('pay_cost', null)];
const paying = () => served({ awaiting: { kind: 'pay', seat: 0, about: ['s0-c10'], amount: 5 }, legalActions: PAY_OFFER,
    payment: PAYMENT });

test('les cartes jouables de la main : exactement les cartes offertes — Personnage, Lieu, Événement', () => {
    const model = readBoard(served({ legalActions: MAIN_OFFER }), 0);
    const offers = playOffers(model.actions, model.seats[0].hand.cards, CATALOGUE);
    // E6/4.11 : le Lieu offert (Moby Dick) est jouable ; E6/4.19 : l'Événement offert (Fire Fist) aussi.
    assert.deepEqual([...offers], [['s0-c10', 'play_card:s0-c10'], ['s0-c12', 'play_card:s0-c12'],
        ['s0-c13', 'play_card:s0-c13']],
        'Marco n’est pas offert : il n’est pas jouable');
    assert.equal(offersPlay(model, CATALOGUE), true);
    assert.equal(offersPlay(readBoard(served({ legalActions: [action('end_main_phase', null)] }), 0), CATALOGUE), false);
});

test('la main pendant `main` : les autres cartes s’éteignent, d’après l’offre ; le rendu les porte', () => {
    const model = readBoard(served({ legalActions: MAIN_OFFER }), 0);
    const marks = handMarks(model, CATALOGUE);
    assert.deepEqual(marks, { 's0-c11': UNPLAYABLE });
    const { html } = handHtml(model.seats[0], CATALOGUE, true, EN, marks);
    assert.equal((html.match(/is-unplayable/g) ?? []).length, 1);
    assert.match(html, /<div class="op-card" data-card="OP16-046" data-id="s0-c10"/, 'Jinbe reste allumé');
    assert.deepEqual(handMarks(readBoard(served({ awaiting: { kind: 'block', seat: 0 } }), 0), CATALOGUE), {},
        'hors de `main` et de `pay`, aucune marque');
    assert.deepEqual(handMarks(readBoard(served({ awaiting: { kind: 'main', seat: 1 } }), 0), CATALOGUE), {});
});

test('la main pendant le paiement : la carte payée reste levée, les autres éteintes', () => {
    const marks = handMarks(readBoard(paying(), 0), CATALOGUE);
    assert.equal(marks['s0-c10'], PAYING);
    assert.equal(PAYING, 'is-peek fx-answer');
    assert.deepEqual(Object.values(marks).filter((mark) => mark === UNPLAYABLE).length, 3);
});

test('le tampon lu tel que servi ; `null` sans paiement', () => {
    assert.deepEqual(readBoard(paying(), 0).payment, { seat: 0, kind: 'play_card', card: 's0-c10', due: 5,
        engaged: ['s0-d01', 's0-d03'], dueReturn: 0, dueCards: 0, returning: [], chosen: [] });
    assert.equal(readPayment(null), null);
    assert.equal(readBoard(served(), 0).payment, null);
    assert.equal(readPayment({ seat: 0, for: { kind: 'play_card', card: 's0-hand-02' }, due: { rest: 3 }, engaged: [] })
        .card, 's0-hand-02', 'le nom de place que l’adversaire lit (ADR 0373), recopié');
});

test('la Demande du tampon : « Pay n DON!! », la carte nommée, « Confirm » Entrée et « Cancel » Échap', () => {
    const model = readBoard(paying(), 0);
    const html = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
    assert.match(html, /data-ask-kind="pay"/);
    assert.match(html, /<p class="op-side__q">Pay 5 DON!!<\/p>/);
    assert.match(html, /To play <b>Jinbe<\/b>\. Engaged DON!! are marked; a click releases them\./);
    assert.match(html, /data-answer="pay_cost" data-key="enter">Confirm <kbd>Enter<\/kbd>/);
    assert.match(html, /data-answer="decline_play:s0-c10" data-key="escape">Cancel <kbd>Esc<\/kbd>/);
    const fr = payAskHtml(model, FR, CATALOGUE);
    assert.match(fr, /Payer 5 DON!!/);
    assert.match(fr, /Pour jouer <b>Jinbe<\/b>\. Les DON!! engagées sont marquées ; un clic les relâche\./);
    assert.match(fr, />Valider <kbd>Entrée<\/kbd>/);
    assert.match(fr, />Annuler <kbd>Échap<\/kbd>/);
});

test('les DON!! du tampon : chacune porte son identité, les engagées le trait plein ; un clic envoie le geste offert', () => {
    const model = readBoard(paying(), 0);
    const zone = costZoneHtml(model.seats[0], EN, model.payment.engaged);
    assert.match(zone, /<span class="op-don__card is-chosen" data-don="s0-d01" data-engaged="0">/);
    assert.match(zone, /<span class="op-don__card" data-don="s0-d02">/);
    assert.equal((zone.match(/is-chosen/g) ?? []).length, 2);
    const offers = payOffers(model.actions);
    assert.equal(donGesture(offers, 's0-d02'), 'engage_don:s0-d02');
    assert.equal(donGesture(offers, 's0-d01'), 'disengage_don:s0-d01');
    assert.equal(donGesture(offers, 's0-d09'), null);
    assert.equal(offers.confirm, 'pay_cost');
    assert.equal(offers.cancel, 'decline_play:s0-c10');
    const half = halfHtml(model.seats[1], CATALOGUE, false, EN, { turn: 5, engaged: [] });
    assert.doesNotMatch(half, /is-chosen/, 'les DON!! de l’autre siège ne sont pas marquées');
});

test('le glisser : la carte offerte ouvre les emplacements libres et le panneau ; le lâcher envoie l’identifiant servi', () => {
    const [jinbe, marco, slotA, slotB, panel] = [{ id: 's0-c10' }, { id: 's0-c11' }, { s: 'a' }, { s: 'b' }, { p: 1 }];
    const sent = [];
    const offers = new Map([['s0-c10', 'play_card:s0-c10']]);
    const gesture = playDrag({ offers, idOf: (el) => el.id, slots: () => [slotA, slotB], panel,
        label: () => playLabel(EN), drop: (answer) => sent.push(answer) });
    assert.deepEqual(gesture.kinds, [CHARACTER_KIND, 'stage', 'event']);
    assert.equal(gesture.claims(jinbe), true);
    assert.equal(gesture.claims(marco), false, 'une carte que l’offre ne nomme pas ne se glisse pas');
    assert.deepEqual(gesture.targets(jinbe), [slotA, slotB, panel]);
    assert.equal(gesture.label(), 'Play here');
    assert.equal(playLabel(FR), 'Jouer ici');
    gesture.onDrop(jinbe, slotB, CHARACTER_KIND, 'back');
    gesture.onDrop(jinbe, panel, CHARACTER_KIND, null);
    assert.deepEqual(sent, [{ actionId: 'play_card:s0-c10', card: jinbe, slot: slotB, back: 'back' },
        { actionId: 'play_card:s0-c10', card: jinbe, slot: null, back: null }]);
    let backed = 0;
    gesture.onDrop(jinbe, { other: true }, CHARACTER_KIND, () => { backed += 1; });
    assert.equal(backed, 1, 'lâchée ailleurs, elle revient');
    assert.equal(sent.length, 2);
});

/** Le rang payé : le paiement puis la pose (E5/4.12), lu par le siège 0 ou par le siège 1. */
function playedCharacter({ seat = 0, revealed = null, count = 5, arrived = 5 } = {}) {
    const moves = [];
    if (count > 0) {
        moves.push({ kind: 'don', seat, count, from: 'active', to: 'rested', card: null });
    }
    moves.push({ kind: 'move', card: `s${seat}-c10`, ...(revealed ? { revealed } : {}),
        from: { seat, zone: 'hand' }, to: { seat, zone: 'character' }, faceDown: false });
    const characters = [[], []];
    characters[seat] = [{ ...card(`s${seat}-c10`, 'OP16-046', arrived), state: 'active' }];
    const journal = [{ sequence: 31, turn: 5, seat, key: 'main.play_character',
        text: `Player ${seat + 1} play Jinbe (${count})` }];

    return served({ step: { sequence: 31, kind: 'play_card', seat, moves }, characters, journal,
        hand: [card('s0-c11', 'OP09-090')] });
}

const plan = (data) => {
    const model = readBoard(data, 0);

    return planStep(readStep(data), model, model.viewer);
};

function recorder() {
    const calls = [];
    const note = (name) => (call) => { calls.push(name === 'log' ? ['log', call.map((line) => line.id)] : [name,
        call?.op ?? null]); };

    return {
        calls,
        prims: { shuffle: note('shuffle'), banner: note('banner'), phase: note('phase'), enter: note('enter'),
            leave: note('leave'), move: note('move'), count: note('count'), don: note('don'), ready: note('ready'),
            no_draw: note('no_draw'), expire: note('expire'), score: note('score'), log: note('log'), error: note('error'),
            trigger: note('trigger'), release: note('release'), pose: () => calls.push(['pose']) },
    };
}

test('le fait `play_card` du joueur : le paiement (un temps), la pose avec la marque, la ligne, puis la pose', async () => {
    const data = playedCharacter();
    const beats = plan(data);
    assert.equal(beats.length, 2);
    assert.deepEqual(beats[0], [{ op: 'don', seat: 0, count: 5, from: 'active', to: 'rested', card: null, index: 0 }]);
    assert.deepEqual(beats[1], [{ op: 'move', card: { id: 's0-c10', hidden: false }, flip: false,
        from: { seat: 0, zone: 'hand' }, to: { seat: 0, zone: 'character' }, played: true, index: 0 }]);
    const { calls, prims } = recorder();
    await playStep(readStep(data), readBoard(data, 0), 0, readJournal(data), prims);
    assert.deepEqual(calls, [['don', 'don'], ['move', 'move'], ['log', ['31:0']], ['pose']]);
});

test('un Personnage de coût zéro : la pose seule, sans DON!!', () => {
    const beats = plan(playedCharacter({ count: 0 }));
    assert.deepEqual(beats.map((beat) => beat.map((call) => call.op)), [['move']]);
});

test('le fait `play_card` de l’adversaire : la carte part de dos de sa place servie et se retourne à l’arrivée', () => {
    const beats = plan(playedCharacter({ seat: 1, revealed: 's1-hand-01' }));
    assert.equal(beats[0][0].seat, 1);
    assert.deepEqual(beats[1][0].card, { id: 's1-c10', hidden: false, at: 1, reveal: 'OP16-046' });
    assert.equal(beats[1][0].played, true);
});

test('la marque « Played this turn » : `arrived` égal au tour servi, zones de Personnage et de Lieu, les deux sièges', () => {
    assert.equal(arrivedThisTurn({ arrived: 5 }, 5), true);
    assert.equal(arrivedThisTurn({ arrived: 4 }, 5), false, 'elle tombe quand le tour change');
    assert.equal(arrivedThisTurn({ arrived: 0 }, 0), false, 'la mise en place n’est pas un tour');
    const data = served({ characters: [[{ ...card('s0-c10', 'OP16-046', 5), state: 'active' },
        { ...card('s0-c14', 'OP09-090', 3), state: 'active' }], [{ ...card('s1-c20', 'OP16-046', 5), state: 'rested' }]],
    stage: [[{ ...card('s0-c13', 'OP09-099', 5), state: 'active' }], []] });
    const model = readBoard(data, 0);
    const mine = halfHtml(model.seats[0], CATALOGUE, true, EN, { turn: model.turn });
    assert.equal((mine.match(/data-played>Played this turn</g) ?? []).length, 2, 'Jinbe et le Lieu, pas Marco');
    const theirs = halfHtml(model.seats[1], CATALOGUE, false, FR, { turn: model.turn });
    assert.match(theirs, /data-played>Jouée ce tour</, 'chez l’adversaire aussi (couchée, la feuille la cache)');
    assert.doesNotMatch(halfHtml(model.seats[0], CATALOGUE, true, EN, { turn: 6 }), /data-played/);
    assert.equal(plan(playedCharacter({ arrived: 4 }))[1][0].played, false);
});

test('un Lieu joué : les mêmes primitives (le Lieu en place au Trash, la pose), la marque ; aucune erreur', () => {
    const moves = [{ kind: 'don', seat: 0, count: 1, from: 'active', to: 'rested', card: null },
        { kind: 'move', card: 's0-c20', from: { seat: 0, zone: 'stage' }, to: { seat: 0, zone: 'trash' }, faceDown: false },
        { kind: 'move', card: 's0-c13', from: { seat: 0, zone: 'hand' }, to: { seat: 0, zone: 'stage' }, faceDown: false }];
    const data = served({ step: { sequence: 32, kind: 'play_card', seat: 0, moves },
        stage: [[{ ...card('s0-c13', 'OP09-099', 5), state: 'active' }], []] });
    const beats = plan(data);
    assert.deepEqual(beats.map((beat) => beat.map((call) => call.op)), [['don'], ['leave'], ['move']]);
    assert.equal(beats[2][0].played, true);
});

test('le sixième Personnage : son paiement, la carte au panneau (E6/4.31), puis la demande `discard_character` posée', () => {
    const data = served({ awaiting: { kind: 'discard_character', seat: 0, about: ['s0-c10'] },
        step: { sequence: 33, kind: 'play_card', seat: 0,
            moves: [{ kind: 'don', seat: 0, count: 2, from: 'active', to: 'rested', card: null }] } });
    assert.deepEqual(plan(data).map((beat) => beat.map((call) => call.op)), [['don'], ['shown']]);
    assert.match(askHtml(readBoard(data, 0), EN, { live: true, catalogue: CATALOGUE }),
        /<p class="op-side__q">Trash a Character<\/p>/);
});

test('la place `outside` (E5/4.26) se joue depuis la E6/4.20 : au panneau, puis au Trash ; `game_over` est connu', async () => {
    const data = served({ step: { sequence: 40, kind: 'imposed', seat: null, moves: [
        { kind: 'move', card: 's0-c30', from: { seat: 0, zone: 'life' }, to: { seat: 0, zone: 'outside' }, faceDown: false },
        { kind: 'move', card: 's0-c30', from: { seat: 0, zone: 'outside' }, to: { seat: 0, zone: 'trash' }, faceDown: false },
        { kind: 'game_over', result: 'no_life', winner: 0, causes: [] }] } });
    // `game_over` se joue depuis la 4.22 : un temps `end`, le dernier.
    assert.ok(!KNOWN_UNPLAYED.includes('game_over'));
    assert.deepEqual(plan(data).map((beat) => beat.map((call) => call.op)),
        [['trigger'], ['score'], ['release'], ['end']]);
    const { calls, prims } = recorder();
    prims.end = (call) => calls.push(['end', call.op]);
    await playStep(readStep(data), readBoard(data, 0), 0, [], prims);
    assert.deepEqual(calls.map((call) => call[0]), ['trigger', 'score', 'release', 'end', 'pose']);
});
