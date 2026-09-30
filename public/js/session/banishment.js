/*
 * LE TIROIR DU BANNISSEMENT — 108.6, task-177 (⚖️ n°10).
 *
 * ```
 * 108.6.c. Represents cards that have been removed from play in a more difficult-to-recover way, or
 *          a temporary space to hold cards while effects are being processed.
 * 108.6.e. The cards in any player's Banishment are Public Information.
 * ```
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Celui-ci n'envoie rien : il pose `projection.seats[].banishment`, décrit par le
 * serveur, dans un tiroir À PART du Trash — « hors de la partie » et « peut revenir » (829, 416) ne
 * partagent pas un tiroir sans effacer leur différence. Le compte des deux sièges est écrit dans le
 * bouton du bandeau, pour que « il y a quelque chose » se voie sans ouvrir.
 *
 * <a id="ce-quil-ne-montre-pas"></a>
 * **Ce qu'il ne montre pas** : l'aller-retour d'un même pas (un bannissement suivi d'un rejeu), vide
 * avant et vide après. C'est la surimpression de `shown.js` qui le montre (⚖️ n°11).
 */

/**
 * Le compte des deux Bannissements, servi par siège.
 *
 * @param {Array<{banishmentCount?: number}>} seats
 * @returns {number}
 */
export function banishedCount(seats) {
    return (seats ?? []).reduce((sum, seat) => sum + (typeof seat?.banishmentCount === 'number' ? seat.banishmentCount : 0), 0);
}

export class BanishmentDrawer {
    /**
     * @param {?HTMLElement} host   `#banishment`
     * @param {?HTMLElement} count  `[data-banishment-count]`
     */
    constructor(host, count) {
        this.host = host ?? null;
        this.body = this.host?.querySelector('[data-banishment]') ?? null;
        this.count = count ?? null;
    }

    /** @param {?{projection?: {seats?: Array<object>}}} data */
    render(data) {
        const seats = data?.projection?.seats ?? [];
        if (this.count !== null) {
            this.count.textContent = String(banishedCount(seats));
        }

        this.body?.replaceChildren(...seats.map(section));
    }
}

function section(seat) {
    const node = document.createElement('section');
    node.className = 'mb-3';
    node.dataset.banishmentSeat = String(seat.index);

    const title = document.createElement('h6');
    title.className = 'rb-label';
    title.textContent = `${seat.name ?? `Siège ${seat.index}`} · ${seat.banishmentCount ?? 0}`;
    node.append(title);

    const cards = Array.isArray(seat.banishment) ? seat.banishment : [];
    if (cards.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'rb-label text-body-secondary mb-0';
        empty.textContent = 'Rien n’est banni.';
        node.append(empty);

        return node;
    }

    // 108.6.d — la zone n'est PAS ordonnée : une liste sans ordre (`<ul>`), là où le Trash en a un.
    const list = document.createElement('ul');
    list.className = 'rb-trash__list';
    list.append(...cards.map((card) => {
        const item = document.createElement('li');
        item.className = 'rb-trash__item';
        if (typeof card?.instanceId === 'string') {
            item.dataset.instanceId = card.instanceId;
        }
        if (typeof card?.cardId === 'string') {
            item.dataset.cardId = card.cardId;
        }
        const name = document.createElement('span');
        name.className = 'rb-trash__name';
        name.textContent = card?.name ?? card?.cardId ?? '—';
        const id = document.createElement('span');
        id.className = 'rb-trash__id';
        id.textContent = card?.cardId ?? '';
        item.append(name, id);

        return item;
    }));
    node.append(list);

    return node;
}
