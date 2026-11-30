/*
 * CONSULTER UNE PILE, sa moitié PURE — one-piece E6/4.23 (ligne 5.1.13 de l'épreuve, démos B16 et D). Éprouvée par
 * `tests/js/unit/session-onepiece-pile.test.js`, sans DOM ; `board-pile-gesture.js` ouvre la fenêtre (`OpLook`, § 6 ter).
 *
 * Le Trash des deux joueurs est une zone ouverte (3.5.2) : la projection le sert tel quel, chaque carte de face, dans
 * l'ordre de la pile — l'indice 0 est le DESSUS (`state.md`, « zones »). Un clic sur un Trash ouvre la fenêtre de
 * consultation en LECTURE SEULE : une seule case, ses cartes dans l'ordre servi (la n° 1 est le dessus), « Close »
 * (Échap) la referme. Rien n'est choisi, rien n'est envoyé : ce module ne compose aucun identifiant.
 *
 * Il ne devine rien : une carte que la projection servirait sans numéro serait dessinée de dos, jamais reconstituée.
 */

/** La seule case de la fenêtre. */
export const PILE = 'pile';

/** La moitié du plateau où un siège est dessiné : `bottom` pour le lecteur, `top` pour l'autre. */
export const MINE = 'bottom';
export const THEIRS = 'top';

/**
 * La pile qu'un clic sur le Trash d'une moitié consulte, ou `null` (aucun siège dessiné là) :
 * `{mine, count, cards: [{id, number}]}` — les cartes du Trash servi, dans son ordre, la première étant le dessus.
 *
 * @param {object} model l'état lu (`readBoard()`)
 * @param {string} half `bottom` ou `top` (`data-half`)
 */
export function pileOf(model, half) {
    const mine = half === MINE;
    if (!mine && half !== THEIRS) {
        return null;
    }
    const seat = (model?.seats ?? []).find((one) => (one.position === model.viewer) === mine) ?? null;
    if (!seat?.trash) {
        return null;
    }
    const cards = (seat.trash.cards ?? []).map((card) => ({ id: card?.id ?? null, number: card?.number ?? null }));

    return { mine, count: seat.trash.count ?? cards.length, cards };
}

/**
 * Les options de la fenêtre en lecture seule (`OpLook.open`, § 6 ter), hors les cartes que la moitié DOM dessine : le
 * titre (« Your Trash », « Your opponent's Trash »), le compte servi, la phrase de lecture seule, la case unique et son
 * rang, le seul bouton « Close » (Échap). Tous les textes viennent du pool `onepiece_board`.
 *
 * @param {{mine: boolean, count: number}} pile
 * @param {object} t les textes du plateau (`boardText()`)
 */
export function pileOptions(pile, t) {
    return {
        readonly: true,
        title: t.html(pile.mine ? 'pile.trash_mine' : 'pile.trash_theirs'),
        source: t.html('pile.count', { n: pile.count }),
        lead: t.html('pile.lead'),
        zones: [{ key: PILE, tag: t.html('zone.trash'), rule: t.html('pile.rule'), ranked: true }],
        actions: [{ key: 'close', label: t.html('pile.close'), kbd: t.html('pile.key_close') }],
    };
}
