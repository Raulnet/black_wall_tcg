/*
 * LE FIELD D'UN SIÈGE — cyberpunk E9/3.1 (`cp-board-zones.md`, 5.6). Logique PURE, sans DOM.
 *
 * Ses cartes dans l'ordre que l'état sert, chacune dans son emplacement (`bodySpotHtml`) : une Unit ou une Legend face
 * visible avec sa Power courante, son orientation, son Lag et ses Gears tels que `board` les sert ; une carte face
 * cachée de dos (ADR 0682). Un Gear équipé (`equippedTo`) ne prend pas d'emplacement : il est dessiné sous sa carte.
 */

import { say } from './board-html.js';
import { bodySpotHtml, zoneHtml } from './board-spot.js';

/**
 * @param {object} seat le siège lu (`readBoard`)
 * @param {string} side `p1` (en bas) ou `p2` (en haut)
 * @param {object} ctx `{cards, t}`
 */
export function fieldZoneHtml(seat, side, ctx) {
    const area = seat.zones.field;
    const spots = area.filter((card) => !card.equippedTo).map((card) => bodySpotHtml(card, seat, area, ctx)).join('');

    return zoneHtml({ cls: 'cp-field', k: `${side}-field`, tag: say(ctx.t, 'zone.field'),
        title: say(ctx.t, `zone.field_${side}`), at: 'top' }, spots);
}
