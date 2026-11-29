/*
 * LE DÉTAIL D'UNE CARTE AU PANNEAU « EN JEU » — one-piece E6/4.33 (ligne 8.1 de l'épreuve, démo D « jeu libre »).
 *
 * Au survol d'une carte de face du plateau — la main, les deux terrains, le dessus des Trash, la fenêtre de
 * consultation (`OpLook`, le mulligan compris), une carte tenue au panneau —, ou à la touche `I` sur la carte qui a le
 * focus (à défaut, sur la carte survolée), le panneau « En jeu » montre la carte agrandie, son nom, son numéro, ses
 * caractéristiques imprimées et son texte anglais entier : ce que le catalogue de la page sert (`data-cards`,
 * E6/4.12.1, ADR 0206), rien de plus. Une carte de dos, ou un numéro que le catalogue ne porte pas, n'a pas de détail.
 *
 * LE PANNEAU REPREND CE QU'IL PORTAIT : le détail ne réécrit rien — il masque ce que le panneau montrait (`hidden`,
 * chaque bloc marqué `data-detail-hid`) et pose ses blocs à côté (`data-card-detail`) ; le survol fini, il retire les
 * siens et rend les autres. Ce que le rendu direct ou un geste écrit dans `[data-in-play]` pendant ce temps y reste.
 * L'ATTENTE EN COURS GAGNE LE PANNEAU : le rendu direct ferme le détail avant d'écrire (`closeDetail`), et le pas animé
 * le tient fermé du début à la fin (`holdDetail`) — un effet, une carte révélée, un tampon ne sont jamais effacés.
 *
 * AUCUN GESTE N'EST GÊNÉ : rien ne s'ouvre pendant un glisser (`is-dragging-card`, `op-dnd.js`), une visée
 * (`is-aiming`), un dépôt offert sur le panneau (`fx-drop`) ni un pas animé ; et une carte arrivée sous un pointeur
 * immobile — le plateau reposé après un clic — n'ouvre rien tant que le pointeur n'a pas bougé (`armed`). Les temps
 * sont ceux de l'épreuve : le survol s'ouvre après 260 ms, se referme 400 ms après qu'il a cessé. Le détail n'envoie
 * rien.
 *
 * La moitié PURE (`detailHtml`, `showDetail`, `hideDetail`) est éprouvée par `tests/js/unit/session-onepiece-detail
 * .test.js` ; le survol et la touche par `tests/js/e2e/session-onepiece-detail.spec.js`.
 */

import { cardHtml, escapeHtml } from './board-view.js';
import { cardTextHtml } from './board-effect.js';

const OPEN_MS = 260;
const CLOSE_MS = 400;
const FACE_UP = '.op-card[data-card]:not(.is-facedown)';
const DETAIL = 'data-card-detail';
const HID = 'data-detail-hid';
const CATEGORIES = ['leader', 'personnage', 'evenement', 'lieu'];

/** L'état du détail, par plateau. */
const states = new WeakMap();

/**
 * Les blocs du détail d'un numéro, en balisage — les blocs du panneau de l'épreuve (`OpAnim.panel()`) : l'en-tête
 * « In play · hover », puis ceux de `detailBlocksHtml()`. Composé du SEUL catalogue (`data-cards[numéro]`) : `null`
 * sans numéro, ou pour un numéro que le catalogue ne porte pas.
 *
 * @param {?string} number le numéro servi de la carte (`data-card`)
 * @param {object} catalogue le catalogue imprimé de la page
 * @param {object} t les textes du plateau (`boardText()`)
 */
export function detailHtml(number, catalogue, t) {
    const blocks = detailBlocksHtml(number, catalogue, t);
    if (blocks === null) {
        return null;
    }

    return `<div class="op-side__head" ${DETAIL}><span class="op-side__tag">${t.html('side.in_play')}</span>`
        + `<span class="op-side__hint">${t.html('detail.hint')}</span></div>${blocks}`;
}

/**
 * Le détail d'un numéro SANS son en-tête : la carte agrandie, son nom et son numéro, ses caractéristiques imprimées,
 * son texte. C'est ce que le panneau montre sous « In play · hover », et ce que la fenêtre du clic droit montre sous
 * son titre (E6/4.37) — un seul balisage pour les deux ; `null` comme `detailHtml()`.
 */
export function detailBlocksHtml(number, catalogue, t) {
    const printed = typeof number === 'string' && number !== '' ? catalogue?.[number] ?? null : null;
    if (!printed) {
        return null;
    }
    const mark = ` ${DETAIL}`;
    const characteristics = printedHtml(printed, t);
    const text = cardTextHtml(printed);

    return `<div class="op-side__card"${mark}><div class="op-side__stack">`
        + `${cardHtml({ number, rested: false }, catalogue, t)}</div></div>`
        + `<div class="op-side__name"${mark}><strong>${escapeHtml(printed.name ?? number)}</strong>`
        + `<span>${escapeHtml(number)}</span></div>`
        + (characteristics ? `<p class="op-side__calc"${mark}>${characteristics}</p>` : '')
        + (text ? `<p class="op-side__text"${mark}>${text}</p>` : '');
}

/**
 * Les caractéristiques IMPRIMÉES que le catalogue sert, dans l'ordre de la carte : sa catégorie, son coût (un Leader
 * n'en imprime pas), sa puissance, son Contre, sa Vie — chacune seulement quand elle est servie ; `''` sinon.
 */
export function printedHtml(printed, t) {
    const number = (value) => Number.isInteger(value);
    const parts = [
        CATEGORIES.includes(printed.category) ? t.html(`category.${printed.category}`) : null,
        number(printed.cost) && printed.category !== 'leader' ? t.html('card.cost', { cost: printed.cost }) : null,
        number(printed.power) ? t.html('detail.power', { n: `<strong>${printed.power}</strong>` }) : null,
        number(printed.counter) && printed.counter > 0 ? t.html('detail.counter', { n: printed.counter }) : null,
        number(printed.life) ? t.html('detail.life', { n: printed.life }) : null,
    ];

    return parts.filter(Boolean).join(' · ');
}

/**
 * Pose le détail dans le panneau : les blocs qu'il montrait sont masqués et marqués, ceux d'un détail précédent
 * retirés, les nouveaux posés à la fin. Rien de ce que le panneau portait n'est réécrit.
 */
export function showDetail(sec, html) {
    for (const child of [...sec.children]) {
        if (child.hasAttribute(DETAIL)) {
            child.remove();
        } else if (!child.hidden) {
            child.hidden = true;
            child.setAttribute(HID, '');
        }
    }
    sec.insertAdjacentHTML('beforeend', html);
}

/** Retire le détail du panneau et lui rend ce qu'il portait ; `false` s'il n'y avait rien à retirer. */
export function hideDetail(sec) {
    let shown = false;
    for (const child of [...sec.children]) {
        if (child.hasAttribute(DETAIL)) {
            child.remove();
            shown = true;
        } else if (child.hasAttribute(HID)) {
            child.hidden = false;
            child.removeAttribute(HID);
        }
    }

    return shown;
}

/**
 * Branche le détail sur un plateau, une fois pour la page — l'écran qui joue comme la page en lecture seule : lire
 * une carte n'écrit rien.
 *
 * @param {HTMLElement} root le plateau (`[data-op-board]`)
 * @param {{t: object, catalogue: object}} context
 */
export function cardDetail(root, { t, catalogue }) {
    // `armed` : le pointeur a BOUGÉ depuis la dernière pose ; `at` : où il était vu la dernière fois.
    const state = { held: false, shown: null, by: null, hovered: null, timer: null, armed: false, at: null };
    states.set(root, state);
    const later = (ms, fn) => {
        clearTimeout(state.timer);
        state.timer = setTimeout(fn, ms);
    };
    const open = (card, by) => {
        const sec = panelOf(root);
        const number = card?.dataset.card ?? null;
        if (!sec || !number || blocked(root, state, sec)) {
            return;
        }
        if (state.shown === number) {
            state.by = by;
            return;
        }
        const html = detailHtml(number, catalogue, t);
        if (!html) {
            return;
        }
        showDetail(sec, html);
        state.shown = number;
        state.by = by;
        window.OpAnim?.play(sec, 'op-anim-swap', 400);
    };

    root.addEventListener('pointerover', (event) => {
        const card = faceUp(event.target);
        if (!card) {
            return;
        }
        if (card.closest(`[${DETAIL}]`) || card === state.hovered) {
            clearTimeout(state.timer);
            return;
        }
        state.hovered = card;
        later(OPEN_MS, () => {
            if (state.hovered === card && card.isConnected && state.armed) {
                open(card, 'hover');
            }
        });
    });
    // Un survol est un geste du joueur : une carte arrivée sous un pointeur IMMOBILE (le plateau reposé après un clic)
    // n'ouvre rien. Un mouvement à la même place — celui que le navigateur rejoue après une mise en page — non plus.
    document.addEventListener('pointermove', (event) => {
        const at = `${event.clientX},${event.clientY}`;
        if (at !== state.at) {
            state.at = at;
            state.armed = true;
        }
    });
    root.addEventListener('pointerout', (event) => {
        const card = faceUp(event.target);
        const next = event.relatedTarget instanceof Element ? event.relatedTarget : null;
        if (!card || (next && (card.contains(next) || next.closest(`[${DETAIL}]`)))) {
            return;
        }
        state.hovered = null;
        later(CLOSE_MS, () => {
            if (state.hovered === null && state.by === 'hover') {
                closeDetail(root);
            }
        });
    });
    document.addEventListener('keydown', (event) => {
        if (!isDetailKey(event)) {
            return;
        }
        const focused = faceUp(document.activeElement);
        const card = focused && root.contains(focused) ? focused : state.hovered;
        if (!card) {
            return;
        }
        event.preventDefault();
        if (state.shown === card.dataset.card && state.by === 'key') {
            closeDetail(root);
        } else {
            clearTimeout(state.timer);
            open(card, 'key');
        }
    });
    root.addEventListener('focusout', (event) => {
        if (state.by === 'key' && faceUp(event.target)) {
            closeDetail(root);
        }
    });
}

/** Ferme le détail et rend au panneau ce qu'il portait — avant que le rendu direct n'y écrive l'état reçu. */
export function closeDetail(root) {
    const state = states.get(root);
    if (!state) {
        return;
    }
    clearTimeout(state.timer);
    state.shown = null;
    state.by = null;
    state.armed = false;
    const sec = panelOf(root);
    if (sec) {
        hideDetail(sec);
    }
}

/** Tient le détail fermé pendant un pas animé (`on`), puis le libère : l'animation garde le panneau. */
export function holdDetail(root, on) {
    const state = states.get(root);
    if (!state) {
        return;
    }
    if (on) {
        closeDetail(root);
    }
    state.held = on;
}

/** Le détail est-il tenu fermé par un pas animé ? Le menu de la E6/4.37 ne s'ouvre pas non plus pendant ce temps. */
export function detailHeld(root) {
    return states.get(root)?.held === true;
}

/** La touche `I`, sans modificateur, hors d'un champ de saisie. */
export function isDetailKey(event) {
    if (event.altKey || event.ctrlKey || event.metaKey || event.repeat || typeof event.key !== 'string') {
        return false;
    }
    const tag = event.target?.tagName ?? '';

    return event.key.toLowerCase() === 'i' && !/^(input|select|textarea)$/i.test(tag);
}

/** La carte de face sous un nœud, hors du calque d'un glisser ; `null` sinon (une carte de dos, rien dessous). */
export function faceUp(node) {
    const card = node instanceof Element ? node.closest(FACE_UP) : null;

    return card && !card.closest('.op-drag-layer') && !card.classList.contains('is-dragging') ? card : null;
}

function panelOf(root) {
    return root.querySelector('[data-in-play]')?.closest('.op-side__sec') ?? null;
}

function blocked(root, state, sec) {
    return state.held || root.classList.contains('is-dragging-card') || root.classList.contains('is-aiming')
        || sec.classList.contains('fx-drop');
}
