/*
 * L'EDDIES AREA D'UN SIÈGE — cyberpunk E9/3.1 (`cp-board-zones.md`, 5.8). Logique PURE, sans DOM.
 *
 * Chaque carte vendue dans son orientation servie : face cachée, un dos (cachée à tous les sièges, son vendeur compris,
 * ADR 0680) ; face visible, la carte. La somme de l'épreuve (`cp-eddies__sum`) porte le NOMBRE d'Eddies servi
 * (`board.seats[].counts.eddies`) : l'épreuve y écrit « prêts / total », et le nombre d'Eddies prêts n'est pas servi —
 * `board.payable` compte aussi les Legends qui paient (doute 3 de E8/4.6, nommé dans la fiche) ; l'écran ne le recompte
 * pas.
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
    const count = seat.counts?.eddies;
    const sum = count === undefined || count === null ? ''
        : `<div class="cp-eddies__sum">€$ <b>${escape(count)}</b></div>`;

    return zoneHtml({ cls: 'cp-eddies', k: `${side}-eddies`, tag: say(ctx.t, 'zone.eddies'),
        title: say(ctx.t, `zone.eddies_${side}`), at: 'bottom' }, `<div class="cp-eddies__stack">${stack}</div>${sum}`);
}
