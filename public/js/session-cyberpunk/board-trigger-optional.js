/*
 * L'EFFET FACULTATIF — cyberpunk E9/5.31 (règles 2.1.1, 2.7, 10.26 ; lignes 6.6 et 6.7 de
 * `cp-board-actions-animations.md`, la séquence B15b de `cp-anim-kit.html` ; ADR 0828, ADR 0840, ADR 0845). Un rendu de
 * la fenêtre des déclenchements (`board-trigger.js`, son interface en tête), déclaré sous `optional_effect` dans
 * `board-trigger-kinds.js`. Logique PURE, sans DOM.
 *
 * Ce que le moteur sert (`EffectOffer`) : la demande `optional_effect`, son effet demandé (`awaiting.effect` : la carte
 * source et le texte servi de l'instruction facultative, « You may … ») et deux offres, `apply_effect` puis
 * `decline_effect`, chacune son libellé servi ; `apply_effect` porte son prix (`cost`) quand l'instruction est « You
 * may pay N €$ » (2.7, `CyberpunkOfferPrices`, E9/5.31), `null` sinon. Le texte de la LIGNE de l'effet en cours est
 * servi dans `effects.resolving.text` (E9/5.26).
 *
 * Ce que la fenêtre montre : la source — sa carte, son nom et le texte servi de sa LIGNE entière (le texte servi de
 * l'instruction quand la ligne ne l'est pas) —, puis deux entrées : « appliquer », la carte source en vignette (sans
 * identité ni focus), le libellé servi et son prix servi en titre, l'instruction facultative servie dessous (la forme de
 * B15b : l'entrée qui applique porte la carte et son texte) ; puis « ne pas appliquer », sous sa forme générique,
 * dernière sur Entrée et focalisée à l'ouverture, que le cadre tient (`LAST_KINDS`, ADR 0840). Une source cachée est
 * nommée par sa place, sans vignette ni texte. L'écran ne compose aucun texte : sans `apply_effect` servi, le rendu rend
 * la main (`null`) et la forme générique de la 5.26 reste.
 */

import { escape, offerText, say } from './board-html.js';

/** L'effet en cours, quand il est celui que la demande pose (même source), ou `null`. */
function lineOf(question, model) {
    const resolving = model.effects?.resolving ?? null;
    const source = question.effect;

    return source && !source.hidden && resolving && resolving.source === source.source
        && typeof resolving.text === 'string' && resolving.text !== '' ? resolving.text : null;
}

/** L'offre `apply_effect` servie, ou `null`. */
function applyOf(question) {
    return question.offers.find((offer) => offer.kind === 'apply_effect') ?? null;
}

export const optionalEffect = {
    shows(question, ctx) {
        const source = question.effect;
        if (applyOf(question) === null || !source) {
            return null;
        }
        const name = source.hidden ? say(ctx.t, 'queue.hidden', { place: source.source }) : escape(source.name);
        const card = source.hidden ? '' : ctx.thumb(source);
        const line = lineOf(question, ctx.model);
        const text = line !== null ? `<small data-trigger-line>${escape(line)}</small>`
            : (source.text === null ? '' : `<small data-trigger-text>${escape(source.text)}</small>`);

        return `<div class="cp-act${card ? ' ca-act--card' : ''}" data-trigger-source>${card || '<i></i>'}`
            + `<span><b>${name}</b>${text}</span></div>`;
    },
    entries(question, ctx) {
        const apply = applyOf(question);
        if (apply === null) {
            return null;
        }
        const source = question.effect;
        const card = source && !source.hidden && source.card ? { id: source.source, card: source.card } : null;
        const entry = { id: apply.id, title: offerText(ctx.t, apply), sub: source?.text ?? '',
            ...(card ? { card } : { icon: 'play' }) };

        return [entry, ...question.offers.filter((offer) => offer !== apply).map((offer) => ctx.generic.entry(offer))];
    },
};
