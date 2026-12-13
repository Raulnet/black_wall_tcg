/*
 * L'ENVOI D'UNE RÉPONSE — cyberpunk E9/5.1. `POST /api/sessions/{id}/action`, sous sa seule forme `{seq, actionId}`
 * (`.agent/routing.md`) : le siège se déduit du compte, `seq` est le rang que la page a peint, `actionId` un
 * identifiant de `legalActions` recopié tel quel. Rien d'autre n'est envoyé, rien n'est composé.
 *
 * La réponse se lit en deux issues : acceptée, ou refusée — et un refus garde son message TEL QUE LE SERVEUR L'A ÉCRIT
 * (`error.message` : `409 STALE_SEQUENCE`, `422` d'une règle avec son numéro, `403 NOT_A_PLAYER`…), que la page
 * affiche sans le traduire ni le résumer. `fetchImpl` est injecté pour que la logique s'éprouve sans navigateur.
 *
 * E9/5.13 (le refus, B9) : `refusalHtml()` écrit ce que la page affiche d'un refus — le message servi, échappé, puis
 * le numéro de règle servi s'il y en a un, dans le `pf-rule` de l'épreuve. Rien n'est ajouté ni retiré : un `409` ou un
 * `403` ne portent pas de règle, ils n'en affichent pas. Une erreur RÉSEAU (le `fetch` qui lève) n'est pas une réponse
 * et n'est pas lue ici : `sendAction()` la laisse remonter.
 */

import { escape } from './board-html.js';

/**
 * Le corps exact de la requête.
 *
 * @param {number} seq
 * @param {string} actionId
 */
export function actionBody(seq, actionId) {
    return JSON.stringify({ seq, actionId });
}

/**
 * La lecture d'une réponse de `/action` : `{ok: true}` ou `{ok: false, message, code, rule}`.
 *
 * @param {number} status
 * @param {object|null} body
 */
export function readAnswer(status, body) {
    if (status >= 200 && status < 300 && body?.success !== false) {
        return { ok: true };
    }
    const error = body?.error ?? {};

    return {
        ok: false,
        message: typeof error.message === 'string' && error.message !== '' ? error.message : `HTTP ${status}`,
        code: error.code ?? null,
        rule: error.rule ?? null,
    };
}

/**
 * Envoie une réponse et rend sa lecture.
 *
 * @param {string} url l'adresse de `/action` que le gabarit sert
 * @param {number} seq
 * @param {string} actionId
 * @param {typeof fetch} fetchImpl
 */
export async function sendAction(url, seq, actionId, fetchImpl = fetch) {
    const response = await fetchImpl(url, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: actionBody(seq, actionId),
    });
    let body = null;
    try {
        body = await response.json();
    } catch {
        body = null;
    }

    return readAnswer(response.status, body);
}

/**
 * Le refus tel que la page l'affiche, en HTML : le message servi, puis sa règle servie (`<span class="pf-rule">`).
 *
 * @param {{message: string, rule: string|null}} answer une lecture refusée de `readAnswer()`
 */
export function refusalHtml(answer) {
    const rule = typeof answer.rule === 'string' && answer.rule !== ''
        ? ` <span class="pf-rule">${escape(answer.rule)}</span>` : '';

    return escape(answer.message) + rule;
}
