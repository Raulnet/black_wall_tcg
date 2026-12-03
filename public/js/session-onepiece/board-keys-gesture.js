/*
 * LES TOUCHES DU PLATEAU, posées sur la page — one-piece E6/4.28. La moitié DOM de `board-keys.js`.
 *
 *   - L'OUTIL « ? » : le bouton de la barre d'outils (`data-tool="keys"`) et la touche `?` ouvrent la feuille de
 *     l'épreuve (`op-anim-kit.html`, « Les touches du plateau ») ; sa liste est construite depuis le registre
 *     (`keysHtml()`). Pendant la feuille, le plateau n'entend aucune touche (capture, comme « Reprendre ») : `Échap`
 *     ou `?` la ferment, la croix et le voile aussi. Elle ne s'ouvre pas par-dessus une autre fenêtre (une feuille
 *     d'outil, la consultation `OpLook`, le menu d'une carte) — la touche `?` y reste à la fenêtre.
 *   - PARCOURIR LES CARTES JOUABLES : sur une carte que son geste a rendue prenable (`OFFERED` : la marque de l'offre,
 *     pas le seul focus du rangement de la E6/4.25), `Tab` et les flèches passent à la suivante ; `Entrée` la prend (`op-dnd.js`,
 *     ou le geste qui l'offre). Une touche qu'un autre geste a déjà prise (`defaultPrevented` : une carte tenue au
 *     clavier, qui parcourt ses destinations) n'est pas rejouée. Les flèches bouclent ; `Tab` au bout de la liste
 *     rend la main au navigateur.
 *
 * Rien n'est envoyé ni décidé (`.agent/plateau.md`) : la feuille se lit, le parcours déplace un focus.
 */

import { browseStep, keysHtml, nextOffered, opensKeys } from './board-keys.js';

/**
 * Les cartes qu'un geste a rendues prenables : la marque de l'offre (`fx-select`, posée par chaque geste qui désigne —
 * donner une DON!!, attaquer, activer, cibler, contrer…) ou `data-offered` (jouer une carte de la main, E6/4.7, qui ne
 * surligne pas). Jamais le seul focus du rangement (E6/4.25), que toute la main et les Personnages reçoivent au repos.
 */
export const OFFERED = '.op-bd .op-card.fx-select, .op-bd .op-don__card.fx-select, .op-bd .op-card[data-offered]';

/** Une autre fenêtre ouverte sur la page : une feuille d'outil, la consultation `OpLook`, le menu d'une carte. */
function otherWindow(root, veil) {
    return [...root.querySelectorAll('.op-veil')].some((one) => one !== veil && !one.hidden)
        || document.querySelector('.op-look-veil, .op-menu') !== null;
}

/** Les cartes offertes, dans l'ordre du plateau (le DOM : la demi-page du joueur, puis sa main). */
export function offeredCards(root) {
    return [...root.querySelectorAll(OFFERED)];
}

/** Branche l'outil « ? », la touche `?` et le parcours des cartes, une fois pour la page. */
export function boardKeys(root, t) {
    browse(root);
    const button = root.querySelector('[data-tool="keys"]');
    const veil = root.querySelector('[data-keys]');
    if (!button || !veil) {
        return;
    }
    veil.querySelector('[data-keys-list]').innerHTML = keysHtml(t);
    let back = null;
    const onKey = (event) => {
        event.stopPropagation();
        if (event.key?.toLowerCase() === 'escape' || event.key === '?') {
            event.preventDefault();
            close();
        }
    };
    const close = () => {
        veil.hidden = true;
        button.setAttribute('aria-expanded', 'false');
        window.removeEventListener('keydown', onKey, true);
        (back ?? button).focus();
        back = null;
    };
    const open = () => {
        if (!veil.hidden || otherWindow(root, veil)) {
            return;
        }
        back = document.activeElement instanceof HTMLElement && document.activeElement !== document.body
            ? document.activeElement : null;
        veil.hidden = false;
        button.setAttribute('aria-expanded', 'true');
        window.addEventListener('keydown', onKey, true);
        veil.querySelector('[data-keys-close]')?.focus();
    };
    button.addEventListener('click', () => (veil.hidden ? open() : close()));
    veil.addEventListener('click', (event) => {
        if (event.target === veil || event.target.closest('[data-keys-close]')) {
            close();
        }
    });
    document.addEventListener('keydown', (event) => {
        if (opensKeys(event) && veil.hidden && !otherWindow(root, veil)) {
            event.preventDefault();
            open();
        }
    });
}

/** `Tab` et les flèches sur une carte offerte : le focus passe à la suivante. */
function browse(root) {
    document.addEventListener('keydown', (event) => {
        const step = browseStep(event);
        if (step === 0 || event.defaultPrevented || !root.contains(event.target)) {
            return;
        }
        const cards = offeredCards(root);
        const next = nextOffered(cards, event.target, step, event.key.toLowerCase() !== 'tab');
        if (next) {
            event.preventDefault();
            next.focus();
        }
    });
}
