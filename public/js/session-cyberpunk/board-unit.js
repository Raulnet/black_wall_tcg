/*
 * JOUER UNE UNIT, LU DANS CE QUE LE SERVEUR SERT — cyberpunk E9/5.7, la séquence B3 de `cp-anim-kit.html` (le chemin du
 * menu). Logique PURE, sans DOM.
 *
 * Une seule lecture, et rien de décidé : `unitGestureOf()` nomme le geste quand le pas du rang (`projection.step`) est
 * la réponse qui a joué une carte (`played`, fiche E8/2.8) arrivée SUR LE FIELD, sans porteur, et que le catalogue du
 * gabarit dit une Unit (`data-cards`, le type imprimé de `played.printed`) — qu'elle vienne du joueur ou du CPU. Une
 * Legend jouée au field (elle part du Legends area), un Gear (il a un porteur) et un Program (il va au trash) ne sont pas
 * ce geste ; l'identifiant de l'action ne se lit pas.
 *
 * Ce que le geste montre est servi : les cartes qui ont payé (`paid`, dans l'ordre servi, nommées par leur place quand
 * le siège ne les voit pas), la Unit peinte sur le field avec son Lag et sa Power tels que `board` les sert. Le montant
 * de l'étiquette (« Unit · N €$ ») est le nombre de cartes que le pas dit avoir payé, jamais le coût imprimé.
 */

/**
 * Le geste de la Unit jouée que nomme un pas servi, ou `null`.
 *
 * @param {object|null} step `projection.step`
 * @param {Record<string, object>} cards le catalogue du gabarit, par slug
 * @returns {{name: 'unit', seat: number|null, card: string, paid: string[], step: object}|null}
 */
export function unitGestureOf(step, cards) {
    if (!step || typeof step !== 'object' || step.kind !== 'answer') {
        return null;
    }
    const played = step.played;
    if (!played || typeof played !== 'object' || typeof played.card !== 'string' || played.card === '') {
        return null;
    }
    if (played.zone !== 'field' || (played.holder ?? null) !== null || cards?.[played.printed]?.type !== 'Unit') {
        return null;
    }
    const paid = Array.isArray(step.paid) ? step.paid.filter((id) => typeof id === 'string' && id !== '') : [];

    return { name: 'unit', seat: Number.isInteger(step.seat) ? step.seat : null, card: played.card, paid, step };
}
