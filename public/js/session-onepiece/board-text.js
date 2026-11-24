/*
 * LES TEXTES DU PLATEAU ONE PIECE — one-piece E6/4.2.1, ADR 0370. Logique PURE.
 *
 * Le gabarit sert le catalogue de la langue rendue (`data-texts`, domaine `onepiece_board`) : une clef, un texte, et
 * ses trous nommés (`{n}`) laissés tels quels. Ce module les remplit, et rien d'autre : il ne compose aucune phrase à
 * partir de morceaux, il ne choisit aucune langue. Une clef absente du catalogue lève, avec la clef pour message : un
 * texte manquant est un défaut qu'on voit, jamais un repli silencieux.
 *
 *   - `text(key, holes)` rend du TEXTE (un `textContent`, un `aria-label` avant échappement) ;
 *   - `html(key, holes)` rend du BALISAGE : le texte échappé, puis ses trous remplis par le balisage donné.
 */

import { escapeHtml } from './board-view.js';

export function boardText(messages) {
    const raw = (key) => {
        const message = messages?.[key];
        if (typeof message !== 'string') {
            throw new Error(key);
        }

        return message;
    };
    const fill = (message, holes) => message.replace(/\{(\w+)\}/g, (whole, name) => (
        Object.hasOwn(holes, name) ? String(holes[name]) : whole));

    return {
        text: (key, holes = {}) => fill(raw(key), holes),
        html: (key, holes = {}) => fill(escapeHtml(raw(key)), holes),
    };
}
