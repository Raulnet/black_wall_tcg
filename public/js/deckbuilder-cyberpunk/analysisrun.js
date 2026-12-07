/*
 * « Analyse » — running a Cyberpunk deck's analysis again (cyberpunk E5/5.1, kept by cyberpunk E6/5.1) — SHARED: the
 * builder's drawer loads it, and the deck sheet (cyberpunk E6/5.2) can load it as it is. Nothing here knows an
 * offcanvas, the builder or the drawing.
 *
 * The rules of E5 do not change: `POST …/analysis` carries the revision the screen holds; a `409` means the deck moved
 * — the caller reloads it and reads again (`onStale`), then the message says to run once more; a `422` is the server's
 * refusal as worded; a `401` says an account is needed, reading staying possible. Success hands over to `onDone`, which
 * reads the drawing again: the answer of the `POST` is never drawn here.
 */

import { failureView } from './analysisview.js';

/**
 * Wires `button`. `run(revision)` is the `POST`, `revision()` the revision the screen holds; `onDone()` after a run,
 * `onStale()` after a `409`, `onMessage(view|null)` for what the drawer says.
 */
export function installRun(button, { run, revision, onDone, onStale, onMessage }) {
    const label = button.textContent;

    async function start() {
        button.disabled = true;
        button.textContent = 'Analysing…';
        onMessage(null);
        try {
            await run(revision());
            await onDone();
        } catch (error) {
            const view = failureView(error);
            if (view.kind === 'stale') {
                await onStale();
            }
            onMessage(view);
        } finally {
            button.disabled = false;
            button.textContent = label;
        }
    }

    button.addEventListener('click', start);

    return { start };
}
