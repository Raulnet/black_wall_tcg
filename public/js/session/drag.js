/*
 * POSER UNE CARTE (353 + 355.2) — le premier geste de cet écran qui fasse QUITTER la main à une
 * carte, et le premier qui soit un glisser-déposer.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Sous-tranche 5.2 de la task-19, et sa forme est une décision de Raulnet écrite mot
 * pour mot : « pour jouer la carte depuis la main : un drag and drop, pas de modale ». On prend la
 * carte, on la pose, l'annonce et le choix de Location se font ensemble — ce que la règle décrit,
 * la 355.2 étant l'étape 2 du Process of Play, faite à l'annonce.
 *
 * <a id="la-regle"></a>
 * ## Ce que la 355.2 offre, et à qui
 *
 * ```
 * 355.2.   For Units, choose a valid Location where that Unit will enter upon being Played.
 * 355.2.a. By default, valid Locations include the controller's Base or a Battlefield the
 *          controller controls.
 * ```
 *
 * « *For Units* » : un sort n'entre nulle part — la 359.3.d l'envoie au Trash en résolvant — donc
 * son action ne porte **aucune** destination (`RiftboundTurnActions` `#deux-formes`). C'est la seule
 * chose que la règle impose à la forme de l'identifiant, et c'est tout ce que ce module en sait.
 *
 * <a id="la-case-compose"></a>
 * ## L'identifiant est COMPOSÉ depuis la case où la carte tombe, et de rien d'autre
 *
 * | Où elle tombe | Ce qui part | Règle |
 * |---|---|---|
 * | la Base du spectateur | `play:{instance}:base` | 353 + 355.2.a |
 * | un Battlefield, quel qu'il soit | `play:{instance}:battlefield:{N}` | 353 + 355.2.a |
 * | **l'aire** — l'aire de jeu, hors de toute Location nommée | `play:{instance}` | 353, 359.3 |
 * | **n'importe quelle case**, pour une carte que l'offre joue SANS Location (un sort) | `play:{instance}` | 355.2, 355.8 |
 * | **la case Hidden** d'un Battlefield, quand la carte y est CACHABLE | `hide:{instance}:battlefield:{N}` | 421, 811.1.b |
 *
 * <a id="la-case-hidden-est-un-second-verbe"></a>
 * **La case Hidden est la seule cible qui lise l'offre, et c'est parce qu'elle change le VERBE.**
 * Elle est posée DANS la bande du Battlefield : un dépôt sur elle composerait `hide:` là où le
 * joueur visait peut-être `play:` vers le même lieu. Elle ne devient donc une cible qu'au glissé
 * d'une carte dont `gestures` porte un `hide` vers CE lieu (`hidden.js` `hideDestinations()`) ;
 * pour toute autre carte, le dépôt sur la case tombe sur la bande qui la porte, et compose le
 * `play:` qu'il composait avant elle. Lire le verbe dans l'offre n'est pas décider la légalité :
 * c'est refuser de deviner lequel des deux gestes d'une même case le joueur voulait.
 *
 * <a id="un-sort-na-pas-de-case"></a>
 * **Un sort OFFERT n'a pas de case, et c'est le serveur qui le nomme** (task-178, entrée 2). La
 * 355.2 ne donne une Location qu'aux permanents ; un sort glissé sur une case la désigne pour le
 * joueur, jamais pour la règle — son ciblage (355.8) vient après, par la question servie. Le
 * serveur sert dans `gestures` de la carte de main une entrée `play` offerte **sans**
 * `destination` exactement quand l'offre l'annonce sans Location (`RiftboundSeatGestures`
 * `offered()`), donc un dépôt de cette carte compose `play:{instance}` **quelle que soit la case**
 * (`unlocatedPlay()`). Le front ne lit pas le type de la carte : il lit ce que l'offre dit.
 * Pendant un Showdown, `play:{instance}:battlefield:0` était refusé et rien ne se retentait — la
 * session 303 a perdu sa Reaction (Gust) sur ce refus.
 *
 * **Pour toute autre carte, le front ne sait pas si elle est une unité ou un sort, et il n'a pas à
 * le savoir.** Une unité posée dans l'aire, une carte que l'offre ne porte pas, une unité posée sur
 * un Battlefield que le spectateur ne contrôle pas : le moteur refuse (`422`, code fermé, règle) et
 * le refus s'affiche dans la boîte du plateau, exactement comme une rune tapée hors de son tour à
 * la tranche 4. C'est le renversement que `mulligan.js` `#composer-nest-pas-decider` a écrit une
 * fois pour tout ce dossier : **chercher, c'est filtrer**, et un geste qui ne part pas parce qu'il
 * n'a rien trouvé applique la règle par la bande sans jamais laisser le moteur la dire. **Un dépôt
 * compose UN identifiant et n'en retente aucun autre** : un geste est composé juste, ou il revient
 * refusé.
 *
 * <a id="ce-quil-ne-fait-pas"></a>
 * ## Ce qu'il ne fait pas — et c'est le critère de recette
 *
 *  - **il ne lit pas `legalActions`.** Pas une ligne de ce dossier ne nomme ce champ. L'ancien
 *    module (`session-drag.js`, supprimé le 2026-08-16) en tirait les cases à allumer *et* la
 *    saisissabilité de chaque carte : une carte que le serveur n'offrait pas ne se prenait même
 *    pas, donc le joueur ne lisait jamais pourquoi ;
 *  - **toutes les cartes de la main sont glissables**, y compris celles que la projection dit
 *    `unplayable`. Le rendu de cette raison est un autre chantier
 *    (`src/Plugin/Riftbound/.agent/plateau.md#pourquoi-pas-jouable`) et il n'a pas à passer par un geste qu'on retire ;
 *  - **il ne regarde ni la phase, ni le tour, ni le contrôleur d'un Battlefield.** La 355.2.a
 *    (« *a Battlefield the controller controls* ») est une règle, donc elle est au moteur : les
 *    trois cases s'allument toutes, parce que « ici, un dépôt compose un identifiant » n'est pas
 *    « ici, ce dépôt est légal » ;
 *  - **il ne touche pas la main d'en face.** Ce n'est pas une règle qu'il applique mais un
 *    **rendu** : la projection ne décrit que la main du spectateur (108.7, 128), donc ses cartes
 *    n'ont pas d'`instanceId` et rien à glisser. `viewerSeat` est SERVI par le serveur plutôt que
 *    deviné — la moitié basse du plateau est le siège 0, pas « le joueur » ;
 *  - **il ne repeint pas le plateau.** La réponse de `POST /action` porte pourtant une projection
 *    complète ; `GET /state` reste le seul chemin, comme pour la boucle, la modale, la 305 et les
 *    runes ;
 *  - **il ne s'occupe pas du paiement.** Depuis la sous-tranche 5.1.2, une carte posée avec un pool
 *    suffisant part en un pas, et posée trop tôt elle reste Pending — le moteur attend alors les
 *    taps de la tranche 4 et achève le play tout seul. Ce module envoie le `play:` et rien de plus.
 *
 * <a id="natif"></a>
 * ## Le glissé est NATIF (HTML5), et ce n'est pas un défaut de réflexion
 *
 * Deux techniques étaient possibles — le drag natif (`draggable`, `dragstart`/`dragover`/`drop`) ou
 * un glissé bâti sur les Pointer Events. Le natif est retenu pour trois raisons **déjà écrites dans
 * le dépôt**, aucune n'étant une préférence :
 *
 *  1. **le CSS conservé le désigne.** `rb-bd-drop.css` sélectionne `.rb-bd-hand [draggable='true']`
 *     pour son curseur, et `rb-bd-hand.css` porte `.rb-bd-hand__card.is-dragging` « posé d'avance
 *     pour que le glisser-déposer n'ait pas à réécrire la géométrie quand il arrivera ». Un glissé
 *     par Pointer Events laisserait ces trois règles mortes et en demanderait d'autres ;
 *  2. **`cards.js` a déjà payé son prix.** `image()` pose `draggable = false` sur chaque
 *     illustration (`#draggable-false`), correctif du bug trouvé en navigateur le 2026-08-16 : une
 *     `<img>` est nativement glissable, donc sans cette ligne c'est l'illustration qui part et
 *     aucun gestionnaire ne tourne. Ce garde n'a de sens que pour le natif ;
 *  3. **la main est un éventail placé par variables CSS** (`--x/--y/--rot/--z`, `hand.js`). Un
 *     glissé maison devrait écrire une position dans ces mêmes variables pendant que `layout()`
 *     les recalcule : deux écrivains pour un `transform`. Le natif, lui, prend son fantôme au
 *     navigateur et ne touche à aucune.
 *
 * Ce que ça coûte est nommé et non caché : `locator.dragTo()` de Playwright **ne rend jamais la
 * main** sur cette vue (mesuré trois fois lors de la task-17), donc le parcours dispatche les trois
 * événements avec un `DataTransfer` réel. Ce qu'il n'éprouve pas — que Chromium veuille bien
 * *démarrer* le glissé — est gardé autrement, par l'attribut `draggable` lui-même.
 *
 * <a id="le-clavier"></a>
 * ## Le chemin sans souris est NOMMÉ et non écrit — sous-tranche 5.2.x
 *
 * Un glissé n'est pas atteignable au clavier, et ce module n'écrit **aucun** `keydown` : prendre au
 * clavier, parcourir les cibles aux flèches et poser à Entrée est un geste à part entière, avec sa
 * question ouverte (que dit-on de la cible courante, et où ?). Ce qu'il laisse pour qu'il puisse
 * s'y accrocher :
 *
 *  - les cartes de la main du spectateur sont **focalisables** (`tabindex="0"`). Sans `role`, et
 *    délibérément : `role="button"` **promettrait** une activation que rien ne fournit, ce dont
 *    `runes.js` `#le-clavier` se protège déjà. Le gain est immédiat et n'attend pas 5.2.x — la
 *    touche `I` désigne par le focus autant que par le pointeur (`preview.js`), donc une main se
 *    consulte enfin sans souris ;
 *  - les trois cibles portent `data-drop` (`base`, `battlefield`, `arena`), posé à chaque état et
 *    non pendant le glissé : c'est un fait de la vue — « voici les cases qui composent un
 *    identifiant » — et un parcours au clavier n'aura qu'à les énumérer.
 *
 * <a id="hors-tranche"></a>
 * **Nommé et NON fait : la Champion Zone comme seconde ORIGINE.** Le Chosen Champion se joue « même
 * processus, autre zone d'origine » (`.agent/roadmap.md`), et `PlayCard::begin()` n'a que
 * `fromHand()` : c'est la sous-tranche **5.1.4**, côté moteur. Le jour où elle sera là, ce module
 * gagne une case de plus au départ — `[data-zone="champion"][data-side="{side}"]` devient une source
 * de glissé comme une carte de main — et **pas une ligne de plus à l'arrivée** : les trois cibles de
 * dépôt sont celles de la 355.2 et ne dépendent pas de la zone d'où la carte vient.
 */

import { Outcome } from './api.js';
import { hideActionId, hideDestinations } from './hidden.js';
import { sideOf } from './translate.js';

/**
 * Le préfixe des actions de jeu — `RiftboundTurnActions::PLAY`.
 */
export const PLAY = 'play';

/**
 * Les trois cibles de dépôt du plateau. Vocabulaire **fermé** : une quatrième ne s'ajoute qu'avec
 * la règle qui la fonde — la zone cachée d'un Battlefield contrôlé pour le `hide:` de la 811.1.b
 * sera la première (sous-tranche 5.6), et son verbe n'est pas `play:`.
 */
export const DropKind = {
    /** La Base du contrôleur (355.2.a) — celle du spectateur, jamais celle d'en face. */
    Base: 'base',
    /** Un Battlefield, désigné par son index (355.2.a, `PlayLocation::battlefield()`). */
    Battlefield: 'battlefield',
    /** L'aire de jeu, hors de toute Location nommée : une carte qui n'entre nulle part. */
    Arena: 'arena',
};

/**
 * La marque qu'une carte de main porte quand elle est saisissable — l'unique porte du geste, comme
 * `data-rune-gesture` l'est pour la 164.2.
 */
const GESTURE = 'playGesture';

/**
 * Le type MIME du transfert. **Aucune donnée utile n'y transite** : la carte saisie vit dans ce
 * module. Elle est posée quand même parce que Firefox refuse de démarrer un glissé sans elle — et
 * la LIRE au dépôt serait accepter un identifiant venu du dehors.
 */
const MIME = 'application/x-riftbound-play';

/** La marque de dépôt d'une case Hidden — posée au seul glissé d'une carte cachable là. */
const HIDE_DROP = 'hide';

/** Ce que le survol dit d'une carte de main saisissable. */
const HINT = 'Glisser vers une Location pour la jouer (353) — Base ou Battlefield (355.2.a), l’aire pour un sort';

/**
 * `play:{instance}`, ou `play:{instance}:{destination}` — la grammaire du moteur, mot pour mot
 * (`RiftboundTurnActions::playActionId()`).
 *
 * `null` et non `'base'` par défaut, exactement comme côté serveur : « cette carte n'entre nulle
 * part » et « elle entre à la Base » sont deux choses différentes, et un sort dont l'action dirait
 * `:base` porterait une destination où il n'ira jamais.
 *
 * **Rien n'est échappé, et c'est voulu** : un identifiant d'instance contient lui-même des
 * deux-points (`p0:main-3:0`) et une Location aussi (`battlefield:2`) ; le serveur découpe par la
 * DROITE en s'appuyant sur le vocabulaire fermé des Locations (`RiftboundTurnActions` `#decoupe`).
 * Un `encodeURIComponent` bien intentionné rendrait l'identifiant introuvable.
 *
 * **Et une TROISIÈME queue depuis la task-42** : un coût additionnel optionnel déclaré à l'annonce
 * (356.2.b.1) s'écrit `play:{instance}:{destination}:{coût}`. Le GLISSÉ ne la compose jamais — un
 * lâcher désigne une case, pas un prix — donc elle n'arrive que du menu contextuel, qui a la seule
 * chose qu'un glissé n'a pas : de quoi ÉNUMÉRER deux formes du même geste
 * (`context-menu.js` `#pourquoi`).
 *
 * @param {string}  instanceId
 * @param {?string} destination `base`, `battlefield:{N}`, ou `null` pour une carte qui n'entre
 *                              nulle part
 * @param {?string} additionalCost la clef du coût déclaré (`accelerate`, `repeat`, `additional`), ou `null`
 */
export function playActionId(instanceId, destination = null, additionalCost = null) {
    if (destination === null) {
        // 820 — `[Repeat]` ne réserve rien aux unités : un SORT le déclare sans entrer nulle part,
        // d'où `play:{instance}:repeat` à deux segments (`RiftboundTurnActions::playActionId()`).
        // Le serveur refuse lui-même un coût d'unité sans Location ; l'écran recopie, il ne trie pas.
        return additionalCost === null ? `${PLAY}:${instanceId}` : `${PLAY}:${instanceId}:${additionalCost}`;
    }

    return additionalCost === null
        ? `${PLAY}:${instanceId}:${destination}`
        : `${PLAY}:${instanceId}:${destination}:${additionalCost}`;
}

/**
 * L'identifiant qu'un dépôt sur cette cible envoie — ou `null` quand il n'y a pas de carte.
 *
 * C'est **toute** la logique de cette sous-tranche, et elle tient en trois cas parce que la 355.2
 * n'en connaît pas davantage. Une cible hors du vocabulaire **lève**, comme `runeAction()` refuse
 * un geste inconnu et `declaredId()` une position non entière : ce ne peut être qu'un défaut de ce
 * fichier, et composer `play:x:undefined` l'enverrait au serveur sous la forme d'un refus dont
 * personne ne saurait qu'il vient d'ici.
 *
 * @param   {?{kind?: string, index?: number}} target la cible, telle que `targetOf()` la décrit
 * @param   {?string} instanceId l'exemplaire saisi
 * @param   {boolean} unlocated  l'offre joue cette carte sans Location (`unlocatedPlay()`)
 * @returns {?string}
 */
export function playAction(target, instanceId, unlocated = false) {
    if (typeof instanceId !== 'string' || instanceId === '') {
        return null;
    }

    // `#un-sort-na-pas-de-case` — la case ne nomme rien pour une carte que l'offre joue sans Location,
    // mais une cible inconnue lève quand même : elle reste un défaut de ce fichier.
    const destination = destinationOf(target);

    return playActionId(instanceId, unlocated ? null : destination);
}

/**
 * **Cette carte de main est-elle OFFERTE sans Location ?** — `#un-sort-na-pas-de-case`.
 *
 * Vrai quand `gestures` porte au moins un `play` offert (`unavailable: null`) et qu'aucun ne porte
 * de `destination` : c'est la forme que le serveur donne à un sort (355.2 ne vise que les
 * permanents). Une carte sans `play` offert rend `false` — le dépôt compose alors depuis la case, et
 * le moteur dit pourquoi il refuse.
 *
 * @param   {?Array<{kind?: string, unavailable?: ?object, destination?: string}>} gestures
 * @returns {boolean}
 */
export function unlocatedPlay(gestures) {
    const plays = (Array.isArray(gestures) ? gestures : [])
        .filter((gesture) => gesture?.kind === PLAY && gesture.unavailable === null);

    return plays.length > 0 && plays.every((gesture) => typeof gesture.destination !== 'string');
}

/**
 * La **Location** qu'une cible de dépôt nomme, ou `null` pour l'aire — qui n'en est pas une.
 *
 * <a id="une-seule-location"></a>
 * **Exportée depuis la tranche 6**, parce qu'un second geste compose la même destination : le
 * Standard Move de la 144.4 (`move.js`). `RiftboundTurnActions` écrit du côté serveur pourquoi les
 * deux partagent ce vocabulaire — « c'est la même question, *où une unité se trouve*, et deux
 * orthographes pour un concept sont deux occasions de traduire de travers ». La règle vaut ici mot
 * pour mot ; ce qui diffère d'un geste à l'autre est le **verbe**, jamais la case.
 *
 * @param   {?{kind?: string, index?: number}} target
 * @returns {?string} `base`, `battlefield:{N}`, ou `null` — « cette carte n'entre nulle part »
 */
export function destinationOf(target) {
    const kind = target?.kind ?? null;

    if (kind === DropKind.Arena) {
        return null;
    }

    if (kind === DropKind.Base) {
        return DropKind.Base;
    }

    if (kind === DropKind.Battlefield) {
        // Un index et pas un libellé : c'est celui que `PlayLocation::id()` écrit, et que
        // `board.js` a posé sur la case depuis la tranche 1. Un `NaN` serait une case rendue sans
        // son rang, donc un défaut de rendu — il ne doit pas se traduire par un identifiant.
        if (!Number.isInteger(target.index) || target.index < 0) {
            throw new TypeError(`Battlefield sans index : ${String(target?.index)} (défaut de session/drag.js).`);
        }

        return `${DropKind.Battlefield}:${target.index}`;
    }

    throw new TypeError(`Cible de dépôt inconnue : ${String(kind)} (défaut de session/drag.js).`);
}

/**
 * La cible qu'un hôte de dépôt décrit, ou `null` si ce n'en est pas un.
 *
 * Elle lit `data-drop` et **rien d'autre** : c'est la marque que `render()` pose, donc la seule
 * porte. Un `closest('[data-drop]')` résout du même coup la SPÉCIFICITÉ — une case de Battlefield
 * est un descendant de l'aire, donc c'est elle qui gagne quand le pointeur est dessus, sans qu'une
 * ligne n'arbitre.
 *
 * Prend un objet à `dataset` plutôt qu'un `Element` : c'est ce qui la rend éprouvable sans
 * navigateur, et elle n'a besoin de rien de plus.
 *
 * @param   {?{dataset?: object}} host
 * @returns {?{kind: string, index?: number}}
 */
export function targetOf(host) {
    const kind = host?.dataset?.drop ?? null;

    if (kind === null) {
        return null;
    }

    return kind === DropKind.Battlefield
        ? { kind, index: Number.parseInt(host.dataset.battlefield, 10) }
        : { kind };
}

export class CardDrag {
    /**
     * @param {HTMLElement} board   `#board`, d'où les cibles sont atteintes par `data-*` — jamais
     *                              par une imbrication, ce qui est ce qui a permis à la rangée des
     *                              runes de changer de structure sans qu'une ligne de JS bouge
     * @param {object}   options
     * @param {object}   options.channel   le canal de Commands d'`api.js` — **le seul chemin HTTP**
     *                                     de cet écran, donc le seul endroit où vit le garde du
     *                                     double envoi. Un glissé n'a pas de bouton à éteindre, et
     *                                     deux dépôts rapides seraient deux Commands dont la
     *                                     seconde partirait avec un `seq` déjà consommé
     * @param {string}   options.actionUrl `POST /action`, lue dans le `data-*` du gabarit où
     *                                     `path()` l'a écrite
     * @param {Function} options.resume    ce que l'écran fait d'un geste accepté — relire l'état et
     *                                     redemander des pas
     * @param {Function} options.notice    ce qu'il fait d'un refus : la pile de toasts l'affiche,
     *                                     et elle seule (§14.2, `toast.js`)
     */
    constructor(board, { channel, actionUrl, resume, notice }) {
        this.board = board;
        this.channel = channel;
        this.actionUrl = actionUrl;
        this.resume = resume;
        this.notify = notice;
        /* Le côté du plateau que le SPECTATEUR tient, ou `null` — une partie CPU contre CPU n'en a
           aucun, et personne n'y pose de carte. */
        this.side = null;
        /* Le rang de l'état qu'on a sous les yeux. Il part avec la Command, et c'est lui qui rend
           un `409` possible : un compteur local ne vieillirait jamais. */
        this.seq = null;
        /* L'exemplaire en vol, ou `null` hors d'un glissé — ce qui rend chaque gestionnaire
           trivialement inerte au repos. */
        this.dragged = null;
        /** @type {Map<string, Set<string>>} carte de main → destinations d'un `hide` offert */
        this.hides = new Map();
        /** @type {Set<string>} les cartes de main que l'offre joue sans Location (`#un-sort-na-pas-de-case`) */
        this.unlocated = new Set();
    }

    /**
     * Les écoutes, posées une seule fois.
     *
     * **La saisie s'écoute depuis `document`, le dépôt depuis `#board`**, et la dissymétrie a une
     * raison de mise en page : les deux mains sont des overlays `position: fixed` **hors** du cadre
     * 16/9 (`rb-bd-hand.css`), donc une délégation depuis le plateau laisserait muettes exactement
     * les cartes qu'on saisit. C'est la même frontière que `preview.js` a déjà tracée.
     *
     * Déléguées, parce que la main se réconcilie à chaque état : un écouteur par carte serait à
     * reposer sur les arrivantes et à retirer des partantes.
     */
    bind() {
        document.addEventListener('dragstart', (event) => this.onDragStart(event));
        // `dragend` et non `drop` : il part MÊME quand la carte est lâchée hors de toute case, ce
        // qui est le geste raté de UX §14 — la carte revient, rien n'est envoyé ni signalé.
        document.addEventListener('dragend', () => this.release());

        this.board.addEventListener('dragover', (event) => this.onDragOver(event));
        this.board.addEventListener('dragleave', (event) => this.onDragLeave(event));
        this.board.addEventListener('drop', (event) => this.onDrop(event));
    }

    /**
     * Poser les affordances d'après le dernier état — et rien d'autre.
     *
     * Appelée à **chaque** état, comme le plateau, le chrome, le bouton de tour, les runes et la
     * modale : une seule source, un seul moment. Elle passe **après** `BoardView.render()`, et
     * l'ordre est porteur — c'est lui qui vient de (re)construire les cases de Battlefield
     * (`replaceChildren`) et de réconcilier la main.
     *
     * @param {?{projection?: object}} data la charge utile de `GET /state`
     */
    render(data) {
        const projection = data?.projection ?? null;
        const viewer = typeof projection?.viewerSeat === 'number' ? projection.viewerSeat : null;

        this.seq = projection?.seq ?? null;
        this.side = viewer === null ? null : sideOf(viewer);
        this.hides = new Map();
        this.unlocated = new Set();
        const hand = viewer === null ? [] : projection?.seats?.[viewer]?.hand ?? [];
        for (const card of Array.isArray(hand) ? hand : []) {
            const destinations = hideDestinations(card?.gestures);
            if (typeof card?.instanceId === 'string' && destinations.size > 0) {
                this.hides.set(card.instanceId, destinations);
            }
            if (typeof card?.instanceId === 'string' && unlocatedPlay(card?.gestures)) {
                this.unlocated.add(card.instanceId);
            }
        }

        this.markHand();
        this.markTargets();
    }

    /**
     * Les cartes de la main du spectateur deviennent saisissables — **toutes**.
     *
     * Le sélecteur n'est pas « les cartes jouables » mais « les cartes décrites » : une carte face
     * cachée n'a pas d'`instanceId` (108.7, 128), donc la main d'en face est exclue par la donnée
     * et non par une règle que ce module appliquerait.
     */
    markHand() {
        const marked = new Set();
        const cards = this.side === null ? [] : document.querySelectorAll(
            `[data-hand="${this.side}"] [data-instance-id]`,
        );

        for (const card of cards) {
            card.draggable = true;
            card.dataset[GESTURE] = '';
            // Focalisable SANS `role` — voir « [le clavier](#le-clavier) ». Le gain immédiat est la
            // touche `I`, qui désigne par le focus autant que par le pointeur.
            card.tabIndex = 0;
            card.title = HINT;
            marked.add(card);
        }

        // Une marque qui ne serait jamais retirée survivrait à la raison qui l'a posée : un nœud
        // gardé par la réconciliation traverse les états, et une carte jouée doit cesser d'être
        // saisissable si son nœud venait à rester.
        for (const node of document.querySelectorAll('[data-play-gesture]')) {
            if (!marked.has(node)) {
                releaseCard(node);
            }
        }
    }

    /**
     * Les trois cibles de dépôt, marquées `data-drop` — **posées à l'état et non au glissé**.
     *
     * C'est un fait de la vue (« voici les cases qui composent un identifiant ») et pas une
     * conséquence du geste : le glissé n'ajoute que `.fx-drop`, qui est l'affordance. Les deux
     * séparées, un parcours au clavier (5.2.x) trouve les cibles sans avoir à en saisir une.
     *
     * **L'aire est `.rb-bd__play`, l'hôte existant** — c'est le mot du dépôt (`app.css` : « le voile
     * doit teinter l'aire de jeu ») et c'est littéralement la zone centrale, entre les deux moitiés.
     * Aucun élément n'a été créé : la spécificité de `closest()` fait le reste, une Base et un
     * Battlefield étant ses descendants.
     */
    markTargets() {
        for (const node of this.board.querySelectorAll('[data-drop]')) {
            delete node.dataset.drop;
        }

        if (this.side === null) {
            return;
        }

        // La Base est celle du SPECTATEUR, et le `.rb-bd__slot` qui la porte est ce que le thème
        // sait allumer (`.rb-bd__slot.fx-drop`, section 30). La moitié basse est celle du siège 0
        // et non celle du joueur, donc le côté vient de `viewerSeat` et jamais d'une position.
        const base = this.board.querySelector(`[data-base="${this.side}"]`)?.closest('.rb-bd__slot');
        if (base) {
            base.dataset.drop = DropKind.Base;
        }

        for (const field of this.board.querySelectorAll('[data-battlefield]')) {
            field.dataset.drop = DropKind.Battlefield;
        }

        const arena = this.board.querySelector('.rb-bd__play');
        if (arena) {
            arena.dataset.drop = DropKind.Arena;
        }
    }

    /* ---- Le geste ------------------------------------------------------------ */

    onDragStart(event) {
        const card = event.target.closest?.('[data-play-gesture]') ?? null;
        if (card === null) {
            return;
        }

        this.dragged = card.dataset.instanceId ?? null;

        // `move` et non `copy` : la carte quitte la main, elle ne s'y duplique pas. Le curseur du
        // système le dit à la place d'une infobulle.
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData(MIME, this.dragged ?? '');

        // <a id="marques-differees"></a>
        // **Les marques sont posées UNE FRAME PLUS TARD, et ce n'est pas une coquetterie** (défaut
        // trouvé par Raulnet le 2026-08-18 : « je maintiens le clic, la carte ne suit pas la
        // souris »). Chromium prend l'instantané de la source et ouvre la session de glissé APRÈS
        // que `dragstart` a rendu la main ; si, pendant `dragstart`, la source cesse d'être
        // atteignable sous le pointeur — `is-dragging` pose `pointer-events: none` —, il annule le
        // glissé sur-le-champ : `dragend` part sans un seul `dragover`, aucun fantôme n'apparaît, et
        // un `dragTo()` Playwright ne rend jamais la main (c'est le « ne rend jamais la main » que la
        // task-17 avait constaté sans l'expliquer). Le parcours e2e à événements dispatchés ne
        // pouvait pas le voir : il n'y a pas de session de glissé à annuler quand on dispatche.
        // Différer d'une frame laisse Chromium démarrer, puis marque — et la carte a peut-être
        // déjà été relâchée entre-temps (`this.dragged` remis à `null` par `release()`), auquel cas
        // on ne pose rien.
        const dragged = this.dragged;
        // Les cases Hidden de CETTE carte deviennent des cibles tout de suite : une marque de dépôt
        // ne touche pas au pointeur, donc elle n'a pas la raison du différé ci-dessous — et le
        // premier `dragover` doit déjà la trouver (`#la-case-hidden-est-un-second-verbe`).
        this.markHides(dragged);
        requestAnimationFrame(() => {
            if (this.dragged !== dragged || dragged === null) {
                return;
            }

            // Posée d'avance par `rb-bd-hand.css` — la carte s'atténue et cesse de capter le
            // pointeur, ce qui est nécessaire et pas décoratif : la main est un overlay PAR-DESSUS
            // le cadre, donc sans ça la carte qu'on tient masquerait la case qu'on vise.
            card.classList.add('is-dragging');

            // Les cases s'allument à la SAISIE et pas au survol : sans ça, il faut promener la
            // carte au hasard pour découvrir où elle peut aller (RFT-UX-004).
            for (const host of this.board.querySelectorAll('[data-drop]')) {
                host.classList.add('fx-drop');
            }
        });
    }

    onDragOver(event) {
        const host = this.dragged === null ? null : event.target.closest?.('[data-drop]') ?? null;
        if (host === null) {
            return;
        }

        // Sans ce refus du défaut, le navigateur n'autorise aucun dépôt : c'est l'API HTML5 telle
        // qu'elle est, et pas une précaution.
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
        this.hover(host);
    }

    /**
     * Le pointeur quitte le plateau : la marque forte tombe, celle de validité reste.
     *
     * Le contrôle porte sur `#board` et non sur la case, parce que `dragover` recompose déjà
     * `.is-over` à chaque déplacement DANS le cadre — ce qui reste à traiter est la sortie, après
     * laquelle plus aucun `dragover` ne viendra corriger une marque devenue fausse.
     */
    onDragLeave(event) {
        if (!this.board.contains(event.relatedTarget)) {
            this.hover(null);
        }
    }

    /**
     * Les cases Hidden où la carte saisie peut être CACHÉE — et elles seules
     * (`#la-case-hidden-est-un-second-verbe`).
     */
    markHides(instanceId) {
        const destinations = this.hides.get(instanceId ?? '') ?? new Set();
        for (const zone of this.board.querySelectorAll('.rb-bd__hz[data-hz]')) {
            if (destinations.has(`battlefield:${zone.dataset.hz}`)) {
                zone.dataset.drop = HIDE_DROP;
            }
        }
    }

    onDrop(event) {
        const host = event.target.closest?.('[data-drop]') ?? null;
        const instanceId = this.dragged;
        // Lu AVANT `release()`, qui retire la marque des cases Hidden : c'est elle qui dit le verbe.
        const hides = host?.dataset.drop === HIDE_DROP;

        // Avant tout le reste : un `drop` non refusé laisse le navigateur faire le sien, et sur un
        // plateau qui porte des images ça veut dire ouvrir l'illustration à la place de jouer.
        event.preventDefault();
        this.release();

        if (host === null || instanceId === null) {
            // Lâcher hors d'une case n'est pas une erreur (UX §14) : la carte revient, et un
            // message le dirait à la place du plateau, qui vient de le montrer en ne bougeant pas.
            return undefined;
        }

        if (hides) {
            return this.send(hideActionId(instanceId, `battlefield:${host.dataset.hz}`));
        }

        return this.send(playAction(targetOf(host), instanceId, this.unlocated.has(instanceId)));
    }

    /** La case survolée, et elle seule : `null` efface la marque forte partout. */
    hover(host) {
        for (const node of this.board.querySelectorAll('.is-over')) {
            node.classList.remove('is-over');
        }

        host?.classList.add('is-over');
    }

    /** Fin du glissé, réussi ou non — aucune marque ne survit au geste qui l'a posée. */
    release() {
        this.dragged = null;
        for (const zone of this.board.querySelectorAll(`[data-drop="${HIDE_DROP}"]`)) {
            delete zone.dataset.drop;
        }
        this.hover(null);

        for (const host of this.board.querySelectorAll('.fx-drop')) {
            host.classList.remove('fx-drop');
        }
        for (const card of document.querySelectorAll('.rb-bd-hand__card.is-dragging')) {
            card.classList.remove('is-dragging');
        }
    }

    /**
     * `POST /api/sessions/{id}/action` avec `{seq, actionId}`, et les quatre conduites d'`api.js`.
     *
     * Rigoureusement celui de `runes.js` : un geste de plateau n'a pas de bouton à éteindre, donc
     * le garde qui compte est celui du canal, et un `Dropped` reste **muet** — un dépôt sans effet
     * n'est pas une erreur du joueur, et lui ouvrir un message le serait (UX §22).
     */
    async send(actionId) {
        if (actionId === null || actionId === undefined || this.seq === null) {
            return undefined;
        }

        const result = await this.channel.action(this.actionUrl, this.seq, actionId);

        if (result.outcome === Outcome.Accepted || result.outcome === Outcome.Stale) {
            // `409` — l'écran était en retard d'un état. Silencieux, comme partout ailleurs dans ce
            // dossier : ce n'est pas un refus, et `resume()` relit.
            return this.resume();
        }

        if (result.outcome !== Outcome.Dropped) {
            // `422` ou panne : la pile de toasts l'affiche, avec le code fermé et la règle. Elle
            // est atteignable ici — aucune modale ne la recouvre.
            this.notify(result);
        }

        return undefined;
    }
}

/* ---- Retirer une marque ------------------------------------------------------ */

function releaseCard(node) {
    delete node.dataset[GESTURE];
    node.draggable = false;
    node.removeAttribute('tabindex');
    node.removeAttribute('title');
    node.classList.remove('is-dragging');
}
