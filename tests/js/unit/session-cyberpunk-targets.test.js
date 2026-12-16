/*
 * Choisir une cible parmi des cartes (cyberpunk E9/5.32) : `board-trigger-targets.js`, éprouvé sans navigateur sur ce
 * que la partie de fixture `cyberpunk-effects` sert au point `defeat-choice`, relevé le 2026-12-14 (tour 8, Live with
 * the Aftermath du siège 1 en cours, « Each player defeats one of their Units », la demande `choose_targets` posée au
 * siège 0, `min` 1 et `max` 1, trois Units de son field offertes, une offre par carte). On éprouve une entrée par offre
 * servie, chacune sa carte et ce qui la distingue tel que servi, le compte demandé, « jusqu'à N » qui offre zéro en
 * dernier, une carte cachée nommée par son nom servi, et la main passée à la forme générique quand une pièce n'est pas une
 * carte de la table.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { triggerHtml } from '../../../public/js/session-cyberpunk/board-trigger.js';
import { chooseCardTargets, countText } from '../../../public/js/session-cyberpunk/board-trigger-targets.js';
import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';

const T = { 'trigger.sub': 'Une entrée par action offerte.',
    'ask.react_key': 'Entrée', 'card.facedown': 'Carte face cachée', 'zone.field': 'Field', 'zone.legends': 'Legends',
    'gigs.p1': 'Friendly Gigs', 'gigs.p2': 'Rival Gigs', 'trigger.die': '{shape} · {value} · {area}',
    'target.count_one': 'Choisissez 1 carte.', 'target.count_exact': 'Choisissez {n} cartes.',
    'target.count_upto': "Choisissez jusqu'à {max} cartes : zéro est permis.",
    'target.count_range': 'Choisissez de {min} à {max} cartes.', 'target.where_p1': 'Votre {zone}',
    'target.where_p2': '{zone} adverse', 'target.ready': 'Ready', 'target.spent': 'Spent', 'target.power': '{n} power',
    'target.gears': 'équipée de {names}', 'target.selection': '{n} cartes ensemble' };
const CARDS = { 'augmented-negotiators': { name: 'Augmented Negotiators' },
    'zetatech-faceplate': { name: 'Zetatech Faceplate' },
    'hanako-arasaka-in-a-gilded-cage': { name: 'Hanako Arasaka' },
    'rogue-amendiares-preem-solo': { name: 'Rogue Amendiares' },
    'live-with-the-aftermath': { name: 'Live with the Aftermath' },
    'dexter-deshawn-one-last-chance': { name: 'Dexter DeShawn' } };
const CTX = { t: T, cards: CARDS };
const AFTERMATH = 'Each player defeats one of their Units';

/** E9/5.42 : le nom servi d'une pièce cachée, sa zone et son siège. */
const SERVED = { 's1-legends-01': 'Carte cachée des Legends de Player 2' };
const offer = (...keys) => ({ id: `choose_targets:${keys.join(',')}`, kind: 'choose_targets', label: 'Choisir',
    rule: '10.31.2', designates: keys, names: keys.map((key) => SERVED[key] ?? key), cost: null, gain: null });
const NONE = { id: 'choose_no_target', kind: 'choose_no_target', label: 'Ne choisir aucune cible', rule: '2.8',
    designates: [], cost: null, gain: null };
const card = (id, slug, state) => ({ id, card: slug, owner: Number(id[1]), faceUp: true, state });

/** La projection servie au point `defeat-choice`, réduite à ce que la page lit. */
function served(overrides = {}, effect = {}) {
    return { projection: {
        sequence: 195, viewer: 0, turn: 8, phase: 'main', activeSeat: 1,
        awaiting: { seat: 0, kind: 'choose_targets', label: 'Choisissez les cibles', rule: '10.31.2',
            effect: { effect: 10, source: 's1-m35', card: 'live-with-the-aftermath', line: 0,
                at: 'effects.0.target.by.0', text: AFTERMATH, rule: '10.31.2', min: 1, max: 1, ...effect } },
        legalActions: [offer('s0-m04'), offer('s0-m07'), offer('s0-l3')],
        effects: { queue: [], resolving: { effect: 10, seat: 1, source: 's1-m35', card: 'live-with-the-aftermath',
            line: 0, text: `${AFTERMATH}.`, next: 'effects.0' }, suspended: null, sights: [] },
        board: { seats: [
            { seat: 0, bodies: [
                { id: 's0-m04', zone: 'field', power: 4, state: 'ready', lag: false, gears: ['s0-m25'] },
                { id: 's0-m07', zone: 'field', power: 1, state: 'ready', lag: false, gears: [] },
                { id: 's0-l3', zone: 'field', power: 7, state: 'spent', lag: false, gears: [] }] },
            { seat: 1, bodies: [{ id: 's1-m05', zone: 'field', power: 4, state: 'ready', lag: false, gears: [] }] }] },
        state: { seats: [
            { seat: 0, zones: { field: [card('s0-m04', 'augmented-negotiators', 'ready'),
                card('s0-m25', 'zetatech-faceplate', null), card('s0-m07', 'hanako-arasaka-in-a-gilded-cage', 'ready'),
                card('s0-l3', 'rogue-amendiares-preem-solo', 'spent')],
            legends: [{ id: 's0-legends-01', card: null, owner: 0, faceUp: null, state: 'spent' }] } },
            { seat: 1, zones: { field: [card('s1-m05', 'dexter-deshawn-one-last-chance', 'ready')],
                legends: [{ id: 's1-legends-01', card: null, owner: 1, faceUp: null, state: 'spent' }] } }] },
        ...overrides,
    } };
}

const model = (overrides, effect) => readBoard(served(overrides, effect));
const actions = (html) => [...html.matchAll(/data-action="([^"]+)"/g)].map((m) => m[1]);

test('defeat-choice : une entrée par carte offerte, dans l\'ordre servi, chacune ce qui la distingue', () => {
    const html = triggerHtml(model(), CTX);
    assert.match(html, /data-trigger-kind="choose_targets"/);
    assert.match(html, /<b>Live with the Aftermath<\/b><small data-trigger-text>Each player defeats one of their Units/);
    assert.match(html, /<p class="cp-modal__sub" data-target-count>Choisissez 1 carte\.<\/p>/);
    assert.deepEqual(actions(html), ['choose_targets:s0-m04', 'choose_targets:s0-m07', 'choose_targets:s0-l3']);
    assert.match(html, /data-action="choose_targets:s0-m04"[^>]*><div class="cp-card cp-card--s"[^>]*data-id=""/,
        'la vignette sans identité : la carte de la table reste unique');
    assert.match(html, /<b>Augmented Negotiators<\/b><small>Votre Field · Ready · 4 power · équipée de Zetatech Faceplate/);
    assert.match(html, /<b>Hanako Arasaka<\/b><small>Votre Field · Ready · 1 power<\/small>/);
    assert.match(html, /<b>Rogue Amendiares<\/b><small>Votre Field · Spent · 7 power<\/small>/);
    assert.doesNotMatch(html, /tabindex/);
    assert.doesNotMatch(html, /data-trigger-last/, 'aucune offre ne s\'oppose à rien : pas d\'entrée sur Entrée');
});

test('« jusqu\'à N » : le compte dit que zéro est permis, « Ne choisir aucune cible » en dernier', () => {
    const html = triggerHtml(model({ legalActions: [offer('s0-m04', 's0-m07'), offer('s0-m04'), offer('s0-m07'),
        NONE] }, { min: 0, max: 2 }), CTX);
    assert.match(html, /data-target-count>Choisissez jusqu&#39;à 2 cartes : zéro est permis\.<\/p>/);
    assert.deepEqual(actions(html), ['choose_targets:s0-m04,s0-m07', 'choose_targets:s0-m04', 'choose_targets:s0-m07',
        'choose_no_target']);
    assert.match(html, /<b>Augmented Negotiators \+ Hanako Arasaka<\/b><small>2 cartes ensemble<\/small>/);
    assert.match(html, /data-action="choose_no_target"[^>]*><svg[^>]*>.*<b>Ne choisir aucune cible<\/b>/);
});

test('countText : le compte servi en mots, rien quand il n\'est pas servi', () => {
    assert.equal(countText(model(undefined, { min: 2, max: 2 }), T), 'Choisissez 2 cartes.');
    assert.equal(countText(model(undefined, { min: 1, max: 3 }), T), 'Choisissez de 1 à 3 cartes.');
    assert.equal(countText(model(undefined, { min: null, max: null }), T), '');
});

test('une carte que le siège ne voit pas est nommée par son nom servi, sans vignette ni texte', () => {
    const html = triggerHtml(model({ legalActions: [offer('s1-legends-01'), offer('s0-m04')] }), CTX);
    assert.match(html, /data-action="choose_targets:s1-legends-01"[^>]*><svg[^>]*>.*?<b>Carte cachée des Legends de Player 2<\/b><small>Legends adverse<\/small>/,
        'une carte face cachée n\'a pas de corps servi : son nom servi et sa zone seuls (E9/5.42)');
    assert.doesNotMatch(html, /data-action="choose_targets:s1-legends-01"[^>]*><div class="cp-card/);
});

test('une pièce qui n\'est pas une carte de la table : la forme générique (5.33, 5.36)', () => {
    const dice = { legalActions: [offer('s0-d4')], board: { seats: [{ seat: 0, dice: { fixer: [],
        gig: [{ id: 's0-d4', owner: 0, shape: 'd4', value: 2 }] } }, { seat: 1, dice: { fixer: [], gig: [] } }] } };
    // Le rendu des cartes seul : celui des Gigs (5.33) rend les dés, `session-cyberpunk-gig-target.test.js`.
    const html = triggerHtml(model(dice), CTX, { choose_targets: [chooseCardTargets] });
    assert.doesNotMatch(html, /data-target-count/);
    assert.match(html, /<b>Choisir<\/b><small>d4 · 2 · Friendly Gigs<\/small>/);
    const hand = { legalActions: [offer('s0-m99')] };
    assert.doesNotMatch(triggerHtml(model(hand), CTX), /data-target-count/, 'une carte hors de la table');
});
