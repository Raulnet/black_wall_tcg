/*
 * LA REACT STEP, LUE DANS CE QUE LE SERVEUR SERT — cyberpunk E9/5.11, la fenêtre de réaction de `cp-anim-kit.html`
 * (B6 et B8 côté adverse, B7 côté joueur ; primitive 24). Logique PURE, sans DOM.
 *
 * La React Step est servie en deux pas (fiche E8/2.9), entre la déclaration et le Fight ou le Steal :
 *
 *   1. le pas imposé `open_react_step` (9.6, 9.7) : la demande `react` posée au défenseur, son siège celui du pas ;
 *      `reactGestureOf()` (`board-attack.js`, 5.9) le nomme ;
 *   2. la réponse du défenseur. Cette fiche n'en livre qu'une : `end_react_step` (9.12), « ne pas répondre » ;
 *      `reactEndGestureOf()` la nomme, et l'étape suivante servie (`next`, `fight` ou `steal`).
 *
 * Trois lectures, et rien de décidé :
 *
 *   - `reactOf()` : la demande `react` posée AU SIÈGE QUI REGARDE, l'attaque en cours que l'état sert
 *     (`state.attack`), l'offre qui clôt la React Step (son `kind` servi, `end_react_step`) et les autres réponses
 *     servies (`block`, `react_call_legend`, `react_play_program`, `react_activate` : palier C), DANS L'ORDRE SERVI.
 *     L'écran ne compose aucune offre : il en renvoie l'identifiant tel quel ;
 *   - `reactWaitOf()` : la même demande posée à L'AUTRE siège, la barre « En attente de l'adversaire · … » du kit,
 *     son nom celui que le serveur sert (`awaiting.label`) ;
 *   - la question de la boîte (« X attaque Y. Réagir ? ») est celle que le serveur sert (`awaiting.question`, E9/5.19),
 *     imprimée telle quelle : le gabarit ne la compose plus des noms de l'attaque ; non servie, la boîte n'en a pas ;
 *   - `respondersOf()` : ce que les autres réponses désignent, que le kit encadre (« Ce qui peut répondre est
 *     encadré ») ; leur geste n'est pas dessiné ici, leur entrée est au menu de ce qu'elles désignent (5.4).
 */

import { escape, offerText, say } from './board-html.js';

/** La demande de la React Step, dans le vocabulaire fermé du plugin (9.7). */
export const REACT = 'react';

/** L'offre qui clôt la React Step sans réponse (9.12), par son `kind` servi. */
export const END_REACT = 'end_react_step';

const seatOf = (step) => (Number.isInteger(step.seat) ? step.seat : null);

/**
 * La demande `react` posée au siège qui regarde, l'attaque servie et les offres servies, ou `null`.
 *
 * @param {object} model le modèle de `readBoard()`
 * @returns {{label: string|null, rule: string|null, attack: {attacker: string, target: string|null}|null,
 *     question: string|null, end: {id: string, label: string|null}|null, others: object[]}|null}
 */
export function reactOf(model) {
    const asked = model?.awaiting;
    if (!asked || model.result || asked.kind !== REACT || model.viewer === null || asked.seat !== model.viewer) {
        return null;
    }
    const end = model.legalActions.find((offer) => offer.kind === END_REACT) ?? null;

    return { label: asked.label ?? null, rule: asked.rule ?? null, attack: model.attack ?? null,
        question: typeof asked.question === 'string' ? asked.question : null,
        end: end ? { id: end.id, label: end.label, cost: end.cost ?? null } : null,
        others: model.legalActions.filter((offer) => offer.kind !== END_REACT) };
}

/**
 * La demande `react` posée à l'autre siège : la barre d'attente, ou `null`.
 *
 * @param {object} model
 * @returns {{label: string}|null}
 */
export function reactWaitOf(model) {
    const asked = model?.awaiting;
    if (!asked || model.result || asked.kind !== REACT || model.viewer === null || !Number.isInteger(asked.seat)
        || asked.seat === model.viewer) {
        return null;
    }

    return { label: asked.label ?? asked.kind };
}

/**
 * Ce que les autres réponses servies désignent (les cartes qui peuvent répondre), sans doublon, dans l'ordre servi.
 *
 * @param {object} model
 * @returns {string[]}
 */
export function respondersOf(model) {
    const question = reactOf(model);

    return question ? [...new Set(question.others.flatMap((offer) => offer.designates))] : [];
}

/**
 * La réponse `end_react_step` que nomme un pas servi, ou `null` : qui a clos, et l'étape suivante servie.
 *
 * @param {object|null} step `projection.step`
 * @returns {{name: 'reactEnd', seat: number|null, next: string|null, step: object}|null}
 */
export function reactEndGestureOf(step) {
    if (!step || typeof step !== 'object' || step.kind !== 'answer' || step.request !== REACT
        || step.actionId !== END_REACT) {
        return null;
    }

    return { name: 'reactEnd', seat: seatOf(step), next: typeof step.next === 'string' ? step.next : null, step };
}

/** La barre d'attente du kit (`ca-wait`, primitive 24) ; `html` est déjà échappé (le texte du gabarit, par `say()`). */
export function waitBarHtml(kind, html) {
    return `<div class="ca-wait" role="status" data-wait="${escape(kind)}"><span class="ca-wait__dot"></span>`
        + `<span class="ca-wait__t">${html}</span></div>`;
}

/**
 * La boîte de la React Step posée au siège qui regarde (B7) — la question servie, la consigne quand une autre réponse
 * est servie, le bouton de l'offre qui la clôt, son libellé servi —, ou la barre d'attente quand elle est posée à
 * l'autre siège (B6, B8).
 *
 * @param {object} model
 * @param {{t: object, cards: object}} ctx
 */
export function reactAskHtml(model, ctx) {
    const waiting = reactWaitOf(model);
    if (waiting) {
        return waitBarHtml(REACT, say(ctx.t, 'ask.waiting', { label: waiting.label }));
    }
    const question = reactOf(model);
    if (!question) {
        return '';
    }
    const rule = question.rule ? ` <span class="cp-ask__rule">${escape(question.rule)}</span>` : '';
    const hint = question.others.length > 0 ? `<p data-react-hint>${say(ctx.t, 'ask.react_hint')}${rule}</p>` : '';
    const button = question.end === null ? ''
        : `<div class="cp-ask__btns"><button type="button" class="cp-ask__btn cp-ask__btn--primary"`
            + ` data-action="${escape(question.end.id)}">${escape(offerText(ctx.t, question.end))}`
            + ` <kbd>${say(ctx.t, 'ask.react_key')}</kbd></button></div>`;

    return `<div class="cp-ask" data-k="ask" data-react-ask><p class="cp-ask__q">${escape(question.question ?? '')}`
        + `</p>${hint}${button}</div>`;
}
