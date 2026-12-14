/*
 * JOUER UN PROGRAM, LU DANS CE QUE LE SERVEUR SERT — cyberpunk E9/5.30, la séquence B5 de `cp-anim-kit.html` (sa seconde
 * moitié : « un Program, au centre de la table — ou par le menu »), ligne 3.7 du document des actions (main → centre →
 * effet → trash). Logique PURE, sans DOM.
 *
 * Deux lectures, et rien de décidé ; le geste du kit tient en un seul trajet, le serveur l'écrit en plusieurs pas :
 *
 *   - `programGestureOf()` nomme le geste quand le pas du rang (`projection.step`) est la RÉPONSE qui a joué une carte
 *     (`played`, fiche E8/2.8) arrivée HORS DE TOUTE ZONE (`played.zone` à `null`, 4.14.2) sans porteur, et que le
 *     catalogue du gabarit dit un Program (`data-cards`, le type imprimé de `played.printed`) — qu'elle vienne du joueur
 *     ou du CPU. La carte se montre au centre sous « Program · N €$ » pendant que les cartes servies dans `paid` se
 *     couchent ; ses effets entrent dans la file que la barre latérale peint (`step.pending`, `projection.effects`,
 *     E9/5.26). Une Unit (sur le field) et un Gear (un porteur) ne sont pas ce geste ;
 *   - `programTrashGestureOf()` nomme le geste quand le pas est le PAS IMPOSÉ qui a fini l'effet d'un Program et l'a
 *     mis au trash (`finish_effect`, `revealed.program.to` = `trash`, 4.14.2) : la carte va du centre au trash, où
 *     l'état d'après la peint. Un Program envoyé ailleurs (sous le deck, 11.15.3 ; sur le deck) n'est pas ce geste.
 *
 * L'identifiant de l'action ne se lit pas ; le montant de l'étiquette est le nombre de cartes que le pas dit avoir
 * payé, jamais le coût imprimé (la forme des 5.7 et 5.8).
 */

/**
 * Le geste du Program joué que nomme un pas servi, ou `null`.
 *
 * @param {object|null} step `projection.step`
 * @param {Record<string, object>} cards le catalogue du gabarit, par slug
 * @returns {{name: 'program', seat: number|null, card: string, printed: string, paid: string[],
 *     pending: number[], step: object}|null}
 */
export function programGestureOf(step, cards) {
    if (!step || typeof step !== 'object' || step.kind !== 'answer') {
        return null;
    }
    const played = step.played;
    if (!played || typeof played !== 'object' || typeof played.card !== 'string' || played.card === '') {
        return null;
    }
    if ((played.zone ?? null) !== null || (played.holder ?? null) !== null
        || cards?.[played.printed]?.type !== 'Program') {
        return null;
    }
    const paid = Array.isArray(step.paid) ? step.paid.filter((id) => typeof id === 'string' && id !== '') : [];
    const pending = Array.isArray(step.pending) ? step.pending.map((one) => one?.effect).filter(Number.isInteger) : [];

    return { name: 'program', seat: Number.isInteger(step.seat) ? step.seat : null, card: played.card,
        printed: played.printed, paid, pending, step };
}

/**
 * Le geste du Program mis au trash une fois son effet fini, ou `null`.
 *
 * @param {object|null} step `projection.step`
 * @returns {{name: 'programTrash', seat: number|null, card: string, printed: string|null, step: object}|null}
 */
export function programTrashGestureOf(step) {
    if (!step || typeof step !== 'object' || step.kind !== 'imposed' || step.step !== 'finish_effect') {
        return null;
    }
    const program = step.revealed?.program;
    if (!program || typeof program.card !== 'string' || program.card === '' || program.to !== 'trash') {
        return null;
    }

    return { name: 'programTrash', seat: Number.isInteger(step.seat) ? step.seat : null, card: program.card,
        printed: typeof program.printed === 'string' ? program.printed : null, step };
}
