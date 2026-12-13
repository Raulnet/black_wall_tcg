/*
 * LE FIXER AREA D'UN SIÈGE — cyberpunk E9/3.1 (`cp-board-zones.md`, 5.10, 7.8.1). Logique PURE, sans DOM.
 *
 * Les six emplacements de l'épreuve, d20 en haut et d4 en bas ; un dé que l'état sert dans le Fixer area est posé,
 * les autres sont des emplacements vides (`is-gone`). Un dé du Fixer area n'a pas de valeur à lire (5.10.3) : il porte
 * sa forme.
 */

import { say } from './board-html.js';
import { FIXER_ORDER, dieHtml, sides } from './board-die.js';
import { zoneHtml } from './board-spot.js';

/** @param {object} seat @param {string} side @param {object} ctx */
export function fixerZoneHtml(seat, side, ctx) {
    const present = new Set(seat.zones.fixer.map((die) => sides(die.shape)));
    const dice = FIXER_ORDER.map((n) => dieHtml(n, null, present.has(n) ? '' : 'is-gone',
        say(ctx.t, 'die.fixer', { d: `d${n}` }))).join('');

    return zoneHtml({ cls: 'cp-fixer', k: `${side}-fixer`, tag: say(ctx.t, 'zone.fixer'),
        title: say(ctx.t, `zone.fixer_${side}`), at: 'bottom' }, dice);
}
