/*
 * UNE ZONE ET UN EMPLACEMENT DU PLATEAU CYBERPUNK — cyberpunk E9/3.1. Logique PURE, sans DOM : les briques `zone()`,
 * `spot()`, `equip()` et `marks()` de l'épreuve (`build-cp-board-kit.py`).
 *
 * Un emplacement (`cp-spot`) porte l'orientation SERVIE de sa carte (`is-spent`), ses marques (le Lag servi) et, sous
 * une carte qui en porte, ses Gears (`cp-equip`) : la liste des Gears est celle que `board.seats[].bodies[].gears`
 * sert, jamais retrouvée par l'écran ; leur nombre et le rang de chacun passent par `data-cp-g` / `data-cp-k`, que la
 * feuille de la page (`/css/cp-board.css`) traduit dans les variables du thème — aucun `style=""`.
 */

import { escape, say } from './board-html.js';
import { backHtml, cardHtml } from './board-card.js';

/**
 * Une zone de l'épreuve : sa classe, son étiquette (`cp-tag`, en haut ou en bas), son contenu, son compte servi.
 *
 * @param {{cls: string, k: string, tag: string, title: string, at?: string, count?: number|null}} zone
 * @param {string} inner
 */
export function zoneHtml(zone, inner) {
    const count = zone.count === undefined || zone.count === null ? ''
        : `<span class="cp-count">${escape(zone.count)}</span>`;

    return `<section class="cp-zone ${zone.cls}" title="${zone.title}" data-k="${zone.k}">`
        + `<span class="cp-tag" data-at="${zone.at ?? 'top'}">${zone.tag}</span>${inner}${count}</section>`;
}

/** Un emplacement : la carte, son orientation servie, ses marques. */
export function spotHtml(inner, spent, marks = '') {
    return `<div class="cp-spot${spent ? ' is-spent' : ''}">${inner}${marks}</div>`;
}

/** Les marques d'un corps : le Lag servi (`board…bodies[].lag`), la seule que cette tâche peint. */
function marksHtml(body, t) {
    return body?.lag ? `<div class="cp-marks"><span class="cp-mark cp-mark--lag">${say(t, 'mark.lag')}</span></div>` : '';
}

/**
 * Une carte d'une zone publique (field, Legends area) dans son emplacement : de dos si elle est cachée, sinon de face
 * avec sa Power courante, ses Gears, son orientation et son Lag tels que `board` les sert.
 *
 * @param {object} card la carte telle que l'état la sert
 * @param {object} seat le siège lu (`readBoard`)
 * @param {object[]} area les cartes de la zone, où vivent les Gears de la carte (11.9.1.3)
 * @param {object} ctx
 * @param {boolean} legend un dos de Legend
 * @param {{label: string, extra: string}|null} back le dos d'une carte cachée que l'appelant désigne (E9/5.6 : le
 *     dos d'une Legend du siège qui regarde, sa place servie et son nom accessible), déjà sûr ; sinon un dos nu
 */
export function bodySpotHtml(card, seat, area, ctx, legend = false, back = null) {
    if (card.hidden || !card.card) {
        const label = back?.label ?? say(ctx.t, legend ? 'card.legend_facedown' : 'card.facedown');

        return spotHtml(backHtml(legend, label, back?.extra ?? ''), card.state === 'spent');
    }
    const body = seat.bodies[card.id] ?? null;
    const carrier = cardHtml(card, ctx, { power: body?.power ?? null });
    const gears = (body?.gears ?? []).map((id) => area.find((other) => other.id === id)).filter(Boolean);
    const inner = gears.length === 0 ? carrier
        : `<div class="cp-equip" data-cp-g="${gears.length}">`
            + gears.map((gear, i) => ({ gear, rank: i + 1 })).reverse()
                .map(({ gear, rank }) => cardHtml(gear, ctx, { gear: rank })).join('')
            + `${carrier}</div>`;

    return spotHtml(inner, (body?.state ?? card.state) === 'spent', marksHtml(body, ctx.t));
}
