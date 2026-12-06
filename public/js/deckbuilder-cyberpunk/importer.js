/*
 * « Import a list » in the Cyberpunk TCG deck builder (cyberpunk E4/5.3) — the wiring of the `#cp-import` zone.
 *
 * Paste a list in the official format, « Review » asks the server (nothing written), the served review is shown —
 * what enters section by section, every refused line and why —, then « Replace » or « Merge » applies it. The two
 * buttons open only on a review the server says applies, and close again as soon as the text changes: the review
 * shown is always the one of the text in the field. The JS renders and sends; a forced apply of a list that does not
 * apply is refused by the server (`422 LIST_NOT_APPLICABLE`), and its review is shown again.
 */

import { clear, cloneTemplate } from '../deckbuilder/dom.js';
import { failure } from '../deckbuilder/toast.js';
import { MODES, reviewView } from './importview.js';

export function startImport(root, api, adopt) {
    const zone = root.querySelector('[data-import]');
    if (!zone) {
        return;
    }
    const field = zone.querySelector('[data-import-text]');
    const report = zone.querySelector('[data-import-report]');
    const hint = zone.querySelector('[data-import-hint]');
    const applyButtons = [...zone.querySelectorAll('[data-import-apply]')];
    zone.querySelectorAll('[data-import-mode-help]').forEach((node) => {
        node.textContent = MODES[node.dataset.importModeHelp] || '';
    });

    const close = (text) => {
        applyButtons.forEach((button) => { button.disabled = true; });
        hint.textContent = text;
    };

    function render(review) {
        const view = reviewView(review);
        clear(report);
        report.dataset.ok = view.ok ? '1' : '0';
        const summary = cloneTemplate(root, 'import-summary');
        summary.classList.add(view.ok ? 'rb-diag--ok' : 'rb-diag--error');
        summary.querySelector('[data-import-summary-mark]').textContent = view.ok ? '✓' : '✕';
        summary.querySelector('[data-import-summary-text]').textContent = view.summary;
        report.append(summary);
        view.diagnostics.forEach((diagnostic) => {
            const node = cloneTemplate(root, 'import-diag');
            node.dataset.line = String(diagnostic.line);
            node.querySelector('[data-import-diag-line]').textContent = String(diagnostic.line);
            node.querySelector('[data-import-diag-text]').textContent = diagnostic.rule
                ? `${diagnostic.message} (rule ${diagnostic.rule})`
                : diagnostic.message;
            report.append(node);
        });
        view.gaps.forEach((gap) => {
            const node = cloneTemplate(root, 'import-gap');
            node.querySelector('[data-import-gap-text]').textContent = gap;
            report.append(node);
        });
        view.sections.forEach((section) => {
            const node = cloneTemplate(root, 'import-section');
            node.dataset.importSection = section.key;
            node.querySelector('[data-import-section-label]').textContent = section.label;
            node.querySelector('[data-import-section-count]').textContent = String(section.count);
            const list = node.querySelector('[data-import-section-lines]');
            section.lines.forEach((line) => {
                const item = document.createElement('li');
                item.textContent = line;
                list.append(item);
            });
            report.append(node);
        });
        applyButtons.forEach((button) => { button.disabled = !view.ok; });
        hint.textContent = view.ok ? 'Choose how to apply it.' : 'Correct the list, then review it again.';
    }

    zone.querySelector('[data-import-review]').addEventListener('click', async () => {
        close('Reviewing…');
        try {
            render((await api.review(field.value)).review);
        } catch (error) {
            failure(error.message);
            close('Review the list to apply it.');
        }
    });

    field.addEventListener('input', () => {
        clear(report);
        close('Review the list to apply it.');
    });

    applyButtons.forEach((button) => button.addEventListener('click', async () => {
        close('Applying…');
        try {
            const state = await api.apply(field.value, button.dataset.importApply);
            await adopt(state);
            clear(report);
            field.value = '';
            close('Applied. Review another list to apply it.');
            const offcanvas = globalThis.bootstrap && globalThis.bootstrap.Offcanvas.getInstance(zone);
            if (offcanvas) {
                offcanvas.hide();
            }
        } catch (error) {
            if (error.code === 'LIST_NOT_APPLICABLE' && error.data && error.data.review) {
                render(error.data.review);
            } else if (error.code === 'STALE_VERSION' && error.data) {
                await adopt(error.data);
                close('The deck changed elsewhere: review the list again.');
            }
            failure(error.message, { rule: error.rule ? `rule ${error.rule}` : null });
        }
    }));
}
