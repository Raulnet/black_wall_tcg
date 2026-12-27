/*
 * LE SIÈGE QUI CHERCHE — cyberpunk E15/4.2. Deux lectures de ce qui est servi, puis la seule pose que la page en fait.
 *
 *   - PENDANT la recherche : `searchingOf()` dit que la demande peinte est posée à un siège dont le comportement cherche
 *     (`mcts`, les sièges que le gabarit nomme, `data-searching`) ; `announceSearch()` l'écrit alors sous la Demande, le
 *     temps que `/advance` réponde. La page reste libre : la requête est asynchrone, rien ne bloque les outils ni
 *     « Abandonner ». La ligne attend `QUIET` ms avant de paraître : une demande à une seule action n'est pas cherchée,
 *     et le moteur y répond aussitôt.
 *   - APRÈS : `searchHtml()` écrit, dans la ligne du journal d'un coup cherché, ce que le serveur sert de la recherche
 *     (`search`, `CyberpunkJournalSearch`) : le budget, puis une rangée par action offerte dans l'ordre servi, ses
 *     tirages, victoires, nulles et défaites, l'action jouée nommée « jouée ». Aucun taux, aucun tri, aucune couleur : les
 *     nombres sont recopiés. `offers: null` est l'offre tue à ce siège : la ligne dit qu'il n'y a rien à lire, jamais
 *     un zéro ; un zéro servi, lui, s'écrit, et une note dit ce qu'il peut vouloir dire.
 *
 * Un `<details>` et non une fenêtre : il s'ouvre au clavier comme à la souris, à tout moment, sans retenir le lecteur de
 * pas ni disputer sa place à la fenêtre d'une demande.
 *
 * Tout est pur sauf `announceSearch()`.
 */

import { escape, say } from './board-html.js';

/** Le silence avant d'annoncer une recherche, en millisecondes. */
export const QUIET = 300;

/**
 * La demande de cet état est-elle posée à un siège qui cherche ?
 *
 * @param {object|null} model le modèle de `readBoard()`
 * @param {number[]} seats les sièges dont le comportement cherche
 */
export function searchingOf(model, seats) {
    const seat = model?.awaiting?.seat;

    return !model?.result && Number.isInteger(seat) && seat !== model.viewer && seats.includes(seat);
}

/** La ligne « L'adversaire cherche ». */
export function searchingHtml(t) {
    return `<p class="cp-side__mono" role="status" data-searching-now>${say(t, 'ask.searching')}</p>`;
}

/**
 * Annonce la recherche sous la Demande après `QUIET` ms ; rend de quoi la retirer (ou ne jamais l'écrire).
 *
 * @param {HTMLElement} root
 * @param {object} t
 * @returns {function(): void}
 */
export function announceSearch(root, t) {
    const timer = setTimeout(() => {
        root.querySelector('[data-ask]')?.insertAdjacentHTML('beforeend', searchingHtml(t));
    }, QUIET);

    return () => {
        clearTimeout(timer);
        root.querySelector('[data-searching-now]')?.remove();
    };
}

/** Un nombre servi, ses milliers séparés. */
function count(n) {
    return escape(Number(n).toLocaleString('fr-FR'));
}

function rowHtml(offer, t) {
    const played = offer.played === true;
    const mark = played ? ` <b data-search-played>${say(t, 'search.played')}</b>` : '';

    return `<tr${played ? ' aria-current="true"' : ''}><th scope="row">${escape(offer.text)}${mark}</th>`
        + ['playouts', 'wins', 'draws', 'losses'].map((key) => `<td>${count(offer[key])}</td>`).join('') + '</tr>';
}

function tableHtml(offers, t) {
    const heads = ['playouts', 'wins', 'draws', 'losses']
        .map((key) => `<th scope="col"><abbr title="${say(t, `search.${key}`)}">${say(t, `search.${key}_short`)}</abbr></th>`);
    const zero = offers.some((offer) => offer.playouts === 0)
        ? `<p data-search-zero>${say(t, 'search.zero')}</p>` : '';

    return `<table><thead><tr><th scope="col">${say(t, 'search.action')}</th>${heads.join('')}</tr></thead>`
        + `<tbody>${offers.map((offer) => rowHtml(offer, t)).join('')}</tbody></table>${zero}`;
}

/**
 * Ce qu'une ligne du journal montre de sa recherche, ou `''` pour un coup qui n'en vient pas.
 *
 * @param {{playouts: number, offers: object[]|null}|null|undefined} search tel que servi
 * @param {object} t
 */
export function searchHtml(search, t) {
    if (!search) {
        return '';
    }
    const body = Array.isArray(search.offers) ? tableHtml(search.offers, t)
        : `<p data-search-hidden>${say(t, 'search.hidden')}</p>`;

    return `<details class="cp-log__search"><summary>${say(t, 'search.open')}</summary>`
        + `<p>${say(t, 'search.budget', { n: Number(search.playouts).toLocaleString('fr-FR') })}</p>${body}</details>`;
}
