/*
 * La file des effets et la fenêtre des déclenchements (cyberpunk E9/5.26) : `board-queue.js` et `board-trigger.js`,
 * éprouvés sans navigateur sur ce que la partie de fixture `cyberpunk-effects` sert, relevé le 2026-12-14 au point
 * `gig-target` (tour 4, Zetatech Faceplate en cours, Augmented Negotiators en attente, la demande `choose_targets`
 * posée au siège 0, quatre dés offerts), au point `effect-order` (deux effets à ordonner) et au point `block` (la React
 * Step). On éprouve que la file recopie l'ordre servi, qu'une source cachée est nommée par son nom servi sans texte, que la
 * fenêtre n'a qu'une entrée par offre servie, « Ne pas réagir » en dernier, et qu'un rendu ne peut ni inventer une
 * entrée ni en perdre une.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { queueHtml, queueOf } from '../../../public/js/session-cyberpunk/board-queue.js';
import { framedEntries, triggerAskHtml, triggerHtml, triggerOf, TRIGGER_KINDS }
    from '../../../public/js/session-cyberpunk/board-trigger.js';
import { RENDERERS } from '../../../public/js/session-cyberpunk/board-trigger-kinds.js';
import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';
import { askHtml } from '../../../public/js/session-cyberpunk/board-ask.js';

const T = { 'queue.title': 'EN ATTENTE', 'queue.hint': 'un effet à la fois',
    'trigger.sub': 'Une entrée par action offerte.', 'trigger.react_sub': 'Une entrée par réponse offerte.',
    'trigger.attacker': 'ATTAQUANT', 'trigger.target': 'CIBLE', 'trigger.gig_area': 'Gig area',
    'trigger.die': '{shape} · {value} · {area}', 'trigger.answer_in_window': 'Répondez dans la fenêtre.',
    'ask.react_key': 'Entrée', 'gigs.p1': 'Votre Gig area', 'gigs.p2': 'Gig area adverse',
    'card.facedown': 'Carte face cachée', 'offer.priced': '{label} · {cost} €$' };
const CARDS = { 'zetatech-faceplate': { name: 'Zetatech Faceplate' },
    'augmented-negotiators': { name: 'Augmented Negotiators' }, 'secondhand-bombus': { name: 'Secondhand Bombus' } };
const CTX = { t: T, cards: CARDS };

const FACEPLATE = 'When this Unit or Legend is spent, adjust a Gig by up to 1. Then, if you control 3 or more Gigs'
    + ' with different values, draw 1.';
const NEGOTIATORS = 'When this Unit uses {Blocker}, a Rival discards 1.';

const die = (seat, shape, value) => ({ id: `s${seat}-d${shape}`, owner: seat, shape: `d${shape}`, value });

/** La projection servie au point `gig-target`, réduite à ce que la page lit. */
function served(overrides = {}) {
    return { projection: {
        sequence: 68, viewer: 0, turn: 4, phase: 'main', activeSeat: 1,
        awaiting: { seat: 0, kind: 'choose_targets', label: 'Choisissez les cibles', rule: '10.31.2',
            effect: { effect: 2, source: 's0-m25', card: 'zetatech-faceplate', line: 1, at: 'effects.0.target',
                text: 'adjust a Gig by up to 1', rule: '10.31.2', min: 1, max: 1 } },
        legalActions: ['s0-d4', 's0-d6', 's1-d4', 's1-d6'].map((d) => ({ id: `choose_targets:${d}`,
            kind: 'choose_targets', label: 'Choisir', rule: '10.31.2', designates: [d], cost: null, gain: null })),
        effects: { queue: [{ effect: 3, seat: 0, source: 's0-m04', card: 'augmented-negotiators', line: 1,
            text: NEGOTIATORS }],
        resolving: { effect: 2, seat: 0, source: 's0-m25', card: 'zetatech-faceplate', line: 1, text: FACEPLATE,
            next: 'effects.0' }, suspended: null, sights: [] },
        board: { seats: [{ seat: 0, dice: { fixer: [], gig: [die(0, 4, 2), die(0, 6, 1)] } },
            { seat: 1, dice: { fixer: [], gig: [die(1, 4, 3), die(1, 6, 5)] } }] },
        state: { attack: { attacker: 's1-m01', target: 's0-m04', step: 'react' }, seats: [
            { seat: 0, zones: { field: [{ id: 's0-m04', card: 'augmented-negotiators' }] } },
            { seat: 1, zones: { field: [{ id: 's1-m01', card: 'secondhand-bombus' }] } }] },
        ...overrides,
    } };
}

const model = (overrides) => readBoard(served(overrides));

test('queueOf : l\'effet en cours puis la file, dans l\'ordre servi, chacun sa carte et le texte de sa ligne', () => {
    const queue = queueOf(model(), CARDS);
    assert.equal(queue.resolving.effect, 2);
    assert.equal(queue.resolving.name, 'Zetatech Faceplate');
    assert.equal(queue.resolving.text, FACEPLATE);
    assert.deepEqual(queue.pending.map((one) => [one.effect, one.name, one.side]), [[3, 'Augmented Negotiators', 'p1']]);
    const html = queueHtml(model(), CTX);
    assert.match(html, /<b>EN ATTENTE<\/b><span>un effet à la fois<\/span>/);
    assert.deepEqual([...html.matchAll(/data-effect="(\d+)"/g)].map((m) => m[1]), ['2', '3'], 'en cours d\'abord');
    assert.match(html, /class="ca-queue__item is-now" data-effect="2"[^>]*aria-current="true"/);
    assert.match(html, /When this Unit uses \{Blocker\}, a Rival discards 1\./);
});

test('queueOf : une source cachée est nommée par son nom servi, sans carte ni texte ; sans effet, rien', () => {
    const effects = { queue: [{ effect: 9, seat: 1, source: 's1-hand-02', card: null, line: 0, text: 'fuite',
        name: 'Carte cachée de la main de Player 2' }], resolving: null, suspended: null, sights: [] };
    const html = queueHtml(model({ effects }), CTX);
    assert.match(html, /Carte cachée de la main de Player 2/);
    assert.doesNotMatch(html, /s1-hand-02/, 'E9/5.42 : jamais sa place');
    assert.doesNotMatch(html, /fuite/, 'le texte d\'une source cachée n\'entre pas dans le DOM');
    assert.equal(queueOf(model({ effects: { queue: [], resolving: null } })), null);
    assert.equal(queueHtml(model({ effects: null }), CTX), '');
});

test('triggerOf : une demande d\'effet ou de réaction posée au siège qui regarde, jamais à l\'autre ni une autre', () => {
    assert.deepEqual(TRIGGER_KINDS, ['react', 'optional_effect', 'choose_targets', 'choose_option', 'choose_number',
        'order_effects', 'order_replacements']);
    const question = triggerOf(model(), CARDS);
    assert.equal(question.kind, 'choose_targets');
    assert.deepEqual(question.effect, { source: 's0-m25', card: 'zetatech-faceplate', name: 'Zetatech Faceplate',
        text: 'adjust a Gig by up to 1', hidden: false });
    assert.equal(triggerOf(model({ viewer: 1 })), null, 'posée à l\'autre siège');
    assert.equal(triggerOf(model({ awaiting: { seat: 0, kind: 'main_phase', label: 'Main Phase' } })), null);
});

test('triggerHtml : la forme générique de choose_targets — la source et son texte, une entrée par dé offert', () => {
    // E9/5.33 : des dés ont leur rendu ; la forme générique s'éprouve sans rendu déclaré.
    const html = triggerHtml(model(), CTX, {});
    assert.match(html, /role="dialog" aria-modal="true" aria-labelledby="cp-trigger-title"/);
    assert.match(html, /<h2 id="cp-trigger-title" data-trigger-q>Choisissez les cibles<\/h2>/);
    assert.match(html, /<span class="cp-modal__rule">10\.31\.2<\/span>/);
    assert.match(html, /data-trigger-source><div class="cp-card cp-card--s"[^>]*data-id=""/, 'la vignette sans identité');
    assert.match(html, /<b>Zetatech Faceplate<\/b><small data-trigger-text>adjust a Gig by up to 1<\/small>/);
    assert.deepEqual([...html.matchAll(/data-action="([^"]+)"/g)].map((m) => m[1]),
        ['choose_targets:s0-d4', 'choose_targets:s0-d6', 'choose_targets:s1-d4', 'choose_targets:s1-d6']);
    assert.match(html, /<b>Choisir<\/b><small>d4 · 2 · Votre Gig area<\/small>/);
    assert.match(html, /<b>Choisir<\/b><small>d6 · 5 · Gig area adverse<\/small>/);
    assert.doesNotMatch(html, /tabindex/, 'aucune carte de la fenêtre ne prend le focus de la table');
});

test('triggerHtml : la React Step sans rendu (forme générique) — la question servie, le duel, « Clore le React Step » en dernier sur Entrée', () => {
    // E9/5.28 : `react` a son rendu, qui habille `block` ; ce cas éprouve la forme générique, d'où le registre vide.
    const html = triggerHtml(model({
        awaiting: { seat: 0, kind: 'react', label: 'React Step', rule: '9.7', question: 'B attaque le Gig area. Réagir ?' },
        legalActions: [
            { id: 'end_react_step', kind: 'end_react_step', label: 'Clore le React Step', designates: [] },
            { id: 'block:s0-m04', kind: 'block', label: 'Bloquer', designates: ['s0-m04'] }],
        state: { attack: { attacker: 's1-m01', target: null, step: 'react' }, seats: served().projection.state.seats },
    }), CTX, {});
    assert.match(html, /data-trigger-q>B attaque le Gig area\. Réagir \?<\/h2>/);
    assert.match(html, /data-trigger-duel>.*ATTAQUANT.*Secondhand Bombus.*CIBLE.*Gig area/s);
    assert.deepEqual([...html.matchAll(/data-action="([^"]+)"/g)].map((m) => m[1]), ['block:s0-m04', 'end_react_step']);
    assert.match(html, /data-action="end_react_step" data-trigger-entry data-trigger-last>.*<kbd>Entrée<\/kbd>/);
    assert.match(html, /<b>Bloquer<\/b><small>Augmented Negotiators<\/small>/);
});

test('triggerHtml : order_effects sans rendu (forme générique) — chaque entrée porte la carte et le texte de l\'effet de la file qu\'elle désigne', () => {
    const effects = { queue: [served().projection.effects.resolving, ...served().projection.effects.queue],
        resolving: null, suspended: null, sights: [] };
    const html = triggerHtml(model({ effects,
        awaiting: { seat: 0, kind: 'order_effects', label: "Choisissez l'effet à résoudre", rule: '10.12', effect: null },
        legalActions: ['e2', 'e3'].map((e) => ({ id: `resolve_effect:${e}`, kind: 'resolve_effect',
            label: 'Résoudre cet effet', designates: [e] })) }), CTX, {});
    assert.match(html, /class="cp-act ca-act--card" data-action="resolve_effect:e2"/);
    assert.match(html, /<b>Zetatech Faceplate · Résoudre cet effet<\/b><small>When this Unit or Legend is spent/);
    assert.match(html, /<b>Augmented Negotiators · Résoudre cet effet<\/b>/);
    assert.doesNotMatch(html, /data-trigger-source/, 'order_effects ne sert pas d\'effet demandé');
});

test('framedEntries : un rendu ne peut ni inventer une entrée, ni en perdre une, ni passer après « Ne pas »', () => {
    const question = triggerOf(model({ legalActions: [
        { id: 'apply_effect', kind: 'apply_effect', label: 'Appliquer', designates: [] },
        { id: 'decline_effect', kind: 'decline_effect', label: 'Ne pas appliquer', designates: [] }],
    awaiting: { ...served().projection.awaiting, kind: 'optional_effect' } }), CARDS);
    const ctx = { ...CTX, model: model() };
    const entries = framedEntries(question, ctx, [
        { id: 'decline_effect', title: 'Ne pas le faire' }, { id: 'forged', title: 'Inventée' }]);
    assert.deepEqual(entries.map((one) => [one.id, one.title, Boolean(one.last)]),
        [['apply_effect', 'Appliquer', false], ['decline_effect', 'Ne pas le faire', true]]);
    // Un rendu déclaré est appelé ; son contenu montré et ses entrées passent par le cadre.
    const html = triggerHtml(model(), CTX, { choose_targets: { shows: () => '<p data-own>mien</p>',
        entries: (q) => [{ id: q.offers[1].id, title: 'Le d6' }] } });
    assert.match(html, /<p data-own>mien<\/p>/);
    assert.deepEqual([...html.matchAll(/data-action="([^"]+)"/g)].map((m) => m[1]),
        ['choose_targets:s0-d6', 'choose_targets:s0-d4', 'choose_targets:s1-d4', 'choose_targets:s1-d6']);
    // E9/5.32 : `choose_targets` a son rendu des cartes, qui rend `null` sur des dés ; E9/5.33 : celui des Gigs suit.
    // E9/5.27 : `order_effects` a le sien ; d'autres fiches en ajoutent, l'ordre des clefs n'est pas éprouvé ici.
    assert.ok(['choose_targets', 'order_effects'].every((kind) => kind in RENDERERS));
    assert.ok('choose_option' in RENDERERS, 'E9/5.35');
    assert.ok('react' in RENDERERS, 'E9/5.28');
    assert.ok('optional_effect' in RENDERERS, 'E9/5.31');
    assert.equal(RENDERERS.choose_targets[0].entries(triggerOf(model(), CARDS), { ...CTX, model: model() }), null);
    // E9/5.36 : celui des cartes consultées (`effects.sights`) s'y ajoute en troisième.
    assert.equal(RENDERERS.choose_targets.length, 3);
});

test('askHtml : pendant la demande, la boîte du bas ne porte que son libellé et « Répondez dans la fenêtre »', () => {
    const html = askHtml(model(), T);
    assert.match(html, /data-trigger-ask><p class="cp-ask__q">Choisissez les cibles<\/p><p>Répondez dans la fenêtre\./);
    assert.doesNotMatch(html, /data-action/);
    assert.equal(triggerAskHtml(model({ viewer: 1 }), T), '');
    assert.doesNotMatch(askHtml(model(), T, null, {}, false), /data-trigger-ask/, 'une lecture n\'a pas de fenêtre');
});
