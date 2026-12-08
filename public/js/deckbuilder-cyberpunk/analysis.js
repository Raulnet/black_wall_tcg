/*
 * The analysis drawer of the Cyberpunk TCG deck builder (cyberpunk E5/5.1, redrawn by cyberpunk E6/5.1, ADR 0633).
 *
 * The analysis arrives DRAWN by the server: `GET …/analysis/drawing` (E6/4.1) answers one HTML fragment — its tab bar,
 * « Summary », the seven families with both seats, « Legality » — which this module inserts as it is. What is left
 * to the browser:
 *
 * - **Open**: each opening of the drawer reads the drawing again; the tab and the seat shown are kept when the new
 *   drawing serves them. The state of the stored analysis (`data-cp-state`: `none`, `stale`, `current`) is said
 *   beside « Analyse » and left on the drawer (`data-state`, `data-stale`). An outdated analysis stays shown.
 * - **Tabs** (`analysistabs.js`) and **seat** (`analysisseat.js`): show and hide what was served.
 * - **Analyse** (`analysisrun.js`): the rules of E5 unchanged — the revision the builder holds, `409` reloads the deck
 *   and reads again, `422` and `401` said in the server's words — then the drawing is read again.
 * - **The views** (`analysisviews.js`, cyberpunk E7/5.1): the matrix's button opens it in large over the drawer, as
 *   drawn in the fragment — nothing more is read; the Sankey's button opens the Sankey, placed and drawn from the
 *   block the fragment serves (`analysissankey.js`, cyberpunk E7/5.2).
 * - **`data-goto`** (`analysisgoto.js`): a tab link or a line of « What stands out » shows its tab.
 * - **After a write of the deck** while the drawer is open: the window is closed and the drawing is read again (it
 *   becomes `stale`, and the family « Interactions », its matrix included, follows the deck).
 *
 * THE ONE PLACE WHERE THE SERVER'S HTML IS INSERTED AS HTML (`../deckbuilder/dom.js` forbids it elsewhere): the
 * fragment is the drawing itself (ADR 0633), rendered by Twig with its escaping; a `<template>` parses it, so no script
 * of it runs. It renders and it sends: no value, rank or count is computed here.
 */

import { installGoto } from './analysisgoto.js';
import { installRun } from './analysisrun.js';
import { installSeatSwitch, showSeat } from './analysisseat.js';
import { showTab } from './analysistabs.js';
import { stateView } from './analysisview.js';
import { mountSankey } from './analysissankey.js';
import { installViews } from './analysisviews.js';

const now = () => (globalThis.performance ? globalThis.performance.now() : Date.now());

/** The served fragment as nodes, parsed by a `<template>`: inert until inserted, no script runs. */
function parse(html) {
    const template = document.createElement('template');
    template.innerHTML = html;

    return template.content;
}

export function installAnalysis(root, { api, reloadState, rulesPattern }) {
    const drawer = root.querySelector('[data-analysis]');
    if (!drawer) {
        return { deckChanged: () => {} };
    }
    const part = (name) => drawer.querySelector(`[data-analysis-${name}]`);
    const host = part('body');
    const screen = { tab: 'summary', seat: 'first', reads: 0, token: 0 };

    function message(view) {
        const node = part('message');
        node.hidden = !view;
        node.dataset.kind = view ? view.kind : '';
        node.className = `rb-diag rb-diag--${view ? view.severity : 'warning'} mb-3`;
        node.querySelector('.rb-diag__id').textContent = view && view.severity === 'error' ? '✕' : '!';
        node.querySelector('[data-diag-text]').textContent = view ? view.text : '';
        const rule = node.querySelector('[data-diag-rule]');
        rule.hidden = !(view && view.rule);
        if (view && view.rule) {
            rule.textContent = `rule ${view.rule}`;
            rule.href = rulesPattern.replace('__RULE__', encodeURIComponent(view.rule));
        }
    }

    const drawing = () => host.querySelector('[data-cp-drawing]');
    const seats = installSeatSwitch(part('seat'), (seat) => {
        screen.seat = seat;
        const shown = drawing() ? showSeat(drawing(), seat) : null;
        seats.sync(drawing(), shown);
    });

    function insert(html) {
        const started = now();
        host.replaceChildren(parse(html));
        const fragment = drawing();
        screen.tab = showTab(fragment, screen.tab);
        seats.sync(fragment, showSeat(fragment, screen.seat));
        const view = stateView(fragment.dataset.cpState, fragment.dataset.cpStaleBecause);
        part('freshness').textContent = view.text;
        drawer.dataset.state = view.state;
        drawer.dataset.stale = view.stale ? '1' : '0';
        drawer.dataset.renderMs = (now() - started).toFixed(1);
    }

    async function read() {
        screen.token += 1;
        const token = screen.token;
        drawer.dataset.loading = '1';
        const started = now();
        try {
            const html = await api.drawing();
            if (token === screen.token) {
                drawer.dataset.fetchMs = (now() - started).toFixed(1);
                insert(html);
            }
        } catch (error) {
            if (token === screen.token) {
                drawer.dataset.state = 'error';
                message({ kind: 'error', severity: 'error', text: error.message, rule: error.rule || null });
            }
        }
        if (token === screen.token) {
            delete drawer.dataset.loading;
            screen.reads += 1;
            drawer.dataset.reads = String(screen.reads);
        }
    }

    const views = installViews(host, { mount: { sankey: (place) => mountSankey(place) } });
    installGoto(host, (tab) => {
        if (drawing()) {
            screen.tab = showTab(drawing(), tab);
            drawer.querySelector('.offcanvas-body').scrollTo({ top: 0 });
        }
    });
    installRun(part('run'), {
        run: (revision) => api.runAnalysis(revision),
        revision: () => Number(root.dataset.revision),
        onDone: read,
        onStale: async () => {
            await reloadState();
            await read();
        },
        onMessage: message,
    });
    drawer.addEventListener('show.bs.offcanvas', () => {
        message(null);
        read();
    });
    drawer.addEventListener('hide.bs.offcanvas', () => views.close());

    /** After a write of the deck: an open drawer reads the drawing again. */
    function deckChanged() {
        if (drawer.classList.contains('show')) {
            views.close();
            read();
        }
    }

    return { deckChanged };
}
