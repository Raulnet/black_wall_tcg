/*
 * LE LEGENDS AREA D'UN SIÈGE — cyberpunk E9/3.1 (`cp-board-zones.md`, 5.7). Logique PURE, sans DOM.
 *
 * Ses Legends dans l'ordre que l'état sert (l'ordre de gauche à droite compte, 7.7.4), chacune dans un `cp-legend-slot`
 * de l'épreuve : face cachée, un dos de Legend dans son orientation servie (une Legend dépensée par la mise en place
 * l'est pour les deux sièges) ; face visible, la carte, sa Power courante, ses Gears (4.10.2) et son orientation, lus
 * dans `board`. Une Legend partie sur le field n'a plus d'emplacement ici : l'état ne sert pas la place vide qu'elle
 * laisse (l'épreuve dessine « sur le field · Go Solo », nommé dans la fiche).
 *
 * E9/5.6 (Call a Legend) : le dos d'une Legend face cachée du siège qui regarde (`p1`) est une CIBLE du menu — la place
 * que la projection lui donne pour nom (`data-place="s0-legends-01"`, l'identifiant servi d'une carte cachée, 5.7.4.1 :
 * son propre joueur ne la voit pas non plus), le focus (`tabindex`) et un nom accessible qui dit son rang de gauche à
 * droite. L'offre `call_legend:s0-legends-01` la désigne par cette même place. Le dos d'une Legend cachée de l'adversaire
 * reste un dos nu : aucune offre au siège qui regarde ne le désigne, et rien n'en est écrit.
 */

import { escape, say } from './board-html.js';
import { bodySpotHtml, zoneHtml } from './board-spot.js';

/** Le dos désigné d'une Legend cachée du siège qui regarde : sa place servie et son nom accessible. */
function targetBack(card, rank, side, ctx) {
    if (side !== 'p1' || !card.hidden || typeof card.id !== 'string' || card.id === '') {
        return null;
    }

    return { label: say(ctx.t, 'card.legend_place', { n: rank + 1 }),
        extra: `data-place="${escape(card.id)}" tabindex="0"` };
}

/**
 * @param {object} seat le siège lu (`readBoard`)
 * @param {string} side
 * @param {object} ctx
 */
export function legendsZoneHtml(seat, side, ctx) {
    const area = seat.zones.legends;
    const slots = area.filter((card) => !card.equippedTo)
        .map((card, rank) => `<div class="cp-legend-slot">`
            + `${bodySpotHtml(card, seat, area, ctx, true, targetBack(card, rank, side, ctx))}</div>`).join('');

    return zoneHtml({ cls: 'cp-legends', k: `${side}-legends`, tag: say(ctx.t, 'zone.legends'),
        title: say(ctx.t, `zone.legends_${side}`), at: 'bottom' }, slots);
}
