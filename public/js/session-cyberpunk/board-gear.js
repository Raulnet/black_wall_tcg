/*
 * JOUER UN GEAR, LU DANS CE QUE LE SERVEUR SERT — cyberpunk E9/5.8, la séquence B5 de `cp-anim-kit.html` (sa première
 * moitié, le chemin du menu). Logique PURE, sans DOM.
 *
 * Une seule lecture, et rien de décidé : `gearGestureOf()` nomme le geste quand le pas du rang (`projection.step`) est
 * la réponse qui a joué une carte (`played`, fiche E8/2.8) arrivée ÉQUIPÉE à un porteur (`played.holder`, l'identité
 * servie de l'Unit ou de la Legend face visible qui la reçoit, 4.10) — qu'elle vienne du joueur ou du CPU. Seul un Gear
 * a un porteur : une Unit et une Legend jouées au field arrivent sans (`board-unit.js` nomme la première), un Program va
 * au trash. L'identifiant de l'action ne se lit pas : le porteur est celui que `played` sert.
 *
 * Ce que le geste montre est servi : les cartes qui ont payé (`paid`, dans l'ordre servi, nommées par leur place quand
 * le siège ne les voit pas), le Gear peint sous son porteur dans l'état d'après (`board…bodies[].gears`), et la Power du
 * porteur telle que `board` la sert (`step.powers.holder` en est la même lecture, fiche E8/4.6). Le montant de
 * l'étiquette (« Gear · N €$ ») est le nombre de cartes que le pas dit avoir payé, jamais le coût imprimé. E9/5.19 : la
 * Power du porteur AVANT le Gear est celle que le pas sert (`step.powers.holderBefore`, `before`), d'où la Power bat
 * vers celle d'après ; sans elle, `null`, et la Power bat sans écart.
 */

/**
 * Le geste du Gear joué que nomme un pas servi, ou `null`.
 *
 * @param {object|null} step `projection.step`
 * @returns {{name: 'gear', seat: number|null, card: string, holder: string, paid: string[], before: number|null,
 *     step: object}|null}
 */
export function gearGestureOf(step) {
    if (!step || typeof step !== 'object' || step.kind !== 'answer') {
        return null;
    }
    const played = step.played;
    if (!played || typeof played !== 'object' || typeof played.card !== 'string' || played.card === '') {
        return null;
    }
    if (typeof played.holder !== 'string' || played.holder === '') {
        return null;
    }
    const paid = Array.isArray(step.paid) ? step.paid.filter((id) => typeof id === 'string' && id !== '') : [];

    return { name: 'gear', seat: Number.isInteger(step.seat) ? step.seat : null, card: played.card,
        holder: played.holder, paid,
        before: Number.isInteger(step.powers?.holderBefore) ? step.powers.holderBefore : null, step };
}
