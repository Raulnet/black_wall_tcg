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
 * `403` ne portent pas de règle, ils n'en affichent pas.
 *
 * E9/5.20 (l'envoi qui n'aboutit pas) : une erreur RÉSEAU — le `fetch` qui lève, réseau coupé ou requête avortée —
 * n'est pas une réponse : `sendAction()` la rend comme une troisième issue, `{ok: false, unreached: true}`, sans
 * message ni règle (le serveur n'a rien écrit), pour que la page la dise par son propre texte et rende la main. Elle
 * ne la rejoue pas.
 *
 * E12/5.1 (le moteur qui ne sert pas) : un `502` ou un `503` portant `ENGINE_FAILED` ou `ENGINE_UNAVAILABLE` n'est pas
 * un refus non plus — aucune règle n'a refusé, et un rang a pu être écrit avant que sa lecture échoue. `engineDown()` le
 * reconnaît, `readAnswer()` le marque `engine: true` : la page le dit comme une panne, avec « Reprendre ».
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
 * Le serveur a-t-il répondu que le moteur du jeu ne sert pas la demande (`.agent/routing.md`) ?
 *
 * @param {number} status
 * @param {object|null} body
 */
export function engineDown(status, body) {
    return (status === 502 || status === 503) && /^ENGINE_/.test(body?.error?.code ?? '');
}

/**
 * La lecture d'une réponse de `/action` : `{ok: true}` ou `{ok: false, message, code, rule}`, plus `engine: true` quand
 * le moteur n'a pas servi. L'envoi qui n'a reçu aucune réponse ne passe pas par ici (`UNREACHED`).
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
        ...(engineDown(status, body) ? { engine: true } : {}),
    };
}

/** L'issue d'un envoi qui n'a reçu aucune réponse : rien de servi, donc ni message, ni code, ni règle. */
export const UNREACHED = Object.freeze({ ok: false, unreached: true, message: null, code: null, rule: null });

/**
 * Envoie une réponse et rend sa lecture ; une requête qui n'aboutit pas rend `UNREACHED`.
 *
 * @param {string} url l'adresse de `/action` que le gabarit sert
 * @param {number} seq
 * @param {string} actionId
 * @param {typeof fetch} fetchImpl
 */
export async function sendAction(url, seq, actionId, fetchImpl = fetch) {
    let response;
    try {
        response = await fetchImpl(url, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            body: actionBody(seq, actionId),
        });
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
 * Le refus tel que la page l'affiche, en HTML : le message servi, puis sa règle servie (`<span class="pf-rule">`).
 *
 * @param {{message: string, rule: string|null}} answer une lecture refusée de `readAnswer()`
 */
export function refusalHtml(answer) {
    const rule = typeof answer.rule === 'string' && answer.rule !== ''
        ? ` <span class="pf-rule">${escape(answer.rule)}</span>` : '';

    return escape(answer.message) + rule;
}
