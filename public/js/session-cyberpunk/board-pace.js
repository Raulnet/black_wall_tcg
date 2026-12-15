/*
 * LE TOUR DE L'ADVERSAIRE, LU DANS CE QUE LE SERVEUR SERT — cyberpunk E9/5.21 (ADR 0739, 0782, 0789, 0800). Logique PURE,
 * sans DOM.
 *
 * « C'est le tour du CPU » ne se calcule pas : il se LIT dans la projection servie au siège qui regarde —
 *
 *   - le joueur du tour servi (`projection.activeSeat`) n'est pas le siège qui regarde (`projection.viewer`), et le
 *     tour servi est un tour de jeu (ni la mise en place, tour 0, ni un tour non servi) ;
 *   - aucune demande n'est posée au siège qui regarde (`awaiting.seat` = `viewer`) : une demande au joueur DANS le tour
 *     adverse (la React Step, 9.7) prime, sa boîte est peinte et la barre ne l'est pas ;
 *   - la partie n'est pas finie (`result`) et la page est en direct : une page ouverte à un rang passé est une lecture ;
 *   - aucune autre barre d'attente n'est peinte (celle de la mise en place, `waitOf()`, celle de la React Step de
 *     l'adversaire, `reactWaitOf()`) : la Demande n'en porte qu'une.
 *
 * E9/5.40 : la barre « En attente de l'adversaire » d'une demande d'effet posée à l'adversaire (`effectWaitOf()`) en
 * est une ; ce pas, et celui qui écrit sa réponse, tiennent comme un pas du CPU, quel que soit le tour servi.
 *
 * Trois lectures en découlent :
 *
 *   - `opponentTurnOf()` : la barre « L'adversaire joue » du kit (`waitFor`, primitive 24) est-elle peinte ? Les gestes
 *     dessinés de ses pas jouent à la vitesse de la page, celle du joueur (ADR 0800, écart nommé au guide §3 qui donne
 *     1,5 au « geste adverse rejoué ») ;
 *   - `opponentWaitHtml()` : la barre, son texte celui du gabarit (`ask.opponent_turn`) ;
 *   - `restOf()` : un pas du CPU sans geste dessiné tient-il (`--ca-t-hold`, ADR 0782) avant le suivant ? Le lecteur de
 *     pas tient alors le temps que la page lui donne ; le mouvement réduit n'en donne aucun.
 */

import { say } from './board-html.js';
import { waitOf } from './board-setup.js';
import { reactWaitOf } from './board-react.js';
import { effectChosenOf, effectWaitOf } from './board-effect-wait.js';

/**
 * Le tour servi est-il celui de l'adversaire, sans demande au siège qui regarde ?
 *
 * @param {object|null} model le modèle de `readBoard()`
 * @param {boolean} live `false` pour une page ouverte à un rang passé
 */
export function opponentTurnOf(model, live = true) {
    if (!live || !model || model.result || model.viewer === null || !Number.isInteger(model.activeSeat)) {
        return false;
    }
    if (model.activeSeat === model.viewer || !Number.isInteger(model.turn) || model.turn < 1) {
        return false;
    }
    if (model.awaiting && model.awaiting.seat === model.viewer) {
        return false;
    }

    return waitOf(model) === null && reactWaitOf(model) === null && effectWaitOf(model) === null;
}

/**
 * La barre « L'adversaire joue », ou rien.
 *
 * @param {object} model
 * @param {object} t les textes du gabarit
 * @param {boolean} live
 */
export function opponentWaitHtml(model, t, live = true) {
    if (!opponentTurnOf(model, live)) {
        return '';
    }

    return `<div class="ca-wait" role="status" data-wait="opponent"><span class="ca-wait__dot"></span>`
        + `<span class="ca-wait__t">${say(t, 'ask.opponent_turn')}</span></div>`;
}

/**
 * Un pas peint tient-il avant le suivant ? Seulement un pas du tour adverse dont aucun geste n'a été dessiné.
 *
 * @param {object} model l'état d'après le pas
 * @param {boolean} drawn un geste a-t-il été nommé pour ce pas ?
 * @param {boolean} live
 */
export function restOf(model, drawn, live = true) {
    // E9/5.40 : le choix d'un effet posé à l'adversaire, puis sa réponse, tiennent aussi, quel que soit le tour.
    return !drawn && (opponentTurnOf(model, live) || effectWaitOf(model, {}, live) !== null
        || (live && effectChosenOf(model, { t: {}, cards: {} }) !== null));
}
