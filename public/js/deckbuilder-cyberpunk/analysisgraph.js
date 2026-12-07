/*
 * « Open the interaction graph » (cyberpunk E6/5.1, ADR 0637) — SHARED: the builder's drawer loads it, and the deck
 * sheet (cyberpunk E6/5.2) can load it as it is. Nothing here knows an offcanvas or the builder.
 *
 * The server draws, in the family « Interactions », the button `[data-cp-graph-open]` and an empty named place
 * `[data-cp-graph]` (`id` = the button's `aria-controls`, `hidden`, E6/3.3). A click opens THAT place in large, over
 * the screen (`.rb-cp-graphview`, deck-analysis-cp.css), and draws in it the delivered graph — `interactions.js`
 * unchanged: SVG, fold above six, card preview, isolation — which reads `GET …/interactions` each time it is opened:
 * the graph follows the deck as it is now. « Close » or Escape closes it, focus back on the button. Escape is taken
 * in this order: the card preview first (`preview.js`), then an isolated neighbourhood (`interactions.js`), then the
 * graph, and only then whatever holds the screen (the drawer).
 *
 * The place is mounted once per element; a drawing inserted again brings a new place, mounted on its first opening.
 */

import { mountInteractions } from './interactions.js';
import { previewOpen } from './preview.js';

function head(place, onClose) {
    const bar = document.createElement('div');
    bar.className = 'rb-cp-graphview__head';
    const title = document.createElement('h3');
    title.className = 'rb-hud-title mb-0';
    title.textContent = 'Interaction graph';
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn btn-secondary btn-sm';
    close.dataset.cpGraphClose = '1';
    close.textContent = 'Close';
    close.addEventListener('click', onClose);
    bar.append(title, close);
    place.append(bar);
}

/**
 * Wires every `[data-cp-graph-open]` inside `scope`. `load()` answers the served graph (`api.interactions`). Returns
 * `close()` and `isOpen()`, and `reload()` for a caller whose deck changed while the graph is open.
 */
export function installGraph(scope, { load }) {
    const mounted = new WeakMap();
    const screen = { place: null, opener: null };

    function close() {
        if (!screen.place) {
            return;
        }
        screen.place.hidden = true;
        screen.place.classList.remove('rb-cp-graphview');
        if (screen.opener) {
            screen.opener.setAttribute('aria-expanded', 'false');
            if (screen.opener.isConnected) {
                screen.opener.focus();
            }
        }
        screen.place = null;
        screen.opener = null;
    }

    function open(opener) {
        const id = opener.getAttribute('aria-controls');
        const place = id ? scope.querySelector(`#${CSS.escape(id)}`) : null;
        if (!place) {
            return;
        }
        if (!mounted.has(place)) {
            // The place itself is the graph's panel: hidden, its isolation's Escape stays silent.
            head(place, close);
            mounted.set(place, mountInteractions(place, { api: { interactions: load } }));
        }
        place.classList.add('rb-cp-graphview');
        place.setAttribute('role', 'dialog');
        place.setAttribute('aria-label', 'Interaction graph');
        place.hidden = false;
        opener.setAttribute('aria-expanded', 'true');
        screen.place = place;
        screen.opener = opener;
        place.querySelector('[data-cp-graph-close]').focus();
        mounted.get(place).reload();
    }

    scope.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-cp-graph-open]');
        if (opener && scope.contains(opener)) {
            event.preventDefault();
            open(opener);
        }
    });
    globalThis.addEventListener('keydown', (event) => {
        const place = screen.place;
        if (event.key !== 'Escape' || !place || event.defaultPrevented || previewOpen()
            || place.querySelector('svg.is-isolating')) {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
        close();
    }, true);

    return {
        close,
        isOpen: () => Boolean(screen.place && screen.place.isConnected),
        reload: () => (screen.place && mounted.has(screen.place) ? mounted.get(screen.place).reload() : null),
    };
}
