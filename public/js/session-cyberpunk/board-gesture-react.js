/*
 * LES GESTES DE LA REACT STEP — cyberpunk E9/5.11, la fenêtre de réaction de `cp-anim-kit.html` (B6, B8 côté adverse ;
 * B7 côté joueur ; primitive 24). Comme `board-gesture-attack.js`, ce module n'appelle PAS la couche d'animation
 * lui-même : `board-gesture.js`, sa seule porte, lui passe `A`.
 *
 * Chaque geste joue sur un plateau DÉJÀ PEINT dans l'état d'après :
 *
 *   - l'ouverture (`react`, le pas `open_react_step`, 4.2.1) : l'étape « Attaque › React » ; posée à l'autre siège, la
 *     barre « En attente de l'adversaire · … » que l'état d'après a peinte entre (`waitFor`) et se tient le temps de
 *     lecture du kit ; posée au joueur, l'étape « Attaque › React · à vous » ;
 *   - la demande posée au joueur (`offerReact`, 6.16) : l'étape, la flèche de l'attaque servie quand la page ne l'a
 *     pas tracée (`holdArrow()`), puis ce que les autres réponses servies désignent s'entoure (« Ce qui peut répondre
 *     est encadré ») — leur geste est le palier C ;
 *   - la clôture (`reactEnd`, la réponse `end_react_step`, 4.2.7) : par l'autre siège, la barre que la page peignait
 *     (gardée avant de peindre, `keepWait()`) se retire ; par le joueur, aucun geste — le kit n'a que le bouton.
 */

import { plain } from './board-html.js';
import { sideOf } from './board-read.js';
import { gigPlace, instanceOf } from './board-menu.js';
import { holdArrow } from './board-gesture-attack.js';

const askOf = (root) => root.querySelector('[data-ask]');

function crumb(A, root, ctx, mine) {
    A.phase(root, 'main', plain(ctx.t, mine ? 'crumb.react_mine' : 'crumb.react'));
}

/**
 * 4.2.1 — la React Step ouverte : son étape ; posée à l'autre siège, la barre d'attente peinte entre et se tient.
 *
 * @param {object} A
 * @param {HTMLElement} root
 * @param {object} model l'état d'après, lu
 * @param {{seat: number|null}} gesture
 * @param {{t: object}} ctx
 */
export async function reactOpen(A, root, model, gesture, ctx) {
    const mine = gesture.seat !== null && gesture.seat === model.viewer;
    crumb(A, root, ctx, mine);
    const ask = askOf(root);
    const bar = ask?.querySelector('.ca-wait[data-wait="react"]') ?? null;
    if (mine || !bar) {
        return;
    }
    await A.waitFor(ask, true, bar.querySelector('.ca-wait__t')?.textContent ?? '');
    await A.wait(A.hold(root, null, 1.4));
}

/**
 * 6.16 — la React Step posée au joueur : l'étape, la flèche de l'attaque servie, ce qui peut répondre entouré.
 *
 * @param {object} A
 * @param {HTMLElement} root
 * @param {object} model l'état peint, lu
 * @param {HTMLElement[]} responders ce que les autres réponses servies désignent, déjà cherché par la page
 * @param {{t: object}} ctx
 */
export async function offerReact(A, root, model, responders, ctx) {
    crumb(A, root, ctx, true);
    const seat = model.attack ? instanceOf(model, model.attack.attacker)?.seat?.seat : null;
    await holdArrow(A, root, model, Number.isInteger(seat) ? sideOf(model, seat) : null, gigPlace(model.viewer));
    if (responders.length > 0) {
        await A.offer(responders);
    }
}

/**
 * Ce que la page peignait avant la clôture, gardé avant qu'elle ne peigne l'état d'après : la barre d'attente de la
 * React Step, ou `null`.
 *
 * @param {HTMLElement} root
 * @param {{name: string}|null} gesture
 */
export function keepWait(root, gesture) {
    if (gesture?.name !== 'reactEnd') {
        return null;
    }
    const bar = askOf(root)?.querySelector('.ca-wait[data-wait="react"]') ?? null;

    return bar ? { wait: bar } : null;
}

/**
 * 4.2.7 — la React Step close : par l'autre siège, sa barre se retire ; par le joueur, rien.
 *
 * @param {object} A
 * @param {HTMLElement} root
 * @param {object} model
 * @param {{seat: number|null}} gesture
 * @param {{wait?: HTMLElement}|null} kept
 */
export async function reactEnd(A, root, model, gesture, kept) {
    const ask = askOf(root);
    // Une autre attente peinte par l'état d'après garde la place : la barre close ne se rejoue pas par-dessus.
    if (!ask || !kept?.wait || gesture.seat === model.viewer || ask.querySelector('.ca-wait')) {
        return;
    }
    ask.appendChild(kept.wait);
    await A.waitFor(ask, false);
}
