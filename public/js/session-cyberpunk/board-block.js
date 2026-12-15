/*
 * LE BLOCAGE, LU DANS LE PAS SERVI — cyberpunk E9/5.28 (règles 9.9, 9.9.1, 11.28 ; ligne 4.2.3 de
 * `cp-board-actions-animations.md`, séquence B7 de `cp-anim-scenes.js`). Logique PURE, sans DOM.
 *
 * La réponse `block` du défenseur est servie comme un pas `answer` de la demande `react` qui porte `blocked` —
 * `{unit, attacker, from}` (`CyberpunkStepView`, E8/2.22) : l'Unit dépensée qui devient la cible, l'attaquant, et la
 * cible d'avant (une Unit, ou le Gig area visé, `s{n}-gig`). `blockGestureOf()` le nomme ; rien n'est déduit de
 * l'identifiant de l'offre ni d'une comparaison entre deux états.
 */

const idOf = (value) => (typeof value === 'string' && value !== '' ? value : null);

/**
 * Le blocage que nomme un pas servi, ou `null`.
 *
 * @param {object|null} step `projection.step`
 * @returns {{name: 'block', seat: number|null, unit: string, attacker: string|null, from: string|null,
 *     step: object}|null}
 */
export function blockGestureOf(step) {
    const blocked = step?.blocked;
    if (!step || typeof step !== 'object' || step.kind !== 'answer' || step.request !== 'react'
        || !blocked || typeof blocked !== 'object' || idOf(blocked.unit) === null) {
        return null;
    }

    return { name: 'block', seat: Number.isInteger(step.seat) ? step.seat : null, unit: blocked.unit,
        attacker: idOf(blocked.attacker), from: idOf(blocked.from), step };
}
