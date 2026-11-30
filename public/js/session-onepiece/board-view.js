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
 * Ses textes viennent du catalogue de la langue rendue (`t`, `board-text.js`, ADR 0370) : aucun n'est écrit ici.
 *
 * Il DESSINE, il ne décide rien (`.agent/plateau.md`) :
 *   - ce qui est imprimé vient du catalogue que le serveur a écrit (`data-cards`) : nom, numéro, catégorie, coût
 *     imprimé de la fiche de repli, image ; la Vie de départ du Leader pour les places de la Vie ;
 *   - une valeur DÉRIVÉE (puissance courante, coût courant) ne s'écrit que si l'état la sert sur la carte ; sinon la
 *     puce n'est pas posée. La languette des DON!! données porte leur NOMBRE seul, jamais le bonus (ADR 0365) ;
 *   - une carte sans numéro est une carte cachée : elle se dessine de dos.
 */

/** Le nom d'une phase servie (`refresh` … `end`), dans la langue rendue. */
export function phaseLabel(phase, t) {
    return t.text(`phase.${phase}`);
}

const CATEGORIES = ['leader', 'personnage', 'evenement', 'lieu', 'don'];

export const CHARACTER_SLOTS = 5;

export function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[c]);
}

/**
 * Une carte face visible ou de dos. `t` porte les textes de la langue rendue (`board-text.js`), comme pour toutes les
 * fonctions de ce module ; `options.style` porte une variable de cascade (`--i:3`).
 */
export function cardHtml(card, catalogue, t, options = {}) {
    const printed = card?.number ? catalogue[card.number] ?? null : null;
    const style = options.style ? ` style="${options.style}"` : '';
    if (!card?.number || options.facedown) {
        return `<div class="op-card is-facedown" role="img" aria-label="${t.html('card.facedown')}"${style}></div>`;
    }
    const classes = ['op-card', card.rested ? 'is-rested' : '', options.mark ?? ''].filter(Boolean).join(' ');
    const name = printed?.name ?? card.number;

    return `<div class="${classes}" data-card="${escapeHtml(card.number)}"`
        + `${card.id ? ` data-id="${escapeHtml(card.id)}"` : ''}${style}>`
        + faceHtml(card.number, printed, t)
        + artHtml(printed, name)
        + (options.inPlay ? playMarksHtml(card, printed, t) : '')
        + (options.chips ? chipsHtml(card, printed) : '')
        + (options.played ? playedFlagHtml(t) : '')
        + '</div>';
}

/** La marque « Played this turn » (ligne 3.4 de l'épreuve, `.op-card__flag`) : une étiquette écrite sur la carte. */
export function playedFlagHtml(t) {
    return `<span class="op-card__flag" data-played>${t.html('card.played')}</span>`;
}

/**
 * La carte est-elle entrée dans sa zone pendant le tour servi (E6/4.7, livrable 6 bis) ? Deux nombres servis comparés
 * — `arrived` et le tour —, jamais une règle : ce qu'elle peut faire reste l'offre du serveur.
 */
export function arrivedThisTurn(card, turn) {
    return Number.isInteger(turn) && turn > 0 && card?.arrived === turn;
}

/** L'image, posée PAR-DESSUS la fiche de repli : absente ou en erreur (`board.js` la retire), la fiche reste. */
function artHtml(printed, name) {
    if (!printed?.image) {
        return '';
    }

    return `<img class="op-card__art" src="${escapeHtml(printed.image)}" alt="${escapeHtml(name)}">`;
}

/** La fiche de repli (§8.5) : coût imprimé, catégorie, initiale, nom, numéro. Elle reste sous l'image. */
function faceHtml(number, printed, t) {
    const name = printed?.name ?? number;
    const cost = Number.isInteger(printed?.cost) && printed.category !== 'leader'
        ? `<span class="op-cost">${printed.cost}</span>` : '';
    const category = CATEGORIES.includes(printed?.category) ? t.html(`category.${printed.category}`) : '';

    return '<div class="op-card__face"><div class="op-card__face-head">'
        + `${cost}<span class="op-card__face-cat">${category}</span></div>`
        + `<div class="op-card__face-art" aria-hidden="true">${escapeHtml(name.charAt(0).toUpperCase())}</div>`
        + `<div class="op-card__face-name">${escapeHtml(name)}<small>${escapeHtml(number)}</small></div></div>`;
}

/**
 * Ce qu'une carte en jeu porte par-dessus son image : la puissance SERVIE — `is-up` ou `is-down` quand elle diffère
 * de l'imprimée (ligne 8.4, E6/4.14) —, le nombre de DON!! données.
 */
function playMarksHtml(card, printed, t) {
    const shift = powerTrend(card.power, printed?.power);
    const power = card.power !== null
        ? `<span class="op-card__pow${shift ? ` ${shift}` : ''}">${card.power}</span>` : '';
    const don = card.don > 0 ? donBadgeHtml(card.don, bonusLive(card.power, printed), t) : '';

    return power + don;
}

/**
 * La languette des DON!! données : leur NOMBRE seul (ADR 0365). `live` pose la marque « bonus actif » de l'épreuve
 * (`is-live`, E6/4.6 écart 4), quand la puissance SERVIE dépasse la puissance imprimée — une comparaison de deux
 * nombres que le serveur et le catalogue donnent, aucun bonus compté.
 */
export function donBadgeHtml(n, live, t) {
    return `<span class="op-card__don${live ? ' is-live' : ''}">${t.html('card.don')} <b>×${n}</b></span>`;
}

/**
 * La tendance d'une valeur servie face à l'imprimée (8.4) : `is-up`, `is-down`, `''` quand elles sont égales ou que
 * l'une manque — deux nombres comparés, aucun bonus compté.
 */
export function powerTrend(served, printed) {
    if (!Number.isInteger(served) || !Number.isInteger(printed) || served === printed) {
        return '';
    }

    return served > printed ? 'is-up' : 'is-down';
}

/** La puissance servie dépasse-t-elle l'imprimée ? `false` quand l'une des deux manque. */
export function bonusLive(power, printed) {
    return Number.isInteger(power) && Number.isInteger(printed?.power) && power > printed.power;
}

/** Les chiffres d'une carte en main (§9.6) : posés seulement quand l'état sert le coût ou la puissance courants. */
function chipsHtml(card, printed) {
    if (card.cost === null && card.power === null) {
        return '';
    }
    const counter = Number.isInteger(printed?.counter) ? `+${printed.counter}` : '—';
    // Le coût courant qui diffère de l'imprimé (5.2.12, démo B15) : la pastille le dit.
    const shift = powerTrend(card.cost, printed?.cost);

    return `<span class="op-card__chips"><span class="op-cost${shift ? ` ${shift}` : ''}">${card.cost ?? '—'}</span>`
        + `<span>${card.power ?? '—'}</span><span class="is-ctr">${counter}</span></span>`;
}

/** Une zone et son étiquette, `tag` étant déjà du balisage (`t.html`). */
function zone(kind, tag, inner) {
    return `<div class="op-zone op-zone--${kind}" data-zone="${kind}">`
        + `<span class="op-zone__tag">${tag}</span>${inner}</div>`;
}

function count(n, t) {
    return `<span class="op-zone__n" title="${t.html('zone.count_title')}">${n ?? '—'}</span>`;
}

/**
 * Un emplacement : vide en pointillé, ou la carte — couchée, sa légende à plat dessous (§8.3). `turn`, le tour servi,
 * n'est passé que pour la zone de Personnage et celle de Lieu : une carte entrée pendant ce tour y porte la marque
 * « Played this turn » (E6/4.7).
 */
export function slotHtml(card, catalogue, t, turn = null) {
    if (!card) {
        return '<div class="op-slot is-empty"></div>';
    }
    const name = card.number ? catalogue[card.number]?.name ?? card.number : '';
    const up = powerTrend(card.power, catalogue[card.number]?.power) === 'is-up' ? ' class="is-up"' : '';
    const power = card.power !== null ? ` · <b${up}>${card.power}</b>` : '';
    const cap = card.rested && card.number ? `<span class="op-slot__cap">${escapeHtml(name)}${power}</span>` : '';

    const played = arrivedThisTurn(card, turn);

    return `<div class="op-slot">${cardHtml(card, catalogue, t, { inPlay: true, played })}${cap}</div>`;
}

export function leaderZoneHtml(seat, catalogue, t) {
    return zone('lead', t.html('zone.leader'), slotHtml(seat.leader, catalogue, t));
}

/**
 * La zone de Personnage : ses emplacements dans l'ordre de l'état, sauf pour une carte que l'écran a posée sur un
 * emplacement choisi (`placed`, identité → rang, E6/4.7 écart 5) — un choix d'AFFICHAGE, le moteur ne connaissant aucun
 * rang dans la zone : elle y reste tant que cet emplacement est libre, les autres remplissant les suivants dans l'ordre.
 */
export function charactersZoneHtml(seat, catalogue, t, turn = null, placed = {}) {
    const count = Math.max(CHARACTER_SLOTS, seat.characters.length);
    const order = Array.from({ length: count }, () => null);
    const loose = [];
    for (const card of seat.characters) {
        const at = card?.id ? placed[card.id] : undefined;
        if (Number.isInteger(at) && at >= 0 && at < count && order[at] === null) {
            order[at] = card;
        } else {
            loose.push(card);
        }
    }
    for (const card of loose) {
        order[order.indexOf(null)] = card;
    }
    const slots = order.map((card) => slotHtml(card, catalogue, t, turn));

    return zone('chars', t.html('zone.characters', { max: CHARACTER_SLOTS }), slots.join(''));
}

export function stageZoneHtml(seat, catalogue, t, turn = null) {
    return zone('stage', t.html('zone.stage'), slotHtml(seat.stage, catalogue, t, turn));
}

export function deckZoneHtml(seat, t) {
    const empty = seat.deck.count === 0 ? ' is-empty' : '';

    return zone('deck', t.html('zone.deck'), `<div class="op-pile${empty}"></div>${count(seat.deck.count, t)}`);
}

export function trashZoneHtml(seat, t) {
    const empty = seat.trash.count === 0 ? ' is-empty' : '';

    return zone('trash', t.html('zone.trash'),
        `<div class="op-pile op-pile--open${empty}"></div>${count(seat.trash.count, t)}`);
}

export function donDeckZoneHtml(seat, t) {
    const n = seat.don?.deck ?? null;
    const empty = n === 0 ? ' is-empty' : '';

    return zone('dond', t.html('zone.don_deck'), `<div class="op-pile op-pile--don${empty}"></div>${count(n, t)}`);
}

/**
 * E6/4.29 — l'ordre où dessiner les DON!! redressées servies (`served`, l'ordre de l'état), les engagées étant
 * `engaged`, la zone dessinée juste avant étant `shown` (`[{id, engaged}]`, dans l'ordre du DOM ; vide à la première
 * pose) :
 *   1. les mêmes identités qu'avant : l'ordre affiché est gardé (un geste qui incline ou redresse ne déplace rien) ;
 *   2. autant de DON!! et autant d'engagées qu'avant, d'autres identités (un paiement, un don animés) : les engagées
 *      servies sur les places marquées, les autres sur les places libres, chacune dans l'ordre servi ;
 *   3. sinon l'ordre servi.
 * Un choix d'affichage, les DON!! étant interchangeables : voir `board-engage.js`.
 */
export function shownOrder(served, engaged, shown) {
    const ids = served ?? [];
    const before = (shown ?? []).filter((one) => typeof one?.id === 'string');
    if (ids.some((id) => typeof id !== 'string') || before.length !== ids.length || ids.length === 0) {
        return ids;
    }
    const same = before.every((one) => ids.includes(one.id));
    if (same) {
        return before.map((one) => one.id);
    }
    const marked = ids.filter((id) => engaged.includes(id));
    if (before.filter((one) => one.engaged).length !== marked.length) {
        return ids;
    }
    const free = ids.filter((id) => !engaged.includes(id));

    return before.map((one) => (one.engaged ? marked.shift() : free.shift()));
}

/**
 * La zone de Coût (§9.4) : les redressées puis les épuisées, et le bilan des quatre états sur la ligne du titre. Chaque
 * DON!! porte son identité servie (`data-don`, E6/4.7) ; celles qu'un paiement en cours a engagées (`engaged`, le
 * tampon servi, ou les DON!! inclinées d'avance, E6/4.29) portent la marque de l'épreuve, le trait plein (`is-chosen`,
 * ligne 3.2), et `data-engaged` — ce que le serveur sert, qu'une sélection de don repeinte n'efface pas, son rang dans
 * `engaged` (l'ordre des gestes, E5/4.29) disant laquelle paie d'abord (ADR 0435). `shown` : les
 * redressées dessinées juste avant (`[{id, engaged}]`), dont l'ordre est gardé (`shownOrder`, `board-engage.js`).
 */
export function costZoneHtml(seat, t, engaged = [], shown = [], returning = []) {
    const don = seat.don;
    const tag = t.html('zone.cost');
    if (don === null) {
        return zone('cost', tag, '');
    }
    const mark = t.html('cost.don_card');
    const one = (id, rested) => {
        const on = !rested && id !== null && engaged.includes(id);
        // Engagée au renvoi (`DON!! −X`, E6/4.18), redressée ou épuisée : le même trait plein, et `data-returning`.
        const back = id !== null && returning.includes(id);
        const classes = ['op-don__card', rested ? 'is-rested' : '', on || back ? 'is-chosen' : ''].filter(Boolean)
            .join(' ');

        const rank = (on ? ` data-engaged="${engaged.indexOf(id)}"` : '') + (back ? ' data-returning' : '');

        return `<span class="${classes}"${id ? ` data-don="${escapeHtml(id)}"` : ''}${rank}>${mark}</span>`;
    };
    const ids = (list, n) => Array.from({ length: n }, (_, i) => list?.[i] ?? null);
    // L'ordre affiché des redressées, tenu par la page (E6/4.29, `shownOrder`) : la marque reste à sa place.
    const marked = [...engaged, ...returning];
    const cards = shownOrder(ids(seat.dons?.active, don.active), marked, shown).map((id) => one(id, false)).join('')
        + ids(seat.dons?.rested, don.rested).map((id) => one(id, true)).join('');
    const b = (n) => `<b>${n}</b>`;

    return zone('cost', tag, `<div class="op-don" style="--a:${don.active};--r:${don.rested}">${cards}</div>`
        + `<p class="op-don__sum m-0">${t.html('cost.sum', { active: b(don.active), rested: b(don.rested) })}`
        + `<span class="op-don__more"> · ${t.html('cost.more', { given: b(don.given), deck: b(don.deck) })}`
        + '</span></p>');
}

/**
 * La Vie (§9.3) : les cartes restantes de dos (face visible si l'état le dit), et les places parties en pointillé
 * jusqu'à la Vie imprimée du Leader. La vôtre se lit de haut en bas, celle de l'adversaire de bas en haut.
 */
export function lifeZoneHtml(seat, catalogue, mine, t) {
    const n = seat.life.count;
    const start = leaderLife(seat, catalogue);
    const cards = seat.life.cards.map((card) => `<li>${cardHtml(card, catalogue, t, { facedown: !card.faceUp })}</li>`);
    while (cards.length < (n ?? 0)) {
        cards.push(`<li>${cardHtml(null, catalogue, t)}</li>`);
    }
    const gone = Array.from({ length: Math.max(0, (start ?? 0) - cards.length) }, () => '<li class="is-gone"></li>');
    const items = mine ? [...cards, ...gone] : [...gone, ...cards];
    const of = start !== null ? `<small> / ${start}</small>` : '';
    const last = n === 1 ? ' is-last' : '';

    return `<div class="op-zone op-zone--life${last}" data-zone="life">`
        + `<span class="op-zone__tag">${t.html('zone.life')}</span><span class="op-life__n">${n ?? '—'}${of}</span>`
        + `<ul class="op-life" style="--n:${Math.max(items.length, 1)}"`
        + ` aria-label="${t.html('life.aria', { n: n ?? '—' })}">`
        + `${items.join('')}</ul></div>`;
}

export function leaderLife(seat, catalogue) {
    const life = seat.leader?.number ? catalogue[seat.leader.number]?.life : null;

    return Number.isInteger(life) ? life : null;
}

/**
 * Une demi-page : les huit zones d'un joueur, dans l'ordre de l'épreuve. `context.turn` est le tour servi (la marque
 * « Played this turn »), `context.engaged` les DON!! que le paiement en cours de CE siège a engagées, `context.placed`
 * les emplacements que l'écran a choisis pour ses Personnages (E6/4.7), `context.shown` ses DON!! redressées telles
 * que la zone les dessinait (E6/4.29).
 */
export function halfHtml(seat, catalogue, mine, t, context = {}) {
    const turn = context.turn ?? null;
    const zones = {
        deck: deckZoneHtml(seat, t),
        stage: stageZoneHtml(seat, catalogue, t, turn),
        cost: costZoneHtml(seat, t, context.engaged ?? [], context.shown ?? [], context.returning ?? []),
        dond: donDeckZoneHtml(seat, t),
        life: lifeZoneHtml(seat, catalogue, mine, t),
        trash: trashZoneHtml(seat, t),
        chars: charactersZoneHtml(seat, catalogue, t, turn, context.placed ?? {}),
        lead: leaderZoneHtml(seat, catalogue, t),
    };
    const order = mine
        ? ['life', 'lead', 'chars', 'trash', 'dond', 'cost', 'stage', 'deck']
        : ['deck', 'stage', 'cost', 'dond', 'life', 'trash', 'chars', 'lead'];

    return order.map((kind) => zones[kind]).join('');
}

/**
 * Une main : faces pour le joueur, dos pour l'adversaire — une carte sans numéro est de dos dans les deux. `marks` :
 * la classe que chaque carte porte, par identité (`handMarks()`, `board-character.js`, E6/4.7) — éteinte, levée.
 */
export function handHtml(seat, catalogue, mine, t, marks = {}) {
    const n = seat.hand.count ?? 0;
    const cards = [];
    for (let i = 0; i < n; i += 1) {
        const card = seat.hand.cards[i] ?? null;
        const mark = card?.id && mine ? marks[card.id] ?? null : null;
        cards.push(cardHtml(card, catalogue, t, { facedown: !mine, chips: true, style: `--i:${i}`, mark }));
    }

    return { n, html: cards.join('') };
}
