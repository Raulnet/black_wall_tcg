/*
 * The Cyberpunk TCG deck builder (cyberpunk E4/5.2) — the wiring of `templates/deck/cyberpunk_tcg/build.html.twig`.
 *
 * It renders and it sends; it decides nothing. The state (three sections, RAM Limits, checklist) and the catalogue
 * page (each card admitted or refused, with its reason) come from `/api/cyberpunk/decks/{id}` (`api.js`), what they
 * look like from `view.js`, and every gesture is a request whose answer — the complete state — is rendered again.
 * A gesture that makes the deck illegal is written and the checklist turns red (ADR 0567); a refused gesture (a
 * Legend outside « Legends ») is the server's refusal, shown with its rule.
 *
 * Imported from the default builder: `dom.js`, `toast.js` and `confirm.js`, which name no game (ADR 0064). « Import a
 * list » (cyberpunk E4/5.3) is `importer.js`, handed the way to adopt the state an applied list answers with.
 *
 * A catalogue tile and a deck line's name open the card preview (cyberpunk E5/5.7, `preview.js`); adding or removing
 * a copy stays on their buttons.
 */

import { clear, cloneTemplate, debounce } from '../deckbuilder/dom.js';
import { failure } from '../deckbuilder/toast.js';
import { confirmDestructive } from '../deckbuilder/confirm.js';
import { ApiError, createApi } from './api.js';
import {
    catalogueQuery, catalogueRamText, checklistView, entryView, heldBySection, lineView, pagerView, ramView,
    ruleHref, sectionsView, verdictView,
} from './view.js';
import { startImport } from './importer.js';
import { installAnalysis } from './analysis.js';
import { installPreviewEscape, markPreview } from './preview.js';

const root = document.getElementById('cp-deckbuilder');

if (root) {
    const api = createApi(root.dataset.apiUrl);
    const writable = root.dataset.deckWritable === '1';
    const rulesPattern = root.dataset.rulesUrl;
    const cardHref = (id) => root.dataset.cardUrl.replace('__ID__', String(id));
    const previewHref = (id) => root.dataset.cardPreviewUrl.replace('__ID__', String(id));
    const form = root.querySelector('form#card-filters');
    const screen = { state: null, page: null, pageNumber: 1, analysis: null };

    const saveState = (state, text) => {
        const node = root.querySelector('[data-save-state]');
        node.dataset.state = state;
        node.textContent = text;
    };

    function renderVerdict(state) {
        const verdict = verdictView(state);
        const node = root.querySelector('[data-verdict]');
        node.className = `rb-diag rb-diag--${verdict.severity}`;
        node.dataset.state = verdict.status;
        node.querySelector('[data-verdict-mark]').textContent = verdict.mark;
        node.querySelector('[data-verdict-label]').textContent = verdict.label;
    }

    function renderRam(state) {
        const box = root.querySelector('[data-ram-limits]');
        clear(box);
        ramView(state).forEach((ram) => {
            const chip = cloneTemplate(root, 'ram');
            chip.classList.add(`cp-color--${ram.modifier}`);
            chip.dataset.ramLimit = ram.colour;
            chip.querySelector('[data-ram-colour]').textContent = ram.colour;
            chip.querySelector('[data-ram-value]').textContent = String(ram.limit);
            box.append(chip);
        });
        root.querySelectorAll('[data-rule-link]').forEach((link) => {
            link.href = ruleHref(rulesPattern, link.dataset.rule);
        });
    }

    function lineNode(line, section) {
        const view = lineView(line);
        const node = cloneTemplate(root, 'line');
        node.dataset.cardId = String(view.cardId);
        node.dataset.section = section;
        node.dataset.quantity = String(view.quantity);
        node.querySelector('[data-line-qty]').textContent = String(view.quantity);
        const name = node.querySelector('[data-line-name]');
        name.textContent = view.name;
        name.href = cardHref(view.cardId);
        markPreview(name, previewHref(view.cardId), view.name);
        node.querySelector('[data-line-meta]').textContent = view.meta;
        node.querySelector('[data-line-failing]').hidden = !view.failing;
        if (view.failing) {
            node.dataset.failing = '1';
        }
        node.querySelectorAll('[data-step]').forEach((button) => {
            button.disabled = !writable;
            button.addEventListener('click', () => write(() => api.add(view.cardId, section, Number(button.dataset.step))));
        });

        return node;
    }

    function renderSections(state) {
        const box = root.querySelector('[data-deck-sections]');
        clear(box);
        sectionsView(state).forEach((section) => {
            const node = cloneTemplate(root, 'section');
            node.dataset.deckSection = section.key;
            node.querySelector('[data-section-label]').textContent = section.label;
            const count = node.querySelector('[data-section-count]');
            count.textContent = section.countText;
            count.classList.toggle('rb-deckgroup__count--bad', section.bad);
            const rule = node.querySelector('[data-section-rule]');
            rule.textContent = `rule ${section.rule}`;
            rule.href = ruleHref(rulesPattern, section.rule);
            const body = node.querySelector('[data-section-body]');
            section.groups.forEach((group) => {
                if (group.heading) {
                    const heading = cloneTemplate(root, 'group');
                    heading.dataset.deckType = group.heading;
                    heading.querySelector('[data-group-heading]').textContent = group.heading;
                    heading.querySelector('[data-group-count]').textContent = String(group.count);
                    body.append(heading);
                }
                group.lines.forEach((line) => body.append(lineNode(line, section.key)));
            });
            box.append(node);
        });
    }

    function renderChecklist(state) {
        const box = root.querySelector('[data-checklist]');
        clear(box);
        checklistView(state, rulesPattern).forEach((check) => {
            const row = cloneTemplate(root, 'check');
            row.dataset.subject = check.subject;
            row.dataset.status = check.status;
            row.classList.toggle('rb-legality__row--fail', check.status === 'fail');
            row.classList.toggle('rb-legality__row--warn', check.status === 'open');
            row.querySelector('[data-check-mark]').textContent = check.mark;
            row.querySelector('[data-check-label]').textContent = check.label;
            const rule = row.querySelector('[data-check-rule]');
            rule.textContent = check.ruleText;
            if (check.href) {
                rule.href = check.href;
            } else {
                rule.removeAttribute('href');
            }
            box.append(row);
        });
    }

    function entryNode(entry, held) {
        const view = entryView(entry, held);
        const node = cloneTemplate(root, 'entry');
        node.dataset.cardId = String(view.id);
        node.dataset.admitted = view.refused ? '0' : '1';
        const link = node.querySelector('[data-entry-link]');
        link.href = cardHref(view.id);
        link.title = view.name;
        markPreview(link, previewHref(view.id), view.name);
        const image = node.querySelector('img');
        if (view.image) {
            image.src = view.image;
            image.alt = view.name;
        } else {
            image.remove();
        }
        node.querySelector('[data-entry-name]').textContent = view.name;
        node.querySelector('[data-entry-meta]').textContent = view.meta;
        node.querySelector('[data-entry-refusal]').hidden = !view.refused;
        node.querySelector('[data-entry-refusal-text]').textContent = view.refusal || '';
        const actions = node.querySelector('[data-entry-actions]');
        view.buttons.forEach((button) => {
            const add = cloneTemplate(root, 'entry-add');
            add.dataset.section = button.section;
            add.dataset.quantity = String(button.quantity);
            add.textContent = button.label;
            add.disabled = !writable;
            add.addEventListener('click', () => write(() => api.add(view.id, button.section, 1)));
            actions.append(add);
        });

        return node;
    }

    function renderCatalogue() {
        const page = screen.page;
        if (!page) {
            return;
        }
        const held = screen.state ? heldBySection(screen.state) : new Map();
        const grid = root.querySelector('[data-catalogue-grid]');
        clear(grid);
        page.entries.forEach((entry) => grid.append(entryNode(entry, held)));
        root.querySelector('[data-catalogue-empty]').hidden = page.entries.length > 0;
        root.querySelector('[data-catalogue-count]').textContent = String(page.total);
        root.querySelector('[data-catalogue-ram]').textContent = catalogueRamText(page);
        const pager = pagerView(page);
        root.querySelector('[data-pager-text]').textContent = pager.text;
        root.querySelector('[data-page="previous"]').disabled = !pager.previous;
        root.querySelector('[data-page="next"]').disabled = !pager.next;
    }

    function render(state) {
        screen.state = state;
        renderVerdict(state);
        renderRam(state);
        renderSections(state);
        renderChecklist(state);
        root.dataset.revision = String(state.deck.revision);
        // The « Interactions » tab follows the deck as it is now (cyberpunk E5/5.4).
        if (screen.analysis) {
            screen.analysis.deckChanged();
        }
    }

    async function loadCatalogue(pageNumber = 1) {
        screen.pageNumber = pageNumber;
        const pairs = form ? [...new FormData(form).entries()] : [];
        try {
            const page = await api.catalogue(catalogueQuery(pairs, pageNumber));
            if (page) {
                screen.page = page;
                renderCatalogue();
            }
        } catch (error) {
            failure(error.message);
        }
    }

    /** One gesture: the request, then the state it answers rendered; the catalogue's verdicts follow the Legends. */
    async function write(request) {
        saveState('saving', 'saving…');
        try {
            render(await request());
            saveState('saved', 'saved');
            await loadCatalogue(screen.pageNumber);
        } catch (error) {
            if (error instanceof ApiError && error.code === 'STALE_VERSION' && error.data) {
                render(error.data);
                failure('The deck changed elsewhere: the screen now shows it. Try again.');
            } else {
                failure(error.message, { rule: error.rule ? `rule ${error.rule}` : null });
            }
            saveState('error', 'not saved');
        }
    }

    function bindRename() {
        const trigger = root.querySelector('[data-rename-trigger]');
        const input = root.querySelector('[data-rename-input]');
        if (!trigger || !input) {
            return;
        }
        trigger.addEventListener('click', () => {
            trigger.hidden = true;
            input.hidden = false;
            input.focus();
            input.select();
        });
        const commit = async () => {
            if (input.hidden) {
                return;
            }
            input.hidden = true;
            trigger.hidden = false;
            if (input.value.trim() === trigger.textContent.trim()) {
                return;
            }
            await write(() => api.rename(input.value));
            if (screen.state) {
                trigger.textContent = screen.state.deck.name;
                input.value = screen.state.deck.name;
            }
        };
        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                commit();
            } else if (event.key === 'Escape') {
                input.value = trigger.textContent.trim();
                input.hidden = true;
                trigger.hidden = false;
            }
        });
        input.addEventListener('blur', commit);
    }

    function bindClear() {
        const button = root.querySelector('[data-clear-deck]');
        if (!button) {
            return;
        }
        button.addEventListener('click', async () => {
            const sections = screen.state ? sectionsView(screen.state) : [];
            const ok = await confirmDestructive({
                title: 'Clear the deck',
                message: 'Every card leaves the deck. Its name stays.',
                inventory: sections.map((section) => `${section.label}: ${section.count}`),
                confirmLabel: 'Clear',
            });
            if (ok) {
                await write(() => api.clear());
            }
        });
    }

    function bindCatalogue() {
        if (form) {
            const reload = debounce(() => loadCatalogue(1), 250);
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                loadCatalogue(1);
            });
            form.addEventListener('change', reload);
            form.addEventListener('input', (event) => {
                if (event.target.matches('input[type="search"], input[type="text"]')) {
                    reload();
                }
            });
            form.addEventListener('reset', () => setTimeout(() => loadCatalogue(1), 0));
        }
        root.querySelector('[data-page="previous"]').addEventListener('click', () => loadCatalogue(screen.pageNumber - 1));
        root.querySelector('[data-page="next"]').addEventListener('click', () => loadCatalogue(screen.pageNumber + 1));
    }

    async function start() {
        bindRename();
        bindClear();
        bindCatalogue();
        // Before the drawer and its graph: Escape closes the card preview first (cyberpunk E5/5.7).
        installPreviewEscape();
        // The analysis drawer (cyberpunk E5/5.1): a `409` on its run reloads the deck the builder shows.
        screen.analysis = installAnalysis(root, {
            api, rulesPattern, reloadState: async () => render(await api.state()),
        });
        if (writable) {
            startImport(root, api, async (state) => {
                render(state);
                await loadCatalogue(screen.pageNumber);
            });
        }
        try {
            render(await api.state());
            saveState('saved', 'saved');
        } catch (error) {
            failure(error.message);
            saveState('error', 'not loaded');
        }
        await loadCatalogue(1);
        root.dataset.ready = '1';
    }

    start();
}
