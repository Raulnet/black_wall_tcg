/*
 * The FOLD of the interaction graph (cyberpunk E5/5.4) — a rule of DISPLAY, written once, pure, no DOM.
 *
 * The graph is the one `GET /api/cyberpunk/decks/{id}/interactions` serves (cyberpunk E5/4.4): key, card and rule
 * nodes, edges provider → key and key → demander, each key with its served counts. The server folds nothing
 * (`CyberpunkInteractionsView`); this module groups, for the eye, edges the server sent, with the counts it sent. It
 * decides no edge and counts nothing: a group's number is a served `providers.cards`.
 *
 * Two groups, both unfolded by a click (ADR 0598, ADR 0599):
 *
 * - **the cards that change a Gig** — every card that provides a `gig` key — are one node « changes a Gig (N) », linked
 *   to each Gig sub-key they feed. A card that changes a Gig feeds every sub-key the deck reads (ADR 0599): drawn one
 *   by one, N cards × 8 sub-keys is a fan of lines that says nothing more than this one node;
 * - **the providers of a key** beyond `FOLD_THRESHOLD` cards are one node « N cards » linked to the key. The rule
 *   providers of a key are never folded: a rule node is one per number, never crowded.
 *
 * A card whose every edge is folded disappears into its group(s); a card that also provides or demands elsewhere
 * stays, with those other edges. The order is the served one — keys, then cards, then rules, then the groups, Gig
 * first then by key — so a deck draws the same way on every opening.
 */

/**
 * The number of providing CARDS of a key above which they are drawn as one node. Six: a key fed by up to six cards
 * keeps each of them (the colour of a mono-colour deck, a tag of a small package); beyond, the fan of lines hides the
 * key it feeds. A display constant, measured on the eight reference lists (task 5.4 `## Mesures`), never a verdict.
 */
export const FOLD_THRESHOLD = 6;

export const GIG_GROUP = 'group:gig';

const isCard = (id) => typeof id === 'string' && id.startsWith('card:');

/** The groups a served graph has, in the order they are drawn — without looking at what is unfolded. */
export function groupsOf(graph, threshold = FOLD_THRESHOLD) {
    const keys = graph.keys || [];
    const edges = graph.edges || [];
    const groups = [];
    const gigKeys = keys.filter((key) => key.family === 'gig');
    const gigIds = new Set(gigKeys.map((key) => key.id));
    const gigMembers = membersOf(graph, edges.filter((edge) => edge.role === 'provides' && gigIds.has(edge.to)));
    if (gigMembers.length > 0) {
        // Every changer feeds every sub-key: the served count of any of them is the group's; the largest is taken so
        // that no served number is ever under-said.
        const count = Math.max(...gigKeys.map((key) => (key.providers ? key.providers.cards : 0)));
        groups.push({ id: GIG_GROUP, kind: 'gig', label: `changes a Gig (${count})`, count,
            keys: gigKeys.map((key) => key.id), members: gigMembers });
    }
    keys.filter((key) => key.family !== 'gig' && key.providers && key.providers.cards > threshold).forEach((key) => {
        const members = membersOf(graph, edges.filter((edge) => edge.role === 'provides' && edge.to === key.id));
        if (members.length > 0) {
            groups.push({ id: `group:providers:${key.key}`, kind: 'providers', label: `${key.providers.cards} cards`,
                count: key.providers.cards, keys: [key.id], members });
        }
    });

    return groups;
}

/** The provider cards of these edges, in the served order of the cards. */
function membersOf(graph, edges) {
    const from = new Set(edges.map((edge) => edge.from).filter(isCard));

    return (graph.cards || []).map((card) => card.id).filter((id) => from.has(id));
}

/**
 * The graph as it is drawn: its nodes and edges once the groups not in `expanded` are folded.
 *
 * Every node carries its `kind` (`card`, `key`, `rule`, `group`) and what the screen writes on it; every edge its
 * `role` and whether it touches a key of the family against the opponent (ADR 0601). An unfolded group stays as a
 * node without edges, the handle that folds it again.
 */
export function foldGraph(graph, expanded = new Set(), threshold = FOLD_THRESHOLD) {
    const groups = groupsOf(graph, threshold).map((group) => ({ ...group, expanded: expanded.has(group.id) }));
    const folding = new Map();
    groups.filter((group) => !group.expanded).forEach((group) => {
        const keys = new Set(group.keys);
        const members = new Set(group.members);
        folding.set(group.id, (edge) => edge.role === 'provides' && members.has(edge.from) && keys.has(edge.to));
    });
    const rival = new Set((graph.keys || []).filter((key) => key.rival).map((key) => key.id));
    const edges = [];
    const seen = new Set();
    (graph.edges || []).forEach((edge) => {
        const group = [...folding.entries()].find(([, folds]) => folds(edge));
        const drawn = group ? { from: group[0], to: edge.to, role: 'provides', folded: true } : { ...edge, folded: false };
        const id = `${drawn.from}>${drawn.to}>${drawn.role}`;
        if (seen.has(id)) {
            return;
        }
        seen.add(id);
        edges.push({ ...drawn, id, rival: rival.has(edge.from) || rival.has(edge.to) });
    });
    const linked = new Set(edges.flatMap((edge) => [edge.from, edge.to]));

    return { nodes: nodesOf(graph, groups, linked), edges, groups };
}

function nodesOf(graph, groups, linked) {
    const keys = (graph.keys || []).map((key) => ({ id: key.id, kind: 'key', label: key.label, family: key.family,
        rival: Boolean(key.rival), unfed: Boolean(key.unfed), title: keyTitle(key) }));
    const cards = (graph.cards || []).filter((card) => linked.has(card.id)).map((card) => ({ id: card.id, kind: 'card',
        label: card.name, path: card.path || null, preview: card.preview || null,
        title: `${card.name} ×${card.copies}${card.type ? ` · ${card.type}` : ''}`, copies: card.copies }));
    const rules = (graph.rules || []).map((rule) => ({ id: rule.id, kind: 'rule', label: rule.rule, path: rule.path,
        title: `rule ${rule.rule} — ${rule.label}` }));
    const groupNodes = groups.map((group) => ({ id: group.id, kind: 'group', label: group.label,
        expanded: group.expanded, title: `${group.label} — ${group.expanded ? 'click to fold' : 'click to unfold'}` }));

    return [...keys, ...cards, ...rules, ...groupNodes];
}

/** A key's served counts, said in its title. */
export function keyTitle(key) {
    const side = (counts) => (counts ? `${counts.cards} card(s), ${counts.copies} cop${counts.copies === 1 ? 'y' : 'ies'}` : '—');
    const marks = [key.rival ? 'against the opponent' : null, key.unfed ? 'nothing in the deck provides it' : null]
        .filter(Boolean);

    return `${key.label} — provided by ${side(key.providers)}; demanded by ${side(key.demanders)}`
        + `${marks.length ? ` · ${marks.join(' · ')}` : ''}`;
}
