/*
 * LE DÉBUT DU TOUR ET LE ROLL IN, LUS DANS CE QUE LE SERVEUR SERT — cyberpunk E9/5.3, la séquence B2 de
 * `cp-anim-kit.html`. Logique PURE, sans DOM.
 *
 * Trois lectures, et rien de décidé :
 *
 *   - `turnGestureOf()` : le geste de B2 que nomme le pas du rang (`projection.step`) — le début d'un tour
 *     (`begin_turn`, 2.1 : la seule bannière d'un tour ordinaire), le contrôle de victoire (`check_seven_gigs`, 2.2),
 *     la Ready Step (`ready`, 2.5, les cartes que le pas nomme dans `readied`), la pioche (`draw`, 2.7, `drawn`), et la
 *     réponse à la demande `roll_in` (2.8 → 2.10) — le dé lancé et sa valeur, ceux que le pas sert dans `rolled`,
 *     jamais tirés à l'écran —, qu'elle vienne du joueur ou du CPU. Un pas qu'il ne connaît pas ne nomme rien ;
 *   - `rollInOf()` : la demande `roll_in` posée AU SIÈGE QUI REGARDE et ses offres, une par entrée de `legalActions`,
 *     DANS L'ORDRE SERVI, avec le libellé servi et le dé que chacune désigne (`designates`, `s0-d10`). L'écran entoure
 *     ces dés et renverra l'identifiant tel quel à `POST /action` (`{seq, actionId}`) ;
 *   - `rollInAskHtml()` : la boîte jaune de l'épreuve (`cp-ask`), dont le bouton est l'offre du dé choisi — son
 *     libellé servi, son identifiant servi. Avant un choix, la boîte dit où choisir.
 */

import { escape, say } from './board-html.js';

/** Les pas imposés du début du tour que B2 anime, dans le vocabulaire fermé du plugin. */
const TURN_STEPS = { begin_turn: 'turn', check_seven_gigs: 'count', ready: 'ready', draw: 'draw' };

/** La demande du roll in, dans le vocabulaire fermé du plugin (8.6.5). */
export const ROLL_IN = 'roll_in';

/**
 * Le geste de B2 que nomme un pas servi, ou `null`.
 *
 * @param {object|null} step `projection.step`
 * @returns {{name: string, seat: number|null, step: object}|null}
 */
export function turnGestureOf(step) {
    if (!step || typeof step !== 'object') {
        return null;
    }
    const seat = Number.isInteger(step.seat) ? step.seat : null;
    if (step.kind === 'imposed' && TURN_STEPS[step.step]) {
        return { name: TURN_STEPS[step.step], seat, step };
    }
    if (step.kind === 'answer' && step.request === ROLL_IN && rolledOf(step) !== null) {
        return { name: 'rollIn', seat, step };
    }

    return null;
}

/**
 * Le dé lancé par un roll in et la valeur que le serveur lui a donnée (`step.rolled`), ou `null`.
 *
 * @param {object|null} step
 * @returns {{die: string, value: number}|null}
 */
export function rolledOf(step) {
    const rolled = step?.rolled;
    if (typeof rolled?.die !== 'string' || rolled.die === '' || !Number.isInteger(rolled.value)) {
        return null;
    }

    return { die: rolled.die, value: rolled.value };
}

/** Les cartes qu'un pas nomme pour un siège (`drawn` : `[{seat, cards}]`). */
export function drawnOf(step, seat) {
    const entry = (Array.isArray(step?.drawn) ? step.drawn : []).find((one) => one?.seat === seat);

    return Array.isArray(entry?.cards) ? entry.cards.filter((id) => typeof id === 'string') : [];
}

/** Les cartes que la Ready Step a redressées (`readied`), nommées comme la projection les nomme. */
export function readiedOf(step) {
    return Array.isArray(step?.readied) ? step.readied.filter((id) => typeof id === 'string') : [];
}

/**
 * La demande `roll_in` posée au siège qui regarde, et ses offres, ou `null`.
 *
 * @param {object} model le modèle de `readBoard()`
 * @returns {{label: string|null, rule: string|null, offers: {id: string, label: string|null, die: string}[]}|null}
 */
export function rollInOf(model) {
    const asked = model?.awaiting;
    if (!asked || model.result || asked.kind !== ROLL_IN || model.viewer === null || asked.seat !== model.viewer) {
        return null;
    }
    const offers = model.legalActions.filter((offer) => offer.designates?.length === 1)
        .map((offer) => ({ id: offer.id, label: offer.label, die: offer.designates[0] }));

    return offers.length === 0 ? null : { label: asked.label ?? null, rule: asked.rule ?? null, offers };
}

/**
 * La boîte du roll in : le bouton de l'offre choisie (`picked`, un identifiant servi), ou la consigne avant un choix.
 *
 * @param {object} model
 * @param {object} t
 * @param {string|null} picked
 */
export function rollInAskHtml(model, t, picked) {
    const question = rollInOf(model);
    if (!question) {
        return '';
    }
    const offer = question.offers.find((one) => one.id === picked) ?? null;
    const rule = question.rule ? ` <span class="cp-ask__rule">${escape(question.rule)}</span>` : '';
    const body = offer === null
        ? `<p data-roll-hint>${say(t, 'ask.roll_in_pick')}${rule}</p>`
        : `<div class="cp-ask__btns"><button type="button" class="cp-ask__btn cp-ask__btn--primary"`
            + ` data-action="${escape(offer.id)}">${escape(offer.label ?? offer.id)}</button></div>`;

    return `<div class="cp-ask" data-k="ask" data-roll-in><p class="cp-ask__q">${escape(question.label ?? '')}</p>`
        + `${body}</div>`;
}
