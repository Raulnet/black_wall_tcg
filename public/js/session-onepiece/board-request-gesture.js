/*
 * LES DEMANDES D'EFFET À L'ÉCRAN, posées sur le plateau — one-piece E6/4.16. La moitié DOM de `board-request.js`.
 *
 * CIBLER (6.1, démos B13 et B15) : les candidates que l'offre nomme s'entourent l'une après l'autre (`OpAnim.offer`,
 * primitive 13) et prennent le focus (`tabindex`) ; les autres cartes ne réagissent pas. Pendant un ciblage du terrain,
 * les mains s'abaissent (§ 5 point 6, `lowerHands()`) ; quand une candidate est dans la main du joueur (B15), la main
 * reste montrée. Une désignation d'une carte part au clic ; une désignation de plusieurs se sélectionne (`.fx-answer`,
 * l'ordre des clics) et la Demande est redessinée à chaque clic — le compte, « Confirm » offert seulement quand le
 * compte est une taille servie. `Entrée` sur une candidate qui a le focus la sélectionne ; les boutons de la Demande
 * (« Confirm » Entrée, « Choose nothing » Échap) sont ceux de `board-play.js`, qui envoie l'identifiant qu'ils portent.
 *
 * UNE OPTION (6.5) : la modale (`op-veil`), un clic ou la touche `1`, `2`, … ; elle se retire avant l'envoi.
 *
 * Il ne décide rien : une carte n'est marquée que parce que l'offre la nomme, rien ne part avant un geste, et
 * l'identifiant envoyé est celui que l'offre sert ou que la grammaire de son arrangement écrit (le serveur le juge).
 */

import { CHOSEN, KEY_CONFIRM, OFFERED, TARGET, answerOf, optionsHtml, requestAskHtml, requestOf, startSelection,
    toggled } from './board-request.js';
import { lowerHands } from './board-hands.js';

/** Les cartes dessinées de face que la demande peut nommer : le terrain des deux sièges, la main du joueur. */
const CARDS = '[data-half] .op-card[data-id], [data-hand=bottom] .op-card[data-id]';

/**
 * Branche le geste d'une demande d'effet ; rend son retrait. `done({actionId, pressed, settled})` une fois, pour un
 * ciblage d'une carte ou une option ; les autres réponses passent par les boutons de la Demande.
 */
export function requestGesture(root, model, context, done) {
    const request = requestOf(model);
    if (request?.kind === TARGET) {
        return targetGesture(root, model, context, request, done);
    }
    if (request?.kind === 'options') {
        return optionsGesture(root, model, context, done);
    }

    return () => {};
}

function targetGesture(root, model, { t, catalogue }, request, done) {
    const cards = [...root.querySelectorAll(CARDS)].filter((node) => request.candidates.includes(node.dataset.id));
    const raise = request.inHand ? () => {} : lowerHands(root);
    let selection = startSelection(request);
    if (cards.length > 0) {
        window.OpAnim.offer(cards, OFFERED);
    }
    cards.forEach((card) => card.setAttribute('tabindex', '0'));
    const paint = () => {
        cards.forEach((card) => card.classList.toggle(CHOSEN, selection.includes(card.dataset.id)));
        const box = root.querySelector('[data-ask] .op-side__ask');
        const html = request.multi ? requestAskHtml(model, t, catalogue, selection) : null;
        if (box && html !== null) {
            box.innerHTML = html;
        }
    };
    const pick = (card) => {
        const id = card.dataset.id;
        if (!request.multi) {
            close();
            card.classList.add(CHOSEN);
            done({ actionId: request.picks.get(id) ?? answerOf(request, [id]), pressed: card,
                settled: window.OpAnim.press(card) });

            return;
        }
        selection = toggled(request, selection, id);
        window.OpAnim.press(card);
        paint();
    };
    const onClick = (event) => {
        const card = event.target.closest?.('.op-card[data-id]');
        if (card && cards.includes(card)) {
            event.preventDefault();
            pick(card);
        }
    };
    // `Entrée` sur une candidate non choisie qui a le focus la choisit — avant les boutons de la Demande (phase de
    // capture) ; sur une carte déjà choisie (celle qu'un clic vient de prendre), elle valide, comme l'épreuve le dit.
    const onKey = (event) => {
        const focused = document.activeElement;
        if (event.key?.toLowerCase() === KEY_CONFIRM && cards.includes(focused) && !event.repeat
            && !selection.includes(focused.dataset.id)
            && toggled(request, selection, focused.dataset.id) !== selection) {
            event.preventDefault();
            event.stopImmediatePropagation();
            pick(document.activeElement);
        }
    };
    root.addEventListener('click', onClick);
    document.addEventListener('keydown', onKey, true);
    paint();
    let close = () => {
        close = () => {};
        root.removeEventListener('click', onClick);
        document.removeEventListener('keydown', onKey, true);
        cards.forEach((card) => {
            card.classList.remove(OFFERED, CHOSEN);
            card.removeAttribute('tabindex');
        });
        raise();
    };

    return () => close();
}

function optionsGesture(root, model, { t, catalogue }, done) {
    const host = root.querySelector('.op-table') ?? root;
    const veil = document.createElement('div');
    veil.className = 'op-veil';
    veil.dataset.request = 'options';
    veil.innerHTML = optionsHtml(model, t, catalogue);
    host.appendChild(veil);
    const buttons = [...veil.querySelectorAll('[data-answer]')];
    buttons[0]?.focus();
    let answered = false;
    const choose = (button) => {
        answered = true;
        close();
        done({ actionId: button.dataset.answer, pressed: root.querySelector('[data-ask] .op-side__ask') ?? root,
            settled: window.OpAnim.press(button).then(() => veil.remove()) });
    };
    const onClick = (event) => {
        const button = event.target.closest?.('[data-answer]');
        if (button && buttons.includes(button)) {
            choose(button);
        }
    };
    const onKey = (event) => {
        if (event.altKey || event.ctrlKey || event.metaKey || event.repeat) {
            return;
        }
        const button = buttons.find((one) => one.dataset.key === event.key);
        if (button) {
            event.preventDefault();
            choose(button);
        }
    };
    veil.addEventListener('click', onClick);
    document.addEventListener('keydown', onKey);
    let close = () => {
        close = () => {};
        veil.removeEventListener('click', onClick);
        document.removeEventListener('keydown', onKey);
    };

    // Retiré sans réponse (une concession) : la modale part avec ses écouteurs.
    return () => {
        close();
        if (!answered) {
            veil.remove();
        }
    };
}
