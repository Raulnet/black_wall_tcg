/*
 * LE SIXIÈME PERSONNAGE À L'ÉCRAN, posé sur le plateau — one-piece E6/4.11, E6/4.31. La moitié DOM de
 * `board-discard.js`.
 *
 * Pendant la demande `discard_character` du joueur, les Personnages de sa zone que le serveur offre de défausser
 * s'allument (`.fx-select`, la marque d'une carte offerte de la 4.8) ; un clic envoie `discard_character:{carte}`.
 * La carte payée attend au panneau « En jeu » (E6/4.31, `board-discard.js`) ; de là, elle se pose.
 *
 * Il ne décide rien : une carte n'est marquée que parce que l'offre la nomme ; rien ne part avant la réponse du
 * serveur (ADR 0423). La réponse dit aussi à `board-play.js` OÙ la carte payée se posera : à l'emplacement que la
 * carte défaussée laisse (`played.slot`), un choix d'affichage, comme l'emplacement retenu au glisser (4.7, écart 5).
 */

import { OFFERED } from './board-battle.js';
import { discardOffers, waitingCard } from './board-discard.js';

/** Les emplacements de la zone de Personnage du joueur (attributs sans guillemets : un sélecteur). */
const SLOTS = '[data-half=bottom] [data-zone=chars] .op-slot';

/**
 * Branche le geste ; rend son retrait. `done({actionId, pressed, settled, played})` une fois, au clic sur un
 * Personnage offert ; `played` : `{id, card: null, slot}`, la carte payée et le rang de l'emplacement libéré.
 */
export function discardGesture(root, model, done) {
    const offers = discardOffers(model.actions);
    const slots = [...root.querySelectorAll(SLOTS)];
    const cards = slots.map((slot) => slot.querySelector('.op-card[data-id]'))
        .filter((card) => card && offers.has(card.dataset.id));
    cards.forEach((card) => card.classList.add(OFFERED));
    const waiting = waitingCard(model);
    const onClick = (event) => {
        const card = event.target.closest?.('.op-card[data-id]');
        if (!card || !cards.includes(card)) {
            return;
        }
        event.preventDefault();
        close();
        const slot = slots.indexOf(card.closest('.op-slot'));
        done({
            actionId: offers.get(card.dataset.id),
            pressed: card,
            settled: window.OpAnim.press(card),
            played: waiting === null ? null : { id: waiting, card: null, slot: slot >= 0 ? slot : null },
        });
    };
    root.addEventListener('click', onClick);
    let close = () => {
        close = () => {};
        root.removeEventListener('click', onClick);
        cards.forEach((card) => card.classList.remove(OFFERED));
    };

    return () => close();
}
