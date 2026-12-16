/*
 * LES AUTRES RÉPONSES DE LA REACT STEP — cyberpunk E9/5.29 (règles 9.8, 9.10, 9.10.1, 11.14.2.2, 11.30 ; lignes 4.2.2,
 * 4.2.4 à 4.2.7 de `cp-board-actions-animations.md`, séquence B15 de `cp-anim-scenes.js` ; ADR 0828, 0840, 0845, 0846,
 * 0855). Trois fonctions d'entrée `(offer, ctx) → Entry|null` que `REACT_ENTRIES` de `board-trigger-react.js` associe
 * à leur genre d'offre ; l'interface d'une entrée est celle de `board-trigger.js`. Logique PURE, sans DOM.
 *
 * Chaque entrée suit la forme de l'entrée d'un {Blocker} (ADR 0855) : le libellé servi de l'offre et son prix servi
 * (`offerText()`), puis le nom de ce qu'elle désigne ; dessous, ce qui la distingue, tel que servi. Aucune touche : seule
 * la dernière entrée en a une (ADR 0845, les touches `Q` et `C` du kit ne sont pas portées). Une offre dont la pièce
 * désignée n'est pas trouvée dans l'état servi rend `null` : elle garde la forme générique de la 5.26.
 *
 *   - `react_call_legend:{place}` (11.14.2.2) : une Legend face cachée du siège, que son propre joueur ne voit pas
 *     (5.7.4.1) — nommée par son emplacement servi, le nom que lui donne déjà la table (« Votre Legend face cachée,
 *     emplacement 1 », `card.legend_place`), sans vignette ni rien de caché dans le DOM ; dessous sa zone et son
 *     orientation servie. Une par Legend offerte, dans l'ordre servi ;
 *   - `react_play_program:{carte}` (9.10.1) : un Program {Quick} de la main — sa vignette, son nom imprimé, et dessous
 *     sa zone et son texte servi (`projection.cards[].text`, ses lignes à la suite), la forme « Program de votre main : … » du kit ;
 *   - `react_activate:{carte},{ligne}` (9.10, 11.30.1.2) : un effet {Quick} d'une carte de la table — sa vignette quand
 *     le siège la voit, son nom, et dessous la lecture de la 5.32 (zone, orientation, Power, Gears) puis la ligne
 *     désignée telle que servie (`l2`) : la projection ne sert le texte d'une ligne activable qu'en phase principale
 *     (`acts.effects`), jamais pendant la React Step.
 */

import { offerText, plain, servedName } from './board-html.js';
import { nameOf as tableNameOf, tableCardOf, traitsOf } from './board-trigger-targets.js';

/** Une carte de la main d'un siège que `key` désigne, avec son siège, ou `null`. */
function handCardOf(model, key) {
    for (const seat of model.seats) {
        const card = (seat.zones.hand ?? []).find((one) => one?.id === key);
        if (card) {
            return { card, seat, zone: 'hand' };
        }
    }

    return null;
}

/** Les traits d'une carte de la table, son orientation servie ajoutée quand `bodies` ne la sert pas (un dos). */
function tableTraits(found, ctx) {
    const traits = traitsOf(found, ctx);
    const state = found.card.state;
    const said = ['ready', 'spent'].map((one) => plain(ctx.t, `target.${one}`));
    if ((state === 'ready' || state === 'spent') && !traits.some((one) => said.includes(one))) {
        traits.push(plain(ctx.t, `target.${state}`));
    }

    return traits;
}

/** L'entrée d'une offre `react_call_legend` : la Legend face cachée nommée par son emplacement servi. */
export function callEntry(offer, ctx) {
    const key = offer.designates.length === 1 ? offer.designates[0] : null;
    const found = key === null ? null : tableCardOf(ctx.model, key);
    if (!found || found.zone !== 'legends') {
        return null;
    }
    const rank = found.seat.zones.legends.findIndex((one) => one?.id === key);
    const name = found.card.hidden || !found.card.card
        ? plain(ctx.t, 'card.legend_place', { n: rank + 1 }) : tableNameOf(found, key, ctx, servedName(offer, 0));

    return { id: offer.id, title: `${offerText(ctx.t, offer)} · ${name}`,
        sub: tableTraits(found, ctx).join(' · '), icon: 'call' };
}

/** L'entrée d'une offre `react_play_program` : le Program de la main, sa vignette, son nom et son texte servis. */
export function programEntry(offer, ctx) {
    const key = offer.designates.length === 1 ? offer.designates[0] : null;
    const found = key === null ? null : handCardOf(ctx.model, key);
    if (!found || found.card.hidden || !found.card.card) {
        return null;
    }
    const slug = found.card.card;
    const name = ctx.model.cards?.[slug]?.name ?? ctx.cards?.[slug]?.name ?? slug;
    const served = ctx.model.cards?.[slug]?.text;
    const text = (Array.isArray(served) ? served : []).filter((line) => typeof line === 'string' && line !== '')
        .join(' ');
    const where = plain(ctx.t, 'react.from_hand');

    return { id: offer.id, title: `${offerText(ctx.t, offer)} · ${name}`,
        sub: text !== '' ? `${where} · ${text}` : where,
        card: { id: found.card.id, card: slug } };
}

/** L'entrée d'une offre `react_activate` : la carte de la table et la ligne qu'elle désigne. */
export function activateEntry(offer, ctx) {
    const [key, line] = offer.designates;
    const found = typeof key === 'string' ? tableCardOf(ctx.model, key) : null;
    if (!found) {
        return null;
    }
    const visible = !found.card.hidden && found.card.card;
    const traits = tableTraits(found, ctx);
    if (typeof line === 'string' && servedName(offer, 1) !== '') {
        traits.push(servedName(offer, 1)); // E9/5.42 : le texte imprimé de la ligne, servi
    }

    return { id: offer.id, title: `${offerText(ctx.t, offer)} · ${tableNameOf(found, key, ctx, servedName(offer, 0))}`,
        sub: traits.join(' · '),
        ...(visible ? { card: { id: found.card.id, card: found.card.card } } : { icon: 'activate' }) };
}
