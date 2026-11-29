/*
 * LE MENU CONTEXTUEL D'UNE CARTE, ET SON DÉTAIL EN FENÊTRE — one-piece E6/4.37 (ADR 0461).
 *
 * Le clic droit sur une carte de face du plateau — là où la E6/4.33 offre déjà un détail : la main, les deux terrains,
 * la fenêtre de consultation (`OpLook`, le mulligan compris), une carte tenue au panneau — ouvre un petit menu ancré au
 * pointeur. Une seule entrée aujourd'hui, « Details », qui ouvre une fenêtre au centre de la colonne du plateau : la
 * carte à gauche, 300 px de haut, et à sa droite son nom, son numéro, ses caractéristiques imprimées et son texte
 * anglais entier (E6/4.37.1, ADR 0465) — le balisage du panneau (`detailBlocksHtml()`, `board-detail.js`), repris tel
 * quel, que la seule feuille `op-app.css` dispose autrement dans la fenêtre. Une carte de dos, ou un numéro que le
 * catalogue ne porte pas, n'a aucune entrée : le clic droit y reste celui du navigateur.
 *
 * LE GESTE EST CELUI DU PLATEAU RIFTBOUND (task-32), recopié dans sa forme et non importé (ADR 0064) : la touche du
 * menu contextuel ou `Maj` + `F10` sur la carte qui a le focus ouvre le menu sous elle ; les flèches, `Début` et `Fin`
 * le parcourent, `Entrée` choisit, `Échap` le ferme et rend le focus à la carte ; un clic ailleurs le ferme. La
 * fenêtre se ferme par `Échap`, sa croix ou un clic sur le voile, et le focus revient à la carte.
 *
 * AUCUN GESTE N'EST GÊNÉ : le menu ne s'ouvre pas pendant un glisser (`is-dragging-card`), une visée (`is-aiming`) ni
 * un pas animé (`detailHeld()`) ; il n'écoute que `contextmenu`, un bouton qu'aucun autre geste n'emploie, si bien
 * que le clic gauche et le double clic d'une question ouverte ne changent pas. Tant que le menu ou la fenêtre est
 * ouvert, les touches du plateau ne répondent pas (capture, comme la confirmation de « Concéder », E6/4.22). La
 * fenêtre ne répond à aucune question, et un pas du serveur la ferme (`closeCardMenu()`, appelée par le rendu direct
 * et par le pas animé). Ni le menu ni la fenêtre n'envoient rien.
 *
 * LE MENU EST FAIT POUR GRANDIR : ses entrées sont une liste (`menuEntries()`), où une fiche suivante posera les
 * interactions offertes sur la carte ; celle-ci n'en pose aucune.
 *
 * La moitié PURE (`menuEntries`, `menuHtml`, `menuKey`) est éprouvée par `tests/js/unit/session-onepiece-card-menu
 * .test.js` ; les gestes par `tests/js/e2e/session-onepiece-card-menu.spec.js`.
 */

import { detailBlocksHtml, detailHeld, faceUp } from './board-detail.js';

const MENU = 'data-card-menu';
const ITEM = '[data-menu-entry]';

/** Les touches, en minuscules comme dans les autres modules du plateau. */
const KEY = { menu: 'contextmenu', f10: 'f10', escape: 'escape', down: 'arrowdown', up: 'arrowup', home: 'home',
    end: 'end', tab: 'tab' };

/** L'état du menu et de la fenêtre, par plateau. */
const states = new WeakMap();

/**
 * Les entrées du menu d'une carte : « Details » pour un numéro que le catalogue porte, aucune sinon — une carte de
 * dos n'a pas de numéro servi.
 *
 * @param {?string} number le numéro servi de la carte (`data-card`)
 * @param {object} catalogue le catalogue imprimé de la page
 * @returns {Array<{key: string}>}
 */
export function menuEntries(number, catalogue) {
    const known = typeof number === 'string' && number !== '' && Boolean(catalogue?.[number]);

    return known ? [{ key: 'details' }] : [];
}

/**
 * Le balisage du menu : une liste à un seul trait (`op-menu`, sans la feuille `op-modal` ni son double trait —
 * E6/4.37.1, ADR 0464 point 2), une entrée par bouton (`op-btn op-btn--ghost`).
 */
export function menuHtml(entries, t) {
    const items = entries.map((entry) => `<button type="button" class="op-btn op-btn--ghost" role="menuitem"`
        + ` tabindex="-1" data-menu-entry="${entry.key}">${t.html(`menu.${entry.key}`)}</button>`).join('');

    return `<div class="op-menu" role="menu" tabindex="-1" aria-label="${t.html('menu.aria')}" ${MENU}>`
        + `${items}</div>`;
}

/**
 * Ce qu'une touche fait au menu ouvert : le rang de l'entrée qui prend le focus, `'close'`, ou `null` (la touche garde
 * son effet natif — `Entrée` sur le bouton qui a le focus le choisit).
 *
 * @param {string} key `event.key`
 * @param {number} at le rang de l'entrée qui a le focus (-1 : aucune)
 * @param {number} count le nombre d'entrées
 */
export function menuKey(key, at, count) {
    const moves = {
        [KEY.down]: (at + 1) % count,
        [KEY.up]: (at - 1 + count) % count,
        [KEY.home]: 0,
        [KEY.end]: count - 1,
    };
    const pressed = String(key ?? '').toLowerCase();
    if (pressed === KEY.escape) {
        return 'close';
    }

    return count > 0 && Object.hasOwn(moves, pressed) ? moves[pressed] : null;
}

/** La touche qui ouvre le menu au clavier : celle du menu contextuel, ou `Maj` + `F10`. */
export function isMenuKey(event) {
    const pressed = String(event.key ?? '').toLowerCase();

    return pressed === KEY.menu || (event.shiftKey && pressed === KEY.f10);
}

/**
 * Branche le menu et la fenêtre sur un plateau, une fois pour la page — la lecture seule comprise : lire une carte
 * n'écrit rien.
 *
 * @param {HTMLElement} root le plateau (`[data-op-board]`)
 * @param {{t: object, catalogue: object}} context
 */
export function cardMenu(root, { t, catalogue }) {
    const state = { root, t, catalogue, menu: null, card: null, shown: null, onKey: null };
    states.set(root, state);
    root.addEventListener('contextmenu', (event) => {
        const card = faceUp(event.target);
        if (!card || menuEntries(card.dataset.card, catalogue).length === 0) {
            return;
        }
        event.preventDefault();
        openMenu(state, card, event.clientX, event.clientY, false);
    });
    document.addEventListener('keydown', (event) => {
        const card = faceUp(event.target);
        if (state.menu || state.shown || !card || !root.contains(card) || !isMenuKey(event)) {
            return;
        }
        if (menuEntries(card.dataset.card, catalogue).length === 0) {
            return;
        }
        event.preventDefault();
        const box = card.getBoundingClientRect();
        openMenu(state, card, box.left, box.bottom, true);
    });
    // Un clic ailleurs ferme le menu ; il garde son effet (un clic sur une carte reste un clic sur une carte).
    document.addEventListener('pointerdown', (event) => {
        if (state.menu && !(event.target instanceof Element && event.target.closest(`[${MENU}]`))) {
            closeMenu(state, false);
        }
    }, true);
    windowOf(root)?.addEventListener('click', (event) => {
        if (event.target.closest('[data-card-window-close]') || event.target === windowOf(root)) {
            closeWindow(state, true);
        }
    });
}

/** Ferme le menu et la fenêtre d'une carte — un pas du serveur arrive : la partie gagne l'écran. */
export function closeCardMenu(root) {
    const state = states.get(root);
    if (state) {
        closeMenu(state, false);
        closeWindow(state, false);
    }
}

function openMenu(state, card, x, y, byKey) {
    closeMenu(state, false);
    const { root } = state;
    if (state.shown || detailHeld(root) || root.classList.contains('is-dragging-card')
        || root.classList.contains('is-aiming')) {
        return;
    }
    root.insertAdjacentHTML('beforeend', menuHtml(menuEntries(card.dataset.card, state.catalogue), state.t));
    const menu = root.lastElementChild;
    state.menu = menu;
    state.card = card;
    place(menu, x, y);
    menu.addEventListener('click', (event) => {
        const item = event.target.closest(ITEM);
        if (item?.dataset.menuEntry === 'details') {
            const chosen = state.card;
            closeMenu(state, false);
            openWindow(state, chosen);
        }
    });
    // Le menu ne se ferme PAS quand il perd le focus : la fenêtre de consultation rend le focus à sa carte au relâcher
    // du clic droit (`op-look.js`), ce qui le refermait aussitôt. Un clic ailleurs, `Échap` ou `Tab` le ferment.
    state.onKey = (event) => onMenuKey(state, event);
    window.addEventListener('keydown', state.onKey, true);
    // Au clavier, la première entrée prend le focus ; à la souris, le menu lui-même, et la flèche y entre.
    (byKey ? menu.querySelector(ITEM) : menu)?.focus({ preventScroll: true });
}

/**
 * Les coordonnées du menu, posées au geste — les seules qu'aucune feuille ne peut écrire d'avance. Il se replie vers
 * le haut ou vers la gauche plutôt que de déborder de la fenêtre (le geste de Riftbound, `#au-bord-de-lecran`).
 */
function place(menu, x, y) {
    menu.style.left = `${Math.round(x)}px`;
    menu.style.top = `${Math.round(y)}px`;
    const box = menu.getBoundingClientRect();
    if (y + box.height > window.innerHeight) {
        menu.style.top = `${Math.round(Math.max(0, y - box.height))}px`;
    }
    if (x + box.width > window.innerWidth) {
        menu.style.left = `${Math.round(Math.max(0, x - box.width))}px`;
    }
}

/** Le clavier du menu ouvert : le plateau n'entend rien (capture), `Tab` sort du menu et le ferme. */
function onMenuKey(state, event) {
    event.stopPropagation();
    const items = [...state.menu.querySelectorAll(ITEM)];
    const move = menuKey(event.key, items.indexOf(document.activeElement), items.length);
    if (move === 'close') {
        event.preventDefault();
        closeMenu(state, true);
    } else if (move !== null) {
        event.preventDefault();
        items[move].focus();
    } else if (String(event.key).toLowerCase() === KEY.tab) {
        closeMenu(state, false);
    }
}

function closeMenu(state, refocus) {
    if (!state.menu) {
        return;
    }
    window.removeEventListener('keydown', state.onKey, true);
    // L'état d'abord : retirer le menu qui a le focus déclenche son `focusout`, qui ne doit plus rien trouver à fermer.
    const { menu, card } = state;
    state.menu = null;
    state.card = null;
    menu.remove();
    if (refocus && card?.isConnected) {
        card.focus({ preventScroll: true });
    }
}

/** La fenêtre au centre de la colonne : le balisage du détail du panneau, sous le titre de la fenêtre. */
function openWindow(state, card) {
    const veil = windowOf(state.root);
    const blocks = detailBlocksHtml(card?.dataset.card ?? null, state.catalogue, state.t);
    if (!veil || blocks === null) {
        return;
    }
    veil.querySelector('[data-card-window-body]').innerHTML = blocks;
    // Dernière de la colonne : au-dessus d'une fenêtre de consultation ouverte (le mulligan), qui y est posée après.
    veil.parentElement.append(veil);
    veil.hidden = false;
    state.shown = card;
    state.onKey = (event) => {
        event.stopPropagation();
        if (String(event.key).toLowerCase() === KEY.escape) {
            event.preventDefault();
            closeWindow(state, true);
        }
    };
    window.addEventListener('keydown', state.onKey, true);
    window.OpAnim?.play(veil.querySelector('[data-card-window-body]'), 'op-anim-swap', 400);
    veil.querySelector('[data-card-window-close]')?.focus({ preventScroll: true });
}

function closeWindow(state, refocus) {
    const veil = windowOf(state.root);
    if (!state.shown || !veil) {
        return;
    }
    window.removeEventListener('keydown', state.onKey, true);
    veil.hidden = true;
    veil.querySelector('[data-card-window-body]').replaceChildren();
    const card = state.shown;
    state.shown = null;
    if (refocus && card.isConnected) {
        card.focus({ preventScroll: true });
    }
}

function windowOf(root) {
    return root.querySelector('[data-card-window]');
}
