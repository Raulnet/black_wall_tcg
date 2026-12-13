/*
 * LES DEUX OUTILS DE DESSIN DU PLATEAU CYBERPUNK — cyberpunk E9/3.1. Logique PURE, sans DOM.
 *
 * `escape()` est la seule frontière d'échappement : tout ce qu'un module de zone écrit dans une chaîne HTML et qui vient
 * de la réponse ou du catalogue passe par elle. `say()` lit un texte du plateau dans le catalogue que le gabarit sert
 * (`data-texts`) et en remplit les trous (`{n}`) : aucun module n'écrit un texte à lui, et une clef absente se lit telle
 * quelle — un oubli qui se voit à l'écran, jamais un texte inventé.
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

/** Le même texte NON échappé, pour une propriété du DOM (`setAttribute`) et jamais pour une chaîne HTML. */
export function plain(t, key, holes = {}) {
    const raw = t?.[key] ?? key;

    return raw.replace(/\{(\w+)\}/g, (all, name) => (name in holes ? String(holes[name]) : all));
}
