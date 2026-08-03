/*
 * Les trois paliers de largeur du §3.2, et rien de plus.
 *
 *   ≥ 1600 px   trois colonnes : catalogue · deck · analyse
 *   1200–1600   deux colonnes, l'analyse passe en offcanvas ouvert par un bouton qui
 *               **porte son état** — sinon on oublie qu'elle existe, et pire, qu'elle est
 *               périmée
 *   < 1200      colonne unique et onglets **fixes**, jamais un carrousel (§9.4)
 *
 * Le point de conception : **le panneau d'analyse est déplacé, jamais reconstruit.** Le
 * recréer à chaque franchissement de palier lui ferait perdre son état — et surtout, il
 * repartirait de zéro pendant qu'on redimensionne, ce qui ferait clignoter des chiffres
 * qui n'ont pas changé.
 */

/** Les deux seuils du §3.2. Ils doivent rester identiques à ceux de `app.css`. */
const WIDE = 1600;

const MEDIUM = 1200;

let shell = null;
let offcanvas = null;
let offcanvasBody = null;
let current = null;

/**
 * Le palier, calculé **à chaque appel** plutôt que retenu depuis deux `MediaQueryList`
 * créées au chargement du module.
 *
 * Deux raisons, et la seconde est la vraie : un module qui interroge la fenêtre au moment
 * où il est importé dépend de l'ordre des imports, et surtout son comportement devient
 * impossible à éprouver autrement qu'en redimensionnant une vraie fenêtre — ce que tous les
 * environnements ne permettent pas. Ici, un `resize` suffit à rejouer la décision.
 */
function measure() {
    const width = window.innerWidth;

    return width >= WIDE ? 'wide' : (width >= MEDIUM ? 'medium' : 'compact');
}

export function install(root) {
    shell = root;
    apply();

    // `apply()` sort immédiatement quand le palier n'a pas changé : écouter chaque `resize`
    // ne coûte donc qu'une comparaison d'entiers, et ne rate aucun franchissement.
    window.addEventListener('resize', apply);

    shell.querySelector('[data-analysis-toggle]').addEventListener('click', () => {
        ensureOffcanvas().show();
    });

    shell.querySelector('[data-tabs]').addEventListener('click', (event) => {
        const tab = event.target.closest('[data-tab]');
        if (tab) {
            select(tab.dataset.tab);
        }
    });
}

/** Le palier courant, pour que l'appelant sache s'il doit afficher la bascule. */
export function tier() {
    return current;
}

function apply() {
    const next = measure();
    if (next === current) {
        return;
    }

    current = next;
    shell.dataset.tier = next;

    const host = shell.querySelector('[data-analysis-host]');
    const column = shell.querySelector('[data-panel="analysis"]');
    // Cherché depuis le **document** et non depuis le shell : l'offcanvas est attaché au
    // `<body>`, donc dès le premier passage en tranche médiane le panneau sort du shell et
    // `shell.querySelector` renvoie `null`. Le `appendChild(null)` qui suivait levait, et
    // toute la fin de `apply()` — bascule, onglets, visibilité — ne s'exécutait plus : la
    // disposition restait bloquée sur le palier précédent sans rien signaler.
    const analysis = document.querySelector('[data-analysis]');

    // En tranche médiane, le conteneur va dans l'offcanvas ; ailleurs il revient dans sa
    // colonne. `appendChild` déplace le nœud existant, il n'en crée pas un second.
    if (next === 'medium') {
        ensureOffcanvas();
        offcanvasBody.appendChild(analysis);
        column.hidden = true;
    } else {
        host.appendChild(analysis);
        column.hidden = false;
        offcanvas?.hide();
    }

    shell.querySelector('[data-analysis-toggle]').hidden = next !== 'medium';
    shell.querySelector('[data-tabs]').hidden = next !== 'compact';

    if (next === 'compact') {
        select(activeTab() || 'catalog');
    } else {
        // Hors du mode onglets, tous les panneaux sont visibles en même temps : c'est tout
        // l'intérêt d'avoir la place.
        shell.querySelectorAll('[data-panel]').forEach((panel) => {
            panel.hidden = panel.dataset.panel === 'analysis' && next === 'medium';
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
 * L'offcanvas d'analyse, construit à la demande.
 *
 * Il n'existe que si quelqu'un atteint la tranche médiane : le construire au démarrage
 * ajouterait un panneau invisible au DOM de tous les écrans larges.
 */
function ensureOffcanvas() {
    if (offcanvas) {
        return offcanvas;
    }

    const element = document.createElement('div');
    element.className = 'offcanvas offcanvas-end';
    element.tabIndex = -1;
    element.setAttribute('aria-label', 'Analysis');
    element.style.setProperty('--bs-offcanvas-width', '420px');

    const header = document.createElement('div');
    header.className = 'offcanvas-header';
    const title = document.createElement('h2');
    title.className = 'rb-hud-title';
    title.textContent = 'Analysis';
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn-close';
    close.setAttribute('data-bs-dismiss', 'offcanvas');
    close.setAttribute('aria-label', 'Close');
    header.append(title, close);

    offcanvasBody = document.createElement('div');
    offcanvasBody.className = 'offcanvas-body';

    element.append(header, offcanvasBody);
    document.body.appendChild(element);

    offcanvas = new bootstrap.Offcanvas(element);

    return offcanvas;
}

/**
 * Met à jour les compteurs des onglets et l'état porté par la bascule.
 *
 * Un onglet fermé cache son contenu **et** le fait qu'il a quelque chose à dire : le
 * compteur est ce qui répare la seconde moitié. Même raison pour la bascule, qui affiche
 * `à jour` ou `périmée` — une analyse périmée dont on ne voit pas l'onglet est une analyse
 * qu'on croit à jour.
 */
export function refresh(state) {
    if (!shell) {
        return;
    }

    const cards = (state.deck?.groups || []).reduce((total, group) => total + group.count, 0);
    const stale = state.analysis?.stale === true;

    set('catalog', state.catalog ? state.catalog.filtered : '—');
    set('deck', state.deck ? cards : '—');
    set('analysis', state.analysis ? (stale ? '!' : '✓') : '—');

    const toggle = shell.querySelector('[data-analysis-toggle]');
    toggle.textContent = state.analysis
        ? (stale ? '● Analysis outdated' : '● Analysis up to date')
        : 'Analysis';
}

function set(name, value) {
    const node = shell.querySelector(`[data-tab-count="${name}"]`);
    if (node) {
        node.textContent = value;
    }
}
