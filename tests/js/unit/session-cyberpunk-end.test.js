/*
 * La fin de partie (cyberpunk E9/5.14, B14) : `board-end.js`, éprouvé sans navigateur sur les projections que `/state`
 * sert aux points `seven-gigs` et `game-over` de `cyberpunk-turn` et `overtime-won` de `cyberpunk-overtime`
 * (`fixtures/cyberpunk-projections.json`), et sur le pas que `/advance` a servi depuis `seven-gigs` le 2026-12-13.
 *
 * On éprouve que le vainqueur et la cause peints sont ceux de `state.result`, lus du côté du siège qui regarde ; que
 * seul le pas qui a ÉCRIT la fin nomme un geste ; qu'une partie finie n'offre plus rien. La défaite du siège humain,
 * la défaite par deck vide et l'égalité n'ont AUCUN point de fixture : leur rendu s'éprouve ici sur la projection de
 * `game-over` dont seul `result` est changé — jamais au navigateur (fiche 5.14, « Ce qui n'a pas de point »).
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

import { readBoard } from '../../../public/js/session-cyberpunk/board-read.js';
import { endGestureOf, endHtml, endOf } from '../../../public/js/session-cyberpunk/board-end.js';
import { askHtml } from '../../../public/js/session-cyberpunk/board-ask.js';
import { rollInOf, turnGestureOf } from '../../../public/js/session-cyberpunk/board-roll-in.js';
import { mayAdvance } from '../../../public/js/session-cyberpunk/board-advance.js';

const FIXTURE = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-projections.json', import.meta.url), 'utf8'));
const point = (name, result) => {
    const entry = structuredClone(FIXTURE.points[name]);
    if (result !== undefined) {
        entry.projection.state.result = result;
        entry.projection.result = result;
    }

    return readBoard({ sequence: entry.sequence, projection: entry.projection });
};
const T = {
    'end.title_win': 'Victoire',
    'end.title_loss': 'Défaite',
    'end.title_tie': 'Égalité',
    'end.title_over': 'Partie terminée',
    'end.cause.seven_gigs_p1': '7 Gigs au début de votre tour',
    'end.cause.seven_gigs_p2': '7 Gigs pour l\'adversaire',
    'end.cause.overtime_p1': '7 Gigs en overtime',
    'end.cause.empty_deck_p2': 'deck vide',
    'end.cause.empty_deck': 'pioche dans un deck vide',
};

/** Le pas servi par `/advance` depuis `seven-gigs` (compte `player`, siège 0), qui écrit la fin. */
const WON = { kind: 'imposed', step: 'check_seven_gigs', rules: ['1.11.1', '8.6.1', '1.10', '1.10.1'], seat: 0,
    revealed: { gigs: 7 }, ended: { winner: 0, cause: 'seven_gigs' } };

test('endOf : la partie continue à seven-gigs, elle est gagnée par le siège qui regarde à game-over', () => {
    assert.equal(endOf(point('cyberpunk-turn/seven-gigs')), null);
    // E9/5.19 : la règle de la fin est celle que la projection sert (`result.rule`).
    assert.deepEqual(endOf(point('cyberpunk-turn/game-over')),
        { outcome: 'win', side: 'p1', winner: 0, cause: 'seven_gigs', rule: '1.10' });
    assert.deepEqual(endOf(point('cyberpunk-overtime/overtime-won')),
        { outcome: 'win', side: 'p1', winner: 0, cause: 'overtime', rule: '1.11' });
});

test('endHtml : l\'écran de fin porte le titre et la cause servis, rien tant que la partie continue', () => {
    assert.equal(endHtml(point('cyberpunk-turn/seven-gigs'), T), '');
    const html = endHtml(point('cyberpunk-turn/game-over'), T);
    assert.match(html, /class="ca-banner cp-end"/);
    assert.match(html, /data-end="win" data-cause="seven_gigs" data-winner="0" data-end-close title="end\.close"/);
    assert.match(html, /<b>Victoire<\/b><span>7 Gigs au début de votre tour<\/span>/);
    assert.match(html, /<\/span><small class="cp-end__rule" data-end-rule>1\.10<\/small><\/div>$/);
    assert.match(endHtml(point('cyberpunk-overtime/overtime-won'), T), /<b>Victoire<\/b><span>7 Gigs en overtime</);
});

test('sans point de fixture : la défaite du siège humain, par sept Gigs et par deck vide, se lit de son côté', () => {
    const lost = endHtml(point('cyberpunk-turn/game-over', { winner: 1, cause: 'seven_gigs' }), T);
    assert.match(lost, /class="ca-banner cp-end ca-banner--loss"/);
    assert.match(lost, /data-end="loss" data-cause="seven_gigs" data-winner="1"/);
    assert.match(lost, /<b>Défaite<\/b><span>7 Gigs pour l&#39;adversaire<\/span>/);
    assert.doesNotMatch(lost, /data-end-rule/, 'une fin servie sans règle n\'en peint aucune');
    const empty = endHtml(point('cyberpunk-turn/game-over', { winner: 1, cause: 'empty_deck' }), T);
    assert.match(empty, /<b>Défaite<\/b><span>deck vide<\/span>/);
});

test('sans point de fixture : l\'égalité, une cause que le gabarit ne nomme pas, une fin vue sans siège', () => {
    const tie = endOf(point('cyberpunk-turn/game-over', { winner: null, cause: 'empty_deck' }));
    assert.deepEqual(tie, { outcome: 'tie', side: null, winner: null, cause: 'empty_deck', rule: null });
    assert.match(endHtml(point('cyberpunk-turn/game-over', { winner: null, cause: 'empty_deck' }), T),
        /<b>Égalité<\/b><span>pioche dans un deck vide<\/span>/);
    assert.match(endHtml(point('cyberpunk-turn/game-over', { winner: 0, cause: 'card<x>' }), T),
        /data-cause="card&lt;x&gt;"[^>]*><b>Victoire<\/b><span>card&lt;x&gt;<\/span>/);
    const spectator = point('cyberpunk-turn/game-over');
    spectator.viewer = null;
    assert.equal(endOf(spectator).outcome, 'over');
    assert.match(endHtml(spectator, T), /<b>Partie terminée<\/b>/);
});

test('endGestureOf : seul le pas qui a écrit la fin nomme un geste, le contrôle des sept Gigs compté', () => {
    assert.deepEqual(endGestureOf(WON), { name: 'end', seat: 0, count: true, step: WON });
    const { ended, ...unchanged } = WON;
    assert.ok(ended);
    assert.equal(endGestureOf({ ...unchanged, revealed: { gigs: 6 } }), null);
    assert.equal(endGestureOf({ kind: 'origin' }), null);
    assert.equal(endGestureOf(null), null);
    const stolen = { kind: 'answer', seat: 0, request: 'steal', ended: { winner: 0, cause: 'overtime' } };
    assert.equal(endGestureOf(stolen).count, false);
    // Le pas de la fin n'est plus lu comme le simple contrôle du début du tour.
    assert.equal(turnGestureOf(WON).name, 'count');
});

test('une partie finie n\'offre plus rien : le lecteur s\'arrête, aucune demande ni dé offert', () => {
    const over = point('cyberpunk-turn/game-over');
    assert.equal(mayAdvance(over), false);
    assert.equal(mayAdvance(point('cyberpunk-turn/seven-gigs')), true);
    assert.deepEqual(over.legalActions, []);
    assert.equal(rollInOf(over), null);
    assert.doesNotMatch(askHtml(over, T), /data-action/);
});
