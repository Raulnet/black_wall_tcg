/*
 * CALL A LEGEND, LU DANS CE QUE LE SERVEUR SERT — cyberpunk E9/5.6, la séquence B4 de `cp-anim-kit.html` (sa seconde
 * moitié). Logique PURE, sans DOM.
 *
 * Une seule lecture, et rien de décidé : `callGestureOf()` nomme le geste quand le pas du rang (`projection.step`) est
 * la réponse qui a appelé une Legend — `called` `{card, state}`, la Legend retournée face visible, que le serveur sert
 * sur la réponse `call_legend` (fiche E8/2.7) —, qu'elle vienne du joueur ou du CPU. La Legend est alors peinte face
 * visible dans le Legends area de son joueur, à sa place et dans son orientation servies (11.14.1.3) ; ce qui a payé
 * est `paid`, dans l'ordre servi, une carte cachée nommée par sa place. L'identifiant de l'action ne se lit pas : il
 * nomme une place, `called.card` l'identité.
 */

/**
 * Le geste de la Legend appelée que nomme un pas servi, ou `null`.
 *
 * @param {object|null} step `projection.step`
 * @returns {{name: 'call', seat: number|null, card: string, paid: string[], step: object}|null}
 */
export function callGestureOf(step) {
    if (!step || typeof step !== 'object' || step.kind !== 'answer') {
        return null;
    }
    const called = step.called;
    if (!called || typeof called !== 'object' || typeof called.card !== 'string' || called.card === '') {
        return null;
    }
    const paid = Array.isArray(step.paid) ? step.paid.filter((id) => typeof id === 'string' && id !== '') : [];

    return { name: 'call', seat: Number.isInteger(step.seat) ? step.seat : null, card: called.card, paid, step };
}
