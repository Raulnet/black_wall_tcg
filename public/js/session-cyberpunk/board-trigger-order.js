/*
 * ORDONNER LES EFFETS DÉCLENCHÉS ENSEMBLE — cyberpunk E9/5.27 (règle 10.12, ligne 6.12 de
 * `cp-board-actions-animations.md`, séquence B15 de `cp-anim-kit.html` ; ADR 0825, ADR 0828, ADR 0845). Un rendu de la
 * fenêtre des déclenchements (`board-trigger.js`, son interface en tête), déclaré sous `order_effects` dans
 * `board-trigger-kinds.js`. Logique PURE, sans DOM.
 *
 * Ce que le moteur sert (`EffectStep::AskEffectOrder`, 10.12) : quand rien ne se résout et que le siège a deux effets
 * en attente ou plus, la demande `order_effects` lui est posée, sans effet demandé (`awaiting.effect` est `null`), et
 * UNE offre `resolve_effect:e{id}` par effet en attente, chacune désignant l'effet de la file (`effects.queue`) qu'elle
 * fait résoudre d'abord. La réponse fait de cet effet l'effet en cours (`effects.resolving`) ; les autres restent dans
 * la file, et la demande revient tant que le siège en a deux ou plus quand rien ne se résout.
 *
 * Ce que la fenêtre montre : sous le titre servi, le nombre d'effets qui attendent ensemble ; puis UNE ENTRÉE PAR OFFRE,
 * dans l'ordre servi — la carte source en vignette (sans identité ni focus), son nom imprimé, et le texte servi de la
 * ligne de l'effet (`effects.queue[].text`). Une source que le siège ne voit pas est nommée par sa place servie, sans
 * vignette ni texte. L'écran n'ordonne rien : il ne retient aucun ordre, chaque clic envoie une offre servie.
 *
 * Un effet que l'offre désigne et que la file ne sert pas — ou une offre d'un autre genre — rend la main : `null`, et la
 * forme générique reste.
 */

import { escape, plain } from './board-html.js';
import { effectOf } from './board-queue.js';

/** L'effet de la file qu'une offre `resolve_effect` désigne (`e{id}`), lu pour l'écran, ou `null`. */
function queuedOf(model, offer, cards) {
    const match = offer.kind === 'resolve_effect' && offer.designates.length === 1
        ? /^e(\d+)$/.exec(offer.designates[0]) : null;
    const found = match ? (model.effects?.queue ?? []).find((one) => one?.effect === Number(match[1])) : null;

    return found ? effectOf(model, found, cards) : null;
}

/** Chaque offre avec l'effet qu'elle désigne, ou `null` quand une offre n'en désigne aucun de la file. */
function orderedOf(question, ctx) {
    const pairs = question.offers.map((offer) => ({ offer, one: queuedOf(ctx.model, offer, ctx.cards) }));

    return pairs.length > 0 && pairs.every((pair) => pair.one !== null) ? pairs : null;
}

/** L'entrée d'un effet : sa carte en vignette, son nom imprimé, le texte servi de sa ligne ; caché, sa place. */
function entryOf(pair, ctx) {
    const { offer, one } = pair;
    if (one.hidden) {
        return { id: offer.id, title: plain(ctx.t, 'queue.hidden', { place: one.source }), icon: 'activate' };
    }

    return { id: offer.id, title: one.name, sub: one.text ?? '', card: { id: one.source, card: one.card } };
}

export const orderEffects = {
    shows(question, ctx) {
        const pairs = orderedOf(question, ctx);
        if (pairs === null) {
            return null;
        }

        return `<p class="cp-modal__sub" data-order-count>${escape(plain(ctx.t, 'order.count',
            { n: pairs.length }))}</p>`;
    },
    entries(question, ctx) {
        const pairs = orderedOf(question, ctx);

        return pairs === null ? null : pairs.map((pair) => entryOf(pair, ctx));
    },
};
