/*
 * LA DEMANDE, DANS LE PANNEAU — cyberpunk E9/3.1 (`cp-board-kit.html`, `cp-side`). Logique PURE, sans DOM.
 *
 * Ce qu'attend la partie, en lecture : la demande ouverte servie aux deux sièges (`projection.awaiting`, ADR 0681) —
 * son libellé, sa règle, le siège interrogé —, ou rien à demander, ou la partie finie. Cette tâche n'envoie rien : le
 * panneau ne porte ni bouton ni geste (les gestes de l'épreuve, « Vos gestes », viennent avec leurs envois).
 */

import { escape, say } from './board-html.js';
import { sideOf } from './board-read.js';

/** Le contenu de la section de la demande. */
export function askHtml(model, t) {
    if (model.result) {
        const winner = Number.isInteger(model.result.winner) ? sideOf(model, model.result.winner) : null;

        return `<p class="cp-side__mono">${say(t, winner ? `turn.over_${winner}` : 'turn.over')}</p>`;
    }
    if (!model.awaiting) {
        return `<p class="cp-side__mono">${say(t, 'ask.none')}</p>`;
    }
    const side = Number.isInteger(model.awaiting.seat) ? sideOf(model, model.awaiting.seat) : null;
    const who = side ? say(t, `ask.who_${side}`) : '';
    const rule = model.awaiting.rule ? ` <span class="cp-ask__rule">${escape(model.awaiting.rule)}</span>` : '';

    return `<p class="cp-side__mono is-answer" data-ask-kind="${escape(model.awaiting.kind ?? '')}">`
        + `${escape(model.awaiting.label ?? model.awaiting.kind ?? '')}${rule}</p><p>${who}</p>`;
}
