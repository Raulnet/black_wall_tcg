/*
 * JOUER UN PERSONNAGE À L'ÉCRAN, posé sur le plateau — one-piece E6/4.7. La moitié DOM de `board-character.js`.
 *
 * Pendant la demande `main` du joueur, et seulement si le serveur offre `play_card` pour un Personnage de sa main, le
 * geste se branche : un CLIC sur la carte envoie l'action ; la carte GLISSÉE — par le glisser-déposer de l'épreuve,
 * `board-drag.js`, un `open()` de plus (fiche 4.6.1, `#forme-du-branchement`) — sur un emplacement libre de la zone de
 * Personnage ou sur le panneau « En jeu » l'envoie aussi, le cartouche disant « Play here » ; lâchée ailleurs, elle
 * revient en main (`op-dnd.js`). Au clavier, Entrée sur la carte prend la carte, ← → parcourent les destinations, Entrée
 * pose (`op-dnd.js`). Les cartes éteintes (`.is-unplayable`) sont posées par le rendu direct (`handMarks()`).
 *
 * Il ne décide rien (`.agent/plateau.md`) : une carte n'est prise que parce que l'offre la nomme, l'identifiant envoyé
 * est celui que le serveur sert ; l'emplacement retenu est un choix d'AFFICHAGE (écart 5), jamais envoyé.
 */

import { playDrag, playLabel, playOffers } from './board-character.js';

/** Les emplacements de la zone de Personnage du joueur (attributs sans guillemets : un sélecteur). */
const SLOTS = '[data-half=bottom] [data-zone=chars] .op-slot';

/**
 * Branche le geste ; rend sa fonction de retrait. `done({actionId, pressed, settled, back, played})` est appelé une
 * fois, au clic ou au lâcher accepté ; le retrait est alors déjà fait. `played` : `{id, card, slot}`, la carte jouée, son
 * élément et le rang de l'emplacement où elle a été lâchée (`null` : le premier libre).
 *
 * @param {HTMLElement} root le plateau
 * @param {object} model le modèle du rang (`readBoard()`)
 * @param {object} catalogue le catalogue imprimé
 * @param {object} t les textes de la langue rendue
 * @param {function} done la réponse
 * @param {{open: function}} drag le glisser-déposer du plateau (`dragBoard()`)
 */
export function characterGesture(root, model, catalogue, t, done, drag) {
    const me = model.seats.find((seat) => seat.position === model.viewer);
    const offers = me ? playOffers(model.actions, me.hand.cards, catalogue) : new Map();
    if (offers.size === 0) {
        return () => {};
    }
    const hand = root.querySelector('[data-hand="bottom"]');
    const cards = [...hand.children].filter((node) => node.classList.contains('op-card')
        && offers.has(node.dataset.id));
    const slots = () => [...root.querySelectorAll(SLOTS)];
    const panel = root.querySelector('[data-in-play]')?.closest('.op-side__sec') ?? null;
    let close = () => {};

    const answer = ({ actionId, card, slot, back }) => {
        close();
        done({
            actionId,
            pressed: card,
            settled: back === null ? window.OpAnim.press(card) : Promise.resolve(),
            back,
            played: { id: card.dataset.id, card, slot: slot ? slots().indexOf(slot) : null },
        });
    };
    const gesture = playDrag({
        offers,
        idOf: (card) => card?.dataset?.id ?? null,
        slots: () => slots().filter((slot) => slot.classList.contains('is-empty')),
        panel,
        label: () => playLabel(t),
        drop: answer,
    });
    const onClick = (event) => {
        const card = event.target.closest?.('.op-card');
        if (card && cards.includes(card)) {
            event.preventDefault();
            answer({ actionId: offers.get(card.dataset.id), card, slot: null, back: null });
        }
    };

    cards.forEach((card) => {
        card.tabIndex = 0;
    });
    hand.addEventListener('click', onClick);
    const unplug = drag.open(gesture);
    close = () => {
        close = () => {};
        hand.removeEventListener('click', onClick);
        unplug();
        cards.forEach((card) => card.removeAttribute('tabindex'));
        [...slots(), panel].forEach((node) => node?.classList.remove('fx-drop', 'is-over'));
    };

    return () => close();
}
