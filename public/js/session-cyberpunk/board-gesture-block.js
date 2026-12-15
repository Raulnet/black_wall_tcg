/*
 * LE GESTE DU BLOCAGE — cyberpunk E9/5.28, la séquence B7 de `cp-anim-kit.html` (ligne 4.2.3, primitives 3, 8 et 12).
 * Comme `board-gesture-react.js`, ce module n'appelle PAS la couche d'animation lui-même : `board-gesture.js`, sa
 * seule porte, lui passe `A`.
 *
 * Il joue sur un plateau DÉJÀ PEINT dans l'état d'après (`blocked` servi par le pas, `board-block.js`) : l'Unit qui
 * bloque (peinte dépensée) se dépense, la flèche de l'attaque se rétracte pendant que la marque « CIBLE » de l'ancienne
 * cible se retire (gardée avant de peindre, `keepBlock()` ; un Gig area visé n'en a pas, B8), puis la flèche se
 * retrace de l'attaquant à l'Unit, et sa marque entre, « CIBLE · BLOCKER » comme le kit — le temps du geste : l'état
 * ne sert pas qu'une cible a bloqué, le repeint suivant la dit « CIBLE ».
 */

import { plain } from './board-html.js';
import { sideOf } from './board-read.js';
import { instanceOf } from './board-menu.js';
import { holdArrow, retractArrow } from './board-gesture-attack.js';

const cardIn = (root, id) => root.querySelector(`[data-k="play"] .cp-card[data-id="${CSS.escape(id)}"]`);

/**
 * La marque « CIBLE » de la cible d'avant, gardée avant que la page ne peigne l'état d'après, ou `null`.
 *
 * @param {HTMLElement} root
 * @param {{name: string, from?: string|null}|null} gesture
 */
export function keepBlock(root, gesture) {
    if (gesture?.name !== 'block' || !gesture.from) {
        return null;
    }
    const mark = cardIn(root, gesture.from)?.closest('.cp-spot')?.querySelector('[data-attack-mark="target"]');

    return mark ? { mark: mark.cloneNode(true) } : null;
}

/** La marque de l'ancienne cible, reposée sur elle le temps de se retirer (primitive 12). */
function dropMark(A, root, gesture, kept) {
    const card = kept?.mark && gesture.from ? cardIn(root, gesture.from) : null;
    if (!card) {
        return Promise.resolve();
    }
    A.marks(card).appendChild(kept.mark);

    return A.badge(card, '', kept.mark, false);
}

/**
 * B7, 4.2.3 — {Blocker} : l'Unit se dépense, la flèche se retire puis se redirige sur elle, « CIBLE · BLOCKER ».
 *
 * @param {object} A
 * @param {HTMLElement} root
 * @param {object} model l'état d'après, lu
 * @param {{unit: string, attacker: string|null, from: string|null}} gesture
 * @param {{mark?: HTMLElement}|null} kept
 * @param {{t: object}} ctx
 */
export async function block(A, root, model, gesture, kept, ctx) {
    const unit = cardIn(root, gesture.unit);
    if (!unit) {
        return;
    }
    const spot = unit.closest('.cp-spot');
    const mark = spot?.querySelector('[data-attack-mark="target"]') ?? null;
    const spent = spot?.classList.contains('is-spent') ?? false;
    mark?.classList.add('cp-landing');
    spot?.classList.remove('is-spent');
    try {
        if (spot && spent) {
            await A.spend(spot, true);
        }
        await Promise.all([retractArrow(), dropMark(A, root, gesture, kept)]);
        const seat = instanceOf(model, gesture.attacker ?? model.attack?.attacker)?.seat?.seat;
        await holdArrow(A, root, model, Number.isInteger(seat) ? sideOf(model, seat) : null, null);
        if (mark) {
            mark.textContent = plain(ctx.t, 'mark.target_blocker');
            mark.classList.remove('cp-landing');
            await A.anim(mark, [{ opacity: 0, transform: 'translateY(-8px) scale(1.3)' },
                { opacity: 1, transform: 'none' }], A.t(root, '--ca-t-mark'));
        }
    } finally {
        mark?.classList.remove('cp-landing');
        if (spent) {
            spot?.classList.add('is-spent');
        }
    }
}
