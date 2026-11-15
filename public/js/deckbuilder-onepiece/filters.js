/*
 * The catalogue's criteria, as the screen holds them — pure, no DOM.
 *
 * The keys are those `OnePieceBuildCriteria::fromQuery()` reads (one-piece E2/3.3): `q`, `leader_colors_only`
 * (`1` by default, sent only at `0`), `color[]`, `category[]`, `cost[]`, `counter_value[]`, `set`, `keyword`,
 * `sort`, `page`, `pick` (`leader`, sent only while « Change Leader » is open — E2/5.2.1). The server validates each
 * against its own lists and reports what it discarded; the screen never filters a card itself, it asks for a page.
 */

export function initialFilters() {
    return {
        q: '',
        leaderColoursOnly: true,
        color: [],
        category: [],
        cost: [],
        counter: [],
        set: '',
        keyword: '',
        sort: 'number',
        page: 1,
        pickLeader: false,
    };
}

/**
 * « Change Leader » (spec §2, E2/5.2.1): the catalogue asks for the Leaders, every other criterion back to its
 * default — a cost or a category ticked for deck cards would hide every Leader. Nothing is written to the deck.
 */
export function pickingLeaderFilters() {
    return { ...initialFilters(), pickLeader: true };
}

const LIST_KEYS = Object.freeze({ color: 'color', category: 'category', cost: 'cost', counter: 'counter_value' });

/** The query string of a catalogue request. Lists go as `color[]=rouge&color[]=vert`. */
export function toQueryString(filters) {
    const params = new URLSearchParams();

    if (filters.q) {
        params.append('q', filters.q);
    }
    if (filters.leaderColoursOnly === false) {
        params.append('leader_colors_only', '0');
    }
    Object.keys(LIST_KEYS).forEach((key) => {
        (filters[key] || []).forEach((value) => params.append(`${LIST_KEYS[key]}[]`, String(value)));
    });
    if (filters.set) {
        params.append('set', filters.set);
    }
    if (filters.keyword) {
        params.append('keyword', filters.keyword);
    }
    if (filters.sort && filters.sort !== 'number') {
        params.append('sort', filters.sort);
    }
    if (filters.page > 1) {
        params.append('page', String(filters.page));
    }
    if (filters.pickLeader) {
        params.append('pick', 'leader');
    }

    return params.toString();
}

/** Adds or removes one value of a list criterion; any change of criterion goes back to page 1. */
export function toggle(filters, key, value) {
    if (!Object.hasOwn(LIST_KEYS, key)) {
        throw new Error(`Unknown list criterion: ${key}`);
    }
    const current = filters[key] || [];
    const next = current.includes(value) ? current.filter((entry) => entry !== value) : [...current, value];

    return { ...filters, [key]: next, page: 1 };
}

export function withValue(filters, key, value) {
    return { ...filters, [key]: value, page: key === 'page' ? value : 1 };
}

/**
 * The six colour buttons. With a Leader and « Leader's colours only », a colour the Leader does not have is a
 * disabled button (spec §3) — the Leader's colours are the server's `leaderColors`, never read from a card here.
 */
export function colourButtons(colours, filters, leaderColours) {
    const restricted = Array.isArray(leaderColours) && filters.leaderColoursOnly;

    return colours.map((colour) => ({
        value: colour.value,
        label: colour.label,
        pressed: filters.color.includes(colour.value),
        disabled: restricted && !leaderColours.includes(colour.value),
    }));
}

/**
 * The options of the Set and keyword lists (spec §3), recopied from the page's `vocabulary` (E2/5.2.1) in the order
 * served: the Set's label is the selector's, as is; a keyword is shown by its English form when the dictionary records
 * one, with the French form the French cards print beside it. The first option, « all », is the template's.
 */
export function vocabularyOptions(vocabulary) {
    const sets = ((vocabulary && vocabulary.sets) || []).map((set) => ({ value: set.id, label: set.label }));
    const keywords = ((vocabulary && vocabulary.keywords) || []).map((keyword) => ({
        value: keyword.id,
        label: keyword.english && keyword.english !== keyword.printed
            ? `${keyword.english} · ${keyword.printed}`
            : keyword.printed,
    }));

    return { sets, keywords };
}
