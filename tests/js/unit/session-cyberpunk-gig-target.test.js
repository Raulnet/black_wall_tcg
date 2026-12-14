/*
 * Choisir un Gig (cyberpunk E9/5.33) : `board-trigger-gigs.js`, éprouvé sans navigateur sur ce que la partie de fixture
 * `cyberpunk-effects` sert au point `gig-target`, relevé le 2026-12-14 (tour 4, Zetatech Faceplate en cours, « adjust a
 * Gig by up to 1 », la demande `choose_targets` posée au siège 0, `min` 1 et `max` 1, quatre dés offerts, une offre
 * par dé). On éprouve une entrée par offre servie, chacune le dé du plateau sans identité, sa forme, sa valeur et ce
 * qui le distingue tel que servi, le compte demandé, « jusqu'à N » qui offre zéro en dernier, une sélection de
 * plusieurs Gigs en une entrée, et la main passée quand une pièce n'est pas un Gig.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { triggerHtml } from '../../../public/js/session-cyberpunk/board-trigger.js';
import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';

const T = { 'trigger.sub': 'Une entrée par action offerte.', 'queue.hidden': 'Carte cachée · {place}',
    'ask.react_key': 'Entrée', 'card.facedown': 'Carte face cachée', 'gigs.p1': 'Friendly Gigs',
    'gigs.p2': 'Rival Gigs', 'trigger.die': '{shape} · {value} · {area}', 'die.gig': '{d}, valeur {v}',
    'die.max': 'MAX', 'die.min': 'MIN', 'target.gig': '{d}, valeur {v}', 'target.gig_count_one': 'Choisissez 1 Gig.',
    'target.gig_count_exact': 'Choisissez {n} Gigs.',
    'target.gig_count_upto': "Choisissez jusqu'à {max} Gigs : zéro est permis.",
    'target.gig_count_range': 'Choisissez de {min} à {max} Gigs.', 'target.gig_where_p1': 'Votre Gig area',
    'target.gig_where_p2': 'Gig area adverse', 'target.gig_owner_p1': 'votre dé, volé',
    'target.gig_owner_p2': 'dé adverse, volé', 'target.gig_selection': '{n} Gigs ensemble' };
const CARDS = { 'zetatech-faceplate': { name: 'Zetatech Faceplate' },
    'augmented-negotiators': { name: 'Augmented Negotiators' } };
const CTX = { t: T, cards: CARDS };

const offer = (...keys) => ({ id: `choose_targets:${keys.join(',')}`, kind: 'choose_targets', label: 'Choisir',
    rule: '10.31.2', designates: keys, cost: null, gain: null });
const NONE = { id: 'choose_no_target', kind: 'choose_no_target', label: 'Ne choisir aucune cible', rule: '2.8',
    designates: [], cost: null, gain: null };
const die = (seat, shape, value, more = {}) => ({ id: `s${seat}-d${shape}`, owner: seat, shape: `d${shape}`, value,
    ...more });

/** La projection servie au point `gig-target`, réduite à ce que la page lit. */
function served(overrides = {}, effect = {}, gigs = null) {
    return { projection: {
        sequence: 68, viewer: 0, turn: 4, phase: 'main', activeSeat: 1,
        awaiting: { seat: 0, kind: 'choose_targets', label: 'Choisissez les cibles', rule: '10.31.2',
            effect: { effect: 2, source: 's0-m25', card: 'zetatech-faceplate', line: 1, at: 'effects.0.target',
                text: 'adjust a Gig by up to 1', rule: '10.31.2', min: 1, max: 1, ...effect } },
        legalActions: [offer('s0-d4'), offer('s0-d6'), offer('s1-d4'), offer('s1-d6')],
        effects: { queue: [], resolving: null, suspended: null, sights: [] },
        board: { seats: gigs ?? [{ seat: 0, dice: { fixer: [], gig: [die(0, 4, 2), die(0, 6, 3)] } },
            { seat: 1, dice: { fixer: [], gig: [die(1, 4, 3), die(1, 6, 4)] } }] },
        state: { seats: [{ seat: 0, zones: { field: [{ id: 's0-m25', card: 'zetatech-faceplate', owner: 0 }] } },
            { seat: 1, zones: { field: [] } }] },
        ...overrides,
    } };
}

const model = (overrides, effect, gigs) => readBoard(served(overrides, effect, gigs));
const actions = (html) => [...html.matchAll(/data-action="([^"]+)"/g)].map((m) => m[1]);
const entry = (html, id) => new RegExp(`data-action="${id}"[^>]*>(.*?)</button>`).exec(html)?.[1] ?? '';

test('gig-target : la source, le compte, une entrée par dé offert dans l\'ordre servi, son dé, son area', () => {
    const html = triggerHtml(model(), CTX);
    assert.match(html, /data-trigger-kind="choose_targets"/);
    assert.match(html, /<b>Zetatech Faceplate<\/b><small data-trigger-text>adjust a Gig by up to 1<\/small>/);
    assert.match(html, /<p class="cp-modal__sub" data-target-count>Choisissez 1 Gig\.<\/p>/);
    assert.deepEqual(actions(html), ['choose_targets:s0-d4', 'choose_targets:s0-d6', 'choose_targets:s1-d4',
        'choose_targets:s1-d6']);
    const d4 = entry(html, 'choose_targets:s0-d4');
    assert.match(d4, /^<span class="ca-act__art"><div class="cp-gig" data-owner="p1">/, 'le dé du plateau, à vous');
    assert.match(d4, /<div class="cp-die" data-d="4" role="img" aria-label="d4, valeur 2">/);
    assert.match(d4, /<span class="cp-die__v">2<\/span>/);
    assert.match(d4, /<b>d4, valeur 2<\/b><small>Votre Gig area<\/small>/);
    assert.match(entry(html, 'choose_targets:s0-d6'), /<b>d6, valeur 3<\/b><small>Votre Gig area<\/small>/);
    const rival = entry(html, 'choose_targets:s1-d6');
    assert.match(rival, /<div class="cp-gig" data-owner="p2">/);
    assert.match(rival, /<b>d6, valeur 4<\/b><small>Gig area adverse<\/small>/);
    assert.match(html, /class="cp-act ca-act--art" data-action="choose_targets:s1-d4"/);
    assert.doesNotMatch(html, /data-die=/, 'aucun dé de la fenêtre ne double un dé de la table');
    assert.doesNotMatch(html, /is-picked/);
});

test('gig-target : un dé volé garde la couleur de son propriétaire, et l\'entrée le dit, MAX et MIN compris', () => {
    const gigs = [{ seat: 0, dice: { fixer: [], gig: [die(0, 4, 1, { min: true }), die(1, 8, 8, { max: true })] } },
        { seat: 1, dice: { fixer: [], gig: [die(1, 4, 3)] } }];
    const html = triggerHtml(model({ legalActions: [offer('s0-d4'), offer('s1-d8'), offer('s1-d4')] }, {}, gigs), CTX);
    assert.match(entry(html, 'choose_targets:s0-d4'), /data-ext="min".*<small>Votre Gig area · MIN<\/small>/);
    const stolen = entry(html, 'choose_targets:s1-d8');
    assert.match(stolen, /<div class="cp-gig" data-ext="max" data-owner="p2">/);
    assert.match(stolen, /<b>d8, valeur 8<\/b><small>Votre Gig area · dé adverse, volé · MAX<\/small>/);
});

test('« jusqu\'à N » : zéro permis, « Ne choisir aucune cible » en dernier ; une sélection, une entrée', () => {
    const html = triggerHtml(model({ legalActions: [offer('s0-d4', 's1-d6'), offer('s0-d4'), offer('s1-d6'), NONE] },
        { min: 0, max: 2 }), CTX);
    assert.match(html, /data-target-count>Choisissez jusqu&#39;à 2 Gigs : zéro est permis\.<\/p>/);
    assert.deepEqual(actions(html), ['choose_targets:s0-d4,s1-d6', 'choose_targets:s0-d4', 'choose_targets:s1-d6',
        'choose_no_target']);
    const both = entry(html, 'choose_targets:s0-d4,s1-d6');
    assert.match(both, /<b>d4, valeur 2 \+ d6, valeur 4<\/b><small>2 Gigs ensemble<\/small>/);
    assert.equal([...both.matchAll(/class="cp-gig"/g)].length, 2, 'les deux dés dans la même entrée');
    assert.match(entry(html, 'choose_no_target'), /<b>Ne choisir aucune cible<\/b>/);
    assert.match(triggerHtml(model({}, { min: 2, max: 2 }), CTX), /data-target-count>Choisissez 2 Gigs\./);
    assert.match(triggerHtml(model({}, { min: 1, max: 3 }), CTX), /data-target-count>Choisissez de 1 à 3 Gigs\./);
});

test('une pièce qui n\'est pas un Gig (une carte, un dé du Fixer area) : la main passe, aucun compte de Gigs', () => {
    const mixed = triggerHtml(model({ legalActions: [offer('s0-d4'), offer('s0-m25')] }), CTX);
    assert.doesNotMatch(mixed, /Gigs?\./);
    assert.doesNotMatch(mixed, /ca-act--art/);
    const fixer = [{ seat: 0, dice: { fixer: [die(0, 4, null)], gig: [] } }, { seat: 1, dice: { fixer: [], gig: [] } }];
    assert.doesNotMatch(triggerHtml(model({ legalActions: [offer('s0-d4')] }, {}, fixer), CTX), /ca-act--art/);
});
