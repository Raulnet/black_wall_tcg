/*
 * What the Cyberpunk TCG deck builder SHOWS from a state and a catalogue page (cyberpunk E4/5.2) — pure functions,
 * no DOM, tested by `tests/js/unit/deckbuilder-cyberpunk-view.test.js`.
 *
 * The screen renders, the server decides (`.agent/plateau.md`): every count's bounds, every red mark, every refusal
 * and every rule number shown comes from the payload of `/api/cyberpunk/decks/{id}` (E4/3.3, E4/3.5). No rule of
 * construction, of RAM or of legality is written here: a section's count turns red because the checklist line the
 * server sent for it FAILS, a catalogue card is refused because the server says `admitted: false`, with its words.
 */

/** The checklist lines that speak of each section — which line a red count follows, never a threshold. */
export const SECTION_SUBJECTS = Object.freeze({
    legends: ['legends', 'legendNames'],
    main: ['mainSize', 'mainLegends'],
    sideboard: ['sideboard'],
});

/** The words of a button that adds a card to a section; the values are the plugin's (`CyberpunkDeckSection`). */
export const SECTION_ADD_LABELS = Object.freeze({
    legends: '+ Legend',
    main: '+ Main deck',
    sideboard: '+ Sideboard',
});

const MARKS = Object.freeze({ pass: '✓', fail: '✕', open: '!' });

/** The rule link of a page: the served pattern, `__RULE__` replaced. */
export function ruleHref(pattern, rule) {
    return rule ? pattern.replace('__RULE__', encodeURIComponent(rule)) : null;
}

/** The verdict line: the state's own `status`, and how many lines fail or stay open — counted, not judged. */
export function verdictView(state) {
    const checklist = state.checklist || [];
    const failing = checklist.filter((check) => check.status === 'fail').length;
    const open = checklist.filter((check) => check.status === 'open').length;
    const labels = {
        pass: 'Legal — every line of the checklist holds',
        fail: `Not legal — ${failing} line${failing === 1 ? '' : 's'} of the checklist fail${failing === 1 ? 's' : ''}`,
        open: `Open — ${open} line${open === 1 ? '' : 's'} of the checklist cannot be decided`,
    };

    return {
        status: state.status,
        mark: MARKS[state.status] || '?',
        label: labels[state.status] || state.status,
        severity: { pass: 'ok', fail: 'error', open: 'warning' }[state.status] || 'warning',
    };
}

/** One row per checklist line, in the served order, with its rule and its link. */
export function checklistView(state, rulesPattern) {
    return (state.checklist || []).map((check) => ({
        subject: check.subject,
        status: check.status,
        mark: MARKS[check.status] || '?',
        label: check.label,
        rule: check.rule,
        ruleText: check.rule || '§20',
        href: ruleHref(rulesPattern, check.rule),
    }));
}

function failingSubjects(state) {
    return new Set((state.checklist || []).filter((check) => check.status === 'fail').map((check) => check.subject));
}

function bounds(section) {
    if (section.expected !== undefined) {
        return `${section.expected}`;
    }
    if (section.min !== undefined && section.max !== undefined) {
        return `${section.min}–${section.max}`;
    }

    return null;
}

/**
 * The three sections in the served order: their label, their rule, `count / bounds` as served, red when a line of
 * the checklist that speaks of the section fails, and their lines — the main deck in its served groups.
 */
export function sectionsView(state) {
    const failing = failingSubjects(state);

    return Object.entries(state.sections || {}).map(([key, section]) => {
        const shown = bounds(section);
        const groups = section.groups
            ? section.groups.map((group) => ({ heading: group.heading, count: group.count, lines: group.lines }))
            : [{ heading: null, count: section.count, lines: section.lines || [] }];

        return {
            key,
            label: section.label,
            rule: section.rule,
            count: section.count,
            countText: shown === null ? `${section.count}` : `${section.count} / ${shown}`,
            bad: (SECTION_SUBJECTS[key] || []).some((subject) => failing.has(subject)),
            groups: groups.filter((group) => group.lines.length > 0),
            empty: section.count === 0,
        };
    });
}

/** A line of the deck panel: what it shows of the card, and whether the checklist accuses it. */
export function lineView(line) {
    const meta = [line.type, line.color, line.ram === null || line.ram === undefined ? 'no RAM' : `RAM ${line.ram}`]
        .filter(Boolean)
        .join(' · ');

    return {
        cardId: line.cardId,
        name: line.displayName,
        quantity: line.quantity,
        meta,
        failing: line.failing === true,
    };
}

/** The RAM Limits, colour by colour, as served. */
export function ramView(state) {
    const limits = (state.ramLimits && state.ramLimits.limits) || {};

    return Object.entries(limits).map(([colour, limit]) => ({ colour, limit, modifier: colour.toLowerCase() }));
}

/** cardId => {section => quantity}, read from the state: what the catalogue writes next to each button. */
export function heldBySection(state) {
    const held = new Map();
    Object.entries(state.sections || {}).forEach(([key, section]) => {
        const lines = section.groups ? section.groups.flatMap((group) => group.lines) : section.lines || [];
        lines.forEach((line) => {
            const entry = held.get(line.cardId) || {};
            entry[key] = (entry[key] || 0) + line.quantity;
            held.set(line.cardId, entry);
        });
    });

    return held;
}

/**
 * A catalogue card: its name, image and characteristics, its refusal AS SERVED (`admitted`, `refusal`) — a refused
 * card is shown refused, never hidden —, and one button per section the server offers it to, with what the deck holds.
 */
export function entryView(entry, held = new Map()) {
    const holding = held.get(entry.id) || {};
    const meta = [entry.type, entry.color, entry.ram === null || entry.ram === undefined ? 'no RAM' : `RAM ${entry.ram}`]
        .filter(Boolean)
        .join(' · ');

    return {
        id: entry.id,
        name: entry.displayName,
        image: entry.image || null,
        meta,
        refused: entry.admitted === false,
        refusal: entry.admitted === false ? entry.refusal || 'Refused' : null,
        buttons: (entry.sections || []).map((section) => {
            const quantity = holding[section] || 0;
            const label = SECTION_ADD_LABELS[section] || `+ ${section}`;

            return { section, quantity, label: quantity > 0 ? `${label} (${quantity})` : label };
        }),
    };
}

/** The pager: « page N of M · T cards », and which way it can go. */
export function pagerView(page) {
    const pages = Math.max(1, page.pages || 1);

    return {
        text: `page ${page.page} of ${pages} · ${page.total} card${page.total === 1 ? '' : 's'}`,
        previous: page.page > 1,
        next: page.page < pages,
    };
}

/** What the catalogue's RAM verdicts are compared to, said above the grid. */
export function catalogueRamText(page) {
    const limits = (page.ramLimits && page.ramLimits.limits) || {};
    const shown = Object.entries(limits).map(([colour, limit]) => `${colour} ${limit}`).join(', ');

    return shown ? `Judged against this deck's RAM Limits: ${shown} (rule ${page.ramLimits.rule}).` : '';
}

/**
 * The catalogue's query string from the filter bar's fields — `[name, value]` pairs as `FormData` gives them —,
 * empty values left out and the page added. The names are the filter's own parameters (`CyberpunkCardFilter`).
 */
export function catalogueQuery(pairs, page = 1) {
    const params = new URLSearchParams();
    for (const [name, value] of pairs) {
        if (typeof value === 'string' && value !== '' && name !== 'game') {
            params.append(name, value);
        }
    }
    if (page > 1) {
        params.set('page', String(page));
    }

    return params.toString();
}
