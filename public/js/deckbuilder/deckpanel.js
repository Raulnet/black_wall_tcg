/*
 * Le rendu du panneau Deck : légalité, groupes, trois vues. Aucun `fetch`.
 *
 * Un seul point d'entrée (`render`), idempotent, appelé sur événement du store.
 */

import { cloneTemplate, clear, scrollBehavior } from './dom.js';

/** Libellés des groupes. Le serveur envoie des clés, l'écran les nomme. */
const GROUP_LABELS = {
    legend: 'Legend',
    champion: 'Chosen Champion',
    battlefield: 'Battlefields',
    rune: 'Rune deck',
    main: 'Main deck',
    sideboard: 'Sideboard',
};

/** Glyphe **et** libellé : jamais la couleur seule (§17-2). */
const STATUS_GLYPHS = { pass: '✓', fail: '✕', unknown: '!' };

// `open` : contrainte que le règlement n'établit pas — ni respectée, ni violée. Elle garde
// la classe « unknown » du thème, qui est un livrable de design et ne se modifie pas
// (`.agent/frontend.md`) ; c'est le vocabulaire du domaine qui a été corrigé, pas le CSS.
const STATUS_CLASSES = { pass: 'rb-hit--check', fail: 'rb-row--danger', open: 'rb-hit--unknown' };

export function render(container, root, state) {
    const { deck, pending } = state;
    if (!deck) {
        return;
    }

    // Le panneau se reconstruit, lui, parce que son contenu a réellement changé — mais le
    // focus ne doit pas disparaître avec le bouton qui l'avait : quelqu'un qui retire trois
    // copies au clavier appuie trois fois sur le même `−`, et un focus renvoyé au `<body>`
    // au premier appui rend les deux suivants impossibles sans la souris.
    const focus = describeFocus(container);

    clear(container);

    deck.groups.forEach((group) => {
        container.appendChild(section(root, group, deck, pending, state.deckView));
    });

    restoreFocus(container, focus);
}

/** @return {?{cardId: string, group: string, step: ?string}} */
function describeFocus(container) {
    const active = document.activeElement;
    if (!active || !container.contains(active)) {
        return null;
    }

    const holder = active.closest('[data-card-id]');

    return holder
        ? { cardId: holder.dataset.cardId, group: holder.dataset.group, step: active.dataset.step || null }
        : null;
}

function restoreFocus(container, focus) {
    if (!focus) {
        return;
    }

    const holder = container.querySelector(
        `[data-card-id="${focus.cardId}"][data-group="${focus.group}"]`,
    );

    if (!holder) {
        return; // La ligne a disparu — sa dernière copie vient d'être retirée.
    }

    const target = focus.step ? holder.querySelector(`[data-step="${focus.step}"]`) : holder;
    (target || holder).focus();
}

/**
 * La checklist, rendue dans le **tiroir** et non plus en tête du panneau Deck.
 *
 * Son propre point d'entrée, pour deux raisons. La première est qu'elle a changé de
 * logement : elle n'a plus de conteneur commun avec les groupes de cartes. La seconde est un
 * défaut qu'elle avait là-bas — la vue Texte masque `[data-deckpanel]` et n'appelle pas
 * `render`, donc **la légalité disparaissait dès qu'on affichait la liste en texte**, au
 * moment précis où l'on s'apprête à la copier ailleurs.
 *
 * `deck` peut être absent au premier rendu : le tiroir reste vide plutôt que d'afficher un
 * verdict sur un deck qu'on n'a pas encore reçu.
 */
export function renderLegality(container, deck) {
    clear(container);

    if (deck) {
        container.appendChild(legality(deck.legality));
    }
}

/**
 * La checklist : repliée à une ligne tant que tout passe, dépliée d'office dès qu'une
 * contrainte échoue et non refermable tant que l'échec dure — un deck illégal ne doit pas
 * pouvoir se cacher. Le tiroir ne change rien à cette règle : sa poignée porte le même
 * verdict (`layout.refresh`), donc l'échec reste lisible sans l'ouvrir.
 */
function legality(legality) {
    const box = document.createElement('details');
    box.className = 'rb-legality';
    const failing = legality.checks.some((check) => check.status === 'fail');
    box.open = failing;

    const summary = document.createElement('summary');
    summary.textContent = failing
        ? `Illegal deck — ${legality.checks.filter((c) => c.status === 'fail').length} failing`
        : `Legal deck — ${legality.checks.length} constraints checked`;
    box.appendChild(summary);

    legality.checks.forEach((check) => {
        const line = document.createElement('div');
        line.className = `rb-hit ${STATUS_CLASSES[check.status] || ''}`.trim();

        // `.rb-hit` est une grille `1fr auto` : le libellé occupe la première colonne, la
        // puce de règle la seconde. Trois enfants à plat feraient passer la puce à la ligne
        // suivante, où le `1fr` l'étirerait en boîte vide sur toute la largeur.
        //
        // Le libellé devient un **bouton** quand la ligne sait nommer un coupable : c'est ce
        // qui mène de « une carte est hors identité » à *laquelle*. Une ligne qui n'accuse
        // personne — un groupe de la mauvaise taille — reste un texte, parce qu'un bouton
        // sans destination est pire qu'une absence de bouton.
        const accuses = (check.cardIds || []).length > 0;
        const label = document.createElement(accuses ? 'button' : 'span');
        label.className = 'rb-hit__name';

        if (accuses) {
            label.type = 'button';
            label.dataset.focusCards = check.cardIds.join(',');
            label.setAttribute('aria-label', `${check.label} — show the cards concerned`);
        }

        const glyph = document.createElement('span');
        glyph.setAttribute('aria-hidden', 'true');
        glyph.textContent = STATUS_GLYPHS[check.status] || '·';
        label.appendChild(glyph);
        // Le libellé vient du serveur : les règles vivent dans `RiftboundDeckLegality`, et
        // une phrase recomposée ici serait un second endroit où elles sont écrites. Le
        // glyphe **accompagne** le texte, il ne le remplace pas (§17-2).
        label.appendChild(document.createTextNode(` ${check.label}`));
        line.appendChild(label);

        // La puce de règle est un bouton quand il y a une règle à lire : un numéro qu'on ne
        // peut pas ouvrir oblige à aller le chercher ailleurs, ce qui est exactement le
        // défaut du badge « Illegal » que cette checklist remplace.
        const reference = document.createElement(check.rule ? 'button' : 'span');
        reference.className = 'rb-ruleref';
        // Pas de règle vérifiable = `20`, rendu « §20 » par le thème, jamais un numéro plausible.
        reference.textContent = check.rule || '20';

        if (check.rule) {
            reference.type = 'button';
            reference.dataset.rule = check.rule;
            reference.setAttribute('aria-label', `Read rule ${check.rule}`);
        } else {
            reference.title = 'No rule found in the rulebook — open assumption';
        }

        line.appendChild(reference);

        box.appendChild(line);
    });

    return box;
}

function section(root, group, deck, pending, view) {
    const block = document.createElement('section');
    block.className = 'rb-deckgroup';

    const heading = document.createElement('h3');
    heading.className = 'rb-hud-title';
    heading.textContent = GROUP_LABELS[group.key] || group.key;

    const count = document.createElement('span');
    count.className = 'rb-num';
    // Compteur **optimiste** : la valeur du serveur plus les deltas non encore confirmés.
    // C'est la seule chose que le client calcule, et elle est remplacée — jamais fusionnée —
    // dès que la réponse arrive. Sans elle, le compteur ne bougerait qu'après l'aller-retour
    // et le clic paraîtrait sans effet.
    const optimistic = group.count + pendingFor(pending, group.key);
    count.textContent = optimistic;
    if (optimistic !== group.count) {
        count.classList.add('is-pending');
    }

    heading.appendChild(count);
    block.appendChild(heading);

    if (group.cards.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'rb-empty__text';
        empty.textContent = 'Nothing here yet.';
        block.appendChild(empty);

        return block;
    }

    block.appendChild(view === 'grid' ? grid(root, group, pending) : list(root, group, pending));

    return block;
}

function list(root, group, pending) {
    const wrapper = document.createElement('div');

    group.cards.forEach((card) => {
        const line = cloneTemplate(root, 'deckline');
        line.dataset.cardId = card.id;
        line.dataset.cardName = card.name;
        line.dataset.group = group.key;
        // Les deux axes des deux graphes : le survol croisé n'a besoin de rien d'autre, et
        // surtout pas d'un aller-retour serveur pour savoir ce que la carte porte déjà.
        line.dataset.cost = card.cost;
        line.dataset.domains = card.domains.map((domain) => domain.slug).join(',');

        // `.is-pending` marque la ligne dont la mutation n'est pas confirmée — c'est ce qui
        // rend un rollback compréhensible plutôt que suspect.
        if (pending.has(`${card.id}:${group.key}`)) {
            line.classList.add('is-pending');
        }

        line.querySelector('[data-cell="qty"]').textContent = card.quantity;
        line.querySelector('[data-cell="cost"]').textContent = card.cost;

        // Le nom est un lien vers l'aperçu : c'est de là qu'on veut relire ce que fait une
        // carte pendant qu'on décide de la garder, et y aller ne doit pas coûter l'écran.
        const name = line.querySelector('[data-cell="name"]');
        clear(name);
        const link = document.createElement('a');
        link.className = 'rb-cell-link';
        link.href = `/cards/${card.id}`;
        link.dataset.cardPreview = `/cards/${card.id}/preview`;
        link.dataset.cardName = card.name;
        link.textContent = card.name;
        name.appendChild(link);

        const domains = line.querySelector('[data-cell="domains"]');
        card.domains.forEach((domain) => domains.appendChild(badge(domain)));

        // Les boutons sont **toujours dans le DOM**, atténués tant qu'on ne survole pas : les
        // faire apparaître au survol les rend inatteignables au clavier.
        //
        // `aria-label` **et** `title` (§17-3) : le premier pour le lecteur d'écran, le
        // second pour l'infobulle de quelqu'un qui voit un « − » sans savoir sur quoi il
        // porte. Un seul des deux laisse la moitié des lecteurs sans réponse.
        [['-1', `Remove one ${card.name}`], ['1', `Add one ${card.name}`]].forEach(([step, label]) => {
            const button = line.querySelector(`[data-step="${step}"]`);
            button.setAttribute('aria-label', label);
            button.title = label;
        });

        wrapper.appendChild(line);
    });

    return wrapper;
}

function grid(root, group, pending) {
    const wrapper = document.createElement('div');
    wrapper.className = 'rb-cardgrid';

    group.cards.forEach((card) => {
        const tile = cloneTemplate(root, 'tile');
        tile.href = `/cards/${card.id}`;
        tile.title = card.name;
        tile.dataset.cardId = card.id;
        tile.dataset.cardName = card.name;
        tile.dataset.group = group.key;
        tile.dataset.cardPreview = `/cards/${card.id}/preview`;

        // **Le retrait manquait ici.** La vue Grille du deck partage le gabarit de vignette
        // du catalogue, qui n'a qu'un `+` — logique quand on pioche dans un catalogue, faux
        // dans un deck, où l'on retire au moins autant qu'on ajoute. Sans ce bouton, la
        // seule façon de retirer une carte était de repasser en vue Liste, ce que rien
        // n'indiquait.
        const minus = document.createElement('button');
        minus.type = 'button';
        minus.className = 'rb-btn-icon rb-card-tile__remove';
        minus.dataset.step = '-1';
        minus.setAttribute('aria-label', `Remove one ${card.name}`);
        minus.title = `Remove one ${card.name}`;
        minus.textContent = '−';
        tile.appendChild(minus);

        if (pending.has(`${card.id}:${group.key}`)) {
            tile.classList.add('is-pending');
        }

        const art = tile.querySelector('.rb-card-tile__art');
        art.src = card.image.thumb || card.image.full || '';
        art.alt = card.name;
        tile.querySelector('.rb-card-tile__name').textContent = card.name;

        const quantity = document.createElement('span');
        quantity.className = 'rb-qty';
        quantity.textContent = `×${card.quantity}`;
        tile.appendChild(quantity);

        wrapper.appendChild(tile);
    });

    return wrapper;
}

/** Durée du marquage — assez pour voir arriver la carte, assez court pour ne pas rester. */
const HIGHLIGHT_MS = 1500;

/**
 * Fait défiler jusqu'aux cartes fautives et les marque.
 *
 * Le marquage est un **rail**, pas un fond coloré : `--rb-danger-text` est la seule variante
 * de rouge qui porte du texte, et §2.3 interdit `--rb-danger` sous du contenu. Il s'efface
 * de lui-même, parce qu'un marquage permanent deviendrait un second système d'état à côté
 * de la checklist qui l'a déclenché.
 */
export function focusCards(container, cardIds) {
    const targets = cardIds
        .map((id) => container.querySelector(`[data-card-id="${id}"]`))
        .filter(Boolean);

    if (targets.length === 0) {
        return;
    }

    targets.forEach((node) => {
        node.classList.add('rb-rail', 'rb-rail--danger');
        window.setTimeout(() => node.classList.remove('rb-rail', 'rb-rail--danger'), HIGHLIGHT_MS);
    });

    // `nearest` plutôt que `center` : la carte est souvent déjà visible, et recentrer la
    // colonne pour rien donne l'impression que l'écran a sauté tout seul.
    targets[0].scrollIntoView({ block: 'nearest', behavior: scrollBehavior() });
}

/** La vue Texte : le format d'import, copiable tel quel. */
export function renderText(node, deck) {
    node.textContent = deck ? deck.text : '';
}

export function renderHeader(root, deck, saving) {
    if (!deck) {
        return;
    }

    const state = root.querySelector('[data-save-state]');
    if (state) {
        // Trois états, jamais un minuteur : l'indicateur reflète la requête en cours, parce
        // que la persistance est l'effet direct du clic.
        state.textContent = saving === 'saving' ? '⟳ saving…' : (saving === 'failed' ? '⚠ not saved' : '✓ saved');
        state.dataset.state = saving || 'saved';
    }

    const identity = root.querySelector('[data-identity]');
    if (identity) {
        clear(identity);
        deck.identity.forEach((slug) => identity.appendChild(badge({ slug, name: slug })));
    }
}

/**
 * Les deltas en attente qui concernent ce groupe.
 *
 * Une intention sans groupe (le cas normal : le serveur le déduit du type) ne peut être
 * imputée à aucun compteur avant la réponse — on ne la compte donc nulle part plutôt que de
 * la mettre dans le mauvais groupe, ce qui ferait sauter deux compteurs à la réponse.
 */
function pendingFor(pending, groupKey) {
    let total = 0;
    pending.forEach((delta, key) => {
        if (key.endsWith(`:${groupKey}`)) {
            total += delta;
        }
    });

    return total;
}

function badge(domain) {
    const element = document.createElement('span');
    element.className = `rb-domain rb-domain--${domain.slug}`;
    const symbol = document.createElement('span');
    symbol.className = 'rb-domain__symbol';
    symbol.setAttribute('aria-hidden', 'true');
    symbol.textContent = (domain.name || domain.slug || '?').charAt(0).toUpperCase();
    element.appendChild(symbol);
    element.appendChild(document.createTextNode(domain.name || domain.slug));

    return element;
}
