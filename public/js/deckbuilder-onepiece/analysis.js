/*
 * The analysis of the deck in the One Piece deck builder (one-piece E2/5.4) — its two gestures.
 *
 * - **Read** (`refresh()`): `GET …/analysis`, the stored analysis as it was produced and situated in the corpus
 *   baseline, with the freshness the SERVER states. `index.js` calls it once the deck is loaded and after each burst
 *   of writes has landed: a mutation makes the shown analysis « outdated » because the server says so, never because
 *   this module compared two revisions.
 * - **Re-run** (« Run the analysis », on demand): `POST …/analysis` with the revision the last read spoke of, queued
 *   behind the writes so it analyses the deck they left. A `409` (the deck moved meanwhile) reads again; a `422`
 *   shows the refused view it carries.
 *
 * - **Tabs** (one-piece E8/5.1, ADR 0608): one per family the server serves, then the MOUNTED tabs; the state part
 *   (freshness, the re-run, the refusal, the baseline) sits above the bar and stays in sight whatever the tab. The tab
 *   CHOSEN survives a re-read; a family that is no longer served gives way to the first tab, and so does a tab shown
 *   only because it was alone in the bar (« Interactions » for a deck not analysed yet, E8/5.2).
 * - **A mounted tab** reads its own route: `MOUNTED_TABS` lists them, each `{id, label, mount(panel, {api})}` whose
 *   `mount` returns `{reload()}`. Its panel is created once and never redrawn by a re-read of the analysis; `mount`
 *   runs the first time the tab is shown in the open drawer, `reload` each time it is shown again — the drawer opened
 *   on it included — and after each burst of writes while it is shown in the open drawer. « Interactions » (one-piece
 *   E8/5.2, `interactions.js`) is the one it lists.
 *
 * On demand and not automatic, as on the deck analysis of this game: `app:deck:analyse` (the one gesture that runs it
 * so far, through `make db`) is asked for, and the stale mark of the drawer must stay readable between a mutation
 * and the re-run — the fiche E2/5.4 says why.
 */

import { failure } from '../deckbuilder/toast.js';
import { renderAnalysis, renderAnalysisHandle, renderTabs, selectTab } from './analysisrender.js';
import { analysisView, shownTab, tabsView } from './analysisview.js';
import { mountInteractions } from './interactions.js';
import { nextTab } from './layout.js';

/** The tabs that read their own route: the interaction graph of the deck (one-piece E8/5.2). */
export const MOUNTED_TABS = Object.freeze([
    Object.freeze({ id: 'interactions', label: 'Interactions', mount: mountInteractions }),
]);

export function installAnalysis(root, { api, afterWrites, mounts = MOUNTED_TABS }) {
    const container = root.querySelector('[data-analysis]');
    const handle = root.querySelector('[data-analysis-handle]');
    const bar = root.querySelector('[data-analysis-tabs]');
    const panels = root.querySelector('[data-analysis-panels]');
    if (!container || !handle || !bar || !panels) {
        return { refresh: () => Promise.resolve() };
    }

    const screen = { payload: null, running: false, reads: 0, tabs: [], tab: null, chosen: null };
    const mountedPanels = new Map(mounts.map((tab) => [tab.id, document.createElement('div')]));
    const modules = new Map();
    const drawer = container.closest('.offcanvas');
    const drawerOpen = () => !drawer || drawer.classList.contains('show');

    function enter(id) {
        const entry = mounts.find((tab) => tab.id === id);
        if (!entry) {
            return;
        }
        if (modules.has(id)) {
            modules.get(id).reload();
        } else {
            modules.set(id, entry.mount(mountedPanels.get(id), { api }));
        }
    }

    function choose(id) {
        screen.chosen = id;
        screen.tab = id;
        selectTab(bar, panels, id);
        enter(id);
    }

    function show(payload) {
        screen.payload = payload;
        const view = analysisView(payload);
        renderAnalysisHandle(handle, view);
        renderAnalysis(container, view, { running: screen.running });
        screen.tabs = tabsView(view, mounts);
        screen.tab = shownTab(screen.tabs, screen.chosen);
        renderTabs(bar, panels, screen.tabs, screen.tab, mountedPanels);
        if (screen.tab !== null && !modules.has(screen.tab) && drawerOpen()) {
            enter(screen.tab);
        }
        root.dataset.analysisReady = String(screen.reads);
    }

    async function refresh() {
        try {
            const body = await api.analysis();
            screen.reads += 1;
            const mounted = new Set(modules.keys());
            show(body.data);
            if (drawerOpen() && mounted.has(screen.tab)) {
                modules.get(screen.tab).reload();
            }
        } catch (error) {
            failure(error.message, { rule: error.rule });
        }
    }

    async function run() {
        screen.running = true;
        if (screen.payload) {
            show(screen.payload);
        }
        await afterWrites();
        try {
            const body = await api.runAnalysis(screen.payload ? screen.payload.revision : null);
            screen.running = false;
            screen.reads += 1;
            show(body.data);
        } catch (error) {
            screen.running = false;
            if (error.status === 422 && error.data) {
                screen.reads += 1;
                show(error.data);
            } else {
                failure(error.message, { rule: error.rule });
                await refresh();
            }
        }
    }

    container.addEventListener('click', (event) => {
        const target = event.target.closest('[data-analysis-run]');
        if (target && !screen.running) {
            run();
        }
    });

    // Opening the drawer on a mounted tab is opening that tab: it reads its route (mounted the first time).
    drawer?.addEventListener('shown.bs.offcanvas', () => {
        if (screen.tab !== null) {
            enter(screen.tab);
        }
    });

    bar.addEventListener('click', (event) => {
        const target = event.target.closest('[data-analysis-tab]');
        if (target) {
            choose(target.dataset.analysisTab);
        }
    });
    bar.addEventListener('keydown', (event) => {
        const ids = screen.tabs.map((tab) => tab.id);
        const next = nextTab(ids, screen.tab, event.key);
        if (next !== screen.tab) {
            event.preventDefault();
            choose(next);
            bar.querySelector(`[data-analysis-tab="${CSS.escape(next)}"]`)?.focus();
        }
    });

    return { refresh };
}
