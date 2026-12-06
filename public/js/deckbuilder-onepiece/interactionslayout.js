/*
 * Where the folded interaction graph of a One Piece deck is drawn, and what a right-click isolates (one-piece E8/5.2)
 * — pure, no DOM.
 *
 * THREE COLUMNS, computed the same way on every opening: the PROVIDERS on the left (rules, groups, then the cards that
 * provide a key drawn), the KEYS in the middle in their served order, and the cards that ONLY demand on the right. A
 * card that both provides and demands sits on the left, its demand edge drawn back from its key. Inside a column a
 * node follows the first key it is linked to (an unfolded group follows its key), ties kept in the served order: a fan
 * of lines crosses less, and nothing moves between two openings of the same deck. No force, no randomness.
 *
 * The geometry fits the analysis drawer (720 px, `deck-build-op.css`) without a scroll at its natural size.
 *
 * The NEIGHBOURHOOD a right-click isolates: the graph never links two cards directly, so the paths through a card, a
 * rule or a group are two steps — its keys, then everything linked to those keys; through a key, one step. It is read
 * on the edges drawn, never recomputed from the payload.
 */

export const GEOMETRY = Object.freeze({
    width: 680, row: 30, top: 16, nodeHeight: 22,
    columns: { left: 104, key: 340, right: 576 },
    widths: { card: 196, rule: 104, group: 150, key: 228 },
});

const RANK = Object.freeze({ rule: 0, group: 1, card: 2 });

function firstKeys(model) {
    const keyIndex = new Map(model.nodes.filter((node) => node.kind === 'key').map((node, index) => [node.id, index]));
    const first = new Map();
    model.edges.forEach((edge) => {
        const [other, key] = keyIndex.has(edge.to) ? [edge.from, edge.to] : [edge.to, edge.from];
        if (keyIndex.has(key)) {
            first.set(other, Math.min(first.get(other) ?? Infinity, keyIndex.get(key)));
        }
    });
    model.nodes.filter((node) => node.anchor && keyIndex.has(node.anchor))
        .forEach((node) => first.set(node.id, Math.min(first.get(node.id) ?? Infinity, keyIndex.get(node.anchor))));

    return first;
}

function columnsOf(model) {
    const providers = new Set(model.edges.filter((edge) => edge.role === 'provides').map((edge) => edge.from));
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

    return columns;
}

function sorter(first) {
    const sortKey = (item) => [RANK[item.node.kind] ?? 3, first.get(item.node.id) ?? Infinity, item.order];

    return (a, b) => {
        const left = sortKey(a);
        const right = sortKey(b);
        for (let i = 0; i < left.length; i += 1) {
            if (left[i] !== right[i]) {
                return left[i] < right[i] ? -1 : 1;
            }
        }

        return 0;
    };
}

/** The nodes' places, the columns' order and the drawing's size. */
export function layout(model, geometry = GEOMETRY) {
    const columns = columnsOf(model);
    const compare = sorter(firstKeys(model));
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
    const order = Object.fromEntries(Object.entries(columns)
        .map(([column, items]) => [column, items.map((item) => item.node.id)]));

    return { places, width: geometry.width, height, columns: order };
}

/** The nodes and edges a right-click on `id` keeps sharp: the paths that go through it; `null` for an unknown id. */
export function neighbourhood(model, id) {
    const node = model.nodes.find((candidate) => candidate.id === id);
    if (!node) {
        return null;
    }
    const touching = (ids) => model.edges.filter((edge) => ids.has(edge.from) || ids.has(edge.to));
    const keys = node.kind === 'key'
        ? new Set([id])
        : new Set(touching(new Set([id])).map((edge) => (edge.from === id ? edge.to : edge.from)));
    if (node.anchor) {
        keys.add(node.anchor);
    }
    const edges = touching(keys);
    const nodes = new Set([id, ...keys, ...edges.flatMap((edge) => [edge.from, edge.to])]);

    return { nodes, edges: new Set(edges.map((edge) => edge.id)) };
}
