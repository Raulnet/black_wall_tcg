/*
 * Where the folded interaction graph is drawn, and what a right-click isolates (cyberpunk E5/5.4) — pure, no DOM.
 *
 * THREE COLUMNS, computed the same way on every opening: the PROVIDERS on the left (rules, groups, then the cards that
 * provide a key drawn), the KEYS in the middle, in their served order, and the cards that ONLY demand on the right. A
 * card that both provides and demands sits on the left, its demand edge drawn back from its key. Inside a column, a
 * node follows the first key it is linked to, ties kept in the served order: a fan of lines crosses less, and nothing
 * moves between two openings of the same deck. No force, no randomness.
 *
 * The NEIGHBOURHOOD a right-click isolates is the one of the Riftbound graph view (`deck-graph.js#profondeur-du-focus`),
 * written again for this plugin (ADR 0064): the graph never links two cards directly, so the paths through a card,
 * a rule or a group are two steps — its keys, then everything linked to those keys; through a key, one step. It is
 * read on the edges drawn, never recomputed from the payload.
 */

export const GEOMETRY = Object.freeze({
    width: 960, row: 34, top: 20, nodeHeight: 24,
    columns: { left: 140, key: 480, right: 820 },
    widths: { card: 240, rule: 120, group: 200, key: 260 },
});

/** The nodes' places and the drawing's size. */
export function layout(model, geometry = GEOMETRY) {
    const keyIndex = new Map(model.nodes.filter((node) => node.kind === 'key').map((node, index) => [node.id, index]));
    const providers = new Set(model.edges.filter((edge) => edge.role !== 'demands').map((edge) => edge.from));
    const firstKey = new Map();
    model.edges.forEach((edge) => {
        const [other, key] = keyIndex.has(edge.to) ? [edge.from, edge.to] : [edge.to, edge.from];
        if (keyIndex.has(key)) {
            firstKey.set(other, Math.min(firstKey.get(other) ?? Infinity, keyIndex.get(key)));
        }
    });
    const rank = { rule: 0, group: 1, card: 2 };
    const columns = { left: [], key: [], right: [] };
    model.nodes.forEach((node, order) => {
        let column = 'right';
        if (node.kind === 'key') {
            column = 'key';
        } else if (node.kind !== 'card' || providers.has(node.id)) {
            column = 'left';
        }
        columns[column].push({ node, order });
    });
    const sortKey = (item) => [item.node.kind === 'key' ? 0 : rank[item.node.kind] ?? 3,
        firstKey.get(item.node.id) ?? Infinity, item.order];
    const compare = (a, b) => {
        const left = sortKey(a);
        const right = sortKey(b);
        for (let i = 0; i < left.length; i += 1) {
            if (left[i] !== right[i]) {
                return left[i] < right[i] ? -1 : 1;
            }
        }

        return 0;
    };
    columns.left.sort(compare);
    columns.right.sort(compare);
    const rows = Math.max(1, columns.left.length, columns.key.length, columns.right.length);
    const height = geometry.top * 2 + rows * geometry.row;
    const places = new Map();
    Object.entries(columns).forEach(([column, items]) => {
        const offset = geometry.top + ((rows - items.length) * geometry.row) / 2;
        items.forEach((item, index) => {
            places.set(item.node.id, {
                x: geometry.columns[column],
                y: offset + index * geometry.row + geometry.row / 2,
                width: geometry.widths[item.node.kind] || geometry.widths.card,
                column,
            });
        });
    });

    return { places, width: geometry.width, height, columns: Object.fromEntries(
        Object.entries(columns).map(([column, items]) => [column, items.map((item) => item.node.id)]),
    ) };
}

/** The nodes and edges a right-click on `id` keeps sharp: the paths that go through it. */
export function neighbourhood(model, id) {
    const node = model.nodes.find((candidate) => candidate.id === id);
    if (!node) {
        return null;
    }
    const touching = (ids) => model.edges.filter((edge) => ids.has(edge.from) || ids.has(edge.to));
    const keys = node.kind === 'key'
        ? new Set([id])
        : new Set(touching(new Set([id])).map((edge) => (edge.from === id ? edge.to : edge.from)));
    const edges = touching(keys);
    const nodes = new Set([id, ...keys, ...edges.flatMap((edge) => [edge.from, edge.to])]);

    return { nodes, edges: new Set(edges.map((edge) => edge.id)) };
}
