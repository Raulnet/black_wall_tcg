/*
 * Where a link of a Cyberpunk deck sheet leads, and which nodes a card lights up (cyberpunk E6/5.2) — pure functions,
 * no DOM, tested by `tests/js/unit/deckbuilder-cyberpunk-sheet.test.js`.
 *
 * The server draws BOTH seats of the analysis, the second `hidden` (E6/3.2): a family is found in the seat shown by
 * its `data-cp-family`, never by an anchor computed here. « Interactions » is drawn once, after the seats; the
 * legality summary is in the column (`#an-legal`, E6/3.4); « Deck list » is the anchor the sheet's bar sets.
 */

const FIXED = Object.freeze({ list: '#deck-list', legal: '#an-legal', inter: '[data-cp-family="inter"]' });

/** A value written inside a double-quoted attribute selector. */
function quoted(value) {
    return `"${String(value).replace(/["\\]/g, '\\$&')}"`;
}

/**
 * The selector of the part a `data-goto` names: `list`, `legal`, `inter`, or a family drawn per seat, looked up in
 * the seat shown (`null` when the analysis publishes no seat).
 */
export function targetSelector(part, seat) {
    if (FIXED[part]) {
        return FIXED[part];
    }
    const family = `[data-cp-family=${quoted(part)}]`;

    return seat ? `[data-cp-seat=${quoted(seat)}] ${family}` : family;
}

/**
 * The nodes a card lights up (`is-cited`, the design's back-and-forth): its chips in the blocks of the analysis
 * (`data-card-id`, the card's source id) and its line in the deck list (`data-cp-card`, the same id).
 */
export function citedSelector(cardId) {
    const id = quoted(cardId);

    return `.rb-cp-cardchip[data-card-id=${id}], [data-cp-card=${id}]`;
}

/** The id of the card a hovered node names, or `null`: a chip of the analysis or a line of the deck list. */
export function citedId(dataset) {
    const id = dataset ? (dataset.cpCard ?? dataset.cardId) : null;

    return id ? String(id) : null;
}

/**
 * The link of the bar to mark: the last whose part has reached `offset` (its top at most `offset`, in pixels from the
 * top of the window), the first when none has; a part not drawn (`null`) is skipped.
 */
export function activeIndex(tops, offset) {
    let active = 0;
    tops.forEach((top, index) => {
        if (top !== null && top <= offset) {
            active = index;
        }
    });

    return active;
}
