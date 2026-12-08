/*
 * The window of the interaction views (cyberpunk E7/5.1, ADR 0648, ADR 0657) — SHARED: the builder's drawer
 * (`analysis.js`) and the deck sheet (`sheet.js`) load it as it is. Nothing here knows an offcanvas or the builder.
 * It took over the window of the interaction graph (cyberpunk E6/5.1, ADR 0637): same window, the SVG graph no longer
 * mounted, `/interactions` no longer read.
 *
 * The server draws, in the family « Interactions », one button per view `[data-cp-view-open="{view}"]` (its
 * `aria-controls` the id of the place, its `data-cp-view-title` the window's title) and one hidden place per view
 * `[data-cp-view="{view}"]` — the matrix ALREADY DRAWN in it (E7/4.1). A click opens THAT place in large, over the
 * screen (`.rb-cp-graphview`, deck-analysis-cp.css), with a title and « Close »: nothing is read, no HTML is inserted
 * but the title bar. One view at a time (ADR 0648): opening one closes the other. « Close » or Escape closes it, focus
 * back on its button. Escape is taken in this order: the card preview first (`preview.js`), then the window, and only
 * then whatever holds the screen (the drawer).
 *
 * A view whose place the server leaves to the browser (the Sankey, E7/5.2) is given by `mount`: `{sankey(place)}` is
 * called once per place, on its first opening, after the title bar. The matrix needs none. A drawing inserted again
 * brings new places, each mounted on its first opening.
 */

import { previewOpen } from './preview.js';

/** The view a button opens in `place`, or null when the place is not that view's (or there is none). */
export function viewOf(opener, place) {
    const view = opener && opener.dataset ? opener.dataset.cpViewOpen : null;
    if (!view || !place || !place.dataset || place.dataset.cpView !== view) {
        return null;
    }

    return view;
}

/** The window's title: the one the server wrote on the button, else the button's own text. */
export function viewTitle(opener) {
    const served = opener.dataset ? opener.dataset.cpViewTitle : null;

    return served || String(opener.textContent || '').trim();
}

function head(place, title, onClose) {
    const bar = document.createElement('div');
    bar.className = 'rb-cp-graphview__head';
    const heading = document.createElement('h3');
    heading.className = 'rb-hud-title mb-0';
    heading.textContent = title;
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn btn-secondary btn-sm';
    close.dataset.cpViewClose = '1';
    close.textContent = 'Close';
    close.addEventListener('click', onClose);
    bar.append(heading, close);
    place.prepend(bar);
}

/**
 * Wires every `[data-cp-view-open]` inside `scope`. `mount` maps a view to what draws it in its place on its first
 * opening (none for the matrix). Returns `close()`, `isOpen()` and `view()` (the view shown, or null).
 */
export function installViews(scope, { mount = {} } = {}) {
    const mounted = new WeakSet();
    const screen = { place: null, opener: null };

    function close({ refocus = true } = {}) {
        if (!screen.place) {
            return;
        }
        screen.place.hidden = true;
        screen.place.classList.remove('rb-cp-graphview');
        if (screen.opener) {
            screen.opener.setAttribute('aria-expanded', 'false');
            if (refocus && screen.opener.isConnected) {
                screen.opener.focus();
            }
        }
        screen.place = null;
        screen.opener = null;
    }

    function open(opener) {
        const id = opener.getAttribute('aria-controls');
        const place = id ? scope.querySelector(`#${CSS.escape(id)}`) : null;
        const view = viewOf(opener, place);
        if (!view) {
            return;
        }
        if (screen.place && screen.place !== place) {
            close({ refocus: false });
        }
        const title = viewTitle(opener);
        if (!mounted.has(place)) {
            mounted.add(place);
            head(place, title, () => close());
            if (typeof mount[view] === 'function') {
                mount[view](place);
            }
        }
        place.classList.add('rb-cp-graphview');
        place.setAttribute('role', 'dialog');
        place.setAttribute('aria-label', title);
        place.hidden = false;
        opener.setAttribute('aria-expanded', 'true');
        screen.place = place;
        screen.opener = opener;
        place.querySelector('[data-cp-view-close]').focus();
    }

    scope.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-cp-view-open]');
        if (opener && scope.contains(opener)) {
            event.preventDefault();
            open(opener);
        }
    });
    globalThis.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !screen.place || event.defaultPrevented || previewOpen()) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        close();
    }, true);

    return {
        close: () => close(),
        isOpen: () => Boolean(screen.place && screen.place.isConnected),
        view: () => (screen.place && screen.place.isConnected ? screen.place.dataset.cpView : null),
    };
}
