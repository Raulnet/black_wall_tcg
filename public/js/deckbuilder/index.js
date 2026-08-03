/*
 * Point d'entrée du deck builder : lit le dataset de la coque, câble les modules.
 *
 * C'est le seul fichier qui a le droit de connaître à la fois le réseau et le DOM — il les
 * met en relation, il ne fait ni l'un ni l'autre lui-même.
 */

import { fetchCatalog } from './api.js';
import { fetchDeck } from './deckapi.js';
import * as analysis from './analysis.js';
import * as analysisapi from './analysisapi.js';
import * as catalog from './catalog.js';
import { confirmDestructive } from './confirm.js';
import * as deckpanel from './deckpanel.js';
import * as filters from './filters.js';
import * as importer from './importer.js';
import * as layout from './layout.js';
import * as mutations from './mutations.js';
import * as ruleview from './ruleview.js';
import * as store from './store.js';
import * as toast from './toast.js';
import { afterDelay, scrollBehavior } from './dom.js';

const root = document.getElementById('deckbuilder');
if (root) {
    boot(root);
}

function boot(shell) {
    const url = shell.dataset.catalogUrl;
    const list = shell.querySelector('[data-catalog]');
    const pager = shell.querySelector('[data-pager]');
    const chips = shell.querySelector('[data-chips]');
    const status = shell.querySelector('[data-status]');
    const panel = shell.querySelector('[data-deckpanel]');
    const analysisPanel = shell.querySelector('[data-analysis]');
    const deckText = shell.querySelector('[data-decktext]');
    const offlineBanner = shell.querySelector('[data-offline]');
    const labels = readLabels(shell);
    const deckId = Number(shell.dataset.deckId);
    const gameSlug = shell.dataset.gameSlug;
    const writable = shell.dataset.deckWritable === '1';
    /** L'identité de domaine que la dernière requête de catalogue a réellement utilisée. */
    let appliedIdentity = '';

    mutations.configure(deckId);
    analysisapi.configure(deckId);

    store.commit(
        {
            filters: filters.fromLocation(),
            view: filters.viewFromLocation('grid'),
            deckView: filters.deckViewFromLocation('list'),
        },
        'boot',
    );

    // Un seul point de rendu par module, appelé sur événement : pas de mutation DOM
    // dispersée dans les gestionnaires.
    store.on('render', (state) => {
        catalog.render(list, shell, state);
        catalog.renderPager(pager, state.catalog);
        catalog.renderCount(shell, state.catalog);
        filters.syncControls(shell, state.filters);
        filters.renderChips(chips, shell, state.filters, labels, applyFilters);
        syncViewButtons(shell, state.view, '[data-view]');
        syncViewButtons(shell, state.deckView, '[data-deckview]');

        if (state.deckView === 'text') {
            deckText.hidden = false;
            panel.hidden = true;
            deckpanel.renderText(deckText, state.deck);
        } else {
            deckText.hidden = true;
            panel.hidden = false;
            deckpanel.render(panel, shell, state);
        }

        deckpanel.renderHeader(shell, state.deck, state.saving);
        // La légalité est rendue **hors** du panneau Deck : elle vit dans le tiroir, et son
        // rendu ne doit donc pas dépendre de la vue choisie pour le deck.
        deckpanel.renderLegality(document.querySelector('[data-legality]'), state.deck);
        // `[data-analysis]` a été déplacé dans le tiroir par `layout.js` : on le relit sur le
        // document à chaque rendu plutôt que de garder la référence prise au démarrage, qui
        // pointerait sur un nœud encore valide mais plus au bon endroit.
        analysis.render(document.querySelector('[data-analysis]'), state);
        layout.refresh(state);
        offlineBanner.hidden = !state.offline;

        // La case n'apparaît qu'une fois qu'un Legend donne une identité à appliquer.
        const identityFilter = shell.querySelector('[data-identity-filter]');
        identityFilter.hidden = (state.deck?.identity || []).length === 0;

        // La région `aria-live` est écrite ici et nulle part ailleurs : `mutations.js` ne
        // touche pas au DOM, il dépose la phrase dans l'état.
        if (state.announcement && status.textContent !== state.announcement) {
            status.textContent = state.announcement;
        }
    });

    layout.install(shell);
    shell.querySelector('#catalog-identity').addEventListener('change', () => load());
    bindLegality(shell, panel, gameSlug);
    bindDeckActions(shell, writable);
    bindRename(shell);

    importer.configure(deckId, (deck) => {
        store.commit({ deck }, 'render');
        analysisapi.schedule();
    });

    filters.bind(shell, () => store.get().filters, applyFilters);
    bindPager(shell, pager);
    bindViewSwitch(shell);
    bindShortcuts(shell);
    bindMutations(shell, writable);
    // Le retour du réseau rejoue ce qui avait été mis en file, dans l'ordre d'émission.
    window.addEventListener('online', () => mutations.replayQueued());
    window.addEventListener('popstate', () => {
        store.commit(
            { filters: filters.fromLocation(), view: filters.viewFromLocation('grid') },
            'render',
        );
        load();
    });

    store.commit({}, 'render');
    load();
    loadDeck();
    // Le dernier calcul stocké, sans recalculer : la colonne affiche des chiffres dès
    // l'ouverture, marqués périmés s'ils le sont.
    analysisapi.loadLatest().catch(() => {});
    bindCrossHover(shell, analysisPanel);

    async function loadDeck() {
        try {
            store.commit({ deck: await fetchDeck(deckId) }, 'render');

            // Choisir un Legend change *ce que le catalogue a le droit de montrer*
            // (103.1.b), donc il faut le recharger — mais seulement quand l'identité
            // appliquée à la requête en cours a réellement bougé, sinon chaque ajout de
            // carte relancerait le catalogue.
            //
            // La comparaison porte sur ce que la **dernière requête** a utilisé, pas sur
            // l'état précédent du deck : au tout premier chargement le catalogue part avant
            // que le deck ne soit connu, et c'est justement là que l'identité apparaît.
            if (appliedIdentity !== identitySignature()) {
                load();
            }
        } catch (error) {
            toast.failure('The deck could not be loaded.');
        }
    }

    /**
     * L'identité de domaine du deck, si le filtre est actif.
     *
     * Elle n'est **pas** dans les critères de l'url : ce n'est pas un critère que quelqu'un
     * a saisi, c'est une conséquence du Legend. L'écrire dans l'url laisserait un signet
     * périmé contredire le deck auquel il appartient — le deck est la source.
     */
    function identityCriteria() {
        const box = shell.querySelector('#catalog-identity');
        const identity = store.get().deck?.identity || [];

        return box && box.checked && identity.length > 0
            ? { identity: identityIds(identity) }
            : {};
    }

    /**
     * Renommage **en place** (§3.3-2) : le titre est un bouton qui devient un champ.
     *
     * Validé au `blur` et non par un bouton « Enregistrer » : le champ n'existe que le temps
     * de la frappe, et sortir du champ *est* la fin de la frappe. `Échap` annule en
     * restaurant la valeur d'avant — sans cela, la seule sortie serait de valider.
     */
    function bindRename(shell) {
        const trigger = shell.querySelector('[data-rename-trigger]');
        const input = shell.querySelector('[data-rename-input]');

        if (!trigger || !input) {
            return; // Deck importé : le titre n'est pas éditable, et il n'y a rien à câbler.
        }

        const show = () => {
            input.value = trigger.textContent.trim();
            trigger.hidden = true;
            input.hidden = false;
            input.focus();
            input.select();
        };

        const hide = () => {
            input.hidden = true;
            trigger.hidden = false;
        };

        /**
         * Enregistre, si quelque chose a changé.
         *
         * Appelé par `Entrée` **et** par `blur`, pas par `blur` seul : `Entrée` qui se
         * contentait de retirer le focus faisait dépendre l'enregistrement d'un événement
         * que le navigateur ne garantit pas — une fenêtre qui n'a pas le focus système n'en
         * émet aucun, et la frappe était alors perdue en silence. Chacun des deux chemins
         * enregistre donc pour son propre compte, et le second n'a plus rien à faire.
         */
        const commit = async () => {
            const name = input.value.trim();
            hide();

            if (name === '' || name === trigger.textContent.trim()) {
                return;
            }

            const response = await fetch(`/api/decks/${deckId}`, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ name }),
            });

            const body = await response.json();
            if (response.ok && body.success) {
                trigger.textContent = body.data.name;
                store.commit({ deck: body.data }, 'render');
            } else {
                toast.failure(body.error?.message || 'The deck could not be renamed.');
            }
        };

        trigger.addEventListener('click', show);

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                // Annuler d'abord, cacher ensuite : un `blur` peut suivre, et il ne doit pas
                // enregistrer la valeur qu'on vient d'abandonner.
                input.value = trigger.textContent.trim();
                hide();
                trigger.focus();
            }

            if (event.key === 'Enter') {
                event.preventDefault();
                commit();
            }
        });

        input.addEventListener('blur', commit);
    }

    /**
     * Import, copie et vidage.
     *
     * **`Vider` énumère ce qu'il va détruire avant de le faire.** Une confirmation qui
     * demande seulement « êtes-vous sûr ? » ne donne rien à vérifier : ce qu'on veut relire
     * avant de dire oui, c'est le contenu qui disparaît.
     */
    function bindDeckActions(shell, writable) {
        shell.querySelector('[data-open-import]').addEventListener('click', (event) => {
            if (!writable) {
                toast.failure('This deck is rebuilt on every import — duplicate it to edit it.');

                return;
            }

            importer.open(event.currentTarget);
        });

        shell.querySelector('[data-copy-text]').addEventListener('click', async () => {
            const deck = store.get().deck;
            if (!deck) {
                return;
            }

            try {
                await navigator.clipboard.writeText(deck.text);
                toast.notice('Deck list copied.');
            } catch (error) {
                // Le presse-papier peut être refusé (contexte non sécurisé, permission) : on
                // bascule sur la vue Texte, d'où la sélection manuelle reste possible.
                store.commit({ deckView: 'text' }, 'render');
                toast.failure('Clipboard unavailable — the list is shown in the Text view, copy it from there.');
            }
        });

        shell.querySelector('[data-clear-deck]').addEventListener('click', async () => {
            const deck = store.get().deck;
            if (!writable || !deck) {
                return;
            }

            const filled = deck.groups.filter((group) => group.count > 0);
            if (filled.length === 0) {
                toast.notice('The deck is already empty.');

                return;
            }

            const accepted = await confirmDestructive({
                title: 'Clear this deck?',
                message: 'Everything below is removed. This cannot be undone.',
                // Ce qui disparaît est **énuméré**, pas résumé : c'est la seule chose que
                // quelqu'un peut relire pour décider.
                inventory: filled.map((group) => `${group.count} in ${group.key}`),
                confirmLabel: 'Clear the deck',
            });

            if (!accepted) {
                return;
            }

            const response = await fetch(`/api/decks/${deckId}/clear`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: '{}',
            });

            const body = await response.json();
            if (response.ok && body.success) {
                store.commit({ deck: body.data }, 'render');
                analysisapi.schedule();
            } else {
                toast.failure(body.error?.message || 'The deck could not be cleared.');
            }
        });

        const remove = shell.querySelector('[data-delete-deck]');
        remove?.addEventListener('click', async () => {
            const deck = store.get().deck;
            if (!deck) {
                return;
            }

            const cards = deck.groups.reduce((total, group) => total + group.count, 0);
            const accepted = await confirmDestructive({
                title: `Delete “${deck.name}” ?`,
                // Le deck est **nommé** : sur un écran ouvert depuis dix minutes, « ce deck »
                // ne suffit pas à savoir lequel on s'apprête à perdre.
                message: 'The deck, its cards and its analyses are removed for good.',
                inventory: cards > 0 ? [`${cards} card(s) in total`] : [],
                confirmLabel: 'Delete for good',
            });

            if (!accepted) {
                return;
            }

            const response = await fetch(`/api/decks/${deckId}`, {
                method: 'DELETE',
                headers: { Accept: 'application/json' },
            });

            const body = await response.json();
            if (response.ok && body.success) {
                // L'écran n'a plus d'objet : on part là où le serveur dit d'aller.
                window.location.assign(body.data.redirect);
            } else {
                toast.failure(body.error?.message || 'The deck could not be deleted.');
            }
        });
    }

    /**
     * Survol croisé : survoler une carte du deck éclaire sa contribution dans la courbe et
     * dans l'équilibre, le reste s'atténuant.
     *
     * C'est ce qui relie la composition à l'analyse, et le coût est quasi nul : une classe
     * posée en JS, tout le reste en CSS, **aucun aller-retour serveur**. La carte connaît
     * son coût et ses domaines, ce sont exactement les deux axes des deux graphes.
     *
     * `mouseover`/`mouseout` plutôt que `mouseenter` : la délégation en dépend, et le
     * panneau se reconstruit à chaque mutation — des écouteurs par ligne seraient perdus.
     */
    function bindCrossHover(shell, analysisPanel) {
        const highlight = (line) => {
            const cost = line?.dataset.cost;
            const domains = (line?.dataset.domains || '').split(',').filter(Boolean);

            analysisPanel.classList.toggle('is-crosshovering', Boolean(line));
            analysisPanel.querySelectorAll('[data-cost]').forEach((bar) => {
                bar.classList.toggle('is-dimmed', Boolean(line) && bar.dataset.cost !== cost);
            });
            analysisPanel.querySelectorAll('[data-domain]').forEach((segment) => {
                segment.classList.toggle('is-dimmed', Boolean(line) && !domains.includes(segment.dataset.domain));
            });
        };

        shell.addEventListener('mouseover', (event) => {
            const line = event.target.closest('[data-card-id][data-cost]');
            if (line) {
                highlight(line);
            }
        });

        shell.addEventListener('mouseout', (event) => {
            if (event.target.closest('[data-card-id][data-cost]')) {
                highlight(null);
            }
        });

        // Au clavier aussi : le survol n'est pas le seul moyen de parcourir une liste, et
        // §17 interdit qu'une information ne soit accessible que par la souris.
        shell.addEventListener('focusin', (event) => highlight(event.target.closest('[data-card-id][data-cost]')));
        shell.addEventListener('focusout', () => highlight(null));
    }

    /**
     * Les deux actions de la checklist : lire la règle, et voir la carte fautive.
     *
     * Par délégation, parce que la checklist se reconstruit à chaque mutation — attacher les
     * écouteurs aux boutons eux-mêmes les perdrait au premier ajout de carte.
     *
     * Sur le `document` et non sur le shell : la checklist et l'analyse vivent maintenant
     * dans le tiroir, un offcanvas attaché au `<body>`, donc **hors du shell**. Écouter le
     * shell rendait les deux boutons muets — c'est le piège que `[data-recompute]` avait
     * déjà rencontré quand seul l'offcanvas de la tranche médiane existait.
     */
    function bindLegality(shell, panel, gameSlug) {
        document.addEventListener('click', (event) => {
            if (event.target.closest('[data-recompute]')) {
                analysisapi.runNow();

                return;
            }

            const rule = event.target.closest('[data-rule]');
            if (rule) {
                event.preventDefault();
                // Le numéro vient du serveur et n'est jamais recomposé ici : `git grep` ne
                // doit trouver aucun numéro de règle dans ce dossier (§11-L3).
                ruleview.open(gameSlug, rule.dataset.rule, rule);

                return;
            }

            const accuser = event.target.closest('[data-focus-cards]');
            if (accuser) {
                event.preventDefault();
                // Le tiroir se referme d'abord : la ligne accuse une carte **de la page**, et
                // défiler jusqu'à elle derrière le voile de l'offcanvas ne montrerait rien.
                layout.closeDrawer();
                deckpanel.focusCards(panel, accuser.dataset.focusCards.split(','));
            }
        });
    }

    /** Ce que l'identité vaut *pour la requête* — vide quand le filtre est décoché. */
    function identitySignature() {
        return (identityCriteria().identity || []).join(',');
    }

    /** Les ids des domaines, lus sur les boutons-bascule que Twig a déjà rendus. */
    function identityIds(slugs) {
        const ids = [];
        shell.querySelectorAll('[data-filter="domain"][data-value]').forEach((button) => {
            if (slugs.some((slug) => button.classList.contains(`rb-domain--${slug}`))) {
                ids.push(Number(button.dataset.value));
            }
        });

        return ids;
    }

    /**
     * Ajouts et retraits, par délégation.
     *
     * Le focus **reste sur le bouton** après un ajout : le déplacer vers le panneau Deck
     * obligerait à revenir au catalogue à chaque carte, ce qui est l'inverse du geste.
     */
    function bindMutations(shell, writable) {
        shell.addEventListener('click', (event) => {
            const step = event.target.closest('[data-step]');
            if (!step) {
                return;
            }

            event.preventDefault();

            if (!writable) {
                toast.failure('This deck is rebuilt on every import — duplicate it to edit it.');

                return;
            }

            const holder = step.closest('[data-card-id]');
            mutations.submit({
                cardId: Number(holder.dataset.cardId),
                group: holder.dataset.group || undefined,
                delta: Number(step.dataset.step),
                name: holder.dataset.cardName || 'This card',
            });
        });

        // `Suppr` sur la ligne focalisée : le §5.4 veut trois chemins de retrait, et
        // celui-ci est le seul qui n'oblige pas à viser un bouton de 24 px.
        shell.addEventListener('keydown', (event) => {
            if (event.key !== 'Delete' && event.key !== 'Backspace') {
                return;
            }

            const holder = event.target.closest('[data-card-id][data-group]');
            if (!holder || !writable) {
                return;
            }

            event.preventDefault();
            mutations.submit({
                cardId: Number(holder.dataset.cardId),
                group: holder.dataset.group,
                delta: -1,
                name: holder.dataset.cardName || 'This card',
            });
        });
    }

    function applyFilters(next) {
        // Tout changement de critère ramène en page 1 : rester en page 7 d'un résultat qui
        // n'en a plus que deux est le plus court chemin vers une liste vide inexplicable.
        delete next.page;
        store.commit({ filters: next }, 'render');
        filters.toLocation(next, store.get().view);
        load();
    }

    function bindPager(shell, pager) {
        pager.addEventListener('click', (event) => {
            const button = event.target.closest('[data-page]');
            if (!button || button.disabled) {
                return;
            }

            const current = store.get();
            const page = Number(current.catalog.page) + (button.dataset.page === 'next' ? 1 : -1);
            const next = { ...current.filters, page };

            store.commit({ filters: next }, 'render');
            // `pushState` ici, et seulement ici : changer de page est une étape que le bouton
            // « précédent » du navigateur doit pouvoir défaire, contrairement à une frappe.
            filters.toLocation(next, current.view, { push: true });
            load();
            list.scrollIntoView({ block: 'start', behavior: scrollBehavior() });
        });
    }

    function bindViewSwitch(shell) {
        shell.addEventListener('click', (event) => {
            const catalogButton = event.target.closest('[data-view]');
            if (catalogButton) {
                const view = catalogButton.dataset.view;
                store.commit({ view }, 'render');
                filters.toLocation(store.get().filters, view, { deckView: store.get().deckView });

                return;
            }

            const deckButton = event.target.closest('[data-deckview]');
            if (deckButton) {
                const deckView = deckButton.dataset.deckview;
                store.commit({ deckView }, 'render');
                filters.toLocation(store.get().filters, store.get().view, { deckView });
            }
        });
    }

    /**
     * Raccourcis du §8.7, tous neutralisés quand le focus est dans un champ de saisie —
     * sans quoi taper « grim » dans la recherche basculerait la vue en grille.
     *
     * **`/` n'en fait pas partie, et c'est délibéré** : il appartient déjà à la recherche
     * globale de la navbar (`getdesign.md` §9.5, `public/js/navbar.js`), sur toutes les
     * pages du site. Le redéfinir ici donnerait deux gestionnaires pour la même touche,
     * dont le gagnant dépendrait de l'ordre de chargement des scripts.
     */
    function bindShortcuts(shell) {
        const search = shell.querySelector('input[type="search"][data-filter="q"]');

        document.addEventListener('keydown', (event) => {
            // `instanceof Element` avant `matches` : la cible d'un événement peut être le
            // `document` lui-même, qui n'a pas cette méthode — et une exception ici tuerait
            // silencieusement tous les raccourcis suivants.
            const typing = event.target instanceof Element
                && event.target.matches('input, textarea, select');

            if (event.key === 'Escape' && event.target === search && search.value) {
                search.value = '';
                search.dispatchEvent(new Event('input', { bubbles: true }));

                return;
            }

            if (typing || event.ctrlKey || event.metaKey || event.altKey) {
                return;
            }

            if (event.key === 'g' || event.key === 't') {
                const view = event.key === 'g' ? 'grid' : 'table';
                store.commit({ view }, 'render');
                filters.toLocation(store.get().filters, view);
            }
        });
    }

    async function load() {
        const current = store.get();
        appliedIdentity = identitySignature();
        store.commit({ loading: true, error: null }, 'render');

        // Le squelette n'apparaît qu'au-delà de 200 ms, et jamais quand une liste est déjà
        // affichée : un squelette qui remplace des cartes puis les rend est un clignotement.
        const cancelSkeleton = current.catalog
            ? () => {}
            : afterDelay(() => showSkeleton(list), 200);

        try {
            const body = await fetchCatalog(url, { ...store.get().filters, ...identityCriteria() });
            cancelSkeleton();

            // `null` = requête annulée parce qu'une plus récente est partie. Ne rien faire :
            // la suivante rendra, et éteindre `loading` ici ferait clignoter l'état occupé.
            if (body === null) {
                return;
            }

            store.commit({ catalog: body.data, loading: false, error: null }, 'render');
            announce(status, body.data);
        } catch (error) {
            cancelSkeleton();
            store.commit({ loading: false, error }, 'render');
        }
    }
}

/**
 * Annonce le résultat à un lecteur d'écran : filtrer ne change rien à l'endroit du focus,
 * donc sans cette région le changement est parfaitement invisible (§8.7).
 */
function announce(status, data) {
    status.textContent = data.filtered === 0
        ? 'No card matches the filters.'
        : `${data.filtered} cards, showing ${data.firstRank} to ${data.lastRank}.`;
}

function showSkeleton(list) {
    const grid = document.createElement('div');
    grid.className = 'rb-cardgrid';

    for (let index = 0; index < 24; index += 1) {
        const tile = document.createElement('div');
        tile.className = 'rb-skeleton rb-skeleton--tile';
        grid.appendChild(tile);
    }

    list.replaceChildren(grid);
}

function syncViewButtons(shell, view, selector) {
    const attribute = selector === '[data-view]' ? 'view' : 'deckview';

    shell.querySelectorAll(selector).forEach((button) => {
        button.setAttribute('aria-pressed', button.dataset[attribute] === view ? 'true' : 'false');
    });
}

/**
 * Les libellés des puces sont lus sur les contrôles eux-mêmes.
 *
 * C'est ce qui évite de dupliquer en JavaScript un vocabulaire que le serveur possède déjà :
 * le bouton « Fury » porte son id et son texte, la puce n'a rien d'autre à savoir.
 */
function readLabels(shell) {
    const map = new Map();

    shell.querySelectorAll('[data-filter][data-value]').forEach((button) => {
        map.set(`${button.dataset.filter}:${button.dataset.value}`, button.textContent.trim());
    });

    shell.querySelectorAll('select[data-filter] option').forEach((option) => {
        if (option.value) {
            map.set(`${option.closest('select').dataset.filter}:${option.value}`, option.textContent.trim());
        }
    });

    return (key, value) => {
        if (key === 'q') {
            return `“${value}”`;
        }

        if (key === 'legal') {
            return 'Legal only';
        }

        return map.get(`${key}:${value}`) || String(value);
    };
}
