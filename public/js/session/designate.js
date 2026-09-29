/*
 * DÉSIGNER — une candidate servie est une candidate cliquable, où qu'elle soit (task-173).
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Ce module est la SEULE désignation de l'écran : il a remplacé la moitié
 * « candidates » de `target.js` (355.8) et de `discard.js` (422.1.a), qui marquaient chacun une
 * seule zone — le plateau pour l'un, la main pour l'autre.
 *
 * <a id="une-seule-designation"></a>
 * ## Une source de plus n'est pas un genre de plus
 *
 * La forme servie est la même sous les deux attentes — `awaiting.detail.candidates[]`, chacune avec
 * son `instanceId` (`src/Plugin/Riftbound/.agent/routing.md`) —, donc ce module ne demande JAMAIS
 * d'où vient une candidate. Il cherche le nœud qui la dessine :
 *
 * | Où | Le nœud | Ce qui le porte |
 * |---|---|---|
 * | le Board, la Base, un Battlefield, la Legend Zone, la Champion Zone, la Chain | `[data-instance-id]` sous `#board` | `cards.js face()`, et `board.js` pour le carton d'un Battlefield |
 * | la main du spectateur | `[data-hand] [data-instance-id]` | `hand.js` par `face()` |
 * | le Trash | une ligne du tiroir (`[data-trash] [data-instance-id]`) | `trash.js`, ouvert par ce module (`#le-tiroir-souvre`) |
 *
 * La carte du DESSUS d'une pile n'est jamais marquée : la case du Trash ouvre le tiroir au clic
 * (`trash.js`), et une candidate qui y serait marquée se disputerait ce clic avec lui.
 *
 * <a id="ce-qui-na-pas-de-case"></a>
 * ## Ce qui n'a aucune case va au panneau des réponses (⚖️ n°1 de la task-173, tranché en A)
 *
 * Le dessus d'un deck, un lot regardé ou révélé, la main d'en face : aucun nœud ne les dessine, et
 * en inventer un serait une zone que rien ne pilote. Ces candidates-là sont rendues **par le
 * panneau des réponses** (`answers.js`), en liste de faces et dans l'ordre SERVI — ce module lui
 * dit lesquelles il n'a pas trouvées ({@see Designation#unseen}), jamais où elles devraient être.
 *
 * <a id="la-question-ouverte-gagne-le-noeud"></a>
 * ## La question ouverte gagne le nœud
 *
 * Une unité amie est saisissable par `move.js` (144) et une carte de main par `drag.js` (410.1) :
 * en marquant une candidate, ce module RETIRE `data-move-gesture` et `data-play-gesture`, les
 * portes que ces deux modules se donnent, et ils les reposent à l'état suivant (leur rendu passe
 * avant, `main.js`). Rien n'est décidé pour autant — c'est `awaiting` rendu en affordance.
 *
 * <a id="lobjet-de-la-question"></a>
 * ## L'objet de la question se marque, il ne se clique pas
 *
 * Deux questions portent sur un objet qui n'est PAS une candidate : l'unité en suspens d'un
 * Replacement optionnel (`detail.replacement.instanceId`, 371.2.a — elle n'est pas morte, 370.1.c)
 * et le membre d'un « *for each … you may* » (`detail.memberInstanceId`, 702.2.b). Le panneau pose
 * la question, ce module montre de QUOI elle parle : `.fx-select`, les crochets d'angle que le
 * thème écrit « celui-ci » (section 30.4). Aucun rôle, aucun geste — ce n'est pas une réponse.
 *
 * ## Ce qu'il ne fait pas
 *
 *  - **il ne filtre aucune candidate** et n'en compte aucune : `remaining` est imprimé par
 *    `chrome.js`, jamais recompté ici ;
 *  - **il ne réordonne rien** : l'ordre des candidates non dessinées est celui du serveur ;
 *  - **il ne déduit aucun masquage** : une candidate absente du `detail` n'existe pas pour lui, et
 *    le `detail` d'une question privée n'est servi qu'au siège qui a le droit de la voir (128.4).
 */

import { Outcome } from './api.js';
import { choiceActionId } from './discard.js';
import { targetActionId } from './target.js';

/** Les deux attentes dont la réponse DÉSIGNE un objet (355.8, 422.1.a et ses énumérateurs). */
export const KINDS = new Set(['target', 'choice']);

/** La marque d'une candidate — l'unique porte du geste. */
const GESTURE = 'designation';

/** La marque de l'objet dont la question parle (`#lobjet-de-la-question`). */
const SUBJECT = 'designationSubject';

/** Les portes que d'autres modules se donnent sur le même nœud (`#la-question-ouverte-gagne-le-noeud`). */
const OTHER_GESTURES = ['moveGesture', 'playGesture', 'discardGesture', 'hiddenGesture'];

/**
 * La question que le spectateur doit trancher en désignant, ou `null`.
 *
 * Le genre ET le siège : marquer les candidates d'une question posée à l'autre siège promettrait un
 * geste que le serveur refuserait. Un `detail` sans rang ne se répond pas — rien ne se compose sans lui.
 *
 * @param   {?object} projection la projection de `GET /state`
 * @returns {?{kind: string, step: number, rule: ?string, detail: object}}
 */
export function question(projection) {
    const awaiting = projection?.awaiting ?? null;
    const viewer = typeof projection?.viewerSeat === 'number' ? projection.viewerSeat : null;
    const detail = awaiting?.detail ?? null;
    const step = detail?.stepIndex;

    if (viewer === null || awaiting?.seat !== viewer || !KINDS.has(awaiting?.kind) || detail === null) {
        return null;
    }

    if (!Number.isInteger(step) || step < 0) {
        return null;
    }

    return { kind: awaiting.kind, step, rule: typeof awaiting.rule === 'string' ? awaiting.rule : null, detail };
}

/**
 * Les candidates qui se DÉSIGNENT, dans l'ordre servi.
 *
 * Une candidate qui porte des bornes `min`/`max` n'en est pas une : c'est une part de répartition
 * (355.14.e), que le panneau des réponses dit en montants (`answers.js` `splitButtons()`).
 *
 * @param   {?object} detail `awaiting.detail`
 * @returns {Array<{instanceId: string, cardId?: ?string, name?: ?string}>}
 */
export function designatable(detail) {
    const rows = Array.isArray(detail?.candidates) ? detail.candidates : [];

    return rows.filter((row) => typeof row?.instanceId === 'string' && row.instanceId !== ''
        && !(Number.isInteger(row.min) && Number.isInteger(row.max)));
}

/**
 * L'identifiant que désigner cette instance envoie — la grammaire du moteur, mot pour mot :
 * `target:{rang}:{instance}` (`RiftboundTargetActions::actionId()`) ou `choice:{rang}:{instance}`
 * (`RiftboundChoiceActions::actionId()`). Composer n'est pas décider : `POST /action` vérifie.
 *
 * @returns {?string}
 */
export function designationAction(kind, step, instanceId) {
    if (typeof instanceId !== 'string' || instanceId === '' || !Number.isInteger(step) || step < 0) {
        return null;
    }

    if (kind === 'target') {
        return targetActionId(step, instanceId);
    }

    return kind === 'choice' ? choiceActionId(step, instanceId) : null;
}

/**
 * Le siège dont le Trash SERVI contient cette instance, ou `null` — une lecture d'appartenance
 * dans `seats[].trash`, jamais une déduction de la zone par le `kind` ou la `location`.
 *
 * @returns {?number}
 */
export function trashSeatOf(projection, instanceId) {
    for (const seat of Array.isArray(projection?.seats) ? projection.seats : []) {
        const cards = Array.isArray(seat?.trash) ? seat.trash : [];

        if (cards.some((card) => card?.instanceId === instanceId)) {
            return typeof seat.index === 'number' ? seat.index : null;
        }
    }

    return null;
}

/**
 * Les objets dont la question parle sans les offrir (`#lobjet-de-la-question`).
 *
 * @returns {Array<string>}
 */
export function subjectsOf(projection) {
    const awaiting = projection?.awaiting ?? null;
    const detail = awaiting?.detail ?? null;
    const ids = [detail?.replacement?.instanceId, detail?.memberInstanceId];

    return ids.filter((id) => typeof id === 'string' && id !== '');
}

/**
 * La phrase d'une candidate : « Viser » sous la 355.8, « Désigner » ailleurs — et la règle SERVIE,
 * jamais une règle que l'écran choisirait pour une question qu'il ne connaît pas.
 */
export function hintOf(kind, name, rule) {
    const verb = kind === 'target' ? 'Viser' : 'Désigner';

    return rule ? `${verb} ${name} (${rule})` : `${verb} ${name}`;
}

export class Designation {
    /**
     * @param {HTMLElement} board   `#board`
     * @param {object}   options
     * @param {object}   options.channel   le canal de Commands d'`api.js` — le seul garde du double envoi
     * @param {string}   options.actionUrl `POST /action`
     * @param {Function} options.resume    ce que l'écran fait d'un geste accepté — relire l'état
     * @param {Function} options.notice    ce qu'il fait d'un refus : la pile de toasts (§14.2)
     * @param {?object}  options.trash     le tiroir du Trash (`trash.js`), qu'une question ouvre
     */
    constructor(board, { channel, actionUrl, resume, notice, trash = null }) {
        this.board = board;
        this.channel = channel;
        this.actionUrl = actionUrl;
        this.resume = resume;
        this.notify = notice;
        this.trash = trash;
        this.seq = null;
        /* La question du dernier état, ou `null` — la SEULE source de ce module. */
        this.asked = null;
        /* Les candidates qu'aucun nœud ne dessine, dans l'ordre servi (`#ce-qui-na-pas-de-case`). */
        this.missing = [];
        /* La question pour laquelle le tiroir a été ouvert — il ne se rouvre pas à chaque état. */
        this.opened = null;
    }

    /** Les deux écoutes, sur `document` : la main et le tiroir sont hors de `#board`. */
    bind() {
        document.addEventListener('click', (event) => this.onClick(event));
        document.addEventListener('keydown', (event) => this.onKeyDown(event));
    }

    /**
     * Poser les marques d'après le dernier état. Appelée APRÈS le plateau, la main, la Chain et le
     * tiroir du Trash — ce sont eux qui dessinent les nœuds qu'elle marque —, et après `move.js` et
     * `drag.js`, dont elle retire les portes (`#la-question-ouverte-gagne-le-noeud`).
     *
     * @param {?{projection?: object}} data la charge utile de `GET /state`
     */
    render(data) {
        const projection = data?.projection ?? null;

        this.seq = projection?.seq ?? null;
        this.asked = question(projection);

        const candidates = this.asked === null ? [] : designatable(this.asked.detail);

        this.openTrash(projection, candidates);
        this.mark(candidates);
        this.markSubjects(subjectsOf(projection));
    }

    /** Les candidates qu'aucun nœud ne dessine — ce que le panneau des réponses rend en faces. */
    unseen() {
        return this.asked === null ? null : { kind: this.asked.kind, step: this.asked.step, cards: this.missing };
    }

    /**
     * <a id="le-tiroir-souvre"></a>
     * **Le tiroir s'ouvre quand la question le demande, et une fois par question** : une candidate
     * du Trash n'a de nœud que dans le tiroir. Le premier Trash qui en porte une s'ouvre ; si le
     * joueur le referme, il ne se rouvre pas au prochain état de la même question (la case du Trash
     * le rouvre au clic) — et il se referme quand la question qui l'a ouvert est tranchée.
     */
    openTrash(projection, candidates) {
        if (this.trash === null) {
            return;
        }

        const seats = candidates.map((row) => trashSeatOf(projection, row.instanceId)).filter((seat) => seat !== null);
        const key = seats.length === 0 || this.asked === null ? null : `${this.asked.kind}:${this.asked.step}:${seats[0]}`;

        if (key === null) {
            if (this.opened !== null) {
                this.trash.close();
            }
            this.opened = null;

            return;
        }

        if (key !== this.opened) {
            this.opened = key;
            this.trash.open(seats[0]);
        }
    }

    /** Les nœuds où une candidate peut être dessinée — `#une-seule-designation`. */
    nodes() {
        const roots = [this.board, ...document.querySelectorAll('[data-hand]'), document.querySelector('[data-trash]')];

        return roots
            .filter((root) => root !== null)
            .flatMap((root) => [...root.querySelectorAll('[data-instance-id]')])
            .filter((node) => node.closest('[data-pile]') === null);
    }

    mark(candidates) {
        const wanted = new Map(candidates.map((row) => [row.instanceId, row]));
        const drawn = new Set();
        const marked = new Set();

        for (const node of this.nodes()) {
            const row = wanted.get(node.dataset.instanceId ?? '');
            if (row === undefined) {
                continue;
            }

            this.claim(node, row);
            marked.add(node);
            drawn.add(row.instanceId);
        }

        this.missing = candidates.filter((row) => !drawn.has(row.instanceId));

        // Une marque qui ne serait jamais retirée survivrait à sa question : les cartes sont
        // réconciliées d'un état à l'autre (`board.js` `#flux-reconcilie`).
        for (const node of document.querySelectorAll('[data-designation]')) {
            if (!marked.has(node)) {
                release(node);
            }
        }
    }

    markSubjects(ids) {
        const wanted = new Set(ids);

        for (const node of document.querySelectorAll('[data-designation-subject]')) {
            if (!wanted.has(node.dataset.instanceId ?? '')) {
                node.classList.remove('fx-select');
                delete node.dataset[SUBJECT];
            }
        }

        if (wanted.size === 0) {
            return;
        }

        for (const node of this.board.querySelectorAll('[data-instance-id]')) {
            if (wanted.has(node.dataset.instanceId ?? '') && node.closest('[data-pile]') === null) {
                node.classList.add('fx-select');
                node.dataset[SUBJECT] = '';
            }
        }
    }

    /**
     * Marquer une candidate. `role="button"` PROMET une activation, et ce module l'honore au clic
     * comme au clavier : la promesse et le gestionnaire arrivent ensemble.
     */
    claim(node, row) {
        const name = node.dataset.cardName ?? row.name ?? node.dataset.cardId ?? 'cette carte';
        const hint = hintOf(this.asked.kind, name, this.asked.rule);

        delete node.dataset.moveGesture;
        delete node.dataset.playGesture;
        // Une carte cachée qu'une question désigne (`Pack of Wonders`) cesse d'être jouable au
        // clic le temps de la question : le clic RÉPOND (`hidden.js` `#jouer-depuis-la-case`).
        delete node.dataset.hiddenGesture;
        node.classList.add('fx-target');
        node.dataset[GESTURE] = '';
        node.tabIndex = 0;
        node.setAttribute('role', 'button');
        node.title = hint;
        node.setAttribute('aria-label', hint);
    }

    onClick(event) {
        const node = event.target?.closest?.('[data-designation]') ?? null;

        return node === null ? undefined : this.send(node.dataset.instanceId ?? null);
    }

    /** Entrée ou Espace — le chemin sans souris, sans armement : une candidate est un objet unique. */
    onKeyDown(event) {
        const activation = event.key === 'Enter' || event.key === ' ' || event.key === 'Spacebar';
        const node = activation ? event.target?.closest?.('[data-designation]') ?? null : null;
        if (node === null) {
            return undefined;
        }

        event.preventDefault();

        return this.send(node.dataset.instanceId ?? null);
    }

    /** `POST /action` avec `{seq, actionId}`, et les quatre conduites d'`api.js`. */
    async send(instanceId) {
        const actionId = this.asked === null ? null : designationAction(this.asked.kind, this.asked.step, instanceId);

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

/**
 * Rendre un nœud à ce qu'il était — **sans effacer la promesse d'un autre module** : `role`,
 * `tabindex`, `title` et `aria-label` ne tombent que si aucune autre porte ne les revendique.
 */
function release(node) {
    node.classList.remove('fx-target');
    delete node.dataset[GESTURE];

    if (OTHER_GESTURES.some((gesture) => node.dataset[gesture] !== undefined)) {
        return;
    }

    node.removeAttribute('tabindex');
    node.removeAttribute('role');
    node.removeAttribute('title');
    node.removeAttribute('aria-label');
}
