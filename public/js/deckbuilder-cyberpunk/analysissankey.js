/*
 * The Sankey of a Cyberpunk deck's interactions (cyberpunk E7/5.2, ADR 0646, ADR 0651 to 0656) — SHARED: the builder's
 * drawer (`analysis.js`) and the deck sheet (`sheet.js`) hand it to the window of the views (`analysisviews.js`) as
 * `mount.sankey`, called once per place on its first opening.
 *
 * The server sends the Sankey READY (ADR 0655): next to the empty place `[data-cp-view="sankey"]`, a sibling
 * `<script type="application/json" data-cp-sankey>` carries `{nodes, links, label, see}` (cyberpunk E7/2.2, E7/4.1).
 * This module DERIVES NOTHING: no node, link, label nor mark is computed here. It copies the served nodes and links
 * (the library mutates them), hands them to `d3-sankey` 0.12.3 — served locally, `public/lib/d3-sankey/`, a global
 * `d3` loaded before this module by the sheet and the builder only — with the three settings the 2.2 read in the
 * library's code: `nodeId(n => n.id)`, `nodeAlign(n => n.column)` (else a key nothing provides would fall in the first
 * column) and `nodeSort(null)` (else the relaxation reorders the served order). Then it draws what was placed.
 *
 * The SVG is built by `createElementNS`, every served text written by `textContent`: no HTML is inserted. Three
 * imposed columns with a written header; every link of the same width (ADR 0651); the served labels written directly
 * (« Name ×3 », « rule N », a key's label); never the colour alone (ADR 0652, ADR 0653) — a `printed` link is dashed
 * and named « printed » by the legend, a `rule` link dotted, a key nothing provides carries its served sign « ∅ » and
 * its word, a key against the opponent its word. Colours are classes of `deck-analysis-cp.css` (theme tokens only),
 * geometry SVG attributes. A card node is a link to its page that opens the preview (`data-card-preview`, as in the
 * matrix); a rule node a link to `/rules`. The SVG has `role="img"` and the served label; the served sentence under it
 * points to the table and the matrix (ADR 0656). The height follows the busiest column; the window scrolls.
 */

import { markPreview } from './preview.js';

const NS = 'http://www.w3.org/2000/svg';

/** The drawing's fixed geometry: a width the window scrolls to, and room on each side for the served labels. */
export const GEOMETRY = Object.freeze({
    width: 1200,
    left: 300,
    right: 300,
    top: 40,
    bottom: 12,
    row: 34,
    nodeWidth: 12,
    nodePadding: 14,
});

/** The headers of the three columns, in their order (0 provides, 1 keys, 2 demands). */
export const COLUMNS = Object.freeze(['the deck provides', 'keys', 'the deck demands']);

/** What the legend says of each kind of link: the line and the word, never the colour alone. */
export const LEGEND = Object.freeze([
    { kind: 'text', word: 'provided or demanded by the card\'s text' },
    { kind: 'printed', word: 'printed: provided by a printed characteristic (dashed)' },
    { kind: 'rule', word: 'rule: provided by a rule of the rulebook (dotted)' },
]);

/** The marks of a key, as the legend writes them. */
export const KEY_LEGEND = Object.freeze([
    { flag: 'unfed', word: '∅ nothing in the deck provides it' },
    { flag: 'rival', word: 'against the opponent' },
]);

/**
 * What is handed to `d3-sankey`: COPIES of the served nodes and links, in the served order, nothing added nor
 * removed — the library writes its places into them, and the served block must stay as it came.
 */
export function sankeyInput(served) {
    const nodes = Array.isArray(served && served.nodes) ? served.nodes : [];
    const links = Array.isArray(served && served.links) ? served.links : [];

    return { nodes: nodes.map((node) => ({ ...node })), links: links.map((link) => ({ ...link })) };
}

/** The height of the drawing: the busiest column's number of nodes, one row each, plus the header. */
export function sankeyHeight(nodes, geometry = GEOMETRY) {
    const counts = [0, 0, 0];
    nodes.forEach((node) => {
        if (counts[node.column] !== undefined) {
            counts[node.column] += 1;
        }
    });

    return geometry.top + Math.max(1, ...counts) * geometry.row + geometry.bottom;
}

/** The classes of a placed node: its kind, and the served flag of a key. */
export function nodeClass(node) {
    const classes = ['rb-cp-sankey__node', `rb-cp-sankey__node--${node.kind}`];
    if (node.kind === 'key' && node.flag) {
        classes.push(`rb-cp-sankey__node--${node.flag}`);
    }

    return classes.join(' ');
}

/** The classes of a link: its served kind (`text`, `printed`, `rule`). */
export function linkClass(link) {
    return `rb-cp-sankey__link rb-cp-sankey__link--${link.kind}`;
}

/** The text of a node's first line: a key's served sign before its served label, else the served label. */
export function nodeText(node) {
    return node.sign ? `${node.sign} ${node.label}` : String(node.label ?? '');
}

function svg(tag, attributes = {}, className = null) {
    const node = document.createElementNS(NS, tag);
    Object.entries(attributes).forEach(([name, value]) => node.setAttribute(name, String(value)));
    if (className) {
        node.setAttribute('class', className);
    }

    return node;
}

function text(content, attributes, className) {
    const node = svg('text', attributes, className);
    node.textContent = content;

    return node;
}

/** Places the copies with the three settings of the 2.2; returns the placed nodes and links. */
export function placeSankey(d3, input, height, geometry = GEOMETRY) {
    const layout = d3.sankey()
        .nodeId((node) => node.id)
        .nodeAlign((node) => node.column)
        .nodeSort(null)
        .nodeWidth(geometry.nodeWidth)
        .nodePadding(geometry.nodePadding)
        .extent([[geometry.left, geometry.top], [geometry.width - geometry.right, height - geometry.bottom]]);

    return layout(input);
}

function headers(geometry) {
    const group = svg('g', {}, 'rb-cp-sankey__heads');
    const middle = geometry.width / 2;
    const anchors = [
        [geometry.left + geometry.nodeWidth, 'end'],
        [middle, 'middle'],
        [geometry.width - geometry.right - geometry.nodeWidth, 'start'],
    ];
    COLUMNS.forEach((title, column) => {
        const [x, anchor] = anchors[column];
        group.append(text(title, { x, y: 18, 'text-anchor': anchor }, 'rb-cp-sankey__head'));
    });
    group.append(svg('line', { x1: 0, x2: geometry.width, y1: 28, y2: 28 }, 'rb-cp-sankey__rule'));

    return group;
}

function linkPath(d3, link) {
    const path = svg('path', { d: d3.sankeyLinkHorizontal()(link), 'stroke-width': Math.max(1, link.width) },
        linkClass(link));
    path.dataset.cpKind = link.kind;
    path.dataset.cpSource = link.source.id;
    path.dataset.cpTarget = link.target.id;

    return path;
}

/** A node's label: to the left of column 0, to the right of the others; a key's word on a second line. */
function label(node) {
    const left = node.column === 0;
    const x = left ? node.x0 - 6 : node.x1 + 6;
    const middle = (node.y0 + node.y1) / 2;
    const anchor = left ? 'end' : 'start';
    const first = text(nodeText(node), { x, y: node.word ? middle - 6 : middle, 'text-anchor': anchor },
        'rb-cp-sankey__label');
    if (!node.word) {
        return [first];
    }

    return [first, text(node.word, { x, y: middle + 7, 'text-anchor': anchor }, 'rb-cp-sankey__word')];
}

function nodeGroup(node) {
    const shape = svg('rect', { x: node.x0, y: node.y0, width: node.x1 - node.x0,
        height: Math.max(3, node.y1 - node.y0) }, 'rb-cp-sankey__bar');
    let holder;
    if (node.path) {
        holder = svg('a', { href: node.path });
        if (node.kind === 'card') {
            markPreview(holder, node.preview, node.name);
        }
    } else {
        holder = svg('g');
    }
    holder.setAttribute('class', nodeClass(node));
    holder.dataset.cpNode = node.id;
    holder.dataset.cpColumn = String(node.column);
    if (node.kind === 'rule' && node.title) {
        const title = svg('title');
        title.textContent = node.title;
        holder.append(title);
    }
    holder.append(shape, ...label(node));

    return holder;
}

function sample(kind) {
    const line = svg('svg', { width: 36, height: 12, viewBox: '0 0 36 12', 'aria-hidden': 'true' });
    line.append(svg('path', { d: 'M3,6 L33,6', 'stroke-width': 5 }, `rb-cp-sankey__link rb-cp-sankey__link--${kind}`));

    return line;
}

function legend() {
    const list = document.createElement('ul');
    list.className = 'rb-cp-sankey__legend';
    LEGEND.forEach(({ kind, word }) => {
        const item = document.createElement('li');
        item.dataset.cpLegend = kind;
        item.append(sample(kind), document.createTextNode(` ${word}`));
        list.append(item);
    });
    KEY_LEGEND.forEach(({ flag, word }) => {
        const item = document.createElement('li');
        item.dataset.cpLegend = flag;
        const mark = svg('svg', { width: 12, height: 12, viewBox: '0 0 12 12', 'aria-hidden': 'true' },
            `rb-cp-sankey__node--key rb-cp-sankey__node--${flag}`);
        mark.append(svg('rect', { x: 1, y: 1, width: 10, height: 10 }, 'rb-cp-sankey__bar'));
        item.append(mark, document.createTextNode(` key ${word}`));
        list.append(item);
    });

    return list;
}

/** The served block of a place: the sibling `script[data-cp-sankey]` written just before it (E7/4.1). */
export function servedBlock(place) {
    let node = place.previousElementSibling;
    while (node && !(node.matches && node.matches('script[data-cp-sankey]'))) {
        node = node.previousElementSibling;
    }

    return node ? JSON.parse(node.textContent) : null;
}

/** Draws the served Sankey in `place` (its title bar already there). */
export function mountSankey(place, { d3 = globalThis.d3, geometry = GEOMETRY } = {}) {
    const served = servedBlock(place);
    if (!served) {
        return null;
    }
    const input = sankeyInput(served);
    const height = sankeyHeight(input.nodes, geometry);
    const frame = document.createElement('div');
    frame.className = 'rb-cp-sankey';
    frame.dataset.cpSankey = '1';
    const drawing = svg('svg', { width: geometry.width, height, viewBox: `0 0 ${geometry.width} ${height}`,
        role: 'img', 'aria-label': served.label || '' }, 'rb-cp-sankey__svg');
    drawing.append(headers(geometry));
    if (input.nodes.length) {
        const placed = placeSankey(d3, input, height, geometry);
        const links = svg('g', {}, 'rb-cp-sankey__links');
        placed.links.forEach((link) => links.append(linkPath(d3, link)));
        const nodes = svg('g', {}, 'rb-cp-sankey__nodes');
        placed.nodes.forEach((node) => nodes.append(nodeGroup(node)));
        drawing.append(links, nodes);
    }
    const stage = document.createElement('div');
    stage.className = 'rb-cp-sankey__stage';
    stage.append(drawing);
    const see = document.createElement('p');
    see.className = 'rb-cp-block__note mb-0';
    see.dataset.cpSankeySee = '1';
    see.textContent = served.see || '';
    frame.append(stage, legend(), see);
    place.append(frame);

    return drawing;
}
