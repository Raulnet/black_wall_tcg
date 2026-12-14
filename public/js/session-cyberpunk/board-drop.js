/*
 * LES DESTINATIONS DU GLISSER, LUES DANS CE QUE LE SERVEUR OFFRE — cyberpunk E9/5.17, la séquence B3b de
 * `cp-anim-kit.html` (le second chemin de `cp-play.js`, guide des animations §6 bis, « D · le glisser-déposer »).
 * Logique PURE, sans DOM.
 *
 * Une carte de la main a une destination par offre servie qui la DÉSIGNE (`offersOf()`, le même filtre que le menu) et
 * que le tableau du kit sait poser quelque part — rien d'autre ne s'allume, et aucune offre n'est composée ici :
 *
 *   | offre servie (`kind`)            | destination tracée (kit)                       | forme `CpPlay` |
 *   |----------------------------------|------------------------------------------------|----------------|
 *   | `play_unit`, une désignation      | un emplacement neuf au bout du field du joueur | `slot`         |
 *   | `play_gear`, la carte et son porteur | le porteur désigné (une Unit, une Legend)   | `card`         |
 *   | `sell_for_turn`                  | l'Eddies area entière                          | `zone`         |
 *
 * Le tableau dit OÙ dessiner une offre, jamais SI elle existe : sans l'offre, pas de destination. Les autres offres de
 * la carte (un Program, une Legend jouée — palier C, et « au-delà de la main », ⚖️ de la fiche) restent au menu seul.
 * Le libellé est celui de l'entrée du menu (`entryOf()`, le libellé servi suivi du nom du porteur pour un Gear) ; aucun
 * prix (l'offre n'en porte pas, comme le menu).
 */

import { offerText } from './board-html.js';
import { nameOf, offersOf } from './board-menu.js';

/** Le tableau du kit : la forme d'une destination par genre d'offre servie, et le nombre de désignations qu'il lit. */
const SHAPES = {
    play_unit: { kind: 'slot', designates: 1 },
    play_gear: { kind: 'card', designates: 2 },
    sell_for_turn: { kind: 'zone', designates: 1 },
};

/**
 * Les destinations d'une carte de la main glissée, dans l'ordre servi.
 *
 * `place` dit où la page la trouve : `field` (le field du joueur), `eddies` (son Eddies area), ou l'identité servie du
 * porteur pour un Gear. `action` est l'identifiant servi, envoyé tel quel au dépôt. Le cartouche (`label`) porte le
 * libellé servi, le nom du porteur, puis le prix servi de l'offre (« Jouer sur le field · 2 €$ », E9/5.19) ; la vente,
 * sans prix, porte son gain servi (« Sell for Turn · +1 €$ », `legalActions[].gain`, E9/5.23).
 *
 * @param {object} model le modèle de `readBoard()`
 * @param {string} id l'identité servie de la carte glissée
 * @param {{cards: object, t: object}} ctx
 * @param {boolean} live la page joue
 * @returns {{key: string, kind: string, place: string, label: string, ok: true, action: string}[]}
 */
export function dropsOf(model, id, ctx, live = true) {
    if (!live || typeof id !== 'string' || id === '') {
        return [];
    }

    return offersOf(model, { kind: 'card', key: id }).flatMap((offer) => {
        const shape = SHAPES[offer.kind];
        if (!shape || offer.designates.length !== shape.designates || offer.designates[0] !== id) {
            return [];
        }
        const holder = shape.kind === 'card' ? offer.designates[1] : null;
        const label = offer.label ?? offer.id;

        return [{
            key: offer.id,
            kind: shape.kind,
            place: holder ?? (shape.kind === 'slot' ? 'field' : 'eddies'),
            label: offerText(ctx.t, { id: offer.id, label: holder ? `${label} · ${nameOf(model, holder, ctx)}` : label,
                cost: offer.cost, gain: offer.gain }),
            ok: true,
            action: offer.id,
        }];
    });
}
