/*
 * ÊTRE ATTAQUÉ À L'ÉCRAN, posé sur le plateau — one-piece E6/4.8, E6/4.30. La moitié DOM de `board-battle.js`.
 *
 *   - LA FLÈCHE au rendu direct (`drawArrow()`) : de l'attaquant à sa cible, fixe (`OpAnim.strikeTo`), recalculée à
 *     chaque pose et au redimensionnement ; sans cible servie, ou hors combat, elle est retirée. Une page rechargée en
 *     plein combat la repose donc depuis `battle` seul ;
 *   - LE BLOCAGE (`blockGesture()`) : les `[Bloqueur]` offerts s'allument (`.fx-select`) ; un clic envoie
 *     `block:{carte}`. « Don't block » est un bouton de la Demande (`board-play.js`), sur `Échap` (ADR 0434) ;
 *   - LE CONTRE (`counterGesture()`, E6/4.30, ADR 0428) : les cartes de la main offertes — Personnages et Événements
 *     `[Contre]` — sont marquées par le rendu direct (`handMarks()`) ; un DOUBLE CLIC envoie, le bonus d'un Personnage
 *     allant à la carte attaquée ; un clic simple n'envoie rien. `C` (ou le bouton « Counter… ») prend la première
 *     carte offerte, qui se lève (`.fx-answer`), et `Entrée` l'envoie ; `Échap` défait ce choix (sinon `Échap` est
 *     « Don't counter », le bouton de la Demande). Un Événement envoyé ouvre le tampon (`awaiting: pay`), sauf si les
 *     DON!! inclinées d'avance le couvrent ; celles-ci s'inclinent pendant la demande par le geste de la 4.29
 *     (`board-engage-gesture.js`, branché à côté par `board-play.js`).
 *
 * Il ne décide rien : une carte n'est marquée que parce que l'offre la nomme, l'identifiant envoyé est celui que le
 * serveur sert ; la carte prise au clavier n'est qu'un état de la page, rien n'est posé avant la réponse du serveur
 * (ADR 0423).
 */

import { CHOSEN, COUNTER_CLICKS, KEY_COUNTER, KEY_SEND, OFFERED, arrowOf, blockOffers, counterGestureOf,
    counterReceiverHtml, counterSends } from './board-battle.js';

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

/** Une touche lue sans modificateur ni répétition, en minuscules ; `null` sinon. */
function keyOf(event) {
    if (event.altKey || event.ctrlKey || event.metaKey || event.repeat || typeof event.key !== 'string') {
        return null;
    }

    return event.key.toLowerCase();
}

/**
 * Le contre (E6/4.30, ADR 0428) : branche le geste, rend son retrait. `done({actionId, pressed, settled})` une fois,
 * au double clic sur une carte offerte — ou `C` puis `Entrée`.
 */
export function counterGesture(root, model, catalogue, t, done) {
    const sends = counterSends(model);
    const hand = root.querySelector('[data-hand="bottom"]');
    const cards = [...hand.children].filter((node) => node.classList.contains('op-card') && sends.has(node.dataset.id));
    const why = root.querySelector('[data-ask] [data-counter-why]');
    const said = why?.innerHTML ?? '';
    let chosen = null;
    let first = null;

    const unpick = () => {
        chosen?.classList.remove(CHOSEN);
        chosen = null;
        if (why) {
            why.innerHTML = said;
        }
    };
    const pick = (card) => {
        unpick();
        chosen = card;
        card.classList.add(CHOSEN);
        if (why) {
            const number = card.dataset.card;
            why.innerHTML = counterReceiverHtml(catalogue?.[number]?.name ?? number, t);
        }
    };
    const send = (actionId, pressed) => {
        close();
        done({ actionId, pressed, settled: window.OpAnim.press(pressed) });
    };
    const cardOf = (event) => {
        const card = event.target.closest?.('.op-card[data-id]') ?? null;

        return card && cards.includes(card) ? card : null;
    };
    // Un clic simple n'envoie rien : il note la carte, et le double clic ne part que si ses deux clics sont tombés sur
    // elle.
    const onClick = (event) => {
        if (event.target.closest?.('[data-counter-pick]')) {
            event.preventDefault();
            if (cards[0]) {
                pick(cards[0]);
            }

            return;
        }
        const card = cardOf(event);
        if (card) {
            event.preventDefault();
            first = event.detail <= 1 ? card : first;
        }
    };
    const onDouble = (event) => {
        const card = cardOf(event);
        const actionId = card && card === first ? counterGestureOf(sends, card.dataset.id, COUNTER_CLICKS) : null;
        if (actionId !== null) {
            event.preventDefault();
            send(actionId, card);
        }
    };
    // En capture : `Échap` défait le choix de la carte AVANT que le bouton « Don't counter » (même touche) ne réponde ;
    // `Entrée` envoie la carte prise au clavier, et rien sans elle.
    const onKey = (event) => {
        const key = keyOf(event);
        if (chosen && (key === 'escape' || key === KEY_SEND)) {
            event.preventDefault();
            event.stopImmediatePropagation();
            if (key === KEY_SEND) {
                send(sends.get(chosen.dataset.id), chosen);
            } else {
                unpick();
            }
        } else if (key === KEY_COUNTER && cards[0] && !chosen) {
            event.preventDefault();
            pick(cards[0]);
        }
    };
    root.addEventListener('click', onClick);
    root.addEventListener('dblclick', onDouble);
    document.addEventListener('keydown', onKey, true);
    let close = () => {
        close = () => {};
        root.removeEventListener('click', onClick);
        root.removeEventListener('dblclick', onDouble);
        document.removeEventListener('keydown', onKey, true);
        chosen?.classList.remove(CHOSEN);
    };

    return () => close();
}
