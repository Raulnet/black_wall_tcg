/*
 * ACTIVER UN EFFET À L'ÉCRAN, posé sur le plateau — one-piece E6/4.18, E6/4.18.1. La moitié DOM de
 * `board-activate.js`.
 *
 * Pendant la demande `main` du joueur, et seulement si le serveur offre `activate_effect` : le menu contextuel des
 * cartes que l'offre désigne reçoit une entrée par activation offerte (`offerMenu()`, `board-card-menu.js`) — le clic
 * droit, ou la touche du menu contextuel (`Maj` + `F10`) sur la carte qui a le focus, l'ouvre, et choisir une entrée
 * envoie l'identifiant qu'elle porte. Les cartes activables qui ne sont pas des attaquants offerts s'entourent
 * (`fx-select`, ligne 3.11, démo B15) et prennent le focus ; leur clic simple ouvre le menu sous elles (fiche 4.18.1,
 * question 2). Les boutons « Activate X » de la Demande, gardés (fiche 4.18.1, écart 1), sont ceux de `board-play.js`,
 * qui envoie l'identifiant qu'ils portent.
 *
 * Il ne gêne aucun autre geste : le clic d'un attaquant offert reste celui de l'attaque (E6/4.10), et rien ne répond
 * pendant qu'une DON!! est sélectionnée pour un don (E6/4.6) ou qu'une attaque se vise. Il ne décide rien : une carte
 * n'a d'entrée que parce que l'offre la nomme, l'identifiant envoyé est celui servi.
 */

import { OFFERED, activateEntries, activateOffers } from './board-activate.js';
import { attackOffers } from './board-attack.js';
import { offerMenu, openCardMenu } from './board-card-menu.js';

/** Les cartes en jeu du joueur (attributs sans guillemets : un sélecteur). */
const MINE = '[data-half=bottom] .op-card[data-id]';

/**
 * Branche le geste ; rend son retrait. `done({actionId, pressed, settled})` une fois, quand une entrée « Activate » du
 * menu d'une carte est choisie.
 *
 * @param {HTMLElement} root le plateau
 * @param {object} model le modèle du rang (`readBoard()`)
 * @param {{t: object, drag: {dnd: object}}} context les textes, le glisser-déposer
 * @param {function} done la réponse
 */
export function activateGesture(root, model, { t, drag }, done) {
    const offers = activateOffers(model.actions);
    if (offers.size === 0) {
        return () => {};
    }
    const attackers = attackOffers(model.actions);
    const mine = [...root.querySelectorAll(MINE)].filter((node) => offers.has(node.dataset.id));
    const cards = mine.filter((node) => !attackers.has(node.dataset.id));
    cards.forEach((card) => {
        card.classList.add(OFFERED);
        card.tabIndex = 0;
    });
    const busy = () => (drag?.dnd?.sel?.length ?? 0) > 0 || root.classList.contains('is-aiming');
    const withdraw = offerMenu(root, (node) => (mine.includes(node) && !busy()
        ? activateEntries(model, node.dataset.id, t) : []), (actionId, card) => {
        close();
        done({ actionId, pressed: card, settled: window.OpAnim.press(card) });
    });
    const onClick = (event) => {
        const card = event.target.closest?.('.op-card[data-id]');
        if (card && cards.includes(card) && !busy() && openCardMenu(root, card)) {
            event.preventDefault();
        }
    };
    root.addEventListener('click', onClick);
    let close = () => {
        close = () => {};
        withdraw();
        root.removeEventListener('click', onClick);
        cards.forEach((card) => {
            card.classList.remove(OFFERED);
            card.removeAttribute('tabindex');
        });
    };

    return () => close();
}
