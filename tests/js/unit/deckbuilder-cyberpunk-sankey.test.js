/*
 * `public/js/deckbuilder-cyberpunk/analysissankey.js` — the Sankey of a Cyberpunk deck's interactions (cyberpunk
 * E7/5.2, ADR 0646, ADR 0651 to 0656), without a node of DOM (`make js-test`).
 *
 * What is held is « it places and draws, it derives nothing »: what is handed to the library is a COPY of the served
 * nodes and links, none added nor removed; the classes and the first line of a node only recopy what is served (its
 * kind, its flag, its sign, its label); the height follows the busiest column. Then the four files of
 * `public/lib/d3-sankey/`, loaded as the page loads them (a global `d3`), place a served payload with the three
 * settings of the 2.2: every node in its served column — a key nothing provides in the middle, not in the first
 * column —, the served order kept in each column, every link of the same width. The drawing itself is held by the
 * e2e of the sheet and of the builder.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

import {
    COLUMNS,
    GEOMETRY,
    linkClass,
    nodeClass,
    nodeText,
    placeSankey,
    sankeyHeight,
    sankeyInput,
    servedBlock,
} from '../../../public/js/deckbuilder-cyberpunk/analysissankey.js';

const LIB = ['d3-array', 'd3-path', 'd3-shape', 'd3-sankey'];

/** The global `d3` the page gets, from the four served files in their order. */
function loadD3() {
    const context = vm.createContext({});
    context.globalThis = context;
    LIB.forEach((name) => {
        const source = readFileSync(new URL(`../../../public/lib/d3-sankey/${name}.min.js`, import.meta.url), 'utf8');
        vm.runInContext(source, context, { filename: `${name}.min.js` });
    });

    return context.d3;
}

/** A served payload of the 2.2's shape: a card on both sides, a rule, a printed link, an unfed and a rival key. */
function served() {
    const card = (id, column, name, copies) => ({ id: `${column ? 'demands' : 'provides'}:card:${id}`, kind: 'card',
        column, card: `card:${id}`, name, copies, label: `${name} ×${copies}`, legend: false, path: `/cards/${id}`,
        preview: `/cards/${id}/preview` });
    const key = (id, label, flag = null) => ({ id: `key:${id}`, kind: 'key', column: 1, key: id, label, flag,
        sign: flag === 'unfed' ? '∅' : null,
        word: { unfed: 'nothing in the deck provides it', rival: 'against the opponent' }[flag] || null });

    return {
        nodes: [
            card('a', 0, 'Alpha', 3),
            card('b', 0, 'Beta', 2),
            { id: 'rule:4.2', kind: 'rule', column: 0, rule: '4.2', label: 'rule 4.2', title: 'Gigs',
                path: '/rules/4.2' },
            key('gig', 'a Gig changes'),
            key('eddies', 'Eddies'),
            key('none', 'a unit is defeated', 'unfed'),
            key('rival', 'the rival spends', 'rival'),
            card('a', 2, 'Alpha', 3),
            card('c', 2, 'Gamma', 1),
        ],
        links: [
            { source: 'provides:card:a', target: 'key:gig', value: 1, kind: 'text' },
            { source: 'provides:card:b', target: 'key:eddies', value: 1, kind: 'printed' },
            { source: 'rule:4.2', target: 'key:gig', value: 1, kind: 'rule' },
            { source: 'key:gig', target: 'demands:card:c', value: 1, kind: 'text' },
            { source: 'key:eddies', target: 'demands:card:a', value: 1, kind: 'text' },
            { source: 'key:none', target: 'demands:card:c', value: 1, kind: 'text' },
            { source: 'key:rival', target: 'demands:card:a', value: 1, kind: 'text' },
        ],
        label: 'Sankey of the deck\'s interactions',
        see: 'The same links are written in the table and in the matrix.',
    };
}

test('what is handed to the library is a copy of the served nodes and links, none added nor removed', () => {
    const payload = served();
    const before = JSON.stringify(payload);
    const input = sankeyInput(payload);
    assert.deepEqual(input.nodes, payload.nodes);
    assert.deepEqual(input.links, payload.links);
    input.nodes.forEach((node, index) => assert.notEqual(node, payload.nodes[index]));
    input.links.forEach((link, index) => assert.notEqual(link, payload.links[index]));
    input.nodes[0].x0 = 12;
    assert.equal(JSON.stringify(payload), before, 'the served block stays as it came');
    assert.deepEqual(sankeyInput({}), { nodes: [], links: [] });
    assert.deepEqual(sankeyInput(null), { nodes: [], links: [] });
});

test('a node and a link only recopy what is served: kind, flag, sign, label', () => {
    const [alpha, , rule, gig, , none, rival] = served().nodes;
    assert.equal(nodeClass(alpha), 'rb-cp-sankey__node rb-cp-sankey__node--card');
    assert.equal(nodeClass(rule), 'rb-cp-sankey__node rb-cp-sankey__node--rule');
    assert.equal(nodeClass(gig), 'rb-cp-sankey__node rb-cp-sankey__node--key');
    assert.equal(nodeClass(none), 'rb-cp-sankey__node rb-cp-sankey__node--key rb-cp-sankey__node--unfed');
    assert.equal(nodeClass(rival), 'rb-cp-sankey__node rb-cp-sankey__node--key rb-cp-sankey__node--rival');
    assert.equal(nodeText(alpha), 'Alpha ×3');
    assert.equal(nodeText(rule), 'rule 4.2');
    assert.equal(nodeText(none), '∅ a unit is defeated');
    assert.equal(nodeText(rival), 'the rival spends', 'a key against the opponent has its word, no sign');
    assert.equal(linkClass({ kind: 'printed' }), 'rb-cp-sankey__link rb-cp-sankey__link--printed');
    assert.equal(linkClass({ kind: 'rule' }), 'rb-cp-sankey__link rb-cp-sankey__link--rule');
    assert.deepEqual(COLUMNS, ['the deck provides', 'keys', 'the deck demands']);
});

test('the height follows the busiest column', () => {
    const { nodes } = served();
    assert.equal(sankeyHeight(nodes), GEOMETRY.top + 4 * GEOMETRY.row + GEOMETRY.bottom);
    const left = Array.from({ length: 21 }, (_, i) => ({ column: 0, id: `n${i}` }));
    assert.equal(sankeyHeight(left), GEOMETRY.top + 21 * GEOMETRY.row + GEOMETRY.bottom);
    assert.equal(sankeyHeight([]), GEOMETRY.top + GEOMETRY.row + GEOMETRY.bottom);
});

test('the served block is the script written before the place, read as JSON', () => {
    const script = { matches: (selector) => selector === 'script[data-cp-sankey]', textContent: '{"nodes":[]}',
        previousElementSibling: null };
    const matrix = { matches: () => false, previousElementSibling: script };
    assert.deepEqual(servedBlock({ previousElementSibling: matrix }), { nodes: [] });
    assert.equal(servedBlock({ previousElementSibling: null }), null);
});

test('the local d3-sankey places every node in its served column, the served order kept, links of one width', () => {
    const d3 = loadD3();
    assert.equal(typeof d3.sankey, 'function', 'the four files set the global d3 with sankey');
    assert.equal(typeof d3.sankeyLinkHorizontal, 'function');
    const payload = served();
    const height = sankeyHeight(payload.nodes);
    const { nodes, links } = placeSankey(d3, sankeyInput(payload), height);
    const xs = [0, 1, 2].map((column) => new Set(nodes.filter((n) => n.column === column).map((n) => n.x0)));
    xs.forEach((set) => assert.equal(set.size, 1, 'a column has one x'));
    const [left, middle, right] = xs.map((set) => [...set][0]);
    assert.ok(left < middle && middle < right);
    assert.equal(left, GEOMETRY.left);
    assert.equal(right, GEOMETRY.width - GEOMETRY.right - GEOMETRY.nodeWidth);
    const none = nodes.find((n) => n.id === 'key:none');
    const rival = nodes.find((n) => n.id === 'key:rival');
    assert.equal(none.x0, middle, 'a key nothing provides stays in the middle');
    assert.equal(rival.x0, middle, 'a key against the opponent stays in the middle');
    assert.equal(none.targetLinks.length, 0);
    [0, 1, 2].forEach((column) => {
        const placed = nodes.filter((n) => n.column === column);
        const ys = placed.map((n) => n.y0);
        assert.deepEqual(ys, [...ys].sort((a, b) => a - b), `column ${column} keeps the served order`);
        assert.ok(placed.every((n) => n.y0 >= GEOMETRY.top && n.y1 <= height - GEOMETRY.bottom + 0.001));
    });
    assert.equal(new Set(links.map((link) => link.width)).size, 1, 'every link has the same width');
    assert.equal(links.length, payload.links.length);
});
