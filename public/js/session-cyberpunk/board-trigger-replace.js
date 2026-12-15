/*
 * LES REMPLACEMENTS DANS LA FENÊTRE — cyberpunk E9/5.39 (règles 10.24 à 10.29 ; ligne 6.13 de
 * `cp-board-actions-animations.md` : « la carte et son texte, appliquer ou non ; une entrée par remplacement » ;
 * ADR 0828, ADR 0840, ADR 0845, ADR 0856). Deux rendus de la fenêtre des déclenchements (`board-trigger.js`, son
 * interface en tête), déclarés dans `board-trigger-kinds.js`. Logique PURE, sans DOM.
 *
 * - `order_replacements` (10.28.1, 10.28.2) : posée au joueur affecté quand une action rencontre plusieurs
 *   remplacements de même sorte, sans effet demandé, une offre `apply_replacement:r{i}` par remplacement, `r{i}` le
 *   i-ème de `effects.replaced`. La fenêtre montre l'action remplacée, puis UNE ENTRÉE PAR OFFRE dans l'ordre servi :
 *   la pièce qui remplace en vignette, son nom imprimé et le texte servi de sa ligne. Une offre dont le remplacement
 *   n'est pas servi rend la main : la forme générique reste.
 * - `optional_effect` d'un remplacement facultatif (10.26, « you may … instead ») : la forme de l'effet facultatif
 *   (5.31) reste entière ; ce rendu y ajoute, sous la source, l'action que le remplacement remplacerait. L'effet en
 *   cours n'est pas un remplacement marqué : il rend la main (`null`) à `optionalEffect`.
 */

import { escape, plain } from './board-html.js';
import { optionalEffect } from './board-trigger-optional.js';
import { replacedOf, replacedText, replacementOf, replacerName } from './board-replace.js';

/** L'action remplacée, sous le titre : `''` quand le gabarit ne la nomme pas. */
function actionHtml(model, mark, ctx) {
    const text = replacedText(model, mark, ctx);

    return text === '' ? '' : `<p class="cp-modal__sub" data-replace-action>${escape(text)}</p>`;
}

/** Chaque offre avec le remplacement qu'elle désigne (`r{i}`), ou `null` quand l'une n'en désigne aucun de servi. */
function pairsOf(question, model) {
    const marks = replacedOf(model);
    const pairs = question.offers.map((offer) => {
        const match = offer.kind === 'apply_replacement' && offer.designates.length === 1
            ? /^r(\d+)$/.exec(offer.designates[0]) : null;

        return { offer, mark: match ? (marks[Number(match[1])] ?? null) : null };
    });

    return pairs.length > 0 && pairs.every((pair) => pair.mark !== null) ? pairs : null;
}

export const orderReplacements = {
    shows(question, ctx) {
        const pairs = pairsOf(question, ctx.model);

        return pairs === null ? null : actionHtml(ctx.model, pairs[0].mark, ctx);
    },
    sub(question, ctx) {
        const pairs = pairsOf(question, ctx.model);

        return pairs === null || ctx.t?.['replace.order'] === undefined ? null
            : escape(plain(ctx.t, 'replace.order', { n: pairs.length }));
    },
    entries(question, ctx) {
        const pairs = pairsOf(question, ctx.model);

        return pairs === null ? null : pairs.map(({ offer, mark }) => ({ id: offer.id,
            title: replacerName(ctx.model, mark, ctx.cards), sub: mark.text ?? '',
            ...(mark.printed === null ? { icon: 'activate' } : { card: { id: mark.card, card: mark.printed } }) }));
    },
};

export const optionalReplacement = {
    shows(question, ctx) {
        const mark = replacementOf(ctx.model, ctx.model.effects?.resolving ?? null);
        const source = mark === null ? null : optionalEffect.shows(question, ctx);

        return source === null ? null : `${source}${actionHtml(ctx.model, mark, ctx)}`;
    },
};
