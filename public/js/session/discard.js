/*
 * DÉFAUSSER UNE CARTE (422.1.a) — le geste de la tranche 7b de la task-19, et le TROISIÈME glissé.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Celui-ci répond à une question posée **au milieu d'une résolution**, ce qu'aucun
 * autre geste de ce dossier ne fait.
 *
 * <a id="la-regle"></a>
 * ## Ce que la 422 demande, et à qui
 *
 * ```
 * 422.1.   Discarding a card is moving it from a player's hand directly into their trash without
 *          activating or executing its normal rules text.
 * 422.1.a. The player who is performing the action chooses which cards to send to their Trash,
 *          and may use Private Information to do so.
 * 422.5.   This action is formatted as "Discard X."
 * ```
 *
 * De la main vers le Trash : le geste EST le mot de la règle, et c'est pour ça qu'il est un glissé
 * et non une modale (cadrage de la sous-tranche 5.1, décision Raulnet : « *un drag and drop, pas de
 * modale* »). On prend la carte, on la pose sur sa défausse.
 *
 * <a id="la-question-est-servie"></a>
 * ## Il n'énumère RIEN — `awaiting.detail` porte la question, et elle est MASQUÉE
 *
 * L'attente `choice` sert quatre clefs (⚖️ n°1, Raulnet 2026-08-22) :
 *
 * | Clef | Ce qu'elle dit | Ce que ce module en fait |
 * |---|---|---|
 * | `stepIndex` | à quelle instruction on répond | il entre dans l'identifiant composé |
 * | `remaining` | combien de cartes restent à désigner (422.5) | il le DIT, en texte (`chrome.js`) |
 * | `source` | quelle carte demande | il la NOMME, en texte |
 * | `candidates` | parmi quelles cartes on choisit | il marque celles que la main dessine |
 *
 * **Le `detail` est ABSENT pour l'autre siège**, et c'est unique dans ce payload : les candidates
 * sont une main (108.7, 128) et la 422.1.a dit « *may use **Private Information*** ». Ce module n'a
 * donc rien à masquer lui-même — il ne reçoit rien à masquer, ce qui est la seule façon sûre.
 *
 * **Aucune candidate ne porte d'identifiant d'action** : ce module **compose**
 * `choice:{stepIndex}:{instanceId}` — la grammaire de `RiftboundChoiceActions::actionId()`, mot pour
 * mot — comme `target.js` compose `target:` et `drag.js` `play:`.
 *
 * <a id="deux-gestes-une-carte"></a>
 * ## Une carte de main promet DEUX gestes, et un seul doit partir
 *
 * `drag.js` rend saisissable **toute** carte de la main du spectateur (`data-play-gesture`), et une
 * candidate de défausse en est une. Les deux modules écoutent `dragstart` — l'un depuis `document`,
 * l'autre aussi —, donc sans arbitrage un même glissé composerait un `play:` **et** un `choice:`.
 *
 * La règle appliquée est celle que la tranche 7a a posée : **la question ouverte gagne le nœud**. En
 * marquant une candidate, ce module RETIRE `data-play-gesture`, la porte que `drag.js` s'est donnée,
 * et `drag.js` la repose à l'état suivant (son rendu passe avant, `main.js`). Rien n'est décidé pour
 * autant : ce n'est pas une légalité calculée, c'est `awaiting` rendu sous forme d'affordance.
 *
 * **Et la cible du glissé n'est pas la même** : `drag.js` n'écoute que `[data-drop]` (les trois
 * Locations de la 355.2), celui-ci que `[data-discard-drop]` (la case Trash du spectateur). Les deux
 * hôtes sont disjoints, donc un lâcher n'appartient qu'à l'un.
 *
 * ## Ce qu'il ne fait pas
 *
 *  - **il ne choisit pas.** Jeter la bonne carte est une décision de joueur, et pour une machine
 *    c'est un profil d'IA que rien ne mesure encore (`FirstCardInHandPolicy` `#aveu`) ;
 *  - **il ne compte pas.** « Discard 2 » pose deux questions successives (422.5) : ce module envoie
 *    une carte, relit l'état, et la question suivante arrive servie s'il en reste une ;
 *  - **il ne ferme pas la question.** Rien à l'écran ne suppose que la réponse a suffi — c'est
 *    `GET /state` qui le dira, comme pour tous les gestes de ce dossier ;
 *  - **il ne lit pas `legalActions`** — le champ n'est plus servi, et pas une ligne de ce dossier ne
 *    le nomme.
 */

import { Outcome } from './api.js';
import { sideOf } from './translate.js';

/**
 * Le préfixe d'un choix — `RiftboundChoiceActions::CHOICE`.
 *
 * **`choice` et non `discard`**, et le mot est celui de l'ATTENTE plutôt que du geste : la défausse
 * est ce que la 422.1 fait de la réponse. Le jour où une seconde instruction fera choisir — les
 * modes à puces de la 355.3, qui n'ont toujours aucun producteur —, elle empruntera le même verbe.
 */
export const CHOICE = 'choice';

/** La marque d'une candidate — l'unique porte du geste, comme `data-move-gesture` pour le Move. */
const GESTURE = 'discardGesture';

/** La marque de la case qui reçoit — la défausse du spectateur, et elle seule. */
const DROP = 'discardDrop';

/** La porte que `drag.js` se donne, et que ce module retire à ce qu'il claime — `#deux-gestes-une-carte`. */
const PLAY_GESTURE = 'playGesture';

/** Le type MIME du transfert — voir `drag.js` : rien n'y transite, il est là parce que Firefox l'exige. */
const MIME = 'application/x-riftbound-discard';

/** Ce que le survol dit d'une candidate. */
const HINT = 'Glisser vers la défausse pour la défausser (422.1.a) — Entrée : la désigner';

/**
 * `choice:{stepIndex}:{instance}` — la grammaire du moteur, mot pour mot
 * (`RiftboundChoiceActions::actionId()`).
 *
 * **Le rang vient en PREMIER**, comme pour `target:` et à l'inverse de `move:` : un identifiant
 * d'instance contient lui-même des deux-points (`p0:main-3:0`), un rang est un entier, donc
 * `explode(':', $id, 3)` suffit côté serveur. Rien n'est échappé, ici comme pour les trois autres
 * verbes.
 *
 * @param {number} stepIndex
 * @param {string} instanceId
 */
export function choiceActionId(stepIndex, instanceId) {
    return `${CHOICE}:${stepIndex}:${instanceId}`;
}

/**
 * L'identifiant que désigner cette carte envoie, ou `null` quand il n'y a rien à composer.
 *
 * Les deux `null` disent la même chose — « la question n'est pas posée » : pas de `stepIndex` servi
 * (donc aucune attente `choice` en cours, ou une attente adressée à l'autre siège, dont le `detail`
 * est **absent**), ou aucune carte désignée. **Il ne vérifie pas l'appartenance aux candidates**, et
 * c'est délibéré : composer n'est pas décider (`mulligan.js` `#composer-nest-pas-decider`), et c'est
 * `POST /action` qui confronte l'identifiant à l'offre.
 *
 * @param   {?{stepIndex?: number}} detail `awaiting.detail`, tel qu'il est servi
 * @param   {?string} instanceId la carte désignée
 * @returns {?string}
 */
export function choiceAction(detail, instanceId) {
    if (typeof instanceId !== 'string' || instanceId === '') {
        return null;
    }

    const step = detail?.stepIndex;

    return Number.isInteger(step) && step >= 0 ? choiceActionId(step, instanceId) : null;
}

/**
 * Les instances que l'attente offre — lues, jamais déduites.
 *
 * Un `Set` plutôt qu'un tableau parce que le seul usage est l'appartenance, et une **comparaison**
 * plutôt qu'un sélecteur d'attribut pour la raison que `move.js armedCard()` a payée : un
 * `instanceId` porte des deux-points, qu'il faudrait échapper dans un sélecteur.
 *
 * @param   {?{candidates?: Array<{instanceId?: string}>}} detail
 * @returns {Set<string>}
 */
export function candidateIds(detail) {
    const rows = Array.isArray(detail?.candidates) ? detail.candidates : [];

    return new Set(rows.map((row) => row?.instanceId).filter((id) => typeof id === 'string' && id !== ''));
}

export class DiscardChoice {
    /**
     * @param {HTMLElement} board   `#board`, d'où la case Trash est atteinte par `data-*`
     * @param {object}   options
     * @param {object}   options.channel   le canal de Commands d'`api.js` — **le seul chemin HTTP**
     *                                     de cet écran, donc le seul garde du double envoi
     * @param {string}   options.actionUrl `POST /action`, lue dans le `data-*` du gabarit
     * @param {Function} options.resume    ce que l'écran fait d'un geste accepté — relire l'état
     * @param {Function} options.notice    ce qu'il fait d'un refus : la pile de toasts (§14.2)
     */
    constructor(board, { channel, actionUrl, resume, notice }) {
        this.board = board;
        this.channel = channel;
        this.actionUrl = actionUrl;
        this.resume = resume;
        this.notify = notice;
        /* Le côté du plateau que le SPECTATEUR tient, ou `null`. */
        this.side = null;
        /* Le rang de l'état qu'on a sous les yeux : il part avec la Command, et c'est lui qui rend
           un `409` possible. */
        this.seq = null;
        /* `awaiting.detail` du dernier état, ou `null` hors d'une attente `choice` du spectateur.
           C'est la SEULE source de ce module. */
        this.detail = null;
        /* La carte en vol pendant un glissé, ou `null` hors d'un glissé. */
        this.dragged = null;
    }

    /**
     * Les écoutes, posées une seule fois.
     *
     * **La saisie s'écoute depuis `document`, le dépôt depuis `#board`** — la même dissymétrie que
     * `drag.js`, et pour la même raison de mise en page : les deux mains sont des overlays
     * `position: fixed` **hors** du cadre 16/9 (`rb-bd-hand.css`).
     */
    bind() {
        document.addEventListener('dragstart', (event) => this.onDragStart(event));
        // `dragend` et non `drop` : il part MÊME quand la carte est lâchée hors de la défausse, ce
        // qui est le geste raté de UX §14 — la carte revient, rien n'est envoyé ni signalé.
        document.addEventListener('dragend', () => this.release());
        document.addEventListener('keydown', (event) => this.onKeyDown(event));

        this.board.addEventListener('dragover', (event) => this.onDragOver(event));
        this.board.addEventListener('dragleave', (event) => this.onDragLeave(event));
        this.board.addEventListener('drop', (event) => this.onDrop(event));
        this.board.addEventListener('click', (event) => this.onClick(event));
    }

    /**
     * Poser les marques d'après le dernier état — et rien d'autre.
     *
     * Appelée à **chaque** état et **après** `drag.render()` : c'est ce qui permet à ce module de
     * reprendre le nœud d'une carte de main que les deux revendiquent (`#deux-gestes-une-carte`),
     * et à `drag.js` de le retrouver au tour suivant.
     *
     * @param {?{projection?: object}} data la charge utile de `GET /state`
     */
    render(data) {
        const projection = data?.projection ?? null;
        const awaiting = projection?.awaiting ?? null;
        const viewer = typeof projection?.viewerSeat === 'number' ? projection.viewerSeat : null;

        this.seq = projection?.seq ?? null;
        this.side = viewer === null ? null : sideOf(viewer);
        // Le genre ET le siège : la question est celle du moteur, et elle est posée à quelqu'un. Le
        // `detail` est de toute façon absent pour l'autre siège (⚖️ n°1), donc ce contrôle est une
        // seconde barrière et non la première.
        this.detail = awaiting?.kind === CHOICE && awaiting.seat === viewer && viewer !== null
            ? awaiting.detail ?? null
            : null;

        this.mark();
    }

    /** Les candidates deviennent saisissables et désignables ; la défausse devient une cible. */
    mark() {
        const wanted = candidateIds(this.detail);
        const marked = new Set();
        const cards = this.side === null ? [] : document.querySelectorAll(
            `[data-hand="${this.side}"] [data-instance-id]`,
        );

        for (const card of cards) {
            if (!wanted.has(card.dataset.instanceId ?? '')) {
                continue;
            }

            this.claim(card);
            marked.add(card);
        }

        // Une marque qui ne serait jamais retirée survivrait à la raison qui l'a posée : la main est
        // réconciliée d'un état à l'autre, donc un nœud gardé traverserait la fin de la question
        // avec son affordance.
        for (const node of document.querySelectorAll('[data-discard-gesture]')) {
            if (!marked.has(node)) {
                release(node);
            }
        }

        this.markTrash(marked.size > 0);
    }

    /**
     * La case Trash du spectateur — marquée **seulement** quand une question est ouverte.
     *
     * C'est la différence avec les trois cibles de `drag.js`, qui sont posées à chaque état : celles-
     * là sont un fait de la vue (« voici les cases qui composent un identifiant »), celle-ci n'existe
     * que le temps d'une Decision Request. Une défausse ne se fait pas à volonté — la 422.2.a la
     * réserve aux Game Effects et aux coûts.
     */
    markTrash(wanted) {
        for (const node of this.board.querySelectorAll('[data-discard-drop]')) {
            delete node.dataset[DROP];
            node.classList.remove('fx-drop', 'is-over');
        }

        if (!wanted || this.side === null) {
            return;
        }

        const trash = this.board.querySelector(`[data-pile="trash"][data-side="${this.side}"]`);
        if (trash) {
            trash.dataset[DROP] = '';
            // `.fx-drop` est du thème (« emplacement valide », RFT-UX-004) et il s'allume dès que la
            // question est posée, pas au survol : sans ça, il faut promener la carte au hasard pour
            // découvrir où elle peut aller.
            trash.classList.add('fx-drop');
        }
    }

    /**
     * Marquer une candidate — et lui retirer la porte du PLAY (`#deux-gestes-une-carte`).
     *
     * `role="button"` PROMET une activation, et ce module l'honore au clavier comme au clic : la
     * même prudence que les runes, le Move et la cible, où la promesse et le gestionnaire arrivent
     * ensemble ou pas du tout.
     */
    claim(card) {
        const name = card.dataset.cardName ?? card.dataset.cardId ?? 'cette carte';
        const hint = `Défausser ${name} (422.1.a)`;

        delete card.dataset[PLAY_GESTURE];
        card.classList.add('fx-target');
        card.dataset[GESTURE] = '';
        card.draggable = true;
        card.tabIndex = 0;
        card.setAttribute('role', 'button');
        card.title = hint;
        card.setAttribute('aria-label', hint);
    }

    /* ---- Le geste ------------------------------------------------------------ */

    onDragStart(event) {
        const card = event.target.closest?.('[data-discard-gesture]') ?? null;
        if (card === null) {
            return;
        }

        this.dragged = card.dataset.instanceId ?? null;
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData(MIME, this.dragged ?? '');

        // Une frame plus tard, pour la raison que `drag.js` `#marques-differees` a payée en
        // navigateur : Chromium annule le glissé si la source cesse d'être atteignable sous le
        // pointeur pendant `dragstart`, et `is-dragging` pose `pointer-events: none`.
        const dragged = this.dragged;
        requestAnimationFrame(() => {
            if (this.dragged !== dragged || dragged === null) {
                return;
            }

            card.classList.add('is-dragging');
        });
    }

    onDragOver(event) {
        const host = this.dragged === null ? null : event.target.closest?.('[data-discard-drop]') ?? null;
        if (host === null) {
            return;
        }

        // Sans ce refus du défaut, le navigateur n'autorise aucun dépôt : c'est l'API HTML5 telle
        // qu'elle est, et pas une précaution.
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
        host.classList.add('is-over');
    }

    onDragLeave(event) {
        if (!this.board.contains(event.relatedTarget)) {
            this.hover(null);
        }
    }

    onDrop(event) {
        const host = event.target.closest?.('[data-discard-drop]') ?? null;
        const instanceId = this.dragged;

        if (host === null || instanceId === null) {
            // Lâcher ailleurs n'est pas une erreur (UX §14) : la carte revient, et `drag.js` a déjà
            // refusé le défaut du navigateur pour les cases qui lui appartiennent.
            return undefined;
        }

        // Avant tout le reste : un `drop` non refusé laisse le navigateur ouvrir l'illustration.
        event.preventDefault();
        this.release();

        return this.send(instanceId);
    }

    /** Le clic sur une candidate — le second chemin de souris, celui qui n'a pas à viser. */
    onClick(event) {
        const card = event.target.closest?.('[data-discard-gesture]') ?? null;

        return card === null ? undefined : this.send(card.dataset.instanceId ?? null);
    }

    /**
     * Entrée ou Espace sur une candidate — le chemin sans souris.
     *
     * Il n'a **pas d'armement**, à la différence du Move : la défausse est la seule destination
     * (422.1, « *into their trash* »), donc il n'y a pas de seconde question à poser une fois la
     * carte désignée. C'est la même forme que le ciblage, et pour la même raison de règle.
     *
     * Écouté depuis `document` et non depuis `#board` : une carte de main est un overlay **hors** du
     * cadre (`rb-bd-hand.css`), donc une délégation depuis le plateau laisserait muet exactement ce
     * qu'on désigne.
     */
    onKeyDown(event) {
        const activation = event.key === 'Enter' || event.key === ' ' || event.key === 'Spacebar';
        const card = activation ? event.target.closest?.('[data-discard-gesture]') ?? null : null;
        if (card === null) {
            return undefined;
        }

        // Espace fait défiler la page par défaut : sur un élément qui se dit bouton, c'est
        // l'activation qui doit gagner.
        event.preventDefault();

        return this.send(card.dataset.instanceId ?? null);
    }

    /** La case survolée, et elle seule : `null` efface la marque forte partout. */
    hover(host) {
        for (const node of this.board.querySelectorAll('[data-discard-drop].is-over')) {
            node.classList.remove('is-over');
        }

        host?.classList.add('is-over');
    }

    /** Fin du glissé, réussi ou non — aucune marque ne survit au geste qui l'a posée. */
    release() {
        this.dragged = null;
        this.hover(null);

        for (const card of document.querySelectorAll('[data-discard-gesture].is-dragging')) {
            card.classList.remove('is-dragging');
        }
    }

    /**
     * `POST /api/sessions/{id}/action` avec `{seq, actionId}`, et les quatre conduites d'`api.js`.
     *
     * Rigoureusement celui de la cible : un geste de main n'a pas de bouton à éteindre, donc le
     * garde qui compte est celui du canal, et un `Dropped` reste **muet** — un geste sans effet
     * n'est pas une erreur du joueur (UX §22).
     */
    async send(instanceId) {
        const actionId = choiceAction(this.detail, instanceId);

        if (actionId === null || this.seq === null) {
            return undefined;
        }

        const result = await this.channel.action(this.actionUrl, this.seq, actionId);

        if (result.outcome === Outcome.Accepted || result.outcome === Outcome.Stale) {
            // `409` — l'écran était en retard d'un état. Silencieux, comme partout dans ce dossier.
            return this.resume();
        }

        if (result.outcome !== Outcome.Dropped) {
            // `422` ou panne : la pile de toasts l'affiche, avec le code fermé et la règle.
            this.notify(result);
        }

        return undefined;
    }
}

/* ---- Utilitaires ------------------------------------------------------------- */

/**
 * Rendre une carte à ce qu'elle était — **sans effacer la promesse d'un autre module**.
 *
 * `drag.js` repose `data-play-gesture` à l'état suivant (son rendu passe avant), donc ce qui est
 * retiré ici est ce que CE module avait posé, et rien de plus. Retirer `draggable` sans regarder
 * ferait perdre la saisissabilité d'une carte de main qui vient de cesser d'être une candidate, et
 * le défaut ne se verrait qu'au glissé suivant — le genre de silence que ce dossier refuse.
 */
function release(node) {
    node.classList.remove('fx-target', 'is-dragging');
    delete node.dataset[GESTURE];

    if (node.dataset[PLAY_GESTURE] !== undefined) {
        return;
    }

    node.draggable = false;
    node.removeAttribute('tabindex');
    node.removeAttribute('role');
    node.removeAttribute('title');
    node.removeAttribute('aria-label');
}
