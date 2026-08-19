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
 * <a id="ce-quil-rend"></a>
 * ## Ce qu'il rend — la carte Pending, et rien d'autre
 *
 * Le module porte le nom de l'HÔTE et non du geste, parce que la **tranche 8** l'étend (tête,
 * ordre, items Finalized, capacités, voile, transition `is-final`) au lieu d'en écrire un second.
 * Ce que 5.3 y met est ce que §12.13 appelle un item Pending, réduit à la seule chose qu'on ait à
 * montrer aujourd'hui :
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
 *  - **le mot** (§17 : la forme ne porte pas seule) — `.rb-chain__state` du thème, « EN ATTENTE »
 *    avec la puce `.rb-ruleref` **444**, le vocabulaire que la section 30.2 donne à un item
 *    Pending ;
 *  - **le marquage** : `data-unplay="unplay:{instance}"` quand `controller === viewerSeat`, avec
 *    `tabindex="0"`. Pas de `role="button"` — il promettrait une activation à Entrée/Espace que
 *    rien ne fournit, la raison que 5.2 a donnée pour les cartes de la main.
 *
 * Ce qu'il **ne** rend pas, et c'est la tranche 8 : la tête, l'ordre, les items Finalized (un sort
 * dans sa fenêtre de Reactions), les capacités, et le **voile** — `[data-chain-veil]` reste masqué,
 * parce qu'à `z-index: 29` sur toute l'aire il prendrait les clics des runes que le joueur doit
 * précisément taper.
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
 *  - **il ne décide pas si la carte PEUT être reprise.** Pending ou Finalized, la plus ancienne ou
 *    non : il marque ce que la projection sert `status: pending`, et le moteur dit le reste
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

/** Ce que porte le mot sous la face — 354.2, et la règle de l'attente qu'il commente. */
const PENDING_WORD = 'EN ATTENTE';
const PENDING_RULE = '444';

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
 * Les cartes que la Chain porte en **Pending**, dans l'ordre où la projection les sert.
 *
 * Au plus une à la fois aujourd'hui — l'offre d'une attente `pay` ne contient aucun `play:`, donc
 * rien ne peut en poser une seconde — mais la fonction rend une liste : c'est ce que le champ
 * porte, et affirmer l'unicité ici serait une règle appliquée dans le navigateur.
 *
 * **Aucun filtre sur le spectateur** : la Chain est publique (108.1.b, 328 pose le carton face
 * visible), et masquer un item rendrait les Reactions injouables. Le siège décide de la **marque**,
 * jamais du rendu (`#ce-quil-ne-fait-pas`).
 *
 * @param   {?{chain?: {items?: Array<object>}}} projection
 * @returns {Array<object>}
 */
export function pendingCards(projection) {
    return (projection?.chain?.items ?? []).filter(
        (item) => item?.status === 'pending' && CARD_KINDS.has(item?.kind),
    );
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
        /* L'exemplaire actuellement dessiné, ou `null` — la clef de réconciliation : tant que la
           même carte attend, le nœud est GARDÉ et le focus clavier survit aux taps de rune
           (`board.js` `#flux-reconcilie`, la leçon de la tranche 4). */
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
        const [item = null] = pendingCards(projection);

        this.seq = projection?.seq ?? null;

        if (this.host === null) {
            return;
        }

        // Un état neuf DÉSARME : le `seq` a bougé, donc la question n'est peut-être plus la même,
        // et un armement qui traverserait les états ferait partir une reprise sur un clic isolé.
        this.arming.disarm();

        if (item === null) {
            this.clear();

            return;
        }

        if (item.card?.cardId === undefined || item.card?.cardId === null) {
            // 328 pose le carton FACE VISIBLE : un item de sorte carte que la projection ne décrit
            // pas est un défaut de payload, et en dessiner le dos affirmerait le contraire de la
            // règle. On se tait à l'écran et on crie à la console — jamais l'inverse.
            console.error(`[session] item de Chain sans carte décrite : ${item.instanceId}`);
            this.clear();

            return;
        }

        this.draw(item, viewer);
    }

    /** L'hôte redevient vide et `hidden` — et le voile n'a jamais été montré (`#ce-quil-rend`). */
    clear() {
        this.rendered = null;
        this.host.replaceChildren();
        this.host.hidden = true;
    }

    /**
     * La face, le mot, et la marque du geste.
     *
     * **Le nœud est gardé par instance** : tant que la même carte attend, ni la face ni le mot ne
     * sont reconstruits, donc un focus clavier survit à un tap de rune — et l'animation d'entrée du
     * C4 ne rejoue pas, ce qui est ce que « déclenché et terminé, jamais en boucle » veut dire
     * (`rb-bd-fx.css` `#c4`).
     */
    draw(item, viewer) {
        this.host.hidden = false;

        if (this.rendered !== item.instanceId) {
            this.rendered = item.instanceId;

            const card = face(item.card);
            // C4 — les scanlines portent l'état tant que la carte est Pending, et le décalage joue
            // UNE fois : il part à l'insertion du nœud, et le nœud n'est plus recréé tant que la
            // carte attend. Voir `rb-bd-fx.css`.
            card.classList.add('fx-glitch');

            const state = document.createElement('p');
            state.className = 'rb-chain__state';
            state.append(PENDING_WORD, ' ', span('rb-ruleref', PENDING_RULE));

            this.host.replaceChildren(card, state);
        }

        this.mark(this.host.querySelector('.rb-bd__face'), item, viewer);
    }

    /**
     * La marque du geste — posée pour le **contrôleur de l'item**, et pour lui seul.
     *
     * Ce n'est pas la 337.1 appliquée à l'écran : c'est le même rendu que `data-rune-gesture`, où
     * « la Base de l'adversaire n'a aucune attente pour le spectateur ». Un compte sans siège voit
     * la carte (108.1.b) et ne la reprend pas.
     */
    mark(node, item, viewer) {
        if (node === null) {
            return;
        }

        const name = item.card?.name ?? item.card?.cardId ?? 'Carte';
        const owned = viewer !== null && item.controller === viewer;

        if (!owned) {
            node.removeAttribute('data-unplay');
            node.removeAttribute('data-unplay-armed');
            node.removeAttribute('tabindex');
            node.removeAttribute('title');
            node.setAttribute('aria-label', `${name} — ${PENDING_WORD.toLowerCase()} (${PENDING_RULE})`);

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
