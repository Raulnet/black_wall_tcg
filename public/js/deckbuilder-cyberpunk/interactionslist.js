/*
 * The interaction graph WITHOUT a drawing (cyberpunk E5/5.4) — the same served information as a list, for a small
 * screen or a reader that does not follow lines; and the two lists the server keeps outside the drawing. Pure, no DOM.
 *
 * One entry per key, in the served order: its label, its family, its marks (against the opponent, nothing in the deck
 * provides it), its served counts, and the providers and demanders its served edges name — every card, never folded.
 */

/** A served rival key and an unfed key, said in words — the same words as the legend. */
export const KEY_MARKS = Object.freeze({
    rival: 'against the opponent',
    unfed: 'nothing in the deck provides it',
});

const UNREAD_REASONS = Object.freeze({
    unresolved_reference: 'a reference the compiler does not resolve',
    opposing_side_unstated: 'the side of an attack or combat target is not stated',
    referenced_gig: 'a Gig designated by reference',
    outside_vocabulary: 'a key outside the vocabulary',
    unparsed: 'a text the compiler did not parse',
});

export function listView(graph) {
    const names = new Map();
    (graph.cards || []).forEach((card) => names.set(card.id, { kind: 'card', name: card.name, path: card.path || null,
        preview: card.preview || null, copies: card.copies }));
    (graph.rules || []).forEach((rule) => names.set(rule.id, { kind: 'rule', name: `rule ${rule.rule}`,
        path: rule.path || null, title: rule.label }));
    const entry = (id) => ({ id, ...(names.get(id) || { kind: 'unknown', name: id, path: null }) });

    return (graph.keys || []).map((key) => {
        const edges = (graph.edges || []);
        return {
            id: key.id,
            label: key.label,
            family: key.family,
            marks: [key.rival ? KEY_MARKS.rival : null, key.unfed ? KEY_MARKS.unfed : null].filter(Boolean),
            rival: Boolean(key.rival),
            unfed: Boolean(key.unfed),
            counts: `provided by ${countText(key.providers)} · demanded by ${countText(key.demanders)}`,
            providers: edges.filter((edge) => edge.role === 'provides' && edge.to === key.id).map((edge) => entry(edge.from)),
            demanders: edges.filter((edge) => edge.role === 'demands' && edge.from === key.id).map((edge) => entry(edge.to)),
        };
    });
}

function countText(counts) {
    if (!counts) {
        return '—';
    }

    return `${counts.cards} card${counts.cards === 1 ? '' : 's'} (${counts.copies} cop${counts.copies === 1 ? 'y' : 'ies'})`;
}

/** The demands kept outside the drawing, each with its card and what it prints. */
export function asideView(graph) {
    return {
        selfContained: (graph.self_contained || []).map((row) => ({ name: row.name || row.card, key: row.key,
            printed: row.printed })),
        unread: (graph.unread || []).map((row) => ({ name: row.name || row.card, key: row.key, printed: row.printed,
            reason: UNREAD_REASONS[row.reason] || row.reason, need: row.need || null })),
    };
}
