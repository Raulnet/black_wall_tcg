/*
 * LE GESTE DES CARTES CONSULTÉES — cyberpunk E9/5.36, la séquence B12 de `cp-anim-kit.html`. Ce module n'appelle PAS la
 * couche d'animation lui-même : `board-gesture.js`, sa seule porte, lui passe `A` (`window.CpAnim`).
 *
 *   - `keepLook()` garde, AVANT que la page peigne l'état d'après, chaque carte que la fenêtre de consultation montrait
 *     (`[data-look-card]`) : son identité servie, son rectangle et sa face ;
 *   - `look()` joue le pas : une carte révélée s'illumine dans la fenêtre (« Révélée », 5.1.10) ; une carte déplacée
 *     part de la place qu'elle avait dans la fenêtre vers la main ou le deck que le pas nomme (5.1.10, 5.1.12, 5.1.13),
 *     de dos vers le deck. Une carte déplacée que le pas nomme par sa place (le siège ne la voit plus) est appariée,
 *     dans l'ordre, aux cartes gardées que le pas ne nomme pas — seulement quand leurs nombres sont égaux.
 *
 * Rien n'est décidé : seulement recopié de ce que la page peignait et de ce que le pas sert.
 */

import { sideOf } from './board-read.js';
import { plain } from './board-html.js';

/**
 * @param {HTMLElement} root
 * @param {{name: string}|null} gesture
 */
export function keepLook(root, gesture) {
    if (gesture?.name !== 'look') {
        return null;
    }
    const cards = [...root.querySelectorAll('[data-look-card]')].map((figure) => {
        const card = figure.querySelector('.cp-card');

        return card ? { id: figure.dataset.lookCard, rect: card.getBoundingClientRect(), html: card.outerHTML } : null;
    }).filter(Boolean);

    return cards.length > 0 ? { cards } : null;
}

/** Chaque carte déplacée et la carte gardée d'où elle part. */
function pairs(gesture, kept) {
    const named = gesture.moved.map((one) => ({ one, from: kept.cards.find((card) => card.id === one.card) ?? null }));
    const lost = named.filter((pair) => pair.from === null);
    const free = kept.cards.filter((card) => !named.some((pair) => pair.from === card));
    if (lost.length > 0 && lost.length === free.length) {
        lost.forEach((pair, i) => { pair.from = free[i]; });
    }

    return named.filter((pair) => pair.from !== null);
}

/** Où la carte arrive : sa carte peinte dans la main, sinon la zone que le pas nomme. */
function destinationOf(root, model, one) {
    const side = sideOf(model, one.seat);
    const hand = root.querySelector(`[data-k="${side}-hand"]`);
    const painted = one.to === 'hand' ? hand?.querySelector(`.cp-card[data-id="${CSS.escape(one.card)}"]`) : null;
    const area = one.to === 'hand' ? hand : root.querySelector(`[data-k="${side}-${one.to}"]`);

    return painted?.closest('.cp-hcard') ?? painted ?? area?.querySelector('.cp-pile') ?? area ?? null;
}

/** Un départ : un fantôme de la carte vole de sa place dans la fenêtre jusqu'à sa destination. */
function fly(A, root, pair, dest) {
    const to = A.rect(dest);
    const ghost = A.ghost(pair.from.html, pair.from.rect, root.querySelector('[data-look-slot]') ?? root);
    const landing = dest.classList.contains('cp-hcard') ? dest : null;
    landing?.classList.add('cp-landing');

    return A.fly(ghost, pair.from.rect, to, A.t(root, '--ca-t-move'), pair.one.to === 'deck' ? A.backHtml(false) : null)
        .then(() => {
            ghost.remove();
            landing?.classList.remove('cp-landing');
        });
}

/**
 * @param {object} A
 * @param {HTMLElement} root
 * @param {object} model l'état d'après, déjà peint
 * @param {object} gesture `lookGestureOf()`
 * @param {object|null} kept `keepLook()`
 * @param {{t: object}} ctx
 */
export async function look(A, root, model, gesture, kept, ctx) {
    const shown = gesture.shown.map((id) => root.querySelector(`[data-look-card="${CSS.escape(id)}"] .cp-card`))
        .filter(Boolean);
    if (shown.length > 0) {
        await A.batch(shown, (card) => A.glow(card, plain(ctx.t, 'look.revealed')));
    }
    if (!kept) {
        return;
    }
    const moves = pairs(gesture, kept).map((pair) => ({ pair, dest: destinationOf(root, model, pair.one) }))
        .filter((move) => move.dest);
    await A.batch(moves, (move) => fly(A, root, move.pair, move.dest));
}
