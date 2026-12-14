/*
 * ACTIVER UN EFFET, LU DANS CE QUE LE SERVEUR SERT — cyberpunk E9/5.37, la ligne 3.12 du document des actions (« la
 * carte s'illumine ; coût puis effet »). Logique PURE, sans DOM.
 *
 * Une seule lecture, et rien de décidé : `activateGestureOf()` nomme le geste quand le pas du rang
 * (`projection.step`) est la RÉPONSE qui a activé un effet — `activated` `{effect, card, printed, line}`, que le
 * serveur sert sur la réponse `activate` (règle 10.18) —, qu'elle vienne du joueur ou du CPU, et quelle que soit la
 * zone de la source : une carte du field, un Gear équipé, une Legend face visible du Legends area. Ce qui a payé est
 * `paid`, dans l'ordre servi : la source elle-même quand son coût la dépense (`{Spend}`), des Eddies quand il coûte
 * des €$, une carte cachée nommée par sa place. L'effet activé entre dans la file que la barre latérale peint
 * (`projection.effects`, E9/5.26) ; l'écran ne le compose pas. L'identifiant de l'action ne se lit pas.
 */

/**
 * Le geste de l'effet activé que nomme un pas servi, ou `null`.
 *
 * @param {object|null} step `projection.step`
 * @returns {{name: 'activate', seat: number|null, card: string, printed: string|null, effect: number|null,
 *     paid: string[], step: object}|null}
 */
export function activateGestureOf(step) {
    if (!step || typeof step !== 'object' || step.kind !== 'answer') {
        return null;
    }
    const activated = step.activated;
    if (!activated || typeof activated !== 'object' || typeof activated.card !== 'string' || activated.card === '') {
        return null;
    }
    const paid = Array.isArray(step.paid) ? step.paid.filter((id) => typeof id === 'string' && id !== '') : [];

    return { name: 'activate', seat: Number.isInteger(step.seat) ? step.seat : null, card: activated.card,
        printed: typeof activated.printed === 'string' ? activated.printed : null,
        effect: Number.isInteger(activated.effect) ? activated.effect : null, paid, step };
}
