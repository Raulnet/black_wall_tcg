/*
 * Choisir un nombre (cyberpunk E9/5.34) : `board-trigger-number.js` et `board-gesture-adjust.js`, éprouvés sans
 * navigateur sur ce que la partie de fixture `cyberpunk-effects` sert au point `gig-adjust`, relevé le 2026-12-15
 * (tour 4, Zetatech Faceplate en cours, « adjust a Gig by up to 1 », le d4 du siège 0 choisi à 2, la demande
 * `choose_number` posée au siège 0 : `n1`, `n-1`, `n0`, et `awaiting.effect.dice` = `['s0-d4']`). On éprouve la
 * fenêtre d'ajustement — le Gig, un nombre offert à la fois, « − » et « + » éteints à la borne, « OK » qui porte
 * l'offre montrée, « Annuler » qui porte `n0` ou s'éteint —, la main passée quand la demande ne porte sur aucun Gig,
 * et le geste du pas qui a ajusté le Gig.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { triggerHtml, triggerOf } from '../../../public/js/session-cyberpunk/board-trigger.js';
import { numberOf, numberStep } from '../../../public/js/session-cyberpunk/board-trigger-number.js';
import { adjustGestureOf } from '../../../public/js/session-cyberpunk/board-gesture-adjust.js';
import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';

const T = { 'trigger.sub': 'Une entrée par action offerte.',
    'ask.react_key': 'Entrée', 'die.gig': '{d}, valeur {v}', 'die.max': 'MAX', 'die.min': 'MIN',
    'target.gig_where_p1': 'Votre Gig area', 'target.gig_where_p2': 'Gig area adverse',
    'number.sub': 'Le Gig est choisi : réglez le nombre.', 'number.gig': 'Gig', 'number.value': 'Valeur',
    'number.offered': 'Offert', 'number.from': '{d} · {area} · départ {v}', 'number.minus': 'Moins',
    'number.plus': 'Plus', 'number.plus_n': '+{n}', 'number.minus_n': '−{n}', 'number.zero': '0', 'number.ok': 'OK',
    'number.cancel': 'Annuler', 'number.cancel_off': "« Annuler » éteint : 0 n'est pas offert.",
    'number.to': '→', 'number.cred': 'Street Cred {c}', 'cred.null': 'Null' };
const CARDS = { 'zetatech-faceplate': { name: 'Zetatech Faceplate' } };
const CTX = { t: T, cards: CARDS };

const number = (n) => ({ id: `choose_number:n${n}`, kind: 'choose_number', label: 'Choisir ce nombre',
    rule: '10.31.3', designates: [`n${n}`], names: [n > 0 ? `+${n}` : (n < 0 ? `−${-n}` : '0')], cost: null,
    gain: null });
const die = (seat, shape, value) => ({ id: `s${seat}-d${shape}`, owner: seat, shape: `d${shape}`, value,
    min: false, max: false });

/** La projection servie au point `gig-adjust`, réduite à ce que la page lit. */
function served(overrides = {}, effect = {}) {
    return { projection: {
        sequence: 70, viewer: 0, turn: 4, phase: 'main', activeSeat: 1,
        awaiting: { seat: 0, kind: 'choose_number', label: 'Choisissez un nombre', rule: '10.31.3',
            effect: { effect: 2, source: 's0-m25', card: 'zetatech-faceplate', line: 1, at: 'effects.0.amount',
                text: 'adjust a Gig by up to 1', rule: '10.31.3', min: -1, max: 1, dice: ['s0-d4'], ...effect } },
        legalActions: [number(1), number(-1), number(0)],
        effects: { queue: [], resolving: null, suspended: null, sights: [] },
        board: { seats: [{ seat: 0, streetCred: 5, gigs: 2, dice: { fixer: [], gig: [die(0, 4, 2), die(0, 6, 3)] } },
            { seat: 1, streetCred: 7, gigs: 2, dice: { fixer: [], gig: [die(1, 4, 3), die(1, 6, 4)] } }] },
        state: { seats: [{ seat: 0, zones: { field: [{ id: 's0-m25', card: 'zetatech-faceplate', owner: 0 }] } },
            { seat: 1, zones: { field: [] } }] },
        ...overrides,
    } };
}

const model = (overrides, effect) => readBoard(served(overrides, effect));
const actions = (html) => [...html.matchAll(/data-action="([^"]+)"/g)].map((m) => m[1]);

test('gig-adjust : la fenêtre d\'ajustement — la source, le Gig, 0 montré, « − » et « + », Annuler et OK', () => {
    const html = triggerHtml(model(), CTX);
    assert.match(html, /data-trigger-kind="choose_number"/);
    assert.match(html, /<p class="cp-modal__sub" id="cp-trigger-sub">Le Gig est choisi : réglez le nombre\./);
    assert.match(html, /<b>Zetatech Faceplate<\/b><small data-trigger-text>adjust a Gig by up to 1<\/small>/);
    assert.match(html, /<div class="ca-adjust" data-adjust="s0-d4">/);
    assert.match(html, /<div class="ca-adjust__gig"><div class="cp-gig" data-owner="p1">/, 'le dé du plateau, à vous');
    assert.match(html, /<span class="cp-die__v">2<\/span>/, 'sa valeur servie, non une valeur visée');
    assert.doesNotMatch(html, /data-die=/, 'aucun dé de la fenêtre ne double un dé de la table');
    assert.match(html, /<span>d4 · Votre Gig area · départ 2<\/span>/);
    assert.match(html, /data-adjust-to><b>0<\/b><\/output>/, '0 offert : rien ne bouge au départ');
    assert.match(html, /data-adjust-offer>\+1, −1, 0<\/span>/, 'les nombres offerts, dans l\'ordre servi');
    assert.match(html, /data-adjust-step="-1" aria-label="Moins">−<\/button>/);
    assert.match(html, /data-adjust-step="1" aria-label="Plus">\+<\/button>/);
    assert.deepEqual(actions(html), ['choose_number:n0', 'choose_number:n0'], 'Annuler, puis OK sur le nombre montré');
    assert.match(html, /data-action="choose_number:n0" data-trigger-entry data-adjust-cancel>Annuler<\/button>/);
    assert.match(html, /cp-btn--primary" data-action="choose_number:n0" data-trigger-entry data-trigger-last/);
    assert.match(html, /data-adjust-ok>OK <kbd>Entrée<\/kbd><\/button>/);
    assert.doesNotMatch(html, /data-trigger-acts/, 'aucune offre listée en plus : la fenêtre les porte toutes');
});

test('« − » et « + » ne parcourent que les nombres offerts, éteints à la borne ; OK suit le nombre montré', () => {
    const at = model();
    const question = triggerOf(at, CARDS);
    const ctx = { ...CTX, model: at };
    assert.equal(numberStep(question, ctx, 1).id, 'choose_number:n1');
    assert.equal(numberStep(question, ctx, -1).id, 'choose_number:n-1');
    const up = { ...CTX, number: { sequence: 70, id: 'choose_number:n1' } };
    assert.equal(numberStep(question, { ...up, model: at }, 1), null, '+1 est le plus haut offert');
    const html = triggerHtml(at, up);
    assert.match(html, /data-adjust-to><b>\+1<\/b>/);
    assert.match(html, /data-adjust-step="1" aria-label="Plus" disabled>/);
    assert.doesNotMatch(html, /data-adjust-step="-1"[^>]*disabled/);
    assert.match(html, /cp-btn--primary" data-action="choose_number:n1"/);
    const down = triggerHtml(at, { ...CTX, number: { sequence: 70, id: 'choose_number:n-1' } });
    assert.match(down, /data-adjust-to><b>−1<\/b>/);
    assert.match(down, /data-adjust-step="-1" aria-label="Moins" disabled>/);
    assert.match(down, /cp-btn--primary" data-action="choose_number:n-1"/);
    const stale = triggerHtml(at, { ...CTX, number: { sequence: 69, id: 'choose_number:n1' } });
    assert.match(stale, /data-adjust-to><b>0<\/b>/, 'un nombre posé à un autre rang ne vaut plus');
    assert.equal(numberOf(number(-3)), -3);
    assert.equal(numberOf({ kind: 'choose_option', designates: ['o1'] }), null);
});

test('0 non offert (« by N ») : « Annuler » éteint, sa raison écrite, la première offre servie montrée', () => {
    const html = triggerHtml(model({ legalActions: [number(2), number(-2)] }), CTX);
    assert.match(html, /<button type="button" class="cp-btn" disabled data-adjust-cancel>Annuler<\/button>/);
    assert.match(html, /data-adjust-offer>\+2, −2<br>« Annuler » éteint : 0 n&#39;est pas offert\.<\/span>/);
    assert.match(html, /data-adjust-to><b>\+2<\/b>/);
    assert.deepEqual(actions(html), ['choose_number:n2']);
});

test('5.34.1 : l\'arrivée servie — « 2 → 3 », l\'écart et le Street Cred obtenu, lus de la demande', () => {
    const arrivals = { n1: { value: 3, streetCred: 6 }, 'n-1': { value: 1, streetCred: 4 },
        n0: { value: 2, streetCred: 5 } };
    const at = (id) => triggerHtml(model({}, { arrivals }), { ...CTX, number: id ? { sequence: 70, id } : undefined });
    assert.match(at(), /data-adjust-to>2 → <b>2<\/b> <small>0 · Street Cred 5<\/small><\/output>/);
    assert.match(at('choose_number:n1'), /data-adjust-to>2 → <b>3<\/b> <small>\+1 · Street Cred 6<\/small>/);
    assert.match(at('choose_number:n-1'), /data-adjust-to>2 → <b>1<\/b> <small>−1 · Street Cred 4<\/small>/);
    assert.match(at(), /<span class="cp-die__v">2<\/span>/, 'le dé reste peint à sa valeur servie');
    const odd = triggerHtml(model({}, { arrivals: { n1: { value: 3, streetCred: null } } }),
        { ...CTX, number: { sequence: 70, id: 'choose_number:n1' } });
    assert.match(odd, /<small>\+1 · Street Cred Null<\/small>/, 'un Street Cred Null s\'écrit Null');
    const missing = triggerHtml(model({}, { arrivals: { n1: { value: 3, streetCred: 6 } } }), CTX);
    assert.match(missing, /data-adjust-to><b>0<\/b><\/output>/, 'sans arrivée pour l\'offre montrée, l\'écart seul');
});

test('un nombre qui ne porte sur aucun Gig (« draw up to N ») : la main passe, la forme générique reste', () => {
    const html = triggerHtml(model({}, { dice: [], text: 'draw up to 1' }), CTX);
    assert.doesNotMatch(html, /ca-adjust/);
    assert.match(html, /Une entrée par action offerte\./);
    assert.deepEqual(actions(html), ['choose_number:n1', 'choose_number:n-1', 'choose_number:n0']);
    assert.doesNotMatch(triggerHtml(model({}, { dice: undefined }), CTX), /ca-adjust/, 'des dés non servis');
    assert.doesNotMatch(triggerHtml(model({}, { dice: ['s0-d20'] }), CTX), /ca-adjust/, 'un dé hors des Gig areas');
});

test('le pas qui a ajusté un Gig nomme le geste ; un vol, un pas passé ou un dé inchangé n\'en nomment aucun', () => {
    const step = (gigs) => ({ kind: 'imposed', step: 'resolve_instruction', seat: 0,
        revealed: { effect: 2, at: 'effects.0', verb: 'adjust', done: true, gigs } });
    const adjusted = { die: 's0-d4', owner: 0, from: 's0-gig', to: 's0-gig', before: 2, after: 3 };
    assert.deepEqual(adjustGestureOf(step([adjusted])), { name: 'adjust', seat: 0, step: step([adjusted]),
        gigs: [adjusted] });
    assert.equal(adjustGestureOf(step([{ ...adjusted, to: 's1-gig' }])), null, 'un dé qui change de Gig area');
    assert.equal(adjustGestureOf(step([{ ...adjusted, after: 2 }])), null, 'un dé resté à sa valeur');
    assert.equal(adjustGestureOf({ kind: 'imposed', step: 'resolve_instruction', revealed: { passed: 'condition' } }),
        null);
    assert.equal(adjustGestureOf({ kind: 'answer', actionId: 'choose_number:n1' }), null);
});
