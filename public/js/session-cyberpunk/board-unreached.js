/*
 * L'ENVOI QUI N'ABOUTIT PAS — cyberpunk E9/5.20. Un `POST /action`, un `POST /advance` ou un `GET /state` qui n'a reçu
 * AUCUNE réponse (réseau coupé, requête avortée) n'est pas un refus : le serveur n'a rien écrit, donc rien de servi à
 * citer. La page le dit sur la ligne du refus de la 5.13 (`[data-refused]`, annoncée, `sayLine()`), par un texte du gabarit
 * (`board.unreached`) et sans règle, la ligne marquée `data-unreached` pour qu'on ne la confonde pas avec un refus ; elle
 * rallume ce que l'envoi avait éteint, et l'écran reste celui du dernier état servi.
 *
 * Rien n'est rejoué tout seul. Une réponse se rejoue par le même geste ; une lecture (`/state`, ou le lecteur de pas
 * arrêté sur un `/advance` sans réponse) n'a pas de geste du joueur à refaire : la ligne porte alors le bouton
 * « Reprendre » (`data-resume`, son libellé `board.resume`), et c'est le joueur qui relance la lecture.
 *
 * E9/5.22 (ADR 0787) : la ligne reste jusqu'au prochain envoi, et un refus n'est ANNONCÉ qu'une fois. La bulle du kit
 * (`ca-bubble`, `role="alert"`, couche jamais modifiée) dit déjà le refus sur la pièce qui a envoyé ; la ligne n'est
 * donc plus une région annoncée par le gabarit : elle ne le devient (`role="alert"`, posé avant son texte) que quand
 * aucune bulle ne parle — une panne (aucune bulle), un refus dont la pièce n'est plus peinte. `lineRole()` le dit.
 *
 * E12/5.1 : LE MOTEUR QUI NE SERT PAS (`502 ENGINE_FAILED`, `503 ENGINE_UNAVAILABLE`). Le serveur a répondu, et son message
 * dit quoi faire (démarrer le service) : la ligne dit la panne par le texte du gabarit (`board.engine`), redit le message
 * servi, et porte toujours « Reprendre » — un rang a pu être écrit avant la panne, donc la page relit `/state` avant tout.
 *
 * `unreachedHtml()`, `engineHtml()` et `lineRole()` sont pures ; les autres touchent le DOM du plateau et rien d'autre.
 */

import { escape, say } from './board-html.js';

/**
 * Le HTML de la ligne : le texte du gabarit, puis le bouton qui relance une lecture si la panne en a arrêté une.
 *
 * @param {Record<string, string>} t le catalogue `data-texts`
 * @param {boolean} resumable
 */
export function unreachedHtml(t, resumable) {
    return say(t, 'board.unreached') + (resumable ? resumeHtml(t) : '');
}

/** Le bouton « Reprendre », qui relance une lecture. */
function resumeHtml(t) {
    return ` <button type="button" class="cp-board-resume" data-resume>${say(t, 'board.resume')}</button>`;
}

/**
 * Le HTML de la ligne quand le moteur du jeu n'a pas servi : le texte du gabarit, le message servi, « Reprendre ».
 *
 * @param {Record<string, string>} t le catalogue `data-texts`
 * @param {string} message le message du serveur, tel qu'il l'a écrit
 */
export function engineHtml(t, message) {
    return `${say(t, 'board.engine')} ${escape(message)}${resumeHtml(t)}`;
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
 * Le rôle de la ligne : `alert` quand elle est seule à dire ce qui arrive, `null` quand la bulle du kit le dit déjà.
 *
 * @param {boolean} bubbled une bulle du kit dit le même refus
 * @returns {'alert'|null}
 */
export function lineRole(bubbled) {
    return bubbled ? null : 'alert';
}

/**
 * Écrit la ligne du refus et la montre, annoncée seulement si aucune bulle ne parle.
 *
 * @param {HTMLElement} root
 * @param {string} html déjà échappé
 * @param {{bubbled?: boolean, unreached?: boolean}} how
 */
export function sayLine(root, html, how = {}) {
    const line = root.querySelector('[data-refused]');
    if (!line) {
        return;
    }
    const role = lineRole(how.bubbled === true);
    if (role === null) {
        line.removeAttribute('role');
    } else {
        line.setAttribute('role', role);
    }
    line.innerHTML = html;
    if (how.unreached) {
        line.dataset.unreached = 'true';
    } else {
        delete line.dataset.unreached;
    }
    line.hidden = false;
}

/**
 * Dit la panne sur la ligne du refus : aucune bulle ne la dit, la ligne est annoncée.
 *
 * @param {HTMLElement} root
 * @param {Record<string, string>} t
 * @param {boolean} resumable une lecture est arrêtée : le bouton « Reprendre »
 */
export function sayUnreached(root, t, resumable) {
    sayLine(root, unreachedHtml(t, resumable), { unreached: true });
}

/**
 * Dit que le moteur du jeu n'a pas servi, sur la même ligne et avec le même rôle qu'une panne (E12/5.1).
 *
 * @param {HTMLElement} root
 * @param {Record<string, string>} t
 * @param {string} message le message servi
 */
export function sayEngine(root, t, message) {
    sayLine(root, engineHtml(t, message), { unreached: true });
}
