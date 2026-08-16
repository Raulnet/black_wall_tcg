/*
 * `PlayerHand` — une main de cartes en éventail.
 *
 * Module GÉNÉRIQUE : il ne connaît ni Riftbound, ni le plateau, ni la forme d'une carte. Il
 * reçoit une liste de données opaques et une fonction qui sait en rendre une, et il place le
 * résultat. C'est ce qui permet au moteur de le réutiliser pour un autre jeu — la seule
 * chose qu'il impose est la classe `.rb-bd-hand__card` sur ce qu'il positionne.
 *
 * Trois responsabilités, délibérément séparées :
 *
 *   1. `fanPositions()`  — le CALCUL des positions. Fonction pure : des nombres entrent,
 *      des nombres sortent. Aucun DOM, donc vérifiable sans navigateur.
 *   2. `reconcileKeys()` — le CALCUL de ce qui change entre deux mains. Pure aussi, et pour
 *      la même raison : c'est elle qui garantit qu'un rendu ne rejoue rien.
 *   3. `PlayerHand`      — le RENDU. Il applique les positions par variables CSS et laisse
 *      la feuille de style composer le `transform`.
 *
 * <a id="rendu-stable"></a>
 * ## LE RENDU EST STABLE — une carte qui reste garde son NŒUD
 *
 * Défaut constaté en navigateur par Raulnet le 2026-08-16 : à chaque pas de la boucle
 * d'`advance` — donc cinq fois entre l'Awaken Phase et la Main Phase —, l'éventail se
 * **redéployait**. La cause n'était pas une animation d'entrée mais la reconstruction :
 * `render()` faisait `root.textContent = ''` et recréait tout, si bien qu'une carte présente
 * depuis dix états était, à l'écran, une carte qui venait d'arriver.
 *
 * Le mécanisme exact vaut d'être écrit, parce qu'il n'est pas celui qu'on suppose. Un nœud
 * fraîchement inséré ne transitionne pas — il n'a pas d'état « avant ». Mais `layout()` appelle
 * `getComputedStyle()` **après** l'insertion, ce qui force un calcul de style : les cartes
 * acquièrent alors leur transform par défaut (`--x` absent, donc empilées au centre), et
 * l'écriture des variables qui suit devient un vrai changement, donc une transition. Le
 * redéploiement était la conséquence d'une mesure, pas d'une règle de style.
 *
 * Depuis, `render()` **réconcilie** : les nœuds sont clefés (`keyOf`), ceux qui restent sont
 * gardés tels quels, les partis sont détachés et les arrivants créés. Trois conséquences, et
 * les trois sont voulues :
 *
 *  - une carte déjà là ne rejoue rien. Si l'éventail change de forme (une carte de plus), elle
 *    **glisse** vers sa nouvelle place — une transition qui décrit ce qui s'est passé ;
 *  - une carte qui ARRIVE joue son entrée, par le même mécanisme qu'avant : c'est le seul nœud
 *    neuf, donc le seul qui parte du centre ;
 *  - une carte qui PART disparaît. Sans animation de sortie : le composant n'en a aucune, et en
 *    inventer une ici serait du design écrit dans un module de placement.
 *
 * **La clef identifie le CONTENU rendu**, et c'est ce qui rend la réutilisation sûre : un
 * `instanceId` nomme un exemplaire de carte, donc son illustration et son nom ne changent pas
 * sous lui. Le jour où un nœud de main devrait refléter un état qui bouge, la clef devra le
 * porter — sinon un nœud gardé afficherait l'ancienne valeur, en silence.
 *
 * **L'interaction clavier n'est plus ici.** Espace ne range pas « les mains » mais tous les
 * overlays qui recouvrent le plateau — les deux mains ET le bandeau du tour —, donc le geste
 * appartient à la vue qui les connaît tous, pas au composant de main. Le garder ici aurait fait
 * d'un composant de main le propriétaire d'une touche qui cache le composant du voisin.
 *
 * Le calcul lit ses réglages dans les variables CSS de la main (`--hand-*`). Il n'y a donc
 * qu'UNE source de vérité : changer `--hand-max-rotation` dans la feuille de style change
 * l'éventail, sans toucher au JavaScript.
 */

/**
 * Les positions d'un éventail, une par carte.
 *
 * Le repère est le centre de la main. `offset` est la distance signée d'une carte à ce
 * centre, en nombre de cartes — c'est la seule grandeur dont tout le reste dérive, et c'est
 * ce qui rend le résultat correct pour n'importe quel nombre de cartes sans cas particulier.
 *
 * @param {number} count
 * @param {{cardWidth:number, overlap:number, maxRotation:number, angleStep:number,
 *          arc:number, available:number, inverted:boolean}} options
 * @returns {Array<{x:number, y:number, rot:number, z:number}>}
 */
export function fanPositions(count, options) {
    if (count <= 0) {
        return [];
    }

    const { cardWidth, overlap, maxRotation, angleStep, arc, available, inverted } = options;
    const center = (count - 1) / 2;
    const sign = inverted ? -1 : 1;

    /* L'ouverture de l'éventail grandit avec le nombre de cartes, PUIS plafonne. Une main de
       trois cartes s'ouvre à peine, une main de douze reste dans `--hand-max-rotation` : le
       pas par carte est le plus petit des deux, ce qui évite d'écrire un cas par palier. */
    const step = center === 0 ? 0 : Math.min(angleStep, maxRotation / center);

    /* L'espacement au repos est la largeur de carte moins le recouvrement. S'il ne rentre
       pas, il se resserre pour tenir dans la largeur disponible — la main ne déborde jamais.
       Le plancher garde toujours un bandeau de carte visible : au-delà, une main cesse de
       dire ce qu'elle contient, exactement comme les zones `*` du plateau. */
    const resting = cardWidth - overlap;
    const floor = cardWidth * 0.16;
    const fitting = count > 1 ? (available - cardWidth) / (count - 1) : resting;
    const spacing = Math.max(floor, Math.min(resting, fitting));

    return Array.from({ length: count }, (unused, index) => {
        const offset = index - center;
        // Normalisé : -1 au bord gauche, +1 au bord droit, 0 au centre.
        const t = center === 0 ? 0 : offset / center;

        return {
            x: offset * spacing,
            // Parabole : le creux de l'arc est nul au centre et maximal aux extrémités.
            // Les cartes du bord descendent (main du bas) ou montent (main d'en face).
            y: sign * arc * t * t,
            rot: sign * offset * step,
            // L'ordre de pose : chaque carte passe devant la précédente, comme un vrai
            // éventail tenu en main.
            z: index,
        };
    });
}

/**
 * Ce qui change entre deux mains — **et surtout ce qui ne change pas**.
 *
 * Fonction pure : deux listes de clefs entrent, trois listes sortent. Aucun DOM, donc éprouvable
 * sans navigateur (`tests/js/unit/hand-reconcile.test.js`), ce qui est le point — la garantie de
 * cette tranche est une propriété de comparaison, pas un effet visuel qu'on croit voir.
 *
 * `kept` est nommé bien que `render()` n'en fasse rien, et c'est délibéré à deux titres : un plan
 * qui ne dirait que ce qui bouge ne se relit pas, et c'est **lui** qu'un test doit constater. Ce
 * que cette fonction promet est précisément qu'une carte présente des deux côtés n'est ni retirée
 * ni ajoutée — donc que son nœud survit, donc qu'elle ne rejoue rien.
 *
 * L'ordre est celui de la main d'ARRIVÉE pour `kept` et `added` (c'est l'ordre dans lequel le
 * rendu pose les nœuds) et celui de la main de DÉPART pour `removed` (elle n'existe plus ailleurs).
 *
 * @param   {Array<string>} previous les clefs rendues, dans l'ordre où elles le sont
 * @param   {Array<string>} next     les clefs demandées
 * @returns {{kept: Array<string>, added: Array<string>, removed: Array<string>}}
 */
export function reconcileKeys(previous, next) {
    const before = new Set(previous);
    const after = new Set(next);

    return {
        kept: next.filter((key) => before.has(key)),
        added: next.filter((key) => !before.has(key)),
        removed: previous.filter((key) => !after.has(key)),
    };
}

/**
 * La clef par défaut : le RANG.
 *
 * C'est la bonne réponse pour une main de dos — deux cartes face cachée sont interchangeables,
 * donc passer de quatre à cinq dos doit garder quatre nœuds et en ajouter un. Une main dont les
 * cartes sont décrites donne la sienne (`keyOf`), et c'est au module qui connaît le jeu de dire
 * ce qui identifie une carte : celui-ci n'a jamais entendu parler d'`instanceId`.
 */
const byIndex = (card, index) => `#${index}`;

/** Lit un réglage dans les variables CSS de la main — une seule source de vérité. */
function readSetting(styles, name, fallback) {
    const value = Number.parseFloat(styles.getPropertyValue(name));

    return Number.isFinite(value) ? value : fallback;
}

export class PlayerHand {
    /**
     * @param {HTMLElement} root
     * @param {{renderCard: (card: unknown, index: number, hand: PlayerHand) => HTMLElement,
     *          keyOf?: (card: unknown, index: number) => string,
     *          interactive?: boolean, inverted?: boolean, revealed?: boolean}} options
     */
    constructor(root, { renderCard, keyOf = byIndex, interactive = false, inverted = false, revealed = true }) {
        this.root = root;
        this.renderCard = renderCard;
        this.keyOf = keyOf;
        this.inverted = inverted;
        this.revealed = revealed;
        this.cards = [];
        /* Les nœuds rendus, par clef. C'est la mémoire qui rend le rendu stable — voir
           « [le rendu est stable](#rendu-stable) ». Un `Map` et non un attribut lu dans le DOM :
           l'ordre d'insertion y est garanti, donc `[...this.nodes.keys()]` EST la main précédente
           telle qu'elle est affichée. */
        this.nodes = new Map();

        this.root.classList.add('rb-bd-hand');
        this.root.classList.toggle('rb-bd-hand--interactive', interactive);

        // Une seule mesure par trame, quel que soit le nombre d'événements : la largeur
        // disponible n'a de valeur qu'une fois la mise en page faite.
        this.scheduled = false;
        this.onResize = () => this.schedule();
        window.addEventListener('resize', this.onResize);
    }

    /** Les DONNÉES. Rien n'est rendu tant qu'on n'a pas dit ce que la main contient. */
    setCards(cards) {
        this.cards = [...cards];
        this.render();
    }

    /**
     * Montrer ou cacher les faces. Utile en débogage et en mode spectateur : la main adverse
     * est cachée par la règle (108.7, 128), pas par une limite technique.
     */
    setRevealed(revealed) {
        this.revealed = revealed;
        this.render();
    }

    /**
     * Le RENDU — **réconcilié, jamais reconstruit**.
     *
     * Voir « [le rendu est stable](#rendu-stable) » pour le pourquoi et pour le défaut que ça
     * corrige. Ce qui se lit ici est l'ordre des trois gestes, et il compte :
     *
     *  1. **détacher les partis d'abord**, sinon les rangs de l'étape 3 seraient calculés sur une
     *     liste d'enfants qui contient encore des cartes qui n'y sont plus ;
     *  2. **réutiliser ou créer**, une carte à la fois. Un nœud réutilisé n'est pas retouché — ni
     *     recréé, ni re-rendu : c'est exactement ce qui fait qu'il ne rejoue rien ;
     *  3. **remettre dans l'ordre**, et seulement quand il le faut. Le contrôle `current !== node`
     *     n'est pas une optimisation : `insertBefore` sur un nœud déjà placé le DÉTACHE et le
     *     réinsère, ce qui relance ses transitions — le bougé qu'on vient de supprimer. Dans le
     *     cas courant (une carte piochée s'ajoute au bout), aucun nœud ne bouge.
     */
    render() {
        const keys = this.cards.map((card, index) => this.keyOf(card, index));
        const { added, removed } = reconcileKeys([...this.nodes.keys()], keys);

        for (const key of removed) {
            this.nodes.get(key)?.remove();
            this.nodes.delete(key);
        }

        const arriving = new Set(added);
        const rendered = new Map();

        keys.forEach((key, index) => {
            const node = arriving.has(key)
                ? this.create(this.cards[index], index)
                : this.nodes.get(key);

            // Le rang est la seule chose qu'un nœud gardé se voit réécrire : il dit sa place dans
            // la main, et la place, elle, a le droit de changer.
            node.dataset.handIndex = String(index);

            const current = this.root.children[index];
            if (current !== node) {
                this.root.insertBefore(node, current ?? null);
            }

            rendered.set(key, node);
        });

        // Rebâtie dans l'ordre de la main, et pas mise à jour en place : c'est ce qui garde vraie
        // la phrase dont le prochain rendu dépend — « `[...this.nodes.keys()]` est la main
        // précédente telle qu'elle est affichée ».
        this.nodes = rendered;

        this.layout();
    }

    /**
     * Un nœud neuf. Le seul endroit qui en fabrique, donc le seul qui puisse en faire jouer un.
     *
     * **Les clefs sont uniques par construction** des deux côtés — un `instanceId` nomme un
     * exemplaire, un rang nomme une place — et rien ne le vérifie ici : un doublon serait un défaut
     * de l'appelant, pas un cas à absorber par un rendu qui inventerait une désambiguïsation.
     */
    create(card, index) {
        const node = this.renderCard(card, index, this);
        node.classList.add('rb-bd-hand__card');

        return node;
    }

    /** Applique les positions. Le CSS compose le `transform` à partir de ces variables. */
    layout() {
        const styles = getComputedStyle(this.root);
        const positions = fanPositions(this.cards.length, {
            cardWidth: readSetting(styles, '--hand-card-width', 94),
            overlap: readSetting(styles, '--hand-overlap', 40),
            maxRotation: readSetting(styles, '--hand-max-rotation', 16),
            angleStep: readSetting(styles, '--hand-angle-step', 5),
            arc: readSetting(styles, '--hand-arc', 18),
            available: this.root.clientWidth,
            inverted: this.inverted,
        });

        positions.forEach((position, index) => {
            const node = this.root.children[index];
            if (!node) {
                return;
            }
            node.style.setProperty('--x', `${position.x.toFixed(2)}px`);
            node.style.setProperty('--y', `${position.y.toFixed(2)}px`);
            node.style.setProperty('--rot', `${position.rot.toFixed(2)}deg`);
            node.style.setProperty('--z', String(position.z));
        });
    }

    schedule() {
        if (this.scheduled) {
            return;
        }
        this.scheduled = true;
        requestAnimationFrame(() => {
            this.scheduled = false;
            this.layout();
        });
    }

    destroy() {
        window.removeEventListener('resize', this.onResize);
    }
}

