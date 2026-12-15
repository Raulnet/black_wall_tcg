/*
 * LA FENÊTRE DE CONSULTATION — cyberpunk E9/5.36 (lignes 5.1.9, 5.1.10, 6.15, 6.19 de `cp-board-actions-animations.md`,
 * la séquence B12 et la fenêtre `ca-look` de `cp-anim-kit.html` ; ADR 0828, 0845, 0846, 0847, 0848). Logique PURE, sans
 * DOM.
 *
 * Ce que le moteur sert (`projection.effects.sights`, `CyberpunkEffectsView`) : les cartes que l'effet en cours montre
 * au siège qui regarde au-delà de ce que leur zone dit, chacune `{card, printed, owner, zone, seats}` — une carte
 * cherchée ou regardée à son seul contrôleur (`seats` = ce siège), une carte révélée aux deux. Le serveur ne sert à un
 * siège QUE ce qu'il voit : un siège qui ne voit rien reçoit `[]`, et rien de caché n'entre dans son DOM.
 *
 * Deux formes, une seule à la fois :
 *
 *   - `chooseLookTargets`, un rendu de la fenêtre des déclenchements (`board-trigger.js`, son interface en tête),
 *     déclaré sous `choose_targets` dans `board-trigger-kinds.js` après ceux des cartes de la table (5.32) et des Gigs (5.33).
 *     Il ne rend la demande que si CHAQUE pièce désignée est une carte servie dans `sights` ; sinon `null`. La fenêtre
 *     montre la source (la forme générique), le compte demandé, puis LES CARTES CONSULTÉES en rangée (`ca-look__row`,
 *     celle de l'épreuve) — toutes, offertes ou non —, puis UNE ENTRÉE PAR OFFRE SERVIE (ADR 0847), chacune nommant sa
 *     combinaison par les cartes vues ; `choose_no_target` (« ne rien trouver », 6.15) en dernier, sans touche
 *     (ADR 0848).
 *   - `lookHtml()`, la fenêtre de l'épreuve posée sur la table (`.ca-look`, pas une modale) quand des cartes sont
 *     servies sans demande posée au siège dans la fenêtre des déclenchements : la révélation que l'adversaire voit, ou les
 *     cartes encore consultées pendant que l'effet les déplace. Elle n'a aucun bouton : rien n'y est offert.
 *
 * Chaque carte dit où elle est (« Votre Deck ») et, révélée, « Révélée » ; le titre dit si le siège seul les voit.
 */

import { escape, plain, say } from './board-html.js';
import { cardHtml } from './board-card.js';
import { sideOf } from './board-read.js';
import { countText } from './board-trigger-targets.js';

/** Les cartes que l'effet en cours montre au siège qui regarde, telles que servies. */
export function sightsOf(model) {
    const served = model?.effects?.sights;

    return (Array.isArray(served) ? served : []).filter((one) => one && typeof one.card === 'string'
        && typeof one.printed === 'string' && Array.isArray(one.seats));
}

/** Une carte vue en vignette : ni identité (`data-id` vide), ni focus — la forme de `board-trigger.js`. */
function thumbOf(ctx, printed, small = true) {
    const html = cardHtml({ id: '', card: printed }, ctx).replace(' tabindex="0"', '');

    return small ? html.replace('class="cp-card', 'class="cp-card cp-card--s') : html;
}

/** Une carte vue est-elle aussi vue d'un autre siège que celui qui regarde (une révélation) ? */
function shared(model, one) {
    return one.seats.some((seat) => seat !== model.viewer);
}

function nameOf(ctx, one) {
    return ctx.model?.cards?.[one.printed]?.name ?? ctx.cards?.[one.printed]?.name ?? one.printed;
}

/** Où la carte est, et si elle est révélée : « Votre Deck · Révélée ». */
function whereOf(ctx, one) {
    const zone = plain(ctx.t, `zone.${one.zone}`);
    const where = [plain(ctx.t, `target.where_${sideOf(ctx.model, one.owner)}`, { zone })];
    if (shared(ctx.model, one)) {
        where.push(plain(ctx.t, 'look.revealed'));
    }

    return where.join(' · ');
}

/** Une carte vue, en grand : sans identité ni focus, marquée par `data-look-card` pour le geste qui la déplace. */
function figureHtml(ctx, one) {
    const card = thumbOf(ctx, one.printed, false);

    return `<figure class="ca-look__card" data-look-card="${escape(one.card)}"`
        + ` data-look-shown="${shared(ctx.model, one) ? 'both' : 'self'}">${card}`
        + `<figcaption>${escape(whereOf(ctx, one))}</figcaption></figure>`;
}

/** Le titre de la fenêtre : combien, et qui les voit. */
function titleHtml(ctx, sights) {
    const all = sights.every((one) => shared(ctx.model, one));
    const none = sights.every((one) => !shared(ctx.model, one));
    const who = all ? 'look.shared' : (none ? 'look.private' : 'look.mixed');

    return `<p class="ca-look__t" data-look-title>${say(ctx.t, 'look.title', { n: sights.length })}`
        + ` · <small>${say(ctx.t, who)}</small></p>`;
}

/** La rangée des cartes consultées. */
function rowHtml(ctx, sights) {
    return `<div class="ca-look__row" data-look-row>${sights.map((one) => figureHtml(ctx, one)).join('')}</div>`;
}

/** Les offres qui choisissent parmi les cartes vues, ou `null` quand une pièce désignée n'en est pas une. */
function lookOffersOf(question, model) {
    const seen = new Map(sightsOf(model).map((one) => [one.card, one]));
    const chosen = question.offers.filter((offer) => offer.kind === 'choose_targets');
    const keys = chosen.flatMap((offer) => offer.designates);
    if (chosen.length === 0 || keys.length === 0 || !keys.every((key) => seen.has(key))) {
        return null;
    }

    return seen;
}

/** Une entrée d'offre : une carte (sa vignette, son nom, où elle est), ou plusieurs nommées à la suite. */
function entryOf(offer, ctx, seen) {
    const cards = offer.designates.map((key) => seen.get(key));
    if (cards.length === 1) {
        return { id: offer.id, title: nameOf(ctx, cards[0]), sub: whereOf(ctx, cards[0]),
            card: { id: '', card: cards[0].printed } };
    }
    const thumbs = cards.map((one) => thumbOf(ctx, one.printed)).join('');
    const art = `<span class="ca-act__art ca-look__art">${thumbs}</span>`;

    return { id: offer.id, title: cards.map((one) => nameOf(ctx, one)).join(' + '),
        sub: plain(ctx.t, 'target.selection', { n: cards.length }), art };
}

/** Les cartes consultées dans la fenêtre des déclenchements : le titre et la rangée. */
function inHtml(ctx, sights) {
    return `<div class="ca-look__in" data-look-in>${titleHtml(ctx, sights)}${rowHtml(ctx, sights)}</div>`;
}

/**
 * Les cartes consultées posées dans la fenêtre des déclenchements quand la demande ouverte n'est pas un choix parmi
 * elles (l'effet facultatif qui les a cherchées, 5.31) — sous ce que la demande montre, au-dessus de ses entrées ; `''`
 * sans carte servie.
 *
 * @param {object} model
 * @param {{t: object, cards: object}} ctx
 */
export function lookInHtml(model, ctx) {
    const sights = sightsOf(model);

    return sights.length === 0 ? '' : inHtml({ ...ctx, model }, sights);
}

export const chooseLookTargets = {
    shows(question, ctx) {
        const seen = lookOffersOf(question, ctx.model);
        if (seen === null) {
            return null;
        }
        const sights = [...seen.values()];
        const count = countText(ctx.model, ctx.t);
        const line = count === '' ? '' : `<p class="cp-modal__sub" data-target-count>${escape(count)}</p>`;

        return `${ctx.generic.shows()}${inHtml(ctx, sights)}${line}`;
    },
    entries(question, ctx) {
        const seen = lookOffersOf(question, ctx.model);
        if (seen === null) {
            return null;
        }

        return question.offers.map((offer) => (offer.kind === 'choose_targets' ? entryOf(offer, ctx, seen)
            : { ...ctx.generic.entry(offer), icon: 'pass' }));
    },
};

/**
 * La fenêtre posée sur la table (`.ca-look`), ou `''` : quand des cartes sont servies au siège qui regarde et que la
 * fenêtre des déclenchements ne les montre pas déjà (`asked` : une demande lui y est posée).
 *
 * @param {object} model le modèle de `readBoard()`
 * @param {{t: object, cards: object}} ctx
 * @param {boolean} asked
 */
export function lookHtml(model, ctx, asked) {
    const sights = sightsOf(model);
    if (asked || sights.length === 0 || model.viewer === null || model.viewer === undefined) {
        return '';
    }
    const base = { ...ctx, model };

    return `<div class="ca-look" role="region" aria-label="${say(ctx.t, 'look.aria')}" data-look-window>`
        + `${titleHtml(base, sights)}${rowHtml(base, sights)}</div>`;
}
