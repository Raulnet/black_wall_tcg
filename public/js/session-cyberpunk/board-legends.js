/*
 * LE LEGENDS AREA D'UN SIÈGE — cyberpunk E9/3.1 (`cp-board-zones.md`, 5.7). Logique PURE, sans DOM.
 *
 * Ses Legends dans l'ordre que l'état sert (l'ordre de gauche à droite compte, 7.7.4), chacune dans un `cp-legend-slot`
 * de l'épreuve : face cachée, un dos de Legend dans son orientation servie (une Legend dépensée par la mise en place
 * l'est pour les deux sièges) ; face visible, la carte, sa Power courante, ses Gears (4.10.2) et son orientation, lus
 * dans `board`. Une Legend partie sur le field n'a plus d'emplacement ici : l'état ne sert pas la place vide qu'elle
 * laisse (l'épreuve dessine « sur le field · Go Solo », nommé dans la fiche).
 */

import { say } from './board-html.js';
import { bodySpotHtml, zoneHtml } from './board-spot.js';

/**
 * @param {object} seat le siège lu (`readBoard`)
 * @param {string} side
 * @param {object} ctx
 */
export function legendsZoneHtml(seat, side, ctx) {
    const area = seat.zones.legends;
    const slots = area.filter((card) => !card.equippedTo)
        .map((card) => `<div class="cp-legend-slot">${bodySpotHtml(card, seat, area, ctx, true)}</div>`).join('');

    return zoneHtml({ cls: 'cp-legends', k: `${side}-legends`, tag: say(ctx.t, 'zone.legends'),
        title: say(ctx.t, `zone.legends_${side}`), at: 'bottom' }, slots);
}
