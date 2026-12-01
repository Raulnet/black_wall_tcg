/*
 * LE TAMPON DE PAIEMENT À L'ÉCRAN, posé sur le plateau — one-piece E6/4.7. La moitié DOM de `board-pay.js`.
 *
 * Pendant la demande `pay` du joueur (`awaiting: pay`, `projection.payment`), les DON!! de sa zone de Coût que le
 * serveur offre d'engager s'offrent (`fx-select`, `OpAnim.offer` à l'ouverture du tampon, ligne 3.2) ; celles qu'il a
 * engagées portent déjà le trait plein (`is-chosen`), posé par le rendu direct depuis `payment.engaged`. Un clic sur
 * une DON!! envoie le geste que le serveur offre pour elle — `engage_don` ou `disengage_don` — et rien si aucun ne
 * l'est. « Confirm » et « Cancel » sont les boutons de la Demande (`board-pay.js`, `board-play.js`).
 *
 * LE COÛT D'UN EFFET (E6/4.18) : une DON!! que le serveur offre de renvoyer au deck DON!! (`return_don`, `DON!! −X`),
 * redressée ou épuisée, s'offre de même, et un clic envoie ce geste ; celles qui sont engagées au renvoi portent le même
 * trait plein (`is-chosen`, `data-returning`), posé par le rendu direct depuis `payment.returning`.
 *
 * UNE DON!! À DOUBLE USAGE (offerte à l'épuisement ET au renvoi, ADR 0487 point 2, E6/4.18.1) : son clic l'épuise, et
 * son menu contextuel (`offerMenu()`, `board-card-menu.js`) propose les deux gestes, chacun l'identifiant servi.
 *
 * Il ne décide rien : la marque d'une DON!! engagée vient de la réponse du serveur, jamais du clic (ADR 0423).
 */

import { offerMenu } from './board-card-menu.js';
import { donGesture, donMenuEntries, payOffers } from './board-pay.js';

/** Les DON!! de la zone de Coût du joueur, chacune nommée par son identité servie. */
const DONS = '[data-half=bottom] [data-zone=cost] .op-don__card[data-don]';

/**
 * Branche le geste ; rend sa fonction de retrait. `done({actionId, pressed, settled})` est appelé une fois, au clic sur
 * une DON!! dont un geste est offert, ou au choix d'une entrée de son menu. `opening` : le tampon vient de s'ouvrir,
 * ses DON!! s'offrent en mouvement ; `t` : les textes du menu.
 */
export function payGesture(root, model, done, opening = false, t = null) {
    const offers = payOffers(model.actions);
    const dons = [...root.querySelectorAll(DONS)].filter((don) => donGesture(offers, don.dataset.don) !== null);
    // Celles que le serveur offre d'engager, à l'épuisement ou au renvoi (`return_don`, E6/4.18) : redressées ou non.
    const free = dons.filter((don) => offers.engage.has(don.dataset.don) || offers.back.has(don.dataset.don));
    if (opening && free.length > 0) {
        window.OpAnim.offer(free);
    } else {
        free.forEach((don) => don.classList.add('fx-select'));
    }
    const onClick = (event) => {
        const don = event.target.closest?.('.op-don__card[data-don]');
        const actionId = don && dons.includes(don) ? donGesture(offers, don.dataset.don) : null;
        if (actionId === null) {
            return;
        }
        event.preventDefault();
        close();
        done({ actionId, pressed: don, settled: window.OpAnim.press(don) });
    };
    root.addEventListener('click', onClick);
    const withdraw = t === null ? () => {} : offerMenu(root, (node) => (dons.includes(node)
        ? donMenuEntries(offers, node.dataset.don, t) : []), (actionId, don) => {
        close();
        done({ actionId, pressed: don, settled: window.OpAnim.press(don) });
    });
    let close = () => {
        close = () => {};
        withdraw();
        root.removeEventListener('click', onClick);
    };

    return () => close();
}
