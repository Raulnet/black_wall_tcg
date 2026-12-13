/*
 * L'OVERTIME, LU DANS CE QUE LE SERVEUR SERT — cyberpunk E9/5.15 (`cp-anim-kit.html`, 2.16 et 7.2 : la bannière
 * « Overtime », primitive 14). Logique PURE, sans DOM.
 *
 * La forme est celle que Raulnet a tranchée le 2026-12-13 : un bandeau « OVERTIME » passe au centre au pas qui l'ouvre,
 * puis la barre du tour garde un état allumé jusqu'à la fin de la partie (`board-turn.js`). Rien n'est déduit : le pas
 * qui ouvre l'overtime est celui que le moteur sert (`begin_overtime`, 8.17), l'état allumé est `state.overtime` servi,
 * et le compte des Gigs que le bandeau redit est celui que le pas révèle (`revealed.gigs`, un compte par siège, 1.11.2).
 * L'écran ne compte aucun tour ni aucun Gig. Le pas qui ouvre l'overtime ET le gagne (sept Gigs déjà là) porte `ended` :
 * c'est alors le geste de la fin (`board-end.js`) qui le joue, appelé avant celui-ci.
 *
 * Le Steal qui gagne en overtime (1.11) est un pas `steal` qui porte `ended` : `stealWonGestureOf()` le nomme pour que
 * le vol servi se joue (B8, `revealed.stolen`) AVANT la bannière de fin qui reste (B14) — lu seul par la fin, le pas ne
 * montrerait pas le dé qui fait gagner.
 */

import { endGestureOf } from './board-end.js';
import { stealGestureOf } from './board-steal.js';

/** Le pas imposé qui ouvre l'overtime, dans le vocabulaire fermé du plugin (8.17, 1.11.1). */
export const BEGIN_OVERTIME = 'begin_overtime';

/**
 * Le geste du pas qui ouvre l'overtime, ou `null`.
 *
 * @param {object|null} step `projection.step`
 * @returns {{name: string, seat: number|null, step: object}|null}
 */
export function overtimeGestureOf(step) {
    if (!step || typeof step !== 'object' || step.kind !== 'imposed' || step.step !== BEGIN_OVERTIME) {
        return null;
    }

    return { name: 'overtime', seat: Number.isInteger(step.seat) ? step.seat : null, step };
}

/**
 * Le Steal qui écrit la fin (`steal` + `ended`) : le vol, puis la fin ; `null` pour tout autre pas.
 *
 * @param {object|null} step `projection.step`
 * @returns {{name: string, seat: number|null, stolen: object[], step: object, count: boolean}|null}
 */
export function stealWonGestureOf(step) {
    const stolen = stealGestureOf(step);
    const end = endGestureOf(step);

    return stolen && end ? { ...end, ...stolen, name: 'stealWon', count: false } : null;
}

/** La partie est-elle en overtime ? `state.overtime` servi, et lui seul. */
export function inOvertime(model) {
    return model?.overtime === true;
}

/**
 * Le compte des Gigs que le pas d'overtime révèle, du côté du siège qui regarde (`p1`) et de l'autre (`p2`), ou `null`
 * s'il n'est pas servi. Recopié, jamais compté.
 *
 * @param {object} model le modèle de `readBoard()`
 * @param {object|null} step
 * @returns {{p1: number, p2: number}|null}
 */
export function overtimeGigsOf(model, step) {
    const gigs = step?.revealed?.gigs;
    const at = (seat) => (Array.isArray(gigs) || (gigs && typeof gigs === 'object') ? gigs[seat] : undefined);
    const p1 = at(model.bottom);
    const p2 = at(model.top);

    return Number.isInteger(p1) && Number.isInteger(p2) ? { p1, p2 } : null;
}
