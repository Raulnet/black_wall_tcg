/*
 * DÉPLACER UNE UNITÉ (144) — le geste de la sous-tranche 5.2, sur une carte DÉJÀ posée.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Tranche 6 de la task-19. C'est le même glissé que le PLAY — on prend, on pose, la
 * case composée dit où — avec deux différences que la règle impose, et rien d'autre.
 *
 * <a id="la-regle"></a>
 * ## Ce que la 144 offre, et ce qu'elle N'offre PAS
 *
 * ```
 * 144.   Move is a Discretionary Action available to the turn player during their Main Phase.
 * 144.4. The controller chooses a Location the Unit will move to.
 * ```
 *
 * `RiftboundTurnActions::MOVE` en tire un identifiant à **destination obligatoire** —
 * `move:{instance}:{location}` —, là où `play:` en a deux formes (`#deux-formes` côté serveur) : un
 * sort n'entre nulle part, une unité qui bouge va forcément quelque part. La conséquence pour ce
 * module est la seule chose qu'il décide, et c'est de la **grammaire** et non une légalité :
 *
 * | Où l'unité tombe | Ce qui part | Pourquoi |
 * |---|---|---|
 * | la Base du spectateur | `move:{instance}:base` | 144.4 |
 * | un Battlefield, quel qu'il soit | `move:{instance}:battlefield:{N}` | 144.4 |
 * | **l'aire** — hors de toute Location nommée | **rien** | `move:` n'a pas de forme sans destination |
 *
 * Lâcher une unité dans l'aire ne compose donc aucun identifiant, et rien ne part — exactement
 * comme un lâcher hors de toute cible. Ce n'est pas un filtre : **toutes** les Locations que le
 * plateau dessine sont offertes, y compris un Battlefield que le spectateur ne contrôle pas et sa
 * propre Base quand l'unité y est déjà. Ce que le serveur en pense est sa réponse, pas la nôtre.
 *
 * <a id="ses-unites"></a>
 * ## « Ses unités » est une identité de RENDU, jamais un verdict
 *
 * Le module marque ce que le plateau dessine du côté du spectateur : les permanents de sa Base
 * (`[data-base="{côté}"]`) et sa garnison à chaque Battlefield (`[data-strip="{côté}"]`). Il ne sait
 * pas ce qu'est une unité — la 140 est une lecture du corpus, que `RiftboundMoveView`
 * `#unite-seulement` fait côté serveur —, donc un **Gear** posé à la Base est saisissable lui aussi
 * et se fait refuser. C'est le renversement que `mulligan.js` `#composer-nest-pas-decider` a écrit
 * une fois pour tout ce dossier : chercher, c'est filtrer.
 *
 * Trois refus qu'un joueur rencontrera, et c'est **le seul endroit où ils se disent** : une unité
 * épuisée (144.2 la prive de destination), un Move hors Main Phase (144.1), et surtout
 * `listener_event_unemitted` — le Move **retenu** de `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`, dont le toast
 * est la seule voix depuis que `legalActions` n'est plus servi (sous-tranche 5.5). Une unité dont
 * le moteur retient le Move est dessinée, saisissable, et refusée en nommant sa carte et son
 * événement.
 *
 * <a id="deux-glisses"></a>
 * ## Deux glissés sur le même plateau, et ils ne peuvent pas se marcher dessus
 *
 * `drag.js` écoute la **main**, celui-ci écoute le **plateau**, et chacun ne s'arme que sur sa
 * propre marque (`[data-play-gesture]` / `[data-move-gesture]`). Un `dragstart` n'appartient donc
 * qu'à l'un des deux, l'autre rendant la main immédiatement, et la carte en vol (`this.dragged`)
 * n'est jamais renseignée des deux côtés à la fois. Ce qu'ils **partagent** est la cible, et elle
 * n'a qu'une définition : `DropKind`, `targetOf()` et `destinationOf()` sont importés de `drag.js`
 * plutôt que réécrits — deux orthographes d'une Location seraient deux occasions de traduire de
 * travers, ce que `RiftboundTurnActions` dit déjà du côté serveur.
 *
 * Une conséquence à ne pas défaire : `data-drop` est posé par `drag.js` à chaque état, donc son
 * rendu passe **avant** celui-ci dans `main.js`. Ce module n'en pose aucun ; il les lit.
 *
 * <a id="le-clavier"></a>
 * ## Le chemin sans souris — ARMER, puis choisir la destination
 *
 * Le cadrage de la tranche demandait « un bouton par destination », en citant le panneau de
 * sélection de l'ancien écran. **Ce panneau n'existe pas dans le front V2** : la sous-tranche 5.2 a
 * explicitement laissé le clavier du glissé à une 5.2.x jamais écrite. Ce qui est livré ici est ce
 * qu'il demandait — *une commande par destination, aucune pré-choisie* — sans inventer de
 * composant : **les Locations du plateau deviennent ces commandes**, le temps de l'armement.
 *
 *  - **Entrée ou Espace sur une unité** l'arme : elle prend `.fx-source` (le thème l'écrit « la
 *    source qui demande », section 30.4 / UX §94), chaque Location prend `.fx-drop` (« emplacement
 *    valide », RFT-UX-004) et devient focalisable, et le focus va à la première ;
 *  - **Entrée, Espace ou un clic sur une Location** envoie le `move:` de CETTE destination ;
 *  - **Échap** désarme et rend le focus à l'unité.
 *
 * Les trois marques employées sont **du thème**, et aucune ligne de CSS n'a été écrite pour cette
 * tranche : UX §94 en demandait déjà trois (« la source qui demande, les candidats éligibles, celui
 * qui est retenu ») et les deux premières se trouvaient là, sans producteur.
 *
 * ## Ce qu'il ne fait pas
 *
 *  - **il ne lit pas `legalActions`** — le champ n'est plus servi (sous-tranche 5.5), et pas une
 *    ligne de ce dossier ne le nomme ;
 *  - **il ne regarde ni la phase, ni le tour, ni l'état d'épuisement d'une unité.** Les trois sont
 *    des règles (144.1, 144.2), donc elles sont au moteur ;
 *  - **il ne repeint pas le plateau.** `GET /state` reste le seul chemin, comme partout ici ;
 *  - **il ne dit pas d'où l'unité part.** `move:` ne porte que l'arrivée : la 144.4 fait choisir une
 *    destination, l'origine est un fait du plateau que le serveur relit lui-même.
 */

import { Outcome } from './api.js';
import { EXHAUSTED_TITLE } from './cards.js';
import { DropKind, destinationOf, targetOf } from './drag.js';
import { sideOf } from './translate.js';

/**
 * Le préfixe du Standard Move — `RiftboundTurnActions::MOVE`.
 *
 * Distinct de `PLAY` parce que ce sont deux règles : la 144 déplace un objet **déjà sur le
 * plateau** sans toucher la Chain (446.3.c), la 355.2 dit où une carte de la main arrivera au bout
 * du Process of Play.
 */
export const MOVE = 'move';

/** La marque d'une carte de plateau déplaçable — l'unique porte du geste, comme `data-rune-gesture`. */
const GESTURE = 'moveGesture';

/** La marque d'une Location ARMÉE : elle porte la destination que son activation enverra. */
const TARGET = 'moveTarget';

/** Le même attribut, du côté des sélecteurs — `dataset` le camélise, le DOM ne le fait pas. */
const TARGET_SELECTOR = '[data-move-target]';

/** Le type MIME du transfert — voir `drag.js`, même raison et même contrat : rien n'y transite. */
const MIME = 'application/x-riftbound-move';

/** Ce que le survol dit d'une unité saisissable, selon qu'elle est couchée ou non. */
const HINT = {
    ready: 'Glisser vers une Location pour la déplacer (144) — Entrée : choisir la destination au clavier',
    exhausted: `${EXHAUSTED_TITLE} — glisser vers une Location pour la déplacer (144)`,
};

/**
 * `move:{instance}:{destination}` — la grammaire du moteur, mot pour mot
 * (`RiftboundTurnActions::moveActionId()`).
 *
 * **La destination est obligatoire**, contrairement à `playActionId()` : voir `#la-regle`. Rien
 * n'est échappé, et c'est voulu — un identifiant d'instance contient lui-même des deux-points
 * (`p0:main-3:0`), et le serveur découpe par la DROITE en s'appuyant sur le vocabulaire fermé des
 * Locations (`RiftboundTurnActions` `#decoupe`).
 *
 * @param {string} instanceId
 * @param {string} destination `base` ou `battlefield:{N}`
 */
export function moveActionId(instanceId, destination) {
    return `${MOVE}:${instanceId}:${destination}`;
}

/**
 * L'identifiant qu'un dépôt sur cette cible envoie, ou `null` quand il n'y a rien à composer.
 *
 * Deux `null` et ils disent la même chose — « ce geste n'a pas d'identifiant » : pas de carte
 * saisie, ou une cible qui n'est pas une **Location** (l'aire, `#la-regle`). Une cible hors du
 * vocabulaire **lève**, parce que `destinationOf()` lève : ce ne peut être qu'un défaut de rendu.
 *
 * @param   {?{kind?: string, index?: number}} target la cible, telle que `targetOf()` la décrit
 * @param   {?string} instanceId l'unité saisie
 * @returns {?string}
 */
export function moveAction(target, instanceId) {
    if (typeof instanceId !== 'string' || instanceId === '') {
        return null;
    }

    const destination = destinationOf(target);

    return destination === null ? null : moveActionId(instanceId, destination);
}

/**
 * Le libellé d'une destination — ce qu'un lecteur d'écran annonce sur la Location armée.
 *
 * **Le nom du Battlefield y figure depuis le 2026-08-25**, et il a coûté une tranche moteur : ce
 * docblock disait « c'est un aveu plutôt qu'un oubli — la projection ne décrit pas les
 * battlefields, donc l'écran n'a que le rang que `PlayLocation` écrit ». `projection.battlefields`
 * existe (task-23, ⚖️ n°3), `board.js` pose le nom **servi** sur la case, et c'est bien ici que le
 * nom est venu, comme annoncé.
 *
 * Le rang reste écrit à côté, et ce n'est pas une redondance : c'est lui que `move:` porte
 * (`battlefield:2`), donc un joueur qui lit un refus doit pouvoir relier les deux. `null` quand
 * aucun nom n'est servi — une case dont le corpus ne connaît pas la carte garde son rang seul,
 * plutôt qu'un identifiant recopié en guise de nom.
 *
 * @param   {?{kind?: string, index?: number}} target
 * @param   {?string} name le nom SERVI du Battlefield, ou `null`
 * @returns {string}
 */
export function destinationLabel(target, name = null) {
    if (target?.kind !== DropKind.Battlefield) {
        return 'Base';
    }

    const rank = `Battlefield ${Number(target.index) + 1}`;

    return typeof name === 'string' && name !== '' ? `${name} (${rank})` : rank;
}

export class UnitMove {
    /**
     * @param {HTMLElement} board   `#board`, d'où les unités et les cibles sont atteintes par
     *                              `data-*` — jamais par une imbrication ni par une classe du thème
     * @param {object}   options
     * @param {object}   options.channel   le canal de Commands d'`api.js` — **le seul chemin HTTP**
     *                                     de cet écran, donc le seul endroit où vit le garde du
     *                                     double envoi. Un glissé n'a pas de bouton à éteindre
     * @param {string}   options.actionUrl `POST /action`, lue dans le `data-*` du gabarit
     * @param {Function} options.resume    ce que l'écran fait d'un geste accepté — relire l'état
     * @param {Function} options.notice    ce qu'il fait d'un refus : la pile de toasts, et elle
     *                                     seule (§14.2) — c'est la seule voix du Move retenu
     */
    constructor(board, { channel, actionUrl, resume, notice }) {
        this.board = board;
        this.channel = channel;
        this.actionUrl = actionUrl;
        this.resume = resume;
        this.notify = notice;
        /* Le côté du plateau que le SPECTATEUR tient, ou `null` — une partie CPU contre CPU n'en a
           aucun, et personne n'y déplace d'unité. */
        this.side = null;
        /* Le rang de l'état qu'on a sous les yeux : il part avec la Command, et c'est lui qui rend
           un `409` possible. */
        this.seq = null;
        /* L'unité en vol pendant un glissé, ou `null` hors d'un glissé. */
        this.dragged = null;
        /* L'unité ARMÉE au clavier, ou `null`. Les deux ne sont jamais renseignées ensemble : un
           glissé désarme (`#le-clavier`). */
        this.armed = null;
    }

    /**
     * Les écoutes, posées une seule fois — **toutes depuis `#board`**.
     *
     * C'est la dissymétrie inverse de `drag.js`, qui écoute la saisie depuis `document` parce que
     * les deux mains sont des overlays hors du cadre. Une unité, elle, est **dans** le plateau.
     */
    bind() {
        this.board.addEventListener('dragstart', (event) => this.onDragStart(event));
        // `dragend` et non `drop` : il part MÊME quand l'unité est lâchée hors de toute case, ce
        // qui est le geste raté de UX §14 — elle revient, rien n'est envoyé ni signalé.
        this.board.addEventListener('dragend', () => this.release());
        this.board.addEventListener('dragover', (event) => this.onDragOver(event));
        this.board.addEventListener('dragleave', (event) => this.onDragLeave(event));
        this.board.addEventListener('drop', (event) => this.onDrop(event));

        this.board.addEventListener('keydown', (event) => this.onKeyDown(event));
        this.board.addEventListener('click', (event) => this.onClick(event));
    }

    /**
     * Poser les affordances d'après le dernier état — et rien d'autre.
     *
     * Appelée à **chaque** état, **après** `BoardView.render()` (qui vient de reconstruire les
     * bandes de Battlefield) et **après** `CardDrag.render()` (qui vient de poser les `data-drop`
     * que l'armement lit).
     *
     * @param {?{projection?: object}} data la charge utile de `GET /state`
     */
    render(data) {
        const projection = data?.projection ?? null;
        const viewer = typeof projection?.viewerSeat === 'number' ? projection.viewerSeat : null;

        this.seq = projection?.seq ?? null;
        this.side = viewer === null ? null : sideOf(viewer);

        // Un état neuf est un plateau neuf : une unité armée sur l'état d'avant pourrait ne plus
        // être là, et sa destination non plus.
        this.disarm();
        this.mark();
    }

    /**
     * Les cartes que le plateau dessine du côté du spectateur deviennent saisissables — **toutes**,
     * voir `#ses-unites`.
     *
     * `[data-strip]` est posé par `board.js` sur la garnison d'un Battlefield, et le côté y vient du
     * **contrôleur** de chaque unité (141.1.a.1 : les deux joueurs occupent le même Battlefield),
     * jamais d'une convention de position.
     */
    mark() {
        const marked = new Set();
        const cards = this.side === null ? [] : this.board.querySelectorAll(
            `[data-base="${this.side}"] .rb-bd__face[data-instance-id],`
            + ` [data-strip="${this.side}"] .rb-bd__face[data-instance-id]`,
        );

        for (const card of cards) {
            const hint = card.hasAttribute('data-exhausted') ? HINT.exhausted : HINT.ready;

            card.draggable = true;
            card.dataset[GESTURE] = '';
            card.tabIndex = 0;
            // `role="button"` PROMET une activation, et ce module l'écrit (`#le-clavier`) — c'est
            // le même montage que les runes, et la même prudence : la promesse et le gestionnaire
            // arrivent ensemble ou pas du tout.
            card.setAttribute('role', 'button');
            // Le `title` d'état posé par `applyState()` est REMPLACÉ et non doublé : la phrase du
            // geste commence par le même mot quand la carte est couchée, donc le second repère de
            // UX §30 reste là et dit en plus quoi en faire.
            card.title = hint;
            card.setAttribute('aria-label', `${card.dataset.cardName ?? card.dataset.cardId ?? 'Unité'} — ${hint}`);
            marked.add(card);
        }

        // Une marque qui ne serait jamais retirée survivrait à la raison qui l'a posée : un nœud
        // gardé par la réconciliation traverse les états (`board.js` `#flux-reconcilie`), et une
        // unité qui a changé de camp doit cesser d'être saisissable.
        for (const node of this.board.querySelectorAll('[data-move-gesture]')) {
            if (!marked.has(node)) {
                releaseCard(node);
            }
        }
    }

    /* ---- Le glissé ------------------------------------------------------------ */

    onDragStart(event) {
        // Un glissé, quel qu'il soit, désarme : `drag.js` efface les `.fx-drop` du plateau à son
        // `dragend`, donc un armement laissé en place survivrait à ses propres marques.
        this.disarm();

        const card = event.target.closest?.('[data-move-gesture]') ?? null;
        if (card === null) {
            return;
        }

        this.dragged = card.dataset.instanceId ?? null;

        // `move` et non `copy` : l'unité change de Location, elle ne s'y duplique pas.
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData(MIME, this.dragged ?? '');

        // Les marques sont posées UNE FRAME PLUS TARD, pour la raison que `drag.js`
        // `#marques-differees` a payée en navigateur : Chromium ouvre la session de glissé APRÈS
        // que `dragstart` a rendu la main, et une source qui change sous le pointeur pendant ce
        // gestionnaire annule le glissé sur-le-champ.
        const dragged = this.dragged;
        requestAnimationFrame(() => {
            if (this.dragged !== dragged || dragged === null) {
                return;
            }

            // « La source qui demande » (thème, section 30.4). Une unité de plateau n'a pas
            // d'équivalent de `.is-dragging` — celle-là est bornée à la main, qui est un overlay.
            card.classList.add('fx-source');

            for (const host of this.locations()) {
                host.classList.add('fx-drop');
            }
        });
    }

    onDragOver(event) {
        const host = this.dragged === null ? null : event.target.closest?.('[data-drop]') ?? null;

        // L'aire n'est PAS une Location (`#la-regle`) : ne pas refuser le défaut du navigateur y
        // laisse le curseur d'interdiction, ce qui est exact — un `move:` sans destination n'existe
        // pas, et un dépôt qui ne composerait rien ne doit pas s'annoncer comme possible.
        if (host === null || host.dataset.drop === DropKind.Arena) {
            return;
        }

        // Sans ce refus du défaut, le navigateur n'autorise aucun dépôt : c'est l'API HTML5 telle
        // qu'elle est.
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
        this.hover(host);
    }

    /** Le pointeur quitte le plateau : la marque forte tombe. Même contrat que `drag.js`. */
    onDragLeave(event) {
        if (this.dragged !== null && !this.board.contains(event.relatedTarget)) {
            this.hover(null);
        }
    }

    onDrop(event) {
        const instanceId = this.dragged;
        if (instanceId === null) {
            // Ce n'est pas notre glissé : `drag.js` s'en occupe, et il a son propre
            // `preventDefault()`. En poser un ici masquerait le sien le jour où l'un des deux
            // cesserait de le faire.
            return undefined;
        }

        const host = event.target.closest?.('[data-drop]') ?? null;

        event.preventDefault();
        this.release();

        // Hors d'une case, ou dans l'aire : rien ne part, et ce n'est pas une erreur (UX §14) —
        // l'unité n'a pas bougé, ce que le plateau vient de montrer en ne bougeant pas.
        return host === null ? undefined : this.send(moveAction(targetOf(host), instanceId));
    }

    /* ---- Le clavier ----------------------------------------------------------- */

    /**
     * Voir « [le clavier](#le-clavier) ».
     *
     * C'est le second `keydown` de ce dossier après celui des runes, et il ne contredit pas la
     * règle des tranches 2 et 3 (« ce sont des `<button>`, donc ne rien écrire par-dessus ») : une
     * carte de plateau et une case de Battlefield sont des `<div>`, donc `role="button"` **promet**
     * une activation que rien ne fournirait sans ces lignes.
     */
    onKeyDown(event) {
        if (event.key === 'Escape' && this.armed !== null) {
            const card = this.armedCard();
            this.disarm();
            card?.focus();

            return undefined;
        }

        const activation = event.key === 'Enter' || event.key === ' ' || event.key === 'Spacebar';
        if (!activation) {
            return undefined;
        }

        const host = event.target.closest?.(TARGET_SELECTOR) ?? null;
        if (host !== null) {
            // Espace fait défiler la page par défaut : sur un élément qui se dit bouton, c'est
            // l'activation qui doit gagner.
            event.preventDefault();

            return this.choose(host);
        }

        const card = event.target.closest?.('[data-move-gesture]') ?? null;
        if (card === null) {
            return undefined;
        }

        event.preventDefault();

        return this.arm(card);
    }

    /**
     * Le clic sur une Location ARMÉE — la même activation que le clavier.
     *
     * Il est offert parce que `role="button"` l'annonce : une case qui se dit bouton et qui ignore
     * le clic serait une promesse à moitié tenue. Il n'ouvre aucun second chemin de souris — le
     * chemin de souris **est** le glissé, et rien n'est armé tant qu'on n'a pas pris le clavier.
     */
    onClick(event) {
        const host = this.armed === null
            ? null
            : event.target.closest?.(TARGET_SELECTOR) ?? null;

        return host === null ? undefined : this.choose(host);
    }

    /**
     * Armer une unité : elle devient « la source qui demande », chaque Location devient une
     * commande, et le focus va à la première.
     */
    arm(card) {
        const instanceId = card.dataset.instanceId ?? null;
        if (instanceId === null) {
            return undefined;
        }

        this.disarm();
        this.armed = instanceId;
        card.classList.add('fx-source');

        let first = null;
        for (const host of this.locations()) {
            const target = targetOf(host);
            const destination = destinationOf(target);
            if (destination === null) {
                continue;
            }

            host.classList.add('fx-drop');
            host.dataset[TARGET] = destination;
            host.tabIndex = 0;
            host.setAttribute('role', 'button');
            host.setAttribute(
                'aria-label',
                `Déplacer ${card.dataset.cardName ?? 'l’unité'} vers `
                    + `${destinationLabel(target, host.dataset.battlefieldName ?? null)} (144.4)`,
            );
            first ??= host;
        }

        first?.focus();

        return undefined;
    }

    /** L'activation d'une Location armée : la destination qu'elle porte, et l'unité armée. */
    choose(host) {
        const instanceId = this.armed;
        const destination = host.dataset[TARGET];
        this.disarm();

        return this.send(instanceId === null ? null : moveActionId(instanceId, destination));
    }

    /**
     * Le nœud de l'unité armée, ou `null` — relu et jamais retenu : le plateau se réconcilie, donc
     * un nœud gardé d'un état à l'autre n'est garanti par rien.
     *
     * Une **comparaison** et pas un sélecteur d'attribut : un `instanceId` porte des deux-points
     * (`p0:main-3:0`), qu'il faudrait échapper pour les mettre dans un sélecteur — un détour dont
     * l'oubli ne se verrait qu'à l'`Échap` d'un joueur.
     */
    armedCard() {
        for (const card of this.board.querySelectorAll('[data-move-gesture]')) {
            if (card.dataset.instanceId === this.armed) {
                return card;
            }
        }

        return null;
    }

    /**
     * Les Locations que le plateau dessine — celles de `drag.js`, l'AIRE exclue.
     *
     * L'aire n'est pas une Location (`#la-regle`) : la marquer pendant un Move promettrait une case
     * où rien ne peut aller.
     *
     * @returns {Array<HTMLElement>}
     */
    locations() {
        return [...this.board.querySelectorAll('[data-drop]')]
            .filter((host) => host.dataset.drop !== DropKind.Arena);
    }

    /* ---- Retirer les marques -------------------------------------------------- */

    /** Fin du glissé, réussi ou non — aucune marque ne survit au geste qui l'a posée. */
    release() {
        this.dragged = null;
        this.hover(null);
        this.clearLocations();

        for (const card of this.board.querySelectorAll('.fx-source')) {
            card.classList.remove('fx-source');
        }
    }

    /** Désarmer : les Locations redeviennent des cases, l'unité une carte. */
    disarm() {
        this.armed = null;
        this.clearLocations();

        for (const card of this.board.querySelectorAll('.fx-source')) {
            card.classList.remove('fx-source');
        }
    }

    /**
     * Les marques d'armement ET de glissé tombent ensemble, et c'est voulu : `.fx-drop` est posée
     * par les deux, donc en laisser une derrière ferait un plateau qui promet une case sans que
     * rien ne l'écoute.
     */
    clearLocations() {
        for (const host of this.locations()) {
            host.classList.remove('fx-drop', 'is-over');
            delete host.dataset[TARGET];
            host.removeAttribute('tabindex');
            host.removeAttribute('role');
            host.removeAttribute('aria-label');
        }
    }

    /** La case survolée, et elle seule : `null` efface la marque forte partout. */
    hover(host) {
        for (const node of this.board.querySelectorAll('.is-over')) {
            node.classList.remove('is-over');
        }

        host?.classList.add('is-over');
    }

    /**
     * `POST /api/sessions/{id}/action` avec `{seq, actionId}`, et les quatre conduites d'`api.js`.
     *
     * Rigoureusement celui de `drag.js` : un geste de plateau n'a pas de bouton à éteindre, donc le
     * garde qui compte est celui du canal, et un `Dropped` reste **muet** — un geste sans effet
     * n'est pas une erreur du joueur (UX §22).
     */
    async send(actionId) {
        if (actionId === null || actionId === undefined || this.seq === null) {
            return undefined;
        }

        const result = await this.channel.action(this.actionUrl, this.seq, actionId);

        if (result.outcome === Outcome.Accepted || result.outcome === Outcome.Stale) {
            // `409` — l'écran était en retard d'un état. Silencieux, comme partout dans ce dossier.
            return this.resume();
        }

        if (result.outcome !== Outcome.Dropped) {
            // `422` ou panne : la pile de toasts l'affiche, avec le code fermé et la règle. C'est
            // ici que `listener_event_unemitted` se dit (`#ses-unites`).
            this.notify(result);
        }

        return undefined;
    }
}

/* ---- Utilitaires ------------------------------------------------------------- */

function releaseCard(node) {
    delete node.dataset[GESTURE];
    node.draggable = false;
    node.removeAttribute('tabindex');
    node.removeAttribute('role');
    node.removeAttribute('title');
    node.removeAttribute('aria-label');
    node.classList.remove('fx-source');
}

