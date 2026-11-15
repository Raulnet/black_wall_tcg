/*
 * « Import a list » (one-piece E2/5.3, design spec §7, getdesign §13.5) — the zone rendered by the template
 * (`#op-import`), wired here.
 *
 * **Nothing is written before « Apply »**, and « Apply » is not a guess: « Review » sends the text to
 * `POST …/import/review`, which writes nothing and answers with the review; « Apply » opens only when that review
 * said `ok` for the text still in the field (`canApply`), and sends `POST …/import`, which REPLACES the composition
 * and answers with the complete state — returned to the write queue of `index.js`, from which the whole screen
 * re-renders. A `422
 * LIST_NOT_APPLICABLE` carries the review in `data`: it is shown again, and nothing was written.
 *
 * What is drawn comes from `importview.js`; text from the server is written by `textContent`, never as HTML.
 */

import { clear } from '../deckbuilder/dom.js';
import { canApply, gutterText, reviewView } from './importview.js';
import { el } from './render.js';

export function installImporter(root, { api, write }) {
    const zone = document.getElementById('op-import');
    if (!zone) {
        return;
    }
    const field = zone.querySelector('[data-import-text]');
    const gutter = zone.querySelector('[data-import-gutter]');
    const reviewButton = zone.querySelector('[data-import-review]');
    const applyButton = zone.querySelector('[data-import-apply]');
    const hint = zone.querySelector('[data-import-hint]');
    const report = zone.querySelector('[data-import-report]');
    const screen = { reviewed: null, busy: false };

    function refreshControls() {
        const open = canApply(screen.reviewed, field.value, { busy: screen.busy });
        applyButton.disabled = !open;
        reviewButton.disabled = screen.busy;
        if (open) {
            hint.textContent = 'The review says the list applies.';
        } else if (screen.reviewed && screen.reviewed.text !== field.value) {
            hint.textContent = 'The list changed since its review: review it again.';
        } else if (screen.reviewed) {
            hint.textContent = 'The list does not apply: fix what blocks it, then review it again.';
        } else {
            hint.textContent = 'Review the list to apply it.';
        }
    }

    function syncGutter() {
        gutter.textContent = gutterText(field.value);
        gutter.scrollTop = field.scrollTop;
    }

    function showReview(text, review) {
        screen.reviewed = { text, review };
        renderReport(report, reviewView(review));
        refreshControls();
    }

    function showFailure(message) {
        clear(report);
        const line = el('p', 'rb-diag rb-diag--error');
        line.append(el('span', 'rb-diag__id', '✕'), el('span', 'rb-diag__msg', message));
        report.append(line);
    }

    async function review() {
        const text = field.value;
        screen.busy = true;
        refreshControls();
        try {
            const body = await api.reviewList(text);
            showReview(text, body.data);
        } catch (error) {
            screen.reviewed = null;
            showFailure(error.message);
        } finally {
            screen.busy = false;
            refreshControls();
        }
    }

    function apply() {
        const text = screen.reviewed ? screen.reviewed.text : null;
        if (!canApply(screen.reviewed, field.value)) {
            return;
        }
        screen.busy = true;
        refreshControls();
        write(async () => {
            try {
                const body = await api.importList(text);
                screen.reviewed = null;
                field.value = '';
                syncGutter();
                clear(report);
                const done = el('p', 'rb-diag rb-diag--ok');
                done.setAttribute('data-import-applied', '');
                done.append(
                    el('span', 'rb-diag__id', '✓'),
                    el('span', 'rb-diag__msg', 'Applied: the deck was replaced.'),
                );
                report.append(done);
                hideZone(zone);

                return body;
            } catch (error) {
                if (error.code === 'LIST_NOT_APPLICABLE' && error.data) {
                    showReview(text, error.data);
                }
                throw error;
            } finally {
                screen.busy = false;
                refreshControls();
            }
        });
    }

    field.addEventListener('input', () => {
        syncGutter();
        refreshControls();
    });
    field.addEventListener('scroll', () => {
        gutter.scrollTop = field.scrollTop;
    });
    reviewButton.addEventListener('click', review);
    applyButton.addEventListener('click', apply);
    zone.addEventListener('shown.bs.offcanvas', () => field.focus());
    zone.addEventListener('hidden.bs.offcanvas', () => {
        const opener = root.querySelector('[data-import-open]');
        if (opener) {
            opener.focus();
        }
    });
    syncGutter();
    refreshControls();
}

function hideZone(zone) {
    const offcanvas = window.bootstrap ? window.bootstrap.Offcanvas.getInstance(zone) : null;
    if (offcanvas) {
        offcanvas.hide();
    }
}

/** The review: its verdict line, then each diagnostic at its place, then the preview of the counts. */
function renderReport(container, view) {
    clear(container);
    container.dataset.ok = view.ok ? '1' : '0';

    const head = el('p', `rb-diag rb-diag--${view.modifier}`);
    head.setAttribute('data-import-verdict', view.ok ? 'ok' : 'blocked');
    head.append(el('span', 'rb-diag__id', view.mark), el('span', 'rb-diag__msg', view.title));
    container.append(head);

    if (view.diagnostics.length > 0) {
        const list = el('div', 'mt-2');
        list.setAttribute('data-import-diagnostics', '');
        view.diagnostics.forEach((diagnostic) => list.append(diagnosticNode(diagnostic)));
        container.append(list);
    }

    if (view.preview) {
        container.append(previewNode(view.preview));
    }
}

function diagnosticNode(view) {
    const row = el('p', `rb-diag rb-diag--${view.modifier}`);
    row.dataset.diagnostic = view.kind;
    row.dataset.locus = view.locus;
    row.dataset.blocking = view.blocking ? '1' : '0';
    row.append(
        el('span', 'rb-diag__id', view.locus),
        el('span', 'rb-op-diag__sign', `${view.mark} ${view.word}`),
        el('span', 'rb-diag__msg', view.message),
    );
    if (view.text) {
        row.append(el('span', 'rb-op-diag__text', view.text));
    }

    return row;
}

function previewNode(preview) {
    const box = el('div', 'mt-3');
    box.setAttribute('data-import-preview', '');
    box.append(el('h3', 'rb-hud-title', 'Preview — nothing is written yet'));

    const summary = el('p', 'rb-num mb-2', preview.summary);
    summary.setAttribute('data-import-summary', '');
    box.append(summary);

    const leader = el('p', 'small mb-2');
    leader.setAttribute('data-import-leader', preview.leader ? preview.leader.number : '');
    leader.textContent = preview.leader
        ? `Leader: ${preview.leader.number} ${preview.leader.name}`
        : 'Leader: none in the list';
    box.append(leader);

    if (preview.lines.length > 0) {
        const table = el('table', 'table table-sm align-middle mb-0');
        const body = el('tbody');
        preview.lines.forEach((line) => {
            const row = el('tr');
            row.dataset.previewLine = line.number;
            row.append(
                el('td', 'rb-num', `${line.quantity}×`),
                el('td', 'rb-num', line.number),
                el('td', '', line.name),
            );
            body.append(row);
        });
        table.append(body);
        box.append(table);
    }

    return box;
}
