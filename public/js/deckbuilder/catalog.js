/*
 * Le rendu du catalogue : grille, table, pagination, états vides.
 *
 * Aucun `fetch` ici. Un seul point d'entrée (`render`), idempotent, appelé sur événement du
 * store — pas de mutation DOM dispersée dans les gestionnaires d'événements.
 */

import { cloneTemplate, clear, writeHighlighted } from './dom.js';

/** Colonnes de la vue table, dans l'ordre. Le lien est toujours dans la première (§15.2). */
const COLUMNS = ['Name', 'Cost', 'Type', 'Domains', 'Might', 'Set', 'Add'];

/**
 * Ce qui a été rendu en dernier, pour ne pas le refaire pour rien.
 *
 * Le store émet un seul événement de rendu, et une mutation du deck en émet plusieurs par
 * clic. Sans cette garde, ajouter une carte **reconstruit la grille de soixante vignettes**
 * — ce qui perd le focus clavier, refait clignoter les images, et surtout détruit le bouton
 * `+` sous le curseur : un second clic rapide tombe alors sur un nœud détaché et n'ajoute
 * rien. C'est le geste le plus courant de l'écran, donc c'est la garde la plus utile.
 */
let lastRendered = null;

export function render(container, root, state) {
    const { catalog, view, loading, error, filters } = state;

    // Comparaison par **référence** sur `catalog` : deux pages différentes sont deux objets
    // différents, alors qu'une chaîne les rendrait toutes deux « [object Object] » et
    // figerait la grille sur la première.
    if (
        lastRendered
        && lastRendered.catalog === catalog
        && lastRendered.view === view
        && lastRendered.loading === loading
        && lastRendered.error === error
        && lastRendered.q === filters.q
    ) {
        return;
    }

    lastRendered = { catalog, view, loading, error, q: filters.q };

    // Pendant un rechargement, la liste **reste affichée** et signale son état : la vider
    // ferait clignoter l'écran à chaque filtre, ce qui est plus désagréable que l'attente.
    container.setAttribute('aria-busy', loading ? 'true' : 'false');
    container.classList.toggle('is-loading', loading);

    if (error) {
        renderEmpty(container, 'error', error.message, error.code);

        return;
    }

    if (!catalog) {
        return; // Premier chargement : le squelette est posé par `index.js` au-delà de 200 ms.
    }

    if (catalog.items.length === 0) {
        renderEmptyResult(container, filters);

        return;
    }

    clear(container);
    container.appendChild(view === 'table' ? table(root, catalog, filters) : grid(root, catalog, filters));
}

function grid(root, catalog, filters) {
    const wrapper = document.createElement('div');
    wrapper.className = 'rb-cardgrid';

    catalog.items.forEach((card) => {
        const tile = cloneTemplate(root, 'tile');
        tile.href = `/cards/${card.id}`;
        tile.title = card.name;
        // Le bouton d'ajout lit ces attributs sur son porteur : le nom sert au message
        // d'erreur, qui doit nommer la carte concernée plutôt que dire « une carte ».
        tile.dataset.cardId = card.id;
        tile.dataset.cardName = card.name;
        // Ouvre l'aperçu **sans quitter l'écran** : quitter le builder pour regarder une
        // carte fait perdre les filtres, la page et la place dans la grille. Le lien reste
        // un vrai lien — `card-modal.js` n'intercepte que le clic gauche simple, donc
        // Ctrl+clic ouvre toujours la fiche dans un onglet.
        tile.dataset.cardPreview = `/cards/${card.id}/preview`;

        const art = tile.querySelector('.rb-card-tile__art');
        // La vignette quand elle existe, l'image imprimée sinon : un corpus importé avant
        // `riftbound:cards:thumbnails` est lourd, jamais cassé.
        art.src = card.image.thumb || card.image.full || '';
        art.alt = card.name;

        writeHighlighted(tile.querySelector('.rb-card-tile__name'), card.name, filters.q);

        // Le coût n'est pas écrit sur la vignette : il est déjà imprimé sur l'illustration,
        // au même endroit. Il reste dans la vue table (colonne « Cost »).

        // La teinte du survol suit le domaine de la carte, via la variable que le thème lit.
        if (card.domains.length > 0) {
            tile.style.setProperty('--rb-tile-domain', `var(--rb-domain-${card.domains[0].slug})`);
        }

        wrapper.appendChild(tile);
    });

    return wrapper;
}

function table(root, catalog, filters) {
    // `.rb-table-wrap` est obligatoire : le `thead` collant du thème en dépend (§15.2).
    const wrap = document.createElement('div');
    wrap.className = 'rb-table-wrap';

    const element = document.createElement('table');
    element.className = 'rb-table';

    const head = document.createElement('thead');
    const headRow = document.createElement('tr');
    COLUMNS.forEach((label) => {
        const cell = document.createElement('th');
        cell.scope = 'col';
        cell.textContent = label;
        headRow.appendChild(cell);
    });
    head.appendChild(headRow);
    element.appendChild(head);

    const body = document.createElement('tbody');
    catalog.items.forEach((card) => {
        const row = cloneTemplate(root, 'row');
        row.dataset.cardId = card.id;
        row.dataset.cardName = card.name;

        const link = row.querySelector('.rb-cell-link');
        link.href = `/cards/${card.id}`;
        link.dataset.cardPreview = `/cards/${card.id}/preview`;
        link.dataset.cardName = card.name;
        writeHighlighted(link, card.name, filters.q);

        const add = document.createElement('button');
        add.type = 'button';
        add.className = 'rb-btn-icon';
        add.dataset.step = '1';
        add.setAttribute('aria-label', `Add ${card.name} to the deck`);
        add.title = 'Add to deck';
        add.textContent = '+';
        row.querySelector('[data-cell="add"]').appendChild(add);

        row.querySelector('[data-cell="cost"]').textContent = card.cost;
        row.querySelector('[data-cell="type"]').textContent = names(card.types);
        row.querySelector('[data-cell="might"]').textContent = card.might === null ? '—' : card.might;
        row.querySelector('[data-cell="set"]').textContent = card.set || '—';

        // Le domaine porte son symbole en plus de sa couleur : la palette échoue au test
        // deutéranopie sur `Chaos ↔ Mind`, donc la couleur seule ne peut rien porter (§2.4).
        const domains = row.querySelector('[data-cell="domains"]');
        card.domains.forEach((domain) => {
            const badge = document.createElement('span');
            badge.className = `rb-domain rb-domain--${domain.slug}`;
            const symbol = document.createElement('span');
            symbol.className = 'rb-domain__symbol';
            symbol.setAttribute('aria-hidden', 'true');
            symbol.textContent = (domain.name || '?').charAt(0);
            badge.appendChild(symbol);
            badge.appendChild(document.createTextNode(domain.name));
            domains.appendChild(badge);
        });

        body.appendChild(row);
    });

    element.appendChild(body);
    wrap.appendChild(element);

    return wrap;
}

/**
 * Les états vides sont distincts, et c'est fonctionnel, pas cosmétique : « aucune carte
 * pour ce jeu » et « aucune carte ne correspond » demandent deux gestes différents
 * (`getdesign.md` §10.7).
 */
function renderEmptyResult(container, filters) {
    const filtered = Object.keys(filters).length > 0;

    renderEmpty(
        container,
        filtered ? 'filtered' : '',
        filtered
            ? 'No card matches the active filters. Remove one of them, or clear them all.'
            : 'No card has been imported for this game yet.',
        filtered ? null : 'php bin/console riftbound:game:create',
    );
}

/** Chaque cas dit ce qu'il est : un titre générique pour les quatre serait le bug. */
const EMPTY_TITLES = {
    error: 'The catalogue could not be loaded',
    filtered: 'No card matches',
    '': 'No card for this game yet',
};

function renderEmpty(container, variant, text, command) {
    clear(container);

    const box = document.createElement('div');
    box.className = variant ? `rb-empty rb-empty--${variant}` : 'rb-empty';

    const title = document.createElement('p');
    title.className = 'rb-empty__title';
    title.textContent = EMPTY_TITLES[variant] || EMPTY_TITLES[''];
    box.appendChild(title);

    const message = document.createElement('p');
    message.className = 'rb-empty__text';
    message.textContent = text;
    box.appendChild(message);

    // Un prérequis manquant s'accompagne de **la commande exacte**, jamais d'un « réessayez ».
    if (command) {
        const code = document.createElement('code');
        code.className = 'rb-empty__cmd';
        code.textContent = command;
        box.appendChild(code);
    }

    container.appendChild(box);
}

/** La pagination : un état, jamais un rechargement de document. */
export function renderPager(pager, catalog) {
    if (!catalog || catalog.pageCount <= 1) {
        pager.hidden = true;

        return;
    }

    pager.hidden = false;
    pager.querySelector('[data-range]').textContent =
        `${catalog.firstRank}–${catalog.lastRank} of ${catalog.filtered}`;
    pager.querySelector('[data-page="previous"]').disabled = catalog.page <= 1;
    pager.querySelector('[data-page="next"]').disabled = catalog.page >= catalog.pageCount;
}

/** Le compteur d'en-tête : filtré et total, pour qu'un filtre posé se voie (§10.2). */
export function renderCount(root, catalog) {
    if (!catalog) {
        return;
    }

    root.querySelector('[data-count-filtered]').textContent = catalog.filtered;
    root.querySelector('[data-count-total]').textContent = catalog.total;
}

function names(entries) {
    return entries.map((entry) => entry.name).join(', ') || '—';
}
