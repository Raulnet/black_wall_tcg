/*
 * LA FENÊTRE DE CONSULTATION BRANCHÉE, ouverte sur le plateau — one-piece E6/4.17. La moitié DOM de `board-look.js`.
 *
 * Elle ouvre `OpLook` (`public/onepiece/ink-panel/op-look.js`, § 6 ter, qui ne s'édite pas) avec ce que la demande
 * servie décrit : les cartes regardées naissent de la pile du deck (`from`), les cartes de la main viennent de la main
 * (`move`, B16, B18), les effets à ordonner sont la carte et le texte servi (`entries`, B9). Les trois chemins de
 * l'épreuve sont ceux de la fenêtre : glisser, les boutons sous chaque carte, le clavier (l'initiale du bouton, ↑ ↓,
 * Alt + ← →, Entrée). « Valider » reste éteint tant qu'une taille servie n'est pas tenue (`valid`), et une carte que
 * l'offre ne nomme pas ne quitte pas sa case (`eligible`).
 *
 * Une candidate que le plateau ne dessine pas (E6/4.17.2) est posée DE DOS, une carte ou une DON!! (`.op-card--don`, le
 * dos de la pile du deck DON!! de l'épreuve), son identifiant servi sur l'élément (`data-id`) : `OpLook` retire
 * `is-facedown` de toute carte qu'il range (il ne connaît que des cartes regardées), la classe est donc rendue aux
 * cartes de dos sitôt la fenêtre ouverte. Le refus servi a son bouton au pied (« Choose nothing »), qu'Échap presse.
 *
 * Validée, la fenêtre rend la répartition une seule fois ; l'identifiant envoyé est celui que `lookAnswer()` en
 * compose, le serveur le juge. Les cartes venues de la main y retournent, la fenêtre se ferme en fondu, puis le pas du
 * rang reçu se joue (les mouvements de la E5/4.20) — elle ne décide rien.
 */

import { cardHtml, escapeHtml } from './board-view.js';
import { KEY_REFUSE, sourceName } from './board-request.js';
import { DON, EFFECTS, NOTHING, lookAnswer, lookOptions, lookProblem, lookRefusal } from './board-look.js';

const HAND = '[data-hand="bottom"]';
const DECK = '[data-zone=deck] .op-pile';

/** La pile du deck du joueur (sa moitié du plateau), d'où naissent les cartes regardées. */
function deckOf(root) {
    return root.querySelector('[data-half=bottom]')?.querySelector(DECK) ?? null;
}

/** Une carte dessinée de face depuis son numéro servi, de dos sans lui — la consultation d'une pile aussi (E6/4.23). */
export function drawn(card, game) {
    const holder = document.createElement('div');
    holder.innerHTML = cardHtml(card.number ? { id: card.id, number: card.number } : null, game.catalogue, game.t);

    return holder.firstElementChild;
}

/**
 * Une candidate que le plateau ne dessine pas, de dos (E6/4.17.2) : une carte, ou une DON!! du deck DON!!, l'identité
 * servie portée telle quelle — l'écran ne sait pas quelle carte c'est.
 */
export function unseen(card, game) {
    const element = document.createElement('div');
    element.className = `op-card is-facedown${card.face === DON ? ' op-card--don' : ''}`;
    element.dataset.id = card.id;
    element.dataset.unseen = card.face;
    element.setAttribute('role', 'img');
    element.setAttribute('aria-label', game.t.text(card.face === DON ? 'look.unseen_don' : 'card.facedown'));

    return element;
}

/** Les cartes de la fenêtre : celles de la main viennent de la main, les autres sont dessinées (de dos sans face). */
function cardsOf(game, look) {
    const hand = game.root.querySelector(HAND);
    const nodes = [...(hand?.querySelectorAll('.op-card[data-id]') ?? [])];
    const mine = new Map(nodes.map((node) => [node.dataset.id, node]));
    const move = look.cards.length > 0 && look.cards.every((card) => card.from === 'hand' && mine.has(card.id));

    return { move, cards: look.cards.map((card) => {
        if (move) {
            return mine.get(card.id);
        }

        return card.face ? unseen(card, game) : drawn(card, game);
    }) };
}

/** Le refus servi au pied de la fenêtre : Échap le presse, comme « Choose nothing » au panneau (E6/4.17.2). */
function refusalKey(veil) {
    const button = veil?.querySelector(`[data-act="${NOTHING}"]`) ?? null;
    if (button === null) {
        return;
    }
    veil.addEventListener('keydown', (event) => {
        if (event.key.toLowerCase() === KEY_REFUSE && !button.disabled) {
            event.preventDefault();
            button.click();
        }
    });
}

/**
 * Pose la demande dans la fenêtre et attend sa validation : `{actionId, pressed, settled}`, la forme des autres
 * réponses de `board-play.js`.
 */
export async function lookGesture(game, model, look) {
    const { root, t } = game;
    const options = {
        ...lookOptions(look, model, t, sourceName(model, game.catalogue)),
        valid: (counts) => {
            const problem = lookProblem(look, counts);

            return problem === null ? true : t.text(problem.key, problem.holes);
        },
    };
    let move = false;
    if (look.kind === EFFECTS) {
        options.entries = look.entries.map((entry) => ({ id: entry.id,
            card: drawn({ id: entry.card, number: entry.number }, game),
            text: escapeHtml(entry.text ?? '') }));
    } else {
        const shown = cardsOf(game, look);
        move = shown.move;
        options.cards = shown.cards;
        options.eligible = (card, key) => {
            const refusal = lookRefusal(look, card.dataset.id, key);

            return refusal === null ? true : t.text(refusal);
        };
        if (move) {
            options.move = true;
        } else if (look.cards.every((card) => card.from === 'deck') && deckOf(root)) {
            options.from = deckOf(root);
        }
    }
    const host = root.querySelector('.op-table');
    const opened = window.OpLook.open(host, options);
    // `OpLook` a rangé les cartes et posé sa fenêtre en ouvrant : les cartes de dos retrouvent leur dos.
    (options.cards ?? []).filter((card) => card.dataset?.unseen).forEach((card) => card.classList.add('is-facedown'));
    refusalKey([...host.querySelectorAll('.op-look-veil')].pop());
    const result = await opened;
    const placed = {};
    for (const [key, items] of Object.entries(result.zones)) {
        placed[key] = items.map((item) => (look.kind === EFFECTS ? item.dataset.fx
            : item.querySelector('.op-card')?.dataset.id)).filter(Boolean);
    }
    // Les cartes venues de la main y retournent (la forme du mulligan) : le pas qui suit les y trouve.
    const hand = root.querySelector(HAND);
    const back = move ? Object.values(result.zones).flat().map((item) => item.querySelector('.op-card')).filter(Boolean)
        : [];
    const returning = window.OpAnim.batch(back, (card, i) => window.OpAnim.move(card, hand, { index: i }));

    return {
        actionId: lookAnswer(look, placed, result.action),
        pressed: root.querySelector('[data-ask] .op-side__ask') ?? root,
        settled: Promise.all([returning, result.close()]),
    };
}
