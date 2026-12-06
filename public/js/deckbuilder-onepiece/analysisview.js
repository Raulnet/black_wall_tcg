/*
 * What the One Piece deck builder SHOWS of the deck's analysis (one-piece E2/5.4) — pure: a payload of
 * `/api/onepiece/decks/{id}/analysis` in, wording out, no DOM.
 *
 * Nothing is decided here. The state (`analysed`, `never`, `refused`), the freshness and its causes, every number and
 * every position are the server's: the analysis is `OnePieceDeckAnalyse`'s, the positions are the tracked corpus
 * baseline's. A position is written as a rank and its denominator — « 3 / 6 at or below » — never as a grade or a
 * share; a value outside what the corpus produced says so, which is a statement about the corpus, not the deck.
 */

const STALE_CAUSES = {
    deck: 'the deck changed since',
    algorithm: 'the analysis code changed since',
};

/** A number as stored, without trailing zeros; `null` is « — », the analysis's own « no answer ». */
export function formatValue(value) {
    if (value === null || value === undefined) {
        return '—';
    }
    const rounded = Math.round(Number(value) * 10000) / 10000;

    return String(rounded);
}

/** « 3 / 6 », the rank and its denominator; the decks that answered nothing are added, never hidden. */
export function rankText(field) {
    const rank = `${field.atOrBelow} / ${field.of}`;

    return field.undefined > 0 ? `${rank} (+${field.undefined} without answer)` : rank;
}

export function rangeText(field) {
    return `${formatValue(field.min)} · ${formatValue(field.median)} · ${formatValue(field.max)}`;
}

/** The handle beside the verdict: the state in a few words, without opening the drawer. */
export function handleText(payload) {
    if (!payload) {
        return 'Analysis…';
    }
    if (payload.status === 'refused') {
        return 'Analysis refused';
    }
    if (payload.status === 'never') {
        return 'Analysis not computed';
    }

    return payload.analysis.stale ? 'Analysis outdated' : 'Analysis up to date';
}

export function freshnessView(payload) {
    if (payload.status !== 'analysed') {
        return null;
    }
    const analysis = payload.analysis;
    const causes = analysis.staleBecause.map((cause) => STALE_CAUSES[cause] || cause);

    return {
        stale: analysis.stale,
        text: analysis.stale ? `Outdated — ${causes.join('; ')}` : 'Up to date',
        detail: `computed ${analysis.computedAt ?? '—'} · v${analysis.version} · algorithm ${analysis.algorithmVersion}`
            + ` · ${analysis.onThePlay === false ? 'on the draw' : 'on the play'}`,
    };
}

export function baselineView(payload) {
    const baseline = payload.baseline;
    if (!baseline) {
        return payload.status === 'analysed' ? { text: 'No corpus baseline: no position can be given.' } : null;
    }
    const drift = baseline.algorithmDrift
        ? ` — its algorithm ${baseline.algorithmVersion} is not the analysis's, the positions compare two versions`
        : '';

    return {
        text: `Positions among the ${baseline.deckCount} decks of the corpus baseline (${baseline.generatedAt})${drift}.`,
        provenance: baseline.provenance,
        drift: baseline.algorithmDrift,
    };
}

export function kpiView(kpi) {
    const notes = [];
    if (kpi.status && kpi.status !== 'measured') {
        notes.push(kpi.reason ? `${kpi.status} — ${kpi.reason}` : kpi.status);
    }
    if (kpi.unsituated > 0) {
        notes.push(`${kpi.unsituated} field(s) the baseline does not situate`);
    }

    return {
        id: kpi.id,
        count: `${kpi.fields.length} field(s)`,
        notes,
        rows: kpi.fields.map((field) => ({
            path: field.path,
            value: formatValue(field.value),
            rank: field.outsideRange ? `${rankText(field)} · outside the corpus range` : rankText(field),
            range: rangeText(field),
            outside: field.outsideRange,
        })),
    };
}

/**
 * The tab bar of the drawer (one-piece E8/5.1, ADR 0608): one tab per family the server serves, in its order and
 * under its label, then the tabs that read their own route (`mounted`, each `{id, label}`) — those stay in the bar
 * whatever the state, a refused or never analysed deck having no family tab. Nothing is grouped nor reordered here.
 */
export function tabsView(view, mounted = []) {
    const families = view.families.map((family) => ({ id: `family:${family.label}`, label: family.label, family }));

    return [...families, ...mounted.map((tab) => ({ id: tab.id, label: tab.label, mounted: true }))];
}

/** The tab shown: the one asked for while it is still in the bar, else the first one; `null` for an empty bar. */
export function shownTab(tabs, wanted) {
    if (tabs.some((tab) => tab.id === wanted)) {
        return wanted;
    }

    return tabs.length > 0 ? tabs[0].id : null;
}

/** The whole drawer: one of the three states, and only the analysed one carries numbers. */
export function analysisView(payload) {
    const view = {
        status: payload.status,
        handle: handleText(payload),
        refusal: payload.status === 'refused' ? payload.refusal : null,
        freshness: freshnessView(payload),
        baseline: baselineView(payload),
        families: [],
    };
    if (payload.status === 'analysed') {
        view.families = payload.families.map((family) => ({
            label: family.label,
            kpis: family.kpis.map(kpiView),
        }));
    }

    return view;
}
