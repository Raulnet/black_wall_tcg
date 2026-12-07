/*
 * The tabs of the analysis drawer (cyberpunk E6/5.1) — which part of the served drawing a tab shows. No tab is built
 * here: the bar is the server's (`nav[data-cp-tabs]`, E6/4.1), one link per tab carrying `data-goto`.
 *
 * The drawing has three panels: `[data-cp-tab="summary"]`, `"families"` and `"legal"`. A family tab shows the families
 * panel with THAT family alone, as the design's drawer does — in the seat shown, under the head of the stored analysis
 * (its parameters, its date, how to read a gauge, its provenance: `[data-cp-head]`); « Interactions » reads the deck as
 * it is now and is shown without that head. Nothing is redrawn: a tab only shows and hides what was served.
 *
 * Usable outside the drawer: it reads the drawing it is given, nothing of an offcanvas.
 */

const PANELS = Object.freeze(['summary', 'legal']);

/** What a tab shows: its panel, the family it keeps (`null` for « Summary » and « Legality »), and the head or not. */
export function tabPlan(id) {
    if (PANELS.includes(id)) {
        return { panel: id, family: null, head: false };
    }

    return { panel: 'families', family: id, head: id !== 'inter' };
}

/** The tabs of a drawing, in the served order. */
export function tabIds(drawing) {
    return [...drawing.querySelectorAll('[data-cp-tabs] [data-goto]')].map((link) => link.dataset.goto);
}

/** Shows tab `id` of `drawing` — the served tab, or the first one when it does not serve `id`; returns the tab shown. */
export function showTab(drawing, id) {
    const ids = tabIds(drawing);
    const shown = ids.includes(id) ? id : ids[0];
    const plan = tabPlan(shown);
    drawing.querySelectorAll('[data-cp-tabs] [data-goto]').forEach((link) => {
        const active = link.dataset.goto === shown;
        link.classList.toggle('active', active);
        if (active) {
            link.setAttribute('aria-current', 'true');
        } else {
            link.removeAttribute('aria-current');
        }
    });
    drawing.querySelectorAll('[data-cp-tab]').forEach((panel) => {
        panel.hidden = panel.dataset.cpTab !== plan.panel;
    });
    drawing.querySelectorAll('[data-cp-family]').forEach((family) => {
        family.hidden = family.dataset.cpFamily !== plan.family;
    });
    drawing.querySelectorAll('[data-cp-head]').forEach((head) => {
        head.hidden = !plan.head;
    });
    drawing.dataset.cpTabShown = shown;

    return shown;
}
