/*
 * LA BARRE DU TOUR — cyberpunk E9/3.1 (`cp-board-kit.html`, `cp-turnbar`). Logique PURE, sans DOM.
 *
 * Le numéro du tour servi (`projection.turn` ; le tour 0, celui que le moteur sert pendant la mise en place, se lit
 * « mise en place »), le siège actif servi
 * (`projection.activeSeat` : « Vous jouez » s'il est celui qui regarde), les trois phases de l'épreuve dont s'allume
 * celle que la projection sert (`projection.phase`), puis l'état : la demande ouverte, son libellé tel que le moteur le
 * sert (`awaiting.label`) ; l'overtime servi (`state.overtime`), un état ALLUMÉ (`is-lit`) qui reste jusqu'à la fin
 * de la partie, la forme tranchée par Raulnet en E9/5.15 (`board-overtime.js`) ; une partie finie (`state.result`).
 */

import { escape, say } from './board-html.js';
import { PHASES, sideOf } from './board-read.js';
import { inOvertime } from './board-overtime.js';

function stateHtml(model, t) {
    const parts = [];
    if (model.result) {
        const winner = Number.isInteger(model.result.winner) ? sideOf(model, model.result.winner) : null;
        parts.push(say(t, winner ? `turn.over_${winner}` : 'turn.over'));
    } else if (model.awaiting) {
        parts.push(escape(model.awaiting.label ?? model.awaiting.kind ?? ''));
    }
    const states = parts.map((part) => `<span class="cp-turnbar__state">${part}</span>`);
    if (inOvertime(model)) {
        states.push(`<span class="cp-turnbar__state cp-turnbar__overtime is-lit" data-overtime>`
            + `${say(t, 'turn.overtime')}</span>`);
    }

    return states.join('');
}

/** Le contenu de `.cp-turnbar`. */
export function turnbarHtml(model, t) {
    const n = model.turn === null || model.turn === 0 ? `<span class="cp-turnbar__n">${say(t, 'turn.setup')}</span>`
        : `<span class="cp-turnbar__n">${say(t, 'turn.number', { n: model.turn })}</span>`;
    const side = model.activeSeat === null ? null : sideOf(model, model.activeSeat);
    const who = side === null ? ''
        : `<span class="cp-turnbar__who" data-seat="${side}">${say(t, `turn.who_${side}`)}</span>`;
    const phases = PHASES.map((phase) => `<span class="cp-phase${phase === model.phase ? ' is-lit' : ''}"`
        + ` data-phase="${phase}">${say(t, `phase.${phase}`)}</span>`).join('');

    return `${n}${who}<span class="cp-phases" data-k="phases">${phases}</span>${stateHtml(model, t)}`;
}
