/*
 * DONNER DES DON!! À L'ÉCRAN, posé sur le plateau — one-piece E6/4.6. La moitié DOM de `board-give.js`.
 *
 * Pendant la demande `main` du joueur, et seulement si le serveur offre `give_don` : les DON!! redressées de la zone
 * de Coût du joueur se sélectionnent (`fx-select`, la sélection en `is-chosen`, le vocabulaire du thème), les cartes
 * que le serveur offre pour le nombre sélectionné s'allument (`fx-drop`, le pointillé d'encre d'`op-anim.css`) et
 * portent au survol (`is-over`) le cartouche de `data-drop-label`. Un clic sur l'une envoie son identifiant.
 *
 * Le glisser-déposer de l'épreuve (`op-dnd.js`) n'est pas branché (écart 1 de la fiche) : ce module en reprend les
 * classes, pas le code. La sélection vit dans `picked` (des rangs parmi les DON!! redressées), une liste que
 * l'appelant garde : un refus relit l'état et repose le plateau, la sélection se repeint sur le plateau reposé.
 */

import { giveLabel, giveTargets, offersGive, pickDon } from './board-give.js';

/** Les DON!! redressées de la zone de Coût du joueur (attributs sans guillemets : un sélecteur, pas un balisage). */
const DONS = '[data-half=bottom] [data-zone=cost] .op-don__card:not(.is-rested)';

/** La touche qui vide la sélection, comparée sans casse (`KeyboardEvent.key`). */
const ESCAPE = 'escape';

/**
 * Pose le geste ; rend sa fonction de retrait. `done({actionId, pressed, settled, chosen})` est appelé une fois, au
 * clic sur une destination allumée ; le retrait est alors déjà fait, les DON!! choisies gardant `is-chosen` jusqu'à
 * leur départ.
 *
 * @param {HTMLElement} root le plateau
 * @param {object} model le modèle du rang (`readBoard()`), ses actions offertes comprises
 * @param {number[]} picked la sélection, modifiée en place
 * @param {object} t les textes de la langue rendue
 */
export function giveGesture(root, model, picked, t, done) {
    if (!offersGive(model.actions)) {
        return () => {};
    }
    const dons = () => [...root.querySelectorAll(DONS)];
    let targets = [];
    let given = false;
    const keep = (next) => picked.splice(0, picked.length, ...next.filter((i) => i < dons().length));
    keep(picked);

    const unpaint = () => targets.forEach(({ element }) => {
        element.classList.remove('fx-drop', 'is-over');
        delete element.dataset.dropLabel;
    });
    const paint = () => {
        dons().forEach((don, i) => don.classList.toggle('is-chosen', picked.includes(i)));
        unpaint();
        targets = giveTargets(model.actions, picked.length)
            .map((target) => ({ ...target, element: cardOf(root, target.card) }))
            .filter((target) => target.element !== null);
        targets.forEach(({ element }) => {
            element.classList.add('fx-drop');
            element.dataset.dropLabel = giveLabel(picked.length, t);
        });
    };
    const off = () => {
        root.removeEventListener('click', onClick);
        root.removeEventListener('mouseover', onOver);
        root.removeEventListener('mouseout', onOut);
        document.removeEventListener('keydown', onKey);
        unpaint();
        dons().forEach((don) => don.classList.remove('fx-select'));
    };
    const onClick = (event) => {
        const don = event.target.closest?.(DONS);
        if (don) {
            event.preventDefault();
            keep(pickDon(picked, dons().indexOf(don), event.ctrlKey || event.metaKey));
            paint();

            return;
        }
        const target = targets.find(({ element }) => element.contains(event.target));
        if (target) {
            event.preventDefault();
            const chosen = picked.map((i) => dons()[i]).filter(Boolean);
            given = true;
            off();
            done({ actionId: target.id, pressed: target.element, settled: window.OpAnim.press(target.element),
                chosen });
        }
    };
    const onKey = (event) => {
        if (event.key?.toLowerCase() === ESCAPE && picked.length > 0) {
            event.preventDefault();
            keep([]);
            paint();
        }
    };
    const onOver = (event) => targets.forEach(({ element }) => element.classList.toggle('is-over',
        element.contains(event.target)));
    const onOut = (event) => targets.forEach(({ element }) => {
        if (!element.contains(event.relatedTarget)) {
            element.classList.remove('is-over');
        }
    });

    dons().forEach((don) => don.classList.add('fx-select'));
    paint();
    root.addEventListener('click', onClick);
    root.addEventListener('mouseover', onOver);
    root.addEventListener('mouseout', onOut);
    document.addEventListener('keydown', onKey);

    return () => {
        off();
        if (!given) {
            dons().forEach((don) => don.classList.remove('is-chosen'));
        }
    };
}

/** La carte du terrain du joueur que le serveur désigne, par son identité ; `null` si elle n'est pas dessinée. */
function cardOf(root, id) {
    return [...root.querySelectorAll('[data-half=bottom] .op-slot .op-card[data-id]')]
        .find((node) => node.dataset.id === id) ?? null;
}
