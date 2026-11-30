/*
 * LA ROUTE D'UN MOUVEMENT `don`, PURE — one-piece E6/4.15 (lignes 5.3.1 à 5.3.7, démo B14), après E6/4.4, 4.6, 4.7,
 * 4.13 et 4.18.
 *
 * Le serveur sert chaque DON!! qui bouge en `don {seat, count, from, to, card}` (E5/4.8, E5/4.10, E5/4.22) ; ce module
 * dit, pour un appel planifié (`board-step.js`), QUELLE primitive le joue (`board-anim.js`) et QUEL bilan de la zone de
 * Coût le suit — une table de `from` et `to`, jamais une règle : aucun mouvement n'est déduit ni retiré, une route que
 * la table ne connaît pas rend `null` et la pose la montre.
 *
 *   | `from` → `to`                         | route    | ce qui se voit (primitives)                         | ligne  |
 *   |---------------------------------------|----------|-----------------------------------------------------|--------|
 *   | `given` → `rested`                    | `home`   | la languette s'efface, la DON!! entre épuisée (1, 12)| 2.2, 5.3.9 |
 *   | `don_deck` → `active` / `rested`      | `add`    | du deck DON!! vers la zone, couchée d'emblée si épuisée (1, 2, 11) | 2.6, 5.3.1 |
 *   | `active` / `rested` / `given` → `don_deck` | `back` | de la zone (ou de la carte) vers le deck DON!! (1, 11, 12) | 5.3.3 |
 *   | `active` / `rested` → `given`         | `give`   | de la zone vers la carte, sa languette, sa puissance (1, 12, 11) | 3.9, 5.3.4, 5.3.5 |
 *   | `active` → `rested`, sans carte       | `pay`    | les DON!! se couchent puis rejoignent les épuisées (3, 1) | 3.1, 5.3.2, 5.3.7 |
 *   | `rested` → `active`                   | `turn`   | les DON!! se redressent (3)                          | 2.3, 5.3.6 |
 *
 * `seat` est celui dont les DON!! bougent (E5/4.22, livrable 2) : l'adversaire pour un effet sur les siennes — la
 * moitié du plateau où la primitive cherche ses DON!! en découle, rien d'autre. `shift` décale le bilan « données »
 * (`0`) et « deck » (`1`) de la zone de Coût (`cost.more`) ; « actives » et « épuisées » se recomptent sur les DON!!
 * dessinées. Ces comptes sont ceux du DESSIN en route : la pose les remplace par ceux que l'état sert.
 */

/** Les deux états d'une DON!! de la zone de Coût. */
const ZONE = ['active', 'rested'];

/**
 * @param {{from: string, to: string, count: number, card: ?string}} call l'appel `don` planifié
 * @returns {{route: string, pick: ?string, rested: boolean, place: ?string, shift: object}|null}
 *          `pick` l'état des DON!! dessinées qui partent (`active`, `rested`, `null` : aucune de la zone) ; `rested`
 *          l'état d'arrivée ; `place` où entre une DON!! ajoutée (`before_rested` : à la fin des redressées, `end` : à
 *          la fin des épuisées)
 */
export function donRoute(call) {
    const n = Math.max(0, call?.count ?? 0);
    const { from, to } = call ?? {};
    if (n === 0) {
        return null;
    }
    if (from === 'given' && to === 'rested') {
        return { route: 'home', pick: null, rested: true, place: null, shift: { 0: -n } };
    }
    if (from === 'don_deck' && ZONE.includes(to)) {
        return { route: 'add', pick: null, rested: to === 'rested', place: to === 'rested' ? 'end' : 'before_rested',
            shift: { 1: -n } };
    }
    if (to === 'don_deck' && [...ZONE, 'given'].includes(from)) {
        return { route: 'back', pick: from === 'given' ? null : from, rested: false, place: null,
            shift: from === 'given' ? { 0: -n, 1: n } : { 1: n } };
    }
    if (ZONE.includes(from) && to === 'given') {
        return { route: 'give', pick: from, rested: from === 'rested', place: null, shift: { 0: n } };
    }
    if (from === 'active' && to === 'rested' && !call.card) {
        return { route: 'pay', pick: 'active', rested: true, place: null, shift: {} };
    }
    if (ZONE.includes(from) && ZONE.includes(to) && from !== to) {
        return { route: 'turn', pick: from, rested: to === 'rested', place: null, shift: {} };
    }

    return null;
}

/** Le sélecteur des DON!! dessinées d'un état de la zone de Coût. */
export function donSelector(state) {
    return state === 'rested' ? '.op-don__card.is-rested' : '.op-don__card:not(.is-rested)';
}
