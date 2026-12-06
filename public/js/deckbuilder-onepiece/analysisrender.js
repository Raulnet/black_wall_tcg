/*
 * The DOM of the analysis drawer of the One Piece deck builder (one-piece E2/5.4), from the model of
 * `analysisview.js` — and nothing else: every text is written by `textContent`, every class is the theme's
 * (`.rb-diag`, `.rb-cadence`, `.rb-hud-title`, Bootstrap's table) or `deck-build-op.css`'s.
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
    view.families.forEach((family) => {
        container.append(el('h4', 'rb-hud-title mt-3', family.label));
        family.kpis.forEach((kpi) => container.append(kpiNode(kpi)));
    });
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
