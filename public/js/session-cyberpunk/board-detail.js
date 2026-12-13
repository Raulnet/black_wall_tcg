/*
 * « INFO » : LA CARTE EN GRAND — cyberpunk E9/5.4, la fenêtre du détail de `cp-board-kit.html` (`M_DETAIL`,
 * `data-modal="detail"`). Logique PURE, sans DOM.
 *
 * Ce que le kit montre et que la page SERT : la carte en très grand (`cp-card--xl`), son nom, son type et sa couleur,
 * et trois cases (`cp-stat`) — son coût, sa Power (la courante servie par `board` quand elle diffère de l'imprimée,
 * marquée `is-changed` comme dans le kit), son Sell Tag —, toutes lues dans le catalogue que le gabarit sert
 * (`data-cards`) et dans `board`. Ce que le kit montre et que la page NE SERT PAS n'est pas dessiné plutôt qu'inventé :
 * le texte de la carte, ses mots-clefs, la RAM et la ligne « ce qu'elle vit » (fiche 5.4, « Ce que le serveur ne sert
 * pas »).
 */

import { escape, say } from './board-html.js';
import { cardHtml } from './board-card.js';

function statHtml(label, value, note, changed = false) {
    return `<div class="cp-stat${changed ? ' is-changed' : ''}"><small>${label}</small><b>${value}</b>`
        + `<span>${note}</span></div>`;
}

function statsHtml(entry, power, t) {
    const cost = entry.cost === null || entry.cost === undefined
        ? statHtml(say(t, 'detail.cost'), say(t, 'detail.null'), '')
        : statHtml(say(t, 'detail.cost'), `${escape(entry.cost)} €$`, '');
    const printed = entry.power ?? null;
    const changed = printed !== null && power !== null && power !== printed && entry.type !== 'Gear';
    const sign = entry.type === 'Gear' && printed !== null ? '+' : '';
    const shown = printed === null ? '—' : `${sign}${escape(changed ? power : printed)}`;
    const note = changed ? say(t, 'detail.printed', { n: printed }) : '';
    const sell = statHtml(say(t, 'detail.sell'), say(t, entry.sell ? 'detail.sell_yes' : 'detail.sell_no'), '');

    return cost + statHtml(say(t, 'detail.power'), shown, note, changed) + sell;
}

/**
 * Le contenu de la fenêtre du détail d'une carte face visible, ou `''`.
 *
 * @param {{id: string, card: string}|null} instance la carte telle que l'état la sert
 * @param {{cards: object, t: object}} ctx
 * @param {number|null} power sa Power courante servie (`board…bodies[].power`), `null` hors d'une zone publique
 */
export function detailHtml(instance, ctx, power = null) {
    if (!instance || instance.hidden || !instance.card) {
        return '';
    }
    const entry = ctx.cards?.[instance.card] ?? { name: instance.card };
    const name = entry.name ?? instance.card;
    const type = [entry.type, entry.color].filter(Boolean).map(escape).join(' · ');

    return `<div class="cp-modal__box cp-modal__box--detail" role="dialog" aria-modal="true"`
        + ` aria-labelledby="cp-det-name" data-k="detail">`
        + `<button type="button" class="cp-modal__close" aria-label="${say(ctx.t, 'detail.close')}" data-detail-close>`
        + '×</button><div class="cp-detail"><div data-k="det-card">'
        + `${cardHtml(instance, ctx, { xl: true, power })}</div><div>`
        + `<h2 class="cp-detail__name" id="cp-det-name" data-k="det-name">${escape(name)}</h2>`
        + `<p class="cp-detail__type" data-k="det-type">${type}</p>`
        + `<div class="cp-stats" data-k="det-stats">${statsHtml(entry, power, ctx.t)}</div></div></div></div>`;
}
