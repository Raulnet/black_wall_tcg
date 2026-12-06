/*
 * The tabs of the analysis drawer (cyberpunk E5/5.1): one per family of KPI, in the order of the drawer — pure, no DOM.
 *
 * ADDING A TAB is one entry of `ANALYSIS_TABS`: its `id`, its `label`, and either the `kpis` it shows (each drawn by
 * `LAYOUTS` or by the generic walk), or a `sections(response, ctx)` of its own that returns the same sections. The
 * drawer builds its tab bar from this list and renders a tab only when it is opened. The « Interactions » tab that a
 * later task adds (ADR 0595) is such an entry; it is not here.
 *
 * A KPI the server sends and no tab names lands in « Other », drawn by the generic walk: a new KPI is never hidden.
 */

import { walk } from './analysisblocks.js';
import {
    budgetBlocks, hidingZero, keywordBlocks, legalityBlocks, readingsBlocks, streetCredBlocks,
} from './analysisfamilies.js';
import { groundsView, humanize, positionIndex } from './analysisview.js';

export const ANALYSIS_TABS = [
    { id: 'draw', label: 'Draw',
        kpis: ['opening_hand', 'mulligan_gain', 'seen_by_turn', 'redundancy', 'deck_exhaustion'] },
    { id: 'sell', label: 'Sell', kpis: ['sell_supply', 'eddies_on_curve'] },
    { id: 'eddies', label: '€$ and cost', kpis: ['budget_by_turn', 'cost_curve', 'playability', 'cost_changes'] },
    { id: 'legends', label: 'Legends', kpis: ['legend_profile'] },
    { id: 'composition', label: 'RAM and composition', kpis: ['ram_profile', 'composition'] },
    { id: 'gigs', label: 'Gigs and Street Cred',
        kpis: ['street_cred_by_turn', 'street_cred_conditions', 'gig_changes', 'gig_conditions'] },
    { id: 'effects', label: 'Effects', kpis: ['effect_groups', 'verbs', 'keywords', 'ast_status'], hideZero: true },
    { id: 'attack', label: 'Attack and reaction', kpis: ['attackers', 'steal_power', 'reactions'] },
    { id: 'legality', label: 'Legality', kpis: ['legality'] },
];

/** The KPI whose layout is not the generic walk. */
export const LAYOUTS = Object.freeze({
    budget_by_turn: budgetBlocks,
    street_cred_by_turn: streetCredBlocks,
    street_cred_conditions: readingsBlocks,
    gig_conditions: readingsBlocks,
    keywords: keywordBlocks,
    legality: legalityBlocks,
});

/** The titles that are not the identifier in words. */
const TITLES = Object.freeze({ budget_by_turn: '€$ by turn', ast_status: 'Compiled text status' });

/** The tab bar: the registered tabs, then « Other » when the answer carries a KPI no tab names. */
export function tabsOf(response, tabs = ANALYSIS_TABS) {
    const named = new Set(tabs.flatMap((tab) => tab.kpis || []));
    const others = ((response && response.kpis) || []).map((kpi) => kpi.id).filter((id) => !named.has(id));

    return others.length ? [...tabs, { id: 'other', label: 'Other', kpis: others }] : tabs;
}

/** One KPI as a section: its title, its grounds (rules and assumptions) and its blocks for the seat shown. */
export function kpiSection(kpi, seat, rulesPattern, options = {}) {
    const ctx = { seat, index: positionIndex(kpi) };
    const layout = LAYOUTS[kpi.id];
    const blocks = layout ? layout(kpi.payload, ctx) : walk(kpi.payload, ctx);

    return {
        id: kpi.id,
        title: TITLES[kpi.id] || humanize(kpi.id),
        grounds: groundsView(kpi.payload, rulesPattern),
        unsituated: kpi.unsituated || 0,
        blocks: options.hideZero ? hidingZero(blocks) : blocks,
    };
}

/** The sections of a tab, in the order the tab names its KPI; a KPI the answer lacks is said absent. */
export function tabSections(tab, response, seat, rulesPattern) {
    if (typeof tab.sections === 'function') {
        return tab.sections(response, { seat, rulesPattern });
    }
    const byId = new Map(((response && response.kpis) || []).map((kpi) => [kpi.id, kpi]));

    return (tab.kpis || []).map((id) => (byId.has(id)
        ? kpiSection(byId.get(id), seat, rulesPattern, { hideZero: tab.hideZero })
        : { id, title: TITLES[id] || humanize(id), grounds: { rules: [], assumptions: [] }, unsituated: 0,
            blocks: [{ kind: 'note', tone: 'muted', text: 'Not in this analysis.' }] }));
}
