/*
 * Choisir une option (cyberpunk E9/5.35) : `board-trigger-option.js`, éprouvé sans navigateur sur ce que la partie de
 * fixture `cyberpunk-effects` sert au point `choose-one`, relevé le 2026-12-15 (tour 1, Muamar Reyes appelée, son
 * {Call} en cours, la demande `choose_option` posée au siège 0, deux offres `choose_option:o0`, `choose_option:o1`, et
 * le texte de chaque option servi dans `awaiting.options`). On éprouve une entrée par offre servie dans l'ordre servi,
 * chacune la carte source et le texte servi de son option, la source et le texte de l'instruction au-dessus, une source
 * cachée sans vignette, un type de carte, et la main passée à la forme générique quand une option n'a pas de texte servi.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { triggerHtml } from '../../../public/js/session-cyberpunk/board-trigger.js';
import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';

const T = { 'trigger.sub': 'Une entrée par action offerte.',
    'ask.react_key': 'Entrée' };
const CARDS = { 'muamar-reyes-el-capita-n': { name: 'Muamar Reyes: El Capitán' } };
const CTX = { t: T, cards: CARDS };
const DEFEAT = "A friendly Unit can't be defeated in a fight this turn.";

const option = (designation, name = `Option ${designation}`) => ({ id: `choose_option:${designation}`,
    kind: 'choose_option', label: 'Choisir cet effet', rule: '10.31', designates: [designation], names: [name],
    cost: null, gain: null });

/** La projection servie au point `choose-one`, réduite à ce que la page lit. */
function served(overrides = {}) {
    return { projection: {
        sequence: 17, viewer: 0, turn: 1, phase: 'main', activeSeat: 0,
        awaiting: { seat: 0, kind: 'choose_option', label: 'Choisissez un effet', rule: '10.31',
            effect: { effect: 1, source: 's0-l1', card: 'muamar-reyes-el-capita-n', line: 0, at: 'effects.0',
                text: 'Choose one effect', rule: '10.31', min: null, max: null },
            options: [{ option: 'o0', text: DEFEAT }, { option: 'o1', text: 'Draw 1.' }] },
        legalActions: [option('o0'), option('o1')],
        effects: { queue: [], suspended: null, sights: [], resolving: { effect: 1, seat: 0, source: 's0-l1',
            card: 'muamar-reyes-el-capita-n', line: 0, text: '{Call} Choose one effect.', next: 'effects.0' } },
        board: { seats: [{ seat: 0, dice: { fixer: [], gig: [] } }, { seat: 1, dice: { fixer: [], gig: [] } }] },
        state: { attack: null, seats: [{ seat: 0, zones: { field: [] } }, { seat: 1, zones: { field: [] } }] },
        ...overrides,
    } };
}

const model = (overrides) => readBoard(served(overrides));
const actions = (html) => [...html.matchAll(/data-action="([^"]+)"/g)].map((m) => m[1]);

test('choose_option : une entrée par option offerte, dans l\'ordre servi, la carte source et le texte servi', () => {
    const html = triggerHtml(model(), CTX);
    assert.match(html, /data-trigger-kind="choose_option"/);
    assert.match(html, /data-trigger-q>Choisissez un effet<\/h2>/);
    assert.match(html, /<span class="cp-modal__rule">10\.31<\/span>/);
    assert.match(html, /data-trigger-source><div class="cp-card[^]*<b>Muamar Reyes: El Capitán<\/b>/);
    assert.match(html, /<small data-trigger-text>Choose one effect<\/small>/);
    assert.deepEqual(actions(html), ['choose_option:o0', 'choose_option:o1']);
    assert.match(html, /class="cp-act ca-act--card" data-action="choose_option:o0" data-trigger-entry>/);
    assert.match(html, /<b>A friendly Unit can&#39;t be defeated in a fight this turn\.<\/b><small>Choisir cet effet/);
    assert.match(html, /<b>Draw 1\.<\/b><small>Choisir cet effet<\/small>/);
    assert.doesNotMatch(html, /<b>Choisir cet effet<\/b>/, 'le libellé n\'est plus le titre');
    assert.doesNotMatch(html, />o0</, 'la désignation brute n\'est plus écrite');
    assert.doesNotMatch(html, /data-trigger-last/, 'aucune option ne s\'oppose à rien : aucune entrée sur Entrée');
    assert.doesNotMatch(html, /tabindex/, 'aucune carte de la fenêtre ne prend le focus de la table');
    assert.doesNotMatch(html, /data-id="s0-/, 'aucune vignette ne porte l\'identité d\'une carte de la table');
});

test('choose_option : l\'ordre servi fait foi, l\'écran ne le refait pas', () => {
    assert.deepEqual(actions(triggerHtml(model({ legalActions: [option('o1'), option('o0')] }), CTX)),
        ['choose_option:o1', 'choose_option:o0']);
});

test('choose_option : un type de carte, son texte servi', () => {
    const awaiting = { ...served().projection.awaiting, options: [{ option: 'unit', text: 'Unit' },
        { option: 'gear', text: 'Gear' }] };
    const html = triggerHtml(model({ awaiting, legalActions: [option('unit'), option('gear')] }), CTX);
    assert.deepEqual(actions(html), ['choose_option:unit', 'choose_option:gear']);
    assert.match(html, /<b>Unit<\/b>/);
    assert.match(html, /<b>Gear<\/b>/);
});

test('choose_option : une source cachée n\'a pas de vignette, nommée par son nom servi (E9/5.42)', () => {
    const awaiting = { ...served().projection.awaiting, effect: { ...served().projection.awaiting.effect,
        source: 's0-legends-01', card: null, name: 'Carte cachée des Legends de Player 1' } };
    const html = triggerHtml(model({ awaiting }), CTX);
    assert.match(html, /<b>Carte cachée des Legends de Player 1<\/b>/);
    assert.doesNotMatch(html, />[^<]*s0-legends-01/, 'aucune place écrite');
    assert.doesNotMatch(html, /ca-act--card/);
    assert.match(html, /<b>Draw 1\.<\/b>/);
});

test('choose_option : une option sans texte servi rend la main à la forme générique, aucune offre perdue', () => {
    const awaiting = { ...served().projection.awaiting, options: [{ option: 'o0', text: DEFEAT }] };
    const html = triggerHtml(model({ awaiting }), CTX);
    assert.deepEqual(actions(html), ['choose_option:o0', 'choose_option:o1']);
    assert.match(html, /<b>Choisir cet effet<\/b><small>Option o1<\/small>/, 'la forme générique, le nom servi');
    const bare = triggerHtml(model({ awaiting: { ...served().projection.awaiting, options: undefined } }), CTX);
    assert.deepEqual(actions(bare), ['choose_option:o0', 'choose_option:o1']);
});
