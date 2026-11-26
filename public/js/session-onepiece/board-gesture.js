/*
 * DONNER DES DON!! À L'ÉCRAN, posé sur le plateau — one-piece E6/4.6, E6/4.6.1. La moitié DOM de `board-give.js`.
 *
 * Pendant la demande `main` du joueur, et seulement si le serveur offre `give_don`, le geste de don se branche sur le
 * glisser-déposer de l'épreuve (`board-drag.js`, qui pose `op-dnd.js`) : les DON!! redressées de la zone de Coût du
 * joueur portent `fx-select` et se prennent au clavier (`tabindex`) ; la sélection (clic, Ctrl + clic, Échap), le
 * glisser et le clavier sont ceux d'`op-dnd.js` ; les destinations sont celles de `giveDrag()` — les cartes que le
 * serveur offre pour le nombre emmené —, qui portent le pointillé d'encre (`fx-drop`) et le cartouche de
 * `data-drop-label`. Ce module ajoute le survol d'une destination allumée par la sélection (`is-over`), qu'`op-dnd.js`
 * ne pose que pendant un glisser.
 *
 * La sélection survit à un refus : `picked` (des rangs parmi les DON!! redressées) est une liste que l'appelant garde ;
 * le plateau reposé, la sélection est rendue à `op-dnd.js` sur les DON!! neuves. Un rang ne part jamais au serveur.
 */

import { giveDrag, giveLabel, offersGive } from './board-give.js';

/**
 * Les DON!! redressées LIBRES de la zone de Coût du joueur (attributs sans guillemets : un sélecteur, pas un balisage) :
 * une DON!! inclinée d'avance (`data-engaged`, E6/4.29) ne se donne pas — le serveur ne l'offre pas (E5/4.29) — et son
 * clic la reprend (`board-engage-gesture.js`).
 */
const DONS = '[data-half=bottom] [data-zone=cost] .op-don__card:not(.is-rested):not([data-engaged])';

/** La touche qui vide la sélection, comparée sans casse (`KeyboardEvent.key`). */
const ESCAPE = 'escape';

/**
 * Branche le geste ; rend sa fonction de retrait. `done({actionId, pressed, settled, chosen, back})` est appelé une
 * fois, au lâcher (ou au clic) sur une destination ouverte ; le retrait est alors déjà fait, les DON!! qui partent
 * portant `is-chosen` jusqu'à leur départ. `back()` renvoie à sa place la DON!! glissée (un refus), `null` au clic.
 *
 * @param {HTMLElement} root le plateau
 * @param {object} model le modèle du rang (`readBoard()`), ses actions offertes comprises
 * @param {number[]} picked la sélection, modifiée en place
 * @param {object} t les textes de la langue rendue
 * @param {function} done la réponse
 * @param {{open: function, dnd: object}} drag le glisser-déposer du plateau (`dragBoard()`)
 */
export function giveGesture(root, model, picked, t, done, drag) {
    if (!offersGive(model.actions)) {
        return () => {};
    }
    const { dnd } = drag;
    const dons = [...root.querySelectorAll(DONS)];
    const keep = (ranks) => picked.splice(0, picked.length, ...ranks.filter((i) => i >= 0 && i < dons.length));
    let lit = [];
    let close = () => {};

    const answer = ({ actionId, target, group, back }) => {
        // Au clic, `op-dnd.js` a vidé sa sélection avant de répondre : la sélection gardée pour un refus est celle qui
        // part. Au glisser et au clavier, elle n'a pas bougé.
        if (back === null) {
            keep(group.map((don) => dons.indexOf(don)));
        }
        // Le retrait vide la sélection d'`op-dnd.js` ; les DON!! qui partent se marquent après lui.
        close();
        group.forEach((don) => don.classList.add('is-chosen'));
        done({ actionId, pressed: target, settled: back === null ? window.OpAnim.press(target) : Promise.resolve(),
            chosen: group, back });
    };
    const gesture = giveDrag({
        actions: model.actions,
        dons,
        cardOf: (id) => cardOf(root, id),
        selection: () => dnd.sel,
        label: (n) => giveLabel(n, t),
        drop: answer,
    });
    const targets = gesture.targets;
    gesture.targets = (card, kind) => {
        lit = targets(card, kind);

        return lit;
    };
    gesture.onSelect = (sel) => {
        keep(sel.map((don) => dons.indexOf(don)));
        if (sel.length === 0) {
            lit = [];
        }
    };

    const onOver = (event) => lit.forEach((element) => element.classList.toggle('is-over',
        element.contains(event.target)));
    const onOut = (event) => lit.forEach((element) => {
        if (!element.contains(event.relatedTarget)) {
            element.classList.remove('is-over');
        }
    });
    // Échap vide la sélection d'où qu'il vienne, comme en 4.6 : `op-dnd.js` n'écoute que le plateau, et un clic sur une
    // DON!! n'y met pas le focus (il retient le `pointerdown`). Venu du plateau, c'est `op-dnd.js` qui répond.
    const onKey = (event) => {
        if (event.key?.toLowerCase() === ESCAPE && !root.contains(event.target) && dnd.sel.length > 0 && !dnd.s) {
            event.preventDefault();
            dnd.clearSel();
        }
    };

    dons.forEach((don) => {
        don.classList.add('fx-select');
        don.tabIndex = 0;
    });
    root.addEventListener('mouseover', onOver);
    root.addEventListener('mouseout', onOut);
    document.addEventListener('keydown', onKey);
    const unplug = drag.open(gesture);
    // La sélection gardée (un refus, E6/4.6) rendue à `op-dnd.js` sur les DON!! dessinées de ce rang.
    dnd.sel = picked.map((i) => dons[i]);
    dnd.paintSel();

    close = () => {
        close = () => {};
        root.removeEventListener('mouseover', onOver);
        root.removeEventListener('mouseout', onOut);
        document.removeEventListener('keydown', onKey);
        const kept = [...picked];
        unplug();
        keep(kept);
        lit.forEach((element) => element.classList.remove('fx-drop', 'is-over'));
        dons.forEach((don) => {
            don.classList.remove('fx-select');
            don.removeAttribute('tabindex');
        });
    };

    return () => close();
}

/** La carte du terrain du joueur que le serveur désigne, par son identité ; `null` si elle n'est pas dessinée. */
function cardOf(root, id) {
    return [...root.querySelectorAll('[data-half=bottom] .op-slot .op-card[data-id]')]
        .find((node) => node.dataset.id === id) ?? null;
}
