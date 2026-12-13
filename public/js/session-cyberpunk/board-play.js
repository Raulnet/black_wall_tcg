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
 * Le glisser-déposer du kit (le second chemin de `cp-play.js`) n'a pas de destination tant que la fiche 5.17 ne les
 * sert pas (`dests: []`) : un clic gauche maintenu sur une carte de la main ne la soulève pas — l'écouteur ci-dessous
 * arrête l'appui avant `cp-play.js`, hors d'un geste en cours (que l'appui fait filer, §7 bis).
 */

import { INFO, TURN, menuOf } from './board-menu.js';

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

/**
 * Branche le menu.
 *
 * @param {HTMLElement} root le plateau
 * @param {{model: function(): object|null, ctx: object, live: boolean, enabled: function(): boolean,
 *          busy: function(): boolean, send: function(string, HTMLElement): void, info: function(HTMLElement): void}} hooks
 */
export function bindMenu(root, hooks) {
    const P = play();
    if (!P) {
        return;
    }
    P.bind(root, {
        offer: (el) => menuOf(hooks.model(), targetOf(el) ?? TURN, hooks.ctx, hooks.live),
        act: (el, key) => (key === INFO ? hooks.info(el) : hooks.send(key, el)),
        enabled: hooks.enabled,
    });
    root.addEventListener('pointerdown', (event) => {
        if (event.button === 0 && event.target.closest?.(HAND) && !hooks.busy()) {
            event.stopImmediatePropagation();
        }
    }, true);
    root.addEventListener('contextmenu', (event) => {
        const el = sourceOf(event.target);
        if (!el || !hooks.enabled()) {
            return;
        }
        event.preventDefault();
        P.open(holder(el));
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
        P.open(holder(el));
    });
}
