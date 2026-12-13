/*
 * ATTAQUER UN GIG : LE STEAL, LU DANS CE QUE LE SERVEUR SERT — cyberpunk E9/5.10, la séquence B8 de `cp-anim-kit.html`.
 * Logique PURE, sans DOM.
 *
 * Une attaque sur un Gig area est servie en CINQ pas (fiche E8/2.9), plus une réponse par Gig choisi :
 *
 *   1. la réponse `attack`, la cible `s{n}-gig` : `attackGestureOf()` (`board-attack.js`) la nomme comme une attaque
 *      sur une Unit, la cible étant la zone ;
 *   2. `open_react_step` puis 3. la réponse `end_react_step` (`next: steal`) : comme pour le Fight (la fiche 5.11) ;
 *   4. le pas imposé `open_steal_step` (9.20, 9.20.1) : `revealed` sert `power`, `steals` (le nombre de Gigs à voler)
 *      et `toChoose` ; la demande `steal` est posée au joueur qui attaque ; `stealOpenGestureOf()` le nomme ;
 *   5. une réponse `steal_gig:dé` par Gig choisi (11.5.1.4.2) : le pas sert `chosen` (le dé), l'état
 *      `state.attack.chosen` (les dés déjà choisis) ; aucun ne bouge — aucun geste ici ;
 *   6. le pas imposé `steal` (11.5.1.6) : `revealed.stolen` sert chaque dé déplacé, `{die, owner, value}`, et l'attaque
 *      finit dans le même pas ; `stealGestureOf()` le nomme. Le joueur qui vole est le siège du pas.
 *
 * Combien de Gigs, lesquels sont volables, à quelle valeur : tout est LU. L'écran ne compare aucune Power et ne
 * calcule aucun nombre de Gigs. `stealOf()` lit la demande `steal` posée au siège qui regarde et ses offres, une par
 * entrée de `legalActions`, dans l'ordre servi, avec le dé que chacune désigne (`designates`, `s1-d4`) ;
 * `stealAskHtml()` la boîte jaune, dont le bouton est l'offre du Gig choisi.
 */

import { escape, say } from './board-html.js';

/** La demande du Steal, dans le vocabulaire fermé du plugin (11.5.1.4). */
export const STEAL = 'steal';

const seatOf = (step) => (Number.isInteger(step.seat) ? step.seat : null);

const count = (value) => (Number.isInteger(value) ? value : null);

/**
 * L'ouverture du Steal Step que nomme un pas servi, ou `null` : la Power, le nombre de Gigs à voler et le nombre à
 * choisir, tels que servis.
 *
 * @param {object|null} step `projection.step`
 * @returns {{name: 'stealOpen', seat: number|null, power: number|null, steals: number|null,
 *     toChoose: number|null, step: object}|null}
 */
export function stealOpenGestureOf(step) {
    if (!step || typeof step !== 'object' || step.kind !== 'imposed' || step.step !== 'open_steal_step') {
        return null;
    }
    const revealed = step.revealed && typeof step.revealed === 'object' ? step.revealed : {};

    return { name: 'stealOpen', seat: seatOf(step), power: count(revealed.power), steals: count(revealed.steals),
        toChoose: count(revealed.toChoose), step };
}

/**
 * Le vol que nomme un pas servi, ou `null` : chaque dé déplacé, son propriétaire et sa valeur servis.
 *
 * @param {object|null} step
 * @returns {{name: 'steal', seat: number|null, stolen: {die: string, owner: number|null, value: number|null}[],
 *     step: object}|null}
 */
export function stealGestureOf(step) {
    if (!step || typeof step !== 'object' || step.kind !== 'imposed' || step.step !== 'steal') {
        return null;
    }
    const stolen = (Array.isArray(step.revealed?.stolen) ? step.revealed.stolen : [])
        .filter((one) => typeof one?.die === 'string' && one.die !== '')
        .map((one) => ({ die: one.die, owner: count(one.owner), value: count(one.value) }));

    return { name: 'steal', seat: seatOf(step), stolen, step };
}

/**
 * La demande `steal` posée au siège qui regarde, et ses offres, ou `null`.
 *
 * @param {object} model le modèle de `readBoard()`
 * @returns {{label: string|null, rule: string|null, offers: {id: string, label: string|null, die: string}[]}|null}
 */
export function stealOf(model) {
    const asked = model?.awaiting;
    if (!asked || model.result || asked.kind !== STEAL || model.viewer === null || asked.seat !== model.viewer) {
        return null;
    }
    const offers = model.legalActions.filter((offer) => offer.designates?.length === 1)
        .map((offer) => ({ id: offer.id, label: offer.label, die: offer.designates[0] }));

    return offers.length === 0 ? null : { label: asked.label ?? null, rule: asked.rule ?? null, offers };
}

/**
 * La boîte du Steal : le bouton de l'offre choisie (`picked`, un identifiant servi), ou la consigne avant un choix.
 *
 * @param {object} model
 * @param {object} t
 * @param {string|null} picked
 */
export function stealAskHtml(model, t, picked) {
    const question = stealOf(model);
    if (!question) {
        return '';
    }
    const offer = question.offers.find((one) => one.id === picked) ?? null;
    const rule = question.rule ? ` <span class="cp-ask__rule">${escape(question.rule)}</span>` : '';
    const body = offer === null
        ? `<p data-steal-hint>${say(t, 'ask.steal_pick')}${rule}</p>`
        : `<div class="cp-ask__btns"><button type="button" class="cp-ask__btn cp-ask__btn--primary"`
            + ` data-action="${escape(offer.id)}">${escape(offer.label ?? offer.id)}</button></div>`;

    return `<div class="cp-ask" data-k="ask" data-steal-ask><p class="cp-ask__q">${escape(question.label ?? '')}</p>`
        + `${body}</div>`;
}
