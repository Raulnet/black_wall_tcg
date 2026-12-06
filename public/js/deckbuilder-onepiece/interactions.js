/*
 * The « Interactions » tab of the One Piece builder's analysis drawer (one-piece E8/5.2, ADR 0608) — its loading,
 * its gestures and its states. Mounted by `MOUNTED_TABS` (`analysis.js`, E8/5.1).
 *
 * - **Read**: `GET /api/onepiece/decks/{id}/interactions` (E8/4.1) each time the tab is shown, and after each write
 *   of the deck while it is shown in the open drawer. The graph is computed on the current list (ADR 0617): it is
 *   never « outdated » like the analysis, there is no button. An older answer never overwrites a newer one.
 * - **States**: loading; not measured, with the server's reason; refused (`422 INTERACTIONS_REFUSED`), in the
 *   server's words; measured without a key; the graph.
 * - **Draw**: the fold of `interactionsfold.js`, the places of `interactionslayout.js`, the SVG of
 *   `interactionssvg.js`; under it the list without a drawing, then what is set aside (`interactionsdom.js`).
 * - **Gestures**: a click on a card opens its page (the One Piece builder has no card preview; the link carries the
 *   served preview fragment for a page that would load one); a click on a rule its page; a click (or Enter) on a group
 *   unfolds or folds it; a right-click isolates the paths through a node; Escape or a click on the background gives the
 *   whole graph back. While isolated, Escape is taken before the drawer's own (Bootstrap closes the offcanvas on it) —
 *   unless a card preview is open: that Escape is the preview's.
 *
 * It renders and it sends: no edge, no label, no count of the server is decided here.
 */

import { clear } from '../deckbuilder/dom.js';
import { asideNode, el, legendNode, listNode } from './interactionsdom.js';
import { foldGraph } from './interactionsfold.js';
import { GEOMETRY, layout, neighbourhood } from './interactionslayout.js';
import { asideView, graphState, legendView, listView } from './interactionslist.js';
import { drawGraph } from './interactionssvg.js';

const now = () => (globalThis.performance ? globalThis.performance.now() : Date.now());

/** Whether the platform's card preview is open: its Escape comes first. */
export function previewOpen() {
    const preview = globalThis.rbCardPreview;

    return Boolean(preview && typeof preview.isOpen === 'function' && preview.isOpen());
}

function isolateIn(stage, model, id) {
    const kept = id ? neighbourhood(model, id) : null;
    const root = stage.querySelector('svg');
    if (root) {
        root.classList.toggle('is-isolating', Boolean(kept));
        root.dataset.isolated = kept ? id : '';
        root.querySelectorAll('[data-node]').forEach((node) => {
            node.classList.toggle('is-dim', Boolean(kept) && !kept.nodes.has(node.dataset.node));
        });
        root.querySelectorAll('[data-edge]').forEach((edge) => {
            edge.classList.toggle('is-dim', Boolean(kept) && !kept.edges.has(edge.dataset.edge));
        });
    }

    return kept ? id : null;
}

function parts(panel) {
    const status = el('p', 'rb-diag mb-2');
    status.setAttribute('role', 'status');
    status.dataset.interactionsStatus = '1';
    const legend = el('div');
    const stage = el('div', 'rb-op-graph__stage');
    stage.dataset.interactionsGraph = '1';
    const below = el('div');
    panel.classList.add('rb-op-graph__panel');
    panel.append(status, legend, stage, below);

    return { status, legend, stage, below };
}

/** Installs the tab in its panel; returns what the drawer calls each time the tab is shown again. */
export function mountInteractions(panel, { api }) {
    const screen = { payload: null, expanded: new Set(), isolated: null, model: null, reads: 0, token: 0 };
    const { status, legend, stage, below } = parts(panel);

    function say(state, text, tone = null) {
        panel.dataset.state = state;
        status.hidden = !text;
        status.className = tone ? `rb-diag rb-diag--${tone} mb-2` : 'rb-diag mb-2';
        status.textContent = text || '';
    }

    function draw() {
        const started = now();
        screen.model = foldGraph(screen.payload, screen.expanded);
        clear(stage);
        stage.append(drawGraph(screen.model, layout(screen.model), GEOMETRY));
        screen.isolated = null;
        panel.dataset.renderMs = (now() - started).toFixed(1);
        panel.dataset.nodes = String(screen.model.nodes.length);
    }

    function show(payload) {
        screen.payload = payload;
        [legend, stage, below].forEach(clear);
        const state = graphState(payload);
        say(state.state, state.text, state.state === 'not-measured' ? 'warning' : null);
        if (state.state === 'not-measured') {
            return;
        }
        if (state.state === 'ready') {
            legend.append(legendNode(legendView(payload)));
            draw();
            below.append(listNode(listView(payload)));
        }
        below.append(asideNode(asideView(payload)));
    }

    function refuse(error) {
        [legend, stage, below].forEach(clear);
        screen.payload = null;
        screen.model = null;
        say(error.status === 422 ? 'refused' : 'error', error.message, 'error');
    }

    async function reload() {
        screen.token += 1;
        const token = screen.token;
        say('loading', 'Loading the interaction graph…');
        const started = now();
        try {
            const body = await api.interactions();
            if (token === screen.token) {
                panel.dataset.fetchMs = (now() - started).toFixed(1);
                show(body.data);
            }
        } catch (error) {
            if (token === screen.token) {
                refuse(error);
            }
        }
        screen.reads += 1;
        panel.dataset.reads = String(screen.reads);
    }

    function toggle(group) {
        const id = group.dataset.node;
        if (screen.expanded.has(id)) {
            screen.expanded.delete(id);
        } else {
            screen.expanded.add(id);
        }
        draw();
        stage.querySelector(`[data-node="${CSS.escape(id)}"]`)?.focus();
    }

    stage.addEventListener('click', (event) => {
        const group = event.target.closest('[data-kind="group"]');
        if (group) {
            toggle(group);
        } else if (!event.target.closest('[data-node]') && screen.model) {
            screen.isolated = isolateIn(stage, screen.model, null);
        }
    });
    stage.addEventListener('keydown', (event) => {
        const group = event.target.closest('[data-kind="group"]');
        if (group && (event.key === 'Enter' || event.key === ' ')) {
            event.preventDefault();
            toggle(group);
        }
    });
    stage.addEventListener('contextmenu', (event) => {
        const node = event.target.closest('[data-node]');
        if (node && screen.model) {
            event.preventDefault();
            screen.isolated = isolateIn(stage, screen.model, node.dataset.node);
        }
    });
    globalThis.addEventListener('keydown', (event) => {
        const drawer = panel.closest('.offcanvas');
        const shown = !panel.hidden && (!drawer || drawer.classList.contains('show'));
        if (event.key === 'Escape' && screen.isolated && shown && !previewOpen()) {
            event.preventDefault();
            event.stopPropagation();
            screen.isolated = isolateIn(stage, screen.model, null);
        }
    }, true);

    reload();

    return { reload };
}
