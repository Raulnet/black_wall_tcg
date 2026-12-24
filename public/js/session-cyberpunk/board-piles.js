/*
 * LES PILES D'UN SIÈGE — cyberpunk E9/3.1 (`cp-board-zones.md`, 5.5, 5.9, 5.13). Logique PURE, sans DOM.
 *
 * - le DECK : un dos tant que le compte servi n'est pas nul, et ce compte (`board.seats[].counts.deck`) ;
 * - le TRASH, public : la PREMIÈRE carte de la liste servie de face — le moteur pose une carte au trash en tête de la
 *   liste (`Defeat`, `turn/play.rs`, `Held`, `Moves` : `[$card, ...$trash]`), son dessus est donc le premier rang servi —
 *   et le compte servi ;
 * - le REMOVED FROM GAME : l'épreuve ne lui donne pas de zone sur le tapis, seulement le bouton de sa fenêtre dans la
 *   barre d'outils, son compte dans son nom ; ce bouton est dessiné DÉSACTIVÉ, sa fenêtre n'existant pas encore (une
 *   affordance sans écouteur promettrait un geste que personne n'entend, `.agent/plateau.md`).
 */

import { escape, say } from './board-html.js';
import { backHtml, cardHtml } from './board-card.js';
import { zoneHtml } from './board-spot.js';

/** @param {object} seat @param {string} side @param {object} ctx */
export function deckZoneHtml(seat, side, ctx) {
    const count = seat.counts?.deck ?? null;
    const pile = count ? backHtml(false, say(ctx.t, 'card.facedown')) : '';

    return zoneHtml({ cls: 'cp-deck', k: `${side}-deck`, tag: say(ctx.t, 'zone.deck'),
        title: say(ctx.t, `zone.deck_${side}`, { n: count ?? '' }), at: 'top', count },
    `<div class="cp-pile">${pile}</div>`);
}

/** @param {object} seat @param {string} side @param {object} ctx */
export function trashZoneHtml(seat, side, ctx) {
    const cards = seat.zones.trash;
    const top = cards.length ? cardHtml(cards[0], ctx) : '';
    const count = seat.counts?.trash ?? null;

    return zoneHtml({ cls: 'cp-trash', k: `${side}-trash`, tag: say(ctx.t, 'zone.trash'),
        title: say(ctx.t, `zone.trash_${side}`, { n: count ?? '' }), at: 'bottom', count },
    `<div class="cp-pile">${top}</div>`);
}

/** Le bouton du Removed from game d'un côté, désactivé, son compte servi dans son nom et sur sa pastille. */
export function removedToolHtml(seat, side, ctx) {
    const count = seat.counts?.removed ?? null;
    const label = say(ctx.t, `removed.${side}`, { n: count ?? '' });

    return `<button type="button" class="cp-bd__tool" aria-label="${label}" title="${label}" data-removed="${side}"`
        + ` disabled><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"`
        + ' stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/>'
        + '<path d="M5.6 5.6l12.8 12.8"/></svg>'
        + `<span class="cp-bd__tool-key" aria-hidden="true">${escape(count ?? '')}</span></button>`;
}
