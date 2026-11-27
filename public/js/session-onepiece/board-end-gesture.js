/*
 * LA FIN DE PARTIE ET CONCÉDER, posées sur le plateau — one-piece E6/4.22. La moitié DOM de `board-end.js`.
 *
 * Trois choses, et rien d'autre :
 *   - `poseEnd()` — le RENDU DIRECT d'une partie finie, appelé par `render()` (`board.js`) à chaque pose : la bannière
 *     qui reste (`op-banner--end`), la marque de fin de chaque côté perdant (`op-bp.is-out`, `op-bp__end`), le tampon
 *     « KO! » sur le Leader battu sans Vie. Une partie finie rechargée s'ouvre donc sur la même bannière, posée sans
 *     son déroulé (`animation: none`) : le coup final n'est pas rejoué ;
 *   - `playEnd()` — l'appel `end` du lecteur de pas (`board-step.js`), la séquence des démos B10 à B10d : le tampon
 *     frappe le Leader (`op-anim-ko`, 7.1) et le deck vide secoue avec sa bulle (`refuse`, 7.2), ensemble ; puis la
 *     bannière se déroule et reste (`banner`, 7.5, 7.7, 7.8) ; puis chaque côté perdant reçoit sa marque (`badge`) ;
 *   - `concedeTool()` — le bouton « Concéder » des outils (3.14) et sa confirmation en modale (`op-veil`, `op-modal`) :
 *     « Annuler » (Échap) la referme sans rien envoyer, « Concéder » appelle `confirm()`, qui envoie (`board-play.js`).
 *     Tant que la modale est ouverte, les touches du plateau ne répondent pas : la confirmation ne répond à rien
 *     d'autre qu'à elle-même.
 *
 * Les éléments animés sont provisoires, comme ceux de `board-anim.js` : la pose qui suit les redessine.
 */

import { emptiedText, endShape, koHtml } from './board-end.js';
import { refusalHtml } from './board-anim.js';

/** Le temps du tampon sur le Leader, celui que la démo B10 donne à `op-anim-ko` (`A.play(me, 'op-anim-ko', 600)`). */
const STAMP = 600;

/** Le Leader et la pile du deck d'une demi-page, la touche qui annule (en minuscules, comme les autres modules). */
const LEADER = '[data-zone=lead] .op-card';
const DECK = '[data-zone=deck] .op-pile';
const ESCAPE = 'escape';

/** La bannière de fin, enfant direct du plateau. */
function isEnd(node) {
    return node.classList.contains('op-banner--end');
}

/** La partie finie, posée sans animation ; rien sans `outcome` (et ce qu'un rendu d'avant avait posé est retiré). */
export function poseEnd(root, model, t) {
    const board = root.querySelector('.op-bd');
    const halves = [...root.querySelectorAll('[data-half]')];
    const shape = model.outcome ? endShape(model.outcome, model.viewer, t, seatsOf(model)) : null;
    const shown = [...(board?.children ?? [])].find(isEnd) ?? null;
    halves.forEach((half) => half.classList.remove('is-out'));
    if (!shape) {
        shown?.remove();

        return;
    }
    if (!shown || shown.dataset.end !== shape.key) {
        shown?.remove();
        const banner = document.createElement('div');
        banner.className = `op-banner op-banner--end ${shape.banner.cls}`;
        banner.setAttribute('role', 'status');
        banner.dataset.end = shape.key;
        banner.innerHTML = shape.banner.html;
        // Posée, pas déroulée : une page rechargée ne rejoue pas la fin.
        banner.style.animation = 'none';
        board?.appendChild(banner);
    }
    for (const half of halves) {
        const mark = shape.marks.find((one) => String(one.seat) === half.dataset.seat);
        if (mark) {
            half.classList.add('is-out');
            half.insertAdjacentHTML('beforeend', mark.html);
        }
        const leader = half.querySelector(LEADER);
        const struck = shape.struck.some((seat) => String(seat) === half.dataset.seat);
        if (leader && struck && !leader.querySelector('.op-ko')) {
            leader.insertAdjacentHTML('beforeend', koHtml(t));
        }
    }
}

/**
 * L'appel `end` joué : le coup final et le deck vide ensemble, la bannière, les marques.
 *
 * @param {HTMLElement} root le plateau
 * @param {object} call l'appel `end` (`board-end.js`, `endCall()`)
 * @param {{t: object, viewer: number, half: function}} context `half(seat)` : la demi-page d'un siège
 */
export async function playEnd(root, call, { t, viewer, half }) {
    const anim = window.OpAnim;
    const shape = endShape(call, viewer, t);
    const board = root.querySelector('.op-bd');
    if (!shape || !board) {
        return;
    }
    const struck = shape.struck.map((seat) => half(seat)?.querySelector(LEADER))
        .filter(Boolean).map((leader) => {
            if (!leader.querySelector('.op-ko')) {
                leader.insertAdjacentHTML('beforeend', koHtml(t));
            }

            return anim.play(leader, 'op-anim-ko', STAMP, true);
        });
    const emptied = shape.emptied.map((seat) => {
        const deck = half(seat)?.querySelector(DECK);

        return deck ? anim.refuse(deck, refusalHtml(emptiedText(seat, viewer, t)), root.querySelector('.op-table'))
            : null;
    });
    await Promise.all([...struck, ...emptied]);
    [...board.children].filter(isEnd).forEach((old) => old.remove());
    const banner = await anim.banner(board, shape.banner.html, shape.banner.cls);
    banner.dataset.end = shape.key;
    await Promise.all(shape.marks.map((mark) => {
        const side = half(mark.seat);
        if (!side) {
            return null;
        }
        side.classList.add('is-out');

        return anim.badge(side, mark.html);
    }));
}

/** Le bouton « Concéder » montré ou retiré, selon ce que le rang posé permet (`concedeOffered()`). */
export function showConcede(root, offered) {
    const button = root.querySelector('[data-tool="concede"]');
    if (button) {
        button.hidden = !offered;
        button.disabled = !offered || button.dataset.sending === '1';
    }
}

/**
 * Le bouton « Concéder » et sa modale de confirmation, branchés une fois pour la partie.
 *
 * @param {HTMLElement} root le plateau
 * @param {function(): Promise<void>} confirm envoie la concession (`board-play.js`) ; le bouton reste éteint pendant
 */
export function concedeTool(root, confirm) {
    const button = root.querySelector('[data-tool="concede"]');
    const veil = root.querySelector('[data-concede]');
    if (!button || !veil) {
        return;
    }
    const close = () => {
        veil.hidden = true;
        button.setAttribute('aria-expanded', 'false');
        window.removeEventListener('keydown', onKey, true);
        button.focus();
    };
    // Pendant la confirmation, le plateau n'entend aucune touche (capture) : Échap annule, le reste (Tab, Entrée sur le
    // bouton qui a le focus) garde son effet natif.
    const onKey = (event) => {
        event.stopPropagation();
        if (event.key?.toLowerCase() === ESCAPE) {
            event.preventDefault();
            close();
        }
    };
    button.addEventListener('click', () => {
        if (button.disabled) {
            return;
        }
        veil.hidden = false;
        button.setAttribute('aria-expanded', 'true');
        window.addEventListener('keydown', onKey, true);
        veil.querySelector('[data-concede-cancel].op-btn')?.focus();
    });
    veil.addEventListener('click', async (event) => {
        if (event.target.closest('[data-concede-cancel]') || event.target === veil) {
            close();

            return;
        }
        if (!event.target.closest('[data-concede-confirm]')) {
            return;
        }
        close();
        button.dataset.sending = '1';
        button.disabled = true;
        try {
            await confirm();
        } finally {
            delete button.dataset.sending;
            button.disabled = button.hidden;
        }
    });
}

function seatsOf(model) {
    return (model.seats ?? []).map((seat) => seat.position);
}
