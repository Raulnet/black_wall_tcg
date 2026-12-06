/*
 * The interaction graph of a One Piece deck as the screen draws it (one-piece E8/5.2) — pure, no DOM.
 *
 * The payload is the one `GET /api/onepiece/decks/{id}/interactions` serves (E8/3.1, `OnePieceInteractionsView`): the
 * keys, each with its providers and demanders (`{node, by, sites}`, `node` a card number or, `by: rule`, a rule
 * number), the cards of the deck (the Leader first, each with its copies), the rules, the families. The server draws
 * no edge list: one edge per end of a key in a role is read here, provider → key → demander, never card → card.
 *
 * The FOLD is a rule of display, written for this plugin (ADR 0064): the providing cards of a key beyond
 * `FOLD_THRESHOLD` are one node « N cards » linked to the key, unfolded by a click. The Leader is never folded (it is
 * the card the drawer distinguishes), nor a rule (one node per number, never crowded). A card whose every edge is
 * folded disappears into its group(s); one that provides or demands elsewhere stays, with those other edges. Nothing is
 * decided nor counted here beyond the edges served: a group's number is the number of served edges it stands for.
 */

/**
 * The number of providing cards of a key above which they are drawn as one node — six, the reading Fable made for
 * Cyberpunk (ADR 0606), to be confirmed on this screen by Raulnet: a display constant, never a verdict.
 */
export const FOLD_THRESHOLD = 6;

export const keyNode = (id) => `key:${id}`;
export const cardNode = (number) => `card:${number}`;
export const ruleNode = (number) => `rule:${number}`;

const endOf = (edge) => (edge.by === 'rule' ? ruleNode(edge.node) : cardNode(edge.node));

/** The families the server marks as « against the opponent » (ADR 0615). */
export function opponentFamilies(payload) {
    return new Set((payload.families || []).filter((family) => family.opponent).map((family) => family.id));
}

/** Every served edge, in the served order: per key, its providers then its demanders. */
export function edgesOf(payload) {
    const opponent = opponentFamilies(payload);
    const edges = [];
    (payload.keys || []).forEach((key) => {
        const id = keyNode(key.id);
        const against = opponent.has(key.family);
        (key.providers || []).forEach((edge) => edges.push({ from: endOf(edge), to: id, role: 'provides',
            by: edge.by, sites: edge.sites || [], opponent: against }));
        (key.demanders || []).forEach((edge) => edges.push({ from: id, to: cardNode(edge.node), role: 'demands',
            by: edge.by, sites: edge.sites || [], opponent: against }));
    });

    return edges;
}

/** The groups a served graph has, in the served order of its keys — without looking at what is unfolded. */
export function groupsOf(payload, threshold = FOLD_THRESHOLD) {
    const leaders = new Set((payload.cards || []).filter((card) => card.leader).map((card) => card.number));
    const groups = [];
    (payload.keys || []).forEach((key) => {
        const members = (key.providers || [])
            .filter((edge) => edge.by !== 'rule' && !leaders.has(edge.node))
            .map((edge) => cardNode(edge.node));
        if (members.length > threshold) {
            groups.push({ id: `group:${key.id}`, key: keyNode(key.id), label: `${members.length} cards`,
                count: members.length, members });
        }
    });

    return groups;
}

/**
 * The graph as it is drawn: its nodes and edges once the groups not in `expanded` are folded. Every node carries its
 * `kind` (`card`, `key`, `rule`, `group`) and what the screen writes on it; every edge its `role`, its `id` and whether
 * it touches a key of the family against the opponent. An unfolded group stays as a node without edges, anchored on
 * its key: the handle that folds it again.
 */
export function foldGraph(payload, expanded = new Set(), threshold = FOLD_THRESHOLD) {
    const groups = groupsOf(payload, threshold).map((group) => ({ ...group, expanded: expanded.has(group.id) }));
    const folds = groups.filter((group) => !group.expanded)
        .map((group) => ({ id: group.id, key: group.key, members: new Set(group.members) }));
    const edges = [];
    const seen = new Set();
    edgesOf(payload).forEach((edge) => {
        const fold = edge.role === 'provides'
            ? folds.find((group) => group.key === edge.to && group.members.has(edge.from)) : undefined;
        const drawn = fold ? { ...edge, from: fold.id, folded: true, sites: [] } : { ...edge, folded: false };
        const id = `${drawn.from}>${drawn.to}>${drawn.role}`;
        if (!seen.has(id)) {
            seen.add(id);
            edges.push({ ...drawn, id });
        }
    });
    const linked = new Set(edges.flatMap((edge) => [edge.from, edge.to]));

    return { nodes: nodesOf(payload, groups, linked, edgesOf(payload)), edges, groups };
}

function nodesOf(payload, groups, linked, served) {
    const opponent = opponentFamilies(payload);
    const keys = (payload.keys || []).map((key) => ({ id: keyNode(key.id), kind: 'key', label: key.label,
        family: key.family, opponent: opponent.has(key.family), mark: key.mark || null,
        title: keyTitle(key, payload, served) }));
    const cards = (payload.cards || []).filter((card) => linked.has(cardNode(card.number))).map((card) => ({
        id: cardNode(card.number), kind: 'card', label: card.name || card.number, number: card.number,
        copies: card.copies, leader: Boolean(card.leader), path: card.path || null, preview: card.preview || null,
        title: cardTitle(card) }));
    const rules = (payload.rules || []).filter((rule) => linked.has(ruleNode(rule.number))).map((rule) => ({
        id: ruleNode(rule.number), kind: 'rule', label: `rule ${rule.number}`, number: rule.number,
        path: rule.path || null, title: `rule ${rule.number} — ${rule.label}` }));
    const groupNodes = groups.map((group) => ({ id: group.id, kind: 'group', label: group.label, anchor: group.key,
        expanded: group.expanded, title: `${group.label} — ${group.expanded ? 'click to fold' : 'click to unfold'}` }));

    return [...keys, ...cards, ...rules, ...groupNodes];
}

/** A card said whole in its title: name, number, copies, Leader. */
export function cardTitle(card) {
    const copies = card.leader ? 'Leader' : `×${card.copies}`;

    return `${card.name || card.number} (${card.number}) · ${copies}`;
}

/** A key said whole in its title: its served label, its family, its mark, and how many served edges reach it. */
export function keyTitle(key, payload, served = edgesOf(payload)) {
    const family = (payload.families || []).find((candidate) => candidate.id === key.family);
    const id = keyNode(key.id);
    const providers = served.filter((edge) => edge.to === id).length;
    const demanders = served.filter((edge) => edge.from === id).length;
    const parts = [key.label, family ? family.label : key.family, key.mark,
        `provided by ${providers} · demanded by ${demanders}`];

    return parts.filter(Boolean).join(' — ');
}
