/*
 * LE GIG AJUSTÉ — cyberpunk E9/5.34, la fin de la fenêtre d'ajustement de la fiche 3.5 (séquences B11, B15 ; primitives
 * 17 et 20 de `cp-anim.js`). Comme `board-gesture-steal.js`, ce module n'appelle PAS la couche d'animation lui-même :
 * `board-gesture.js`, sa seule porte, lui passe `A`.
 *
 * Le pas qui résout l'instruction d'un verbe des Gigs (`resolve_instruction`, `revealed.gigs`, E8/2.16) sert chaque dé
 * touché, `{die, owner, from, to, before, after}`. Un dé resté dans son Gig area (`from` = `to`) dont la valeur a
 * changé est un ajustement : sur le plateau DÉJÀ PEINT dans l'état d'après, son chiffre reprend la valeur servie
 * `before`, puis le dé bascule sur place jusqu'à la valeur servie `after` (17), et le Street Cred de ce Gig area bat
 * (20), la couche relisant les dés peints. Aucune valeur n'est calculée ici : les deux sont servies.
 */

import { sideOf } from './board-read.js';

const gigIn = (scope, id) => scope?.querySelector(`.cp-die[data-die="${CSS.escape(id)}"]`)?.closest('.cp-gig') ?? null;

/** Les dés qu'un pas a ajustés sur place, servis ; `[]` pour tout autre pas. */
function adjustedOf(step) {
    const gigs = step?.kind === 'imposed' && step.step === 'resolve_instruction' ? step.revealed?.gigs : null;

    return (Array.isArray(gigs) ? gigs : []).filter((one) => typeof one?.die === 'string' && one.from === one.to
        && typeof one.to === 'string' && Number.isInteger(one.before) && Number.isInteger(one.after)
        && one.before !== one.after);
}

/** Le geste du pas qui a ajusté un Gig, ou `null`. */
export function adjustGestureOf(step) {
    const gigs = adjustedOf(step);

    return gigs.length === 0 ? null : { name: 'adjust', seat: Number.isInteger(step.seat) ? step.seat : null, step,
        gigs };
}

/**
 * B11 — chaque dé ajusté change de valeur sur place, puis le Street Cred de son Gig area suit.
 *
 * @param {object} A la couche d'animation
 * @param {HTMLElement} root
 * @param {object} model l'état d'après
 * @param {{gigs: object[]}} gesture
 */
export async function adjust(A, root, model, gesture) {
    for (const one of gesture.gigs) {
        const gig = gigIn(root, one.die);
        const value = gig?.querySelector('.cp-die__v');
        const seat = /^s(\d+)-gig$/.exec(one.to);
        if (!gig || !value || !seat) {
            continue;
        }
        value.textContent = String(one.before);
        await A.dieValue(gig, one.after);
        const side = sideOf(model, Number(seat[1]));
        const row = root.querySelector(`.cp-cred__row[data-seat="${side}"]`);
        const area = root.querySelector(`[data-k="${side}-gigs"]`);
        if (row && area) {
            await A.cred(row, area);
        }
    }
}
