/*
 * LA CARTE QUI ATTEND SON PAIEMENT, ET SA REPRISE (354.2, 444.2.a → 358.5).
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Sous-tranche 5.3 de la task-19, et elle referme la moitié VISIBLE de 5.1 et de
 * 5.2 : depuis 5.1.2, poser une carte sans avoir tapé ses runes est parfaitement légal — la carte
 * quitte la main, va sur la Chain en **Pending** (354.1, 354.2) et le moteur attend les taps —
 * mais le plateau ne la montrait **nulle part**, et personne ne pouvait la reprendre à la souris.
 *
 * <a id="ou-elle-se-rend"></a>
 * ## Elle se rend dans l'hôte Chain, et c'est un ⚖️ tranché (Raulnet, 2026-08-19)
 *
 * `[data-chain]` (§12.13, section 30 du thème) est **là où le moteur la met** : la 328 fait de la
 * Chain une *Non-Board Zone* et la 108.1.b la rend publique, la place existe dans le gabarit depuis
 * la task-12, et un sort comme une unité y ont un endroit. Le prix est nommé — la carte « saute »
 * du point de dépôt vers le coin haut-droit de l'aire.
 *
 * Les deux autres endroits ont été écartés, chacun pour une raison de règle :
 *
 *  - **à la Location choisie** (`choices.location`) : ce serait dire qu'elle est sur le Board avant
 *    la 359.2, et un sort reçoit `base` **du moteur** par défaut et non du joueur — il n'aurait donc
 *    pas d'endroit honnête ;
 *  - **dans la main, grisée** : il faudrait recomposer la main (celle qui est servie, plus l'item
 *    Pending du spectateur), mentir sur la zone (elle l'a quittée, 354.1), l'atténuation Closed du
 *    thème ne l'atteindrait pas (la main est un overlay hors de `.rb-bd`), et un Chosen Champion
 *    devrait revenir dans sa case et non dans l'éventail.
 *
 * <a id="le-sort-finalise"></a>
 * ## Et le sort FINALISÉ depuis la sous-tranche 5.4 — ⚖️ tranché (Raulnet, 2026-08-20)
 *
 * Le cadrage de 5.4 laissait toute la Chain à la tranche 8 ; à la lettre, le bandeau « Vous pouvez
 * réagir » aurait annoncé une fenêtre **sans montrer à quoi** — une question sans objet, ce que
 * UX §39 ne peut pas vouloir. Un sort finalisé *lingers* sur la Chain (359.3) pendant toute la
 * fenêtre de la 359.3.c : c'est exactement ce qu'on réagit contre, donc c'est ce qu'il faut voir.
 *
 * L'extension est **minimale**, et la table dit tout ce qui change :
 *
 * | Statut | Mot | Puce | C4 | `data-unplay` |
 * |---|---|---|---|---|
 * | `pending` | « EN ATTENTE » | `444` | oui | contrôleur seul |
 * | `finalized` | « FINALISÉ » | `359.3` | **non** | **jamais** |
 *
 * Le **C4 reste aux Pending seuls** : il marque « attend TON paiement », et le poser sur un sort
 * qui résout dirait deux choses avec un seul signe. Et **aucune marque de reprise sur un
 * Finalized** — il n'y a plus rien à défaire (358.5 ; le moteur répondrait `nothing_to_withdraw` à
 * qui contournerait la marque).
 *
 * Ce qui reste à la **tranche 8** : la tête, l'ordre affiché, le voile, les capacités et la
 * transition `is-final`.
 *
 * <a id="ce-quil-rend"></a>
 * ## Ce qu'il rend — les items-cartes, et rien d'autre
 *
 * Le module porte le nom de l'HÔTE et non du geste, parce que la **tranche 8** l'étend (tête,
 * ordre, capacités, voile, transition `is-final`) au lieu d'en écrire un second. Ce qu'il y met
 * est ce que §12.13 appelle un item, réduit à la seule chose qu'on ait à montrer aujourd'hui :
 *
 *  - **la face** vient de `cards.js face(card)`, la même fabrique que la main et le plateau — donc
 *    `data-instance-id`, `data-card-id`, `data-card-name`, et **la touche `I`** (`preview.js`)
 *    marchent sans une ligne. C'est un `.rb-bd__face` dans `.rb-bd`, donc **l'atténuation Closed du
 *    thème s'y applique telle quelle** (`.rb-bd[data-state$="closed"] .rb-bd__face:not([data-playable])`) :
 *    c'est ce que « grisée » veut dire, et c'est la première fois que cette règle du thème
 *    s'applique à ce pour quoi elle a été écrite. À savoir avant de s'en étonner à l'écran : **tout
 *    le plateau est à 42 % pendant une attente `pay`** depuis la tranche 1 (constaté, non
 *    contourné — la marque positive `[data-playable]` est une remontée au design), donc la carte
 *    Pending n'est pas *plus* grise que le reste ; elle est **ailleurs** (l'hôte) et **marquée**
 *    (C4, plus le mot) ;
 *  - **le mot** (§17 : la forme ne porte pas seule) — `.rb-chain__state` du thème, le vocabulaire
 *    que la section 30.2 donne aux deux statuts (`#le-sort-finalise`), avec sa puce `.rb-ruleref` ;
 *  - **le marquage** : `data-unplay="unplay:{instance}"` quand l'item est **Pending** et que
 *    `controller === viewerSeat`, avec `tabindex="0"`. Pas de `role="button"` — il promettrait une
 *    activation à Entrée/Espace que rien ne fournit, la raison que 5.2 a donnée pour les cartes de
 *    la main.
 *
 * **Plusieurs items s'empilent**, dans l'ordre servi et le plus récent en bas — l'ordre de lecture
 * de la liste. `[sort finalisé, Reaction Pending]` est le cas réel : jouer une Reaction dans la
 * fenêtre pose une seconde carte au-dessus de la première (338.1.a.4). La flèche « résout du
 * haut » est la tête de la tranche 8, et c'est elle qui dira le sens de résolution (340.1).
 *
 * Ce qu'il **ne** rend pas, et c'est la tranche 8 : la tête, l'ordre affiché, les capacités
 * (`card: null`), et le **voile** — `[data-chain-veil]` reste masqué, parce qu'à `z-index: 29` sur
 * toute l'aire il prendrait les clics des runes que le joueur doit précisément taper.
 *
 * <a id="ce-quil-ne-fait-pas"></a>
 * ## Ce qu'il ne fait pas — et c'est le critère de recette
 *
 *  - **il ne lit pas `legalActions`.** Pas une ligne de ce dossier ne nomme ce champ : l'identifiant
 *    est **composé** dans la grammaire du moteur (`RiftboundTurnActions::unplayActionId()`), et le
 *    `422` s'affiche. `mulligan.js` `#composer-nest-pas-decider` a écrit une fois pour tout ce
 *    dossier pourquoi **chercher, c'est filtrer** ;
 *  - **il ne décide pas QUI peut reprendre.** Il marque la carte du spectateur et envoie ; le
 *    moteur refuse l'autre siège (`not_your_seat`, 312.1.b). Ce n'est pas la 337.1 appliquée à
 *    l'écran, c'est le même rendu que les runes d'en face — non saisissables parce qu'elles n'ont
 *    aucune attente pour le spectateur (`runes.js` `#ce-quil-ne-fait-pas`) ;
 *  - **il ne décide pas si la carte PEUT être reprise.** La plus ancienne Pending ou non : il
 *    marque ce que la projection sert `status: pending`, et le moteur dit le reste
 *    (`nothing_to_withdraw`, 358.5) ;
 *  - **il ne filtre pas sur `viewerSeat` avant de RENDRE.** La Chain est publique (108.1.b) : un
 *    compte sans siège, ou le siège d'en face, voit la carte Pending — il ne la reprend pas ;
 *  - **il ne recalcule aucun coût.** Ce qui reste à payer est `awaiting.detail`, lu mot pour mot
 *    par `chrome.js` (`translate.js remainingCostLine()`) ;
 *  - **il ne repeint pas le plateau** depuis la réponse d'un geste : `GET /state` reste le seul
 *    chemin, comme pour la boucle, la modale, la 305, les runes et le glisser-déposer.
 *
 * <a id="armer-puis-confirmer"></a>
 * ## Le « double clic droit » n'existe pas — on ARME, puis on CONFIRME
 *
 * Le ⚖️ de 5.1 dit « double clic droit = reprise carte + runes ». Le navigateur ne connaît pas le
 * double clic **droit** : `dblclick` ne part que pour le bouton principal, et `contextmenu` arrive
 * un par un, sans compte fiable. Deux façons de le composer, une seule retenue :
 *
 *  - **écartée — une fenêtre de temps** (deux `contextmenu` à moins de N ms) : N serait le seul
 *    nombre CHOISI de ce dossier, et rien ne le mesure — le délai de double clic du système n'est
 *    pas lisible depuis le navigateur ;
 *  - **retenue — armer puis confirmer** : le premier clic droit sur la carte Pending l'**arme**
 *    (`data-unplay-armed`, l'`aria-label` et le `title` disent « clic droit à nouveau pour la
 *    reprendre »), le second **envoie**. Tout autre geste désarme — un clic gauche n'importe où,
 *    `Échap`, ou un nouvel état (le `seq` a bougé, donc la question n'est peut-être plus la même).
 *    Aucune constante, un état lisible, et le geste reste **délibéré**, ce qu'un double clic
 *    promettait.
 *
 * Le menu contextuel n'est coupé **que** sur la carte Pending marquée, exactement comme il ne l'est
 * que sur une rune (`runes.js`) : le couper partout prendrait à l'utilisateur son inspecteur et ses
 * raccourcis sur un écran dont l'immense majorité des pixels n'a aucun geste.
 *
 * <a id="le-clavier"></a>
 * ## Au clavier — la même touche, et pas une lettre inventée
 *
 * `runes.js` `#le-clavier` a écrit la règle : le geste souris **est** un clic droit, donc son nom
 * au clavier est la **touche Menu contextuel** (et `Shift+F10`, que les navigateurs traitent comme
 * son synonyme). Une fois pour armer, une seconde pour envoyer ; `Échap` désarme. Une lettre serait
 * un raccourci que cet écran inventerait, et qui entrerait en collision avec le premier champ de
 * saisie qu'on y posera.
 */

import { Outcome } from './api.js';
import { face, span } from './cards.js';

/**
 * Le préfixe de la reprise — `RiftboundTurnActions::UNPLAY`.
 *
 * `unplay` et non `withdraw`/`cancel` : c'est l'inverse exact de `play:` — la 358.5 défait le
 * **Process of Play**, pas un paiement — et un identifiant se lit à côté de son contraire dans un
 * journal.
 */
export const UNPLAY = 'unplay';

/**
 * Les sortes d'item de Chain qui sont une **carte**, et donc les seules que 5.3 rende.
 *
 * Vocabulaire **fermé**, miroir de `ChainItemKind` : `spell` (328), `permanent` (351.1) et pas
 * `ability` (400). Une capacité déclenchée posée au-dessus de la carte qui attend (le cas
 * `#au-dessus` de 5.1.5) porte `card: null` et n'a rien à dessiner ici — c'est un item de la
 * tranche 8, et la reprise l'emporte côté moteur sans que le front ait à le savoir
 * (`detail.undone`).
 *
 * Le `token` de la 328.1 n'y figure pas, pour la raison qui le tient hors de l'enum du moteur :
 * rien n'en produit, et une valeur sans producteur est une promesse que rien ne tient.
 */
export const CARD_KINDS = new Set(['spell', 'permanent']);

/**
 * Ce que porte le mot sous la face, par **statut** — vocabulaire fermé, miroir de
 * `ChainItemStatus` (329).
 *
 * La règle citée est celle qui décrit **ce statut-là** et pas la sorte de l'item : la 444 pour un
 * Pending, parce que ce qui le retient est son paiement (354.2) ; la 359.3 pour un Finalized,
 * parce que ce qui le retient est qu'un sort *lingers* sur la Chain le temps de la fenêtre.
 * `item.rule` (servi) dit la sorte — `spell`/`permanent` — et répondrait à une autre question.
 *
 * Un statut absent de cette table n'est pas rendu : c'est le même refus que `CARD_KINDS`, et il
 * n'y en a pas de troisième aujourd'hui.
 */
const STATES = {
    pending: { word: 'EN ATTENTE', rule: '444' },
    finalized: { word: 'FINALISÉ', rule: '359.3' },
};

/** Le statut qui, seul, attend un paiement — donc le seul que le C4 marque et qu'une reprise défait. */
const PENDING = 'pending';

/** Ce que le survol dit d'une carte Pending reprenable, avant et après l'armement. */
const HINT = {
    idle: 'En attente de paiement (444) — clic droit (ou touche Menu contextuel) pour la reprendre',
    armed: 'Clic droit à nouveau pour reprendre la carte et ses runes (444.2.a)',
};

/**
 * `unplay:{instance}` — la grammaire du moteur, mot pour mot
 * (`RiftboundTurnActions::unplayActionId()`).
 *
 * **Rien n'est échappé, et c'est voulu** : un identifiant d'instance contient lui-même des
 * deux-points (`p0:main-3:0`), et le serveur ne découpe rien ici — tout ce qui suit le préfixe est
 * l'instance, points compris (`RiftboundTurnActions::parseUnplay()`). Un `encodeURIComponent` bien
 * intentionné rendrait l'identifiant introuvable.
 *
 * @param   {string} instanceId
 * @returns {string}
 */
export function unplayActionId(instanceId) {
    return `${UNPLAY}:${instanceId}`;
}

/**
 * Les items de la Chain qui sont une **carte**, dans l'ordre où la projection les sert.
 *
 * Elle s'appelait `pendingCards()` jusqu'à la sous-tranche 5.4 et ne rendait que les Pending ; le
 * ⚖️ de 5.4 y a fait entrer les **Finalized** (`#le-sort-finalise`), donc le nom qui les excluait
 * est devenu faux. Ce qui n'a pas bougé est le filtre par **sorte** : une capacité (400) porte
 * `card: null` et n'a rien à dessiner ici.
 *
 * **L'ordre servi est GARDÉ** : la 340.1 résout du plus récent, et c'est le serveur qui décide de
 * l'ordre. Un tri d'écran serait une seconde définition de « la plus ancienne Pending » (337.1).
 *
 * **Aucun filtre sur le spectateur** : la Chain est publique (108.1.b, 328 pose le carton face
 * visible), et masquer un item rendrait les Reactions injouables. Le siège décide de la **marque**,
 * jamais du rendu (`#ce-quil-ne-fait-pas`).
 *
 * @param   {?{chain?: {items?: Array<object>}}} projection
 * @returns {Array<object>}
 */
export function cardItems(projection) {
    return (projection?.chain?.items ?? []).filter(
        (item) => CARD_KINDS.has(item?.kind) && stateOf(item) !== null,
    );
}

/**
 * Le mot et la puce d'un item, d'après son **statut** — voir `STATES`.
 *
 * Exportée parce que c'est la moitié de la table que `make js-test` peut éprouver : le rendu est du
 * DOM, le vocabulaire n'en est pas, et c'est le vocabulaire qui ment quand il se trompe de statut.
 *
 * @param   {?{status?: string}} item
 * @returns {?{word: string, rule: string}}
 */
export function stateOf(item) {
    const status = item?.status;

    // `Object.hasOwn` et pas un `??` : `STATES['constructor']` rendrait une fonction, donc un statut
    // servi sous ce nom passerait pour connu. Le vocabulaire est fermé, la lecture doit l'être aussi.
    return typeof status === 'string' && Object.hasOwn(STATES, status) ? STATES[status] : null;
}

/**
 * Cet item porte-t-il la marque de reprise pour le siège qui regarde ?
 *
 * **Deux conditions et pas une**, et c'est ce que la sous-tranche 5.4 a ajouté : le statut
 * (`pending` — un Finalized n'a plus d'acte de jeu à défaire, 358.5) **et** le contrôleur (312.1.b
 * ne donne aucune parole à l'autre siège). Elle est pure et exportée pour la même raison que
 * `stateOf()` : c'est la règle d'affichage, pas son rendu.
 *
 * Ce n'est pas la 337.1 appliquée à l'écran (`#ce-quil-ne-fait-pas`) : le moteur reste seul à
 * refuser, cette fonction ne décide que d'une **marque**.
 *
 * @param   {?{status?: string, controller?: number}} item
 * @param   {?number} viewerSeat
 * @returns {boolean}
 */
export function withdrawable(item, viewerSeat) {
    return item?.status === PENDING
        && typeof viewerSeat === 'number'
        && item.controller === viewerSeat;
}

/**
 * Ce qu'un geste de reprise produit — vocabulaire **fermé**, deux valeurs pour deux conduites.
 */
export const Press = {
    /** Le premier geste : la carte est armée, rien ne part. */
    Arm: 'arm',
    /** Le second sur la MÊME carte : la Command part. */
    Send: 'send',
};

/**
 * L'armement — voir « [armer puis confirmer](#armer-puis-confirmer) ».
 *
 * Une classe pure, sans DOM et sans horloge : c'est ce qui la rend éprouvable par `make js-test`,
 * et c'est aussi ce qui garantit qu'aucune constante de temps ne s'y glisse un jour.
 */
export class Arming {
    constructor() {
        /** L'exemplaire armé, ou `null`. Un seul à la fois : armer ailleurs désarme ici. */
        this.instanceId = null;
    }

    /**
     * Le geste a eu lieu sur cet exemplaire : arme-t-on, ou envoie-t-on ?
     *
     * L'armement **tombe** avec l'envoi : la Command part une fois, et un troisième clic droit
     * réarme au lieu de renvoyer — sans quoi un pavé tactile bavard enverrait deux reprises dont
     * la seconde serait refusée pour une raison que personne ne relierait à son geste.
     *
     * @param   {string} instanceId
     * @returns {string} une valeur de `Press`
     */
    press(instanceId) {
        if (this.instanceId === instanceId) {
            this.instanceId = null;

            return Press.Send;
        }

        this.instanceId = instanceId;

        return Press.Arm;
    }

    /** Tout autre geste : un clic gauche, `Échap`, ou un état neuf. */
    disarm() {
        this.instanceId = null;
    }

    /** @param {?string} instanceId */
    armed(instanceId) {
        return this.instanceId !== null && this.instanceId === instanceId;
    }
}

export class ChainView {
    /**
     * @param {HTMLElement} board   `#board`, d'où l'hôte est atteint par `data-*` — jamais par une
     *                              imbrication. C'est aussi `.rb-bd` lui-même, donc l'atténuation
     *                              Closed du thème couvre ce qu'on y met
     * @param {object}   options
     * @param {object}   options.channel   le canal de Commands d'`api.js` — **le seul chemin HTTP**
     *                                     de cet écran, donc le seul endroit où vit le garde du
     *                                     double envoi. Une reprise n'a pas de bouton à éteindre
     * @param {string}   options.actionUrl `POST /action`, lue dans le `data-*` du gabarit où
     *                                     `path()` l'a écrite
     * @param {Function} options.resume    ce que l'écran fait d'un geste accepté — relire l'état et
     *                                     redemander des pas
     * @param {Function} options.notice    ce qu'il fait d'un refus : la pile de toasts l'affiche,
     *                                     et elle seule (§14.2, `toast.js`)
     */
    constructor(board, { channel, actionUrl, resume, notice }) {
        this.board = board;
        this.host = board.querySelector('[data-chain]');
        // `[data-chain-veil]` n'est PAS retenu, et c'est délibéré : ce module ne doit pas pouvoir le
        // montrer. À `z-index: 29` sur toute l'aire, il prendrait les clics des runes que le joueur
        // doit précisément taper (`#ce-quil-rend`) — la tranche 8 le rendra avec la Chain entière.
        this.channel = channel;
        this.actionUrl = actionUrl;
        this.resume = resume;
        this.notify = notice;
        this.arming = new Arming();
        /* Les clefs des items actuellement dessinés, dans l'ordre, ou `null` — la réconciliation :
           tant que la MÊME liste attend, les nœuds sont GARDÉS et le focus clavier survit aux taps
           de rune (`board.js` `#flux-reconcilie`, la leçon de la tranche 4).

           <a id="la-clef"></a>
           LA CLEF PORTE LE STATUT ET PAS SEULEMENT L'EXEMPLAIRE (sous-tranche 5.4), donc un item
           qui passe de Pending à Finalized est REDESSINÉ. C'est voulu, et c'est le seul choix qui
           tienne les trois marques ensemble : le mot, la puce, le C4 et `data-unplay` changent tous
           les quatre à cet instant précis. Garder le nœud demanderait de défaire chacun à la main —
           dont le C4, dont la classe est justement ce qui déclenche l'animation d'entrée — pour
           conserver un focus qui disparaît de toute façon avec la marque de reprise. Ce que la
           réconciliation protège reste protégé : tant que la carte ATTEND, rien ne bouge. */
        this.rendered = null;
        /* Le rang de l'état qu'on a sous les yeux. Il part avec la Command, et c'est lui qui rend
           un `409` possible : un compteur local ne vieillirait jamais. */
        this.seq = null;
    }

    /**
     * Les trois écoutes, posées une seule fois.
     *
     * **Le clic gauche et `Échap` s'écoutent depuis `document`**, parce que « tout autre geste
     * désarme » n'a de sens qu'au-delà du plateau : un clic sur le bandeau, sur la main ou sur un
     * toast est exactement le genre de geste qui doit défaire un armement. Le clic droit et la
     * touche Menu, eux, ne concernent que la face marquée et se délèguent depuis `#board`, comme
     * les gestes de rune.
     */
    bind() {
        this.board.addEventListener('contextmenu', (event) => this.onContextMenu(event));
        document.addEventListener('click', () => this.setArmed(null));
        document.addEventListener('keydown', (event) => this.onKeyDown(event));
    }

    /**
     * Rendre l'hôte d'après le dernier état — et rien d'autre.
     *
     * Appelée à **chaque** état, comme le plateau, les runes, le glissé, le chrome et la modale :
     * une seule source, un seul moment. Elle passe **après** `BoardView.render()` — non pas qu'il
     * touche à cet hôte (il ne le touche pas), mais parce que c'est lui qui vient d'écrire le
     * `data-state` du plateau dont dépend l'atténuation de la face qu'on y pose.
     *
     * @param {?{projection?: object}} data la charge utile de `GET /state`
     */
    render(data) {
        const projection = data?.projection ?? null;
        const viewer = typeof projection?.viewerSeat === 'number' ? projection.viewerSeat : null;

        this.seq = projection?.seq ?? null;

        if (this.host === null) {
            return;
        }

        // Un état neuf DÉSARME : le `seq` a bougé, donc la question n'est peut-être plus la même,
        // et un armement qui traverserait les états ferait partir une reprise sur un clic isolé.
        this.arming.disarm();

        // 328 pose le carton FACE VISIBLE : un item de sorte carte que la projection ne décrit pas
        // est un défaut de payload, et en dessiner le dos affirmerait le contraire de la règle. On
        // se tait à l'écran et on crie à la console — jamais l'inverse. Il est écarté SEUL depuis
        // 5.4 : la liste peut en porter plusieurs, et vider l'hôte entier cacherait les items sains
        // pour le défaut d'un voisin.
        const items = cardItems(projection).filter((item) => {
            if (item.card?.cardId === undefined || item.card?.cardId === null) {
                console.error(`[session] item de Chain sans carte décrite : ${item.instanceId}`);

                return false;
            }

            return true;
        });

        if (items.length === 0) {
            this.clear();

            return;
        }

        this.draw(items, viewer);
    }

    /** L'hôte redevient vide et `hidden` — et le voile n'a jamais été montré (`#ce-quil-rend`). */
    clear() {
        this.rendered = null;
        this.host.replaceChildren();
        this.host.hidden = true;
    }

    /**
     * Les faces, les mots, et la marque du geste — dans l'ordre servi, le plus récent en bas.
     *
     * **Les nœuds sont gardés tant que la liste des clefs ne bouge pas** : tant que la même carte
     * attend, ni la face ni le mot ne sont reconstruits, donc un focus clavier survit à un tap de
     * rune — et l'animation d'entrée du C4 ne rejoue pas, ce qui est ce que « déclenché et terminé,
     * jamais en boucle » veut dire (`rb-bd-fx.css` `#c4`). La clef porte le statut : voir
     * `#la-clef`.
     */
    draw(items, viewer) {
        this.host.hidden = false;

        const keys = items.map((item) => `${item.instanceId}|${item.status}`);
        if (this.rendered === null || keys.join('\n') !== this.rendered.join('\n')) {
            this.rendered = keys;
            this.host.replaceChildren(...items.flatMap((item) => this.entry(item)));
        }

        // Les faces sont dans l'ordre où on vient de les poser, donc l'index de l'une est celui de
        // son item — la fabrique en met exactement une par item.
        const faces = this.host.querySelectorAll('.rb-bd__face');
        items.forEach((item, index) => this.mark(faces[index] ?? null, item, viewer));
    }

    /**
     * Un item : sa face, puis son mot. Deux nœuds à plat dans la colonne de `.rb-chain`, qui porte
     * déjà son `gap` — la ligne de §12.13 (`.rb-chain__item`, un ordinal et un nom) est la
     * tranche 8.
     *
     * @param   {object} item
     * @returns {Array<HTMLElement>}
     */
    entry(item) {
        const { word, rule } = stateOf(item);
        const card = face(item.card);

        if (item.status === PENDING) {
            // C4 — les scanlines portent l'état tant que la carte attend son paiement, et le
            // décalage joue UNE fois : il part à l'insertion du nœud, et le nœud n'est plus recréé
            // tant que le statut ne change pas. Un item FINALIZED ne le porte pas : il n'attend
            // aucun paiement, et le poser dirait deux choses avec un seul signe.
            card.classList.add('fx-glitch');
        }

        const state = document.createElement('p');
        state.className = 'rb-chain__state';
        state.append(word, ' ', span('rb-ruleref', rule));

        return [card, state];
    }

    /**
     * La marque du geste — posée sur un item **Pending** dont le spectateur est le contrôleur, et
     * sur lui seul.
     *
     * Ce n'est pas la 337.1 appliquée à l'écran : c'est le même rendu que `data-rune-gesture`, où
     * « la Base de l'adversaire n'a aucune attente pour le spectateur ». Un compte sans siège voit
     * la carte (108.1.b) et ne la reprend pas.
     *
     * **Un FINALIZED n'est jamais marqué, même pour son contrôleur** (sous-tranche 5.4) : il n'y a
     * plus d'acte de jeu à défaire (358.5), et le moteur répondrait `nothing_to_withdraw`. Marquer
     * ici promettrait un geste que la règle a déjà consommé.
     */
    mark(node, item, viewer) {
        if (node === null) {
            return;
        }

        const { word, rule } = stateOf(item);
        const name = item.card?.name ?? item.card?.cardId ?? 'Carte';

        if (!withdrawable(item, viewer)) {
            node.removeAttribute('data-unplay');
            node.removeAttribute('data-unplay-armed');
            node.removeAttribute('tabindex');
            node.removeAttribute('title');
            node.setAttribute('aria-label', `${name} — ${word.toLowerCase()} (${rule})`);

            return;
        }

        node.dataset.unplay = unplayActionId(item.instanceId);
        // Focalisable SANS `role` — voir « [le clavier](#le-clavier) ». `role="button"` promettrait
        // une activation à Entrée/Espace que rien ne fournit.
        node.tabIndex = 0;
        this.paint(node, false, name);
    }

    /** Ce qu'un armement change à l'écran : un attribut, un `title`, une phrase accessible. */
    paint(node, armed, name) {
        const hint = armed ? HINT.armed : HINT.idle;

        node.toggleAttribute('data-unplay-armed', armed);
        node.title = hint;
        node.setAttribute('aria-label', `${name} — ${hint}`);
    }

    /* ---- Les gestes ---------------------------------------------------------- */

    /**
     * Le clic droit arme, puis envoie — et **le menu contextuel n'est coupé que sur cette face**.
     */
    onContextMenu(event) {
        const node = this.faceUnder(event.target);
        if (node === null) {
            return undefined;
        }

        event.preventDefault();

        return this.press(node);
    }

    /**
     * Le clavier : la touche Menu contextuel (ou `Shift+F10`) sur la face focalisée, `Échap`
     * partout.
     *
     * `Échap` est écouté sans regarder la cible : désarmer n'est pas un geste de jeu, et un joueur
     * qui appuie sur `Échap` après avoir cliqué ailleurs doit voir la marque tomber.
     */
    onKeyDown(event) {
        if (event.key === 'Escape') {
            this.setArmed(null);

            return undefined;
        }

        const node = event.target?.matches?.('[data-unplay]') === true ? event.target : null;
        if (node === null) {
            return undefined;
        }

        // `Shift+F10` est le synonyme que les navigateurs donnent à la touche Menu contextuel, et
        // c'est le seul chemin d'un clavier qui n'a pas cette touche.
        if (event.key !== 'ContextMenu' && !(event.shiftKey && event.key === 'F10')) {
            return undefined;
        }

        event.preventDefault();

        return this.press(node);
    }

    /** La face reprenable sous le pointeur, ou `null`. La marque est la seule porte. */
    faceUnder(target) {
        return target?.closest?.('[data-unplay]') ?? null;
    }

    /**
     * Un geste sur la face : armer, ou envoyer.
     *
     * L'exemplaire vient de `data-instance-id`, que la fabrique a posé — l'identifiant d'action,
     * lui, est déjà composé dans `data-unplay` et part tel quel : le composer deux fois donnerait
     * deux endroits où la grammaire du moteur est écrite.
     */
    press(node) {
        const instanceId = node.dataset.instanceId ?? null;
        if (instanceId === null) {
            return undefined;
        }

        if (this.arming.press(instanceId) === Press.Arm) {
            this.setArmed(node);

            return undefined;
        }

        this.setArmed(null);

        return this.send(node.dataset.unplay ?? null);
    }

    /**
     * Poser ou retirer la marque d'armement — `null` désarme, quelle que soit la carte.
     *
     * Elle passe par le DOM courant et non par un nœud retenu : entre deux gestes, un état a pu
     * remplacer la face, et repeindre un nœud détaché ne dirait rien à personne.
     */
    setArmed(node) {
        if (node === null) {
            this.arming.disarm();
        }

        for (const face_ of this.board.querySelectorAll('[data-unplay]')) {
            const armed = face_ === node;
            this.paint(face_, armed, face_.dataset.cardName ?? face_.dataset.cardId ?? 'Carte');
        }
    }

    /**
     * `POST /api/sessions/{id}/action` avec `{seq, actionId}`, et les quatre conduites d'`api.js`.
     *
     * Rigoureusement celui de `runes.js` et de `drag.js` : un geste de plateau n'a pas de bouton à
     * éteindre, donc le garde qui compte est celui du canal, et un `Dropped` reste **muet** — un
     * geste sans effet n'est pas une erreur du joueur, et lui ouvrir un message le serait (UX §22).
     */
    async send(actionId) {
        if (actionId === null || actionId === undefined || this.seq === null) {
            return undefined;
        }

        const result = await this.channel.action(this.actionUrl, this.seq, actionId);

        if (result.outcome === Outcome.Accepted || result.outcome === Outcome.Stale) {
            // `409` — l'écran était en retard d'un état. Silencieux, comme partout ailleurs dans ce
            // dossier : ce n'est pas un refus, et `resume()` relit. La carte réapparaît dans la
            // main ou dans sa case de Champion parce que la projection l'y sert (444.2.a → 358.5),
            // jamais parce que ce module l'y aurait remise.
            return this.resume();
        }

        if (result.outcome !== Outcome.Dropped) {
            // `422` ou panne : la pile de toasts l'affiche, avec le code fermé et la règle —
            // `not_your_seat` (312.1.b), `action_not_offered` (444), `nothing_to_withdraw` (358.5).
            this.notify(result);
        }

        return undefined;
    }
}
