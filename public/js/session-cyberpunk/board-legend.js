/*
 * UNE LEGEND AU FIELD, ET SA DÉFAITE HORS DU JEU, LUES DANS CE QUE LE SERVEUR SERT — cyberpunk E9/5.38, la séquence B13
 * de `cp-anim-kit.html` ({Go Solo}, puis retrait du jeu). Logique PURE, sans DOM.
 *
 * Deux lectures, et rien de décidé :
 *
 *   - `legendGestureOf()` nomme le geste quand le pas du rang est la réponse qui a joué une carte (`played`, fiche
 *     E8/2.8) arrivée SUR LE FIELD, sans porteur, et que le catalogue du gabarit dit une Legend (`data-cards`, le type
 *     imprimé de `played.printed`) : `play_legend` et `go_solo` servent la même forme (`CyberpunkStepView`), et
 *     l'identifiant de l'action ne se lit pas. Ce qui distingue {Go Solo} à l'écran est servi par le plateau
 *     (`bodies[].goSolo`, le badge « GO SOLO · PEUT ATTAQUER », et `legendsAway`, la place qu'elle a laissée) ;
 *   - `defeatGestureOf()` nomme le geste quand le pas est l'instruction `defeat` d'un effet résolue
 *     (`resolve_instruction`, `revealed.verb` = `defeat`) et qu'elle sert des vaincus (`revealed.defeated`, chacun
 *     `{card, zone, seat}`) : chacun va où le pas le dit, son trash ou le Removed from game (`zone: removed`, 4.4.1).
 */

const ids = (value) => (Array.isArray(value) ? value.filter((id) => typeof id === 'string' && id !== '') : []);

/**
 * Le geste de la Legend jouée au field que nomme un pas servi, ou `null`.
 *
 * @param {object|null} step `projection.step`
 * @param {Record<string, object>} cards le catalogue du gabarit, par slug
 * @returns {{name: 'legend', seat: number|null, card: string, paid: string[], step: object}|null}
 */
export function legendGestureOf(step, cards) {
    if (!step || typeof step !== 'object' || step.kind !== 'answer') {
        return null;
    }
    const played = step.played;
    if (!played || typeof played !== 'object' || typeof played.card !== 'string' || played.card === '') {
        return null;
    }
    if (played.zone !== 'field' || (played.holder ?? null) !== null || cards?.[played.printed]?.type !== 'Legend') {
        return null;
    }

    return { name: 'legend', seat: Number.isInteger(step.seat) ? step.seat : null, card: played.card,
        paid: ids(step.paid), step };
}

/**
 * Le geste des vaincus d'un effet que nomme un pas servi, ou `null`.
 *
 * @param {object|null} step `projection.step`
 * @returns {{name: 'defeat', seat: number|null, defeated: {card: string, zone: string|null, seat: number|null}[],
 *     step: object}|null}
 */
export function defeatGestureOf(step) {
    if (!step || typeof step !== 'object' || step.kind !== 'imposed' || step.step !== 'resolve_instruction') {
        return null;
    }
    const revealed = step.revealed && typeof step.revealed === 'object' ? step.revealed : {};
    if (revealed.verb !== 'defeat') {
        return null;
    }
    const defeated = (Array.isArray(revealed.defeated) ? revealed.defeated : [])
        .filter((one) => typeof one?.card === 'string' && one.card !== '')
        .map((one) => ({ card: one.card, zone: typeof one.zone === 'string' ? one.zone : null,
            seat: Number.isInteger(one.seat) ? one.seat : null }));
    if (defeated.length === 0) {
        return null;
    }

    return { name: 'defeat', seat: Number.isInteger(step.seat) ? step.seat : null, defeated, step };
}
