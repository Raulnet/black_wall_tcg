/*
 * The screen words of the identifiers the analysis payloads serve (cyberpunk E5/5.6) — one table, pure.
 *
 * A payload names a reading (`cards_seen`), a model it leaves out (`not_modelled`), the form and the reason of a
 * reading of a Gig, a kind of change: identifiers of the plugin's KPI, not sentences. Each gets its English words here
 * and nowhere else; an identifier this table does not know is shown AS SERVED, never blank — a new form of the
 * compiler appears on screen the day it is served, in its raw name, until it is given words.
 */

export const LABELS = Object.freeze({
    // What a KPI reads, and what it leaves out.
    not_modelled: 'Not modelled',
    cards_seen: 'Among the cards seen',
    static_on_cards_seen: 'Printed on the cards seen',
    // The forms of a reading of a Gig or of Street Cred (`CyberpunkGigReader`).
    value_pair: 'A value-pair of Gigs',
    different_values: 'Gigs with different values',
    rolled_min_max: 'A min or max value rolled',
    min_max: 'A min or max value',
    parity: 'An even or odd value',
    threshold: 'A value against a threshold',
    value_threshold: 'A value against a threshold',
    die: 'A die size',
    all: 'Several requirements at once',
    versus_rival: 'Compared with the rival',
    difference_with_rival: 'A difference with the rival',
    referenced_gig: 'A Gig designated by reference',
    rival_gig: 'A rival Gig',
    value_as_amount: 'A Gig value used as an amount',
    value_versus_card: 'A Gig value compared with a card',
    other: 'Another comparison',
    // The reasons a reading has no probability (`CyberpunkGigReading`).
    depends_on_the_rival_gigs: 'Depends on the rival\'s Gigs',
    depends_on_a_card_characteristic: 'Depends on a characteristic of a card',
    reads_a_gig_designated_by_reference: 'Reads a Gig designated by reference',
    a_quantity_not_a_condition: 'A quantity, not a condition',
    // The kinds of change of a Gig (`CyberpunkGigChanges::GENRES`).
    increase: 'Increase a Gig',
    decrease: 'Decrease a Gig',
    adjust: 'Adjust a Gig up or down',
    set: 'Set a Gig to a value',
    swap: 'Swap Gigs',
    reroll: 'Reroll a Gig',
    // The kinds of change of a cost (`cost_changes.by_kind`).
    this_card: 'This card\'s own cost',
    another: 'Another card\'s cost',
    free: 'Played for free',
});

/** The words of a served identifier, or the identifier itself. */
export function wordFor(id) {
    const key = String(id ?? '');

    return Object.prototype.hasOwnProperty.call(LABELS, key) ? LABELS[key] : key;
}
