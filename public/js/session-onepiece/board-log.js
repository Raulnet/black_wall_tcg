/*
 * LE JOURNAL QUI DÉFILE — one-piece E6/4.6.2, ADR 0387. Deux moitiés : des fonctions PURES (garder les lignes lues,
 * traduire le bouton), éprouvées par `tests/js/unit/session-onepiece-log.test.js`, et deux gestes DOM (poser la liste
 * sans perdre le défilement, écrire une ligne neuve par `OpAnim.log`).
 *
 * Le défilement est celui de l'épreuve (`op-anim.js`, chargé tel quel et jamais édité) : `OpAnim.logReady` cale la
 * liste en bas et pose le bouton « ↓ N nouveaux », `OpAnim.log` écrit une ligne et le compte quand le joueur a remonté
 * le journal. Ce module n'ajoute que ce que l'épreuve ne sait pas faire sur un plateau servi :
 *   - GARDER les lignes déjà lues : le serveur sert les dernières lignes jusqu'au rang lu (`projection.journal`), le
 *     plateau les fusionne à celles qu'il tient, si bien qu'aucune ligne n'est retirée du haut par une pose ;
 *   - ne pas remettre le défilement à zéro quand un rang est posé (ADR 0375) : un joueur remonté y reste ;
 *   - traduire le bouton, que l'épreuve écrit en français (ADR 0387), depuis le pool `onepiece_board`.
 */

import { logLine } from './board-mid.js';

/** Le plafond de l'épreuve (`LOG_KEEP` d'`op-anim.js`), gardé tel quel : au-delà, les plus anciennes tombent. */
export const LOG_KEEP = 500;

/** L'écart sous lequel l'épreuve tient la liste pour « calée en bas » (`logAtBottom`). */
const BOTTOM = 8;

/**
 * Les lignes que le plateau tient, après lecture d'un rang : celles qu'il tenait avant la première ligne servie, puis
 * les lignes servies. Le rang de la première ligne servie peut être coupé par le serveur (il sert les dernières) :
 * de ce rang, le plateau garde celui des deux qui en porte le plus. Rien de servi (le rang 0, une reprise à
 * l'origine) : rien de tenu. Un retour arrière sert des rangs plus anciens : ce qui les suivait tombe. Le plafond
 * (`keep`) est celui de l'épreuve ; `board-log-pages.js` le lève pour savoir si une pose a fait tomber le haut.
 */
export function holdJournal(held, served, keep = LOG_KEEP) {
    if (served.length === 0) {
        return [];
    }
    const first = served[0].sequence;
    const before = held.filter((line) => line.sequence !== null && first !== null && line.sequence < first);
    const heldFirst = held.filter((line) => line.sequence === first);
    const servedFirst = served.filter((line) => line.sequence === first);
    const boundary = heldFirst.length > servedFirst.length ? heldFirst : servedFirst;

    return [...before, ...boundary, ...served.filter((line) => line.sequence !== first)].slice(-keep);
}

/**
 * Le libellé du bouton dans la langue rendue, depuis celui que l'épreuve vient d'écrire (« ↓ 3 nouveaux ») : le compte
 * est le nombre qu'il porte ; `null` s'il n'en porte aucun (la forme du bouton a changé — le test le dit).
 */
export function jumpText(written, t) {
    const found = /\d+/.exec(written ?? '');
    if (!found) {
        return null;
    }
    const n = Number(found[0]);

    return t.text(n > 1 ? 'log.jump_other' : 'log.jump_one', { n });
}

/** Le bouton de l'épreuve, posé à côté de la liste par `OpAnim.logReady`. */
function jumpOf(list) {
    return list.parentElement?.querySelector('.op-log__jump') ?? null;
}

/** Réécrit le bouton dans la langue rendue (ADR 0387), s'il est affiché. */
export function relabel(list, t) {
    const jump = jumpOf(list);
    const text = jump && !jump.hidden ? jumpText(jump.textContent, t) : null;
    if (text !== null) {
        jump.textContent = text;
    }
}

/**
 * Pose la liste du rendu direct sans toucher au défilement du joueur : calée en bas, elle y reste ; remontée, elle
 * garde sa position. Puis `OpAnim.logReady`, idempotent, qui pose le bouton et le défilement à la première pose.
 */
export function fillLog(list, html) {
    const bottom = atBottom(list);
    const top = list.scrollTop;
    list.innerHTML = html;
    scrollTo(list, bottom ? list.scrollHeight : top);
    window.OpAnim?.logReady(list.parentElement);
    if (bottom) {
        refit(list);
    }
}

/** Ce qui fait défiler la liste de la main du joueur : la molette, le clavier, le pointeur, le toucher. */
const GESTURES = ['wheel', 'keydown', 'pointerdown', 'touchstart'];

/**
 * Une liste posée calée en bas avant que les polices d'Ink Panel ne soient chargées (`op-fonts.css`) : les lignes se
 * recoupent à leur arrivée, la hauteur défilable grandit sous une boîte qui ne change pas — l'observateur de taille de
 * l'épreuve ne voit rien, et la page s'ouvre au-dessus de la dernière ligne (mesuré : une page rechargée au tour 2).
 * Le plateau la recale une fois les polices prêtes, si le joueur ne l'a pas fait défiler entre-temps.
 *
 * <a id="geste"></a>
 * **Un défilement du joueur se lit à son GESTE, jamais à `scrollTop`** (one-piece E6/4.32.1) : à l'arrivée de la
 * police, l'ancrage de défilement du navigateur déplace lui-même `scrollTop` (mesuré : 52 → 69 quand il faudrait 105),
 * si bien qu'une valeur changée ne dit pas que le joueur a bougé. Le plateau retient donc un geste du joueur sur la
 * liste entre la pose et `fonts.ready` ; sans geste, il recale en bas, et le défilement qui suit rend à l'épreuve son
 * état « calée » (`sync`, sur l'événement `scroll`).
 */
function refit(list) {
    const fonts = globalThis.document?.fonts;
    if (!fonts) {
        return;
    }
    let moved = false;
    const gesture = () => { moved = true; };
    GESTURES.forEach((kind) => list.addEventListener(kind, gesture, { passive: true }));
    fonts.ready.then(() => {
        GESTURES.forEach((kind) => list.removeEventListener(kind, gesture, { passive: true }));
        if (!moved && !atBottom(list)) {
            scrollTo(list, list.scrollHeight);
        }
    });
}

/**
 * Les lignes neuves d'un pas, une à une, par `OpAnim.log` : le trait de tour, le calage et le compte de l'épreuve.
 *
 * <a id="recaler"></a>
 * **Calée en bas avant la ligne, la liste y est recalée juste après** : l'épreuve cale la liste AVANT d'animer la
 * ligne, dont l'entrée (`op-rise`, `op-anim.css`) la décale de 8 px vers le bas — la hauteur défilable gagne ces 8 px,
 * et le défilement qui suit se lit à 8 px du bas, hors du seuil de l'épreuve (`< 8`) : le journal se tient alors pour
 * remonté et compte une ligne que le joueur voit (mesuré : à la huitième ligne de la partie de la graine 7). Le
 * plateau recale la liste une fois l'animation posée, ce qui rend à l'épreuve un défilement « en bas ».
 */
export async function appendLog(list, lines, t) {
    for (const line of lines) {
        const { turn, what } = logLine(line, t);
        const stuck = atBottom(list);
        const written = window.OpAnim.log(list, turn, '', what, LOG_KEEP);
        if (stuck) {
            scrollTo(list, list.scrollHeight);
        }
        relabel(list, t);
        await written;
    }
}

function atBottom(list) {
    return list.scrollHeight - list.scrollTop - list.clientHeight < BOTTOM;
}

/** Un défilement immédiat, malgré le `scroll-behavior: smooth` de la feuille (comme `toBottom(true)` de l'épreuve). */
export function scrollTo(list, top) {
    list.style.scrollBehavior = 'auto';
    list.scrollTop = top;
    list.style.scrollBehavior = '';
}
