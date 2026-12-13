/*
 * L'ENVOI QUI N'ABOUTIT PAS — cyberpunk E9/5.20. Un `POST /action`, un `POST /advance` ou un `GET /state` qui n'a reçu
 * AUCUNE réponse (réseau coupé, requête avortée) n'est pas un refus : le serveur n'a rien écrit, donc rien de servi à
 * citer. La page le dit sur la ligne du refus de la 5.13 (`[data-refused]`, `role="alert"`), par un texte du gabarit
 * (`board.unreached`) et sans règle, la ligne marquée `data-unreached` pour qu'on ne la confonde pas avec un refus ; elle
 * rallume ce que l'envoi avait éteint, et l'écran reste celui du dernier état servi.
 *
 * Rien n'est rejoué tout seul. Une réponse se rejoue par le même geste ; une lecture (`/state`, ou le lecteur de pas
 * arrêté sur un `/advance` sans réponse) n'a pas de geste du joueur à refaire : la ligne porte alors le bouton
 * « Reprendre » (`data-resume`, son libellé `board.resume`), et c'est le joueur qui relance la lecture.
 *
 * `unreachedHtml()` est pure ; les trois autres touchent le DOM du plateau et rien d'autre.
 */

import { say } from './board-html.js';

/**
 * Le HTML de la ligne : le texte du gabarit, puis le bouton qui relance une lecture si la panne en a arrêté une.
 *
 * @param {Record<string, string>} t le catalogue `data-texts`
 * @param {boolean} resumable
 */
export function unreachedHtml(t, resumable) {
    const resume = resumable
        ? ` <button type="button" class="cp-board-resume" data-resume>${say(t, 'board.resume')}</button>` : '';

    return say(t, 'board.unreached') + resume;
}

/** Éteint les boutons de réponse allumés, et rend ceux-là seuls : ce que la panne rallumera. */
export function disarm(root) {
    const lit = [...root.querySelectorAll('[data-action]')].filter((one) => !one.disabled);
    lit.forEach((one) => { one.disabled = true; });

    return lit;
}

/** Rallume les boutons que `disarm()` avait éteints, s'ils sont encore peints. */
export function rearm(buttons) {
    buttons.filter((one) => one.isConnected).forEach((one) => { one.disabled = false; });
}

/**
 * Dit la panne sur la ligne du refus.
 *
 * @param {HTMLElement} root
 * @param {Record<string, string>} t
 * @param {boolean} resumable une lecture est arrêtée : le bouton « Reprendre »
 */
export function sayUnreached(root, t, resumable) {
    const line = root.querySelector('[data-refused]');
    if (!line) {
        return;
    }
    line.innerHTML = unreachedHtml(t, resumable);
    line.dataset.unreached = 'true';
    line.hidden = false;
}
