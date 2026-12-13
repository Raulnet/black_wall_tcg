/*
 * UN CÔTÉ DU PLATEAU — cyberpunk E9/3.1. Logique PURE, sans DOM : le contenu d'un `cp-mat` de l'épreuve, ses zones dans
 * l'ordre de la Fig. 4 du règlement que l'épreuve suit (Fixer, field, deck, trash, puis sous le field les Legends et
 * les Eddies) ; le côté adverse est le même balisage, que le thème tourne.
 */

import { fieldZoneHtml } from './board-field.js';
import { legendsZoneHtml } from './board-legends.js';
import { eddiesZoneHtml } from './board-eddies.js';
import { deckZoneHtml, trashZoneHtml } from './board-piles.js';
import { fixerZoneHtml } from './board-fixer.js';

/**
 * @param {object} seat le siège lu (`readBoard`)
 * @param {string} side `p1` ou `p2`
 * @param {object} ctx `{cards, t}`
 */
export function matHtml(seat, side, ctx) {
    return fixerZoneHtml(seat, side, ctx) + fieldZoneHtml(seat, side, ctx) + deckZoneHtml(seat, side, ctx)
        + trashZoneHtml(seat, side, ctx)
        + `<div class="cp-lower">${legendsZoneHtml(seat, side, ctx)}${eddiesZoneHtml(seat, side, ctx)}</div>`;
}
