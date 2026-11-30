/*
 * ACTIVER UN EFFET À L'ÉCRAN, posé sur le plateau — one-piece E6/4.18. La moitié DOM de `board-activate.js`.
 *
 * Pendant la demande `main` du joueur, et seulement si le serveur offre `activate_effect` : les cartes du terrain du
 * joueur que l'offre désigne et qui ne sont pas des attaquants offerts s'entourent (`fx-select`, ligne 3.11, démo B15) ;
 * un clic sur l'une d'elles l'active — sa seule activation offerte part —, ou pose dans la Demande le choix de ses
 * effets quand elle en offre plusieurs (« Cancel », `Échap`, rend la Demande sans rien envoyer). Les boutons
 * « Activate X » de la Demande sont ceux de `board-play.js`, qui envoie l'identifiant qu'ils portent.
 *
 * Il ne gêne aucun autre geste : le clic d'un attaquant offert reste celui de l'attaque (E6/4.10), et rien ne répond
 * pendant qu'une DON!! est sélectionnée pour un don (E6/4.6) ou qu'une attaque se vise. Il ne décide rien : une carte
 * n'est marquée que parce que l'offre la nomme, l'identifiant envoyé est celui servi.
 */

import { OFFERED, activateChoiceHtml, activateClick, activateOffers } from './board-activate.js';
import { attackOffers } from './board-attack.js';

/** Les cartes en jeu du joueur (attributs sans guillemets : un sélecteur). */
const MINE = '[data-half=bottom] .op-card[data-id]';

/** La touche qui referme le choix des effets (`KeyboardEvent.key`, comparé sans casse). */
const ESCAPE = 'escape';

/**
 * Branche le geste ; rend son retrait. `done({actionId, pressed, settled})` une fois, au clic sur une carte dont une
 * seule activation est offerte ; le choix de plusieurs pose ses boutons dans la Demande, à qui la réponse revient.
 *
 * @param {HTMLElement} root le plateau
 * @param {object} model le modèle du rang (`readBoard()`)
 * @param {{t: object, catalogue: object, drag: {dnd: object}}} context les textes, le catalogue, le glisser-déposer
 * @param {function} done la réponse
 */
export function activateGesture(root, model, { t, catalogue, drag }, done) {
    const offers = activateOffers(model.actions);
    if (offers.size === 0) {
        return () => {};
    }
    const attackers = attackOffers(model.actions);
    const cards = [...root.querySelectorAll(MINE)]
        .filter((node) => offers.has(node.dataset.id) && !attackers.has(node.dataset.id));
    const box = root.querySelector('[data-ask] .op-side__ask');
    const said = box?.innerHTML ?? null;
    cards.forEach((card) => {
        card.classList.add(OFFERED);
        card.tabIndex = 0;
    });
    const busy = () => (drag?.dnd?.sel?.length ?? 0) > 0 || root.classList.contains('is-aiming');
    const restore = () => {
        if (box && said !== null) {
            box.innerHTML = said;
        }
    };
    const onClick = (event) => {
        if (event.target.closest?.('[data-activate-cancel]')) {
            event.preventDefault();
            restore();

            return;
        }
        const card = event.target.closest?.('.op-card[data-id]');
        const shape = card && cards.includes(card) && !busy() ? activateClick(model, card.dataset.id) : null;
        if (shape === null) {
            return;
        }
        event.preventDefault();
        if (shape.send) {
            close();
            done({ actionId: shape.send, pressed: card, settled: window.OpAnim.press(card) });

            return;
        }
        window.OpAnim.press(card);
        if (box) {
            box.innerHTML = activateChoiceHtml(model, shape.choose, t, catalogue);
        }
    };
    const onKey = (event) => {
        if (event.key?.toLowerCase() === ESCAPE && box?.querySelector('[data-activate-cancel]')) {
            event.preventDefault();
            event.stopImmediatePropagation();
            restore();
        }
    };
    root.addEventListener('click', onClick);
    document.addEventListener('keydown', onKey, true);
    let close = () => {
        close = () => {};
        root.removeEventListener('click', onClick);
        document.removeEventListener('keydown', onKey, true);
        cards.forEach((card) => {
            card.classList.remove(OFFERED);
            card.removeAttribute('tabindex');
        });
    };

    return () => close();
}
