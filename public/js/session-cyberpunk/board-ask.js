/*
 * LA DEMANDE, DANS LE PANNEAU — cyberpunk E9/3.1 (`cp-board-kit.html`, `cp-side`). Logique PURE, sans DOM.
 *
 * Ce qu'attend la partie, en lecture : la demande ouverte servie aux deux sièges (`projection.awaiting`, ADR 0681) —
 * son libellé et sa règle —, ou rien à demander, ou la partie finie. Le siège interrogé est dans le libellé servi
 * (« … · à vous », « … · à l'adversaire ») : la boîte ne le redit pas (E9/5.22, ADR 0748).
 *
 * E9/5.1 lui donne ses premiers gestes, ceux de la mise en place (B1) : la question `first_or_second` posée au siège
 * qui regarde porte la boîte jaune de l'épreuve (`cp-ask`), un bouton par entrée de `legalActions` dans l'ordre
 * servi, son libellé celui que le serveur sert (`label`, jamais traduit ni recomposé) — le premier servi en bouton
 * principal, comme dans l'épreuve ; la question `mulligan` porte ses boutons dans sa fenêtre (`board-mulligan.js`), le panneau ne disant
 * que la question. Posée à l'autre siège, une demande de la mise en place se lit « En attente de l'adversaire · … »
 * (la barre `ca-wait` de l'épreuve), son nom celui que le serveur sert (`awaiting.label`).
 *
 * E9/5.3 (le roll in, B2) : la demande `roll_in` posée au siège qui regarde porte la même boîte jaune
 * (`board-roll-in.js`) — la consigne avant un choix, puis le bouton de l'offre du dé choisi (`picked`).
 *
 * E9/5.10 (le Steal, B8) : la demande `steal` posée au siège qui regarde porte la même boîte (`board-steal.js`), le
 * bouton étant l'offre du Gig choisi.
 *
 * E9/5.11 (la React Step) : la demande `react` posée au siège qui regarde porte la même boîte (`board-react.js`),
 * l'attaque servie et le bouton de l'offre qui la clôt ; posée à l'autre siège, la barre « En attente de
 * l'adversaire · … » du kit.
 *
 * E9/5.12 (B10) : la demande `main_phase` posée au siège qui regarde porte la même boîte (`board-pass.js`), le bouton
 * de l'offre `pass_turn` servie, absent d'une lecture. E9/5.25.1 (ADR 0828) : cette boîte ne porte plus que le
 * bouton « Terminer le tour » et sa touche Espace — ni le libellé servi de la demande au-dessus, ni « Attaquer » ; une
 * lecture à un rang passé garde le libellé, sans bouton.
 *
 * E9/5.21 (le tour de l'adversaire, ADR 0739) : pendant le tour servi de l'adversaire, sans demande au siège qui
 * regarde, la barre « L'adversaire joue » du kit (`board-pace.js`) ; absente d'une lecture et d'une partie finie.
 *
 * E9/5.23 (ADR 0790) : le pas de la mise en place dont les deux d20 sont égaux sert son libellé (`step.label` du pas
 * `roll_for_chooser`, « Égalité · on relance », E9/4.4) ; la Demande l'écrit tel quel en tête, tant que ce rang est
 * peint. Un pas qui ne sert pas de libellé (un d20 l'emporte : `null`) n'écrit rien.
 *
 * E9/5.26 (ADR 0828, ADR 0840, B15) : une demande d'effet ou de réaction posée au siège qui regarde, sur une page qui
 * joue, se répond dans la fenêtre des déclenchements (`board-trigger.js`) ; la boîte ne porte que son libellé servi,
 * sa règle et « Répondez dans la fenêtre », sans bouton.
 */

import { escape, offerText, say } from './board-html.js';
import { sideOf } from './board-read.js';
import { questionOf, waitOf } from './board-setup.js';
import { rollInAskHtml } from './board-roll-in.js';
import { stealAskHtml } from './board-steal.js';
import { reactAskHtml } from './board-react.js';
import { passAskHtml, passOf } from './board-pass.js';
import { opponentWaitHtml } from './board-pace.js';
import { triggerAskHtml, triggerOf } from './board-trigger.js';
import { effectWaitHtml, effectWaitOf } from './board-effect-wait.js';

/**
 * Les boutons d'une question : un par offre servie, `data-action` portant son identifiant tel quel, son libellé servi
 * suivi de son prix servi (E9/5.19) quand elle en a un.
 */
export function actionButtonsHtml(actions, cls, t = {}) {
    return actions.map((offer, i) => `<button type="button" class="${cls}${i === 0 ? ` ${cls}--primary` : ''}"`
        + ` data-action="${escape(offer.id)}">${escape(offerText(t, offer))}</button>`).join('');
}

function setupHtml(model, t) {
    const question = questionOf(model);
    if (question?.kind === 'first_or_second') {
        return `<div class="cp-ask" data-k="ask"><p class="cp-ask__q">${say(t, 'ask.first_or_second')}</p>`
            + `<div class="cp-ask__btns">${actionButtonsHtml(question.actions, 'cp-ask__btn', t)}</div></div>`;
    }
    const waiting = waitOf(model);
    if (waiting) {
        return `<div class="ca-wait" role="status" data-wait="${escape(waiting.kind)}"><span class="ca-wait__dot">`
            + `</span><span class="ca-wait__t">${say(t, 'ask.waiting', { label: waiting.label })}</span></div>`;
    }

    return '';
}

/** Le libellé servi du pas du rang quand c'est un lancer des d20 de la mise en place, ou `''`. */
export function stepLabelHtml(model) {
    const step = model?.step;
    if (step?.step !== 'roll_for_chooser' || typeof step.label !== 'string' || step.label === '') {
        return '';
    }

    return `<p class="cp-side__mono is-answer" data-step-label>${escape(step.label)}</p>`;
}

/**
 * Le contenu de la section de la demande.
 *
 * @param {object} model
 * @param {object} t
 * @param {string|null} picked l'offre du dé choisi au roll in ou au Steal (un identifiant servi), ou `null`
 * @param {object} cards le catalogue des cartes du gabarit (la question de la React Step est servie, E9/5.19)
 * @param {boolean} live `false` pour une page ouverte à un rang passé : une lecture, sans bouton « Passer le tour »
 */
export function askHtml(model, t, picked = null, cards = {}, live = true) {
    return stepLabelHtml(model) + openHtml(model, t, picked, cards, live);
}

function openHtml(model, t, picked, cards, live) {
    if (model.result) {
        const winner = Number.isInteger(model.result.winner) ? sideOf(model, model.result.winner) : null;

        return `<p class="cp-side__mono">${say(t, winner ? `turn.over_${winner}` : 'turn.over')}</p>`;
    }
    if (!model.awaiting) {
        return `<p class="cp-side__mono">${say(t, 'ask.none')}</p>${opponentWaitHtml(model, t, live)}`;
    }
    if (live !== false && passOf(model)) {
        return passAskHtml(model, { t, live });
    }
    // E9/5.26 (ADR 0828, 0840) : une demande d'effet ou de réaction se répond dans la fenêtre, la boîte le dit.
    if (live !== false && triggerOf(model)) {
        return triggerAskHtml(model, t);
    }
    // E9/5.40 : une demande d'effet posée à l'adversaire s'annonce, et la barre « En attente de l'adversaire » la suit.
    if (effectWaitOf(model, cards, live)) {
        return effectWaitHtml(model, { t, cards }, live);
    }
    const rule = model.awaiting.rule ? ` <span class="cp-ask__rule">${escape(model.awaiting.rule)}</span>` : '';

    return `<p class="cp-side__mono is-answer" data-ask-kind="${escape(model.awaiting.kind ?? '')}">`
        + `${escape(model.awaiting.label ?? model.awaiting.kind ?? '')}${rule}</p>${setupHtml(model, t)}`
        + rollInAskHtml(model, t, picked) + stealAskHtml(model, t, picked) + reactAskHtml(model, { t, cards })
        + passAskHtml(model, { t, live }) + opponentWaitHtml(model, t, live);
}
