/*
 * Les autres réponses de la React Step (cyberpunk E9/5.29) : `board-trigger-answers.js`, branché dans
 * `REACT_ENTRIES`, et les lecteurs de geste de la phase principale (`board-call.js`, `board-program.js`,
 * `board-activate.js`) sur les pas que le serveur sert après une réponse en réaction. Éprouvé sans navigateur sur ce que
 * sert le point `react` de `cyberpunk-turn` (rang 87, tour 6), relevé par l'API le 2026-12-15 : six offres
 * (`block:s0-m01`, `end_react_step`, trois `react_call_legend` à 1 €$, `react_play_program:s0-m38` Take Control à
 * 2 €$), puis les deux pas servis après `react_call_legend:s0-legends-00` et `react_play_program:s0-m38`, rejoués sur
 * une copie. `react_activate` n'est offert à aucun des 32 points : sa forme est celle de l'offre `activate` (deux
 * désignations, la carte puis sa ligne), son pas celui d'`activate` (`activated`, `CyberpunkStepView`).
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { triggerHtml } from '../../../public/js/session-cyberpunk/board-trigger.js';
import { REACT_ENTRIES } from '../../../public/js/session-cyberpunk/board-trigger-react.js';
import { activateEntry, callEntry, programEntry } from '../../../public/js/session-cyberpunk/board-trigger-answers.js';
import { callGestureOf } from '../../../public/js/session-cyberpunk/board-call.js';
import { programGestureOf } from '../../../public/js/session-cyberpunk/board-program.js';
import { activateGestureOf } from '../../../public/js/session-cyberpunk/board-activate.js';
import { blockGestureOf } from '../../../public/js/session-cyberpunk/board-block.js';
import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';

const T = { 'trigger.react_sub': 'Une entrée par réponse offerte.', 'trigger.attacker': 'ATTAQUANT',
    'trigger.target': 'CIBLE', 'trigger.gig_area': 'Gig area', 'ask.react_key': 'Entrée',
    'zone.field': 'Field', 'zone.legends': 'Legends',
    'target.where_p1': 'Votre {zone}', 'target.where_p2': '{zone} adverse', 'target.ready': 'Ready',
    'target.spent': 'Spent', 'target.power': '{n} power', 'target.gears': 'équipée de {names}',
    'offer.priced': '{label} · {cost} €$', 'card.facedown': 'Carte face cachée',
    'card.legend_place': 'Votre Legend face cachée, emplacement {n}', 'react.from_hand': 'Program de votre main' };
const CATALOG = { 'take-control': { name: 'Take Control', type: 'Program' },
    'corpo-security': { name: 'Corpo Security', type: 'Unit' },
    'augmented-negotiators': { name: 'Augmented Negotiators', type: 'Unit' },
    'jacked-in-voodoo-boy': { name: 'Jacked-In Voodoo Boy', type: 'Unit' },
    'goro-takemura': { name: 'Goro Takemura', type: 'Legend' } };
const CTX = { t: T, cards: CATALOG };
const TEXT = '{Quick} A rival Unit steals 1 fewer Gig this turn. If that Unit is an AI, DRONE, or VEHICLE, draw 1.';

const offer = (id, kind, label, rule, designates, cost = null) => ({ id, kind, label, rule, designates, cost,
    gain: null });
const BLOCK = offer('block:s0-m01', 'block', 'Bloquer', '9.9', ['s0-m01']);
const END = offer('end_react_step', 'end_react_step', 'Clore le React Step', '9.12', []);
const CALLS = ['00', '01', '02'].map((n) => offer(`react_call_legend:s0-legends-${n}`, 'react_call_legend',
    'Call a Legend', '11.14.2.2', [`s0-legends-${n}`], 1));
const PROGRAM = offer('react_play_program:s0-m38', 'react_play_program', 'Jouer en réaction', '9.10.1', ['s0-m38'], 2);

const body = (id, state, power) => ({ id, zone: 'field', power, modifiers: [], state, lag: false, gears: [],
    cannotAttack: null, cannotAttackReason: null });
const hidden = (id, state = 'ready') => ({ id, hidden: true, state });

/** La projection servie au point `react` de `cyberpunk-turn`, réduite à ce que la page lit. */
function served(overrides = {}) {
    return { projection: {
        sequence: 0, viewer: 0, turn: 6, phase: 'main', activeSeat: 1,
        awaiting: { seat: 0, kind: 'react', label: 'React Step', rule: '9.7',
            attack: { attacker: 's1-m01', target: 's0-m04' },
            question: 'Jacked-In Voodoo Boy attaque Augmented Negotiators. Réagir ?' },
        legalActions: [BLOCK, END, ...CALLS, PROGRAM], step: { kind: 'origin' },
        cards: { 'take-control': { name: 'Take Control', text: [TEXT] } },
        effects: { queue: [], resolving: null, suspended: null, sights: [] },
        board: { attack: { attacker: 0, target: 1 }, seats: [
            { seat: 0, bodies: [body('s0-m01', 'ready', 3), body('s0-m04', 'ready', 4)], dice: { fixer: [], gig: [] } },
            { seat: 1, bodies: [body('s1-m01', 'spent', 5)], dice: { fixer: [], gig: [] } }] },
        state: { attack: { attacker: 's1-m01', target: 's0-m04', step: 'react', chosen: [] }, seats: [
            { seat: 0, zones: { field: [{ id: 's0-m01', card: 'corpo-security' },
                { id: 's0-m04', card: 'augmented-negotiators' }],
            legends: [hidden('s0-legends-00'), hidden('s0-legends-01'), hidden('s0-legends-02')],
            hand: [{ id: 's0-m38', card: 'take-control' }, { id: 's0-m02', card: 'corpo-security' }] } },
            { seat: 1, zones: { field: [{ id: 's1-m01', card: 'jacked-in-voodoo-boy' }] } }] },
        ...overrides,
    } };
}

const model = (overrides) => readBoard(served(overrides));
const actions = (html) => [...html.matchAll(/data-action="([^"]+)"/g)].map((m) => m[1]);
const entryOf = (html, id) => new RegExp(`data-action="${id.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}"[^>]*>(.*?)</button>`, 's')
    .exec(html)?.[1] ?? '';

test('REACT_ENTRIES : block et les trois réponses de la 5.29, chacune par sa fonction', () => {
    assert.deepEqual(Object.keys(REACT_ENTRIES).sort(),
        ['block', 'react_activate', 'react_call_legend', 'react_play_program']);
    assert.equal(REACT_ENTRIES.react_call_legend, callEntry);
    assert.equal(REACT_ENTRIES.react_play_program, programEntry);
    assert.equal(REACT_ENTRIES.react_activate, activateEntry);
});

test('react : au point servi, chaque réponse habillée à sa place, « Clore le React Step » en dernier sur Entrée', () => {
    const html = triggerHtml(model(), CTX);
    assert.deepEqual(actions(html), ['block:s0-m01', ...CALLS.map((one) => one.id), PROGRAM.id, 'end_react_step']);
    assert.match(html, /data-trigger-duel>.*Jacked-In Voodoo Boy.*Augmented Negotiators/s, 'le duel reste au-dessus');
    assert.equal((html.match(/<kbd>/g) ?? []).length, 1, 'seule la dernière entrée a une touche (ADR 0845)');
    assert.match(html, /data-action="end_react_step" data-trigger-entry data-trigger-last>/);
});

test('react_call_legend : la Legend face cachée nommée par son emplacement, le prix servi, rien de caché', () => {
    const html = triggerHtml(model(), CTX);
    ['00', '01', '02'].forEach((n, i) => {
        const entry = entryOf(html, `react_call_legend:s0-legends-${n}`);
        assert.match(entry, new RegExp(`<b>Call a Legend · 1 €\\$ · Votre Legend face cachée, emplacement ${i + 1}</b>`));
        assert.match(entry, /<small>Votre Legends · Ready<\/small>/);
        assert.match(entry, /^<svg/, 'l\'icône « call » de VOS GESTES, aucune vignette');
    });
    assert.doesNotMatch(html, /goro|data-card="[^"]*legend/i, 'aucune identité de Legend cachée dans le DOM');
    const spent = model({ state: { ...served().projection.state, seats: [{ ...served().projection.state.seats[0],
        zones: { ...served().projection.state.seats[0].zones,
            legends: [hidden('s0-legends-00', 'spent'), hidden('s0-legends-01'), hidden('s0-legends-02')] } },
    served().projection.state.seats[1]] } });
    assert.match(entryOf(triggerHtml(spent, CTX), 'react_call_legend:s0-legends-00'), /<small>Votre Legends · Spent/);
});

test('react_play_program : la vignette du Program, « Jouer en réaction · 2 €$ · Take Control », son texte servi', () => {
    const entry = entryOf(triggerHtml(model(), CTX), PROGRAM.id);
    assert.match(entry, /^<div class="cp-card cp-card--s"[^>]*data-id="">/, 'la vignette');
    assert.doesNotMatch(entry, /tabindex|data-id="s0-m38"/, 'sans identité ni focus');
    assert.match(entry, /<b>Jouer en réaction · 2 €\$ · Take Control<\/b>/);
    assert.match(entry, /<small>Program de votre main · \{Quick\} A rival Unit steals 1 fewer Gig this turn\./);
});

test('react_play_program : sans texte servi, la zone seule ; hors de la main, la forme générique', () => {
    assert.equal(programEntry(PROGRAM, { ...CTX, model: model({ cards: {} }) }).sub, 'Program de votre main');
    const odd = { ...PROGRAM, id: 'react_play_program:s0-m99', designates: ['s0-m99'] };
    assert.equal(programEntry(odd, { ...CTX, model: model() }), null);
    const html = triggerHtml(model({ legalActions: [odd, END] }), CTX);
    assert.match(entryOf(html, odd.id), /<b>Jouer en réaction · 2 €\$<\/b>/);
});

test('react_activate : la carte de la table, le libellé et le prix servis, ce qui la distingue et la ligne', () => {
    const one = { ...offer('react_activate:s0-m01,l1', 'react_activate', 'Activer en réaction', '9.10',
        ['s0-m01', 'l1'], 0), names: ['Corpo Security', '{Quick} Spend: draw 1.'] };
    const html = triggerHtml(model({ legalActions: [one, END] }), CTX);
    assert.deepEqual(actions(html), [one.id, 'end_react_step']);
    const entry = entryOf(html, one.id);
    assert.match(entry, /^<div class="cp-card cp-card--s"[^>]*data-id="">/);
    assert.match(entry, /<b>Activer en réaction · 0 €\$ · Corpo Security<\/b>/);
    assert.match(entry, /<small>Votre Field · Ready · 3 power · \{Quick\} Spend: draw 1\.<\/small>/,
        'E9/5.42 : le texte servi de la ligne, jamais `l1`');
    const legend = { ...offer('react_activate:s0-legends-01,l0', 'react_activate', 'Activer en réaction', '9.10',
        ['s0-legends-01', 'l0'], 0), names: ['Carte cachée des Legends de Player 1', 'Capacité d\'une carte cachée'] };
    const hidden = entryOf(triggerHtml(model({ legalActions: [legend, END] }), CTX), legend.id);
    assert.match(hidden, /<b>Activer en réaction · 0 €\$ · Carte cachée des Legends de Player 1<\/b>/);
    assert.doesNotMatch(hidden, /s0-legends-01|\bl0\b/, 'aucune désignation écrite');
    assert.equal(activateEntry({ ...one, designates: ['s0-m99', 'l1'] }, { ...CTX, model: model() }), null);
});

test('les pas servis après une réponse en réaction nomment le geste de la phase principale', () => {
    const call = { kind: 'answer', seat: 0, request: 'react', rule: '11.14.2.2',
        actionId: 'react_call_legend:s0-legends-00', decidedBy: null, paid: ['s0-eddies-00'],
        called: { card: 's0-l1', state: 'ready' }, skipped: [], pending: [] };
    assert.deepEqual(callGestureOf(call), { name: 'call', seat: 0, card: 's0-l1', paid: ['s0-eddies-00'], step: call });
    const program = { kind: 'answer', seat: 0, request: 'react', rule: '9.10.1', actionId: PROGRAM.id,
        decidedBy: null, paid: ['s0-eddies-00', 's0-legends-00'], played: { card: 's0-m38', printed: 'take-control',
            zone: null, state: null, lag: false, holder: null, gears: [] }, skipped: [],
        pending: [{ effect: 2, card: 's0-m38', printed: 'take-control', line: 0 }] };
    assert.deepEqual(programGestureOf(program, CATALOG), { name: 'program', seat: 0, card: 's0-m38',
        printed: 'take-control', paid: ['s0-eddies-00', 's0-legends-00'], pending: [2], step: program });
    const activate = { kind: 'answer', seat: 0, request: 'react', rule: '9.10', actionId: 'react_activate:s0-l1,l2',
        paid: ['s0-l1'], activated: { effect: 4, card: 's0-l1', printed: 'goro-takemura', line: 2 } };
    assert.equal(activateGestureOf(activate)?.name, 'activate');
    [call, program, activate].forEach((step) => assert.equal(blockGestureOf(step), null));
});
