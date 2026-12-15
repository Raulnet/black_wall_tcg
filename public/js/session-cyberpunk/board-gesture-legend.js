/*
 * LES GESTES D'UNE LEGEND HORS DE SON LEGENDS AREA — cyberpunk E9/5.38, la séquence B13 de `cp-anim-kit.html`. Ce module
 * n'appelle PAS la couche d'animation lui-même : `board-gesture.js`, sa seule porte, lui passe `A` (`window.CpAnim`).
 *
 *   - `keepLegend()` garde, AVANT que la page peigne l'état d'après, d'où part la Legend jouée au field
 *     (`legendGestureOf()`) : son rectangle dans le Legends area quand elle y était peinte face visible ; sinon rien, et
 *     le geste part de l'emplacement que le plateau sert pour elle (`legendsAway`), de dos, et se retourne en route ;
 *   - `keepDefeat()` et `defeat()` : les vaincus d'un effet (`defeatGestureOf()`), qui ont quitté le field dans l'état
 *     d'après, reposés le temps du geste à leur emplacement d'avant, tamponnés (primitive 10) puis envoyés où le pas le
 *     dit — leur trash, ou le Removed from game (`zone: removed`, primitive 25 : la pastille compte +1) ; les piles et
 *     les boutons du Removed from game sont ceux d'avant le temps du geste, puis le DOM est rendu exactement tel que
 *     l'état d'après l'a peint. L'emplacement que la Legend laisse dans son Legends area (« hors du jeu ») apparaît
 *     après.
 *
 * Rien n'est décidé : seulement recopié de ce que la page peignait et de ce que le pas sert.
 */

const zone = (root, key) => root.querySelector(`[data-k="${key}"]`);

const cardIn = (scope, id) => scope?.querySelector(`.cp-card[data-id="${CSS.escape(id)}"]`) ?? null;

const awayIn = (root, id) => root.querySelector(`[data-legend-away="${CSS.escape(id)}"]`);

/**
 * D'où part la Legend jouée au field, gardé avant le repeint : son rectangle quand elle était peinte face visible dans
 * un Legends area, `null` sinon.
 *
 * @param {HTMLElement} root
 * @param {{name: string, card: string}|null} gesture
 */
export function keepLegend(root, gesture) {
    if (gesture?.name !== 'legend') {
        return null;
    }
    const card = [...root.querySelectorAll('.cp-legends')].map((area) => cardIn(area, gesture.card)).find(Boolean);

    return card ? { rect: card.getBoundingClientRect(), faceUp: true } : null;
}

/**
 * Ce que la page peignait avant les vaincus d'un effet : l'emplacement de chacun (sa zone, son rang, sa copie), les
 * piles et les boutons du Removed from game.
 *
 * @param {HTMLElement} root
 * @param {{name: string, defeated: {card: string}[]}|null} gesture
 */
export function keepDefeat(root, gesture) {
    if (gesture?.name !== 'defeat') {
        return null;
    }
    const spots = gesture.defeated.map(({ card }) => {
        const spot = cardIn(root.querySelector('[data-k="play"]'), card)?.closest('.cp-spot');
        const area = spot?.closest('.cp-zone[data-k]');
        if (!spot || !area) {
            return null;
        }
        const piece = spot.closest('.cp-legend-slot') ?? spot;

        return { card, side: area.dataset.k.split('-')[0], area: area.dataset.k.split('-').slice(1).join('-'),
            index: [...area.children].indexOf(piece), spot: piece.cloneNode(true) };
    }).filter(Boolean);
    if (spots.length === 0) {
        return null;
    }
    const piles = Object.fromEntries(['p1-trash', 'p2-trash'].map((key) => [key, zone(root, key)?.cloneNode(true)]));

    return { spots, piles, tools: root.querySelector('[data-removed-tools]')?.cloneNode(true) ?? null };
}

/** Les piles et les boutons d'avant remis le temps du geste ; rend ceux que l'état d'après a peints. */
function swapPiles(root, kept) {
    const after = { piles: {}, tools: root.querySelector('[data-removed-tools]') };
    for (const [key, node] of Object.entries(kept.piles)) {
        after.piles[key] = zone(root, key);
        if (after.piles[key] && node) {
            after.piles[key].replaceWith(node);
        }
    }
    if (after.tools && kept.tools) {
        after.tools.replaceWith(kept.tools);
    }

    return after;
}

/**
 * B13, seconde moitié — les vaincus servis d'un effet : reposés, tamponnés, puis chacun à son trash ou au Removed from
 * game ; le DOM rendu ensuite est celui de l'état d'après.
 *
 * @param {object} A
 * @param {HTMLElement} root
 * @param {object} gesture `defeatGestureOf()`
 * @param {object|null} kept `keepDefeat()`
 */
export async function defeat(A, root, gesture, kept) {
    if (!kept) {
        return;
    }
    const aways = gesture.defeated.map(({ card }) => awayIn(root, card)).filter(Boolean);
    aways.forEach((away) => away.classList.add('cp-landing'));
    kept.spots.forEach((one) => {
        const area = zone(root, `${one.side}-${one.area}`);
        area?.insertBefore(one.spot, area.children[one.index] ?? null);
    });
    const after = swapPiles(root, kept);
    try {
        for (const one of gesture.defeated) {
            const spot = kept.spots.find((each) => each.card === one.card);
            if (spot?.spot.isConnected) {
                const removed = one.zone === 'removed' ? root.querySelector(`[data-removed="${spot.side}"]`) : null;
                await A.destroy(cardIn(spot.spot, one.card) ?? spot.spot, zone(root, `${spot.side}-trash`),
                    removed ? { removed } : {});
            }
        }
    } finally {
        kept.spots.forEach((one) => one.spot.remove());
        Object.entries(after.piles).forEach(([key, node]) => { if (node) { zone(root, key)?.replaceWith(node); } });
        if (after.tools && kept.tools?.isConnected) {
            kept.tools.replaceWith(after.tools);
        }
        aways.forEach((away) => away.classList.remove('cp-landing'));
    }
    await Promise.all(aways.map((away) => A.anim(away, [{ opacity: 0 }, { opacity: 1 }], A.t(root, '--ca-t-mark'))));
}
