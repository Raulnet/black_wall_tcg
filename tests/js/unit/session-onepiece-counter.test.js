/*
 * Le contre au double clic, Échap refuse, le contre par un Événement (one-piece E6/4.30, ADR 0427, 0428, 0434, 0450) :
 * le tampon ouvert par `counter_event` (`payment.for.kind: counter`) se pose comme celui de la 4.7, « Cancel » portant
 * `decline_cost` ; les DON!! s'inclinent d'avance pendant la demande `counter` quand le serveur l'offre, la Demande les
 * compte ; le fait du joueur passe par « En jeu » puis le Trash ; `Échap` refuse `block` et `counter`. Les formes sont
 * celles que le serveur sert (E5/4.30, « Pour l'écran »), réduites à ce qu'on éprouve.
 *
 * Le DOM n'est pas ici : l'e2e `session-onepiece-counter.spec.js` le tient.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { askHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { planStep } from '../../../public/js/session-onepiece/board-step.js';
import { PAYING, UNPLAYABLE, handMarks } from '../../../public/js/session-onepiece/board-character.js';
import { DECLINE_COST, KEY_CANCEL, payAskHtml, payOffers } from '../../../public/js/session-onepiece/board-pay.js';
import { aheadDons, offersAhead } from '../../../public/js/session-onepiece/board-engage.js';
import { KEY_NO_BLOCK, KEY_NO_COUNTER, OFFERED, counterSends } from
    '../../../public/js/session-onepiece/board-battle.js';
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
    'OP17-017': { name: 'Ga Ha Ha Ha!!', category: 'evenement', cost: 1 },
};

const card = (id, number) => ({ id, card: number, arrived: 0 });
const action = (kind, designates = []) => ({ id: designates.length ? `${kind}:${designates.join(',')}` : kind, kind,
    designates, value: null });
const BATTLE = { step: 'counter', attacker: 's1-c03', target: 's0-c00' };

/** Le tour 6 du CPU attaquant le Leader du joueur : sa main (Jinbe, l'Événement `[Contre]` OP17-017), six DON!!. */
function served({ awaiting = { kind: 'counter', seat: 0 }, legalActions = [], payment = null, step = null,
    trash = [] } = {}) {
    const seat = (position, zones) => ({
        seat: position,
        zones: { deck: [], hand: [], trash: [], character: [], stage: [], life: [], ...zones },
        don: [1, 2, 3, 4, 5, 6].map((i) => ({ id: `s${position}-d0${i}`, state: 'active' })),
    });

    return {
        sequence: step?.sequence ?? 33,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat: 0,
            sequence: step?.sequence ?? 33,
            state: { turn: 6, phase: 'main', activeSeat: 1, firstPlayer: 0, battle: BATTLE,
                seats: [
                    seat(0, { leader: [card('s0-c00', 'OP16-001')], trash,
                        hand: [card('s0-c10', 'OP16-046'), card('s0-c44', 'OP17-017')] }),
                    seat(1, { leader: [card('s1-c00', 'OP15-001')], character: [card('s1-c03', 'OP16-046')],
                        hand: [{ id: 's1-hand-00', hidden: true }] }),
                ] },
            awaiting, advance: false, outcome: null, step, journal: [], legalActions, payment,
            derived: { 's0-c00': { power: 5000 }, 's1-c03': { power: 6000 } },
        },
    };
}

const engages = (from, ids) => ids.map((i) => action(from, [`s0-d0${i}`]));

test('`counter_event` s’envoie au double clic ; l’Événement est marqué comme un Personnage de Contre', () => {
    const offer = [action('counter_character', ['s0-c10', 's0-c00']), action('counter_event', ['s0-c44']),
        ...engages('engage_don', [1, 2, 3, 4, 5, 6]), action('no_counter')];
    const model = readBoard(served({ legalActions: offer }), 0);
    assert.equal(counterSends(model).get('s0-c44'), 'counter_event:s0-c44');
    assert.deepEqual(handMarks(model, CATALOGUE), { 's0-c10': OFFERED, 's0-c44': OFFERED });
    assert.equal(offersAhead(model.actions), true, 'les DON!! d’avance offertes pendant `counter` (E5/4.30)');
});

test('le tampon du Contre (`for.kind: counter`) : la Demande de la 4.7, « Cancel » porte `decline_cost`', () => {
    const payment = { seat: 0, for: { kind: 'counter', card: 's0-c44' }, due: { rest: 1 }, engaged: [] };
    const legalActions = [action('decline_cost'), ...engages('engage_don', [1, 2, 3, 4, 5, 6]), action('pay_cost')];
    const model = readBoard(served({ awaiting: { kind: 'pay', seat: 0, about: ['s0-c44'], amount: 1 }, payment,
        legalActions }), 0);
    assert.equal(model.payment.kind, 'counter');
    const offers = payOffers(model.actions);
    assert.equal(offers.cancel, DECLINE_COST, 'ADR 0450 : le nom du moteur, recopié');
    assert.equal(offers.confirm, 'pay_cost');
    const ask = payAskHtml(model, EN, CATALOGUE);
    assert.match(ask, /Pay 1 DON!!/);
    assert.match(ask, /<b>Ga Ha Ha Ha!!<\/b>/);
    assert.match(ask, new RegExp(`data-answer="decline_cost" data-key="${KEY_CANCEL}">Cancel <kbd>Esc</kbd>`));
    assert.match(payAskHtml(model, FR, CATALOGUE), /data-answer="decline_cost" data-key="escape">Annuler <kbd>Échap/);
    assert.deepEqual(handMarks(model, CATALOGUE), { 's0-c10': UNPLAYABLE, 's0-c44': PAYING }, 'la carte payée levée');
    assert.deepEqual(aheadDons(model), [], 'un tampon ouvert n’est pas des DON!! d’avance');

    // `decline_play` d'une carte jouée reste celui de la 4.7.
    assert.equal(payOffers([action('decline_play', ['s0-c10'])]).cancel, 'decline_play:s0-c10');
});

test('les DON!! d’avance pendant `counter` : comptées dans la Demande « Counter? », le geste de la 4.29', () => {
    const payment = { seat: 0, for: null, due: null, engaged: ['s0-d02'] };
    const legalActions = [action('counter_event', ['s0-c44']), action('disengage_don', ['s0-d02']),
        ...engages('engage_don', [1, 3, 4, 5, 6]), action('no_counter')];
    const model = readBoard(served({ payment, legalActions }), 0);
    assert.deepEqual(aheadDons(model), ['s0-d02']);
    const ask = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
    assert.match(ask, /data-ask-kind="counter"/);
    assert.match(ask, /data-ahead="1"/);
    assert.match(ask, /data-counter-hint/);
    const none = readBoard(served({ legalActions: [action('no_counter')] }), 0);
    assert.doesNotMatch(askHtml(none, EN, { live: true, catalogue: CATALOGUE }), /data-ahead/);
});

test('le Contre du joueur par un Événement : les DON!! couchées, « En jeu », le Trash — aucune `power`', () => {
    const step = { sequence: 34, kind: 'counter', seat: 0, moves: [
        { kind: 'don', seat: 0, count: 1, from: 'active', to: 'rested', card: null },
        { kind: 'move', card: 's0-c44', from: { seat: 0, zone: 'hand' }, to: { seat: 0, zone: 'trash' },
            faceDown: false }] };
    const data = served({ step, awaiting: { kind: 'counter', seat: 0 }, trash: [card('s0-c44', 'OP17-017')] });
    const model = readBoard(data, 0);
    const beats = planStep(readStep(data), model, 0, readBoard(served(), 0));
    assert.deepEqual(beats.map((beat) => beat.map((call) => call.op)), [['don'], ['present']]);
    assert.equal(beats[1][0].counter, true);
    assert.deepEqual(beats[1][0].card, { id: 's0-c44', hidden: false, number: 'OP17-017' });
});

test('`Échap` refuse `block` et `counter` ; `Entrée` ne refuse rien (ADR 0434)', () => {
    assert.equal(KEY_NO_BLOCK, 'escape');
    assert.equal(KEY_NO_COUNTER, 'escape');
    const block = readBoard(served({ awaiting: { kind: 'block', seat: 0 },
        legalActions: [action('block', ['s0-c05']), action('no_block')] }), 0);
    const counter = readBoard(served({ legalActions: [action('no_counter')] }), 0);
    for (const model of [block, counter]) {
        const ask = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
        assert.match(ask, /data-answer="no_(block|counter)" data-key="escape">/);
        assert.doesNotMatch(ask, /data-key="enter"/);
    }
});
