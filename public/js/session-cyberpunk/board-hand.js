/*
 * LES DEUX MAINS — cyberpunk E9/3.1 (`cp-board-zones.md`, 5.4). Logique PURE, sans DOM.
 *
 * La main du siège qui regarde, en éventail de face (`cp-hand`, `cp-hcard`), ses cartes dans l'ordre que l'état sert,
 * chacune avec le coût en vigueur que la projection sert (`costs`, E9/5.19) à la place du coût imprimé.
 * La main adverse est un éventail de DOS dont le nombre est le compte servi (`board.seats[].counts.hand`) : les
 * cartes de la main adverse — même renommées par leur place — ne sont jamais lues, donc jamais dans le DOM. Sans
 * siège (un compte qui ne joue pas), les deux mains sont des dos : l'écran ne peint de face que la main de qui regarde.
 *
 * Le nombre de cartes et le rang de chacune dans l'éventail passent par `data-cp-n` / `data-cp-i`, que la feuille de
 * la page traduit en `--n` / `--i` (la géométrie de l'éventail est celle du thème).
 *
 * E9/5.22 (ADR 0786) : pendant la React Step posée au siège qui regarde, une carte de la main que désigne une autre
 * réponse servie (`respondersOf()`) porte `data-hl="react"`, la marque du kit ; le thème grise les autres quand la page
 * pose `data-ask="react"` sur le plateau. Rien n'est jugé ici : la liste est celle de l'offre servie.
 */

import { escape, plain, say } from './board-html.js';
import { backHtml, cardHtml } from './board-card.js';
import { respondersOf } from './board-react.js';

const count = (seat) => seat.counts?.hand ?? null;

/** La main du bas : `{list, bar}`, l'éventail et sa pastille. */
export function bottomHandHtml(model, seat, ctx) {
    const n = count(seat);
    const shown = model.viewer !== null && model.viewer === seat.seat;
    const responders = shown ? new Set(respondersOf(model)) : new Set();
    const hl = (card) => (responders.has(card.id) ? ' data-hl="react"' : '');
    const cards = shown
        ? seat.zones.hand.map((card, i) => `<div class="cp-hcard" role="listitem" data-cp-i="${i}"${hl(card)}>`
            + `${cardHtml(card, ctx, { cost: model.costs?.[card.id] ?? null })}</div>`)
        : Array.from({ length: n ?? 0 }, (_, i) => `<div class="cp-hcard" role="listitem" data-cp-i="${i}">`
            + `${backHtml(false, say(ctx.t, 'card.facedown'))}</div>`);

    return {
        n: n ?? 0,
        list: cards.join(''),
        label: plain(ctx.t, 'hand.p1_aria', { n: n ?? '' }),
        bar: `${say(ctx.t, 'hand.p1')} · <b>${escape(n ?? '')}</b>`,
    };
}

/** La main du haut : des dos, autant que le compte servi. */
export function topHandHtml(seat, ctx) {
    const n = count(seat) ?? 0;
    const backs = Array.from({ length: n }, (_, i) => backHtml(false, say(ctx.t, 'card.facedown'), `data-cp-i="${i}"`))
        .join('');

    return { n, list: backs, bar: `${say(ctx.t, 'hand.p2')} · <b data-k="p2-handn">${escape(count(seat) ?? '')}</b>` };
}
