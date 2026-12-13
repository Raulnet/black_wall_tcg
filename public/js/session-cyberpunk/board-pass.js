/*
 * PASSER LE TOUR ET LA FIN DU TOUR, LUS DANS CE QUE LE SERVEUR SERT — cyberpunk E9/5.12, la séquence B10 de
 * `cp-anim-kit.html`. Logique PURE, sans DOM.
 *
 * Trois lectures, et rien de décidé :
 *
 *   - `passOf()` : l'offre `pass_turn` servie à la demande `main_phase` posée AU SIÈGE QUI REGARDE, reconnue par son
 *     `kind` servi (jamais par sa position ni son libellé) ;
 *   - `passAskHtml()` : la boîte jaune de la Demande (`cp-ask`), le libellé servi de la demande, puis le bouton
 *     « Passer le tour » du kit — le libellé et l'identifiant servis de l'offre, sa touche `P` ; absente d'une page
 *     ouverte à un rang passé (une lecture, qui n'envoie rien) ;
 *   - `endTurnGestureOf()` : le geste de B10 que nomme le pas du rang — la réponse `pass_turn` (8.9, du joueur ou du
 *     CPU : la phase `end`), les déclencheurs de fin de tour (`end_of_turn_triggers`, les cartes de `pending`), les
 *     effets « this turn » qui finissent (`end_of_turn_effects`, les cartes de `revealed.expired`), le Lag perdu
 *     (`lose_lag`, les Units de `unlagged`) et les actions du tour remises (`reset_turn_actions`, la carte vendue de
 *     `flipped`, nommée par sa place quand elle est cachée). Ce qui change de mains vient du pas qui suit
 *     (`begin_turn`, 5.3) : l'écran ne nomme jamais le siège suivant.
 */

import { escape, say } from './board-html.js';

/** La demande de la phase principale et l'offre qui la clôt, dans le vocabulaire fermé du plugin (8.9). */
export const MAIN_PHASE = 'main_phase';
export const PASS = 'pass_turn';

/** Les pas imposés de la fin du tour que B10 anime, et ce que chacun nomme. */
const END_STEPS = {
    end_of_turn_triggers: { name: 'endTriggers', cards: (step) => list(step.pending).map((one) => one?.card) },
    end_of_turn_effects: { name: 'endEffects', cards: (step) => list(step.revealed?.expired)
        .flatMap((one) => [one?.card, ...list(one?.cards)]) },
    lose_lag: { name: 'loseLag', cards: (step) => list(step.unlagged) },
    reset_turn_actions: { name: 'resetTurn', cards: (step) => list(step.flipped) },
};

function list(value) {
    return Array.isArray(value) ? value : [];
}

const seatOf = (step) => (Number.isInteger(step.seat) ? step.seat : null);

/**
 * L'offre `pass_turn` posée au siège qui regarde, ou `null`.
 *
 * @param {object} model le modèle de `readBoard()`
 * @returns {{id: string, label: string|null, rule: string|null}|null}
 */
export function passOf(model) {
    const asked = model?.awaiting;
    if (!asked || model.result || asked.kind !== MAIN_PHASE || model.viewer === null || asked.seat !== model.viewer) {
        return null;
    }
    const offer = model.legalActions.find((one) => one.kind === PASS) ?? null;

    return offer ? { id: offer.id, label: offer.label, rule: offer.rule } : null;
}

/**
 * La boîte de la phase principale : le libellé servi de la demande et le bouton de l'offre `pass_turn`.
 *
 * @param {object} model
 * @param {{t: object, live?: boolean}} ctx `live` à `false` : une lecture, sans bouton
 */
export function passAskHtml(model, ctx) {
    const offer = ctx.live === false ? null : passOf(model);
    if (!offer) {
        return '';
    }

    return `<div class="cp-ask" data-k="ask" data-pass-ask><p class="cp-ask__q">`
        + `${escape(model.awaiting.label ?? model.awaiting.kind)}</p><div class="cp-ask__btns">`
        + `<button type="button" class="cp-ask__btn cp-ask__btn--primary" data-action="${escape(offer.id)}"`
        + ` data-pass>${escape(offer.label ?? offer.id)} <kbd>${say(ctx.t, 'ask.pass_key')}</kbd></button></div></div>`;
}

/**
 * Le geste de B10 que nomme un pas servi, ou `null`.
 *
 * @param {object|null} step `projection.step`
 * @returns {{name: string, seat: number|null, cards: string[], step: object}|null}
 */
export function endTurnGestureOf(step) {
    if (!step || typeof step !== 'object') {
        return null;
    }
    if (step.kind === 'answer' && step.request === MAIN_PHASE && step.actionId === PASS) {
        return { name: 'pass', seat: seatOf(step), cards: [], step };
    }
    const known = step.kind === 'imposed' ? END_STEPS[step.step] : undefined;
    if (!known) {
        return null;
    }
    const cards = [...new Set(known.cards(step).filter((id) => typeof id === 'string' && id !== ''))];

    return { name: known.name, seat: seatOf(step), cards, step };
}
