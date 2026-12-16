/*
 * LES DEUX OUTILS DE DESSIN DU PLATEAU CYBERPUNK — cyberpunk E9/3.1. Logique PURE, sans DOM.
 *
 * `escape()` est la seule frontière d'échappement : tout ce qu'un module de zone écrit dans une chaîne HTML et qui vient
 * de la réponse ou du catalogue passe par elle. `say()` lit un texte du plateau dans le catalogue que le gabarit sert
 * (`data-texts`) et en remplit les trous (`{n}`) : aucun module n'écrit un texte à lui, et une clef absente se lit telle
 * quelle — un oubli qui se voit à l'écran, jamais un texte inventé. `offerText()` (E9/5.19) écrit le libellé servi
 * d'une offre suivi de son prix servi (`legalActions[].cost`), la forme de l'épreuve (« Call a Legend · 1 €$ ») ; une
 * offre sans prix (`null`) garde son libellé seul. E9/5.23 (ADR 0743) : une offre qui rapporte (`legalActions[].gain`,
 * la vente) s'écrit suivie de son gain servi, « Sell for Turn · +1 €$ », la forme du cartouche « Vendre · +1 €$ » du kit.
 */

const ENTITIES = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };

/** Une valeur servie, sûre dans un texte ou un attribut HTML. */
export function escape(value) {
    return String(value ?? '').replace(/[&<>"']/g, (c) => ENTITIES[c]);
}

/**
 * Le texte `key` du catalogue `t`, ses trous remplis par `holes`, échappé.
 *
 * @param {Record<string, string>} t
 * @param {string} key
 * @param {Record<string, string|number>} holes
 */
export function say(t, key, holes = {}) {
    return escape(plain(t, key, holes));
}

/**
 * Le libellé servi d'une offre et son prix servi, NON échappé ; sans prix, le libellé seul.
 *
 * @param {Record<string, string>} t
 * @param {{id: string, label?: string|null, cost?: number|null, gain?: number|null}} offer
 */
export function offerText(t, offer) {
    const label = offer.label ?? offer.id;
    if (Number.isInteger(offer.cost)) {
        return plain(t, 'offer.priced', { label, cost: offer.cost });
    }

    return Number.isInteger(offer.gain) ? plain(t, 'offer.gain', { label, gain: offer.gain }) : label;
}

/** Le même texte NON échappé, pour une propriété du DOM (`setAttribute`) et jamais pour une chaîne HTML. */
/**
 * E9/5.42 (ADR 0870) : le nom servi de la désignation de rang `index` d'une offre (`legalActions[].names`) — l'écran
 * n'écrit jamais un identifiant ; `''` quand aucun nom n'est servi.
 *
 * @param {object|null} offer
 * @param {number} index
 * @returns {string}
 */
export function servedName(offer, index) {
    const one = offer?.names?.[index];

    return typeof one === 'string' ? one : '';
}

export function plain(t, key, holes = {}) {
    const raw = t?.[key] ?? key;

    return raw.replace(/\{(\w+)\}/g, (all, name) => (name in holes ? String(holes[name]) : all));
}
