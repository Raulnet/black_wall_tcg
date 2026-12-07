/*
 * What the analysis drawer of the Cyberpunk TCG deck builder SAYS around the drawing it inserts (cyberpunk E5/5.1,
 * redrawn by cyberpunk E6/5.1) — pure functions, no DOM, tested by `tests/js/unit/deckbuilder-cyberpunk-analysis.test.js`.
 *
 * Since cyberpunk E6 (ADR 0633) the analysis arrives DRAWN by the server: no value, rank or table is written here any
 * more. What is left are the words of two things the fragment does not carry: the state of the stored analysis the
 * fragment's root names (`data-cp-state`, `data-cp-stale-because`), said in one line beside « Analyse », and what a
 * failed request leaves in the drawer, by the served code.
 */

const STALE_CAUSES = Object.freeze({
    deck: 'the deck changed since it was analysed',
    algorithm: 'the analysis has changed since it was run',
});

/**
 * The line beside « Analyse », from the root of the served fragment: `state` is `none`, `stale` or `current`, `because`
 * the causes the server names (`deck`, `algorithm`), separated by spaces. An unknown cause is written as served.
 */
export function stateView(state, because = '') {
    const causes = String(because || '').split(' ').filter(Boolean);
    if (state === 'none') {
        return { state, stale: false, causes, text: 'No stored analysis' };
    }
    if (state === 'stale') {
        const words = causes.map((cause) => STALE_CAUSES[cause] || cause).join('; ');

        return { state, stale: true, causes, text: `Outdated — ${words || 'the server says so'}` };
    }

    return { state, stale: false, causes, text: 'Up to date with the deck' };
}

/**
 * What a failed request leaves in the drawer, by the served code. Nothing is cleared: the drawing shown stays.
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
