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
 *
 * C'est aussi pourquoi la **vue Analyse** du panneau Deck est réalisée ici et pas ailleurs :
 * elle est un placement de plus du même nœud, dans une colonne plus large. Un module qui
 * aurait rendu l'analyse une seconde fois dans le panneau Deck aurait produit deux vues
 * divergeant dès la première mutation, et deux jeux d'identifiants dans le même document.
 *
 * Le placement dépend donc de **deux** entrées, le palier et la vue, et d'elles seules.
 */

/** Les deux seuils du §3.2. Ils doivent rester identiques à ceux de `app.css`. */
const WIDE = 1600;

const MEDIUM = 1200;

let shell = null;
let offcanvas = null;
let offcanvasBody = null;
let current = null;
/** La vue du panneau Deck retenue au dernier placement, pour la même raison que `current`. */
let currentView = 'list';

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

/**
 * Rejoue le placement pour une vue du panneau Deck, et **répond si l'analyse a bien été
 * placée dans la colonne Deck**.
 *
 * Cette réponse est ce qui empêche une colonne vide : sous 1200 px la vue Analyse ne
 * s'applique pas (les onglets ont déjà le nœud), et un appelant qui aurait masqué les cartes
 * sur la seule foi de `deckView === 'analysis'` n'aurait plus rien affiché du tout. La
 * question « où est le panneau » n'a qu'un propriétaire, et c'est lui qui répond.
 *
 * Appelée à chaque rendu plutôt qu'au seul changement de vue : `apply()` sort immédiatement
 * quand rien n'a bougé, et l'appelant n'a donc pas à savoir si la vue vient de changer — une
 * connaissance qu'il aurait fallu maintenir en double.
 */
export function place(view) {
    if (shell) {
        apply(view);
    }

    return inlined();
}

/**
 * L'analyse occupe-t-elle la colonne Deck en ce moment ?
 *
 * Pas exportée : `place()` renvoie déjà la réponse, et une seconde porte d'entrée sur le même
 * état inviterait un appelant à la lire sans avoir rejoué le placement.
 */
function inlined() {
    return currentView === 'analysis' && current !== 'compact';
}

function apply(view = currentView) {
    const next = measure();
    // Sortir tôt quand **ni** le palier **ni** la vue n'ont bougé : `resize` se déclenche des
    // dizaines de fois par geste, et déplacer un nœud pour rien fait perdre le focus qu'il
    // contient.
    if (next === current && view === currentView) {
        return;
    }

    current = next;
    currentView = view;
    shell.dataset.tier = next;
    shell.dataset.deckview = view;

    const host = shell.querySelector('[data-analysis-host]');
    const column = shell.querySelector('[data-panel="analysis"]');
    // Cherché depuis le **document** et non depuis le shell : l'offcanvas est attaché au
    // `<body>`, donc dès le premier passage en tranche médiane le panneau sort du shell et
    // `shell.querySelector` renvoie `null`. Le `appendChild(null)` qui suivait levait, et
    // toute la fin de `apply()` — bascule, onglets, visibilité — ne s'exécutait plus : la
    // disposition restait bloquée sur le palier précédent sans rien signaler.
    const analysis = document.querySelector('[data-analysis]');

    const inline = shell.querySelector('[data-analysis-inline]');
    // La vue Analyse ne s'offre pas en tranche compacte : les onglets fixes y donnent déjà
    // une analyse pleine largeur, et lui prendre le nœud viderait l'onglet Analyse.
    const inlineHere = inlined();

    // `appendChild` déplace le nœud existant, il n'en crée pas un second. Trois destinations
    // possibles, une seule à la fois : la colonne Deck (vue Analyse), l'offcanvas (tranche
    // médiane), ou sa propre colonne.
    if (inlineHere) {
        inline.appendChild(analysis);
        column.hidden = true;
        offcanvas?.hide();
    } else if (next === 'medium') {
        ensureOffcanvas();
        offcanvasBody.appendChild(analysis);
        column.hidden = true;
    } else {
        host.appendChild(analysis);
        column.hidden = false;
        offcanvas?.hide();
    }

    inline.hidden = !inlineHere;
    // En vue Analyse le panneau est déjà sous les yeux : proposer de l'ouvrir en tiroir
    // afficherait un bouton qui ne ferait rien de visible.
    shell.querySelector('[data-analysis-toggle]').hidden = next !== 'medium' || inlineHere;
    shell.querySelector('[data-deckview-analysis]').hidden = next === 'compact';
    shell.querySelector('[data-tabs]').hidden = next !== 'compact';

    if (next === 'compact') {
        select(activeTab() || 'catalog');
    } else {
        // Hors du mode onglets, tous les panneaux sont visibles en même temps : c'est tout
        // l'intérêt d'avoir la place.
        shell.querySelectorAll('[data-panel]').forEach((panel) => {
            panel.hidden = panel.dataset.panel === 'analysis' && (next === 'medium' || inlineHere);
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
