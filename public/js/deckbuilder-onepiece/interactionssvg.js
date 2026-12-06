/*
 * The interaction graph of a One Piece deck drawn in SVG (one-piece E8/5.2) — written for this plugin, no library
 * (a reading of Fable, to be confirmed on the screen by Raulnet; ADR 0605 decided it for Cyberpunk only).
 *
 * The places come from `interactionslayout.js`, the colours from `deck-build-op.css` (theme tokens only). A node's
 * kind is told by its SHAPE as well as its colour — card a rectangle, key a pill, rule an octagon, group a doubled
 * rectangle; the Leader a card with a double outline and « ◆ »; a key of the family against the opponent (ADR 0615)
 * its own colour and « ⚔ »; a key the opponent can also fill (ADR 0616) a dashed outline and « ⇄ » — never colour
 * alone. Everything served is written by `textContent`.
 *
 * A card is a link to its page (`path`), opened in a new tab so the builder stays where it is; it also carries the
 * preview fragment the server names (`data-card-preview`), which the platform's modal (`card-modal.js`) would
 * intercept on a page that loads it — the One Piece builder loads none today, so the page opens. A rule is a link to
 * its page.
 */

const NS = 'http://www.w3.org/2000/svg';
const LABEL_LENGTH = { card: 25, key: 32, rule: 14, group: 20 };

export function svg(tag, attributes = {}, className = null) {
    const node = document.createElementNS(NS, tag);
    Object.entries(attributes).forEach(([name, value]) => node.setAttribute(name, String(value)));
    if (className) {
        node.setAttribute('class', className);
    }

    return node;
}

/** A label cut to its box; the whole of it stays in the node's title. */
export function shortLabel(text, kind) {
    const max = LABEL_LENGTH[kind] || 25;
    const value = String(text ?? '');

    return value.length > max ? `${value.slice(0, max - 1)}…` : value;
}

/** What a node writes in its box: its prefix glyphs, its label cut, a card's copies. */
export function nodeText(node) {
    if (node.kind === 'card') {
        const suffix = node.leader ? '' : ` ×${node.copies}`;
        return `${node.leader ? '◆ ' : ''}${shortLabel(node.label, 'card')}${suffix}`;
    }
    if (node.kind === 'key') {
        const prefix = `${node.opponent ? '⚔ ' : ''}${node.mark ? '⇄ ' : ''}`;
        return prefix + shortLabel(node.label, 'key');
    }
    if (node.kind === 'group') {
        return shortLabel(node.expanded ? `▾ ${node.label}` : `▸ ${node.label}`, 'group');
    }

    return shortLabel(node.label, node.kind);
}

/** Marks a card link for the platform's preview modal; returns the link. */
export function markPreview(link, preview, name) {
    if (link && preview) {
        link.dataset.cardPreview = preview;
        if (name) {
            link.dataset.cardName = name;
        }
    }

    return link;
}

function marker(id, className) {
    const node = svg('marker', { id, viewBox: '0 0 10 10', refX: 9, refY: 5, markerWidth: 7, markerHeight: 7,
        orient: 'auto-start-reverse' });
    node.append(svg('path', { d: 'M0,0 L10,5 L0,10 z' }, className));

    return node;
}

/** The outline of a node of this kind, centred on (0, 0). */
export function shape(node, width, height) {
    const w = width / 2;
    const h = height / 2;
    if (node.kind === 'rule') {
        const c = 6;
        return svg('polygon', { points: [[-w + c, -h], [w - c, -h], [w, -h + c], [w, h - c], [w - c, h], [-w + c, h],
            [-w, h - c], [-w, -h + c]].map((point) => point.join(',')).join(' ') }, 'rb-op-graph__shape');
    }
    const group = svg('g');
    group.append(svg('rect', { x: -w, y: -h, width, height, rx: node.kind === 'key' ? h : 3 }, 'rb-op-graph__shape'));
    if (node.kind === 'group' || node.leader) {
        group.append(svg('rect', { x: -w + 3, y: -h + 3, width: width - 6, height: height - 6, rx: 2 },
            'rb-op-graph__inner'));
    }

    return group;
}

function nodeClass(node) {
    const classes = ['rb-op-graph__node', `rb-op-graph__node--${node.kind}`];
    [['leader', node.leader], ['opponent', node.opponent], ['mark', node.mark]].forEach(([name, on]) => {
        if (on) {
            classes.push(`rb-op-graph__node--${name}`);
        }
    });

    return classes.join(' ');
}

function linked(node, group) {
    const link = svg('a', { href: node.path, target: '_blank', rel: 'noopener' });
    link.append(group);
    link.dataset.nodeLink = node.id;
    if (node.kind === 'card') {
        markPreview(link, node.preview, node.label);
    }

    return link;
}

function drawNode(node, place, height) {
    const group = svg('g', { transform: `translate(${place.x},${place.y})` }, nodeClass(node));
    group.dataset.node = node.id;
    group.dataset.kind = node.kind;
    const title = svg('title');
    title.textContent = node.title || node.label;
    group.append(title, shape(node, place.width, height));
    const text = svg('text', { 'text-anchor': 'middle', 'dominant-baseline': 'central' }, 'rb-op-graph__text');
    text.textContent = nodeText(node);
    group.append(text);
    if (node.path && (node.kind === 'card' || node.kind === 'rule')) {
        return linked(node, group);
    }
    if (node.kind === 'group') {
        group.setAttribute('role', 'button');
        group.setAttribute('tabindex', '0');
        group.setAttribute('aria-expanded', node.expanded ? 'true' : 'false');
        group.dataset.expanded = node.expanded ? '1' : '0';
    }

    return group;
}

/** A cubic curve from one box's side to the other's, whichever way it runs. */
export function edgePath(from, to) {
    const forward = from.x < to.x;
    const x1 = from.x + (forward ? from.width / 2 : -from.width / 2);
    const x2 = to.x + (forward ? -to.width / 2 : to.width / 2);
    const bend = (x2 - x1) / 2;

    return `M${x1},${from.y} C${x1 + bend},${from.y} ${x2 - bend},${to.y} ${x2},${to.y}`;
}

function drawEdge(edge, from, to) {
    const role = edge.role === 'demands' ? 'demands' : 'provides';
    const head = edge.opponent ? 'opponent' : role;
    const classes = [`rb-op-graph__edge`, `rb-op-graph__edge--${role}`, edge.opponent ? 'rb-op-graph__edge--opponent'
        : null, edge.folded ? 'rb-op-graph__edge--folded' : null].filter(Boolean).join(' ');
    const path = svg('path', { d: edgePath(from, to), 'marker-end': `url(#op-arrow-${head})` }, classes);
    path.dataset.edge = edge.id;
    path.dataset.role = edge.role;
    const printed = (edge.sites || []).map((site) => site.printed).filter(Boolean);
    if (printed.length > 0) {
        const title = svg('title');
        title.textContent = printed.map((text) => `« ${text} »`).join(' · ');
        path.append(title);
    }

    return path;
}

/** The whole drawing: background, edges, then nodes, in the model's order. */
export function drawGraph(model, placed, geometry) {
    const root = svg('svg', { viewBox: `0 0 ${placed.width} ${placed.height}`, width: placed.width,
        height: placed.height, role: 'img', 'aria-label': 'Interaction graph of the deck' }, 'rb-op-graph');
    const defs = svg('defs');
    defs.append(marker('op-arrow-provides', 'rb-op-graph__head--provides'),
        marker('op-arrow-demands', 'rb-op-graph__head--demands'),
        marker('op-arrow-opponent', 'rb-op-graph__head--opponent'));
    const background = svg('rect', { x: 0, y: 0, width: placed.width, height: placed.height }, 'rb-op-graph__bg');
    background.dataset.graphBackground = '1';
    const edges = svg('g', {}, 'rb-op-graph__edges');
    model.edges.forEach((edge) => {
        const from = placed.places.get(edge.from);
        const to = placed.places.get(edge.to);
        if (from && to) {
            edges.append(drawEdge(edge, from, to));
        }
    });
    const nodes = svg('g', {}, 'rb-op-graph__nodes');
    model.nodes.forEach((node) => {
        const place = placed.places.get(node.id);
        if (place) {
            nodes.append(drawNode(node, place, geometry.nodeHeight));
        }
    });
    root.append(defs, background, edges, nodes);

    return root;
}

/** The legend's swatch of one kind of node or edge. */
export function swatch(item) {
    const root = svg('svg', { viewBox: '0 0 44 20', width: 44, height: 20, 'aria-hidden': 'true' }, 'rb-op-graph');
    if (item.edge) {
        root.append(svg('path', { d: 'M2,10 L40,10', 'marker-end': `url(#op-arrow-${item.edge})` },
            `rb-op-graph__edge rb-op-graph__edge--${item.edge}`));
        return root;
    }
    const group = svg('g', { transform: 'translate(22,10)' }, nodeClass(item));
    group.append(shape(item, 40, 16));
    root.append(group);

    return root;
}
