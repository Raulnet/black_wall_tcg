/*
 * Les remplacements (cyberpunk E9/5.39) : `board-replace.js`, `board-trigger-replace.js`, la file (`board-queue.js`) et
 * le pas qui règle un Fight remplacé, éprouvés sans navigateur sur des projections que le moteur PHP produit
 * réellement (`fixtures/cyberpunk-replacements.json`, sa provenance en tête) : aucune partie de fixture ne pose de
 * remplacement. Jackie Welles: Mama's Favorite (« you may pay 1 €$ to defeat this Legend instead », 10.26), deux
 * Deadman Transmitter sur la même Unit (10.28.1, `order_replacements`), et le {Play} d'Adam Smasher suspendu pendant
 * que Jackie est demandée (10.25, `effects.suspended`).
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { triggerHtml } from '../../../public/js/session-cyberpunk/board-trigger.js';
import { queueHtml, queueOf } from '../../../public/js/session-cyberpunk/board-queue.js';
import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';
import { replacedOf, replacedText } from '../../../public/js/session-cyberpunk/board-replace.js';
import { fightGestureOf } from '../../../public/js/session-cyberpunk/board-attack.js';
import { defeatGestureOf } from '../../../public/js/session-cyberpunk/board-legend.js';

const FIXTURE = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-replacements.json', import.meta.url), 'utf8'));
const T = { 'trigger.sub': 'Une entrée par action offerte.',
    'queue.title': 'EN ATTENTE', 'queue.hint': 'un effet à la fois', 'ask.react_key': 'Entrée',
    'offer.priced': '{label} · {cost} €$', 'replace.defeat': 'Au lieu de la défaite de {names}',
    'replace.steal': 'Au lieu du vol de {names}', 'queue.suspended': 'EN SUSPENS',
    'replace.order': "{n} remplacements pour la même action : choisissez celui qui s'applique." };

const projection = (rank) => FIXTURE.ranks[rank];
const model = (rank) => readBoard({ projection: projection(rank) });
const ctx = (rank) => ({ t: T, cards: projection(rank).cards });
const actions = (html) => [...html.matchAll(/data-action="([^"]+)"/g)].map((m) => m[1]);
const DEADMAN = 'If this Unit would be defeated, defeat its &quot;DEADMAN TRANSMITTER&quot; instead.';

test('optional_effect d\'un remplacement : la forme de la 5.31, puis l\'action remplacée', () => {
    const html = triggerHtml(model('jackie/may'), ctx('jackie/may'));
    assert.match(html, /data-trigger-kind="optional_effect"/);
    assert.match(html, /data-trigger-q>Appliquer l&#39;effet \?<\/h2>/);
    assert.match(html, /<b>Jackie Welles: Mama&#39;s Favorite<\/b><small data-trigger-line>If a friendly Unit/);
    assert.match(html,
        /<\/div><p class="cp-modal__sub" data-replace-action>Au lieu de la défaite de Emergency Atlus<\/p>/);
    assert.deepEqual(actions(html), ['apply_effect', 'decline_effect']);
    assert.match(html, /<b>Appliquer · 1 €\$<\/b><small>you may pay 1 €\$<\/small>/, 'le prix servi (5.31)');
    assert.match(html, /data-action="decline_effect" data-trigger-entry data-trigger-last>/);
});

test('optional_effect sans remplacement marqué : la main passe à l\'effet facultatif, rien n\'est ajouté', () => {
    const one = projection('jackie/may');
    const html = triggerHtml(readBoard({ projection: { ...one, effects: { ...one.effects, replaced: [] } } }),
        ctx('jackie/may'));
    assert.match(html, /data-trigger-line/);
    assert.doesNotMatch(html, /data-replace-action/);
});

test('order_replacements : l\'action remplacée, puis une entrée par remplacement servi, dans l\'ordre servi', () => {
    const html = triggerHtml(model('deadman/order'), ctx('deadman/order'));
    assert.match(html, /data-trigger-kind="order_replacements"/);
    assert.match(html, /data-trigger-q>Choisissez le remplacement à appliquer<\/h2>/);
    assert.match(html, /id="cp-trigger-sub">2 remplacements pour la même action : choisissez celui qui s&#39;/);
    assert.match(html, /<span class="cp-modal__rule">10\.28\.1<\/span>/);
    assert.match(html, /data-replace-action>Au lieu de la défaite de Emergency Atlus<\/p>/);
    assert.deepEqual(actions(html), ['apply_replacement:r0', 'apply_replacement:r1']);
    const entry = /data-action="(apply_replacement:r\d)"[^]*?<b>([^<]+)<\/b><small>([^<]+)</g;
    assert.equal([...html.matchAll(/class="cp-act ca-act--card" data-action="apply_replacement/g)].length, 2);
    const entries = [...html.matchAll(entry)].map((m) => [m[1], m[2], m[3]]);
    assert.deepEqual(entries, [['apply_replacement:r0', 'Deadman Transmitter', DEADMAN],
        ['apply_replacement:r1', 'Deadman Transmitter', DEADMAN]]);
    assert.doesNotMatch(html, /data-id="s0-/, 'aucune vignette ne porte l\'identité d\'une carte de la table');
    assert.doesNotMatch(html, /data-trigger-last/, 'aucune offre ne s\'oppose à rien : pas d\'Entrée');
});

test('order_replacements : un remplacement que la projection ne sert pas rend la forme générique', () => {
    const one = projection('deadman/order');
    // E9/5.42 : chaque offre porte le nom servi de ce qu'elle désigne, la carte qui remplace.
    const legalActions = one.legalActions.map((offer) => ({ ...offer, names: ['Deadman Transmitter'] }));
    const html = triggerHtml(readBoard({ projection: { ...one, legalActions,
        effects: { ...one.effects, replaced: [] } } }), ctx('deadman/order'));
    assert.deepEqual(actions(html), ['apply_replacement:r0', 'apply_replacement:r1']);
    assert.doesNotMatch(html, /data-replace-action/);
    assert.match(html, /<b>Appliquer ce remplacement<\/b><small>Deadman Transmitter<\/small>/, 'le nom servi');
    assert.doesNotMatch(html, /<small>r0<\/small>/, 'jamais la désignation');
});

test('la file : le remplacement en cours dit ce qu\'il remplace', () => {
    const html = queueHtml(model('jackie/fight'), ctx('jackie/fight'));
    assert.match(html, /class="ca-queue__item is-now"[^>]*>[^]*Jackie Welles: Mama&#39;s Favorite/);
    assert.match(html, /<span data-queue-replace>Au lieu de la défaite de Emergency Atlus<\/span><\/li>/);
});

test('la file : l\'effet interrompu par le remplacement reste visible, marqué « EN SUSPENS »', () => {
    const board = model('adam/may');
    const queue = queueOf(board, ctx('adam/may').cards);
    assert.equal(queue.resolving.source, 's0-j');
    assert.equal(queue.suspended.source, 's1-h');
    const html = queueHtml(board, ctx('adam/may'));
    const items = [...html.matchAll(/<li class="ca-queue__item[^"]*" data-effect="(\d+)"/g)].map((m) => m[1]);
    assert.deepEqual(items, ['2', '1'], 'le remplacement en cours, puis l\'effet suspendu');
    assert.match(html, /\{Play\} Defeat all other Units\.<\/span><span data-queue-suspended>EN SUSPENS/);
    assert.match(triggerHtml(board, ctx('adam/may')), /data-replace-action>Au lieu de la défaite de Emergency Atlus/);
});

test('sans remplacement ni effet suspendu, la file reste ce qu\'elle était', () => {
    assert.equal(queueOf(model('jackie/settled'), {}), null);
    assert.equal(queueHtml(model('jackie/settled'), ctx('jackie/settled')), '');
});

test('l\'action remplacée n\'est écrite que par une clef du gabarit', () => {
    const board = model('deadman/order');
    const [mark] = replacedOf(board);
    assert.equal(mark.verb, 'defeat');
    assert.equal(replacedText(board, mark, { t: {}, cards: {} }), '');
    assert.equal(replacedText(board, { ...mark, verb: 'steal', cards: [], dice: [{ owner: 0, shape: 'd6' }] },
        ctx('deadman/order')), 'Au lieu du vol de d6');
});

test('le pas qui suit joue ce qui s\'est produit : le choc, la Legend partie, aucune défaite remplacée', () => {
    const clash = fightGestureOf(projection('jackie/fight').step);
    assert.deepEqual([clash.powers, clash.losers, clash.defeated],
        [{ attacker: 8, defender: 4 }, ['s0-x'], []], 'le choc, sans défaite : elle attend le remplacement');
    const defeat = defeatGestureOf(projection('jackie/defeat').step);
    assert.deepEqual(defeat.defeated.map((one) => [one.card, one.zone]), [['s0-j', 'removed']]);
    const settled = fightGestureOf(projection('jackie/settled').step);
    assert.deepEqual([settled.powers, settled.defeated], [{ attacker: null, defender: null }, []],
        'aucune Power servie : aucun second choc, aucune défaite');
    const declined = fightGestureOf(projection('jackie-declined/settled').step);
    assert.deepEqual([declined.powers, declined.defeated], [{ attacker: null, defender: null },
        [{ card: 's0-x', zone: 'trash' }]], 'refusé : la seule défaite servie, sans second choc');
    assert.deepEqual(fightGestureOf(projection('deadman/settled').step).defeated, []);
});
