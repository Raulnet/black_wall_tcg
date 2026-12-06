/*
 * The card preview of the builder (cyberpunk E5/5.7, ADR 0607): the platform's modal, `card-modal.js`, loaded by the
 * template and shared with the deck sheet and the other builders — nothing of it is written again here.
 *
 * A card link stays a real link to its page. This marks it with the preview fragment the server names
 * (`app_card_preview`), and `card-modal.js` intercepts the plain left click only: Ctrl+click, a middle click or no
 * JavaScript still open the page, and the preview carries the link to it. A card the server names no preview for
 * stays a plain link.
 */

/** Marks a card link (HTML or SVG `<a>`) for the preview; returns the link. */
export function markPreview(link, preview, name) {
    if (!link || !preview) {
        return link;
    }
    link.dataset.cardPreview = preview;
    if (name) {
        link.dataset.cardName = name;
    }

    return link;
}

/** Whether the preview is open: its Escape comes before any other of the screen. */
export function previewOpen() {
    const preview = globalThis.rbCardPreview;

    return Boolean(preview && preview.isOpen());
}

/*
 * Escape closes the preview FIRST, and nothing else. Opened over the analysis drawer, the modal does not hold the key:
 * Bootstrap's offcanvas closed on it and the preview stayed (measured by the e2e of 5.7). Installed once at start, so
 * that it is the first listener of the capture phase: the graph's own Escape (an isolated neighbourhood, 5.4) only
 * comes on the next press.
 */
export function installPreviewEscape(target = globalThis) {
    target.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !previewOpen()) {
            return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        globalThis.rbCardPreview.close();
    }, true);
}
