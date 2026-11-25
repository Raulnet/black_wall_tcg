/*
 * ÊTRE ATTAQUÉ À L'ÉCRAN, posé sur le plateau — one-piece E6/4.8. La moitié DOM de `board-battle.js`.
 *
 *   - LA FLÈCHE au rendu direct (`drawArrow()`) : de l'attaquant à sa cible, fixe (`OpAnim.strikeTo`), recalculée à
 *     chaque pose et au redimensionnement ; sans cible servie, ou hors combat, elle est retirée. Une page rechargée en
 *     plein combat la repose donc depuis `battle` seul ;
 *   - LE BLOCAGE (`blockGesture()`) : les `[Bloqueur]` offerts s'allument (`.fx-select`) ; un clic envoie
 *     `block:{carte}`. « Don't block » est un bouton de la Demande (`board-play.js`) ;
 *   - LE CONTRE (`counterGesture()`) : les Personnages de la main offerts sont marqués par le rendu direct
 *     (`handMarks()`) ; un clic — ou `C`, la première carte offerte — choisit la carte. Un seul receveur offert : le
 *     clic envoie. Plusieurs : la carte se lève (`.fx-answer`), les receveurs offerts s'allument, un second clic envoie ;
 *     `Échap` défait le choix de la carte (sinon `Échap` est « Don't counter », le bouton de la Demande).
 *
 * Il ne décide rien : une carte n'est marquée que parce que l'offre la nomme, l'identifiant envoyé est celui que le
 * serveur sert ; le choix d'une carte avant son receveur n'est qu'un état de la page, rien n'est posé avant la réponse
 * du serveur (ADR 0423).
 */

import { CHOSEN, KEY_COUNTER, OFFERED, arrowOf, blockOffers, counterOffers, counterPick, counterReceiverHtml }
    from './board-battle.js';

/** Les cartes en jeu du plateau (attributs sans guillemets : un sélecteur) — les mains n'en sont pas. */
const BOARD_CARDS = '.op-bd [data-half] .op-card[data-id]';

const byId = (root, id) => [...root.querySelectorAll(BOARD_CARDS)].find((node) => node.dataset.id === id) ?? null;

/** La flèche du combat, posée depuis l'état : fixe vers la cible servie, ou retirée. */
export function drawArrow(root, model) {
    const svg = root.querySelector('.op-bd .op-strike');
    if (!svg) {
        return;
    }
    const arrow = arrowOf(model);
    const src = arrow ? byId(root, arrow.attacker) : null;
    const tgt = arrow ? byId(root, arrow.target) : null;
    if (!src || !tgt || !window.OpAnim) {
        svg.style.display = 'none';
        delete svg.dataset.attacker;
        delete svg.dataset.target;

        return;
    }
    window.OpAnim.strikeTo(svg, src, tgt);
    svg.dataset.attacker = arrow.attacker;
    svg.dataset.target = arrow.target;
}

/**
 * Le blocage : branche le geste, rend son retrait. `done({actionId, pressed, settled})` une fois, au clic sur un
 * `[Bloqueur]` offert.
 */
export function blockGesture(root, model, done) {
    const offers = blockOffers(model.actions);
    const cards = [...root.querySelectorAll(BOARD_CARDS)].filter((node) => offers.has(node.dataset.id));
    cards.forEach((card) => card.classList.add(OFFERED));
    const onClick = (event) => {
        const card = event.target.closest?.('.op-card[data-id]');
        if (!card || !cards.includes(card)) {
            return;
        }
        event.preventDefault();
        close();
        done({ actionId: offers.get(card.dataset.id), pressed: card, settled: window.OpAnim.press(card) });
    };
    root.addEventListener('click', onClick);
    let close = () => {
        close = () => {};
        root.removeEventListener('click', onClick);
        cards.forEach((card) => card.classList.remove(OFFERED));
    };

    return () => close();
}

/**
 * Le contre : branche le geste, rend son retrait. `done({actionId, pressed, settled})` une fois, quand une carte de
 * Contre et son receveur sont choisis.
 */
export function counterGesture(root, model, catalogue, t, done) {
    const offers = counterOffers(model.actions);
    const hand = root.querySelector('[data-hand="bottom"]');
    const cards = [...hand.children].filter((node) => node.classList.contains('op-card') && offers.has(node.dataset.id));
    const why = root.querySelector('[data-ask] [data-counter-why]');
    const said = why?.innerHTML ?? '';
    let chosen = null;
    let lit = [];

    const unpick = () => {
        chosen?.classList.remove(CHOSEN);
        lit.forEach((card) => card.classList.remove(OFFERED));
        chosen = null;
        lit = [];
        if (why) {
            why.innerHTML = said;
        }
    };
    const send = (actionId, pressed) => {
        close();
        done({ actionId, pressed, settled: window.OpAnim.press(pressed) });
    };
    const pick = (card) => {
        const picked = counterPick(offers, card.dataset.id);
        if (picked === null) {
            return;
        }
        if (picked.send) {
            send(picked.send, card);

            return;
        }
        unpick();
        chosen = card;
        card.classList.add(CHOSEN);
        lit = [...root.querySelectorAll(BOARD_CARDS)].filter((node) => picked.receivers.has(node.dataset.id));
        lit.forEach((node) => node.classList.add(OFFERED));
        if (why) {
            const number = card.dataset.card;
            why.innerHTML = counterReceiverHtml(catalogue?.[number]?.name ?? number, t);
        }
    };
    const onClick = (event) => {
        if (event.target.closest?.('[data-counter-pick]')) {
            event.preventDefault();
            if (cards[0]) {
                pick(cards[0]);
            }

            return;
        }
        const card = event.target.closest?.('.op-card[data-id]');
        if (!card) {
            return;
        }
        if (cards.includes(card)) {
            event.preventDefault();
            if (card === chosen) {
                unpick();
            } else {
                pick(card);
            }
        } else if (chosen && lit.includes(card)) {
            event.preventDefault();
            send(offers.get(chosen.dataset.id).get(card.dataset.id), card);
        }
    };
    // En capture : `Échap` défait le choix de la carte AVANT que le bouton « Don't counter » (même touche) ne réponde.
    const onKey = (event) => {
        if (event.altKey || event.ctrlKey || event.metaKey || event.repeat || typeof event.key !== 'string') {
            return;
        }
        const key = event.key.toLowerCase();
        if (key === 'escape' && chosen) {
            event.preventDefault();
            event.stopImmediatePropagation();
            unpick();
        } else if (key === KEY_COUNTER && cards[0] && !chosen) {
            event.preventDefault();
            pick(cards[0]);
        }
    };
    root.addEventListener('click', onClick);
    document.addEventListener('keydown', onKey, true);
    let close = () => {
        close = () => {};
        root.removeEventListener('click', onClick);
        document.removeEventListener('keydown', onKey, true);
        chosen?.classList.remove(CHOSEN);
        lit.forEach((node) => node.classList.remove(OFFERED));
    };

    return () => close();
}
