/*
 * The One Piece deck builder (one-piece E2/5.2) — entry point.
 *
 * **It renders and sends; it decides nothing.** Every write goes to `/api/onepiece/decks/{id}` (E2/4.2) and the
 * screen is re-rendered from the COMPLETE state the answer carries: the limit of a step, the failing lines, the
 * verdict, the checklist and its culprits, the counter and the two counts are the server's. Nothing is patched
 * locally, nothing is computed here but wording (`view.js`, `labels.js`).
 *
 * Writes go through ONE queue, so each reads the state the previous one left: four quick clicks on « + » send
 * 1, 2, 3, 4 and never 1, 1, 1, 1; and a click queued behind the fourth finds the step closed and sends nothing.
 *
 * E2/5.3: « Import a list » (`importer.js`) applies a reviewed list through the same queue, and its answer — the
 * complete state — re-renders the screen like any other write; under 1200 px `layout.js` turns the two panels into
 * two tabs, whose counts are the served ones.
 *
 * E2/5.4: the « Analysis » drawer (`analysis.js`) is read once the deck is loaded and again after each burst of
 * writes has landed — the server says whether the stored analysis is still the deck's; it re-runs on demand.
 */

import { clear, debounce, scrollBehavior } from '../deckbuilder/dom.js';
import { failure } from '../deckbuilder/toast.js';
import { installAnalysis } from './analysis.js';
import { createApi } from './api.js';
import { installImporter } from './importer.js';
import { installLayout } from './layout.js';
import {
    colourButtons, initialFilters, pickingLeaderFilters, toQueryString, toggle, vocabularyOptions, withValue,
} from './filters.js';
import { COLOUR_LABELS, hiddenLabel } from './labels.js';
import {
    renderBars, renderChecklist, renderColourButtons, renderCounter, renderDeckGrid, renderGroups, renderLeader,
    renderOptions, renderVerdict, rowNode, tileNode, el, colourNode,
} from './render.js';
import {
    barsView, catalogueCount, catalogueMode, checklistView, counterView, entryView, groupsView, leaderView,
    linesByNumber, pagerView, verdictView,
} from './view.js';

const COLOURS = Object.keys(COLOUR_LABELS).map((value) => ({ value, label: COLOUR_LABELS[value] }));

const root = document.getElementById('op-deckbuilder');
if (root) {
    boot(root);
}

function boot(root) {
    const writable = root.dataset.deckWritable === '1';
    const rulesUrl = root.dataset.rulesUrl || null;
    const api = createApi(root.dataset.apiUrl);
    const q = (selector) => root.querySelector(selector);
    const layout = installLayout(root);
    let analysis = { refresh: () => Promise.resolve() };

    const screen = {
        state: null,
        page: null,
        filters: initialFilters(),
        deckView: 'list',
        catalogueView: 'grid',
        pending: 0,
        failed: false,
        vocabularyShown: false,
        queue: Promise.resolve(),
    };

    function setSaveState(value) {
        const node = q('[data-save-state]');
        if (!node) {
            return;
        }
        node.dataset.state = value;
        node.textContent = { saved: '✓ saved', saving: 'saving…', error: 'not saved' }[value];
    }

    /** Every write is queued; `operation` runs when its turn comes, against the state then current. */
    function write(operation) {
        screen.pending += 1;
        screen.failed = false;
        setSaveState('saving');
        screen.queue = screen.queue.then(async () => {
            try {
                const body = await operation();
                if (body) {
                    applyState(body.data);
                }
            } catch (error) {
                screen.failed = true;
                failure(error.message, { rule: error.rule });
            } finally {
                screen.pending -= 1;
                if (screen.pending === 0) {
                    setSaveState(screen.failed ? 'error' : 'saved');
                    analysis.refresh();
                }
            }
        });

        return screen.queue;
    }

    function applyState(state) {
        const leaderBefore = screen.state && screen.state.leader ? screen.state.leader.number : null;
        const leaderAfter = state.leader ? state.leader.number : null;
        screen.state = state;
        renderState();
        if (screen.page === null || leaderBefore !== leaderAfter) {
            screen.filters = { ...screen.filters, color: [], page: 1 };
            loadCatalogue();
        } else {
            renderCatalogue();
        }
    }

    function renderState() {
        const state = screen.state;
        renderHeader(state);
        renderVerdict(q('[data-verdict]'), verdictView(state));
        renderChecklist(q('[data-checklist]'), checklistView(state), rulesUrl);
        renderLeaderSlot();
        renderCounter(q('[data-buildcount]'), counterView(state));
        layout.refresh({ deck: state.counter.count });
        const groups = groupsView(state, { writable });
        renderGroups(q('[data-deck-list]'), groups);
        renderDeckGrid(q('[data-deck-grid]'), groups);
        q('[data-deck-text]').textContent = state.text;
        renderBars(q('[data-bars="cost"]'), barsView(state.counts.byCost));
        renderBars(q('[data-bars="counter"]'), barsView(state.counts.byCounter, { counter: true }));
        const withoutCost = q('[data-without-cost]');
        withoutCost.hidden = !state.counts.withoutCost;
        withoutCost.textContent = `${state.counts.withoutCost} card(s) without a cost are in no bucket.`;
    }

    /** « Change Leader » is open while the catalogue is asked for Leaders and a Leader is in place (E2/5.2.1). */
    function renderLeaderSlot() {
        const picking = Boolean(screen.filters.pickLeader && screen.state.leader);
        renderLeader(q('[data-leader-slot]'), leaderView(screen.state), { writable, rulesUrl, picking });
    }

    function setPickingLeader(picking) {
        screen.filters = picking ? pickingLeaderFilters() : initialFilters();
        renderLeaderSlot();
        loadCatalogue();
    }

    function renderHeader(state) {
        const sub = q('[data-deck-leader]');
        clear(sub);
        if (state.leader) {
            leaderView(state).colours.forEach((colour) => sub.append(colourNode(colour)));
            sub.append(el('span', 'rb-num', `Leader ${state.leader.number}`));
        } else {
            sub.append(el('span', '', 'No Leader yet'));
        }
        const trigger = q('[data-rename-trigger]');
        if (trigger) {
            trigger.textContent = state.deck.name;
        }
    }

    async function loadCatalogue() {
        let body;
        try {
            body = await api.catalogue(toQueryString(screen.filters));
        } catch (error) {
            failure(error.message, { rule: error.rule });

            return;
        }
        if (body === null) {
            return; // replaced by a newer request
        }
        screen.page = body.data;
        renderCatalogue();
    }

    function renderCatalogue() {
        const page = screen.page;
        const state = screen.state;
        if (!page || !state) {
            return;
        }
        const { choosing, replacing } = catalogueMode(page, state);
        const quantities = linesByNumber(state);
        const views = page.entries.map((entry) => entryView(entry, state, { writable, quantities, choosing }));

        q('[data-catalogue-count]').textContent = catalogueCount(page, !choosing);
        layout.refresh({ catalogue: page.total });
        const hidden = hiddenLabel(page.hidden, !choosing, replacing);
        const hiddenNode = q('[data-hidden-label]');
        hiddenNode.hidden = hidden === null;
        hiddenNode.textContent = hidden ? `${hidden}.` : '';

        renderColourButtons(q('[data-colour-buttons]'), colourButtons(COLOURS, screen.filters, page.leaderColors));
        // Category, cost, Counter and « Leader's colours only » do not apply to Leaders: the server ignores them.
        root.querySelectorAll('[data-needs-leader]').forEach((node) => {
            node.hidden = choosing;
        });
        if (!screen.vocabularyShown && page.vocabulary) {
            const options = vocabularyOptions(page.vocabulary);
            renderOptions(q('[data-filter="set"]'), options.sets, screen.filters.set);
            renderOptions(q('[data-filter="keyword"]'), options.keywords, screen.filters.keyword);
            screen.vocabularyShown = true;
        }
        syncFilterControls();

        const grid = q('[data-catalogue-grid]');
        clear(grid);
        views.forEach((view) => grid.append(tileNode(view)));
        const rows = q('[data-catalogue-rows]');
        clear(rows);
        views.forEach((view) => rows.append(rowNode(view)));
        q('[data-catalogue-empty]').hidden = views.length > 0;

        const pager = pagerView(page);
        q('[data-pager-text]').textContent = pager.text;
        q('[data-page="previous"]').disabled = !pager.hasPrevious;
        q('[data-page="next"]').disabled = !pager.hasNext;
    }

    function syncFilterControls() {
        const filters = screen.filters;
        root.querySelectorAll('[data-filter="category"], [data-filter="cost"], [data-filter="counter"]')
            .forEach((button) => {
                const pressed = filters[button.dataset.filter].includes(button.value);
                button.setAttribute('aria-pressed', pressed ? 'true' : 'false');
                button.classList.toggle('active', pressed);
            });
        q('[data-filter="leaderColoursOnly"]').checked = filters.leaderColoursOnly;
        q('[data-filter="sort"]').value = filters.sort;
        q('[data-filter="set"]').value = filters.set;
        q('[data-filter="keyword"]').value = filters.keyword;
    }

    function changeFilters(next) {
        screen.filters = next;
        loadCatalogue();
    }

    function entryLimit(number) {
        const entry = screen.page ? screen.page.entries.find((candidate) => candidate.number === number) : null;

        return entry ? entry.limit : null;
    }

    function step(number, delta) {
        write(() => {
            const line = linesByNumber(screen.state).get(number);
            const quantity = line ? line.quantity : 0;
            const limit = line ? line.limit : entryLimit(number);
            // The step's maximum is the server's limit: a click queued behind the last allowed one sends nothing.
            if (delta > 0 && limit !== null && quantity >= limit) {
                return null;
            }
            if (quantity + delta < 0) {
                return null;
            }

            return api.setQuantity(number, quantity + delta);
        });
    }

    function focusLine(number) {
        const status = document.getElementById('op-deck-status');
        const offcanvas = status && window.bootstrap ? window.bootstrap.Offcanvas.getInstance(status) : null;
        if (offcanvas) {
            offcanvas.hide();
        }
        if (screen.deckView !== 'list') {
            setDeckView('list');
        }
        layout.select('deck');
        const line = root.querySelector(`[data-deck-list] [data-line="${CSS.escape(number)}"]`);
        if (line) {
            line.scrollIntoView({ behavior: scrollBehavior(), block: 'center' });
            line.focus({ preventScroll: true });
        }
    }

    function setDeckView(view) {
        screen.deckView = view;
        q('[data-deck-list]').hidden = view !== 'list';
        q('[data-deck-grid]').hidden = view !== 'grid';
        q('[data-deck-text]').hidden = view !== 'text';
        root.querySelectorAll('[data-deck-view]').forEach((button) => {
            button.setAttribute('aria-pressed', button.dataset.deckView === view ? 'true' : 'false');
        });
    }

    function setCatalogueView(view) {
        screen.catalogueView = view;
        q('[data-catalogue-grid]').hidden = view !== 'grid';
        q('[data-catalogue-table]').hidden = view !== 'table';
        root.querySelectorAll('[data-catalogue-view]').forEach((button) => {
            button.setAttribute('aria-pressed', button.dataset.catalogueView === view ? 'true' : 'false');
        });
    }

    root.addEventListener('click', (event) => {
        const target = event.target.closest('button, a');
        if (!target || !root.contains(target)) {
            return;
        }
        if (target.dataset.step && writable) {
            const holder = target.closest('[data-number]');
            if (holder) {
                step(holder.dataset.number, Number(target.dataset.step));
            }
        } else if (target.dataset.choose && writable) {
            // One PUT replaces the Leader in place; the cards stay, and fail if the new Leader excludes them.
            const number = target.dataset.choose;
            write(async () => {
                const body = await api.setLeader(number);
                screen.filters = initialFilters();
                screen.page = null;

                return body;
            });
        } else if (target.hasAttribute('data-change-leader') && writable) {
            // Asks the catalogue for Leaders; nothing is written, the Leader stays until another is chosen.
            setPickingLeader(true);
        } else if (target.hasAttribute('data-keep-leader')) {
            setPickingLeader(false);
        } else if (target.dataset.culprit) {
            focusLine(target.dataset.culprit);
        } else if (target.dataset.filter && target.tagName === 'BUTTON') {
            changeFilters(toggle(screen.filters, target.dataset.filter, target.value));
        } else if (target.dataset.deckView) {
            setDeckView(target.dataset.deckView);
        } else if (target.dataset.catalogueView) {
            setCatalogueView(target.dataset.catalogueView);
        } else if (target.dataset.page && screen.page) {
            const delta = target.dataset.page === 'next' ? 1 : -1;
            changeFilters(withValue(screen.filters, 'page', screen.page.page + delta));
        } else if (target.hasAttribute('data-done') && screen.pending > 0) {
            // « Done » leads to the deck page, once the queued writes have landed.
            event.preventDefault();
            screen.queue.then(() => {
                window.location.href = target.href;
            });
        }
    });

    q('[data-filter="q"]').addEventListener('input', debounce((event) => {
        changeFilters(withValue(screen.filters, 'q', event.target.value.trim()));
    }, 250));
    q('[data-filter="leaderColoursOnly"]').addEventListener('change', (event) => {
        changeFilters({ ...withValue(screen.filters, 'leaderColoursOnly', event.target.checked), color: [] });
    });
    ['sort', 'set', 'keyword'].forEach((key) => {
        q(`[data-filter="${key}"]`).addEventListener('change', (event) => {
            changeFilters(withValue(screen.filters, key, event.target.value));
        });
    });

    wireRename(root, write, api);
    analysis = installAnalysis(root, { api, afterWrites: () => screen.queue });
    if (writable) {
        installImporter(root, { api, write });
    }

    api.state()
        .then((body) => {
            applyState(body.data);
            setSaveState('saved');
            root.dataset.ready = '1';
            analysis.refresh();
        })
        .catch((error) => failure(error.message, { rule: error.rule }));
}

/** The name, edited in place: a button that becomes a field, committed on Enter or blur, cancelled on Escape. */
function wireRename(root, write, api) {
    const trigger = root.querySelector('[data-rename-trigger]');
    const input = root.querySelector('[data-rename-input]');
    if (!trigger || !input) {
        return;
    }

    let cancelled = false;
    const close = () => {
        input.hidden = true;
        trigger.hidden = false;
    };

    trigger.addEventListener('click', () => {
        cancelled = false;
        input.value = trigger.textContent;
        trigger.hidden = true;
        input.hidden = false;
        input.focus();
        input.select();
    });
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            input.blur();
        } else if (event.key === 'Escape') {
            cancelled = true;
            input.blur();
        }
    });
    input.addEventListener('blur', () => {
        const name = input.value.trim();
        close();
        if (cancelled || name === '' || name === trigger.textContent) {
            return;
        }
        write(() => api.rename(name));
    });
}
