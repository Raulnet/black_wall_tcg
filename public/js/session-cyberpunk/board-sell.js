/*
 * SELL FOR TURN, LU DANS CE QUE LE SERVEUR SERT — cyberpunk E9/5.5, la séquence B4 de `cp-anim-kit.html` (sa première
 * moitié). Logique PURE, sans DOM.
 *
 * Une seule lecture, et rien de décidé : `sellGestureOf()` nomme le geste de la vente quand le pas du rang
 * (`projection.step`) est la réponse qui a vendu une carte — `sold`, l'identité de la carte vendue, que le serveur sert
 * sur la réponse `sell_for_turn` (fiche E8/2.7), qu'elle vienne du joueur ou du CPU. La carte est alors peinte dans
 * l'Eddies area du vendeur, FACE VISIBLE (ADR 0667 : elle ne se retourne qu'à la fin du tour de son joueur), et le
 * nombre d'Eddies peint est celui que le plateau sert (`board-eddies.js`) : l'écran n'ajoute aucun « +1 ».
 */

/**
 * Le geste de la vente que nomme un pas servi, ou `null`.
 *
 * @param {object|null} step `projection.step`
 * @returns {{name: 'sell', seat: number|null, card: string, step: object}|null}
 */
export function sellGestureOf(step) {
    if (!step || typeof step !== 'object' || step.kind !== 'answer') {
        return null;
    }
    if (typeof step.sold !== 'string' || step.sold === '') {
        return null;
    }

    return { name: 'sell', seat: Number.isInteger(step.seat) ? step.seat : null, card: step.sold, step };
}
