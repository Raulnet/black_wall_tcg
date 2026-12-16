/*
 * LES REMPLACEMENTS, LUS — cyberpunk E9/5.39 (règles 10.24 à 10.29 ; lignes 5.2.22, 5.3.10 et 6.13 de
 * `cp-board-actions-animations.md`). Logique PURE, sans DOM.
 *
 * Ce que le moteur sert (`CyberpunkEffectsView`, `projection.effects.replaced`) : les remplacements qu'une action
 * rencontre avant d'avoir lieu, dans l'ordre de `effects.replaced` — celui que `apply_replacement:r{i}` désigne —,
 * chacun `{card, printed, line, text, verb, cards, dice, applied}` : la pièce dont la ligne remplace, sa carte du
 * corpus et le texte imprimé de cette ligne, puis l'action qu'il remplace (`defeat` d'une carte, `steal` d'un dé) et
 * `applied` (`null` à décider, `true` appliqué, `false` refusé ou impossible). Un remplacement qui s'ouvre est un effet
 * comme un autre : il se résout dans `effects.resolving`, et l'effet qu'il a interrompu attend dans
 * `effects.suspended`.
 *
 * L'écran ne compose rien : il nomme l'action remplacée par une clef du gabarit (`replace.defeat`, `replace.steal`) et
 * ses pièces comme la table les voit (`nameOf()`), un dé par sa forme servie.
 */

import { plain } from './board-html.js';
import { nameOf } from './board-menu.js';

/** Les remplacements servis, chacun lu ; `[]` sans remplacement. */
export function replacedOf(model) {
    const served = model?.effects?.replaced;

    return (Array.isArray(served) ? served : []).filter((one) => one && typeof one.card === 'string'
        && Number.isInteger(one.line) && typeof one.verb === 'string')
        .map((one) => ({ card: one.card, printed: typeof one.printed === 'string' ? one.printed : null,
            line: one.line, text: typeof one.text === 'string' ? one.text : null, verb: one.verb,
            name: typeof one.name === 'string' ? one.name : null,
            cards: Array.isArray(one.cards) ? one.cards.filter((id) => typeof id === 'string') : [],
            dice: Array.isArray(one.dice) ? one.dice.filter((die) => typeof die?.shape === 'string') : [],
            applied: typeof one.applied === 'boolean' ? one.applied : null }));
}

/** Le remplacement que l'effet `one` (`effects.resolving`, ou une entrée de la file) résout, ou `null`. */
export function replacementOf(model, one) {
    if (!one || typeof one.source !== 'string' || !Number.isInteger(one.line)) {
        return null;
    }

    return replacedOf(model).find((mark) => mark.card === one.source && mark.line === one.line
        && mark.applied === null) ?? null;
}

/** Le nom imprimé de la pièce qui remplace : le catalogue de la projection, puis celui du gabarit ; sa place sinon. */
export function replacerName(model, mark, cards = {}) {
    return mark.printed === null ? (mark.name ?? '')
        : (model.cards?.[mark.printed]?.name ?? cards?.[mark.printed]?.name ?? mark.printed);
}

/**
 * L'action remplacée, écrite par la clef de son verbe : « Remplace : Emergency Atlus vaincue » — ses cartes nommées
 * comme la table les montre, un dé par sa forme. `''` pour un verbe que le gabarit ne nomme pas.
 */
export function replacedText(model, mark, ctx) {
    const names = [...mark.cards.map((id) => nameOf(model, id, ctx)), ...mark.dice.map((die) => die.shape)];
    const key = `replace.${mark.verb}`;

    return ctx.t?.[key] === undefined ? '' : plain(ctx.t, key, { names: names.join(' · ') });
}
