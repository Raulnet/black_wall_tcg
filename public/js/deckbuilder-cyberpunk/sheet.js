/*
 * The module of a Cyberpunk deck sheet (`/decks/{id}`, cyberpunk E6/5.2, ADR 0629) — loaded by the `javascripts` slot
 * of the sheet contract (ADR 0634), after `card-modal.js`.
 *
 * The sheet arrives DRAWN by the server (ADR 0633): the bar of the families above the list, the head and the seven
 * families under it, the folded legality and the synthesis in the column. Nothing is read on load and no figure is
 * computed here. What is left to the browser, through the modules the builder's drawer shares (E6/5.1):
 *
 * - **the seat** (`analysisseat.js`): the switch of the head shows the other seat's families, already drawn;
 * - **« Analyse again »** (`analysisrun.js`): the `POST` with the revision the page was drawn at; on success, and on a
 *   `409` (the deck moved since), the PAGE IS RELOADED — the sheet shows the new drawing as the server draws it; a
 *   `422` and a `401` are said in the server's words under the button. Without an account the button is disabled;
 * - **the views** (`analysisviews.js`, cyberpunk E7/5.1): the matrix's button opens it in large over the page, as
 *   the server drew it — nothing is read; the Sankey's button opens the Sankey, placed and drawn from the block the
 *   page serves (`analysissankey.js`, cyberpunk E7/5.2); the card preview's Escape comes first (`preview.js`);
 * - **`data-goto`** (`analysisgoto.js`): a link of the bar or a line of « What stands out » scrolls to its part in
 *   the seat shown (`legal` unfolds the legality); Ctrl+click keeps the anchor;
 * - **the bar follows the scroll**, and **a card lights up** (`is-cited`) in the list and in the blocks when one of
 *   them is hovered or focused — the design's back-and-forth.
 *
 * The card preview of a card named in a block is `card-modal.js` itself: the server writes `data-card-preview`.
 */

import { installGoto } from './analysisgoto.js';
import { installRun } from './analysisrun.js';
import { mountSankey } from './analysissankey.js';
import { installSeatSwitch, showSeat } from './analysisseat.js';
import { installViews } from './analysisviews.js';
import { createApi } from './api.js';
import { installPreviewEscape } from './preview.js';
import { activeIndex, citedId, citedSelector, targetSelector } from './sheetnav.js';

/** Below the navbar (56px) and the sticky bar: where a part counts as reached. */
const SPY_OFFSET = 150;

function say(node, view) {
    if (!node) {
        return;
    }
    node.hidden = !view;
    node.dataset.kind = view ? view.kind : '';
    node.className = `rb-diag rb-diag--${view ? view.severity : 'warning'} w-100 mb-0`;
    node.querySelector('.rb-diag__id').textContent = view && view.severity === 'error' ? '✕' : '!';
    node.querySelector('[data-diag-text]').textContent = view ? view.text : '';
}

function installSpy(doc, find) {
    const links = [...doc.querySelectorAll('[data-annav] [data-goto]')];
    if (!links.length) {
        return;
    }
    let pending = false;
    const spy = () => {
        pending = false;
        const tops = links.map((link) => {
            const part = find(link.dataset.goto);

            return part ? part.getBoundingClientRect().top : null;
        });
        const active = activeIndex(tops, SPY_OFFSET);
        links.forEach((link, index) => link.classList.toggle('active', index === active));
    };
    globalThis.addEventListener('scroll', () => {
        if (!pending) {
            pending = true;
            globalThis.requestAnimationFrame(spy);
        }
    }, { passive: true });
    spy();
}

function installCite(doc, scope) {
    const light = (event, on) => {
        const node = event.target.closest ? event.target.closest('.rb-cp-cardchip[data-card-id], [data-cp-card]') : null;
        const id = node ? citedId(node.dataset) : null;
        if (id) {
            doc.querySelectorAll(citedSelector(id)).forEach((cited) => cited.classList.toggle('is-cited', on));
        }
    };
    ['mouseover', 'focusin'].forEach((type) => scope.addEventListener(type, (event) => light(event, true)));
    ['mouseout', 'focusout'].forEach((type) => scope.addEventListener(type, (event) => light(event, false)));
}

export function installSheet(doc = document) {
    const sheet = doc.querySelector('[data-cp-sheet]');
    if (!sheet) {
        return null;
    }
    const scope = doc.querySelector('.rb-deck-layout') || doc.body;
    const api = createApi(sheet.dataset.cpApi);
    installPreviewEscape();

    const control = sheet.querySelector('[data-cp-seat-switch]');
    if (control) {
        const seats = installSeatSwitch(control, (seat) => seats.sync(sheet, showSeat(sheet, seat)));
        seats.sync(sheet, sheet.dataset.cpSeat);
    }
    const find = (part) => {
        const selector = targetSelector(part, sheet.dataset.cpSeat || null);

        return selector ? doc.querySelector(selector) : null;
    };
    const views = installViews(sheet, { mount: { sankey: (place) => mountSankey(place) } });
    installGoto(scope, (part) => {
        const target = find(part);
        if (!target) {
            return;
        }
        if (target.tagName === 'DETAILS') {
            target.open = true;
        }
        target.scrollIntoView({ block: 'start' });
        if (target.id) {
            globalThis.history.replaceState(null, '', `#${target.id}`);
        }
    });
    installSpy(doc, find);
    installCite(doc, scope);

    const button = sheet.querySelector('[data-cp-run]');
    if (button && !button.disabled) {
        const reload = () => globalThis.location.reload();
        installRun(button, {
            run: (revision) => api.runAnalysis(revision),
            revision: () => Number(sheet.dataset.cpRevision),
            onDone: reload,
            onStale: reload,
            onMessage: (view) => say(sheet.querySelector('[data-cp-message]'), view),
        });
    }

    return { views };
}

installSheet();
