/*
 * LE TAMPON DE PAIEMENT À L'ÉCRAN, posé sur le plateau — one-piece E6/4.7. La moitié DOM de `board-pay.js`.
 *
 * Pendant la demande `pay` du joueur (`awaiting: pay`, `projection.payment`), les DON!! de sa zone de Coût que le
 * serveur offre d'engager s'offrent (`fx-select`, `OpAnim.offer` à l'ouverture du tampon, ligne 3.2) ; celles qu'il a
 * engagées portent déjà le trait plein (`is-chosen`), posé par le rendu direct depuis `payment.engaged`. Un clic sur
 * une DON!! envoie le geste que le serveur offre pour elle — `engage_don` ou `disengage_don` — et rien si aucun ne
 * l'est. « Confirm » et « Cancel » sont les boutons de la Demande (`board-pay.js`, `board-play.js`).
 *
 * Il ne décide rien : la marque d'une DON!! engagée vient de la réponse du serveur, jamais du clic (ADR 0423).
 */

import { donGesture, payOffers } from './board-pay.js';

/** Les DON!! de la zone de Coût du joueur, chacune nommée par son identité servie. */
const DONS = '[data-half=bottom] [data-zone=cost] .op-don__card[data-don]';

/**
 * Branche le geste ; rend sa fonction de retrait. `done({actionId, pressed, settled})` est appelé une fois, au clic sur
 * une DON!! dont un geste est offert. `opening` : le tampon vient de s'ouvrir, ses DON!! s'offrent en mouvement.
 */
export function payGesture(root, model, done, opening = false) {
    const offers = payOffers(model.actions);
    const dons = [...root.querySelectorAll(DONS)].filter((don) => donGesture(offers, don.dataset.don) !== null);
    const free = dons.filter((don) => offers.engage.has(don.dataset.don));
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
    let close = () => {
        close = () => {};
        root.removeEventListener('click', onClick);
    };

    return () => close();
}
