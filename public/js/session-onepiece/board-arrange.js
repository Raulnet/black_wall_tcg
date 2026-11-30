/*
 * RANGER SA MAIN ET SES PERSONNAGES — one-piece E6/4.25 (gestes 2 et 3 d'`op-dnd.js`, § 6 bis de l'épreuve). Deux
 * gestes d'AFFICHAGE : rien n'est envoyé au serveur, rien n'est décidé, et l'ordre servi n'est jamais touché.
 *
 *   - RANGER LA MAIN : une carte de la main glissée dans la main change de rang (`op-dnd.js` écarte les autres et
 *     appelle `onReorder`) ; Alt + ← → fait de même au clavier ;
 *   - RANGER LES PERSONNAGES : un Personnage glissé dans sa rangée se pose sur un autre emplacement, ou échange sa
 *     place (le genre `arrange` de l'épreuve, cartouche « Swap » / « Move here ») ; Alt + ← → fait de même.
 *
 * Le rangement est une PRÉFÉRENCE du joueur, gardée par partie et par siège dans le stockage du navigateur
 * (`localStorage`), que le rendu direct applique : la main dans l'ordre rangé (les cartes inconnues du rangement —
 * piochées depuis — à la suite, dans l'ordre servi), les Personnages sur leur emplacement (`placed`, la forme de la
 * E6/4.7). Un stockage absent ou qui lève ne casse rien : la page repart de l'ordre servi.
 *
 * Les identités sont celles que le serveur sert (`data-id`) : un rang du DOM n'est pas un rang de règle
 * (`.agent/plateau.md`), et un geste qui envoie compose toujours son identifiant depuis l'identité, jamais la place.
 */

/** Le genre d'`op-dnd.js` pour un Personnage rangé dans sa rangée (l'épreuve, `anim-kit-scenes.js`). */
export const ARRANGE = 'arrange';

/** Le genre d'une carte de la main que le rangement prend : elle n'a de destination que la main elle-même. */
export const HAND = 'hand';

/** Les emplacements de la zone de Personnage du joueur (attributs sans guillemets : un sélecteur). */
const SLOTS = '[data-half=bottom] [data-zone=chars] .op-slot';

/** Les cartes de la main du joueur, dans l'ordre du DOM. */
const HAND_CARDS = '[data-hand=bottom] .op-card[data-id]';

/** La marque d'un focus posé par le rangement, et par lui seul. */
const TABBED = 'data-arrange-tab';

/** Un rangement vide : l'ordre servi. */
const EMPTY = Object.freeze({ hand: [], chars: {} });

/** La clef d'une partie et d'un siège : l'adresse d'état de la partie la nomme. */
export function layoutKey(stateUrl, viewer) {
    return `op-board-layout:${stateUrl}:${viewer}`;
}

/** Le stockage du navigateur, ou `null` s'il est refusé (navigation privée, données bloquées). */
export function browserStorage(win = globalThis.window) {
    try {
        return win?.localStorage ?? null;
    } catch {
        return null;
    }
}

/** Le rangement gardé, validé ; tout ce qui n'a pas sa forme est ignoré. */
export function readLayout(storage, key) {
    let raw = null;
    try {
        raw = storage?.getItem(key) ?? null;
    } catch {
        return EMPTY;
    }
    let parsed = null;
    try {
        parsed = raw === null ? null : JSON.parse(raw);
    } catch {
        return EMPTY;
    }
    const hand = Array.isArray(parsed?.hand) ? parsed.hand.filter((id) => typeof id === 'string') : [];
    const chars = {};
    for (const [id, slot] of Object.entries(parsed?.chars ?? {})) {
        if (Number.isInteger(slot) && slot >= 0) {
            chars[id] = slot;
        }
    }

    return { hand, chars };
}

/** Écrit le rangement ; un stockage qui lève ne garde rien, sans erreur. */
export function writeLayout(storage, key, layout) {
    try {
        storage?.setItem(key, JSON.stringify(layout));
    } catch {
        // Le rangement reste celui de la page.
    }
}

/**
 * La main dans l'ordre rangé : les cartes rangées dans leur ordre, puis les autres — piochées depuis, ou sans
 * identité — dans l'ordre servi.
 */
export function orderHand(cards, kept) {
    const rank = new Map(kept.map((id, at) => [id, at]));
    const known = cards.filter((card) => card?.id && rank.has(card.id))
        .sort((one, two) => rank.get(one.id) - rank.get(two.id));

    return [...known, ...cards.filter((card) => !(card?.id && rank.has(card.id)))];
}

/** Les emplacements tenus : l'identité de chaque carte posée, vers le rang de son emplacement. */
export function placedOf(ids) {
    const placed = {};
    ids.forEach((id, at) => {
        if (id) {
            placed[id] = at;
        }
    });

    return placed;
}

/** Le rangement d'une partie : ce qu'il garde, et les trois façons de l'écrire. */
export function layoutStore(storage, key) {
    let layout = readLayout(storage, key);
    const save = (next) => {
        layout = next;
        writeLayout(storage, key, layout);
    };

    return {
        hand: () => layout.hand,
        chars: () => layout.chars,
        keepHand: (ids) => save({ ...layout, hand: [...ids] }),
        keepChars: (placed) => save({ ...layout, chars: { ...placed } }),
        /** L'emplacement où un Personnage joué a été lâché (E6/4.7) : il s'ajoute aux autres. */
        place: (id, slot) => save({ ...layout, chars: { ...layout.chars, [id]: slot } }),
    };
}

/**
 * Le geste de ranger, aux options d'`op-dnd.js`, écrit sur des éléments OPAQUES : éprouvable sans DOM. `board-drag.js`
 * le consulte en dernier, et seulement quand l'écran attend le joueur (`rest()`).
 *
 * @param {object} p
 * @param {function} p.inHand `inHand(element)` : une carte de la main du joueur
 * @param {function} p.inChars `inChars(element)` : un Personnage du joueur
 * @param {function} p.slots `slots()` : les emplacements de sa zone de Personnage
 * @param {function} p.home `home(element)` : l'emplacement d'où part un Personnage tenu
 * @param {function} p.occupied `occupied(slot)` : l'emplacement porte une carte
 * @param {function} p.label `label(swap)` : le cartouche
 * @param {function} p.move `move(card, from, target)` : le Personnage posé, l'autre échangé ; rend une promesse
 * @param {function} p.keepHand `keepHand()` : la main rangée est gardée
 */
export function arrangeDrag({ inHand, inChars, slots, home, occupied, label, move, keepHand }) {
    return {
        kinds: [ARRANGE],
        claims: (card) => inHand(card) || inChars(card),
        kindOf: (card) => (inChars(card) ? ARRANGE : HAND),
        targets: (card, kind) => (kind === ARRANGE ? slots().filter((slot) => slot !== home(card)) : []),
        label: (card, kind, target) => (kind === ARRANGE ? label(occupied(target)) : ''),
        onDrop: (card, target, kind, back) => {
            if (kind !== ARRANGE) {
                return back ? back() : null;
            }

            return move(card, home(card), target);
        },
        onReorder: () => keepHand(),
    };
}

/**
 * Le rangement branché sur le plateau : le geste, et ce qu'il garde. `anim` est `window.OpAnim` (`move`), le trajet de
 * l'épreuve — que `prefers-reduced-motion` réduit à 1 ms par la feuille du kit.
 *
 * @param {HTMLElement} root le plateau
 * @param {object} store `layoutStore()`
 * @param {object} t les textes de la langue rendue
 * @param {{move: function}} anim
 */
export function arrangeBoard(root, store, t, anim = globalThis.window?.OpAnim) {
    const slots = () => [...root.querySelectorAll(SLOTS)];
    const keepChars = () => store.keepChars(placedOf(slots()
        .map((slot) => cardIn(slot)?.dataset.id ?? null)));

    const gesture = arrangeDrag({
        inHand: (card) => Boolean(card?.closest?.('[data-hand=bottom]')) || fromHand(card),
        inChars: (card) => Boolean(card?.closest?.(SLOTS)) || slots().includes(card?._dndFrom),
        slots,
        home: (card) => (card?.closest?.('.op-drag-layer') && card._dndFrom ? card._dndFrom : card?.closest?.('.op-slot')),
        occupied: (slot) => cardIn(slot) !== null,
        label: (swap) => t.text(swap ? 'arrange.swap' : 'arrange.move'),
        move: async (card, from, target) => {
            card._dndFrom = null;
            if (target === from) {
                await anim.move(card, from);

                return;
            }
            const other = cardIn(target);
            const caps = [from.querySelector('.op-slot__cap'), target.querySelector('.op-slot__cap')];
            await Promise.all([anim.move(card, target), other ? anim.move(other, from) : null]);
            if (caps[0]) {
                target.appendChild(caps[0]);
            }
            if (caps[1]) {
                from.appendChild(caps[1]);
            }
            from.classList.toggle('is-empty', !other);
            keepChars();
        },
        keepHand: () => store.keepHand([...root.querySelectorAll(HAND_CARDS)].map((card) => card.dataset.id)),
    });

    return { ...gesture, rest: (on) => focusable(root, on) };
}

/**
 * L'alternative au clavier (`.agent/plateau.md`) : au repos, la main et les Personnages du joueur prennent le focus,
 * pour qu'Alt + ← → les range et qu'Entrée prenne un Personnage ; hors du repos, ce focus posé ici est retiré. Une
 * carte qui a déjà le sien (un geste qui l'offre) le garde.
 */
function focusable(root, on) {
    if (!on) {
        root.querySelectorAll(`[${TABBED}]`).forEach((card) => {
            card.removeAttribute(TABBED);
            card.removeAttribute('tabindex');
        });

        return;
    }
    root.querySelectorAll(`${HAND_CARDS}, ${SLOTS} .op-card[data-id]`).forEach((card) => {
        if (!card.hasAttribute('tabindex')) {
            card.tabIndex = 0;
            card.setAttribute(TABBED, '');
        }
    });
}

/** La carte posée sur un emplacement — un enfant direct, pas une carte dessinée dans sa légende. */
function cardIn(slot) {
    return [...slot.children].find((node) => node.classList.contains('op-card')) ?? null;
}

/** Une carte de la main tenue dans le calque : elle vient de la main du joueur. */
function fromHand(card) {
    return Boolean(card?._dndFrom?.matches?.('[data-hand=bottom]'));
}
