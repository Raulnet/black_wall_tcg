/*
 * The « Interactions » tab of the analysis drawer (cyberpunk E5/5.4, ADR 0595) — its gestures and its DOM.
 *
 * - **Read**: `GET /api/cyberpunk/decks/{id}/interactions` (E5/4.4) each time the tab is opened, and after each write
 *   of the deck while it is shown (`refresh()`). The graph follows the deck as it is now: it is never « outdated »
 *   like the analysis, there is no button. A `422 INTERACTIONS_REFUSED` is the server's words and rule.
 * - **Draw**: the fold of `interactionsfold.js`, the places of `interactionslayout.js`, the SVG of `interactionssvg.js`;
 *   under it the legend, the list without a drawing, then the demands kept outside the drawing, in clear.
 * - **Gestures** (those of the Riftbound graph view): a click on a card opens its preview (cyberpunk E5/5.7,
 *   `preview.js`; Ctrl+click or a middle click its page), a click on a rule its page; a click on a group unfolds or
 *   folds it; a right-click isolates the paths through a node; Escape or a click on the background goes back. While
 *   isolated, Escape is taken before the drawer's own (Bootstrap closes the offcanvas on it) — unless the preview is
 *   open: the first Escape closes the preview, the next one goes back.
 *
 * It renders and it sends: no edge, no count is decided here.
 */

import { clear } from '../deckbuilder/dom.js';
import { foldGraph } from './interactionsfold.js';
import { GEOMETRY, layout, neighbourhood } from './interactionslayout.js';
import { asideView, KEY_MARKS, listView } from './interactionslist.js';
import { drawGraph, swatch } from './interactionssvg.js';
import { markPreview, previewOpen } from './preview.js';

const now = () => (globalThis.performance ? globalThis.performance.now() : Date.now());

export const LEGEND = Object.freeze([
    { kind: 'card', label: 'Card of the deck' },
    { kind: 'key', label: 'Key: what a card demands' },
    { kind: 'rule', label: 'Rule that provides a key' },
    { kind: 'group', label: 'Group of cards — click to unfold' },
    { kind: 'key', rival: true, label: `Key ${KEY_MARKS.rival}` },
    { kind: 'key', unfed: true, label: `Key with ∅: ${KEY_MARKS.unfed}` },
    { edge: 'provides', label: 'provides →' },
    { edge: 'demands', label: '→ demanded by' },
]);

export const GESTURES = 'Click a card: its preview · click a rule: its page · click a group: unfold or fold · '
    + 'right-click a node: isolate its paths · Escape or a click on the background: back.';

function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) {
        node.className = className;
    }
    if (text !== undefined && text !== null) {
        node.textContent = text;
    }

    return node;
}

function legend() {
    const box = el('div', 'rb-cp-graph__legend small');
    box.dataset.interactionsLegend = '1';
    const list = el('ul', 'list-unstyled d-flex flex-wrap gap-3 mb-1');
    LEGEND.forEach((item) => {
        const entry = el('li', 'd-flex align-items-center gap-1');
        entry.append(swatch(item), el('span', null, item.label));
        list.append(entry);
    });
    box.append(list, el('p', 'text-body-secondary mb-2', GESTURES));

    return box;
}

function link(entry) {
    if (!entry.path) {
        return el('span', null, entry.name);
    }
    const anchor = el('a', null, entry.name);
    anchor.href = entry.path;
    if (entry.kind === 'card') {
        markPreview(anchor, entry.preview, entry.name);
    }
    if (entry.title) {
        anchor.title = entry.title;
    }

    return anchor;
}

function names(title, entries) {
    const line = el('div', 'small');
    line.append(el('span', 'text-body-secondary', `${title}: `));
    if (entries.length === 0) {
        line.append(el('span', 'text-body-secondary', 'none'));
    }
    entries.forEach((entry, index) => {
        if (index > 0) {
            line.append(document.createTextNode(', '));
        }
        line.append(link(entry));
        if (entry.copies !== undefined) {
            line.append(document.createTextNode(` ×${entry.copies}`));
        }
    });

    return line;
}

/** The graph without a drawing: one foldable entry per key. */
export function drawList(graph) {
    const box = el('details', 'rb-cp-graph__list mt-3');
    box.dataset.interactionsList = '1';
    const keys = listView(graph);
    box.append(el('summary', 'rb-hud-title', `As a list (${keys.length} keys)`));
    keys.forEach((key) => {
        const entry = el('details', 'rb-cp-graph__listkey');
        entry.dataset.key = key.id;
        if (key.rival) {
            entry.dataset.rival = '1';
        }
        const summary = el('summary', null, key.label);
        key.marks.forEach((mark) => summary.append(el('span', 'ms-2 small text-body-secondary', `· ${mark}`)));
        entry.append(summary, el('div', 'small text-body-secondary', key.counts),
            names('Provided by', key.providers), names('Demanded by', key.demanders));
        box.append(entry);
    });

    return box;
}

/** What the drawing leaves out, in clear: the demands a card feeds itself, and what the compiler does not read. */
export function drawAside(graph) {
    const view = asideView(graph);
    const box = el('div', 'mt-3');
    if (view.selfContained.length > 0) {
        const part = el('section', 'mb-2');
        part.dataset.interactionsSelfContained = '1';
        part.append(el('h4', 'rb-hud-title', `Fed by the card itself, outside the drawing (${view.selfContained.length})`));
        const list = el('ul', 'small mb-0 ps-3');
        view.selfContained.forEach((row) => list.append(el('li', null, `${row.name} — ${row.key}: « ${row.printed} »`)));
        part.append(list);
        box.append(part);
    }
    if (view.unread.length > 0) {
        const part = el('section', 'mb-2');
        part.dataset.interactionsUnread = '1';
        part.append(el('h4', 'rb-hud-title', `Not read by the compiled text (${view.unread.length})`),
            el('p', 'small text-body-secondary mb-1', 'These demands are missing from the graph: it is a floor.'));
        const list = el('ul', 'small mb-0 ps-3');
        view.unread.forEach((row) => {
            const item = el('li', null, `${row.name} — ${row.key}: « ${row.printed} » — ${row.reason}`);
            if (row.need) {
                item.title = row.need;
            }
            list.append(item);
        });
        part.append(list);
        box.append(part);
    }

    return box;
}

/** Installs the tab in its panel; returns what the drawer calls on each opening and after each write. */
export function mountInteractions(panel, { api }) {
    const screen = { graph: null, expanded: new Set(), isolated: null, model: null, reads: 0, token: 0 };
    const status = el('p', 'rb-diag rb-diag--warning mb-2');
    status.setAttribute('role', 'status');
    status.hidden = true;
    const stage = el('div', 'rb-cp-graph__stage');
    stage.dataset.interactionsGraph = '1';
    const below = el('div');
    panel.append(status, legend(), stage, below);

    function isolate(id) {
        const kept = id ? neighbourhood(screen.model, id) : null;
        screen.isolated = kept ? id : null;
        const root = stage.querySelector('svg');
        if (!root) {
            return;
        }
        root.classList.toggle('is-isolating', Boolean(kept));
        root.dataset.isolated = kept ? id : '';
        root.querySelectorAll('[data-node]').forEach((node) => {
            node.classList.toggle('is-dim', Boolean(kept) && !kept.nodes.has(node.dataset.node));
        });
        root.querySelectorAll('[data-edge]').forEach((edge) => {
            edge.classList.toggle('is-dim', Boolean(kept) && !kept.edges.has(edge.dataset.edge));
        });
    }

    function draw() {
        const started = now();
        screen.model = foldGraph(screen.graph, screen.expanded);
        clear(stage);
        stage.append(drawGraph(screen.model, layout(screen.model), GEOMETRY));
        screen.isolated = null;
        const elapsed = (now() - started).toFixed(1);
        panel.dataset.renderMs = elapsed;
        panel.dataset.nodes = String(screen.model.nodes.length);
    }

    function show(graph) {
        screen.graph = graph;
        status.hidden = true;
        draw();
        clear(below);
        below.append(drawList(graph), drawAside(graph));
        panel.dataset.state = 'ready';
    }

    function refuse(error) {
        clear(stage);
        clear(below);
        status.hidden = false;
        status.className = 'rb-diag rb-diag--error mb-2';
        const rule = error.details && error.details.rule ? ` (rule ${error.details.rule})` : '';
        status.textContent = `${error.message}${rule}`;
        panel.dataset.state = error.status === 422 ? 'refused' : 'error';
    }

    async function reload() {
        screen.token += 1;
        const token = screen.token;
        panel.dataset.state = 'loading';
        const started = now();
        try {
            const graph = await api.interactions();
            if (token !== screen.token) {
                return;
            }
            panel.dataset.fetchMs = (now() - started).toFixed(1);
            show(graph);
        } catch (error) {
            if (token === screen.token) {
                refuse(error);
            }
        }
        screen.reads += 1;
        panel.dataset.reads = String(screen.reads);
    }

    stage.addEventListener('click', (event) => {
        const group = event.target.closest('[data-kind="group"]');
        if (group) {
            const id = group.dataset.node;
            if (screen.expanded.has(id)) {
                screen.expanded.delete(id);
            } else {
                screen.expanded.add(id);
            }
            draw();
        } else if (event.target.closest('[data-graph-background]')) {
            isolate(null);
        }
    });
    stage.addEventListener('contextmenu', (event) => {
        const node = event.target.closest('[data-node]');
        if (node) {
            event.preventDefault();
            isolate(node.dataset.node);
        }
    });
    globalThis.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && screen.isolated && !panel.hidden && !previewOpen()) {
            event.preventDefault();
            event.stopPropagation();
            isolate(null);
        }
    }, true);

    return { reload };
}
