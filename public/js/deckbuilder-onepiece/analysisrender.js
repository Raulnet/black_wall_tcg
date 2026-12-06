/*
 * The DOM of the analysis drawer of the One Piece deck builder (one-piece E2/5.4), from the model of
 * `analysisview.js` — and nothing else: every text is written by `textContent`, every class is the theme's
 * (`.rb-diag`, `.rb-cadence`, `.rb-hud-title`, Bootstrap's table) or `deck-build-op.css`'s.
 *
 * The drawer has three parts (one-piece E8/5.1): the STATE (`[data-analysis]`: freshness, « Run the analysis », the
 * refusal or « not analysed yet », the baseline), shown whatever the tab; the TAB BAR (`[data-analysis-tabs]`), one
 * tab per family the server serves, then the mounted tabs; the PANELS (`[data-analysis-panels]`). A family panel is
 * rewritten on each read; a mounted panel belongs to its module and is only moved in and out of sight. The hooks are
 * `data-analysis-tab` / `data-analysis-panel`, never `data-tab` / `data-panel`, which `layout.js` reads on the whole
 * builder for its Catalogue / Deck tabs.
 *
 * A KPI is a `<details>`: closed, it costs one line; its table is written the first time it opens, since one KPI
 * (`seen_by_turn`) situates more than a thousand fields. The listener belongs to the node it is created with, so a
 * re-render, which recreates the nodes, never stacks one.
 */

import { clear } from '../deckbuilder/dom.js';
import { el } from './render.js';

export function renderAnalysisHandle(button, view) {
    button.textContent = view.handle;
    button.dataset.analysisStatus = view.status;
    button.classList.toggle('is-stale', Boolean(view.freshness && view.freshness.stale));
}

export function renderAnalysis(container, view, { running = false } = {}) {
    clear(container);
    container.dataset.analysisStatus = view.status;
    container.append(header(view, running));

    if (view.status === 'refused') {
        container.append(diag('error', '×', `The analysis refuses this deck: ${view.refusal.message}`,
            'data-analysis-refusal'));

        return;
    }
    if (view.status === 'never') {
        container.append(diag('warning', '!', 'This deck has not been analysed yet.', 'data-analysis-never'));

        return;
    }
    if (view.baseline) {
        const baseline = el('p', 'small text-body-secondary', view.baseline.text);
        baseline.dataset.analysisBaseline = '';
        if (view.baseline.provenance) {
            baseline.title = view.baseline.provenance;
        }
        container.append(baseline);
    }
}

/**
 * The tab bar and the panels for `tabs` (`tabsView()`), `shown` in sight. `mountedPanels` maps a mounted tab's id to
 * the panel its module owns; a mounted tab without one yet has its button and no panel.
 */
export function renderTabs(bar, panels, tabs, shown, mountedPanels = new Map()) {
    clear(bar);
    bar.hidden = tabs.length === 0;
    panels.querySelectorAll('[data-analysis-family]').forEach((panel) => panel.remove());
    tabs.forEach((tab, index) => {
        bar.append(tabNode(tab, index));
        const panel = tab.mounted ? mountedPanels.get(tab.id) : familyPanel(tab.family);
        if (!panel) {
            return;
        }
        panel.id = `op-analysis-panel-${index}`;
        panel.dataset.analysisPanel = tab.id;
        panel.setAttribute('role', 'tabpanel');
        panel.setAttribute('aria-labelledby', `op-analysis-tab-${index}`);
        if (!panel.isConnected) {
            panels.append(panel);
        }
    });
    selectTab(bar, panels, shown);
}

/** Puts `id` in sight and every other panel out of it; nothing is redrawn, an opened KPI stays open. */
export function selectTab(bar, panels, id) {
    bar.querySelectorAll('[data-analysis-tab]').forEach((button) => {
        const active = button.dataset.analysisTab === id;
        button.classList.toggle('active', active);
        button.setAttribute('aria-selected', active ? 'true' : 'false');
        button.tabIndex = active ? 0 : -1;
    });
    panels.querySelectorAll('[data-analysis-panel]').forEach((panel) => {
        panel.hidden = panel.dataset.analysisPanel !== id;
    });
}

function tabNode(tab, index) {
    const item = el('li', 'nav-item');
    item.setAttribute('role', 'presentation');
    const button = el('button', 'nav-link', tab.label);
    button.type = 'button';
    button.id = `op-analysis-tab-${index}`;
    button.dataset.analysisTab = tab.id;
    button.setAttribute('role', 'tab');
    button.setAttribute('aria-controls', `op-analysis-panel-${index}`);
    item.append(button);

    return item;
}

function familyPanel(family) {
    const panel = el('div', 'rb-op-analysis__panel');
    panel.dataset.analysisFamily = family.label;
    family.kpis.forEach((kpi) => panel.append(kpiNode(kpi)));

    return panel;
}

function header(view, running) {
    const box = el('div', 'rb-cadence d-flex flex-wrap align-items-center gap-2');
    if (view.freshness) {
        const state = el('span', view.freshness.stale ? 'rb-op-analysis__stale' : '', view.freshness.text);
        state.dataset.analysisFreshness = view.freshness.stale ? 'stale' : 'fresh';
        box.append(state, el('span', 'rb-unit', view.freshness.detail));
    }
    const run = el('button', 'btn btn-secondary btn-sm ms-auto', running ? 'Running…' : 'Run the analysis');
    run.type = 'button';
    run.dataset.analysisRun = '';
    run.disabled = running;
    box.append(run);

    return box;
}

function diag(kind, mark, text, hook) {
    const node = el('p', `rb-diag rb-diag--${kind}`);
    node.setAttribute(hook, '');
    const id = el('span', 'rb-diag__id', mark);
    id.setAttribute('aria-hidden', 'true');
    node.append(id, el('span', 'rb-diag__msg', text));

    return node;
}

function kpiNode(kpi) {
    const details = el('details', 'rb-op-analysis__kpi');
    details.dataset.kpi = kpi.id;
    const summary = el('summary');
    summary.append(el('span', 'rb-num', kpi.id), document.createTextNode(' '),
        el('span', 'small text-body-secondary', kpi.count));
    details.append(summary);
    kpi.notes.forEach((note) => details.append(el('p', 'small text-body-secondary mb-1', note)));
    details.addEventListener('toggle', () => {
        if (details.open && !details.querySelector('table')) {
            details.append(table(kpi.rows));
        }
    });

    return details;
}

function table(rows) {
    const wrap = el('table', 'table table-sm rb-op-analysis__table');
    const head = el('thead');
    const tr = el('tr');
    ['Field', 'Value', 'Rank', 'min · median · max'].forEach((title) => {
        const th = el('th', '', title);
        th.scope = 'col';
        tr.append(th);
    });
    head.append(tr);
    const body = el('tbody');
    rows.forEach((row) => {
        const line = el('tr', row.outside ? 'rb-op-analysis__row is-outside' : 'rb-op-analysis__row');
        line.append(el('td', 'rb-num', row.path), el('td', 'rb-num', row.value), el('td', 'rb-num', row.rank),
            el('td', 'rb-num text-body-secondary', row.range));
        if (row.outside) {
            line.title = 'Outside everything the corpus produced';
        }
        body.append(line);
    });
    wrap.append(head, body);

    return wrap;
}
