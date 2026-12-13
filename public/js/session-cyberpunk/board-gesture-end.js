/*
 * LES GESTES DE LA FIN DU TOUR — cyberpunk E9/5.12, la séquence B10 de `cp-anim-kit.html`. Comme
 * `board-gesture-attack.js`, ce module n'appelle PAS la couche d'animation lui-même : `board-gesture.js`, sa seule
 * porte, lui passe `A`, et la recherche d'un emplacement (`find`, son `spotOf()`).
 *
 * Chaque geste joue sur un plateau DÉJÀ PEINT dans l'état d'après, et ne touche que ce que le pas nomme :
 *
 *   - le tour passé (`pass`, la réponse `pass_turn`, 8.9) : la phase END OF TURN s'allume (B10, `A.phase(G, 'end')`) ;
 *   - les déclencheurs de fin de tour (`endTriggers`, 2.13) : chaque carte de `pending` s'illumine (primitive 7), sous
 *     le texte « At the end of your turn » du kit ;
 *   - les effets « this turn » qui finissent (`endEffects`, 2.14) : la Power servie de chaque carte de `expired` bat
 *     une fois (primitive 11) — l'écran ne recompose pas la Power d'avant ;
 *   - le Lag perdu (`loseLag`, 2.15) : sur chaque Unit de `unlagged`, la marque LAG, remise le temps du geste, sort en
 *     lot (primitive 21, `A.lag(…, false)`) ;
 *   - les actions du tour remises (`resetTurn`, ADR 0667) : la carte de `flipped` — la vente du tour, face visible
 *     jusque-là — se retourne sur place (primitive 4) ; sa face est celle que la page peignait avant le pas, gardée
 *     avant de peindre (`keepFlip()`), à son rang servi dans l'Eddies area.
 */

import { plain, say } from './board-html.js';
import { sideOf } from './board-read.js';

/** 8.9 — le tour passé : la phase END OF TURN s'allume. */
export function passed(A, root) {
    return A.phase(root, 'end');
}

/** 2.13 — les déclencheurs « at the end of your turn » : chaque carte servie s'illumine, l'une après l'autre. */
export async function endTriggers(A, root, model, gesture, ctx, find) {
    A.phase(root, 'end');
    for (const id of gesture.cards) {
        const spot = find(root, model, id);
        if (spot) {
            await A.glow(spot, plain(ctx.t, 'gesture.end_of_turn'));
        }
    }
}

/** 2.14 — les effets « this turn » finis : la Power servie des cartes nommées bat une fois. */
export async function endEffects(A, root, model, gesture, find) {
    A.phase(root, 'end');
    const powers = gesture.cards.map((id) => find(root, model, id)?.querySelector('.cp-card__power')).filter(Boolean);
    await Promise.all(powers.map((power) => A.count(power, power.textContent)));
}

/** 2.15 — le Lag perdu : la marque LAG, remise sur chaque Unit servie, sort en lot. */
export async function loseLag(A, root, model, gesture, ctx, find) {
    const spots = gesture.cards.map((id) => find(root, model, id)).filter(Boolean);
    spots.forEach((spot) => A.marks(spot).appendChild(A.frag(`<span class="cp-mark cp-mark--lag">`
        + `${say(ctx.t, 'mark.lag')}</span>`)));
    await A.lag(spots, false);
}

/** Le rang servi d'une carte dans l'Eddies area d'un siège de l'état d'après, ou `null`. */
function eddieRank(model, id) {
    for (const seat of model.seats) {
        const rank = seat.zones.eddies.findIndex((card) => card.id === id);
        if (rank >= 0) {
            return { side: sideOf(model, seat.seat), rank };
        }
    }

    return null;
}

/**
 * Ce que la page peignait avant la remise des actions du tour, gardé avant qu'elle ne peigne l'état d'après : la face
 * de chaque carte de `flipped`, prise à son rang servi dans l'Eddies area, ou `null`.
 *
 * @param {HTMLElement} root
 * @param {{name: string, cards: string[]}|null} gesture
 * @param {object} model l'état d'après, lu
 */
export function keepFlip(root, gesture, model) {
    if (gesture?.name !== 'resetTurn') {
        return null;
    }
    const faces = {};
    gesture.cards.forEach((id) => {
        const at = eddieRank(model, id);
        const spot = at ? root.querySelectorAll(`[data-k="${at.side}-eddies"] .cp-eddies__stack > .cp-spot`)[at.rank]
            : null;
        const face = spot?.querySelector(':scope > .cp-card');
        if (face) {
            faces[id] = face.cloneNode(true);
        }
    });

    return Object.keys(faces).length > 0 ? { faces } : null;
}

/** ADR 0667 — la vente du tour se retourne sur place : sa face d'avant laisse le dos peint. */
export async function resetTurn(A, root, model, gesture, kept, find) {
    await Promise.all(gesture.cards.map(async (id) => {
        const back = find(root, model, id)?.querySelector(':scope > .cp-back');
        const face = kept?.faces?.[id];
        if (!back || !face) {
            return;
        }
        back.replaceWith(face);
        try {
            await A.flip(face, (el) => {
                el.replaceWith(back);

                return back;
            });
        } finally {
            if (face.isConnected) {
                face.replaceWith(back);
            }
        }
    }));
}
