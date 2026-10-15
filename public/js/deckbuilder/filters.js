/*
 * Les critères : lecture de l'url, câblage des contrôles, puces actives.
 *
 * Aucun `fetch` ici — ce module dit *quels* sont les critères, jamais ce qu'on en fait.
 * Il appelle `onChange()` et s'arrête là.
 */

import { cloneTemplate, clear, debounce } from './dom.js';

/** Les listes multi-valuées ; tout le reste est scalaire. */
const LISTS = ['domain', 'type', 'cost'];

/** Les critères de mécanique (task-234) : des identifiants opaques que le serveur valide contre l'index. */
const MECHANICS = ['mechanic', 'as', 'whose', 'what', 'from', 'to'];

/** Libellés des puces, par critère. Le serveur n'a pas à connaître notre vocabulaire d'écran. */
const CHIP_KEYS = {
    q: 'Search',
    domain: 'Domain',
    type: 'Type',
    cost: 'Cost',
    set: 'Set',
    legal: 'Legality',
    sort: 'Sort',
    mechanic: 'Mechanic',
    as: 'Paid as',
    whose: 'Whose',
    what: 'What',
    from: 'Zone',
    to: 'Zone',
};

/**
 * Relit les critères depuis la query string.
 *
 * C'est ce qui fait qu'un `F5` ou un signet redonne le même écran : l'url est l'état, pas
 * une décoration ajoutée après coup.
 */
export function fromLocation() {
    const params = new URLSearchParams(window.location.search);
    const filters = {};

    LISTS.forEach((key) => {
        const values = params.getAll(`${key}[]`).concat(params.getAll(key));
        if (values.length > 0) {
            filters[key] = values.map(Number).filter((value) => !Number.isNaN(value));
        }
    });

    ['q', 'set', 'sort', 'per', ...MECHANICS].forEach((key) => {
        const value = params.get(key);
        if (value) {
            filters[key] = value;
        }
    });

    if (params.get('legal') === '1') {
        filters.legal = true;
    }

    return filters;
}

/** La vue du catalogue vit dans l'url comme les critères — `?view=table` est partageable. */
export function viewFromLocation(fallback) {
    const view = new URLSearchParams(window.location.search).get('view');

    return view === 'table' || view === 'grid' ? view : fallback;
}

/**
 * La vue du panneau Deck, dans l'url elle aussi.
 *
 * Séparée de celle du catalogue parce que les deux répondent à des questions différentes —
 * et surtout parce qu'une url portant la vue Texte est un export partageable.
 */
export function deckViewFromLocation(fallback) {
    const view = new URLSearchParams(window.location.search).get('deckview');

    return ['list', 'grid', 'text'].includes(view) ? view : fallback;
}

/**
 * Écrit l'état dans l'url.
 *
 * `replaceState` par défaut, `pushState` sur un changement de page : sinon chaque frappe
 * dans la recherche empilerait une entrée d'historique et le bouton « précédent » deviendrait
 * inutilisable.
 */
export function toLocation(filters, view, { push = false, deckView = 'list' } = {}) {
    const params = new URLSearchParams();

    Object.keys(filters).forEach((key) => {
        const value = filters[key];
        if (value === null || value === undefined || value === '' || value === false) {
            return;
        }

        if (Array.isArray(value)) {
            value.forEach((entry) => params.append(`${key}[]`, entry));

            return;
        }

        params.append(key, value === true ? '1' : value);
    });

    if (view !== 'grid') {
        params.set('view', view);
    }

    if (deckView !== 'list') {
        params.set('deckview', deckView);
    }

    const query = params.toString();
    const url = query ? `${window.location.pathname}?${query}` : window.location.pathname;

    window.history[push ? 'pushState' : 'replaceState']({}, '', url);
}

/**
 * Câble les contrôles de la barre de filtres.
 *
 * Délégation sur le conteneur plutôt qu'un écouteur par bouton : il y en a une vingtaine,
 * et ils ne changent jamais après le rendu Twig — mais la délégation garde le câblage en un
 * seul endroit, donc lisible.
 */
export function bind(root, getFilters, onChange) {
    root.addEventListener('click', (event) => {
        const button = event.target.closest('[data-filter][data-value]');
        if (!button) {
            return;
        }

        event.preventDefault();
        const filters = { ...getFilters() };
        const key = button.dataset.filter;
        const value = Number(button.dataset.value);
        const current = filters[key] || [];

        // Une bascule : présent → retiré, absent → ajouté. C'est ce qu'un `select` ne sait
        // pas faire et pourquoi §10.2 veut des boutons ici.
        filters[key] = current.includes(value)
            ? current.filter((entry) => entry !== value)
            : current.concat(value);

        if (filters[key].length === 0) {
            delete filters[key];
        }

        onChange(filters);
    });

    // Pas de debounce sur un `select` ou une case à cocher : le clic *est* déjà l'intention.
    root.addEventListener('change', (event) => {
        const control = event.target.closest('select[data-filter], input[type="checkbox"][data-filter]');
        if (!control) {
            return;
        }

        const filters = { ...getFilters() };
        const key = control.dataset.filter;

        if (control.type === 'checkbox') {
            control.checked ? (filters[key] = true) : delete filters[key];
        } else if (control.value) {
            filters[key] = control.value;
        } else {
            delete filters[key];
        }

        onChange(filters);
    });

    const search = root.querySelector('input[type="search"][data-filter="q"]');
    if (search) {
        const apply = debounce(() => {
            const filters = { ...getFilters() };
            const value = search.value.trim();
            value ? (filters.q = value) : delete filters.q;
            onChange(filters);
        }, 250);

        search.addEventListener('input', apply);
    }
}

/** Reflète l'état des critères sur les contrôles — appelé après une relecture de l'url. */
export function syncControls(root, filters) {
    root.querySelectorAll('[data-filter][data-value]').forEach((button) => {
        const values = filters[button.dataset.filter] || [];
        const active = values.includes(Number(button.dataset.value));
        button.setAttribute('aria-pressed', active ? 'true' : 'false');
        button.classList.toggle('is-selected', active);
    });

    root.querySelectorAll('select[data-filter]').forEach((select) => {
        const value = filters[select.dataset.filter] || '';
        select.value = value;

        // Un critère absent laisse `value = ''`, ce qui affiche un `select` **vide** quand il
        // n'a pas d'option vide — le tri, dont l'absence signifie « l'ordre par défaut » et
        // non « aucun tri ». On retombe alors sur la première option, qui *est* ce défaut.
        if (select.selectedIndex === -1) {
            select.selectedIndex = 0;
        }
    });

    root.querySelectorAll('input[type="checkbox"][data-filter]').forEach((box) => {
        box.checked = filters[box.dataset.filter] === true;
    });

    // Un groupe de contrôles n'apparaît que si l'un des critères qu'il nomme est posé — les affinements de la
    // mécanique. Un rendu de l'état, jamais une décision : le serveur valide et filtre seul.
    root.querySelectorAll('[data-shown-with]').forEach((group) => {
        group.hidden = !group.dataset.shownWith.split(' ').some((key) => filters[key]);
    });

    const search = root.querySelector('input[type="search"][data-filter="q"]');

    // **Ne jamais réécrire un champ que quelqu'un est en train d'éditer.** Le rendu suit la
    // réponse du serveur, qui arrive après la frappe : sans cette garde, effacer « fury »
    // puis attendre 300 ms fait *réapparaître* le mot, parce que la réponse de la requête
    // précédente rend un état où `q` valait encore « fury ». Le champ appartient à
    // l'utilisateur tant qu'il l'a sous le curseur ; ailleurs (relecture d'url, retrait
    // d'une puce), c'est bien l'état qui commande.
    if (search && document.activeElement !== search && search.value !== (filters.q || '')) {
        search.value = filters.q || '';
    }
}

/**
 * Les puces des critères actifs, avec leur croix.
 *
 * Chaque puce retire **son** critère et rien d'autre ; « Tout effacer » n'apparaît qu'à
 * partir de deux critères (§10.2) — en dessous il ferait doublon avec la croix.
 */
export function renderChips(container, root, filters, labels, onChange) {
    clear(container);

    const chips = [];
    Object.keys(filters).forEach((key) => {
        const value = filters[key];
        if (Array.isArray(value)) {
            value.forEach((entry) => chips.push({ key, value: entry, label: labels(key, entry) }));

            return;
        }

        chips.push({ key, value, label: labels(key, value) });
    });

    chips.forEach((chip) => {
        const node = cloneTemplate(root, 'chip');
        node.querySelector('.rb-filter-chip__key').textContent = CHIP_KEYS[chip.key] || chip.key;
        node.querySelector('[data-chip-value]').textContent = chip.label;

        const remove = node.querySelector('.rb-filter-chip__x');
        remove.setAttribute('aria-label', `Remove the ${(CHIP_KEYS[chip.key] || chip.key).toLowerCase()} filter`);
        remove.title = remove.getAttribute('aria-label');
        remove.addEventListener('click', () => {
            const next = { ...filters };
            if (Array.isArray(next[chip.key])) {
                next[chip.key] = next[chip.key].filter((entry) => entry !== chip.value);
                if (next[chip.key].length === 0) {
                    delete next[chip.key];
                }
            } else {
                delete next[chip.key];
            }

            onChange(next);
        });

        container.appendChild(node);
    });

    if (chips.length > 1) {
        const clearAll = document.createElement('button');
        clearAll.type = 'button';
        clearAll.className = 'btn btn-link btn-sm';
        clearAll.textContent = 'Clear all';
        clearAll.addEventListener('click', () => onChange({}));
        container.appendChild(clearAll);
    }
}
