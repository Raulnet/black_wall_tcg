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
 * On demand and not automatic, as on the deck analysis of this game: `app:deck:analyse` (the one gesture that runs it
 * so far, through `make db`) is asked for, and the stale mark of the drawer must stay readable between a mutation
 * and the re-run — the fiche E2/5.4 says why.
 */

import { failure } from '../deckbuilder/toast.js';
import { renderAnalysis, renderAnalysisHandle } from './analysisrender.js';
import { analysisView } from './analysisview.js';

export function installAnalysis(root, { api, afterWrites }) {
    const container = root.querySelector('[data-analysis]');
    const handle = root.querySelector('[data-analysis-handle]');
    if (!container || !handle) {
        return { refresh: () => Promise.resolve() };
    }

    const screen = { payload: null, running: false, reads: 0 };

    function show(payload) {
        screen.payload = payload;
        const view = analysisView(payload);
        renderAnalysisHandle(handle, view);
        renderAnalysis(container, view, { running: screen.running });
        root.dataset.analysisReady = String(screen.reads);
    }

    async function refresh() {
        try {
            const body = await api.analysis();
            screen.reads += 1;
            show(body.data);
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

    return { refresh };
}
