/*
 * LA FIN DE PARTIE, LUE DANS CE QUE LE SERVEUR SERT — cyberpunk E9/5.14, la séquence B14 de `cp-anim-kit.html`. Logique
 * PURE, sans DOM.
 *
 * Rien n'est décidé ici : le vainqueur et la cause sont ceux de `state.result` (`{winner, cause}`, la fin que le moteur a
 * écrite), jamais un compte de Gigs fait à l'écran.
 *
 *   - `endOf()` : la fin servie, lue du côté du siège qui regarde — une victoire (le vainqueur est en bas), une défaite
 *     (il est en haut), une égalité (`winner: null`, 1.13.1) ou, sans siège qui regarde, une fin sans « vous » ;
 *   - `endHtml()` : l'écran de fin de l'épreuve, la bannière qui RESTE (`ca-banner`, primitive 14 avec `stay`) : son
 *     titre (« Victoire », « Défaite », la classe `ca-banner--loss` de l'épreuve) et sa cause, un texte du gabarit par
 *     cause servie et par côté ; une cause que le gabarit ne nomme pas s'écrit telle que le serveur la sert ; sous elle,
 *     la règle de la fin telle que servie (`result.rule`, `1.10`, E9/5.19), rien quand elle ne l'est pas. Elle se
 *     ferme au clic (`data-end-close`, son invite `end.close` en `title`) ou à Échap, et laisse voir le plateau figé
 *     (E9/5.22, ADR 0785) : le panneau garde le résultat écrit (`turn.over_*`) ;
 *   - `endGestureOf()` : le geste de B14 que nomme le pas qui a ÉCRIT la fin (`step.ended`, E8/4.6), avec le contrôle
 *     des sept Gigs quand c'est lui qui l'a écrite (`check_seven_gigs`, 2.2 · 7.1). Une partie ouverte déjà finie sert un
 *     autre pas (ou `origin`) : aucun geste ne se rejoue, l'écran de fin est peint d'emblée.
 */

import { escape, say } from './board-html.js';
import { sideOf } from './board-read.js';

/**
 * La fin servie, du côté du siège qui regarde, ou `null` tant que la partie continue.
 *
 * @param {object} model le modèle de `readBoard()`
 * @returns {{outcome: 'win'|'loss'|'tie'|'over', side: 'p1'|'p2'|null, winner: number|null, cause: string,
 *     rule: string|null}|null}
 */
export function endOf(model) {
    const result = model?.result;
    if (!result || typeof result !== 'object') {
        return null;
    }
    const winner = Number.isInteger(result.winner) ? result.winner : null;
    const side = winner === null ? null : sideOf(model, winner);
    const cause = typeof result.cause === 'string' ? result.cause : '';
    const rule = typeof result.rule === 'string' && result.rule !== '' ? result.rule : null;
    let outcome = 'over';
    if (winner === null) {
        outcome = 'tie';
    } else if (model.viewer !== null) {
        outcome = side === 'p1' ? 'win' : 'loss';
    }

    return { outcome, side, winner, cause, rule };
}

/** La cause servie, dite par le gabarit pour ce côté, ou telle que le serveur l'écrit. */
function causeHtml(end, t) {
    const keyed = end.outcome === 'win' || end.outcome === 'loss' ? `end.cause.${end.cause}_${end.side}` : null;
    const key = [keyed, `end.cause.${end.cause}`].find((one) => one !== null && typeof t?.[one] === 'string');

    return key ? say(t, key) : escape(end.cause);
}

/**
 * L'écran de fin : la bannière qui reste, ou rien tant que la partie continue.
 *
 * @param {object} model
 * @param {object} t
 */
export function endHtml(model, t) {
    const end = endOf(model);
    if (!end) {
        return '';
    }
    const loss = end.outcome === 'loss' ? ' ca-banner--loss' : '';

    return `<div class="ca-banner cp-end${loss}" role="status" data-end="${end.outcome}"`
        + ` data-cause="${escape(end.cause)}" data-winner="${end.winner ?? ''}" data-end-close`
        + ` title="${say(t, 'end.close')}">`
        + `<b>${say(t, `end.title_${end.outcome}`)}</b><span>${causeHtml(end, t)}</span>`
        + `${end.rule === null ? '' : `<small class="cp-end__rule" data-end-rule>${escape(end.rule)}</small>`}</div>`;
}

/**
 * Le geste de B14 que nomme un pas servi, ou `null` : seulement le pas qui a écrit la fin (`ended`).
 *
 * @param {object|null} step `projection.step`
 * @returns {{name: 'end', seat: number|null, count: boolean, step: object}|null}
 */
export function endGestureOf(step) {
    if (!step || typeof step !== 'object' || !step.ended || typeof step.ended !== 'object') {
        return null;
    }

    return {
        name: 'end',
        seat: Number.isInteger(step.seat) ? step.seat : null,
        count: step.kind === 'imposed' && step.step === 'check_seven_gigs',
        step,
    };
}
