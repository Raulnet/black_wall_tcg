/*
 * Ordonner les effets déclenchés ensemble (cyberpunk E9/5.27) : `board-trigger-order.js`, éprouvé sans navigateur sur ce
 * que la partie de fixture `cyberpunk-effects` sert au point `effect-order`, relevé le 2026-12-14 (tour 4, rien ne se
 * résout, Zetatech Faceplate et Augmented Negotiators en attente au siège 0, la demande `order_effects` posée au siège
 * 0, sans effet demandé, une offre `resolve_effect` par effet). On éprouve une entrée par offre servie dans l'ordre
 * servi, chacune la carte et le texte servi de la ligne de son effet, le nombre d'effets qui attendent, une source
 * cachée nommée par sa place sans texte, et la main passée à la forme générique quand une offre ne désigne aucun effet
 * de la file.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { triggerHtml } from '../../../public/js/session-cyberpunk/board-trigger.js';
import { queueHtml } from '../../../public/js/session-cyberpunk/board-queue.js';
import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';

const T = { 'trigger.sub': 'Une entrée par action offerte.',
    'queue.title': 'EN ATTENTE', 'queue.hint': 'un effet à la fois', 'ask.react_key': 'Entrée',
    'order.count': "{n} effets attendent ensemble : choisissez celui qui se résout d'abord." };
const CARDS = { 'zetatech-faceplate': { name: 'Zetatech Faceplate' },
    'augmented-negotiators': { name: 'Augmented Negotiators' } };
const CTX = { t: T, cards: CARDS };
const FACEPLATE = 'When this Unit or Legend is spent, adjust a Gig by up to 1. Then, if you control 3 or more Gigs'
    + ' with different values, draw 1.';
const NEGOTIATORS = 'When this Unit uses {Blocker}, a Rival discards 1.';

const resolve = (e) => ({ id: `resolve_effect:e${e}`, kind: 'resolve_effect', label: 'Résoudre cet effet',
    rule: '10.12', designates: [`e${e}`], cost: null, gain: null });
const queued = (effect, source, card, text) => ({ effect, seat: 0, source, card, line: 1, text });

/** La projection servie au point `effect-order`, réduite à ce que la page lit. */
function served(overrides = {}) {
    return { projection: {
        sequence: 66, viewer: 0, turn: 4, phase: 'main', activeSeat: 1,
        awaiting: { seat: 0, kind: 'order_effects', label: "Choisissez l'effet à résoudre", rule: '10.12',
            effect: null },
        legalActions: [resolve(2), resolve(3)],
        effects: { queue: [queued(2, 's0-m25', 'zetatech-faceplate', FACEPLATE),
            queued(3, 's0-m04', 'augmented-negotiators', NEGOTIATORS)], resolving: null, suspended: null, sights: [] },
        board: { seats: [{ seat: 0, dice: { fixer: [], gig: [] } }, { seat: 1, dice: { fixer: [], gig: [] } }] },
        state: { attack: null, seats: [{ seat: 0, zones: { field: [{ id: 's0-m04', card: 'augmented-negotiators' }] } },
            { seat: 1, zones: { field: [] } }] },
        ...overrides,
    } };
}

const model = (overrides) => readBoard(served(overrides));
const actions = (html) => [...html.matchAll(/data-action="([^"]+)"/g)].map((m) => m[1]);

test('order_effects : une entrée par effet offert, dans l\'ordre servi, sa carte, son nom et le texte de sa ligne', () => {
    const html = triggerHtml(model(), CTX);
    assert.match(html, /data-trigger-kind="order_effects"/);
    assert.match(html, /data-trigger-q>Choisissez l&#39;effet à résoudre<\/h2>/);
    assert.match(html, /<span class="cp-modal__rule">10\.12<\/span>/);
    assert.match(html, /data-order-count>2 effets attendent ensemble : choisissez celui qui se résout d/);
    assert.deepEqual(actions(html), ['resolve_effect:e2', 'resolve_effect:e3']);
    assert.match(html, /class="cp-act ca-act--card" data-action="resolve_effect:e2" data-trigger-entry>/);
    assert.match(html, /<b>Zetatech Faceplate<\/b><small>When this Unit or Legend is spent, adjust a Gig by up to 1\./);
    assert.match(html, /<b>Augmented Negotiators<\/b><small>When this Unit uses \{Blocker\}, a Rival discards 1\.<\/small>/);
    assert.doesNotMatch(html, /data-trigger-source/, 'aucun effet n\'est demandé : pas de source');
    assert.doesNotMatch(html, /data-trigger-last/, 'aucune offre ne s\'oppose à rien : aucune entrée sur Entrée');
    assert.doesNotMatch(html, /tabindex/, 'aucune carte de la fenêtre ne prend le focus de la table');
    assert.doesNotMatch(html, /data-id="s0-/, 'aucune vignette ne porte l\'identité d\'une carte de la table');
});

test('order_effects : l\'ordre servi fait foi, l\'écran ne le refait pas', () => {
    const html = triggerHtml(model({ legalActions: [resolve(3), resolve(2)] }), CTX);
    assert.deepEqual(actions(html), ['resolve_effect:e3', 'resolve_effect:e2']);
});

test('order_effects : trois effets, puis la demande qui revient sur les deux qui restent', () => {
    const third = queued(7, 's0-m09', 'zetatech-faceplate', FACEPLATE);
    const three = model({ legalActions: [resolve(2), resolve(3), resolve(7)],
        effects: { ...served().projection.effects, queue: [...served().projection.effects.queue, third] } });
    assert.match(triggerHtml(three, CTX), /data-order-count>3 effets attendent/);
    const back = model({ legalActions: [resolve(3), resolve(7)], effects: { resolving: null, suspended: null,
        sights: [], queue: [served().projection.effects.queue[1], third] } });
    const html = triggerHtml(back, CTX);
    assert.deepEqual(actions(html), ['resolve_effect:e3', 'resolve_effect:e7']);
    assert.match(html, /data-order-count>2 effets attendent/);
});

test('order_effects : une source cachée est nommée par son nom servi, sans vignette ni texte', () => {
    const effects = { ...served().projection.effects, queue: [served().projection.effects.queue[0],
        { effect: 3, seat: 0, source: 's0-l2', card: null, line: 0, text: 'fuite',
            name: 'Carte cachée des Legends de Player 1' }] };
    const html = triggerHtml(model({ effects }), CTX);
    assert.match(html, /<b>Carte cachée des Legends de Player 1<\/b>/);
    assert.doesNotMatch(html, /fuite/, 'le texte d\'une source cachée n\'entre pas dans le DOM');
    assert.deepEqual(actions(html), ['resolve_effect:e2', 'resolve_effect:e3']);
});

test('order_effects : une offre qui ne désigne aucun effet de la file rend la main à la forme générique', () => {
    const html = triggerHtml(model({ legalActions: [resolve(2), resolve(9)] }), CTX);
    assert.doesNotMatch(html, /data-order-count/);
    assert.match(html, /<b>Zetatech Faceplate · Résoudre cet effet<\/b>/, 'la forme générique de la 5.26');
    assert.deepEqual(actions(html), ['resolve_effect:e2', 'resolve_effect:e9'], 'aucune offre perdue');
});

test('la file suit le choix : l\'effet choisi en cours, l\'autre en attente, dans l\'ordre servi', () => {
    const before = queueHtml(model(), CTX);
    assert.deepEqual([...before.matchAll(/data-effect="(\d+)"/g)].map((m) => m[1]), ['2', '3']);
    assert.doesNotMatch(before, /is-now/, 'rien ne se résout pendant la demande');
    const after = queueHtml(model({ awaiting: { seat: 0, kind: 'choose_targets', label: 'Choisir', effect: null },
        legalActions: [], effects: { queue: [served().projection.effects.queue[0]], suspended: null, sights: [],
            resolving: { ...served().projection.effects.queue[1], next: 'effects.0' } } }), CTX);
    assert.deepEqual([...after.matchAll(/data-effect="(\d+)"/g)].map((m) => m[1]), ['3', '2']);
    assert.match(after, /class="ca-queue__item is-now" data-effect="3"/);
});
