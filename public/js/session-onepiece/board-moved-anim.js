/*
 * LES CARTES DÉPLACÉES PAR UN EFFET, posées sur le plateau — one-piece E6/4.13, la moitié DOM de `board-moved.js`.
 * `board-anim.js` lui passe ses aides (`kit` : les piles, les compteurs, la carte d'une zone, le retournement) ; ce
 * module joue les trois appels neufs et ce qu'une arrivée montre, chacun sur les primitives du kit d'Ink Panel
 * (`window.OpAnim`, jamais édité) :
 *
 *   - `mill` (5.1.4) : la carte naît de dos sur le deck, va au Trash, s'y retourne à son numéro servi, puis s'y range
 *     — primitives 1 et 4 ; les deux compteurs suivent ;
 *   - `reveal` (5.1.9) : chaque carte montrée au panneau « En jeu » (primitive 6) — née de sa carte dessinée, sinon
 *     de la zone servie dans `from` (E5/4.20.1, la main adverse comprise), sinon du deck de son siège —, tenue, puis
 *     rendue d'où elle vient ; une carte que le `reveal` relie à son `move` (5.1.8) va du panneau à la main
 *     (primitive 1) et s'y retourne quand le lecteur ne la voit pas (primitive 4), la pile qu'elle quitte et la main
 *     comptées ; le panneau reprend ensuite ce que le rendu direct y avait posé ;
 *   - `flip` (5.4.5) : la carte se retourne sur place (primitive 4) ;
 *   - l'ARRIVÉE (5.2.9, 5.1.7, 5.1.11) : posée épuisée, elle se couche (primitive 3) ; entrée dans un deck à une
 *     position servie, le deck le dit le temps de la tenue (primitive 12, comme la pioche sautée) ;
 *   - LA MAIN (livrable 6) : sa barre suit chaque carte qui y entre ou en sort, au nombre dessiné en route.
 *
 * Ce qu'il anime est provisoire : la pose redessine le plateau depuis l'état reçu. Il ne décide rien — numéros,
 * positions, `rested`, `faceUp` sont servis.
 */

/**
 * @param {object} kit `{anim, t, catalogue, root, viewer, pile, zoneOf, hand, tick, reveal, cardEl, byId, fragment,
 *        cardHtml}` — les aides de `primitives()` (`board-anim.js`)
 */
export function movedPrims(kit) {
    const { anim, t, root } = kit;
    const panel = () => root.querySelector('[data-in-play]')?.closest('.op-side__sec') ?? null;

    return {
        mill: (call) => {
            const from = kit.pile(call.from.seat, 'deck');
            const to = kit.pile(call.to.seat, 'trash');
            const box = kit.zoneOf(call.to.seat, 'trash');
            if (!from || !to || !box) {
                return null;
            }
            const sprite = kit.fragment(kit.cardHtml(null, kit.catalogue, t, { facedown: true }));

            return anim.enter(sprite, from, box, { before: to, index: call.index })
                .then(() => kit.tick(call.from.seat, 'deck', -1))
                .then(() => (call.card.number ? kit.reveal(sprite, call.card.number) : null))
                .then(() => anim.leave(sprite, to))
                .then(() => kit.tick(call.to.seat, 'trash', 1));
        },
        reveal: (call) => {
            const sec = panel();
            if (!sec) {
                return null;
            }
            const saved = sec.innerHTML;

            return call.cards.reduce((chain, card) => chain.then(() => show(sec, call, card)), Promise.resolve())
                .then(() => {
                    sec.innerHTML = saved;
                });
        },
        flip: (call) => {
            const element = kit.byId(call.card.id);
            if (!element) {
                return null;
            }

            return call.faceUp && call.card.number ? kit.reveal(element, call.card.number)
                : anim.flip(element, !call.faceUp);
        },
    };

    /**
     * D'où naît une carte révélée que le plateau ne dessine pas : la zone servie (`from`) — sa pile, la main, la zone
     * —, sinon le deck de son siège (la 4.13, un `reveal` sans `from`).
     */
    function originOf(call) {
        const from = call.from;
        if (from === null) {
            return kit.pile(call.seat, 'deck');
        }

        return from.zone === 'hand' ? kit.hand(from.seat)
            : kit.pile(from.seat, from.zone) ?? kit.zoneOf(from.seat, from.zone);
    }

    /**
     * Une carte révélée, montrée au panneau (5.1.9) : de sa carte dessinée, sinon de sa zone ; puis rendue d'où elle
     * vient, ou, reliée à son `move` (5.1.8), envoyée du panneau à la main.
     */
    function show(sec, call, card) {
        const origin = kit.byId(card.id) ?? originOf(call);
        const printed = kit.catalogue[card.number] ?? null;
        const sprite = kit.fragment(kit.cardHtml({ id: card.to ? card.id : null, number: card.number, rested: false },
            kit.catalogue, t));
        const slot = anim.panel(sec, { tag: t.html('side.in_play'), hint: t.html('in_play.reveal'),
            name: kit.escape(printed?.name ?? card.number), num: kit.escape(card.number) });
        if (!origin || !slot) {
            return null;
        }
        const leaves = card.to && call.from !== null && origin === kit.pile(call.from.seat, call.from.zone);

        return anim.enter(sprite, origin, slot.parentNode, { before: slot })
            .then(() => {
                slot.remove();

                return Promise.all([leaves ? kit.tick(call.from.seat, call.from.zone, -1) : null,
                    anim.wait(anim.t(root, '--op-t-hold'))]);
            })
            .then(() => (card.to ? toHand(sprite, call, card, origin) : anim.leave(sprite, origin)));
    }

    /** Du panneau à la main (5.1.8) : la carte s'y pose, la barre suit, puis elle se retourne pour l'adversaire. */
    function toHand(sprite, call, card, origin) {
        const into = kit.landing(card.to, sprite);
        if (!into) {
            return anim.leave(sprite, origin);
        }

        return anim.move(sprite, into, { index: 0 })
            .then(() => {
                handCount(kit, card.to.seat, handDelta({ from: call.from, to: card.to }, card.to.seat));

                return card.faceDown ? anim.flip(sprite, true) : null;
            });
    }
}

/**
 * Ce qu'une arrivée montre (5.2.9, 5.1.7, 5.1.11) : posée épuisée, la carte se couche ; entrée dans un deck à une
 * position servie, le deck porte « Top of deck » ou « Bottom of deck » le temps de la tenue — une seule marque par
 * deck, quel que soit le nombre de cartes du temps.
 */
export function arrival(kit, call, element) {
    const { anim, t, root } = kit;
    const steps = [];
    if (call.rested && element) {
        element.closest('.op-slot')?.querySelector('.op-slot__cap')?.remove();
        steps.push(anim.rest([element], true));
    }
    const deck = call.position && call.to.zone === 'deck' ? kit.zoneOf(call.to.seat, 'deck') : null;
    if (deck && !deck.querySelector('[data-placed]')) {
        const html = `<span class="op-until" data-placed>${t.html(`deck.placed_${call.position}`)}</span>`;
        steps.push(anim.badge(deck, html)
            .then((badge) => anim.wait(anim.t(root, '--op-t-hold')).then(() => anim.unbadge(badge))));
    }

    return steps.length > 0 ? Promise.all(steps) : null;
}

/**
 * La barre d'une main suit une carte qui y entre ou en sort (livrable 6) : le nombre dessiné en route (`data-count`),
 * jamais une règle — la pose remet celui que l'état sert.
 */
export function handCount(kit, seat, delta) {
    const { t, root, viewer } = kit;
    const box = kit.hand(seat);
    const n = Number.parseInt(box?.dataset.count ?? '', 10);
    if (!box || !Number.isInteger(n) || delta === 0) {
        return;
    }
    const next = Math.max(0, n + delta);
    box.dataset.count = String(next);
    if (seat !== viewer) {
        const bar = root.querySelector('[data-handbar="top"]');
        if (bar) {
            bar.textContent = t.text('hand.theirs_bar', { n: next });
        }

        return;
    }
    const bar = root.querySelector('[data-handbar="bottom"]');
    if (bar) {
        bar.innerHTML = t.html('hand.mine_bar', { n: next, key: `<kbd>${t.html('hand.key')}</kbd>` });
    }
}

/** Le pas d'une main que le trajet change : `+1` vers elle, `-1` depuis elle, `0` d'une main à la même. */
export function handDelta(call, seat) {
    const into = call.to?.zone === 'hand' && call.to.seat === seat ? 1 : 0;
    const out = call.from?.zone === 'hand' && call.from.seat === seat ? 1 : 0;

    return into - out;
}
