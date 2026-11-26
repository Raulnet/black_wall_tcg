/*
 * INCLINER SES DON!! PUIS JOUER, posé sur le plateau — one-piece E6/4.29. La moitié DOM de `board-engage.js`.
 *
 * Pendant la demande `main` du joueur, et seulement si le serveur offre `engage_don` ou `disengage_don` : un double
 * clic sur une DON!! redressée de sa zone de Coût envoie l'identifiant que le serveur offre pour l'engager, un clic sur
 * une DON!! inclinée d'avance celui qui la reprend. La marque (`is-chosen`, ligne 3.2 de l'épreuve) vient du rendu
 * direct, depuis `payment.engaged` servi (`data-engaged`), jamais du clic (ADR 0423).
 *
 * Le clic simple sur une DON!! redressée reste celui du don (E6/4.6, `op-dnd.js`) : les deux clics d'un double clic la
 * sélectionnent puis la relâchent, et le double clic n'incline que si son premier clic est tombé sur CETTE DON!! depuis
 * l'ouverture du geste — un double clic dont le premier clic a redressé une DON!! (le plateau reposé entre les deux)
 * n'en incline pas une autre. Une DON!! inclinée d'avance n'est prise par aucun autre geste (`board-gesture.js`) : son
 * clic ne la sélectionne pas, il la reprend.
 *
 * `op-dnd.js` repeint sa sélection (`paintSel`) en retirant `is-chosen` de toute DON!! qu'elle ne tient pas : ce geste,
 * branché sur le glisser-déposer du plateau (`board-drag.js`), suit la sélection (`onSelect`) et rend la marque aux
 * DON!! servies engagées. Il ne prend aucune carte (`claims` toujours faux).
 */

import { payOffers } from './board-pay.js';
import { DISENGAGE_CLICKS, ENGAGE_CLICKS, aheadGesture, offersAhead } from './board-engage.js';

/** Les DON!! de la zone de Coût du joueur, chacune nommée par son identité servie. */
const DONS = '[data-half=bottom] [data-zone=cost] .op-don__card[data-don]';

/** Les DON!! que le serveur sert inclinées, sur tout le plateau (les deux sièges les voient, ADR 0435). */
const ENGAGED = '.op-don__card[data-engaged]';

/** Rend la marque aux DON!! servies engagées, après une sélection repeinte par `op-dnd.js`. */
export function remark(root) {
    root.querySelectorAll(ENGAGED).forEach((don) => {
        if (!don.classList.contains('is-rested')) {
            don.classList.add('is-chosen');
        }
    });
}

/**
 * Branche le geste ; rend sa fonction de retrait. `done({actionId, pressed, settled})` est appelé une fois, au geste
 * offert sur une DON!!.
 *
 * @param {HTMLElement} root le plateau
 * @param {object} model le modèle du rang (`readBoard()`)
 * @param {function} done la réponse
 * @param {{open: function}} drag le glisser-déposer du plateau (`dragBoard()`)
 */
export function engageGesture(root, model, done, drag) {
    if (!offersAhead(model.actions)) {
        return () => {};
    }
    const offers = payOffers(model.actions);
    let first = null;
    const donOf = (event) => {
        const don = event.target.closest?.('.op-don__card[data-don]') ?? null;

        return don && [...root.querySelectorAll(DONS)].includes(don) ? don : null;
    };
    const answer = (event, don, clicks) => {
        const actionId = aheadGesture(offers, don.dataset.don, clicks);
        if (actionId === null) {
            return false;
        }
        event.preventDefault();
        close();
        done({ actionId, pressed: don, settled: window.OpAnim.press(don) });

        return true;
    };
    const onClick = (event) => {
        const don = donOf(event);
        if (!don || event.ctrlKey || event.metaKey) {
            first = null;
            return;
        }
        if (event.detail <= DISENGAGE_CLICKS) {
            first = don;
        }
        if (don.hasAttribute('data-engaged')) {
            answer(event, don, DISENGAGE_CLICKS);
        }
    };
    const onDouble = (event) => {
        const don = donOf(event);
        if (don && don === first && !don.hasAttribute('data-engaged') && !event.ctrlKey && !event.metaKey) {
            answer(event, don, ENGAGE_CLICKS);
        }
    };
    // En capture : `board-drag.js` arrête, en capture lui aussi, le clic d'une DON!! qu'aucun geste ne prend.
    root.addEventListener('click', onClick, true);
    root.addEventListener('dblclick', onDouble, true);
    const unplug = drag.open({ kinds: [], claims: () => false, kindOf: () => null, targets: () => [],
        label: () => '', onDrop: () => null, onSelect: () => remark(root) });
    remark(root);

    let close = () => {
        close = () => {};
        root.removeEventListener('click', onClick, true);
        root.removeEventListener('dblclick', onDouble, true);
        unplug();
        remark(root);
    };

    return () => close();
}
