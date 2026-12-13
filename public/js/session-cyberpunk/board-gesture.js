/*
 * LES GESTES DE LA MISE EN PLACE — cyberpunk E9/5.1, la séquence B1 de `cp-anim-kit.html`. Le seul module qui appelle
 * la couche d'animation (`window.CpAnim`, `public/cyberpunk/night-city/cp-anim.js`, recopiée à l'octet du design et
 * jamais éditée) : il ne DÉCIDE d'aucun geste, il joue celui que le pas servi nomme (`gestureOf()`), sur un plateau
 * DÉJÀ PEINT dans l'état d'après. Une animation finie laisse le DOM tel que la projection l'a posé — la règle du guide
 * des animations (§1) : l'animation illustre un pas, elle ne le décide pas.
 *
 * Les pièces qui arrivent sont masquées par une classe de la page (`cp-landing`, `cp-board.css`) le temps de leur vol,
 * jamais par un `style=""` ; ce qui vole est un fantôme de la couche (`.ca-layer`), retiré à l'arrivée.
 *
 * Le mouvement réduit est celui de la couche : `prefers-reduced-motion` y pose `--ca-reduced`, les trajets durent 0 et
 * ce qui est montré (les d20, la bannière) garde sa tenue (§6). Sans la couche (un script qui n'a pas chargé), aucun
 * geste ne se joue et la page reste peinte.
 */

import { plain } from './board-html.js';
import { sideOf } from './board-read.js';
import { rollsOf } from './board-setup.js';

const anim = () => window.CpAnim ?? null;

const zone = (root, key) => root.querySelector(`[data-k="${key}"]`);

/** Une pièce peinte arrive depuis une pile : masquée, un fantôme vole de la pile jusqu'à elle, puis elle se montre. */
function landFrom(A, root, piece, pile, faceUp) {
    const stack = pile.querySelector('.cp-pile') ?? pile;
    const from = A.rect(stack);
    const to = A.rect(piece);
    const ghost = A.ghost(A.backHtml(false), from, stack);
    const face = faceUp ? piece.cloneNode(true) : null;
    face?.classList.remove('cp-landing');

    return A.fly(ghost, from, to, A.t(root, '--ca-t-move'), face).then(() => {
        ghost.remove();
        piece.classList.remove('cp-landing');
    });
}

/** Un lot de pièces peintes qui arrivent d'une même pile, décalées (primitive 2). */
function land(A, root, pieces, pile, faceUp) {
    if (!pile || pieces.length === 0) {
        return Promise.resolve();
    }
    pieces.forEach((piece) => piece.classList.add('cp-landing'));

    return A.batch(pieces, (piece) => landFrom(A, root, piece, pile, faceUp));
}

/** 1.2 — un d20 chacun au centre, la face tirée servie (`revealed.rolls`), puis la tenue de lecture. */
async function roll(A, root, model, step) {
    const host = root.querySelector('.cp-cred') ?? root.querySelector('.cp-gigs');
    const { rolls } = rollsOf(step);
    if (!host || rolls.length !== 2) {
        return;
    }
    const ghosts = await Promise.all(rolls.map((value, seat) => A.roll(host, 20, value, sideOf(model, seat))));
    const box = A.rect(host);
    ghosts.forEach((ghost, seat) => {
        const left = sideOf(model, seat) === 'p1' ? box.left - 70 : box.right + 10;
        ghost.style.left = `${left}px`;
        ghost.setAttribute('data-roll', sideOf(model, seat));
    });
    await A.wait(A.hold(root));
    ghosts.forEach((ghost) => ghost.remove());
}

/** 1.4 → 1.8 · 1.11 — les mélanges, les Legends posées, puis la main de départ (face pour vous, dos pour l'autre). */
async function deal(A, root) {
    await Promise.all(['p1', 'p2'].map((side) => A.shuffle(zone(root, `${side}-deck`))));
    await Promise.all(['p1', 'p2'].map((side) => {
        const slots = [...(zone(root, `${side}-legends`)?.querySelectorAll('.cp-legend-slot > .cp-spot') ?? [])];

        return land(A, root, slots, zone(root, `${side}-deck`), false);
    }));
    await Promise.all([
        land(A, root, [...root.querySelectorAll('.cp-hand > .cp-hcard')], zone(root, 'p1-deck'), true),
        land(A, root, [...root.querySelectorAll('.cp-hand-top > .cp-back')], zone(root, 'p2-deck'), false),
    ]);
}

/** 7.9.3 — la main reprise après un mulligan : le mélange du deck, puis les nouvelles cartes. */
async function redraw(A, root, model, seat) {
    const side = sideOf(model, seat);
    await A.shuffle(zone(root, `${side}-deck`));
    const pieces = side === 'p1' ? root.querySelectorAll('.cp-hand > .cp-hcard')
        : root.querySelectorAll('.cp-hand-top > .cp-back');
    await land(A, root, [...pieces], zone(root, `${side}-deck`), side === 'p1');
}

/** 1.9, déplacé après les mulligans (ADR 0674) — les Legends que la projection peint dépensées se couchent. */
async function spend(A, root, model, seat) {
    const legends = zone(root, `${sideOf(model, seat)}-legends`);
    const spots = [...(legends?.querySelectorAll('.cp-spot.is-spent') ?? [])];
    spots.forEach((spot) => spot.classList.remove('is-spent'));
    await A.spend(spots, true);
}

function banner(A, root, title, sub) {
    return A.banner(root.querySelector('[data-k="play"]') ?? root, title, sub);
}

/**
 * Joue le geste nommé par le pas servi, le plateau déjà peint dans l'état d'après.
 *
 * @param {{name: string, seat: number|null, step: object}} gesture
 * @param {HTMLElement} root
 * @param {object} model
 * @param {{t: object}} ctx
 */
export async function playGesture(gesture, root, model, ctx) {
    const A = anim();
    if (!A || !gesture) {
        return;
    }
    const side = gesture.seat === null ? null : sideOf(model, gesture.seat);
    switch (gesture.name) {
        case 'roll':
            return roll(A, root, model, gesture.step);
        case 'deal':
            return deal(A, root);
        case 'redraw':
            return gesture.seat === null ? undefined : redraw(A, root, model, gesture.seat);
        case 'spend':
            return gesture.seat === null ? undefined : spend(A, root, model, gesture.seat);
        case 'begin':
            return banner(A, root, plain(ctx.t, 'banner.begin'), side ? plain(ctx.t, `banner.begin_${side}`) : '');
        case 'chosen':
            return side ? banner(A, root, plain(ctx.t, `banner.${gesture.step.actionId}_${side}`), '') : undefined;
        default:
            return undefined;
    }
}

/**
 * La main rendue par un mulligan (`use_mulligan`), jouée AVANT de repeindre : les cartes de la main peinte repartent
 * au deck, face cachée (B1, « Mulligan : 6 cartes rendues »).
 */
export function returnHand(root) {
    const A = anim();
    const deck = zone(root, 'p1-deck');
    const cards = [...root.querySelectorAll('.cp-hand > .cp-hcard')].reverse();
    if (!A || !deck || cards.length === 0) {
        return Promise.resolve();
    }

    return A.batch(cards, (card) => A.leave(card, deck, { down: true }));
}

/**
 * La fenêtre du mulligan s'ouvre (F) et la main peinte y vient en grand, une carte à la fois, depuis la main.
 *
 * @param {HTMLElement} root
 */
export async function openMulligan(root) {
    const A = anim();
    if (!A) {
        root.dataset.modal = 'mull';

        return;
    }
    const grid = root.querySelector('[data-k="mull-grid"]');
    const big = [...(grid?.querySelectorAll('.cp-card') ?? [])];
    big.forEach((card) => card.classList.add('cp-landing'));
    await A.modal(root, 'mull', true);
    await A.batch(big, (card) => {
        const source = root.querySelector(`.cp-hand .cp-card[data-id="${CSS.escape(card.dataset.id ?? '')}"]`);
        if (!source) {
            card.classList.remove('cp-landing');

            return null;
        }
        const from = A.rect(source);
        const ghost = A.ghost(source, from, root);

        return A.fly(ghost, from, A.rect(card), A.t(root, '--ca-t-move')).then(() => {
            ghost.remove();
            card.classList.remove('cp-landing');
        });
    });
}

/** La fenêtre du mulligan se ferme, la réponse acceptée. */
export function closeMulligan(root) {
    const A = anim();
    if (!A) {
        root.dataset.modal = '';

        return Promise.resolve();
    }

    return A.modal(root, 'mull', false);
}
