/*
 * La fenêtre de consultation (cyberpunk E9/5.36) : `board-trigger-look.js` et `board-look.js`, éprouvés sans navigateur
 * sur ce que la partie de fixture `cyberpunk-effects` sert aux DEUX sièges, relevé le 2026-12-15 par la projection :
 * au point `search-reveal` (rang 109), le {Play} de Hanako Arasaka a cherché les quatre cartes du dessus du deck du
 * siège 0 — `effects.sights` les sert au siège 0 seul (`seats: [0]`), `[]` au siège 1 ; la demande `choose_targets`
 * (« jusqu'à 3 ») offre sept sélections puis `choose_no_target`. Au pas de la révélation (deux rangs plus loin), les
 * trois cartes choisies sont servies aux deux sièges, la quatrième au siège 0 seul.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { triggerHtml } from '../../../public/js/session-cyberpunk/board-trigger.js';
import { chooseLookTargets, lookHtml } from '../../../public/js/session-cyberpunk/board-trigger-look.js';
import { lookGestureOf } from '../../../public/js/session-cyberpunk/board-look.js';
import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';

const T = { 'trigger.sub': 'Une entrée par action offerte.', 'queue.hidden': 'Carte cachée · {place}',
    'ask.react_key': 'Entrée', 'card.facedown': 'Carte face cachée', 'zone.deck': 'Deck',
    'target.count_upto': "Choisissez jusqu'à {max} cartes : zéro est permis.", 'target.where_p1': 'Votre {zone}',
    'target.where_p2': '{zone} adverse', 'target.selection': '{n} cartes ensemble',
    'look.title': 'Cartes consultées · {n}', 'look.private': 'seul vous les voyez',
    'look.shared': 'vues des deux joueurs', 'look.mixed': 'les révélées sont vues des deux joueurs',
    'look.revealed': 'Révélée', 'look.aria': 'Les cartes que l\'effet en cours vous montre' };
const CARDS = { 'secondhand-bombus': { name: 'Secondhand Bombus' },
    'adrenaline-converter': { name: 'Adrenaline Converter' },
    'augmented-negotiators': { name: 'Augmented Negotiators' }, 'mandibular-upgrade': { name: 'Mandibular Upgrade' },
    'hanako-arasaka-in-a-gilded-cage': { name: 'Hanako Arasaka' } };
const CTX = { t: T, cards: CARDS };
const REVEAL = 'Reveal any number of cards with cost equal to any friendly Gig values';
const SEARCHED = [['s0-m01', 'secondhand-bombus'], ['s0-m22', 'adrenaline-converter'],
    ['s0-m05', 'augmented-negotiators'], ['s0-m19', 'mandibular-upgrade']];
const SELECTIONS = [['s0-m01', 's0-m22', 's0-m05'], ['s0-m01', 's0-m22'], ['s0-m01', 's0-m05'], ['s0-m22', 's0-m05'],
    ['s0-m01'], ['s0-m22'], ['s0-m05']];

const sight = ([card, printed], seats) => ({ card, printed, owner: 0, zone: 'deck', seats });
const offer = (keys) => ({ id: `choose_targets:${keys.join(',')}`, kind: 'choose_targets', label: 'Choisir',
    rule: '10.31.2', designates: keys, cost: null, gain: null });
const NONE = { id: 'choose_no_target', kind: 'choose_no_target', label: 'Ne choisir aucune cible', rule: '2.8',
    designates: [], cost: null, gain: null };

/** La projection servie au siège `viewer` au point `search-reveal`, réduite à ce que la page lit. */
function served(viewer, sights, overrides = {}) {
    const asked = viewer === 0;

    return { projection: {
        sequence: 0, viewer, turn: 5, phase: 'main', activeSeat: 0,
        awaiting: { seat: 0, kind: 'choose_targets', label: 'Choisissez les cibles', rule: '10.31.2',
            effect: { effect: 5, source: 's0-m07', card: 'hanako-arasaka-in-a-gilded-cage', line: 0,
                at: 'effects.1.target', text: REVEAL, rule: '10.31.2', min: 0, max: 3 } },
        legalActions: asked ? [...SELECTIONS.map(offer), NONE] : [],
        effects: { queue: [], resolving: { effect: 5, seat: 0, source: 's0-m07',
            card: 'hanako-arasaka-in-a-gilded-cage', line: 0, text: `{Play} … ${REVEAL} …`, next: 'effects.1' },
        suspended: null, sights },
        board: { seats: [{ seat: 0, bodies: [] }, { seat: 1, bodies: [] }] },
        state: { seats: [{ seat: 0, zones: { field: [{ id: 's0-m07', card: 'hanako-arasaka-in-a-gilded-cage', owner: 0,
            faceUp: true, state: 'ready' }] } }, { seat: 1, zones: { field: [] } }] },
        ...overrides,
    } };
}

const actions = (html) => [...html.matchAll(/data-action="([^"]+)"/g)].map((m) => m[1]);
const looked = (html) => [...html.matchAll(/data-look-card="([^"]+)" data-look-shown="([^"]+)"/g)]
    .map((m) => [m[1], m[2]]);

test('search-reveal, siège 0 : les cartes consultées dans la fenêtre, une entrée par combinaison servie', () => {
    const model = readBoard(served(0, SEARCHED.map((one) => sight(one, [0]))));
    const html = triggerHtml(model, CTX);
    assert.match(html, /data-trigger-kind="choose_targets"/);
    assert.deepEqual(looked(html), SEARCHED.map(([card]) => [card, 'self']));
    assert.match(html, /<p class="ca-look__t" data-look-title>Cartes consultées · 4 · <small>seul vous les voyez/);
    assert.match(html, /<figcaption>Votre Deck<\/figcaption>/);
    assert.match(html, /data-target-count>Choisissez jusqu(?:'|&#39;)à 3 cartes : zéro est permis\./);
    assert.deepEqual(actions(html), [...SELECTIONS.map((keys) => `choose_targets:${keys.join(',')}`),
        'choose_no_target']);
    assert.match(html,
        /data-action="choose_targets:s0-m01,s0-m22,s0-m05"[^>]*><span class="ca-act__art ca-look__art">/);
    assert.match(html,
        /<b>Secondhand Bombus \+ Adrenaline Converter \+ Augmented Negotiators<\/b><small>3 cartes ensemble/);
    assert.match(html, /<b>Adrenaline Converter<\/b><small>Votre Deck<\/small>/);
    assert.match(html, /data-action="choose_no_target"[^>]*>.*<b>Ne choisir aucune cible<\/b><\/span><\/button>/,
        'sans touche (ADR 0848)');
    assert.doesNotMatch(html, /data-id="s0-/, 'aucune carte vue ne porte d\'identité dans la fenêtre');
    assert.equal(lookHtml(model, CTX, true), '', 'la fenêtre des déclenchements les montre déjà');
});

test('search-reveal, siège 1 : rien n\'est servi, rien ne se peint, rien de caché dans le DOM', () => {
    const model = readBoard(served(1, []));
    assert.equal(triggerHtml(model, CTX), '');
    assert.equal(lookHtml(model, CTX, false), '');
});

test('la révélation : le siège 1 voit les trois révélées, jamais la quatrième', () => {
    const revealed = SEARCHED.slice(0, 3).map((one) => sight(one, [0, 1]));
    const html = lookHtml(readBoard(served(1, revealed, { awaiting: null })), CTX, false);
    assert.match(html, /^<div class="ca-look" role="region"[^>]*data-look-window>/);
    assert.deepEqual(looked(html), SEARCHED.slice(0, 3).map(([card]) => [card, 'both']));
    assert.match(html, /Cartes consultées · 3 · <small>vues des deux joueurs/);
    assert.match(html, /<figcaption>Deck adverse · Révélée<\/figcaption>/);
    assert.doesNotMatch(html, /Mandibular|s0-m19|<button/);
    const mine = lookHtml(readBoard(served(0, [...revealed, sight(SEARCHED[3], [0])], { awaiting: null,
        legalActions: [] })), CTX, false);
    assert.deepEqual(looked(mine).map(([, shown]) => shown), ['both', 'both', 'both', 'self']);
    assert.match(mine, /les révélées sont vues des deux joueurs/);
});

test('une pièce désignée hors des cartes vues : le rendu passe la main', () => {
    const model = readBoard(served(0, [sight(SEARCHED[0], [0])]));
    const question = { kind: 'choose_targets', offers: model.legalActions };
    assert.equal(chooseLookTargets.shows(question, { t: T, cards: CARDS, model }), null);
    assert.equal(chooseLookTargets.entries(question, { t: T, cards: CARDS, model }), null);
});

test('les pas qui déplacent les cartes consultées nomment le geste, les autres non', () => {
    const shown = { kind: 'imposed', step: 'resolve_instruction', seat: 0, revealed: { verb: 'reveal',
        shown: { cards: ['s0-m01', 's0-m22', 's0-m05'], seats: [0, 1] } } };
    assert.deepEqual(lookGestureOf(shown).shown, ['s0-m01', 's0-m22', 's0-m05']);
    const added = { kind: 'imposed', step: 'resolve_instruction', seat: 0, revealed: { verb: 'add', moved: [
        { card: 's0-m01', from: 'deck', to: 'hand', seat: 0 },
        { card: 's0-hand-04', from: 'deck', to: 'hand', seat: 0 }] } };
    assert.deepEqual(lookGestureOf(added).moved.map((one) => [one.card, one.to]),
        [['s0-m01', 'hand'], ['s0-hand-04', 'hand']]);
    assert.equal(lookGestureOf({ kind: 'imposed', step: 'resolve_instruction', revealed: { gigs: [] } }), null);
    assert.equal(lookGestureOf({ kind: 'imposed', step: 'resolve_instruction', revealed: { moved: [
        { card: 's0-m04', from: 'field', to: 'trash', seat: 0 }] } }), null);
    assert.equal(lookGestureOf({ kind: 'answer', revealed: { shown: { cards: ['x'] } } }), null);
});

test('may : l\'effet facultatif qui a cherché montre les cartes consultées au-dessus de ses entrées', () => {
    const model = readBoard(served(0, SEARCHED.map((one) => sight(one, [0])), {
        awaiting: { seat: 0, kind: 'optional_effect', label: "Appliquer l'effet ?", rule: '2.1.1',
            effect: { effect: 5, source: 's0-m07', card: 'hanako-arasaka-in-a-gilded-cage', line: 0,
                at: 'effects.1.modality', text: REVEAL } },
        legalActions: [{ id: 'apply_effect', kind: 'apply_effect', label: 'Appliquer', rule: '2.1.1', designates: [],
            cost: null, gain: null }, { id: 'decline_effect', kind: 'decline_effect', label: 'Ne pas appliquer',
            rule: '2.1.1', designates: [], cost: null, gain: null }] }));
    const html = triggerHtml(model, CTX);
    assert.match(html, /data-trigger-kind="optional_effect"/);
    assert.deepEqual(looked(html), SEARCHED.map(([card]) => [card, 'self']));
    assert.ok(html.indexOf('data-look-in') < html.indexOf('data-trigger-acts'), 'au-dessus des entrées');
    assert.equal(html.match(/data-look-in/g).length, 1);
    assert.deepEqual(actions(html), ['apply_effect', 'decline_effect']);
    assert.equal(lookHtml(model, CTX, true), '');
});
