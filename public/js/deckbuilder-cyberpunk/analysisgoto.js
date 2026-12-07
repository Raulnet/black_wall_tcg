/*
 * `data-goto` — a link of the analysis that leads to a part of it (cyberpunk E6/5.1) — SHARED: the builder's drawer
 * loads it, and the deck sheet (cyberpunk E6/5.2) can load it as it is.
 *
 * The server writes `data-goto="{part}"` on the tabs of the drawing (`summary`, a family id, `legal`) and on each line
 * of « What stands out » (E6/2.1, E6/3.4): the same values, so ONE delegated handler serves both. What a part is
 * (a tab of the drawer, an anchor of the sheet) is the caller's `onGoto(part, link)`; the link's own `href` stays the
 * page anchor, so a screen that does not install this module still lands on the part.
 */

/** Wires every `[data-goto]` inside `scope`, present or inserted later. */
export function installGoto(scope, onGoto) {
    scope.addEventListener('click', (event) => {
        const link = event.target.closest('[data-goto]');
        if (!link || !scope.contains(link) || event.ctrlKey || event.metaKey || event.button !== 0) {
            return;
        }
        event.preventDefault();
        onGoto(link.dataset.goto, link);
    });
}
