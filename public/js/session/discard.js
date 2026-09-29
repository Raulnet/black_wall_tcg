/*
 * DÉFAUSSER UNE CARTE (422.1.a) — le geste de la tranche 7b de la task-19, et le TROISIÈME glissé.
 *
 * **Depuis la task-173, ce module ne porte plus que le GLISSÉ** : marquer une candidate, la
 * désigner au clic ou à `Entrée` est le travail de `designate.js`, qui le fait pour toute candidate
 * servie, où qu'elle soit (`#une-seule-designation`). Ce qui reste ici est l'alternative qu'une
 * défausse a toujours eue — prendre la carte marquée de la main et la poser sur sa défausse — et
 * la grammaire `choice:` que le menu contextuel et la désignation composent.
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
 * | `candidates` | parmi quelles cartes on choisit | `designate.js` les marque ; celles de la main se glissent ici |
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
 * marquant une candidate, `designate.js` RETIRE `data-play-gesture`, la porte que `drag.js` s'est
 * donnée, et `drag.js` la repose à l'état suivant (son rendu passe avant, `main.js`) ; ce module ne
 * rend saisissable que ce que la désignation a marqué dans la main. Rien n'est décidé pour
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

/** La porte que `drag.js` se donne — `#deux-gestes-une-carte`. */
const PLAY_GESTURE = 'playGesture';

/** Le type MIME du transfert — voir `drag.js` : rien n'y transite, il est là parce que Firefox l'exige. */
const MIME = 'application/x-riftbound-discard';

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
     * @param {object}   options.channel   le canal de Commands d'`api.js` — le seul garde du double envoi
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
        this.seq = null;
        /* `awaiting.detail` du dernier état, ou `null` hors d'une attente `choice` du spectateur. */
        this.detail = null;
        /* La carte en vol pendant un glissé, ou `null` hors d'un glissé. */
        this.dragged = null;
    }

    /**
     * Les écoutes, posées une seule fois. **La saisie s'écoute depuis `document`, le dépôt depuis
     * `#board`** : les deux mains sont des overlays `position: fixed` hors du cadre 16/9.
     */
    bind() {
        document.addEventListener('dragstart', (event) => this.onDragStart(event));
        // `dragend` et non `drop` : il part MÊME quand la carte est lâchée hors de la défausse, ce
        // qui est le geste raté de UX §14 — la carte revient, rien n'est envoyé ni signalé.
        document.addEventListener('dragend', () => this.release());

        this.board.addEventListener('dragover', (event) => this.onDragOver(event));
        this.board.addEventListener('dragleave', (event) => this.onDragLeave(event));
        this.board.addEventListener('drop', (event) => this.onDrop(event));
    }

    /**
     * Poser les marques du glissé d'après le dernier état. Appelée APRÈS `designate.js` : ce module
     * ne rend saisissable que ce que la désignation vient de marquer dans la main.
     *
     * @param {?{projection?: object}} data la charge utile de `GET /state`
     */
    render(data) {
        const projection = data?.projection ?? null;
        const awaiting = projection?.awaiting ?? null;
        const viewer = typeof projection?.viewerSeat === 'number' ? projection.viewerSeat : null;

        this.seq = projection?.seq ?? null;
        this.side = viewer === null ? null : sideOf(viewer);
        this.detail = awaiting?.kind === CHOICE && awaiting.seat === viewer && viewer !== null
            ? awaiting.detail ?? null
            : null;

        this.mark();
    }

    /** Les candidates de la main que la désignation a marquées deviennent saisissables. */
    mark() {
        const wanted = candidateIds(this.detail);
        const marked = new Set();
        const cards = this.side === null ? [] : document.querySelectorAll(
            `[data-hand="${this.side}"] [data-designation]`,
        );

        for (const card of cards) {
            if (!wanted.has(card.dataset.instanceId ?? '')) {
                continue;
            }

            card.dataset[GESTURE] = '';
            card.draggable = true;
            marked.add(card);
        }

        for (const node of document.querySelectorAll('[data-discard-gesture]')) {
            if (!marked.has(node)) {
                release(node);
            }
        }

        this.markTrash(marked.size > 0);
    }

    /**
     * La défausse du spectateur devient une cible de dépôt (`.fx-drop`, RFT-UX-004) — tant qu'une
     * carte de SA main peut y être glissée, et seulement alors.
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
            trash.classList.add('fx-drop');
        }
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

        // `is-dragging` au cadre SUIVANT : posé pendant `dragstart`, il serait photographié dans
        // l'image fantôme que le navigateur prend de la carte.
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
            return undefined;
        }

        event.preventDefault();
        this.release();

        return this.send(instanceId);
    }

    hover(host) {
        for (const node of this.board.querySelectorAll('[data-discard-drop].is-over')) {
            node.classList.remove('is-over');
        }

        host?.classList.add('is-over');
    }

    release() {
        this.dragged = null;
        this.hover(null);

        for (const card of document.querySelectorAll('[data-discard-gesture].is-dragging')) {
            card.classList.remove('is-dragging');
        }
    }

    /** `POST /action` avec `{seq, actionId}` — le même identifiant que la désignation au clic. */
    async send(instanceId) {
        const actionId = choiceAction(this.detail, instanceId);

        if (actionId === null || this.seq === null) {
            return undefined;
        }

        const result = await this.channel.action(this.actionUrl, this.seq, actionId);

        if (result.outcome === Outcome.Accepted || result.outcome === Outcome.Stale) {
            return this.resume();
        }

        if (result.outcome !== Outcome.Dropped) {
            this.notify(result);
        }

        return undefined;
    }
}

/* ---- Utilitaires ------------------------------------------------------------- */

/** Rendre une carte non saisissable — sauf si `drag.js` la revendique (`#deux-gestes-une-carte`). */
function release(node) {
    node.classList.remove('is-dragging');
    delete node.dataset[GESTURE];

    if (node.dataset[PLAY_GESTURE] === undefined) {
        node.draggable = false;
    }
}
