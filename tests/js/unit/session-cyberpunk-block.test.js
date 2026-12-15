/*
 * Bloquer (cyberpunk E9/5.28) : `board-trigger-react.js` et `board-block.js`, éprouvés sans navigateur sur ce que les
 * parties de fixture servent, relevé par l'API le 2026-12-15 — au point `block` de `cyberpunk-effects` (tour 4,
 * Secondhand Bombus attaque le Gig area, la demande `react` posée au siège 0, deux offres `block:s0-m04` et
 * `end_react_step`) et au point `react` de `cyberpunk-turn` (six offres, dont `block:s0-m01`, trois
 * `react_call_legend`, `react_play_program:s0-m38`). On éprouve que seule l'offre `block` est habillée (sa vignette,
 * le libellé servi et le nom de l'Unit, ce qui la distingue), que les autres réponses gardent leur forme générique à
 * leur place, « Clore le React Step » en dernier sur Entrée, qu'aucune Unit non offerte n'est peinte, et que le pas
 * servi après la réponse nomme le geste par `blocked`, jamais par l'identifiant de l'offre.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { triggerHtml } from '../../../public/js/session-cyberpunk/board-trigger.js';
import { reactStep, REACT_ENTRIES } from '../../../public/js/session-cyberpunk/board-trigger-react.js';
import { blockGestureOf } from '../../../public/js/session-cyberpunk/board-block.js';
import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';

const T = { 'trigger.react_sub': 'Une entrée par réponse offerte.', 'trigger.attacker': 'ATTAQUANT',
    'trigger.target': 'CIBLE', 'trigger.gig_area': 'Gig area', 'ask.react_key': 'Entrée',
    'queue.hidden': 'Carte cachée · {place}', 'zone.field': 'Field', 'target.where_p1': 'Votre {zone}',
    'target.where_p2': '{zone} adverse', 'target.ready': 'Ready', 'target.spent': 'Spent',
    'target.power': '{n} power', 'target.gears': 'équipée de {names}', 'offer.priced': '{label} · {cost} €$',
    'card.facedown': 'Carte face cachée', 'react.from_hand': 'Program de votre main' };
const CARDS = { 'augmented-negotiators': { name: 'Augmented Negotiators' },
    'zetatech-faceplate': { name: 'Zetatech Faceplate' }, 'secondhand-bombus': { name: 'Secondhand Bombus' },
    'corpo-security': { name: 'Corpo Security' }, 'peace-offering': { name: 'Peace Offering' } };
const CTX = { t: T, cards: CARDS };

const BLOCK = { id: 'block:s0-m04', kind: 'block', label: 'Bloquer', rule: '9.9', designates: ['s0-m04'],
    cost: null, gain: null };
const END = { id: 'end_react_step', kind: 'end_react_step', label: 'Clore le React Step', rule: '9.12',
    designates: [], cost: null, gain: null };

const body = (id, state, power, gears = []) => ({ id, zone: 'field', power, modifiers: [], state, lag: false, gears,
    cannotAttack: null, cannotAttackReason: null });

/** La projection servie au point `block` de `cyberpunk-effects` (rang 64), réduite à ce que la page lit. */
function served(overrides = {}) {
    return { projection: {
        sequence: 0, viewer: 0, turn: 4, phase: 'main', activeSeat: 1,
        awaiting: { seat: 0, kind: 'react', label: 'React Step', rule: '9.7',
            attack: { attacker: 's1-m01', target: 's0-gig' },
            question: 'Secondhand Bombus attaque le Gig area. Réagir ?' },
        legalActions: [BLOCK, END], step: { kind: 'origin' },
        effects: { queue: [], resolving: null, suspended: null, sights: [] },
        board: { attack: { attacker: 0, target: null }, seats: [
            { seat: 0, bodies: [body('s0-m04', 'ready', 4, ['s0-m25'])], dice: { fixer: [], gig: [] } },
            { seat: 1, bodies: [body('s1-m01', 'spent', 0)], dice: { fixer: [], gig: [] } }] },
        state: { attack: { attacker: 's1-m01', target: null, step: 'react', chosen: [] }, seats: [
            { seat: 0, zones: { field: [{ id: 's0-m04', card: 'augmented-negotiators' },
                { id: 's0-m25', card: 'zetatech-faceplate', equippedTo: 's0-m04' }] } },
            { seat: 1, zones: { field: [{ id: 's1-m01', card: 'secondhand-bombus' }] } }] },
        ...overrides,
    } };
}

const model = (overrides) => readBoard(served(overrides));
const actions = (html) => [...html.matchAll(/data-action="([^"]+)"/g)].map((m) => m[1]);

test('react : l\'offre block habillée — la vignette, « Bloquer · » et le nom, ce qui distingue l\'Unit', () => {
    const html = triggerHtml(model(), CTX);
    assert.match(html, /data-trigger-kind="react"/);
    assert.match(html, /data-trigger-duel>.*ATTAQUANT.*Secondhand Bombus.*CIBLE.*Gig area/s, 'le duel reste générique');
    assert.deepEqual(actions(html), ['block:s0-m04', 'end_react_step']);
    assert.match(html, /class="cp-act ca-act--card" data-action="block:s0-m04" data-trigger-entry>/);
    assert.match(html, /<b>Bloquer · Augmented Negotiators<\/b>/);
    assert.match(html, /<small>Votre Field · Ready · 4 power · équipée de Zetatech Faceplate<\/small>/);
    assert.match(html, /data-action="end_react_step" data-trigger-entry data-trigger-last>.*<kbd>Entrée<\/kbd>/);
    assert.equal((html.match(/<kbd>/g) ?? []).length, 1, 'seule la dernière entrée a une touche (ADR 0845)');
    assert.doesNotMatch(html, /tabindex/, 'aucune carte de la fenêtre ne prend le focus de la table');
    assert.doesNotMatch(html, /data-id="s0-/, 'aucune vignette ne porte l\'identité d\'une carte de la table');
});

test('react : les autres réponses gardent la forme générique, à leur place dans l\'ordre servi', () => {
    const offers = [
        { id: 'block:s0-m01', kind: 'block', label: 'Bloquer', rule: '9.9', designates: ['s0-m01'] },
        END,
        { id: 'react_call_legend:s0-legends-00', kind: 'react_call_legend', label: 'Call a Legend',
            rule: '11.14.2.2', designates: ['s0-legends-00'] },
        { id: 'react_play_program:s0-m38', kind: 'react_play_program', label: 'Jouer en réaction', rule: '9.10.1',
            designates: ['s0-m38'] }];
    const projection = served().projection;
    const seats = [{ seat: 0, zones: { field: [{ id: 's0-m01', card: 'corpo-security' }],
        hand: [{ id: 's0-m38', card: 'peace-offering' }] } }, projection.state.seats[1]];
    const html = triggerHtml(model({ legalActions: offers,
        board: { ...projection.board, seats: [{ seat: 0, bodies: [body('s0-m01', 'ready', 3)] },
            projection.board.seats[1]] },
        state: { attack: { attacker: 's1-m01', target: null, step: 'react' }, seats } }), CTX);
    assert.deepEqual(actions(html), ['block:s0-m01', 'react_call_legend:s0-legends-00', 'react_play_program:s0-m38',
        'end_react_step']);
    assert.match(html, /<b>Bloquer · Corpo Security<\/b><small>Votre Field · Ready · 3 power<\/small>/);
    // E9/5.29 : ces deux offres ne désignent ici rien que l'état serve (ni Legend au Legends area, ni texte) — l'une
    // garde la forme générique, l'autre est habillée par `board-trigger-answers.js` (éprouvé par son propre test).
    assert.match(html, /<b>Call a Legend<\/b>/, 'sans Legend servie, Call a Legend garde la forme générique');
    assert.match(html, /<b>Jouer en réaction · Peace Offering<\/b><small>Program de votre main<\/small>/,
        'le Program de la main est habillé (5.29)');
});

test('react : sans offre block, le rendu passe la main et la forme générique reste entière', () => {
    assert.equal(reactStep.entries({ offers: [END] }, { ...CTX, model: model(), generic: { entry: () => null } }), null);
    assert.deepEqual(Object.keys(REACT_ENTRIES), ['block', 'react_call_legend', 'react_play_program', 'react_activate']);
    assert.deepEqual(actions(triggerHtml(model({ legalActions: [END] }), CTX)), ['end_react_step']);
});

test('react : une Unit que le moteur n\'offre pas n\'est pas peinte, l\'ordre servi fait foi', () => {
    const projection = served().projection;
    const seats = [{ seat: 0, zones: { field: [{ id: 's0-m04', card: 'augmented-negotiators' },
        { id: 's0-m01', card: 'corpo-security' }] } }, projection.state.seats[1]];
    const html = triggerHtml(model({ legalActions: [END, BLOCK], state: { ...projection.state, seats } }), CTX);
    assert.deepEqual(actions(html), ['block:s0-m04', 'end_react_step']);
    assert.doesNotMatch(html, /Corpo Security/);
});

test('react : une offre block qui ne désigne pas une carte de la table garde sa forme générique', () => {
    const odd = { ...BLOCK, id: 'block:s0-m99', designates: ['s0-m99'] };
    const html = triggerHtml(model({ legalActions: [odd, END] }), CTX);
    assert.deepEqual(actions(html), ['block:s0-m99', 'end_react_step']);
    assert.match(html, /<b>Bloquer<\/b>/);
});

test('blockGestureOf : le pas servi après la réponse nomme le blocage par `blocked`', () => {
    // Rang 65 (+1) de `cyberpunk-effects`, relevé par l'API.
    const step = { kind: 'answer', seat: 0, request: 'react', rule: '9.9', actionId: 'block:s0-m04', decidedBy: null,
        blocked: { unit: 's0-m04', attacker: 's1-m01', from: 's0-gig' }, skipped: [], pending: [
            { effect: 2, card: 's0-m25', printed: 'zetatech-faceplate', line: 1 },
            { effect: 3, card: 's0-m04', printed: 'augmented-negotiators', line: 1 }] };
    assert.deepEqual(blockGestureOf(step), { name: 'block', seat: 0, unit: 's0-m04', attacker: 's1-m01',
        from: 's0-gig', step });
    const { blocked: _, ...withoutBlocked } = step;
    assert.equal(blockGestureOf(withoutBlocked), null, 'l\'identifiant de l\'offre seul ne nomme rien');
    assert.equal(blockGestureOf({ ...step, actionId: 'end_react_step', blocked: undefined }), null);
    assert.equal(blockGestureOf({ ...step, kind: 'imposed' }), null);
    assert.equal(blockGestureOf(null), null);
});
