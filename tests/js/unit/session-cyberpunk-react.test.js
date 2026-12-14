/*
 * La React Step, sans réponse (cyberpunk E9/5.11) : `board-react.js`, éprouvé sans navigateur sur ce que la partie de
 * fixture sert, relevé le 2026-12-13 depuis le point `react` de `cyberpunk-turn` (tour 6, le CPU attaque Augmented
 * Negotiators avec Jacked-In Voodoo Boy, la demande `react` posée au siège 0, six offres) et depuis le point
 * `attack-unit` de `cyberpunk-board` (la React Step posée au CPU). On éprouve que l'offre qui clôt est lue par son
 * `kind` servi, que les autres réponses restent servies sans bouton, que la barre d'attente ne vaut que pour l'autre
 * siège, et que la clôture est nommée pour qui l'a faite.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { END_REACT, reactAskHtml, reactEndGestureOf, reactOf, reactWaitOf, respondersOf, waitBarHtml }
    from '../../../public/js/session-cyberpunk/board-react.js';
import { reactGestureOf } from '../../../public/js/session-cyberpunk/board-attack.js';
import { stealGestureOf } from '../../../public/js/session-cyberpunk/board-steal.js';
import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';
import { askHtml } from '../../../public/js/session-cyberpunk/board-ask.js';
import { bottomHandHtml } from '../../../public/js/session-cyberpunk/board-hand.js';
import { menuOf, TURN } from '../../../public/js/session-cyberpunk/board-menu.js';

// E9/5.19 : le gabarit ne porte plus `ask.react_q` ; la question est celle que le serveur sert (`awaiting.question`).
const T = { 'ask.react_hint': 'Ce qui peut répondre est encadré.', 'offer.priced': '{label} · {cost} €$',
    'ask.react_key': 'Entrée', 'ask.waiting': "En attente de l'adversaire · {label}",
    'card.facedown': 'Carte face cachée', 'hand.p1': 'Votre main', 'hand.p1_aria': 'Votre main, {n} cartes' };
const CARDS = { 'cp-a': { name: 'Jacked-In Voodoo Boy' }, 'cp-b': { name: 'Augmented Negotiators' } };
const CTX = { t: T, cards: CARDS };

/** Les six offres servies au rang 87, dans leur ordre. */
const OFFERS = [
    { id: 'block:s0-m01', kind: 'block', label: 'Bloquer', rule: '9.9', designates: ['s0-m01'] },
    { id: 'end_react_step', kind: 'end_react_step', label: 'Clore le React Step', rule: '9.12', designates: [] },
    ...['00', '01', '02'].map((n) => ({ id: `react_call_legend:s0-legends-${n}`, kind: 'react_call_legend',
        label: 'Call a Legend', rule: '11.14.2.2', designates: [`s0-legends-${n}`] })),
    { id: 'react_play_program:s0-m38', kind: 'react_play_program', label: 'Jouer en réaction', rule: '9.10.1',
        designates: ['s0-m38'] },
];

/** La projection servie au rang 87, réduite à ce que la page lit. */
function asked(overrides = {}) {
    return readBoard({ projection: {
        sequence: 0, viewer: 0, turn: 6, phase: 'main', activeSeat: 1,
        awaiting: { seat: 0, kind: 'react', label: 'React Step', rule: '9.7',
            attack: { attacker: 's1-m01', target: 's0-m04' },
            question: 'Jacked-In Voodoo Boy attaque Augmented Negotiators. Réagir ?' },
        legalActions: OFFERS, step: { kind: 'origin' },
        state: { attack: { attacker: 's1-m01', target: 's0-m04', step: 'react', chosen: [] }, seats: [
            { seat: 0, zones: { field: [{ id: 's0-m04', card: 'cp-b' }, { id: 's0-m01', card: 'cp-c' }] } },
            { seat: 1, zones: { field: [{ id: 's1-m01', card: 'cp-a' }] } }] },
        board: { attack: { attacker: 2, target: 2 }, seats: [{ seat: 0, bodies: [] }, { seat: 1, bodies: [] }] },
        ...overrides,
    } });
}

/** Rang 88 (+1) : le joueur clôt la React Step, l'étape suivante est le Fight. */
const MINE = { kind: 'answer', seat: 0, request: 'react', rule: '9.7', actionId: 'end_react_step', decidedBy: null,
    next: 'fight' };

/** Rang 82 de `cyberpunk-board` : le CPU clôt la sienne. */
const THEIRS = { kind: 'answer', seat: 1, request: 'react', rule: '9.7', actionId: 'end_react_step',
    decidedBy: 'declared', next: 'fight' };

test('readBoard recopie le `kind` servi de chaque offre, dans l\'ordre servi', () => {
    assert.deepEqual(asked().legalActions.map((one) => one.kind), OFFERS.map((one) => one.kind));
});

test('reactOf : l\'offre qui clôt lue par son `kind`, les cinq autres servies dans leur ordre, l\'attaque servie', () => {
    const question = reactOf(asked());
    assert.equal(END_REACT, 'end_react_step');
    assert.deepEqual(question.end, { id: 'end_react_step', label: 'Clore le React Step', cost: null });
    assert.equal(question.question, 'Jacked-In Voodoo Boy attaque Augmented Negotiators. Réagir ?');
    assert.deepEqual(question.others.map((one) => one.id), ['block:s0-m01', 'react_call_legend:s0-legends-00',
        'react_call_legend:s0-legends-01', 'react_call_legend:s0-legends-02', 'react_play_program:s0-m38']);
    assert.deepEqual(question.attack, { attacker: 's1-m01', target: 's0-m04', step: 'react', chosen: [],
        toSteal: null });
    assert.equal(question.rule, '9.7');
    const reordered = reactOf(asked({ legalActions: [...OFFERS].reverse() }));
    assert.equal(reordered.end.id, 'end_react_step', 'ni la position ni le libellé ne désignent la clôture');
    assert.equal(reactOf(asked({ legalActions: [OFFERS[0]] })).end, null, 'sans offre servie, pas de bouton');
});

test('reactOf / reactWaitOf : la demande au siège qui regarde, ou la barre quand elle est à l\'autre', () => {
    const theirs = asked({ awaiting: { seat: 1, kind: 'react', label: 'React Step', rule: '9.7' }, legalActions: [] });
    assert.equal(reactOf(theirs), null);
    assert.deepEqual(reactWaitOf(theirs), { label: 'React Step' });
    assert.equal(reactWaitOf(asked()), null, 'sa propre React Step n\'est pas une attente');
    assert.equal(reactOf(asked({ awaiting: { seat: 0, kind: 'main_phase' } })), null);
    assert.equal(reactWaitOf(asked({ viewer: null })), null, 'sans siège, ni question ni attente');
    assert.match(askHtml(theirs, T), /<div class="ca-wait" role="status" data-wait="react">.*En attente de l&#39;adversaire · React Step/);
});

test('respondersOf : ce que les autres réponses désignent, que le kit encadre ; rien hors de la demande', () => {
    assert.deepEqual(respondersOf(asked()), ['s0-m01', 's0-legends-00', 's0-legends-01', 's0-legends-02', 's0-m38']);
    assert.deepEqual(respondersOf(asked({ awaiting: { seat: 1, kind: 'react' } })), []);
});

test('E9/5.22 — la main : la carte qu\'une autre réponse désigne porte la marque du kit, pas les autres', () => {
    const hand = [{ id: 's0-m38', card: 'cp-d' }, { id: 's0-m10', card: 'cp-e' }];
    const seat = (model) => ({ ...model.seats.find((one) => one.seat === 0), counts: { hand: 2 },
        zones: { ...model.seats.find((one) => one.seat === 0).zones, hand } });
    const m = asked();
    const html = bottomHandHtml(m, seat(m), CTX).list;
    assert.match(html, /data-cp-i="0" data-hl="react">/, 'Jouer en réaction désigne s0-m38');
    assert.match(html, /data-cp-i="1">/, 'aucune réponse ne désigne s0-m10 : le thème la grise');
    const closed = asked({ awaiting: { seat: 0, kind: 'main_phase' } });
    assert.doesNotMatch(bottomHandHtml(closed, seat(closed), CTX).list, /data-hl/, 'hors de la React Step, rien');
});

test('reactAskHtml : la question servie, la consigne, UN seul bouton, celui de l\'offre qui clôt, son libellé servi', () => {
    const html = reactAskHtml(asked(), CTX);
    assert.match(html, /<p class="cp-ask__q">Jacked-In Voodoo Boy attaque Augmented Negotiators\. Réagir \?<\/p>/);
    // Imprimée telle que servie : une autre question servie s'imprime, rien n'est recomposé des noms de l'attaque.
    const other = asked({ awaiting: { seat: 0, kind: 'react', label: 'React Step', rule: '9.7', question: 'Q <servie>' } });
    assert.match(reactAskHtml(other, CTX), /<p class="cp-ask__q">Q &lt;servie&gt;<\/p>/);
    const none = asked({ awaiting: { seat: 0, kind: 'react', label: 'React Step', rule: '9.7' } });
    assert.match(reactAskHtml(none, CTX), /<p class="cp-ask__q"><\/p>/, 'sans question servie, rien n\'est composé');
    assert.match(html, /data-react-hint>Ce qui peut répondre est encadré\. <span class="cp-ask__rule">9\.7<\/span>/);
    assert.deepEqual([...html.matchAll(/data-action="([^"]+)"/g)].map((m) => m[1]), ['end_react_step']);
    assert.match(html, />Clore le React Step <kbd>Entrée<\/kbd><\/button>/);
    assert.doesNotMatch(reactAskHtml(asked({ legalActions: [OFFERS[1]] }), CTX), /data-react-hint/,
        'sans autre réponse servie, rien n\'est encadré');
    // E9/5.26 : sur une page qui joue, la boîte dit de répondre dans la fenêtre ; une lecture garde la boîte de la 5.11.
    assert.match(askHtml(asked(), T, null, CARDS), /data-trigger-ask/);
    assert.match(askHtml(asked(), T, null, CARDS, false), /data-react-ask/);
    assert.equal(waitBarHtml('react', 'a &amp; b').includes('a &amp; b'), true, 'le texte arrive déjà échappé');
});

test('menuOf : les réponses du palier C sont au menu de ce qu\'elles désignent, la clôture à celui du tour', () => {
    const ctx = { cards: CARDS, t: { 'menu.info': 'Info' } };
    assert.deepEqual(menuOf(asked(), { kind: 'card', key: 's0-m01' }, ctx).actions.map((one) => one.key),
        ['block:s0-m01', '#info']);
    assert.deepEqual(menuOf(asked(), TURN, ctx).actions.map((one) => one.key), ['end_react_step']);
    assert.deepEqual(menuOf(asked(), { kind: 'zone', key: 's0-legends-01' }, ctx).actions.map((one) => one.key),
        ['react_call_legend:s0-legends-01']);
});

test('reactEndGestureOf : la clôture nommée pour qui l\'a faite et l\'étape suivante servie ; rien d\'autre', () => {
    assert.deepEqual(reactEndGestureOf(MINE), { name: 'reactEnd', seat: 0, next: 'fight', step: MINE });
    assert.deepEqual(reactEndGestureOf(THEIRS), { name: 'reactEnd', seat: 1, next: 'fight', step: THEIRS });
    assert.equal(reactEndGestureOf({ ...MINE, actionId: 'block:s0-m01' }), null, 'un blocage est le palier C');
    assert.equal(reactEndGestureOf({ ...MINE, request: 'main_phase' }), null);
    assert.equal(reactEndGestureOf(null), null);
    assert.equal(reactGestureOf(MINE), null, 'l\'ouverture ne revendique pas la clôture');
    assert.equal(stealGestureOf(MINE), null);
    assert.equal(reactEndGestureOf({ kind: 'imposed', step: 'open_react_step', seat: 0 }), null);
});
