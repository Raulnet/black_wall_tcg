/*
 * The interaction graph drawn in SVG (cyberpunk E5/5.4) — written for this plugin, no library.
 *
 * The Riftbound graph view loads Cytoscape from a CDN on its own page; the builder loads no graph library, and adding
 * one would be a new network request on this page. Three columns of boxes and curves need none: the places come from
 * `interactionslayout.js`, the shapes and colours from `deck-build-cp.css` (theme tokens only). A node's kind is told
 * by its SHAPE and its colour — card a rectangle, key a pill, rule an octagon, group a doubled rectangle; a key
 * against the opponent (ADR 0601) has its own colour, an unfed key a dashed outline and a « ∅ » — never by colour
 * alone. Everything served is written by `textContent`. A card is a link to its page that opens its preview on a
 * plain click (cyberpunk E5/5.7, `preview.js`); a rule stays a link to its page.
 */

import { markPreview } from './preview.js';

const NS = 'http://www.w3.org/2000/svg';
const LABEL_LENGTH = { card: 30, key: 32, rule: 12, group: 24 };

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
    const max = LABEL_LENGTH[kind] || 30;
    const value = String(text ?? '');

    return value.length > max ? `${value.slice(0, max - 1)}…` : value;
}

function marker(id, className) {
    const node = svg('marker', { id, viewBox: '0 0 10 10', refX: 9, refY: 5, markerWidth: 7, markerHeight: 7,
        orient: 'auto-start-reverse' });
    node.append(svg('path', { d: 'M0,0 L10,5 L0,10 z' }, className));

    return node;
}

/** The outline of a node of this kind, centred on (0, 0). */
export function shape(kind, width, height) {
    const w = width / 2;
    const h = height / 2;
    if (kind === 'rule') {
        const c = 6;
        return svg('polygon', { points: [[-w + c, -h], [w - c, -h], [w, -h + c], [w, h - c], [w - c, h], [-w + c, h],
            [-w, h - c], [-w, -h + c]].map((point) => point.join(',')).join(' ') }, 'rb-cp-graph__shape');
    }
    const group = svg('g');
    group.append(svg('rect', { x: -w, y: -h, width, height, rx: kind === 'key' ? h : 3 }, 'rb-cp-graph__shape'));
    if (kind === 'group') {
        group.append(svg('rect', { x: -w + 3, y: -h + 3, width: width - 6, height: height - 6, rx: 2 },
            'rb-cp-graph__inner'));
    }

    return group;
}

function nodeClass(node) {
    const classes = ['rb-cp-graph__node', `rb-cp-graph__node--${node.kind}`];
    if (node.rival) {
        classes.push('rb-cp-graph__node--rival');
    }
    if (node.unfed) {
        classes.push('rb-cp-graph__node--unfed');
    }

    return classes.join(' ');
}

function drawNode(node, place, height) {
    const group = svg('g', { transform: `translate(${place.x},${place.y})` }, nodeClass(node));
    group.dataset.node = node.id;
    group.dataset.kind = node.kind;
    const title = svg('title');
    title.textContent = node.title || node.label;
    group.append(title, shape(node.kind, place.width, height));
    const text = svg('text', { 'text-anchor': 'middle', 'dominant-baseline': 'central' }, 'rb-cp-graph__text');
    const prefix = node.unfed ? '∅ ' : '';
    text.textContent = prefix + shortLabel(node.kind === 'group' && node.expanded ? `▾ ${node.label}` : node.label,
        node.kind);
    group.append(text);
    if (node.path && (node.kind === 'card' || node.kind === 'rule')) {
        const link = svg('a', { href: node.path, target: '_blank', rel: 'noopener' });
        link.append(group);
        link.dataset.nodeLink = node.id;
        if (node.kind === 'card') {
            markPreview(link, node.preview, node.label);
        }

        return link;
    }
    if (node.kind === 'group') {
        group.setAttribute('role', 'button');
        group.setAttribute('tabindex', '0');
        group.dataset.expanded = node.expanded ? '1' : '0';
    }

    return group;
}

function edgePath(from, to) {
    const forward = from.x < to.x;
    const x1 = from.x + (forward ? from.width / 2 : -from.width / 2);
    const x2 = to.x + (forward ? -to.width / 2 : to.width / 2);
    const bend = (x2 - x1) / 2;

    return `M${x1},${from.y} C${x1 + bend},${from.y} ${x2 - bend},${to.y} ${x2},${to.y}`;
}

/** The whole drawing: background, edges, then nodes, in the model's order. */
export function drawGraph(model, placed, geometry) {
    const root = svg('svg', { viewBox: `0 0 ${placed.width} ${placed.height}`, width: '100%',
        role: 'img', 'aria-label': 'Interaction graph of the deck' }, 'rb-cp-graph');
    const defs = svg('defs');
    defs.append(marker('cp-arrow-provides', 'rb-cp-graph__head--provides'),
        marker('cp-arrow-demands', 'rb-cp-graph__head--demands'),
        marker('cp-arrow-rival', 'rb-cp-graph__head--rival'));
    const background = svg('rect', { x: 0, y: 0, width: placed.width, height: placed.height }, 'rb-cp-graph__bg');
    background.dataset.graphBackground = '1';
    const edges = svg('g', {}, 'rb-cp-graph__edges');
    model.edges.forEach((edge) => {
        const from = placed.places.get(edge.from);
        const to = placed.places.get(edge.to);
        if (!from || !to) {
            return;
        }
        let kind = edge.role === 'demands' ? 'demands' : 'provides';
        if (edge.rival) {
            kind = 'rival';
        }
        const path = svg('path', { d: edgePath(from, to), 'marker-end': `url(#cp-arrow-${kind})` },
            `rb-cp-graph__edge rb-cp-graph__edge--${edge.role === 'demands' ? 'demands' : 'provides'}`
            + `${edge.rival ? ' rb-cp-graph__edge--rival' : ''}${edge.folded ? ' rb-cp-graph__edge--folded' : ''}`);
        path.dataset.edge = edge.id;
        path.dataset.role = edge.role;
        edges.append(path);
    });
    const nodes = svg('g', {}, 'rb-cp-graph__nodes');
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
    const root = svg('svg', { viewBox: '0 0 44 20', width: 44, height: 20, 'aria-hidden': 'true' }, 'rb-cp-graph');
    if (item.edge) {
        root.append(svg('path', { d: 'M2,10 L40,10', 'marker-end': `url(#cp-arrow-${item.edge})` },
            `rb-cp-graph__edge rb-cp-graph__edge--${item.edge === 'rival' ? 'provides rb-cp-graph__edge--rival' : item.edge}`));
        return root;
    }
    const group = svg('g', { transform: 'translate(22,10)' }, nodeClass(item));
    group.append(shape(item.kind, 40, 16));
    root.append(group);

    return root;
}
