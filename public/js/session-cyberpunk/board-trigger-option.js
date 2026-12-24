/*
 * CHOISIR UNE OPTION — cyberpunk E9/5.35 (règle 10.31, ligne 6.8 de `cp-board-actions-animations.md`, la séquence du
 * « choose one » de `cp-anim-scenes.js` sous la fenêtre B15 ; ADR 0828, ADR 0845). Un rendu de la fenêtre des
 * déclenchements (`board-trigger.js`, son interface en tête), déclaré sous `choose_option` dans `board-trigger-kinds.js`.
 * Logique PURE, sans DOM.
 *
 * Ce que le moteur sert (`effect/offer.rs`, 10.31) : la demande `choose_option`, son effet demandé (`awaiting.effect` : la
 * carte source et le texte servi de l'instruction, « Choose one effect ») et UNE offre `choose_option:o{i}` par option,
 * dans l'ordre imprimé — ou par type de carte (`choose_option:unit`). Le texte de chaque option est servi à côté,
 * `awaiting.options` (`[{option, text}]`, `CyberpunkOptionTexts`, E9/5.35) : l'anglais de l'option tel que le CardAst
 * le porte, ou le type imprimé.
 *
 * Ce que la fenêtre montre : la source sous sa forme générique (la carte, le texte servi de l'instruction), puis UNE
 * ENTRÉE PAR OFFRE, dans l'ordre servi — la carte source en vignette (sans identité ni focus), le texte servi de
 * l'option, et dessous le libellé servi de l'offre. Une source cachée n'a pas de vignette. Aucune entrée n'est sur
 * Entrée : aucune option ne s'oppose à rien (ADR 0845), le focus va à la première. L'écran ne compose aucun texte et
 * ne découpe pas la ligne imprimée : une offre dont l'option n'a pas de texte servi rend la main (`null`), et la forme
 * générique reste.
 */

import { offerText } from './board-html.js';

/** Chaque offre avec le texte servi de son option, ou `null` quand l'une n'en a pas. */
function optionsOf(question, model) {
    const served = Array.isArray(model.awaiting?.options) ? model.awaiting.options : [];
    const pairs = question.offers.map((offer) => {
        const found = offer.kind === 'choose_option' && offer.designates.length === 1
            ? served.find((one) => one?.option === offer.designates[0]) : null;

        return { offer, text: typeof found?.text === 'string' && found.text !== '' ? found.text : null };
    });

    return pairs.length > 0 && pairs.every((pair) => pair.text !== null) ? pairs : null;
}

export const chooseOption = {
    shows(question, ctx) {
        return optionsOf(question, ctx.model) === null ? null : ctx.generic.shows();
    },
    entries(question, ctx) {
        const pairs = optionsOf(question, ctx.model);
        if (pairs === null) {
            return null;
        }
        const source = question.effect;
        const card = source && !source.hidden && source.card ? { id: source.source, card: source.card } : null;

        return pairs.map(({ offer, text }) => ({ id: offer.id, title: text, sub: offerText(ctx.t, offer),
            ...(card ? { card } : { icon: 'play' }) }));
    },
};
