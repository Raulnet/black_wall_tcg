/*
 * LE JOURNAL QUI DÉFILE — cyberpunk E9/5.24.1, ADR 0832. Les spécifications du journal du plateau One Piece
 * (`board-log.js` de son plateau et `OpAnim.log` / `OpAnim.logReady` de son épreuve, fiches one-piece E6/4.6.2,
 * 4.32.1), RÉÉCRITES ici : aucun module, aucune fonction de One Piece n'est importé ni partagé (ADR 0064), et la couche
 * `night-city/` n'en sait rien. L'écran ne compose aucune phrase : il pose le balisage que `logHtml()` écrit des lignes
 * servies, et le libellé du bouton vient du catalogue du gabarit (`log.jump_one`, `log.jump_other`).
 *
 * Ce que la liste fait, spécification par spécification (le relevé est dans la fiche 5.24.1) :
 *   - calée en bas, elle y reste à chaque ligne neuve ; remontée par le joueur, elle ne bouge plus sous ses yeux, et le
 *     bouton « ↓ N nouveaux » compte les lignes arrivées depuis — un clic, ou `Fin`, ramène en bas ; `Début` mène en
 *     haut ; une liste revenue en bas cache le bouton ;
 *   - le fondu du haut (`is-scrolled`) n'est posé que s'il y a des lignes au-dessus ;
 *   - une ligne AJOUTÉE (le balisage tenu est le début du neuf) est insérée, jamais réécrite, et entre par l'animation
 *     de l'épreuve Cyberpunk (`cp-log__new`, `log()` de `cp-anim-kit.html`) ; tout autre changement (un retour arrière,
 *     le plafond) repose la liste sans toucher au défilement du joueur ;
 *   - la boîte change de hauteur (« En jeu », les gestes arrivent ou partent) : calée en bas, la liste y reste ;
 *   - E15/4.2 : une ligne dépliée ou repliée (le `<details>` d'une recherche) relit si la liste est calée en bas : ce que le
 *     joueur lit ne bouge plus quand une ligne arrive ;
 *   - posée calée en bas avant que les polices ne soient prêtes, elle est recalée à leur arrivée, sauf si le joueur l'a
 *     fait défiler entre-temps — lu à son GESTE, jamais à `scrollTop`, que l'ancrage du navigateur déplace seul
 *     (la leçon de la fiche one-piece E6/4.32.1).
 */

import { plain } from './board-html.js';

/** L'écart sous lequel la liste est tenue pour « calée en bas » (le seuil du journal de One Piece). */
const BOTTOM = 8;

/** Ce qui fait défiler la liste de la main du joueur : la molette, le clavier, le pointeur, le toucher. */
const GESTURES = ['wheel', 'keydown', 'pointerdown', 'touchstart'];

/** La liste est-elle calée en bas (ou trop courte pour défiler) ? */
export function atBottom(list) {
    return list.scrollHeight - list.scrollTop - list.clientHeight < BOTTOM;
}

/**
 * Un défilement immédiat, malgré le `scroll-behavior: smooth` de la feuille ; `smooth` le laisse glisser. Le style
 * posé le temps du défilement est retiré sans laisser d'attribut `style` vide : le plateau n'en porte aucun hors de ses
 * mises à l'échelle (`session-cyberpunk-board.spec.js`).
 */
function scrollTo(list, top, smooth = false) {
    if (smooth) {
        list.scrollTop = top;

        return;
    }
    list.style.scrollBehavior = 'auto';
    list.scrollTop = top;
    list.style.scrollBehavior = '';
    if (list.getAttribute?.('style') === '') {
        list.removeAttribute('style');
    }
}

/**
 * Ce qu'une pose ajoute au balisage tenu : le balisage neuf privé du tenu quand il le prolonge, `null` sinon (rien de
 * tenu, une ligne changée ou retirée). Pure.
 */
export function addedHtml(held, html) {
    return held !== '' && html.length > held.length && html.startsWith(held) ? html.slice(held.length) : null;
}

/** Le libellé du bouton pour `n` lignes neuves, depuis le catalogue (« ↓ 1 nouveau », « ↓ 3 nouveaux »). Pure. */
export function jumpText(n, t) {
    return plain(t, n > 1 ? 'log.jump_other' : 'log.jump_one', { n });
}

/** Recale la liste en bas à l'arrivée des polices, si le joueur n'a fait aucun geste sur elle d'ici là. */
function refit(list, settle) {
    const fonts = globalThis.document?.fonts;
    if (!fonts?.ready) {
        return;
    }
    let moved = false;
    const gesture = () => { moved = true; };
    GESTURES.forEach((kind) => list.addEventListener(kind, gesture, { passive: true }));
    fonts.ready.then(() => {
        GESTURES.forEach((kind) => list.removeEventListener(kind, gesture, { passive: true }));
        if (!moved && !atBottom(list)) {
            settle();
        }
    });
}

/**
 * Branche le journal sur sa liste et son bouton : rend `{paint(html)}`, qui pose le balisage de `logHtml()`. Une liste
 * absente rend un panneau qui ne fait rien ; un balisage inchangé n'est pas reposé.
 *
 * @param {Element|null} list la liste `cp-log`
 * @param {{t: Record<string, string>, jump?: HTMLButtonElement|null}} options
 */
export function logPanel(list, { t, jump = null }) {
    if (!list) {
        return { paint() {}, state: () => null };
    }
    const st = { stuck: true, unread: 0, held: '' };
    const showJump = () => {
        if (jump) {
            jump.hidden = st.unread === 0;
            jump.textContent = st.unread === 0 ? '' : jumpText(st.unread, t);
        }
    };
    const scrolled = () => list.classList.toggle('is-scrolled', list.scrollTop > 2);
    const toBottom = (smooth = false) => {
        scrollTo(list, list.scrollHeight, smooth);
        st.stuck = true;
        st.unread = 0;
        showJump();
        scrolled();
    };
    const sync = () => {
        scrolled();
        st.stuck = atBottom(list);
        if (st.stuck && st.unread > 0) {
            st.unread = 0;
            showJump();
        }
    };
    listen(list, jump, { sync, toBottom, st });

    return {
        paint(html) {
            if (html === st.held) {
                return;
            }
            const added = addedHtml(st.held, html);
            st.held = html;
            if (added !== null) {
                append(list, added, st, { toBottom, showJump });
            } else {
                replace(list, html, st, { toBottom, sync });
            }
        },
        /** Le compte des lignes neuves et l'état « calée », pour les tests. */
        state: () => ({ stuck: st.stuck, unread: st.unread }),
    };
}

/** Les écouteurs : le défilement, `Fin` et `Début`, le bouton, la boîte qui change de hauteur. */
function listen(list, jump, { sync, toBottom, st }) {
    list.addEventListener('scroll', sync, { passive: true });
    list.addEventListener('toggle', (event) => {
        event.target.scrollIntoView?.({ block: 'nearest' });
        sync();
    }, true);
    list.addEventListener('keydown', (event) => {
        if (event.key === 'End') {
            event.preventDefault();
            toBottom(true);
        } else if (event.key === 'Home') {
            event.preventDefault();
            list.scrollTop = 0;
        }
    });
    jump?.addEventListener('click', () => {
        toBottom(true);
        list.focus({ preventScroll: true });
    });
    if (globalThis.ResizeObserver) {
        new ResizeObserver(() => (st.stuck ? toBottom() : sync())).observe(list);
    }
}

/** Les lignes ajoutées, insérées au bas de la liste et animées ; calée en bas, elle y reste, sinon elles se comptent. */
function append(list, added, st, { toBottom, showJump }) {
    const stuck = st.stuck || atBottom(list);
    const before = list.children.length;
    list.insertAdjacentHTML('beforeend', added);
    const fresh = [...list.children].slice(before);
    fresh.forEach((li) => li.classList.add('cp-log__new'));
    if (stuck) {
        toBottom();
    } else {
        st.unread += fresh.length;
        showJump();
    }
}

/** Toute la liste reposée sans toucher au défilement du joueur : calée en bas, elle y reste ; remontée, elle reste où. */
function replace(list, html, st, { toBottom, sync }) {
    const stuck = st.stuck || atBottom(list);
    const top = list.scrollTop;
    list.innerHTML = html;
    if (stuck) {
        toBottom();
        refit(list, () => toBottom());
    } else {
        scrollTo(list, top);
        sync();
    }
}
