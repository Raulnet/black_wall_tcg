/*
 * LE MENU D'ACTIONS BRANCHÉ SUR LE PLATEAU — cyberpunk E9/5.4. Le seul module qui appelle `window.CpPlay`
 * (`public/cyberpunk/night-city/cp-play.js`, recopié à l'octet du design et jamais édité), comme `board-gesture.js`
 * est le seul à appeler `CpAnim`.
 *
 * `CpPlay.bind(plateau, {offer, act, enabled})` ouvre le menu d'une carte de la main au clic droit, à `Menu`, à
 * `Maj` + `F10` et à `Entrée` (le kit). Le guide des animations (§8, « Menu d'actions sur le field ») veut « le même
 * composant » ailleurs : ce module l'ouvre aussi, par `CpPlay.open()`, sur une carte d'une autre zone (field, Legends
 * area, Eddies, un Gear sous sa carte, des deux côtés), sur une ZONE que le serveur désigne (`data-place`, le Gig area
 * d'un siège) et sur le bandeau du tour (les offres qui ne désignent rien). Le contenu de chaque menu est celui de
 * `menuOf()` (`board-menu.js`) : les offres servies qui désignent la cible, dans leur ordre, puis « Info ».
 *
 * Choisir une entrée appelle `send(actionId, élément)` — la page l'envoie par `POST /action` et laisse le lecteur de
 * pas reprendre —, ou `info(élément)` pour « Info ». Rien d'autre ne part.
 *
 * E9/5.10 : un Gig d'un Gig area (`cp-gig`) est une cible par l'identité servie de son dé (`data-die`, `s1-d4`), celle
 * que l'offre `steal_gig` désigne : son menu porte les offres qui le désignent. Entrée sur un Gig offert au vol le
 * choisit (la page), comme un dé du roll in ; le menu s'y ouvre par le clic droit, `Menu` ou `Maj` + `F10`.
 *
 * E9/5.17 (le glisser-déposer, B3b) : le second chemin de `cp-play.js` est ouvert. Un clic gauche maintenu sur une
 * carte de la main la soulève (au-delà de 6 px, le kit) ; ses destinations sont celles de `dropsOf()`
 * (`board-drop.js`, une par offre servie qui la désigne), posées sur l'élément que la page peint : le field du joueur (`slot`), son Eddies
 * area (`zone`), la carte du porteur désigné (`card`). Lâchée sur l'une d'elles, `act` reçoit l'identifiant servi de
 * l'offre et l'envoie par le même `send` que le menu, avec le point de lâcher (le fantôme du kit, mesuré avant qu'il ne
 * s'efface) pour que le geste du pas parte de là ; la carte de la main reste masquée (`cp-landing`) jusqu'au repeint.
 *
 * E9/5.22 (ADR 0742) : la carte RESTE VISIBLE où elle est lâchée jusqu'à la réponse du serveur. `cp-play.js` masque son
 * fantôme dès que `act` rend la main, et la page ne touche pas au kit : elle pose à sa place une COPIE de ce fantôme
 * (`cp-dropped`, prise avant qu'il ne soit masqué, sans identité de carte), dans la même couche, au même point. La page
 * la retire quand le geste du pas part de là (`board.js`, `show()`), ou sur un refus, une panne (`released()`) — la
 * carte de la main revient alors à son rang, comme avant.
 * Lâchée ailleurs (ou Échap), `cp-play.js` la ramène à son rang et rien ne part. Le glisser n'a pas de chemin clavier
 * propre : le menu est son alternative (guide §6 bis, « Les deux pour tous »).
 *
 * E9/5.30 (B5, jouer un Program) : une offre `play_program` a pour destination le centre de la table (`center`), dont
 * `cp-play.js` pose lui-même la silhouette dans sa couche ; l'élément que la page lui donne est le plateau.
 *
 * E9/5.6.1 (ADR 0839) : une entrée qui porte un geste de VOS GESTES (`gesture`, « Call a Legend ») reçoit, le menu
 * posé, le symbole de son bouton (`actIconHtml()`) et la classe `cp-menu__item--act` : la forme du bouton de l'épreuve
 * (symbole, libellé, prix, sous-texte) sur le composant du menu, que `cp-play.js` peint sans le connaître.
 *
 * E9/5.4.1 (ADR 0842) : toutes les actions de jeu du menu portent leur geste (`board-menu.js`), et UNE fonction les
 * peint (`paintGestures()`), quel que soit le chemin qui a ouvert le menu : `openOn()` ici, et le menu d'une carte de
 * la main que `cp-play.js` ouvre lui-même (clic droit, `Menu`, `Maj` + `F10`, `Entrée`), peint une fois posé — `offer`
 * est lu au début de son `openMenu()`, qui pose le menu sans attendre : la peinture suit, avant que l'écran ne s'en
 * redessine. Le symbole élargit l'entrée : le menu garde le centre et le bas où le kit l'a posé.
 *
 * E9/5.4.2 (ADR 0844) : une entrée sans geste, « Info » comprise, reçoit un emplacement vide de la largeur du symbole :
 * les libellés d'un même menu ont le même bord gauche.
 */

import { INFO, TURN, menuOf } from './board-menu.js';
import { dropsOf } from './board-drop.js';
import { actIconHtml } from './board-acts.js';

const play = () => window.CpPlay ?? null;

const HAND = '[data-k="p1-hand"] .cp-hcard';

/** Une carte peinte dans une fenêtre (le mulligan, le détail) n'a pas de menu : elle est déjà regardée. */
const IN_MODAL = '.cp-modal';

/** Un Gig posé : la pièce d'un Gig area, nommée par l'identité servie de son dé. */
const GIG = '.cp-gig:has(.cp-die[data-die])';

/** La cible d'un élément du plateau : une carte, un Gig, une zone désignée, le tour ; ou `null`. */
export function targetOf(el) {
    if (el?.matches?.('.cp-card[data-id]')) {
        return { kind: 'card', key: el.dataset.id };
    }
    if (el?.matches?.(GIG) || el?.matches?.(`${GIG} .cp-die[data-die]`)) {
        return { kind: 'die', key: (el.matches(GIG) ? el.querySelector('.cp-die[data-die]') : el).dataset.die };
    }
    if (el?.matches?.('[data-place]')) {
        return { kind: 'zone', key: el.dataset.place };
    }

    return el?.matches?.('[data-k="turnbar"]') ? TURN : null;
}

/** L'élément qui porte le menu sous un événement, hors de la main (que `cp-play.js` sert lui-même). */
function sourceOf(node) {
    if (!node?.closest || node.closest(HAND) || node.closest(IN_MODAL)) {
        return null;
    }

    return node.closest('.cp-card[data-id]') ?? node.closest(GIG) ?? node.closest('[data-place]')
        ?? node.closest('[data-k="turnbar"]');
}

/**
 * `CpPlay.open(hc)` ouvre le menu de la carte que `hc` contient (`hc.querySelector('.cp-card')`) et lève `hc` : une
 * carte du field n'a pas de `.cp-hcard`, et sous une carte équipée la première `.cp-card` est un Gear. Le porteur
 * rendu est donc l'élément lui-même, vu par les trois lectures que le menu en fait ; pour un Gig, le menu prend le nom
 * de son dé (`aria-label`, « d4, valeur 2 »), la pièce levée restant le Gig.
 */
function holder(el) {
    const named = el.matches(GIG) ? el.querySelector('.cp-die[data-die]') : el;

    return { querySelector: () => named, classList: el.classList, matches: (selector) => el.matches(selector) };
}

/** L'élément qui reçoit une destination du glisser, dans la moitié du joueur ; `null` s'il n'est pas peint. */
function placeOf(root, place) {
    if (place === 'field' || place === 'eddies') {
        return root.querySelector(`[data-k="p1-${place}"]`);
    }
    if (place === 'center') {
        // E9/5.30 : la silhouette du centre est posée par `cp-play.js` dans sa couche ; l'élément reçu est le plateau.
        return root;
    }
    const key = CSS.escape(place);

    return root.querySelector(`[data-k="p1-field"] .cp-card[data-id="${key}"]:not([data-gear]), `
        + `[data-k="p1-legends"] .cp-card[data-id="${key}"]:not([data-gear])`);
}

/** Ce que `CpPlay` lit d'une carte : le menu (`menuOf`), et pour une carte de la main les destinations offertes. */
function offerOf(root, el, hooks) {
    const model = hooks.model();
    const menu = menuOf(model, targetOf(el) ?? TURN, hooks.ctx, hooks.live);
    if (!el?.closest?.(HAND)) {
        return menu;
    }
    const dests = dropsOf(model, el.dataset.id, hooks.ctx, hooks.live)
        .map((drop) => ({ ...drop, el: placeOf(root, drop.place) })).filter((drop) => drop.el);

    return { ...menu, dests };
}

/**
 * La copie du fantôme lâché, posée à côté de lui dans la couche : ce qui reste visible pendant la requête (ADR 0742).
 * Elle ne porte aucune identité de carte (une carte se cherche par `data-id`, et elle n'en est pas une).
 */
function stillOf(from) {
    if (!from?.cloneNode || !from.parentNode) {
        return null;
    }
    const still = from.cloneNode(true);
    still.classList.remove('ca-drag');
    still.classList.add('cp-dropped');
    still.removeAttribute('id');
    still.querySelectorAll('[data-id], [id]').forEach((one) => {
        one.removeAttribute('data-id');
        one.removeAttribute('id');
    });
    from.after(still);

    return still;
}

/**
 * Le dépôt d'une carte sur une destination offerte : le point de lâcher (le fantôme du kit, `from`, mesuré ici avant
 * que `cp-play.js` ne le masque), la carte de la main, masquée jusqu'au repeint (la page la rend sur un refus), et la
 * copie qui reste où la carte est lâchée (`still`).
 */
function dropped(el, from) {
    const hand = el.closest('.cp-hcard');
    hand?.classList.add('cp-landing');
    const box = from?.getBoundingClientRect?.() ?? null;

    return { hand, from: box ? { left: box.left, top: box.top, width: box.width, height: box.height } : null,
        still: stillOf(from) };
}

/** Un dépôt qui n'aboutit pas (refus, panne, page occupée) : la copie retirée, la carte de la main rendue. */
export function released(held) {
    held?.still?.remove();
    held?.hand?.classList.remove('cp-landing');
}

/**
 * Branche le menu et le glisser.
 *
 * @param {HTMLElement} root le plateau
 * @param {{model: function(): object|null, ctx: object, live: boolean, enabled: function(): boolean,
 *          send: function(string, HTMLElement, ?object): Promise<void>, info: function(HTMLElement): void}} hooks
 */
export function bindMenu(root, hooks) {
    const P = play();
    if (!P) {
        return;
    }
    P.bind(root, {
        offer: (el) => {
            queueMicrotask(paintGestures);

            return offerOf(root, el, hooks);
        },
        act: (el, key, dest, from, via) => {
            if (key === INFO) {
                return hooks.info(el);
            }

            return hooks.send(key, el, via === 'drag' ? dropped(el, from) : null);
        },
        enabled: hooks.enabled,
    });
    root.addEventListener('contextmenu', (event) => {
        const el = sourceOf(event.target);
        if (!el || !hooks.enabled()) {
            return;
        }
        event.preventDefault();
        openOn(P, el);
    });
    root.addEventListener('keydown', (event) => {
        const el = sourceOf(event.target);
        // Entrée sur un dé offert (roll in, Steal) le choisit : la page le sert, pas le menu.
        const picks = el?.matches?.('[data-roll], [data-steal]') ?? false;
        const asked = event.key === 'ContextMenu' || (event.key === 'F10' && event.shiftKey)
            || (event.key === 'Enter' && !picks);
        if (!el || el !== event.target || !asked || !hooks.enabled()) {
            return;
        }
        event.preventDefault();
        openOn(P, el);
    });
}

/** Ouvre le menu d'un élément du plateau, puis le peint. */
function openOn(P, el) {
    const opened = P.open(holder(el));
    paintGestures();

    return opened;
}

/**
 * Pose sur chaque entrée du menu ouvert qui porte un geste (`gesture`, que `cp-play.js` garde dans `item._act`) le
 * symbole de son bouton de VOS GESTES (`actIconHtml()`) et la classe `cp-menu__item--act` ; une entrée sans geste
 * (« Go Solo », « Passer le tour », « Info », …) reçoit à la place un emplacement vide de la largeur du symbole
 * (`cp-menu__slot`, classe `cp-menu__item--slot`), pour que tous les libellés d'un menu aient le même bord gauche
 * (E9/5.4.2, ADR 0844) — aucun symbole neuf. Une entrée déjà peinte l'est une fois. Le menu, posé centré au-dessus de
 * sa cible par `cp-play.js`, garde son centre et son bas.
 */
const SLOT = '<span class="cp-menu__slot" aria-hidden="true"></span>';

export function paintGestures() {
    for (const menu of document.querySelectorAll('.cp-menu')) {
        const before = { w: menu.offsetWidth, h: menu.offsetHeight };
        let painted = false;
        for (const item of menu.querySelectorAll('.cp-menu__item')) {
            if (item.classList.contains('cp-menu__item--act') || item.classList.contains('cp-menu__item--slot')) {
                continue;
            }
            const icon = actIconHtml(item._act?.gesture ?? '');
            item.classList.add(icon !== '' ? 'cp-menu__item--act' : 'cp-menu__item--slot');
            item.insertAdjacentHTML('afterbegin', icon !== '' ? icon : SLOT);
            painted = true;
        }
        if (painted) {
            keepPlace(menu, before);
        }
    }
}

/** Le menu élargi ou grandi par ses symboles reste centré sur le même point, son bas au même endroit, dans la fenêtre. */
function keepPlace(menu, before) {
    const left = parseFloat(menu.style.left);
    const top = parseFloat(menu.style.top);
    if (Number.isNaN(left) || Number.isNaN(top)) {
        return;
    }
    const w = menu.offsetWidth;
    const centred = left - (w - before.w) / 2;
    menu.style.left = `${Math.max(8, Math.min(window.innerWidth - w - 8, centred))}px`;
    menu.style.top = `${Math.max(8, top - (menu.offsetHeight - before.h))}px`;
}
