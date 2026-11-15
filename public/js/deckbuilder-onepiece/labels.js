/*
 * The English labels of the One Piece deck builder — the screen's own words, nothing the server judges.
 *
 * The API serves the plugin's reference locale (French) for a card's category and colours and for the sentence
 * that counts what the catalogue hides (one-piece E2/3.3). The interface is in English like every delivered
 * screen (design spec, header), so this module translates THOSE identifiers, by closed tables. A card's NAME and
 * TEXT stay as served: they are the card, not the interface.
 *
 * A value missing from a table is shown as the server sent it, never guessed: a seventh colour would read as its
 * identifier rather than as a wrong English word.
 */

/** `OnePieceCardCategory` values → English. */
export const CATEGORY_LABELS = Object.freeze({
    leader: 'Leader',
    personnage: 'Character',
    evenement: 'Event',
    lieu: 'Stage',
    don: 'DON!!',
});

/** `OnePieceColor` values → English, in the fixed order of the colour hexagon. */
export const COLOUR_LABELS = Object.freeze({
    rouge: 'Red',
    vert: 'Green',
    bleu: 'Blue',
    violet: 'Purple',
    noir: 'Black',
    jaune: 'Yellow',
});

/** Why a card is hidden (`hidden.reasons[].reason`) → English, with and without a Leader. */
const HIDDEN_REASONS = Object.freeze({
    leaderColours: "not in the Leader's colours",
    category: 'not deck cards',
    categoryWithoutLeader: 'not Leaders — choose a Leader first',
    categoryReplacingLeader: 'not Leaders',
});

export function categoryLabel(value) {
    return Object.hasOwn(CATEGORY_LABELS, value) ? CATEGORY_LABELS[value] : String(value);
}

export function colourLabel(value) {
    return Object.hasOwn(COLOUR_LABELS, value) ? COLOUR_LABELS[value] : String(value);
}

/** `2007` → `2 007`, the grouping the design writes (a narrow no-break space). */
export function formatCount(count) {
    return String(count).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
}

/**
 * « 2 007 cards hidden: not in the Leader's colours, or not deck cards » — composed from the counts the server
 * serves (`hidden.total`, `hidden.reasons[].count`), never from its French `label`. `null` when nothing is hidden.
 *
 * `hasLeader` only picks the wording of the `category` reason: without a Leader it hides every deck card, with
 * one it hides Leaders and DON!! (5.1.2.1) — the server already counted which. `replacing` is the catalogue of
 * « Change Leader » (E2/5.2.1): it hides every deck card too, but a Leader is already there.
 */
export function hiddenLabel(hidden, hasLeader, replacing = false) {
    if (!hidden || !hidden.total) {
        return null;
    }

    const reasons = (hidden.reasons || [])
        .filter((reason) => reason.count > 0)
        .map((reason) => reasonLabel(reason.reason, hasLeader, replacing));

    const noun = hidden.total === 1 ? 'card hidden' : 'cards hidden';

    return `${formatCount(hidden.total)} ${noun}: ${reasons.join(', or ')}`;
}

function reasonLabel(reason, hasLeader, replacing) {
    if (reason === 'category' && !hasLeader) {
        return replacing ? HIDDEN_REASONS.categoryReplacingLeader : HIDDEN_REASONS.categoryWithoutLeader;
    }

    return Object.hasOwn(HIDDEN_REASONS, reason) ? HIDDEN_REASONS[reason] : String(reason);
}
