/*
 * ACTIVER UN EFFET ET PAYER SON COÛT, À L'ÉCRAN (one-piece E6/4.18) — la moitié PURE, sans DOM : les activations
 * offertes et leurs boutons, le tampon rendu depuis chaque forme de `due` servie (E5/4.24, `state.md#payment`), et
 * l'identifiant que chaque geste envoie. Les formes servies sont celles de la fiche E5/4.24 (« Pour l'écran »).
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard, readStep } from '../../../public/js/session-onepiece/board-read.js';
import { planStep } from '../../../public/js/session-onepiece/board-step.js';
import { askHtml } from '../../../public/js/session-onepiece/board-mid.js';
import { activateChoiceHtml, activateClick, activateHtml, activateOffers, offersActivate } from
    '../../../public/js/session-onepiece/board-activate.js';
import { donGesture, payAskHtml, payOffers } from '../../../public/js/session-onepiece/board-pay.js';
import { requestAskHtml, requestOf } from '../../../public/js/session-onepiece/board-request.js';
import { costZoneHtml } from '../../../public/js/session-onepiece/board-view.js';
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
    'OP09-095': { name: 'Laffitte', category: 'personnage', cost: 2, power: 3000 },
    'OP17-063': { name: 'Nami', category: 'personnage', cost: 3, power: 4000 },
    'OP17-086': { name: 'Gerd', category: 'personnage', cost: 4, power: 5000 },
    'OP17-090': { name: 'Dorry', category: 'personnage', cost: 3, power: 4000 },
};

const card = (id, number, arrived = 0) => ({ id, card: number, arrived });
const action = (kind, targets = [], value = null) => {
    const designates = Array.isArray(targets) ? targets : [targets];

    return { id: `${kind}${designates.length ? `:${designates.join(',')}` : ''}${value === null ? '' : `=${value}`}`,
        kind, designates, value };
};
const don = (seat, i, state) => ({ id: `s${seat}-d0${i}`, state });

/** Un état du tour 4 servi au siège 0 : Laffitte et Nami sur le terrain, Gerd et Dorry en main, six DON!!. */
function served({ awaiting = { kind: 'main', seat: 0 }, legalActions = [], payment = null, dons = null } = {}) {
    const mine = dons ?? [1, 2, 3, 4, 5].map((i) => don(0, i, 'active')).concat([don(0, 6, 'rested')]);
    const seat = (position, zones, list) => ({
        seat: position,
        zones: { deck: [], hand: [], trash: [], leader: [card(`s${position}-c00`, 'OP16-001')], character: [],
            stage: [], life: [], ...zones },
        don: list,
    });

    return {
        sequence: 10,
        status: 'playing',
        seats: [{ position: 0, controller: 'human' }, { position: 1, controller: 'cpu' }],
        projection: {
            forSeat: 0,
            sequence: 10,
            state: { turn: 4, phase: 'main', activeSeat: 0, firstPlayer: 0, seats: [
                seat(0, { character: [card('s0-c08', 'OP09-095', 2), card('s0-c09', 'OP17-063', 2)],
                    hand: [card('s0-c17', 'OP17-086'), card('s0-c35', 'OP17-090')] }, mine),
                seat(1, { hand: [{ id: 's1-hand-00', hidden: true }] }, []),
            ] },
            awaiting, advance: false, outcome: null, step: null, journal: [], legalActions, derived: {}, payment,
        },
    };
}

test('les activations offertes : par carte, dans l’ordre servi ; un bouton chacune dans la Demande `main`', () => {
    const model = readBoard(served({ legalActions: [action('activate_effect', 's0-c08', 1),
        action('activate_effect', 's0-c09', 1), action('activate_effect', 's0-c09', 2), action('end_main_phase')] }), 0);
    assert.equal(offersActivate(model), true);
    assert.deepEqual([...activateOffers(model.actions).keys()], ['s0-c08', 's0-c09']);
    const html = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
    assert.match(html,
        /data-answer="activate_effect:s0-c08=1" data-activate><span>Activate <b>Laffitte<\/b><\/span><\/button>/);
    assert.match(html, /data-answer="activate_effect:s0-c09=2" data-activate><span>Activate <b>Nami<\/b> · effect 2</);
    assert.ok(html.indexOf('data-activate') < html.indexOf('end_main_phase'), 'avant « End turn »');
    assert.match(activateHtml(model, FR, CATALOGUE), />Activer <b>Laffitte<\/b></);
    assert.equal(activateHtml(readBoard(served({ legalActions: [action('end_main_phase')] }), 0), EN, CATALOGUE), '');
    assert.equal(offersActivate(readBoard(served(), 0)), false);
});

test('le clic sur une carte activable : sa seule activation part ; plusieurs ouvrent le choix dans la Demande', () => {
    const model = readBoard(served({ legalActions: [action('activate_effect', 's0-c08', 1),
        action('activate_effect', 's0-c09', 1), action('activate_effect', 's0-c09', 2)] }), 0);
    assert.deepEqual(activateClick(model, 's0-c08'), { send: 'activate_effect:s0-c08=1' });
    assert.deepEqual(activateClick(model, 's0-c09'), { choose: 's0-c09' });
    assert.equal(activateClick(model, 's0-c00'), null, 'une carte que l’offre ne nomme pas');
    const choice = activateChoiceHtml(model, 's0-c09', EN, CATALOGUE);
    assert.match(choice, /Which effect of <b>Nami<\/b>\?/);
    assert.match(choice, /data-answer="activate_effect:s0-c09=1" data-activate><span>Effect 1</);
    assert.match(choice, /data-answer="activate_effect:s0-c09=2" data-activate><span>Effect 2</);
    assert.match(choice, /data-activate-cancel>Cancel <kbd>Esc<\/kbd>/);
    assert.doesNotMatch(choice, /data-answer="[^"]*cancel/, 'Cancel n’envoie rien');
    assert.match(activateChoiceHtml(model, 's0-c09', FR, CATALOGUE), /Quel effet de <b>Nami<\/b> \?/);
});

/** OP09-095 ouvert : ① et « ce Personnage » (E5/4.24). */
const ACTIVATION = { seat: 0, for: { kind: 'activate_effect', card: 's0-c08' }, due: { rest: 1, return: 0, cards: 0 },
    engaged: [], returning: [], chosen: ['s0-c08'] };

test('due.rest — « Pay 1 DON!! », « To activate X », « Confirm » et « Don’t pay » ; un clic engage', () => {
    const model = readBoard(served({ awaiting: { kind: 'pay', seat: 0, about: ['s0-c08'], amount: 1 },
        payment: ACTIVATION, legalActions: [action('decline_cost'), ...[1, 2, 3, 4, 5]
            .map((i) => action('engage_don', `s0-d0${i}`)), action('pay_cost')] }), 0);
    const html = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
    assert.match(html, /<p class="op-side__q">Pay 1 DON!!<\/p>/);
    assert.match(html, /To activate <b>Laffitte<\/b>\./);
    assert.match(html, /data-answer="pay_cost" data-key="enter">Confirm <kbd>Enter<\/kbd>/);
    assert.match(html, /data-answer="decline_cost" data-key="escape">Don&#39;t pay <kbd>Esc<\/kbd>/);
    assert.doesNotMatch(html, /Return/);
    const fr = payAskHtml(model, FR, CATALOGUE);
    assert.match(fr, /Pour activer <b>Laffitte<\/b>\./);
    assert.match(fr, />Ne pas payer <kbd>Échap<\/kbd>/);
    const offers = payOffers(model.actions);
    assert.equal(donGesture(offers, 's0-d02'), 'engage_don:s0-d02');
    assert.equal(donGesture(offers, 's0-d06'), null, 'une épuisée ne s’engage pas');
});

test('due.return — « Return 1 DON!! », la DON!! engagée au renvoi marquée ; un clic la renvoie ou la reprend', () => {
    const payment = { seat: 0, for: { kind: 'activate_effect', card: 's0-c09' }, due: { rest: 0, return: 1, cards: 0 },
        engaged: [], returning: [], chosen: [] };
    const open = readBoard(served({ awaiting: { kind: 'pay', seat: 0, about: ['s0-c09'], amount: 0 }, payment,
        legalActions: [action('decline_cost'), action('return_don', 's0-d01'), action('return_don', 's0-d06'),
            action('pay_cost', ['s0-d01']), action('pay_cost', ['s0-d06'])] }), 0);
    const html = payAskHtml(open, EN, CATALOGUE);
    assert.match(html, /<p class="op-side__q">Return 1 DON!!<\/p>/);
    assert.match(html, /Click the DON!! to return to the DON!! deck/);
    assert.doesNotMatch(html, /data-answer="pay_cost/, 'aucune répartition choisie pour le joueur');
    assert.match(payAskHtml(open, FR, CATALOGUE), /Renvoyer 1 DON!!/);
    const offers = payOffers(open.actions);
    assert.equal(offers.confirm, null);
    assert.equal(donGesture(offers, 's0-d06'), 'return_don:s0-d06', 'une épuisée se renvoie aussi');
    const engaged = readBoard(served({ awaiting: { kind: 'pay', seat: 0, about: ['s0-c09'], amount: 0 },
        payment: { ...payment, returning: ['s0-d01'] },
        legalActions: [action('decline_cost'), action('disengage_don', 's0-d01'), action('pay_cost')] }), 0);
    assert.deepEqual(engaged.payment.returning, ['s0-d01']);
    assert.equal(engaged.payment.dueReturn, 1);
    const zone = costZoneHtml(engaged.seats[0], EN, engaged.payment.engaged, [], engaged.payment.returning);
    assert.match(zone, /<span class="op-don__card is-chosen" data-don="s0-d01" data-returning>/);
    assert.equal((zone.match(/is-chosen/g) ?? []).length, 1);
    assert.equal(donGesture(payOffers(engaged.actions), 's0-d01'), 'disengage_don:s0-d01');
    assert.match(payAskHtml(engaged, EN, CATALOGUE), /data-answer="pay_cost" data-key="enter">Confirm/);
});

test('due.rest et due.return ensemble — les deux lignes ; une DON!! offerte aux deux s’engage d’abord', () => {
    const payment = { seat: 0, for: { kind: 'activate_effect', card: 's0-c09' }, due: { rest: 1, return: 1, cards: 0 },
        engaged: [], returning: [], chosen: [] };
    const model = readBoard(served({ awaiting: { kind: 'pay', seat: 0, about: ['s0-c09'], amount: 1 }, payment,
        legalActions: [action('engage_don', 's0-d01'), action('return_don', 's0-d01'), action('decline_cost')] }), 0);
    const html = payAskHtml(model, EN, CATALOGUE);
    assert.match(html, /<p class="op-side__q">Pay 1 DON!!<\/p><p class="op-side__why" data-pay-return>Return 1 DON!!/);
    assert.equal(donGesture(payOffers(model.actions), 's0-d01'), 'engage_don:s0-d01');
});

test('due.cards — le « Oui » d’OP17-086 : la demande `target` dite comme un paiement, « Don’t pay »', () => {
    const payment = { seat: 0, for: { kind: 'respond_to_effect', card: 's0-c08' },
        due: { rest: 0, return: 0, cards: 1 }, engaged: [], returning: [], chosen: [] };
    const model = readBoard(served({ awaiting: { kind: 'target', seat: 0, about: ['s0-c08'], amount: 1 }, payment,
        legalActions: [action('choose_nothing'), action('choose_target', 's0-c17'), action('choose_target', 's0-c35')]
    }), 0);
    const request = requestOf(model);
    assert.equal(request.cost, true);
    assert.deepEqual(request.candidates, ['s0-c17', 's0-c35']);
    assert.equal(request.picks.get('s0-c17'), 'choose_target:s0-c17');
    const html = requestAskHtml(model, EN, CATALOGUE);
    assert.match(html, /Pay the cost: choose 1 card\(s\)/);
    assert.match(html, /To pay for <b>Laffitte<\/b>\./);
    assert.match(html, /data-answer="choose_nothing" data-key="escape">Don&#39;t pay <kbd>Esc<\/kbd>/);
    assert.match(requestAskHtml(model, FR, CATALOGUE), /Payez le coût : choisissez 1 carte\(s\)/);
    const effect = readBoard(served({ awaiting: { kind: 'target', seat: 0, about: ['s0-c08'], amount: 1 },
        legalActions: [action('choose_nothing'), action('choose_target', 's0-c17')] }), 0);
    assert.equal(requestOf(effect).cost, false, 'sans paiement servi, une demande d’effet comme avant');
    assert.match(requestAskHtml(effect, EN, CATALOGUE), />Choose nothing </);
});

test('le coût facultatif : le « oui ou non » dit le texte servi de l’effet, son coût compris (6.4)', () => {
    const text = 'You may trash 1 {Elbaph} type card from your hand: Draw 2 cards.';
    const model = readBoard(served({ awaiting: { kind: 'choice', seat: 0, about: ['s0-c08'], amount: 1,
        source: { card: 's0-c08', effect: 't0', text } },
    legalActions: [action('apply_effect'), action('decline_effect')] }), 0);
    const html = requestAskHtml(model, EN, CATALOGUE);
    assert.match(html, /data-request-text>You may trash 1 \{Elbaph\} type card from your hand: Draw 2 cards\.</);
    assert.match(html, /data-answer="apply_effect"/);
});

test('un `pay_cost` nu seul est « Confirm » ; le paiement d’une carte jouée garde « Cancel »', () => {
    const offers = payOffers([action('pay_cost', ['s0-d01']), action('pay_cost'), action('decline_play', 's0-c10')]);
    assert.equal(offers.confirm, 'pay_cost');
    assert.equal(offers.cancel, 'decline_play:s0-c10');
    const play = readBoard(served({ awaiting: { kind: 'pay', seat: 0, about: ['s0-c17'], amount: 4 },
        payment: { seat: 0, for: { kind: 'play_card', card: 's0-c17' }, due: { rest: 4, return: 0, cards: 0 },
            engaged: [] }, legalActions: [action('decline_play', 's0-c17'), action('pay_cost')] }), 0);
    const html = payAskHtml(play, EN, CATALOGUE);
    assert.match(html, /To play <b>Gerd<\/b>\./);
    assert.match(html, />Cancel <kbd>Esc<\/kbd>/);
});

test('l’activation jouée, vue des deux sièges : le coût (DON!! épuisée ou renvoyée, la carte épuisée), sans partiel', () => {
    const step = { sequence: 11, kind: 'activate_effect', seat: 0, moves: [
        { kind: 'don', seat: 0, count: 1, from: 'active', to: 'rested', card: null },
        { kind: 'don', seat: 0, count: 1, from: 'rested', to: 'don_deck', card: null },
        { kind: 'rest', seat: 0, cards: ['s0-c08'] }] };
    for (const viewer of [0, 1]) {
        const data = served();
        data.projection.forSeat = viewer;
        data.projection.step = step;
        const calls = planStep(readStep(data), readBoard(data, viewer), viewer).flat();
        const ops = calls.map((call) => call.op);
        assert.ok(ops.includes('rest'), 'chaque siège voit la carte s’épuiser');
        assert.deepEqual(calls.filter((call) => call.op === 'don').map((call) => [call.from, call.to]),
            [['active', 'rested'], ['rested', 'don_deck']]);
    }
});
