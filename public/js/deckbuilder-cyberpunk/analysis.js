/*
 * The analysis drawer of the Cyberpunk TCG deck builder (cyberpunk E5/5.1) — its gestures and its tabs.
 *
 * - **Read**, each time the drawer opens: `GET …/analysis`, the stored analysis with the freshness the SERVER states.
 *   An outdated analysis stays shown under its banner (`deck`, `algorithm`); nothing is cleared. `data: null` is an
 *   empty drawer that invites to run it.
 * - **Run** (« Analyse »): `POST …/analysis` with the revision the builder holds (`root.dataset.revision`). A `409` reloads
 *   the deck, reads again and offers to run once more; a `422` shows the server's refusal as it is worded; a `401` says
 *   an account is needed, reading staying possible.
 * - **Seat**: one `select` for the whole drawer (ADR 0591); changing it redraws the tab shown, the others on opening.
 * - **Tabs**: built from `ANALYSIS_TABS` (`analysistabs.js`), each drawn only when it is opened — the answer weighs
 *   ~420 KB, and a tab is a few hundred cells. The time of each draw is left on the drawer (`data-render-ms`).
 *
 * It renders and it sends: no probability, rank or threshold is computed here.
 */

import { clear } from '../deckbuilder/dom.js';
import { drawSections } from './analysisrender.js';
import { tabSections, tabsOf } from './analysistabs.js';
import { SEAT_LABELS, failureView, freshnessView, verdictView } from './analysisview.js';

const now = () => (globalThis.performance ? globalThis.performance.now() : Date.now());

export function installAnalysis(root, { api, reloadState, rulesPattern }) {
    const drawer = root.querySelector('[data-analysis]');
    if (!drawer) {
        return;
    }
    const part = (name) => drawer.querySelector(`[data-analysis-${name}]`);
    const screen = { response: null, seat: 'first', tab: null, panels: new Map(), reads: 0 };
    const ctx = { rulesPattern };

    function diag(node, severity, text) {
        node.hidden = !text;
        node.className = `rb-diag rb-diag--${severity} mb-2`;
        node.querySelector('[data-diag-text]').textContent = text || '';
        node.querySelector('.rb-diag__id').textContent = { ok: '✓', error: '✕' }[severity] || '!';
    }

    function message(view) {
        const node = part('message');
        node.dataset.kind = view ? view.kind : '';
        diag(node, view ? view.severity : 'warning', view ? view.text : null);
        const rule = node.querySelector('[data-diag-rule]');
        rule.hidden = !(view && view.rule);
        if (view && view.rule) {
            rule.textContent = `rule ${view.rule}`;
            rule.href = rulesPattern.replace('__RULE__', encodeURIComponent(view.rule));
        }
    }

    function drawTab(id) {
        screen.tab = id;
        part('tabs').querySelectorAll('[data-tab]').forEach((button) => {
            const active = button.dataset.tab === id;
            button.classList.toggle('active', active);
            button.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        screen.panels.forEach((panel, key) => {
            panel.hidden = key !== id;
        });
        if (screen.panels.has(id) || !screen.response) {
            return;
        }
        const tab = tabsOf(screen.response).find((candidate) => candidate.id === id);
        const started = now();
        const panel = document.createElement('div');
        panel.dataset.panel = id;
        panel.setAttribute('role', 'tabpanel');
        drawSections(panel, tabSections(tab, screen.response, screen.seat, rulesPattern), ctx);
        part('panels').append(panel);
        screen.panels.set(id, panel);
        const elapsed = (now() - started).toFixed(1);
        panel.dataset.renderMs = elapsed;
        drawer.dataset.renderMs = elapsed;
    }

    function drawTabBar() {
        const bar = part('tabs');
        clear(bar);
        tabsOf(screen.response).forEach((tab) => {
            const item = document.createElement('li');
            item.className = 'nav-item';
            item.setAttribute('role', 'presentation');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'nav-link';
            button.dataset.tab = tab.id;
            button.setAttribute('role', 'tab');
            button.textContent = tab.label;
            button.addEventListener('click', () => drawTab(tab.id));
            item.append(button);
            bar.append(item);
        });
    }

    function resetPanels() {
        screen.panels.forEach((panel) => panel.remove());
        screen.panels.clear();
    }

    function show(response) {
        screen.response = response;
        resetPanels();
        const empty = !response;
        drawer.dataset.state = empty ? 'empty' : 'ready';
        part('empty').hidden = !empty;
        part('body').hidden = empty;
        if (empty) {
            diag(part('stale'), 'warning', null);
            return;
        }
        const freshness = freshnessView(response.analysis);
        diag(part('stale'), 'warning', freshness.stale ? freshness.text : null);
        part('stale').dataset.causes = freshness.causes.map((cause) => cause.cause).join(' ');
        drawer.dataset.stale = freshness.stale ? '1' : '0';
        part('freshness').textContent = `${freshness.stale ? 'Outdated' : freshness.text} · ${freshness.meta}`;
        const verdict = verdictView(response.kpis);
        diag(part('verdict'), verdict ? verdict.severity : 'warning', verdict ? verdict.text : null);
        part('verdict').dataset.state = verdict ? verdict.status : '';
        drawTabBar();
        drawTab(screen.tab && tabsOf(response).some((tab) => tab.id === screen.tab) ? screen.tab : tabsOf(response)[0].id);
    }

    async function read() {
        drawer.dataset.state = 'loading';
        const started = now();
        try {
            const response = await api.analysis();
            drawer.dataset.fetchMs = (now() - started).toFixed(1);
            show(response);
        } catch (error) {
            drawer.dataset.state = 'error';
            message(failureView(error));
        }
        screen.reads += 1;
        drawer.dataset.reads = String(screen.reads);
    }

    async function run() {
        const button = part('run');
        button.disabled = true;
        button.textContent = 'Analysing…';
        message(null);
        try {
            show(await api.runAnalysis(Number(root.dataset.revision)));
        } catch (error) {
            const view = failureView(error);
            if (view.kind === 'stale') {
                await reloadState();
                await read();
            }
            message(view);
        } finally {
            button.disabled = false;
            button.textContent = 'Analyse';
        }
    }

    function bindSeat() {
        const select = part('seat');
        select.value = screen.seat;
        select.querySelectorAll('option').forEach((option) => {
            option.textContent = SEAT_LABELS[option.value] || option.value;
        });
        select.addEventListener('change', () => {
            screen.seat = select.value;
            resetPanels();
            if (screen.tab) {
                drawTab(screen.tab);
            }
        });
    }

    bindSeat();
    part('run').addEventListener('click', run);
    part('empty-run').addEventListener('click', run);
    drawer.addEventListener('show.bs.offcanvas', () => {
        message(null);
        read();
    });
}
