/*
 * ATTAQUER UNE UNIT, LU DANS CE QUE LE SERVEUR SERT — cyberpunk E9/5.9, la séquence B6 de `cp-anim-kit.html`. Logique
 * PURE, sans DOM.
 *
 * Une attaque sur une Unit est servie en QUATRE pas (fiche E8/2.9), chacun peint dans son ordre par le lecteur de pas :
 *
 *   1. la réponse `attack` (9.3) : le pas sert `attack` (`{attacker, target}`) et `powers` ; `attackGestureOf()`
 *      nomme le geste de la déclaration, que la cible soit une Unit ou un Gig area (`s{n}-gig`, E9/5.10 : la suite
 *      de cette attaque-là est le Steal, `board-steal.js`) ;
 *   2. le pas imposé `open_react_step` (9.6, 9.7) : la demande `react` posée au défenseur ; `reactGestureOf()` nomme le
 *      seul geste que cette fiche en peint, l'étape écrite après MAIN (« Attaque › React ») — la React Step elle-même,
 *      ses réponses et leur geste, sont la fiche 5.11 ;
 *   3. la réponse à `react` (`end_react_step`, `next: fight`) : aucun geste ici (5.11), le repeint de l'état servi ;
 *   4. le pas imposé `fight` (9.16, 11.4, 11.6) : il sert `revealed.powers` (`attacker`, `defender`), `revealed.losers`
 *      et `revealed.defeated` (`{card, zone, gears}`) ; `fightGestureOf()` nomme le choc et les défaites. Qui gagne,
 *      qui perd, qui est vaincu et où il va sont LUS : l'écran ne compare aucune Power. L'attaquant et la cible sont
 *      ceux que le pas sert (`step.fought`, `{attacker, target}`, E9/5.19) — l'attaque est finie dans le même pas
 *      (9.17), l'état n'en sert plus : l'écran ne les reprend plus du rang d'avant, et une page ouverte sur le fight
 *      les lit comme une autre ; sans `fought`, `null`.
 *
 * L'identifiant de l'action ne se lit pas : l'attaquant et la cible sont ceux que le pas sert.
 */

/** Une cible qui est un Gig area, dans le vocabulaire du plugin (`s1-gig`) : son attaque finit par un Steal. */
const GIG_AREA = /^s\d+-gig$/;

const seatOf = (step) => (Number.isInteger(step.seat) ? step.seat : null);

const ids = (value) => (Array.isArray(value) ? value.filter((id) => typeof id === 'string' && id !== '') : []);

/**
 * Le geste de la déclaration d'une attaque que nomme un pas servi, ou `null` ; la cible est une Unit ou un Gig area.
 *
 * @param {object|null} step `projection.step`
 * @returns {{name: 'attack', seat: number|null, attacker: string, target: string, step: object}|null}
 */
export function attackGestureOf(step) {
    if (!step || typeof step !== 'object' || step.kind !== 'answer') {
        return null;
    }
    const attacker = step.attack?.attacker;
    const target = step.attack?.target;
    if (typeof attacker !== 'string' || attacker === '' || typeof target !== 'string' || target === '') {
        return null;
    }

    return { name: 'attack', seat: seatOf(step), attacker, target, step };
}

/**
 * L'ouverture de la React Step que nomme un pas servi, ou `null` : seule son étape s'écrit ici (5.11 fait le reste).
 *
 * @param {object|null} step
 * @returns {{name: 'react', seat: number|null, step: object}|null}
 */
export function reactGestureOf(step) {
    if (!step || typeof step !== 'object' || step.kind !== 'imposed' || step.step !== 'open_react_step') {
        return null;
    }

    return { name: 'react', seat: seatOf(step), step };
}

/**
 * Le Fight que nomme un pas servi, ou `null` : les Power servies, les perdants servis, les vaincus et leur zone servis,
 * l'attaquant et la cible que le pas sert (`step.fought`).
 *
 * @param {object|null} step
 * @returns {{name: 'fight', seat: number|null, attacker: string|null, defender: string|null,
 *     powers: {attacker: number|null, defender: number|null}, losers: string[],
 *     defeated: {card: string, zone: string|null}[], step: object}|null}
 */
export function fightGestureOf(step) {
    if (!step || typeof step !== 'object' || step.kind !== 'imposed' || step.step !== 'fight') {
        return null;
    }
    const revealed = step.revealed && typeof step.revealed === 'object' ? step.revealed : {};
    const power = (value) => (Number.isInteger(value) ? value : null);
    const defeated = (Array.isArray(revealed.defeated) ? revealed.defeated : [])
        .filter((one) => typeof one?.card === 'string' && one.card !== '')
        .map((one) => ({ card: one.card, zone: typeof one.zone === 'string' ? one.zone : null }));
    const fought = step.fought && typeof step.fought === 'object' ? step.fought : {};
    const attacker = typeof fought.attacker === 'string' && fought.attacker !== '' ? fought.attacker : null;
    const defender = typeof fought.target === 'string' && !GIG_AREA.test(fought.target) ? fought.target : null;

    return { name: 'fight', seat: seatOf(step), attacker, defender,
        powers: { attacker: power(revealed.powers?.attacker), defender: power(revealed.powers?.defender) },
        losers: ids(revealed.losers), defeated, step };
}

/** La cible est-elle un Gig area (`s1-gig`) et non une Unit ? */
export function isGigArea(target) {
    return typeof target === 'string' && GIG_AREA.test(target);
}

/**
 * Ce que le choc écrit sous un combattant : le perdant servi perd, l'autre gagne — lu dans `losers`, jamais comparé.
 *
 * @param {string[]} losers
 * @param {string|null} id
 * @returns {'win'|'lose'}
 */
export function outcomeOf(losers, id) {
    return id !== null && losers.includes(id) ? 'lose' : 'win';
}
