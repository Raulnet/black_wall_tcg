/*
 * Ce que la vue d'attente d'une partie One Piece lit d'un siège de l'état servi — one-piece E6/4.1. Logique PURE, sans
 * DOM, éprouvée par `tests/js/unit/session-onepiece-state-zero.test.js`.
 *
 * Elle COMPTE des zones et RECOPIE un numéro, rien d'autre : aucune règle n'est rejouée ici. Le contenu d'une zone
 * cachée (l'ordre du deck, une main) n'est jamais lu, seulement sa taille, ce qu'un adversaire voit aussi. Une clef
 * absente de l'état sort en `null` (« non servi »), jamais en `0` : absence n'est pas vide (`.agent/moteur.md`).
 */

export const ZONES = ['deck', 'hand', 'life', 'trash', 'character', 'stage'];

/**
 * @param {object} seat un élément de `state.seats` (`GameState.schema.json`, `$defs.Seat`)
 * @returns {{leader: string|null, counts: Record<string, number|null>}}
 */
export function seatSummary(seat) {
    const zones = seat?.zones ?? {};
    const counts = {};
    for (const zone of ZONES) {
        counts[zone] = Array.isArray(zones[zone]) ? zones[zone].length : null;
    }
    counts.don = Array.isArray(seat?.don) ? seat.don.length : null;

    const leader = Array.isArray(zones.leader) && zones.leader.length > 0 ? zones.leader[0].card ?? null : null;

    return { leader, counts };
}
