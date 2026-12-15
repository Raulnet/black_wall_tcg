/*
 * LES GESTES DE L'ATTAQUE — cyberpunk E9/5.9, la séquence B6 de `cp-anim-kit.html`. Ce module n'appelle PAS la couche
 * d'animation lui-même : `board-gesture.js`, sa seule porte, lui passe `A` (`window.CpAnim`) ; il est séparé de lui par
 * famille de gestes, pour que le module des gestes reste lisible.
 *
 * Chaque geste joue sur un plateau DÉJÀ PEINT dans l'état d'après, comme tous les gestes de la page :
 *
 *   - la déclaration (`attack`) : l'étape « Attaque » s'écrit après MAIN, la flèche va de l'attaquant à sa cible,
 *     l'attaquant (peint dépensé, 9.3.3) se couche, les marques « ATTAQUE » et « CIBLE » (peintes d'après
 *     `state.attack`) entrent, et la bannière « Attaque » est la seule de l'attaque (§5, 8) ;
 *   - la React Step (E9/5.11) est `board-gesture-react.js` ; ce module lui prête la flèche (`holdArrow()`) ;
 *   - le Fight (`fight`) : l'étape « Fight », le choc au centre (les Power SERVIES, GAGNE / PERD lus dans `losers`), la
 *     flèche et la marque « ATTAQUE » qui se retirent, puis chaque vaincu servi (`defeated`) tamponné et envoyé au
 *     trash de son propriétaire (`A.destroy`, primitive 10) — ou au Removed from game quand le pas l'y dit
 *     (`zone: removed`).
 *
 * E9/5.10 (B8) : la déclaration vaut aussi pour un Gig area visé (`s1-gig`) — la flèche va au Gig area, l'attaquant se
 * couche et sa marque « ATTAQUE » entre ; ni « CIBLE » ni bannière, que B8 ne montre pas (l'état ne sert pas de cible
 * Unit). Le Steal qui suit est `board-gesture-steal.js`, qui retire la flèche après le vol (`retractArrow()`).
 *
 * La flèche est la seule pièce qui survit d'un pas à l'autre : tracée à la déclaration, gardée dans la couche pendant
 * les rangs où l'état sert l'attaque, retirée après le choc, et retirée sans geste dès qu'un état ne sert plus
 * d'attaque.
 *
 * Le vaincu a quitté le field dans l'état d'après : pour qu'il se lise vaincu, la page garde, AVANT de peindre le
 * fight, une copie de ce qu'elle peignait (`keepBefore()`, son emplacement, sa marque, les piles) ; le geste la repose
 * le temps du tampon, puis rend au DOM exactement ce que l'état d'après a peint.
 */

import { escape, plain, say } from './board-html.js';
import { sideOf } from './board-read.js';
import { nameOf } from './board-menu.js';
import { isGigArea, outcomeOf } from './board-attack.js';

const zone = (root, key) => root.querySelector(`[data-k="${key}"]`);

const cardIn = (scope, id) => scope?.querySelector(`.cp-card[data-id="${CSS.escape(id)}"]`) ?? null;

/** La flèche de l'attaque en cours : `{arrow, attacker, target}` (la cible telle que l'état la sert), ou `null`. */
let held = null;

/**
 * Retire sans geste la flèche d'une attaque que l'état ne sert plus (une autre partie, un retour arrière, une attaque
 * finie sans le choc) ; le Fight et le vol la retirent eux-mêmes, après leur geste.
 *
 * @param {object} model
 * @param {{name: string}|null} gesture
 */
export function settleArrow(model, gesture) {
    // E9/5.28 : le blocage retire et retrace la flèche lui-même, après la dépense.
    if (!held || gesture?.name === 'fight' || gesture?.name === 'steal' || gesture?.name === 'block') {
        return;
    }
    if (model.attack?.attacker !== held.attacker || model.attack?.target !== held.target) {
        held.arrow.el.remove();
        held = null;
    }
}

/** La flèche de l'attaque en cours se rétracte (4.5.1), le geste fini ; sans flèche, rien. */
export async function retractArrow() {
    const arrow = held?.arrow ?? null;
    held = null;
    if (arrow) {
        await arrow.retract();
    }
}

function crumb(A, root, ctx, key) {
    A.phase(root, 'main', plain(ctx.t, key));
}

/** Une marque peinte entre (primitive 12) : celle que l'état d'après a posée, masquée le temps du geste. */
function markIn(A, root, mark) {
    if (!mark) {
        return Promise.resolve();
    }
    mark.classList.remove('cp-landing');

    return A.anim(mark, [{ opacity: 0, transform: 'translateY(-8px) scale(1.3)' }, { opacity: 1, transform: 'none' }],
        A.t(root, '--ca-t-mark'));
}

/** La cible peinte d'une attaque : une Unit du field, ou le Gig area visé (sa place servie, `data-place`). */
function targetIn(root, target) {
    return isGigArea(target) ? root.querySelector(`[data-place="${CSS.escape(target)}"]`)
        : cardIn(root.querySelector('[data-k="play"]'), target);
}

/** La bannière de l'attaque d'une Unit (B6) ; l'attaque d'un Gig area n'en a pas (B8). */
function bannerOf(A, root, model, gesture, ctx) {
    if (isGigArea(gesture.target)) {
        return null;
    }

    return A.banner(root.querySelector('[data-k="play"]') ?? root, say(ctx.t, 'banner.attack'),
        say(ctx.t, 'banner.attack_sub', { a: nameOf(model, gesture.attacker, ctx), b: nameOf(model, gesture.target, ctx) }),
        { cls: 'ca-banner--attack' });
}

/**
 * B6, 4.1.1 → 4.1.5 — l'attaque déclarée : la flèche, l'attaquant qui se couche, les marques et la bannière ; B8, la
 * même sur un Gig area, sans bannière.
 *
 * @param {object} A la couche d'animation
 * @param {HTMLElement} root
 * @param {object} model l'état d'après, lu
 * @param {{seat: number|null, attacker: string, target: string}} gesture
 * @param {{t: object, cards: object}} ctx
 */
export async function declare(A, root, model, gesture, ctx) {
    const side = gesture.seat === null ? 'p1' : sideOf(model, gesture.seat);
    const attacker = cardIn(root.querySelector('[data-k="play"]'), gesture.attacker);
    const target = targetIn(root, gesture.target);
    if (!attacker || !target) {
        return;
    }
    crumb(A, root, ctx, 'crumb.attack');
    const spot = attacker.closest('.cp-spot');
    const marks = [...root.querySelectorAll('[data-attack-mark]')];
    marks.forEach((mark) => mark.classList.add('cp-landing'));
    const spent = spot?.classList.contains('is-spent') ?? false;
    spot?.classList.remove('is-spent');
    try {
        held?.arrow.el.remove();
        held = { arrow: await A.arrow(attacker, target, side), attacker: gesture.attacker,
            target: model.attack?.target ?? null };
        if (spot && spent) {
            await A.spend(spot, true);
        }
        await Promise.all([...marks.map((mark) => markIn(A, root, mark)), bannerOf(A, root, model, gesture, ctx)]);
    } finally {
        marks.forEach((mark) => mark.classList.remove('cp-landing'));
        if (spent) {
            spot?.classList.add('is-spent');
        }
    }
}

/**
 * E9/5.11 — la flèche de l'attaque que l'état sert, tracée sans geste de déclaration quand la page ne l'a pas peinte
 * (une page ouverte pendant la React Step) ; déjà tracée pour cette attaque, rien. La cible est celle que l'état sert,
 * ou le Gig area que l'appelant nomme quand l'état la sert `null` (`area`, la place du défenseur).
 *
 * @param {object} A
 * @param {HTMLElement} root
 * @param {object} model l'état peint, lu
 * @param {string|null} side le côté de l'attaquant (`p1`, `p2`)
 * @param {string|null} area la place du Gig area visé, quand l'état sert la cible `null`
 */
export async function holdArrow(A, root, model, side, area) {
    const attack = model.attack;
    if (!attack || side === null || (held && held.attacker === attack.attacker && held.target === attack.target)) {
        return;
    }
    const attacker = cardIn(root.querySelector('[data-k="play"]'), attack.attacker);
    const target = targetIn(root, attack.target ?? area);
    if (!attacker || !target) {
        return;
    }
    held?.arrow.el.remove();
    held = { arrow: await A.arrow(attacker, target, side), attacker: attack.attacker, target: attack.target };
}

/**
 * Ce que la page peignait avant le Fight, gardé avant qu'elle ne peigne l'état d'après : l'emplacement de chaque vaincu
 * servi (sa zone, son rang, sa copie), les piles où il va, la marque « ATTAQUE » de l'attaquant ; et le nom des deux
 * combattants que le pas sert (`step.fought`, E9/5.19), lu dans l'état du fight (`model`) où ils restent publics, au
 * field, au trash ou au removed pile. Rien n'est décidé : seulement recopié.
 *
 * @param {HTMLElement} root
 * @param {{name: string, attacker: string|null, defender: string|null, defeated: {card: string}[]}|null} gesture
 * @param {object|null} model l'état du fight, lu
 * @param {{t: object, cards: object}} ctx
 */
export function keepBefore(root, gesture, model, ctx) {
    if (gesture?.name !== 'fight') {
        return null;
    }
    const spots = gesture.defeated.map(({ card }) => {
        const spot = cardIn(root.querySelector('[data-k="play"]'), card)?.closest('.cp-spot');
        const area = spot?.closest('.cp-zone[data-k]');
        if (!spot || !area) {
            return null;
        }

        return { card, side: area.dataset.k.split('-')[0], area: area.dataset.k.split('-').slice(1).join('-'),
            index: [...area.children].indexOf(spot.closest('.cp-legend-slot') ?? spot),
            spot: (spot.closest('.cp-legend-slot') ?? spot).cloneNode(true) };
    }).filter(Boolean);
    const piles = Object.fromEntries(['p1-trash', 'p2-trash'].map((key) => [key, zone(root, key)?.cloneNode(true)]));
    const tools = root.querySelector('[data-removed-tools]')?.cloneNode(true) ?? null;
    const mark = gesture.attacker === null ? null
        : cardIn(root, gesture.attacker)?.closest('.cp-spot')?.querySelector('[data-attack-mark="attacker"]');
    const name = (id) => (id === null || !model ? null : nameOf(model, id, ctx));

    return { spots, piles, tools, mark: mark?.cloneNode(true) ?? null,
        names: { attacker: name(gesture.attacker), defender: name(gesture.defender) } };
}

/** 4.3.2 · 4.3.3 — le choc (ATTAQUE reposée) : Power et issue servies, puis la flèche et la marque retirées. */
async function clash(A, root, model, gesture, kept, ctx) {
    const side = gesture.seat === null ? 'p1' : sideOf(model, gesture.seat);
    const other = side === 'p1' ? 'p2' : 'p1';
    const carrier = gesture.attacker === null ? null : cardIn(root, gesture.attacker);
    const mark = carrier && kept.mark ? A.marks(carrier).appendChild(kept.mark) : null;
    // E9/5.39 : le pas qui règle un Fight après son remplacement ne sert aucune Power — le choc a déjà été joué.
    const clashed = gesture.powers.attacker !== null || gesture.powers.defender !== null;
    if (clashed && gesture.attacker !== null && gesture.defender !== null && kept.names.attacker !== null) {
        const word = (id) => plain(ctx.t, `fight.${outcomeOf(gesture.losers, id)}`);
        const shown = await A.clash(root,
            { label: escape(kept.names.attacker), power: escape(gesture.powers.attacker ?? ''), seat: side },
            { label: escape(kept.names.defender ?? ''), power: escape(gesture.powers.defender ?? ''), seat: other },
            [word(gesture.attacker), word(gesture.defender)]);
        await shown.close();
    }
    await Promise.all([held ? held.arrow.retract() : null, mark ? A.badge(carrier, '', mark, false) : null]);
    held = null;
}

/** Les vaincus servis reposés à leur emplacement d'avant, le temps du choc et du tampon (ils ont quitté le field). */
function restore(root, kept) {
    kept.spots.forEach((one) => {
        const area = zone(root, `${one.side}-${one.area}`);
        if (area) {
            area.insertBefore(one.spot, area.children[one.index] ?? null);
        }
    });
}

/** Les piles (trash, Removed from game) remises telles que la page les peignait avant ; rend celles d'après. */
function swapPiles(root, kept) {
    const after = { piles: {}, tools: root.querySelector('[data-removed-tools]') };
    for (const key of Object.keys(kept.piles)) {
        after.piles[key] = zone(root, key);
        if (after.piles[key] && kept.piles[key]) {
            after.piles[key].replaceWith(kept.piles[key]);
        }
    }
    if (after.tools && kept.tools) {
        after.tools.replaceWith(kept.tools);
    }

    return after;
}

/** 4.3.6 · 4.3.7 — un vaincu servi, reposé : tamponné, puis envoyé où le pas le dit (son trash, ou le Removed). */
async function defeat(A, root, kept, one) {
    const card = cardIn(kept.spot, kept.card);
    const removed = one.zone === 'removed' ? root.querySelector(`[data-removed="${kept.side}"]`) : null;
    await A.destroy(card ?? kept.spot, zone(root, `${kept.side}-trash`), removed ? { removed } : {});
}

/**
 * B6, 4.3 → 4.3.7 — le Fight : son étape, le choc (les vaincus reposés à leur place d'avant), puis chaque vaincu servi
 * au trash de son propriétaire ; le DOM rendu ensuite est exactement celui que l'état d'après a peint (les piles
 * gardées le temps du geste puis remises).
 *
 * @param {object} A
 * @param {HTMLElement} root
 * @param {object} model
 * @param {object} gesture le Fight lu (`fightGestureOf()`)
 * @param {object|null} kept ce que `keepBefore()` a gardé
 * @param {{t: object, cards: object}} ctx
 */
export async function fight(A, root, model, gesture, kept, ctx) {
    if (!kept) {
        return;
    }
    crumb(A, root, ctx, 'crumb.fight');
    restore(root, kept);
    const after = swapPiles(root, kept);
    try {
        await clash(A, root, model, gesture, kept, ctx);
        for (const one of gesture.defeated) {
            const spot = kept.spots.find((each) => each.card === one.card);
            if (spot) {
                await defeat(A, root, spot, one);
            }
        }
    } finally {
        kept.spots.forEach((one) => one.spot.remove());
        Object.entries(after.piles).forEach(([key, node]) => { if (node) { zone(root, key)?.replaceWith(node); } });
        if (after.tools && kept.tools?.isConnected) {
            kept.tools.replaceWith(after.tools);
        }
        A.phase(root, 'main');
    }
}
