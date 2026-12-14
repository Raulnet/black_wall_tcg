/*
 * EN JEU, DANS LA BARRE LATÉRALE — cyberpunk E9/5.23 (ADR 0784), la section `data-k="inplay"` de `cp-anim-kit.html`
 * (son en-tête « EN JEU », son indication, sa phrase) et le compte des Gigs sur 7 de son contrôle de victoire
 * (B2 : « 3 / 7 : la partie continue. », B14 : « 7 / 7 »). Logique PURE, sans DOM.
 *
 * Rien n'y est compté : le nombre est le compte servi du Gig area d'un siège (`board.seats[].gigs`), et le 7 est celui
 * que le gabarit écrit déjà (« 7 Gigs = victoire »). Le siège est :
 *
 *   - pendant la partie, celui dont c'est le tour (`projection.activeSeat`), celui que le contrôle de victoire du début
 *     de tour regarde ; la phrase dit alors « la partie continue », la partie n'ayant pas de fin servie ;
 *   - la partie finie (`result` servi), le gagnant servi (`result.winner`), sans phrase de suite ;
 *   - sans l'un ni l'autre (la mise en place, une égalité), aucun : la section ne se peint pas.
 *
 * Le côté du siège compté (`p1` le siège qui regarde, `p2` l'autre) est posé en `data-seat`, la couleur du kit.
 */

import { escape, say } from './board-html.js';
import { sideOf } from './board-read.js';

/**
 * Le compte des Gigs lu pour EN JEU, ou `null`.
 *
 * @param {object} model le modèle de `readBoard()`
 * @returns {{seat: number, side: string, gigs: number, over: boolean}|null}
 */
export function inplayOf(model) {
    const over = Boolean(model?.result);
    const seat = over ? model.result.winner : model?.activeSeat;
    if (!Number.isInteger(seat)) {
        return null;
    }
    const gigs = model.seats.find((one) => one.seat === seat)?.gigs;

    return Number.isInteger(gigs) ? { seat, side: sideOf(model, seat), gigs, over } : null;
}

/**
 * Le contenu de la section EN JEU, ou `''` quand il n'y a rien à compter.
 *
 * @param {object} model
 * @param {object} t
 */
export function inplayHtml(model, t) {
    const read = inplayOf(model);
    if (!read) {
        return '';
    }
    const count = `<b data-seat="${read.side}" data-inplay-count>${say(t, 'inplay.count', { n: read.gigs })}</b>`;
    const tail = read.over ? '' : ` ${say(t, 'inplay.continues')}`;

    return `<div class="cp-side__head"><b>${say(t, 'inplay.title')}</b><span>${say(t, 'inplay.hint')}</span></div>`
        + `<p data-k="inplay-text" data-inplay-seat="${escape(read.seat)}">${count}${tail}</p>`;
}
