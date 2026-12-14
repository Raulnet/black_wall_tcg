/*
 * « INFO » : LA CARTE EN GRAND — cyberpunk E9/5.4, la fenêtre du détail de `cp-board-kit.html` (`M_DETAIL`,
 * `data-modal="detail"`). Logique PURE, sans DOM.
 *
 * Ce que le kit montre et que la page SERT : la carte en très grand (`cp-card--xl`), son nom, son type et sa couleur,
 * et trois cases (`cp-stat`) — son coût, sa Power (la courante servie par `board` quand elle diffère de l'imprimée,
 * marquée `is-changed` comme dans le kit), son Sell Tag —, toutes lues dans le catalogue que le gabarit sert
 * (`data-cards`) et dans `board`. E9/5.19 : le texte de la carte, ses mots-clefs et sa RAM sont ceux que la projection
 * sert (`cards`, par slug : `{name, text, keywords, ram}`), le texte ligne à ligne tel que servi, chaque mot-clef sous
 * la pastille de l'épreuve (`cp-kw`), la RAM dans une quatrième case (`cp-stat`) comme l'épreuve ; une carte que
 * `cards` ne nomme pas n'a ni texte, ni mots-clefs, ni RAM. E9/5.23 (ADR 0788) : chaque mot-clef porte sa définition et
 * sa règle servies (`cards[slug].keywordDefinitions`, E9/4.4), comme l'épreuve. Ce que le kit montre et que la page NE
 * SERT PAS n'est pas dessiné : la ligne « ce qu'elle vit ».
 */

import { escape, say } from './board-html.js';
import { cardHtml } from './board-card.js';

function statHtml(label, value, note, changed = false) {
    return `<div class="cp-stat${changed ? ' is-changed' : ''}"><small>${label}</small><b>${value}</b>`
        + `<span>${note}</span></div>`;
}

function statsHtml(entry, power, t, served) {
    const cost = entry.cost === null || entry.cost === undefined
        ? statHtml(say(t, 'detail.cost'), say(t, 'detail.null'), '')
        : statHtml(say(t, 'detail.cost'), `${escape(entry.cost)} €$`, '');
    const printed = entry.power ?? null;
    const changed = printed !== null && power !== null && power !== printed && entry.type !== 'Gear';
    const sign = entry.type === 'Gear' && printed !== null ? '+' : '';
    const shown = printed === null ? '—' : `${sign}${escape(changed ? power : printed)}`;
    const note = changed ? say(t, 'detail.printed', { n: printed }) : '';
    const sell = statHtml(say(t, 'detail.sell'), say(t, entry.sell ? 'detail.sell_yes' : 'detail.sell_no'), '');

    const ram = Number.isInteger(served?.ram?.amount)
        ? statHtml(say(t, 'detail.ram'), escape(served.ram.amount), escape(served.ram.color ?? '')) : '';

    return cost + statHtml(say(t, 'detail.power'), shown, note, changed) + ram + sell;
}

/**
 * Un mot-clef servi (E9/5.23, ADR 0788) : son nom, sa définition et sa règle tels que `keywordDefinitions` les sert,
 * dans la forme du kit (`<li><span class="cp-kw">…</span><span>définition <span class="cp-modal__rule">§ règle</span>`).
 * Une définition ou une règle `null` n'est pas écrite.
 */
function keywordHtml(one, t) {
    const name = typeof one.name === 'string' && one.name !== '' ? one.name : one.id;
    const rule = typeof one.rule === 'string' && one.rule !== ''
        ? ` <span class="cp-modal__rule" data-kw-rule>${say(t, 'detail.rule', { rule: one.rule })}</span>` : '';
    const definition = typeof one.definition === 'string' ? escape(one.definition) : '';
    const tail = definition || rule ? `<span data-kw-definition>${definition}${rule}</span>` : '';

    return `<li><span class="cp-kw">${escape(name)}</span>${tail}</li>`;
}

/**
 * Les mots-clefs servis : `keywordDefinitions` (E9/4.4) quand il est servi, sinon la seule liste `keywords` (E9/5.19).
 */
function keywordsHtml(served, t) {
    const defined = (Array.isArray(served.keywordDefinitions) ? served.keywordDefinitions : [])
        .filter((one) => typeof one?.id === 'string');
    if (defined.length > 0) {
        return defined.map((one) => keywordHtml(one, t)).join('');
    }

    return (Array.isArray(served.keywords) ? served.keywords : []).filter((one) => typeof one === 'string')
        .map((one) => `<li><span class="cp-kw">${escape(one)}</span></li>`).join('');
}

/** Le texte servi, une ligne par entrée servie, et les mots-clefs servis ; rien sans `cards`. */
function servedHtml(served, t) {
    if (!served) {
        return '';
    }
    const lines = (Array.isArray(served.text) ? served.text : []).filter((line) => typeof line === 'string');
    const text = lines.length === 0 ? say(t, 'detail.text_none') : lines.map(escape).join('<br>');
    const keywords = keywordsHtml(served, t);

    return `<p class="cp-detail__text" data-k="det-text">${text}</p>`
        + (keywords ? `<ul class="cp-kws" data-k="det-kws">${keywords}</ul>` : '');
}

/**
 * Le contenu de la fenêtre du détail d'une carte face visible, ou `''`.
 *
 * @param {{id: string, card: string}|null} instance la carte telle que l'état la sert
 * @param {{cards: object, t: object}} ctx
 * @param {number|null} power sa Power courante servie (`board…bodies[].power`), `null` hors d'une zone publique
 * @param {{text?: string[], keywords?: string[], keywordDefinitions?: object[], ram?: object}|null} served ce que `cards`
 *     sert de cette carte (E9/5.19), `null` quand il ne la nomme pas
 */
export function detailHtml(instance, ctx, power = null, served = null) {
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
        + `<div class="cp-stats" data-k="det-stats">${statsHtml(entry, power, ctx.t, served)}</div>`
        + `${servedHtml(served, ctx.t)}</div></div></div>`;
}
