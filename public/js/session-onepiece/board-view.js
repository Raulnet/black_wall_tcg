/*
 * LE DESSIN DU PLATEAU ONE PIECE, zone par zone — one-piece E6/4.2. Logique PURE : un modèle de plateau
 * (`board-read.js`) et le catalogue des cartes des deux listes donnent des chaînes de balisage, éprouvées par
 * `tests/js/unit/session-onepiece-board.test.js` ; `board.js` les pose dans le gabarit.
 *
 * Le balisage est celui des composants de l'épreuve `op-board-kit.html` (Ink Panel, `getdesign-onepiece.md` §8, §9) :
 * `.op-zone`, `.op-slot`, `.op-card` et sa fiche de repli `.op-card__face`, `.op-life`, `.op-don`, `.op-pile`,
 * `.op-bd-hand`, `.op-phase`. Les variables de cascade (`--n`, `--i`, `--a`, `--r`) s'écrivent en `style` par ce JS,
 * comme dans l'épreuve : elles n'existent qu'avec l'état (`.agent/frontend.md`, coordonnées posées en JS).
 *
 * Il DESSINE, il ne décide rien (`.agent/plateau.md`) :
 *   - ce qui est imprimé vient du catalogue que le serveur a écrit (`data-cards`) : nom, numéro, catégorie, coût
 *     imprimé de la fiche de repli, image ; la Vie de départ du Leader pour les places de la Vie ;
 *   - une valeur DÉRIVÉE (puissance courante, coût courant) ne s'écrit que si l'état la sert sur la carte ; sinon la
 *     puce n'est pas posée. La languette des DON!! données porte leur NOMBRE seul, jamais le bonus (ADR 0365) ;
 *   - une carte sans numéro est une carte cachée : elle se dessine de dos.
 */

export const PHASE_LABELS = { refresh: 'Refresh', draw: 'Draw', don: 'DON!!', main: 'Main', end: 'End' };

const CATEGORIES = { leader: 'Leader', personnage: 'Character', evenement: 'Event', lieu: 'Stage', don: 'DON!!' };

export const CHARACTER_SLOTS = 5;

export function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[c]);
}

/** Une carte face visible ou de dos. `options.style` porte une variable de cascade (`--i:3`). */
export function cardHtml(card, catalogue, options = {}) {
    const printed = card?.number ? catalogue[card.number] ?? null : null;
    const style = options.style ? ` style="${options.style}"` : '';
    if (!card?.number || options.facedown) {
        return `<div class="op-card is-facedown" role="img" aria-label="Face-down card"${style}></div>`;
    }
    const classes = ['op-card', card.rested ? 'is-rested' : ''].filter(Boolean).join(' ');
    const name = printed?.name ?? card.number;

    return `<div class="${classes}" data-card="${escapeHtml(card.number)}"`
        + `${card.id ? ` data-id="${escapeHtml(card.id)}"` : ''}${style}>`
        + faceHtml(card.number, printed)
        + artHtml(printed, name)
        + (options.inPlay ? playMarksHtml(card) : '')
        + (options.chips ? chipsHtml(card, printed) : '')
        + '</div>';
}

/** L'image, posée PAR-DESSUS la fiche de repli : absente ou en erreur (`board.js` la retire), la fiche reste. */
function artHtml(printed, name) {
    if (!printed?.image) {
        return '';
    }

    return `<img class="op-card__art" src="${escapeHtml(printed.image)}" alt="${escapeHtml(name)}">`;
}

/** La fiche de repli (§8.5) : coût imprimé, catégorie, initiale, nom, numéro. Elle reste sous l'image. */
function faceHtml(number, printed) {
    const name = printed?.name ?? number;
    const cost = Number.isInteger(printed?.cost) && printed.category !== 'leader'
        ? `<span class="op-cost">${printed.cost}</span>` : '';

    return '<div class="op-card__face"><div class="op-card__face-head">'
        + `${cost}<span class="op-card__face-cat">${escapeHtml(CATEGORIES[printed?.category] ?? '')}</span></div>`
        + `<div class="op-card__face-art" aria-hidden="true">${escapeHtml(name.charAt(0).toUpperCase())}</div>`
        + `<div class="op-card__face-name">${escapeHtml(name)}<small>${escapeHtml(number)}</small></div></div>`;
}

/** Ce qu'une carte en jeu porte par-dessus son image : la puissance SERVIE, le nombre de DON!! données. */
function playMarksHtml(card) {
    const power = card.power !== null ? `<span class="op-card__pow">${card.power}</span>` : '';
    const don = card.don > 0 ? `<span class="op-card__don">DON!! <b>×${card.don}</b></span>` : '';

    return power + don;
}

/** Les chiffres d'une carte en main (§9.6) : posés seulement quand l'état sert le coût ou la puissance courants. */
function chipsHtml(card, printed) {
    if (card.cost === null && card.power === null) {
        return '';
    }
    const counter = Number.isInteger(printed?.counter) ? `+${printed.counter}` : '—';

    return `<span class="op-card__chips"><span class="op-cost">${card.cost ?? '—'}</span>`
        + `<span>${card.power ?? '—'}</span><span class="is-ctr">${counter}</span></span>`;
}

function zone(kind, tag, inner) {
    return `<div class="op-zone op-zone--${kind}" data-zone="${kind}">`
        + `<span class="op-zone__tag">${escapeHtml(tag)}</span>${inner}</div>`;
}

function count(n) {
    return `<span class="op-zone__n" title="Number of cards">${n ?? '—'}</span>`;
}

/** Un emplacement : vide en pointillé, ou la carte — couchée, sa légende à plat dessous (§8.3). */
export function slotHtml(card, catalogue) {
    if (!card) {
        return '<div class="op-slot is-empty"></div>';
    }
    const name = card.number ? catalogue[card.number]?.name ?? card.number : '';
    const power = card.power !== null ? ` · <b>${card.power}</b>` : '';
    const cap = card.rested && card.number ? `<span class="op-slot__cap">${escapeHtml(name)}${power}</span>` : '';

    return `<div class="op-slot">${cardHtml(card, catalogue, { inPlay: true })}${cap}</div>`;
}

export function leaderZoneHtml(seat, catalogue) {
    return zone('lead', 'Leader', slotHtml(seat.leader, catalogue));
}

export function charactersZoneHtml(seat, catalogue) {
    const slots = [];
    for (let i = 0; i < Math.max(CHARACTER_SLOTS, seat.characters.length); i += 1) {
        slots.push(slotHtml(seat.characters[i] ?? null, catalogue));
    }

    return zone('chars', `Character area · ${CHARACTER_SLOTS} max`, slots.join(''));
}

export function stageZoneHtml(seat, catalogue) {
    return zone('stage', 'Stage', slotHtml(seat.stage, catalogue));
}

export function deckZoneHtml(seat) {
    const empty = seat.deck.count === 0 ? ' is-empty' : '';

    return zone('deck', 'Deck', `<div class="op-pile${empty}"></div>${count(seat.deck.count)}`);
}

export function trashZoneHtml(seat) {
    const empty = seat.trash.count === 0 ? ' is-empty' : '';

    return zone('trash', 'Trash', `<div class="op-pile op-pile--open${empty}"></div>${count(seat.trash.count)}`);
}

export function donDeckZoneHtml(seat) {
    const n = seat.don?.deck ?? null;
    const empty = n === 0 ? ' is-empty' : '';

    return zone('dond', 'DON!! deck', `<div class="op-pile op-pile--don${empty}"></div>${count(n)}`);
}

/** La zone de Coût (§9.4) : les redressées puis les épuisées, et le bilan des quatre états sur la ligne du titre. */
export function costZoneHtml(seat) {
    const don = seat.don;
    if (don === null) {
        return zone('cost', 'Cost area', '');
    }
    const cards = '<span class="op-don__card">DON</span>'.repeat(don.active)
        + '<span class="op-don__card is-rested">DON</span>'.repeat(don.rested);

    return zone('cost', 'Cost area', `<div class="op-don" style="--a:${don.active};--r:${don.rested}">${cards}</div>`
        + `<p class="op-don__sum m-0"><b>${don.active}</b> active · <b>${don.rested}</b> rested`
        + `<span class="op-don__more"> · <b>${don.given}</b> given · <b>${don.deck}</b> in deck</span></p>`);
}

/**
 * La Vie (§9.3) : les cartes restantes de dos (face visible si l'état le dit), et les places parties en pointillé
 * jusqu'à la Vie imprimée du Leader. La vôtre se lit de haut en bas, celle de l'adversaire de bas en haut.
 */
export function lifeZoneHtml(seat, catalogue, mine) {
    const n = seat.life.count;
    const start = leaderLife(seat, catalogue);
    const cards = seat.life.cards.map((card) => `<li>${cardHtml(card, catalogue, { facedown: !card.faceUp })}</li>`);
    while (cards.length < (n ?? 0)) {
        cards.push(`<li>${cardHtml(null, catalogue)}</li>`);
    }
    const gone = Array.from({ length: Math.max(0, (start ?? 0) - cards.length) }, () => '<li class="is-gone"></li>');
    const items = mine ? [...cards, ...gone] : [...gone, ...cards];
    const of = start !== null ? `<small> / ${start}</small>` : '';
    const last = n === 1 ? ' is-last' : '';

    return `<div class="op-zone op-zone--life${last}" data-zone="life"><span class="op-zone__tag">Life</span>`
        + `<span class="op-life__n">${n ?? '—'}${of}</span>`
        + `<ul class="op-life" style="--n:${Math.max(items.length, 1)}" aria-label="Life: ${n ?? '—'} cards">`
        + `${items.join('')}</ul></div>`;
}

export function leaderLife(seat, catalogue) {
    const life = seat.leader?.number ? catalogue[seat.leader.number]?.life : null;

    return Number.isInteger(life) ? life : null;
}

/** Une demi-page : les huit zones d'un joueur, dans l'ordre de l'épreuve. */
export function halfHtml(seat, catalogue, mine) {
    const zones = {
        deck: deckZoneHtml(seat),
        stage: stageZoneHtml(seat, catalogue),
        cost: costZoneHtml(seat),
        dond: donDeckZoneHtml(seat),
        life: lifeZoneHtml(seat, catalogue, mine),
        trash: trashZoneHtml(seat),
        chars: charactersZoneHtml(seat, catalogue),
        lead: leaderZoneHtml(seat, catalogue),
    };
    const order = mine
        ? ['life', 'lead', 'chars', 'trash', 'dond', 'cost', 'stage', 'deck']
        : ['deck', 'stage', 'cost', 'dond', 'life', 'trash', 'chars', 'lead'];

    return order.map((kind) => zones[kind]).join('');
}

/** Une main : faces pour le joueur, dos pour l'adversaire — une carte sans numéro est de dos dans les deux. */
export function handHtml(seat, catalogue, mine) {
    const n = seat.hand.count ?? 0;
    const cards = [];
    for (let i = 0; i < n; i += 1) {
        const card = seat.hand.cards[i] ?? null;
        cards.push(cardHtml(card, catalogue, { facedown: !mine, chips: true, style: `--i:${i}` }));
    }

    return { n, html: cards.join('') };
}
