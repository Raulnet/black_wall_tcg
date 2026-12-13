/*
 * LA FENÊTRE DU MULLIGAN — cyberpunk E9/5.1, la fenêtre `mull` de `cp-board-kit.html` (B1 1.12 · 6.2, §6 ter du guide
 * des animations). Logique PURE, sans DOM.
 *
 * Elle n'existe que pendant la question `mulligan` posée AU SIÈGE QUI REGARDE (`questionOf()`) : sa main de départ en
 * grand — les cartes de `projection.state.seats[viewer].zones.hand`, dans l'ordre servi —, et un bouton par
 * entrée de `legalActions`, dans l'ordre servi (`keep_hand`, `use_mulligan`), son libellé servi, le premier en bouton
 * principal.
 * La règle citée est celle que la demande sert (`awaiting.rule`). Rien n'est compté ni décidé : « un seul mulligan »
 * est le texte de l'épreuve, la règle le dit, le serveur le juge.
 */

import { escape, say } from './board-html.js';
import { cardHtml } from './board-card.js';
import { seatAt } from './board-read.js';
import { questionOf } from './board-setup.js';
import { actionButtonsHtml } from './board-ask.js';

/**
 * Le contenu de `.cp-modal[data-modal="mull"]`, ou `''` hors de la question.
 *
 * @param {object} model
 * @param {{cards: object, t: object}} ctx
 */
export function mulliganHtml(model, ctx) {
    const question = questionOf(model);
    if (question?.kind !== 'mulligan') {
        return '';
    }
    const hand = seatAt(model, 'p1')?.zones.hand ?? [];
    const cards = hand.map((card) => cardHtml(card, ctx, { large: true })).join('');
    const rule = question.rule ? ` <span class="cp-modal__rule">${escape(question.rule)}</span>` : '';
    const buttons = actionButtonsHtml(question.actions, 'cp-btn');

    return `<div class="cp-modal__box cp-modal__box--mull cp-mull" role="dialog" aria-modal="true"`
        + ` aria-labelledby="cp-mull-title" data-k="mull"><h2 id="cp-mull-title">${say(ctx.t, 'mull.title')}</h2>`
        + `<p class="cp-modal__sub">${say(ctx.t, 'mull.sub')}${rule}</p>`
        + `<div class="cp-grid" data-k="mull-grid">${cards}</div>`
        + `<div class="cp-modal__foot"><span class="cp-modal__rule">${say(ctx.t, 'mull.note')}</span>`
        + `${buttons}</div></div>`;
}
