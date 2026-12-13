/*
 * LA CONCESSION — cyberpunk E9/5.16 (1.16 ; ADR 0425). Logique PURE, sans DOM : le bouton, sa fenêtre de confirmation
 * et l'envoi, `fetchImpl` injecté pour que l'envoi s'éprouve sans navigateur.
 *
 * Le kit ne montre pas la concession (`cp-board-actions-animations.md` 3.18 : « confirmation, puis 7.5 ») ; sa forme
 * est tranchée par Raulnet le 2026-12-13 : un bouton « Abandonner » dans la colonne d'outils, une fenêtre de
 * confirmation, et seule la confirmation envoie.
 *
 *   - `concedeOffered()` : le bouton n'existe que sur une page EN DIRECT (pas une lecture `?sequence=N`), quand le siège
 *     qui regarde est un joueur (`projection.viewer`) et que la partie n'est pas finie (`result`). Rien d'autre n'est
 *     regardé : ni le tour, ni la demande, ni la mise en place — la route juge (elle refuse avant le premier tour,
 *     `8.2.1`, et sur une partie finie), et son refus s'affiche tel qu'elle l'écrit ;
 *   - `concedeToolHtml()` : le bouton d'outil de l'épreuve (`cp-bd__tool`), son libellé du gabarit ;
 *   - `concedeDialogHtml()` : la fenêtre (`cp-modal__box`, `role="dialog"`), « Annuler » d'abord (le focus s'y pose),
 *     puis « Abandonner », en rouge d'alerte (`cp-btn--alert`, E9/5.22, ADR 0747) ;
 *   - `sendConcession()` : `POST /concede` SANS corps ni `seq` (la route n'en lit aucun), la réponse lue comme celle de
 *     `/action` (`readAnswer()`) ; une requête sans réponse rend `UNREACHED` (E9/5.20).
 */

import { say } from './board-html.js';
import { readAnswer, UNREACHED } from './board-act.js';

/**
 * Le bouton « Abandonner » est-il offert sur cet état ?
 *
 * @param {object|null} model le modèle de `readBoard()`
 * @param {boolean} live la page est en direct (pas une lecture d'un rang passé)
 */
export function concedeOffered(model, live) {
    return live === true && !!model && Number.isInteger(model.viewer) && !model.result;
}

/**
 * Le bouton d'outil, ou `''` quand il n'est pas offert.
 *
 * @param {object|null} model
 * @param {{t: object, live?: boolean}} ctx
 */
export function concedeToolHtml(model, ctx) {
    if (!concedeOffered(model, ctx.live !== false)) {
        return '';
    }
    const label = say(ctx.t, 'concede.tool');

    return `<button type="button" class="cp-bd__tool cp-concede-tool" aria-label="${label}" title="${label}"`
        + ' aria-haspopup="dialog" data-concede><svg aria-hidden="true" viewBox="0 0 24 24" fill="none"'
        + ' stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
        + '<path d="M5 21V4"/><path d="M5 4h11l-2 4 2 4H5"/></svg></button>';
}

/**
 * Le contenu de `.cp-modal[data-modal="concede"]` : la question, « Annuler » puis « Abandonner ». Aucune règle n'y est
 * citée : rien ne la sert avant l'envoi (la fin servie porte la sienne, `result.rule`).
 *
 * @param {object} t le catalogue `data-texts`
 */
export function concedeDialogHtml(t) {
    return '<div class="cp-modal__box cp-concede" role="dialog" aria-modal="true" aria-labelledby="cp-concede-title"'
        + ' aria-describedby="cp-concede-sub" data-k="concede">'
        + `<h2 id="cp-concede-title">${say(t, 'concede.title')}</h2>`
        + `<p class="cp-modal__sub" id="cp-concede-sub">${say(t, 'concede.sub')}</p>`
        + '<div class="cp-modal__foot">'
        + `<button type="button" class="cp-btn" data-concede-cancel>${say(t, 'concede.cancel')}</button>`
        + `<button type="button" class="cp-btn cp-btn--primary cp-btn--alert" data-concede-confirm>${say(t, 'concede.confirm')}`
        + '</button></div></div>';
}

/**
 * Envoie la concession et rend sa lecture : `{ok: true}`, un refus servi `{ok: false, message, code, rule}`, ou
 * `UNREACHED`.
 *
 * @param {string} url l'adresse de `/concede` que le gabarit sert
 * @param {typeof fetch} fetchImpl
 */
export async function sendConcession(url, fetchImpl = fetch) {
    let response;
    try {
        response = await fetchImpl(url, { method: 'POST', headers: { Accept: 'application/json' } });
    } catch {
        return UNREACHED;
    }
    let body = null;
    try {
        body = await response.json();
    } catch {
        body = null;
    }

    return readAnswer(response.status, body);
}

/**
 * Le focus piégé dans la fenêtre : la cible de `Tab` (ou `Maj` + `Tab`) depuis l'élément qui l'a, parmi les boutons
 * allumés de la fenêtre, en boucle ; `null` sans bouton.
 *
 * @param {Element[]} buttons les boutons allumés, dans l'ordre du document
 * @param {Element|null} from l'élément qui a le focus
 * @param {boolean} back `Maj` est tenue
 */
export function trapTarget(buttons, from, back) {
    if (buttons.length === 0) {
        return null;
    }
    const at = buttons.indexOf(from);
    if (at === -1) {
        return back ? buttons[buttons.length - 1] : buttons[0];
    }

    return buttons[(at + (back ? buttons.length - 1 : 1)) % buttons.length];
}
