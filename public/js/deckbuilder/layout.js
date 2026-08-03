/*
 * Les paliers de largeur du §3.2, et le tiroir d'état.
 *
 *   ≥ 1200 px   deux colonnes : catalogue · deck
 *   < 1200      colonne unique et onglets **fixes**, jamais un carrousel (§9.4)
 *
 * Il n'y a plus de troisième colonne. Légalité et analyse vivent dans un **tiroir**
 * (offcanvas) ouvert par une bascule, à toutes les largeurs : ce sont deux panneaux qui
 * commentent le deck sans qu'on agisse dessus, et les garder à l'écran coûtait une colonne
 * pleine pour un contenu consulté par à-coups. Avant, l'offcanvas n'existait qu'entre 1200
 * et 1600 px — le même contenu s'atteignait donc de trois façons selon la largeur.
 *
 * Deux points de conception, tous deux payés au moins une fois :
 *
 * - **Le tiroir est déplacé, jamais reconstruit.** Le recréer lui ferait perdre son état,
 *   et l'analyse repartirait de zéro en faisant clignoter des chiffres inchangés.
 * - **La poignée porte l'état de ce qu'elle cache** (`refresh`). Ranger la checklist de
 *   légalité derrière un tiroir muet rendrait un deck illégal silencieux, ce qui est
 *   exactement le défaut du badge « Illegal » que cette checklist avait remplacé.
 */

/** Le seuil du §3.2. Il doit rester identique à celui de `app.css`. */
const MEDIUM = 1200;

let shell = null;
let offcanvas = null;
let current = null;

/**
 * Le palier, calculé **à chaque appel** plutôt que retenu depuis une `MediaQueryList` créée
 * au chargement du module : un module qui interroge la fenêtre au moment où il est importé
 * dépend de l'ordre des imports, et son comportement devient impossible à éprouver autrement
 * qu'en redimensionnant une vraie fenêtre. Ici, un `resize` suffit à rejouer la décision.
 */
function measure() {
    return window.innerWidth >= MEDIUM ? 'wide' : 'compact';
}

export function install(root) {
    shell = root;
    mountDrawer();
    apply();

    // `apply()` sort immédiatement quand le palier n'a pas changé : écouter chaque `resize`
    // ne coûte donc qu'une comparaison d'entiers, et ne rate aucun franchissement.
    window.addEventListener('resize', apply);

    shell.querySelector('[data-drawer-toggle]').addEventListener('click', () => offcanvas.show());

    shell.querySelector('[data-tabs]').addEventListener('click', (event) => {
        const tab = event.target.closest('[data-tab]');
        if (tab) {
            select(tab.dataset.tab);
        }
    });
}

/** Le palier courant, pour que l'appelant sache dans quelle disposition il est. */
export function tier() {
    return current;
}

/**
 * Referme le tiroir.
 *
 * Utilisé quand une action **du** tiroir désigne quelque chose **de la page** — « voir les
 * cartes concernées » d'une ligne de la checklist. Sans ça, le défilement se ferait derrière
 * le voile de l'offcanvas, sur des cartes que personne ne verrait bouger.
 */
export function closeDrawer() {
    offcanvas?.hide();
}

function apply() {
    const next = measure();
    if (next === current) {
        return;
    }

    current = next;
    shell.dataset.tier = next;
    shell.querySelector('[data-tabs]').hidden = next !== 'compact';

    if (next === 'compact') {
        select(activeTab() || 'catalog');
    } else {
        // Hors du mode onglets, les deux panneaux restants sont visibles ensemble : c'est
        // tout l'intérêt d'avoir la place.
        shell.querySelectorAll('[data-panel]').forEach((panel) => {
            panel.hidden = false;
        });
    }
}

function select(name) {
    shell.querySelectorAll('[data-panel]').forEach((panel) => {
        panel.hidden = panel.dataset.panel !== name;
    });

    shell.querySelectorAll('[data-tab]').forEach((tab) => {
        tab.setAttribute('aria-selected', tab.dataset.tab === name ? 'true' : 'false');
        tab.classList.toggle('rb-brackets--active', tab.dataset.tab === name);
    });
}

function activeTab() {
    return shell.querySelector('[data-tab][aria-selected="true"]')?.dataset.tab;
}

/**
 * Construit l'offcanvas **une fois**, au démarrage, et y déplace le tiroir rendu par Twig.
 *
 * Construit au démarrage et non à la demande, contrairement à la version précédente : le
 * tiroir n'est plus une adaptation à une largeur particulière mais le seul logement de son
 * contenu, donc il n'y a plus de cas où il ne servira pas.
 *
 * Le contenu, lui, reste du HTML rendu par le serveur : ce module déplace un nœud, il n'en
 * fabrique aucun — c'est la même règle qui met les gabarits de vignette dans le Twig.
 */
function mountDrawer() {
    const element = document.createElement('div');
    element.className = 'offcanvas offcanvas-end';
    element.tabIndex = -1;
    element.setAttribute('aria-label', 'Deck status');
    element.style.setProperty('--bs-offcanvas-width', '420px');

    const header = document.createElement('div');
    header.className = 'offcanvas-header';
    const title = document.createElement('h2');
    title.className = 'rb-hud-title';
    title.textContent = 'Deck status';
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn-close';
    close.setAttribute('data-bs-dismiss', 'offcanvas');
    close.setAttribute('aria-label', 'Close');
    header.append(title, close);

    const body = document.createElement('div');
    body.className = 'offcanvas-body';

    const drawer = shell.querySelector('[data-drawer]');
    drawer.hidden = false;
    body.appendChild(drawer);

    element.append(header, body);
    document.body.appendChild(element);

    offcanvas = new bootstrap.Offcanvas(element);

    // `aria-expanded` suivi à la main : la bascule ouvre l'offcanvas par l'API JS et non par
    // `data-bs-toggle`, donc Bootstrap ne synchronise rien pour nous.
    const toggle = shell.querySelector('[data-drawer-toggle]');
    element.addEventListener('shown.bs.offcanvas', () => toggle.setAttribute('aria-expanded', 'true'));
    element.addEventListener('hidden.bs.offcanvas', () => toggle.setAttribute('aria-expanded', 'false'));
}

/**
 * Met à jour les compteurs des onglets et l'état porté par la bascule.
 *
 * Un onglet fermé cache son contenu **et** le fait qu'il a quelque chose à dire : le
 * compteur répare la seconde moitié. La bascule du tiroir a le même problème en pire, parce
 * qu'elle cache deux panneaux — elle affiche donc les deux verdicts, légalité d'abord :
 * `✕ Illegal (2) · ! Analysis`. Un deck illégal ou une analyse périmée se voient **sans
 * ouvrir le tiroir**, sinon le ranger reviendrait à le taire.
 *
 * Glyphe **et** mot (§17-2) : `✕`/`✓` accompagnent « Illegal »/« Legal », ils ne les
 * remplacent pas, et le rail rouge n'est jamais le seul porteur de l'échec.
 */
export function refresh(state) {
    if (!shell) {
        return;
    }

    const cards = (state.deck?.groups || []).reduce((total, group) => total + group.count, 0);

    set('catalog', state.catalog ? state.catalog.filtered : '—');
    set('deck', state.deck ? cards : '—');

    const toggle = shell.querySelector('[data-drawer-toggle]');
    const failing = (state.deck?.legality?.checks || []).filter((c) => c.status === 'fail').length;

    toggle.textContent = state.deck
        ? `${legalityLabel(failing)} · ${analysisLabel(state.analysis)}`
        : 'Deck status';

    // Le rail est un **rappel** de ce que le libellé dit déjà — §2.3 interdit un fond
    // `--rb-danger` sous du contenu, et §17-2 interdit la couleur comme seul signal.
    toggle.classList.toggle('rb-rail', failing > 0);
    toggle.classList.toggle('rb-rail--danger', failing > 0);
}

function legalityLabel(failing) {
    return failing > 0 ? `✕ Illegal (${failing})` : '✓ Legal';
}

function analysisLabel(analysis) {
    if (!analysis) {
        return '— Analysis';
    }

    return analysis.stale === true ? '! Analysis outdated' : '✓ Analysis';
}

function set(name, value) {
    const node = shell.querySelector(`[data-tab-count="${name}"]`);
    if (node) {
        node.textContent = value;
    }
}
