/*
 * CHOISIR UNE CIBLE PARMI DES CARTES — cyberpunk E9/5.32 (ligne 6.3 de `cp-board-actions-animations.md`, ADR 0828,
 * ADR 0845). Un rendu de la fenêtre des déclenchements (`board-trigger.js`, son interface en tête), déclaré sous
 * `choose_targets` dans `board-trigger-kinds.js`. Logique PURE, sans DOM.
 *
 * Il ne rend la demande que si CHAQUE pièce que ses offres désignent est une carte de la table — le field ou le
 * Legends area d'un siège, face visible ou cachée ; sinon (un dé, 5.33 ; une carte cherchée hors de la table, 5.36) il
 * rend `null` et passe la main. Ce que le moteur sert (`effect/target_rules.rs`, 10.31.2) : UNE offre par sélection, les plus
 * grandes d'abord, chacune désignant ses cartes dans l'ordre servi, puis `choose_no_target` quand le compte permet zéro
 * (« up to », 2.8). L'écran en fait UNE ENTRÉE PAR OFFRE, dans l'ordre servi ; il ne compose aucune sélection.
 *
 * Ce que la fenêtre montre : la forme générique (la carte source et le texte servi de l'instruction), puis le compte
 * demandé, lu de `awaiting.effect.min` / `.max` (« Choisissez 1 carte. », « Choisissez jusqu'à 3 cartes : zéro est
 * permis. »). Une entrée d'une carte porte sa vignette, son nom, et en dessous ce qui la distingue, tel que servi : son
 * contrôleur et sa zone, son orientation, sa Power courante, les Gears qui l'équipent (`board.seats[].bodies`). Une
 * carte que le siège ne voit pas est nommée par sa place servie (« Carte cachée · s1-l2 »), sans vignette ni texte.
 */

import { escape, plain, servedName } from './board-html.js';
import { sideOf } from './board-read.js';

/** Les zones de la table où une carte se désigne par cette fiche. */
const TABLE = ['field', 'legends'];

/** La carte de la table que `key` désigne, avec son siège et sa zone, ou `null`. */
export function tableCardOf(model, key) {
    for (const seat of model.seats) {
        for (const zone of TABLE) {
            const card = seat.zones[zone].find((one) => one?.id === key);
            if (card) {
                return { card, seat, zone };
            }
        }
    }

    return null;
}

/** Les offres qui choisissent des cartes, ou `null` quand une pièce désignée n'est pas une carte de la table. */
function cardOffersOf(question, model) {
    const chosen = question.offers.filter((offer) => offer.kind === 'choose_targets');
    const keys = chosen.flatMap((offer) => offer.designates);
    if (chosen.length === 0 || keys.length === 0 || !keys.every((key) => tableCardOf(model, key) !== null)) {
        return null;
    }

    return chosen;
}

/**
 * Le nom d'une carte désignée : son nom imprimé, ou, quand le siège ne la voit pas, son nom servi (`served`,
 * `legalActions[].names`, E9/5.42 : sa zone et son siège, jamais sa place).
 */
export function nameOf(found, key, ctx, served = '') {
    if (found.card.hidden || !found.card.card) {
        return served !== '' ? served : plain(ctx.t, 'card.facedown');
    }

    return ctx.model.cards?.[found.card.card]?.name ?? ctx.cards?.[found.card.card]?.name ?? found.card.card;
}

/** Ce qui distingue une carte désignée, tel que servi : où elle est, son orientation, sa Power, ses Gears. */
export function traitsOf(found, ctx) {
    const side = sideOf(ctx.model, found.seat.seat);
    const traits = [plain(ctx.t, `target.where_${side}`, { zone: plain(ctx.t, `zone.${found.zone}`) })];
    const body = found.seat.bodies[found.card.id] ?? null;
    if (!body) {
        return traits;
    }
    if (body.state === 'ready' || body.state === 'spent') {
        traits.push(plain(ctx.t, `target.${body.state}`));
    }
    if (Number.isInteger(body.power)) {
        traits.push(plain(ctx.t, 'target.power', { n: body.power }));
    }
    const gears = (Array.isArray(body.gears) ? body.gears : []).map((id) => tableOrAny(ctx, id)).filter(Boolean);
    if (gears.length > 0) {
        traits.push(plain(ctx.t, 'target.gears', { names: gears.join(', ') }));
    }

    return traits;
}

/** Le nom imprimé d'un Gear servi par son identité, lu là où l'état le tient, ou `null`. */
function tableOrAny(ctx, id) {
    for (const seat of ctx.model.seats) {
        for (const cards of Object.values(seat.zones)) {
            const card = cards.find((one) => one?.id === id);
            if (card && !card.hidden && card.card) {
                return ctx.model.cards?.[card.card]?.name ?? ctx.cards?.[card.card]?.name ?? card.card;
            }
        }
    }

    return null;
}

/**
 * Le compte demandé, lu de `awaiting.effect.min` / `.max`, en mots ; `''` quand il n'est pas servi. `keys` nomme la
 * famille de textes (`target.count` pour des cartes, `target.gig_count` pour des Gigs, E9/5.33).
 */
export function countText(model, t, keys = 'target.count') {
    const min = model.awaiting?.effect?.min;
    const max = model.awaiting?.effect?.max;
    if (!Number.isInteger(min) || !Number.isInteger(max)) {
        return '';
    }
    if (min === max) {
        return plain(t, max === 1 ? `${keys}_one` : `${keys}_exact`, { n: max });
    }

    return min === 0 ? plain(t, `${keys}_upto`, { max }) : plain(t, `${keys}_range`, { min, max });
}

/** Une entrée d'offre : une carte (sa vignette, son nom, ce qui la distingue), ou plusieurs nommées à la suite. */
function entryOf(offer, ctx) {
    const found = offer.designates.map((key) => ({ key, found: tableCardOf(ctx.model, key) }));
    if (found.length === 1) {
        const one = found[0].found;
        const visible = !one.card.hidden && one.card.card;

        return { id: offer.id, title: nameOf(one, found[0].key, ctx, servedName(offer, 0)), sub: traitsOf(one, ctx).join(' · '),
            card: visible ? { id: one.card.id, card: one.card.card } : null, icon: visible ? null : 'activate' };
    }

    return { id: offer.id, title: found.map((one, index) => nameOf(one.found, one.key, ctx, servedName(offer, index)))
        .join(' + '),
        sub: plain(ctx.t, 'target.selection', { n: found.length }), icon: 'activate' };
}

export const chooseCardTargets = {
    shows(question, ctx) {
        if (cardOffersOf(question, ctx.model) === null) {
            return null;
        }
        const count = countText(ctx.model, ctx.t);
        const line = count === '' ? '' : `<p class="cp-modal__sub" data-target-count>${escape(count)}</p>`;

        return `${ctx.generic.shows()}${line}`;
    },
    entries(question, ctx) {
        if (cardOffersOf(question, ctx.model) === null) {
            return null;
        }

        return question.offers.map((offer) => (offer.kind === 'choose_targets' ? entryOf(offer, ctx)
            : { ...ctx.generic.entry(offer), icon: 'pass' }));
    },
};
