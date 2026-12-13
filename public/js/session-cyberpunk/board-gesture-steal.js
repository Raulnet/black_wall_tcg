/*
 * LES GESTES DU STEAL — cyberpunk E9/5.10, la séquence B8 de `cp-anim-kit.html`. Comme `board-gesture-attack.js`, ce
 * module n'appelle PAS la couche d'animation lui-même : `board-gesture.js`, sa seule porte, lui passe `A`.
 *
 * L'attaque d'un Gig area se déclare par le geste de la déclaration (`declare()`, la flèche va de l'attaquant au Gig
 * area visé) ; la React Step est celle du Fight. Ce module joue la suite, sur un plateau DÉJÀ PEINT dans l'état
 * d'après :
 *
 *   - l'ouverture du Steal Step (`stealOpen`, 4.4.2) : l'étape « Attaque › Steal » et la marque « VOL n » sur
 *     l'attaquant, `n` le nombre de Gigs à voler SERVI (`revealed.steals`) — elle ne vit que le rang où il est servi ;
 *   - la demande `steal` posée au joueur (4.4.3) : les Gigs que l'offre désigne s'entourent (`offerSteal`), un clic en
 *     choisit un (la page) ;
 *   - le vol (`steal`, 4.4.5, puis 4.5.1) : les dés servis (`revealed.stolen`) passent ensemble dans le Gig area du
 *     joueur qui vole, leur valeur et la couleur de leur propriétaire gardées ; les deux Street Cred servis battent ;
 *     la flèche se rétracte et la marque « ATTAQUE » tombe. Les dés ont déjà changé de zone dans l'état d'après : la
 *     page garde, avant de peindre, la bande des Gigs qu'elle peignait (`keepSteal()`), le geste la repose le temps du
 *     trajet, puis rend au DOM exactement la bande que l'état d'après a peinte.
 */

import { plain } from './board-html.js';
import { sideOf } from './board-read.js';
import { retractArrow } from './board-gesture-attack.js';

const cardIn = (scope, id) => scope?.querySelector(`.cp-card[data-id="${CSS.escape(id)}"]`) ?? null;

const gigIn = (scope, id) => scope?.querySelector(`.cp-die[data-die="${CSS.escape(id)}"]`)?.closest('.cp-gig') ?? null;

function crumb(A, root, ctx) {
    A.phase(root, 'main', plain(ctx.t, 'crumb.steal'));
}

/**
 * B8, 4.4.2 — le Steal Step ouvert : son étape, et la marque du nombre de Gigs à voler servi sur l'attaquant.
 *
 * @param {object} A
 * @param {HTMLElement} root
 * @param {object} model l'état d'après, lu
 * @param {{steals: number|null}} gesture
 * @param {{t: object}} ctx
 */
export async function stealOpen(A, root, model, gesture, ctx) {
    crumb(A, root, ctx);
    const attacker = model.attack ? cardIn(root.querySelector('[data-k="play"]'), model.attack.attacker) : null;
    if (attacker && gesture.steals !== null) {
        const mark = await A.badge(attacker, 'atk', plain(ctx.t, 'mark.steals', { n: gesture.steals }), true);
        mark?.setAttribute('data-steal-mark', '');
    }
}

/** 4.4.3 — les Gigs offerts au vol s'entourent l'un après l'autre, dans l'ordre servi. */
export function offerSteal(A, root, gigs, ctx) {
    crumb(A, root, ctx);

    return A.offer(gigs);
}

/**
 * Ce que la page peignait avant le vol, gardé avant qu'elle ne peigne l'état d'après : la bande des Gigs (les deux Gig
 * areas et le Street Cred) et la marque « ATTAQUE » de l'attaquant que l'état du rang d'avant servait.
 *
 * @param {HTMLElement} root
 * @param {{name: string}|null} gesture
 * @param {object|null} before le modèle du rang d'avant
 */
export function keepSteal(root, gesture, before) {
    if (gesture?.name !== 'steal') {
        return null;
    }
    const band = root.querySelector('[data-gigs-band]')?.cloneNode(true) ?? null;
    const attacker = before?.attack?.attacker ?? null;
    const mark = attacker === null ? null
        : cardIn(root, attacker)?.closest('.cp-spot')?.querySelector('[data-attack-mark="attacker"]');

    return { band, attacker, mark: mark?.cloneNode(true) ?? null };
}

/** 4.4.5 — les dés servis, reposés dans la bande d'avant, passent ensemble dans le Gig area du joueur qui vole. */
async function move(A, band, side, stolen) {
    const other = side === 'p1' ? 'p2' : 'p1';
    const dest = band.querySelector(`[data-k="${side}-gigs"] .cp-gigs__set`);
    const gigs = stolen.map((one) => gigIn(band.querySelector(`[data-k="${other}-gigs"]`), one.die)).filter(Boolean);
    if (!dest || gigs.length === 0) {
        return;
    }
    gigs.forEach((gig) => gig.classList.add('ca-picked'));
    await A.dieMove(gigs, dest);
}

/** Les deux Street Cred, tels que l'état d'après les sert, battent une fois (rien n'est recompté). */
function pulseCred(A, root) {
    return Promise.all([...root.querySelectorAll('[data-k="cred"] .cp-cred__v')]
        .map((value) => A.value(value, value.textContent, { html: value.innerHTML, delta: false })));
}

/**
 * B8, 4.4.5 puis 4.5.1 — le vol : les dés servis passent dans le Gig area du joueur qui vole, les Street Cred servis
 * battent, la flèche se rétracte et la marque « ATTAQUE » tombe ; le DOM rendu est celui que l'état d'après a peint.
 *
 * @param {object} A
 * @param {HTMLElement} root
 * @param {object} model
 * @param {{seat: number|null, stolen: {die: string}[]}} gesture le vol lu (`stealGestureOf()`)
 * @param {{band: HTMLElement|null, attacker: string|null, mark: HTMLElement|null}|null} kept
 * @param {{t: object}} ctx
 */
export async function steal(A, root, model, gesture, kept, ctx) {
    crumb(A, root, ctx);
    const after = root.querySelector('[data-gigs-band]');
    const carrier = kept?.attacker ? cardIn(root, kept.attacker) : null;
    const mark = carrier && kept.mark ? A.marks(carrier).appendChild(kept.mark) : null;
    if (after && kept?.band && gesture.seat !== null) {
        after.replaceWith(kept.band);
        try {
            await move(A, kept.band, sideOf(model, gesture.seat), gesture.stolen);
        } finally {
            kept.band.replaceWith(after);
        }
        await pulseCred(A, root);
    }
    await Promise.all([retractArrow(), mark ? A.badge(carrier, '', mark, false) : null]);
    A.phase(root, 'main');
}
