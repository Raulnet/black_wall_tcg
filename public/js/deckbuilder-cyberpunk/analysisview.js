/*
 * What the analysis drawer of the Cyberpunk TCG deck builder SHOWS from a served answer (cyberpunk E5/5.1) — pure
 * functions, no DOM, tested by `tests/js/unit/deckbuilder-cyberpunk-analysis.test.js`.
 *
 * The answer is the one of `GET · POST /api/cyberpunk/decks/{id}/analysis` (E5/4.3): `analysis` (its freshness, as the
 * server states it), `baseline`, `parameters` and one `kpis[]` entry per payload, each with its `positions` — a value
 * found by its `keys` in the payload, its rank (`atOrBelow`) over its denominator (`of`) and the corpus' `min`,
 * `median`, `max`. NOTHING is computed here: no probability, no rank, no threshold, no colour that says good or bad. A
 * value is written as it was served, a position as its rank and denominator.
 */

/** The words of the assumptions a payload names (`adr-NNNN`): the title of the decision, nothing more. */
export const ASSUMPTION_LABELS = Object.freeze({
    'adr-0580': 'One card sold on each turn it is possible',
    'adr-0581': 'A Legend with a cost may join the field, and costs a resource then',
    'adr-0582': 'The de-ramp is published as two tables side by side',
    'adr-0583': 'Calling a Legend is not taken from the €$',
    'adr-0584': 'The complete CardAst, recompiled in memory',
    'adr-0585': 'Every readable deck is analysed, even an illegal one',
    'adr-0587': 'Street Cred as an expectation, both orders of dice side by side',
    'adr-0588': 'The cards that change the value of a Gig are counted',
    'adr-0589': 'Turns 1 to 10',
    'adr-0590': 'Counted by effect group, then by verb and keyword',
    'adr-0591': 'Both seats published',
    'adr-0592': 'The sideboard is outside the analysis',
    'adr-0593': 'The first player draws on their first turn',
});

/** The seats a payload may be keyed by (`parameters.seats`), in their words. */
export const SEAT_LABELS = Object.freeze({ first: 'First player', second: 'Second player' });

const STALE_CAUSES = Object.freeze({
    deck: 'the deck changed since it was analysed',
    algorithm: 'the analysis has changed since it was run',
});

const SEP = '\u001f';

/** A KPI's positions, found by the keys that lead to their value. */
export function positionIndex(kpi) {
    const index = new Map();
    (kpi && kpi.positions ? kpi.positions : []).forEach((position) => {
        index.set(position.keys.map(String).join(SEP), position);
    });

    return index;
}

/** The position of the value at `keys`, or `null` when the baseline does not situate it. */
export function positionAt(index, keys) {
    return index.get(keys.map(String).join(SEP)) || null;
}

/** A served value, written as served. */
export function valueText(value) {
    if (value === null || value === undefined) {
        return '—';
    }
    if (typeof value === 'boolean') {
        return value ? 'yes' : 'no';
    }
    if (Array.isArray(value)) {
        return value.length === 0 ? 'none' : value.map(valueText).join(', ');
    }
    if (typeof value === 'object') {
        return Object.entries(value).map(([key, inner]) => `${key} ${valueText(inner)}`).join(' · ');
    }

    return String(value);
}

/**
 * A position as its rank over its denominator, and the corpus' range — the served numbers, never a grade. A value
 * every deck of the baseline shares (`min` equal to `max`, inside the range) is `flat`: its rank says nothing and is
 * not shown (cyberpunk E5/5.6). A value outside the range is `outside`, shown by a visible mark.
 */
export function positionView(position) {
    if (!position) {
        return null;
    }
    const notes = [];
    if (position.outsideRange) {
        notes.push('outside the range of the corpus');
    }
    if (position.undefined > 0) {
        notes.push(`undefined for ${position.undefined} deck${position.undefined === 1 ? '' : 's'}`);
    }
    const range = `min ${valueText(position.min)} · median ${valueText(position.median)} · max ${valueText(position.max)}`;

    return {
        rank: `${position.atOrBelow} / ${position.of}`,
        range,
        title: `${position.atOrBelow} of the ${position.of} decks of the baseline are at or below this value; `
            + `${range}${notes.length ? `; ${notes.join('; ')}` : ''}`,
        outside: Boolean(position.outsideRange),
        flat: position.min === position.max && !position.outsideRange,
    };
}

/** A payload key in words: `sell_tag_copies` → `Sell tag copies`. */
export function humanize(key) {
    if (String(key).includes(':')) {
        // A key of a table situable by value (`cost:1`, `power:none`, cyberpunk E5/5.3) is shown as served.
        return String(key);
    }
    const text = String(key).replace(/_/g, ' ');

    return text.charAt(0).toUpperCase() + text.slice(1);
}

/** The value a seat reads in a node keyed by seat (`{first, second}`), the node itself otherwise. */
export function bySeat(node, seat) {
    return isSeatKeyed(node) ? node[seat] : node;
}

export function isSeatKeyed(node) {
    return Boolean(node) && typeof node === 'object' && !Array.isArray(node)
        && Object.prototype.hasOwnProperty.call(node, 'first') && Object.prototype.hasOwnProperty.call(node, 'second');
}

/** The rules and assumptions of a payload, each rule with its page, each assumption with its words. */
export function groundsView(payload, rulesPattern) {
    const rules = (payload && Array.isArray(payload.rules) ? payload.rules : []).map((rule) => ({
        rule,
        href: rulesPattern ? rulesPattern.replace('__RULE__', encodeURIComponent(rule)) : null,
    }));
    const assumptions = (payload && Array.isArray(payload.assumptions) ? payload.assumptions : []).map((id) => ({
        id,
        label: ASSUMPTION_LABELS[id] || id,
    }));

    return { rules, assumptions };
}

/** The freshness line: the server's `stale` and its causes, in words. */
export function freshnessView(analysis) {
    if (!analysis) {
        return null;
    }
    const causes = (analysis.staleBecause || []).map((cause) => ({ cause, text: STALE_CAUSES[cause] || cause }));

    return {
        stale: Boolean(analysis.stale),
        causes,
        text: analysis.stale
            ? `Outdated analysis — ${causes.map((cause) => cause.text).join('; ') || 'the server says so'}. `
                + 'It stays shown until it is run again.'
            : `Analysed ${analysis.computedAt || ''}`.trim(),
        meta: `algorithm ${analysis.algorithmVersion}`
            + (analysis.analysedRevision === null || analysis.analysedRevision === undefined
                ? '' : ` · revision ${analysis.analysedRevision}`),
    };
}

/** The legality verdict the analysis carries (ADR 0585): the served counts, said in one line. */
export function verdictView(kpis) {
    const legality = (kpis || []).find((kpi) => kpi.id === 'legality');
    if (!legality) {
        return null;
    }
    const statuses = legality.payload.statuses || {};
    const fail = statuses.fail || 0;
    const open = statuses.open || 0;
    let status = 'pass';
    if (fail > 0) {
        status = 'fail';
    } else if (open > 0) {
        status = 'open';
    }
    const counts = `${statuses.pass || 0} pass · ${fail} fail · ${open} open`;
    const texts = {
        pass: `Legal when analysed — ${counts}`,
        fail: `Not legal when analysed — ${counts}. The numbers below are those of an illegal deck.`,
        open: `Open when analysed — ${counts}. The numbers below may be those of an illegal deck.`,
    };

    return { status, text: texts[status], severity: { pass: 'ok', fail: 'error', open: 'warning' }[status] };
}

/**
 * What a failed request leaves in the drawer, by the served code. Nothing is cleared: the analysis shown stays.
 */
export function failureView(error) {
    const status = error ? error.status : 0;
    const details = (error && error.details) || {};
    if (status === 401) {
        return { kind: 'account', severity: 'warning', text: 'An account is needed to run the analysis again. '
            + 'Reading it stays possible.' };
    }
    if (status === 409) {
        return { kind: 'stale', severity: 'warning', revision: details.revision ?? null,
            text: 'The deck changed since this screen read it: it is reloaded. Run the analysis again.' };
    }
    if (status === 422) {
        return { kind: 'refused', severity: 'error', text: error.message, rule: details.rule || error.rule || null,
            reason: details.reason || null };
    }

    return { kind: 'error', severity: 'error', text: error ? error.message : 'The analysis could not be read.' };
}
