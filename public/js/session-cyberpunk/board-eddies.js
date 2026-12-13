/*
 * L'EDDIES AREA D'UN SIÈGE — cyberpunk E9/3.1 (`cp-board-zones.md`, 5.8). Logique PURE, sans DOM.
 *
 * Chaque carte vendue dans son orientation servie : face cachée, un dos (cachée à tous les sièges, son vendeur compris,
 * ADR 0680) ; face visible, la carte. La somme de l'épreuve (`cp-eddies__sum`) écrit « prêts / total » comme l'épreuve
 * (`€$ <b>3</b><small>/ 5</small>`), les deux nombres tels que le plateau les sert (`board.seats[].eddies`, E9/5.19) ;
 * sans eux, aucune somme : l'écran ne compte pas les cartes de la zone et ne reprend plus `counts.eddies`.
 */

import { escape, say } from './board-html.js';
import { backHtml, cardHtml } from './board-card.js';
import { spotHtml, zoneHtml } from './board-spot.js';

/**
 * @param {object} seat le siège lu (`readBoard`)
 * @param {string} side
 * @param {object} ctx
 */
export function eddiesZoneHtml(seat, side, ctx) {
    const stack = seat.zones.eddies.map((card) => spotHtml(
        card.hidden || !card.card ? backHtml(false, say(ctx.t, 'card.facedown')) : cardHtml(card, ctx),
        card.state === 'spent',
    )).join('');
    const sum = seat.eddies === null || seat.eddies === undefined ? ''
        : `<div class="cp-eddies__sum">€$ <b>${escape(seat.eddies.ready)}</b><small>/ ${escape(seat.eddies.total)}`
            + '</small></div>';

    return zoneHtml({ cls: 'cp-eddies', k: `${side}-eddies`, tag: say(ctx.t, 'zone.eddies'),
        title: say(ctx.t, `zone.eddies_${side}`), at: 'bottom' }, `<div class="cp-eddies__stack">${stack}</div>${sum}`);
}
