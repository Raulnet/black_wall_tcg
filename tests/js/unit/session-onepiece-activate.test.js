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
import { activateEntries, activateHtml, activateOffers, offersActivate } from
    '../../../public/js/session-onepiece/board-activate.js';
import { menuEntries, menuHtml } from '../../../public/js/session-onepiece/board-card-menu.js';
import { donGesture, donMenuEntries, payAskHtml, payOffers } from '../../../public/js/session-onepiece/board-pay.js';
import { COST_PARTS, costLabel, requestAskHtml, requestOf, targetShape } from
    '../../../public/js/session-onepiece/board-request.js';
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

test('les activations offertes : par carte, dans l’ordre servi ; un bouton chacune dans la Demande `main`, gardé', () => {
    // Le bouton reste à côté du menu de la carte (fiche 4.18.1, écart 1) : au toucher, rien n’ouvre celui d’un attaquant.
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

test('le menu d’une carte : zéro, une, deux entrées « Activate » dans l’ordre servi, puis « Details »', () => {
    const model = readBoard(served({ legalActions: [action('activate_effect', 's0-c08', 1),
        action('activate_effect', 's0-c09', 1), action('activate_effect', 's0-c09', 2), action('end_main_phase')] }), 0);
    // Zéro : une carte que l’offre ne nomme pas n’a que « Details ».
    assert.deepEqual(activateEntries(model, 's0-c00', EN), []);
    assert.deepEqual(menuEntries('OP16-001', CATALOGUE, activateEntries(model, 's0-c00', EN)), [{ key: 'details' }]);
    // Une : « Activate », l’identifiant servi dessus.
    const one = activateEntries(model, 's0-c08', EN);
    assert.deepEqual(one, [{ key: 'activate', answer: 'activate_effect:s0-c08=1', label: 'Activate' }]);
    const html = menuHtml(menuEntries('OP09-095', CATALOGUE, one), EN);
    assert.match(html,
        /tabindex="-1" data-menu-entry="activate" data-menu-answer="activate_effect:s0-c08=1">Activate<\/button>/);
    assert.ok(html.indexOf('data-menu-entry="activate"') < html.indexOf('data-menu-entry="details"'), 'avant Details');
    // Deux : distinguées par le rang servi de l’effet (`value`), seul ce que le serveur sert qui les distingue.
    const two = activateEntries(model, 's0-c09', EN);
    assert.deepEqual(two.map((entry) => [entry.answer, entry.label]),
        [['activate_effect:s0-c09=1', 'Activate · effect 1'], ['activate_effect:s0-c09=2', 'Activate · effect 2']]);
    assert.deepEqual(activateEntries(model, 's0-c09', FR).map((entry) => entry.label),
        ['Activer · effet 1', 'Activer · effet 2']);
    assert.deepEqual(menuEntries('OP17-063', CATALOGUE, two).map((entry) => entry.answer ?? entry.key),
        ['activate_effect:s0-c09=1', 'activate_effect:s0-c09=2', 'details']);
});

test('l’entrée d’une activation offerte sans effet (`idle`, 6.13) porte le repère « no effect »', () => {
    const model = readBoard(served({ legalActions: [{ ...action('activate_effect', 's0-c00', 0), idle: true }] }), 0);
    const [entry] = activateEntries(model, 's0-c00', EN);
    assert.equal(entry.answer, 'activate_effect:s0-c00=0');
    assert.match(entry.label, /^Activate<span class="op-void" data-fx-void>no effect<\/span>$/);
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

test('la DON!! à double usage (offre montée, ADR 0487 point 2) : le clic l’épuise, son menu propose les deux gestes', () => {
    // Aucune partie relevée ne sert ce cas (fiche 4.18) : l’offre est montée ici, et tenue par ce seul test.
    const payment = { seat: 0, for: { kind: 'activate_effect', card: 's0-c09' }, due: { rest: 1, return: 1, cards: 0 },
        engaged: [], returning: [], chosen: [] };
    const model = readBoard(served({ awaiting: { kind: 'pay', seat: 0, about: ['s0-c09'], amount: 1 }, payment,
        legalActions: [action('engage_don', 's0-d01'), action('return_don', 's0-d01'), action('engage_don', 's0-d02'),
            action('return_don', 's0-d06'), action('decline_cost')] }), 0);
    const offers = payOffers(model.actions);
    assert.equal(donGesture(offers, 's0-d01'), 'engage_don:s0-d01', 'le clic simple l’épuise');
    const both = donMenuEntries(offers, 's0-d01', EN);
    assert.deepEqual(both.map((entry) => [entry.key, entry.answer, entry.label]), [
        ['don_engage', 'engage_don:s0-d01', 'Engage'], ['don_return', 'return_don:s0-d01', 'Return to the DON!! deck']]);
    assert.deepEqual(donMenuEntries(offers, 's0-d01', FR).map((entry) => entry.label),
        ['Engager', 'Renvoyer au deck DON!!']);
    // Un seul geste offert : le clic suffit, le menu n’a rien à proposer (une DON!! n’a pas de « Details »).
    assert.deepEqual(donMenuEntries(offers, 's0-d02', EN), []);
    assert.deepEqual(donMenuEntries(offers, 's0-d06', EN), []);
    assert.deepEqual(menuEntries(undefined, CATALOGUE, both).map((entry) => entry.key), ['don_engage', 'don_return']);
    assert.match(menuHtml(both, EN), /data-menu-entry="don_return" data-menu-answer="return_don:s0-d01">Return to the DON!! deck</);
});

test('due.cards — le « Oui » d’OP17-086 : la demande `target` dite comme un paiement, « Back » seul servi', () => {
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
    // Sans `decline_cost` servi, le refus ordinaire garde Échap et dit ce qu'il fait : revenir (E6/4.18.2).
    assert.match(html, /data-answer="choose_nothing" data-key="escape">Back <kbd>Esc<\/kbd>/);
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

/* ------------------------------------------------------- le coût facultatif à l'écran (E6/4.18.2, E5/4.24.1) */

/** La carte du coût d'OP17-086 : l'offre `target` d'un coût porte `decline_cost` à côté de `choose_nothing`. */
const CARD_COST = { seat: 0, for: { kind: 'respond_to_effect', card: 's0-c08' },
    due: { rest: 0, return: 0, cards: 1 }, engaged: [], returning: [], chosen: [] };

test('targetShape — avec `decline_cost` : la désignation posée, les deux refus dans l’ordre servi ; sans, comme avant', () => {
    const offer = [action('choose_nothing'), action('decline_cost'), action('choose_target', 's0-c17'),
        action('choose_target', 's0-c35')];
    const model = readBoard(served({ awaiting: { kind: 'target', seat: 0, about: ['s0-c08'], amount: 1 },
        payment: CARD_COST, legalActions: offer }), 0);
    const shape = targetShape(model);
    assert.notEqual(shape, null, 'la désignation d’un coût se pose de nouveau');
    assert.deepEqual(shape.candidates, ['s0-c17', 's0-c35']);
    assert.deepEqual(shape.refusals, [{ id: 'choose_nothing', kind: 'choose_nothing' },
        { id: 'decline_cost', kind: 'decline_cost' }]);
    assert.equal(requestOf(model).cost, true);
    const html = requestAskHtml(model, EN, CATALOGUE);
    // « Back » revient à la question (sans touche), « Don't pay » abandonne le coût (Échap) — dans l'ordre servi.
    assert.match(html, /data-answer="choose_nothing">Back<\/button><button type="button" class="op-btn op-btn--ghost" data-answer="decline_cost" data-key="escape">Don&#39;t pay <kbd>Esc<\/kbd>/);
    assert.match(requestAskHtml(model, FR, CATALOGUE), />Retour<\/button>.*>Ne pas payer <kbd>Échap<\/kbd>/s);
    const reversed = readBoard(served({ awaiting: { kind: 'target', seat: 0, about: ['s0-c08'], amount: 1 },
        payment: CARD_COST, legalActions: [offer[1], offer[0], ...offer.slice(2)] }), 0);
    assert.ok(requestAskHtml(reversed, EN, CATALOGUE).indexOf('decline_cost')
        < requestAskHtml(reversed, EN, CATALOGUE).indexOf('choose_nothing'), 'l’ordre servi, pas un ordre de l’écran');
    const plain = readBoard(served({ awaiting: { kind: 'target', seat: 0, about: ['s0-c08'], amount: 1 },
        legalActions: [action('choose_nothing'), action('choose_target', 's0-c17')] }), 0);
    assert.deepEqual(targetShape(plain).refusals, [{ id: 'choose_nothing', kind: 'choose_nothing' }]);
    assert.match(requestAskHtml(plain, EN, CATALOGUE), /data-answer="choose_nothing" data-key="escape">Choose nothing/);
    const other = readBoard(served({ awaiting: { kind: 'target', seat: 0, about: ['s0-c08'], amount: 1 },
        legalActions: [action('choose_target', 's0-c17'), action('apply_effect')] }), 0);
    assert.equal(targetShape(other), null, 'une réponse d’un autre genre : la demande reste imprimée');
});

/** La demande `choice` d'un « You may … : » qui nomme son coût (`awaiting.cost`), les deux réponses servies. */
const mayCost = (parts, due = { rest: 0, return: 0, cards: 0 }) => readBoard(served({ awaiting: { kind: 'choice',
    seat: 0, about: ['s0-c08'], amount: null, upTo: false, declinable: true, zones: [],
    source: { card: 's0-c08', effect: 't0', text: '[On Play] (the served text)' }, cost: { due, parts } },
legalActions: [action('apply_effect'), action('decline_effect')] }), 0);

test('« Pay ①? » — un coût en DON!! se dit par son symbole : « Pay ① », « Don’t pay », chacun l’identifiant servi', () => {
    const model = mayCost([{ kind: 'rest_don', count: 1 }], { rest: 1, return: 0, cards: 0 });
    assert.deepEqual(requestOf(model).cost.parts, [{ kind: 'rest_don', count: 1 }]);
    const html = askHtml(model, EN, { live: true, catalogue: CATALOGUE });
    assert.match(html, /<p class="op-side__q" data-request-cost-q>Pay ①\?<\/p>/);
    assert.match(html, /data-answer="apply_effect" data-key="enter">Pay ① <kbd>Enter<\/kbd>/);
    assert.match(html, /data-answer="decline_effect" data-key="escape">Don&#39;t pay <kbd>Esc<\/kbd>/);
    assert.doesNotMatch(html, /Apply this effect\?/);
    assert.match(html, /data-request-text>\[On Play\] \(the served text\)</);
    const fr = requestAskHtml(model, FR, CATALOGUE);
    assert.match(fr, />Payer ① \?</);
    assert.match(fr, />Payer ① <kbd>Entrée<\/kbd>.*>Ne pas payer <kbd>Échap<\/kbd>/s);
    assert.match(requestAskHtml(mayCost([{ kind: 'rest_don', count: 2 }]), EN, CATALOGUE), />Pay ②\?</);
    assert.match(requestAskHtml(mayCost([{ kind: 'return_don', count: 6 }]), EN, CATALOGUE), />Pay DON!! −6\?</);
    assert.match(requestAskHtml(mayCost([{ kind: 'rest_don', count: 1 }, { kind: 'return_don', count: 1 }]), EN,
        CATALOGUE), />Pay ①, DON!! −1\?</);
});

test('« Pay the cost? » — chaque genre de part relevé a son libellé, dans les deux langues, son `count` dedans', () => {
    const said = {
        trash_hand: ['trash 1 card(s) from your hand', 'défausser 1 carte(s) de votre main'],
        return_field: ['return 1 of your Characters', 'renvoyer 1 de vos Personnages'],
        rest_this: ['rest this card', 'épuiser cette carte'],
        reveal_hand: ['reveal 1 card(s) from your hand', 'révéler 1 carte(s) de votre main'],
        trash_deck: ['trash 3 card(s) from the top of your deck', 'défausser 3 carte(s) du dessus de votre deck'],
    };
    assert.deepEqual([...Object.keys(said), 'rest_don', 'return_don'].sort(), [...COST_PARTS].sort());
    for (const [kind, [en, fr]] of Object.entries(said)) {
        const model = mayCost([{ kind, count: kind === 'trash_deck' ? 3 : 1 }]);
        const html = requestAskHtml(model, EN, CATALOGUE);
        assert.match(html, /data-request-cost-q>Pay the cost\?</, kind);
        assert.ok(html.includes(`data-request-cost>Cost: ${en}.<`), kind);
        assert.match(html, /data-answer="apply_effect" data-key="enter">Pay the cost <kbd>/, kind);
        assert.ok(requestAskHtml(model, FR, CATALOGUE).includes(`Coût : ${fr}.`), kind);
    }
    assert.equal(costLabel({ due: { rest: 1, return: 0, cards: 1 }, parts: [{ kind: 'rest_don', count: 1 },
        { kind: 'trash_hand', count: 1 }] }, EN), '①, trash 1 card(s) from your hand');
    assert.equal(costLabel(null, EN), null, 'sans coût servi, « Apply this effect? » comme avant');
});

test('un genre de part inconnu lève, comme un genre de mouvement inconnu', () => {
    assert.throws(() => costLabel({ due: { rest: 0, return: 0, cards: 1 }, parts: [{ kind: 'life_to_hand', count: 1 }] },
        EN), /unknown_cost_part:life_to_hand/);
    assert.throws(() => requestAskHtml(mayCost([{ kind: 'turn_life', count: 1 }]), EN, CATALOGUE),
        /unknown_cost_part:turn_life/);
});

test('le rang d’un « Oui » payé, tel qu’il est servi (OP17-086, la liste Koala, graine 2, rang 10) : le coût part, puis la carte s’illumine', () => {
    // Le rang réel relevé par `session-onepiece-activate.spec.js` (fiche 4.18.2, mesures) : le mouvement du coût, puis
    // l'`effect` de la carte (ADR 0484 point 5) ; le plateau le joue dans l'ordre servi, sans rien réordonner.
    const step = { sequence: 10, kind: 'respond_to_effect', seat: 0, moves: [
        { kind: 'move', card: 's0-c17', from: { seat: 0, zone: 'hand' }, to: { seat: 0, zone: 'trash' }, faceDown: false },
        { kind: 'effect', seat: 0, card: 's0-c08', effect: 't0', window: 'on_play', outcome: 'executed' }] };
    for (const viewer of [0, 1]) {
        const data = served();
        data.projection.forSeat = viewer;
        data.projection.step = step;
        data.projection.state.seats[0].zones.trash = [card('s0-c17', 'OP17-086')];
        data.projection.state.seats[0].zones.hand = [card('s0-c35', 'OP17-090')];
        const ops = planStep(readStep(data), readBoard(data, viewer), viewer).flat().map((call) => call.op);
        const effect = ops.indexOf('effect');
        assert.ok(effect > 0, `${viewer} : ${ops.join(',')}`);
        assert.ok(ops.slice(0, effect).some((op) => op !== 'effect'), `${viewer} : le coût avant l’illumination`);
    }
});
