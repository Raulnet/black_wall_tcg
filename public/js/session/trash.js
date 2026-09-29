/*
 * LE TIROIR DU TRASH — 108.2.d, et UX §67 (tranche 8 de la task-19).
 *
 * ```
 * 108.2.d. Cards in a player's Trash are Public Information.
 * ```
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Celui-ci n'envoie rien du tout — il ouvre un tiroir sur ce que la projection sert
 * déjà (`seats[i].trash`, décrit par le serveur depuis la task-11), et referme.
 *
 * <a id="un-seul-tiroir"></a>
 * ## Un seul tiroir pour deux sièges, et c'est la CASE qui dit lequel
 *
 * Deux tiroirs auraient donné deux composants pour une question qui n'a qu'une réponse à la fois —
 * le gabarit n'en sert donc qu'un (`#trash`), et le clic pose son contenu avant de l'ouvrir. Le
 * titre nomme le siège, parce qu'un tiroir qui dirait « Trash » sans dire *lequel* ferait lire la
 * défausse d'en face comme la sienne.
 *
 * **Aucun masquage à écrire** : les deux Trash sont publics, et la projection les sert tous les deux
 * en entier (`RiftboundSessionProjectionPublicZonesTest`). C'est le contraire de la main, dont
 * l'autre moitié n'est jamais décrite — la différence est une règle (108.7 contre 108.2.d), pas une
 * prudence de ce module.
 *
 * <a id="deux-gestes-une-case"></a>
 * ## Deux gestes vivent sur la case Trash, et la question ouverte gagne le nœud
 *
 * Depuis la tranche 7b, la case du spectateur est aussi la **destination** du glissé de défausse
 * (422.1.a, `discard.js`). Les deux ne se disputent pas : c'est la discipline que la 7a a posée pour
 * le Move et que la 7b a appliquée à la main — **la question ouverte gagne le nœud**. Tant que
 * `discard.js` a marqué la case (`[data-discard-drop]`), ce module **ne l'ouvre pas** : un joueur à
 * qui le moteur demande de désigner une carte n'a pas à voir un tiroir s'ouvrir sous son geste.
 *
 * La garde est ici et pas dans `discard.js`, et c'est délibéré : c'est **ce module** qui cède, donc
 * c'est lui qui doit porter la raison. `discard.js` ne sait rien de ce tiroir et n'a rien à en
 * savoir.
 *
 * <a id="ce-quil-ne-fait-pas"></a>
 * ## Ce qu'il ne fait pas
 *
 *  - **il ne lit pas `state`.** `projection.seats[i].trash` porte les cartes décrites — nom et
 *    identifiant de corpus —, et c'est le serveur qui a lu le corpus. Un nom de carte n'est pas
 *    quelque chose que le navigateur assemble ;
 *  - **il ne trie rien.** L'ordre servi est celui de la zone, la dernière carte est celle du
 *    dessus (359.3.d y empile les sorts résolus), et le tiroir la met en **tête** — la même
 *    inversion que la case du plateau, qui affiche cette carte-là (`board.js topOf()`) ;
 *  - **il n'ouvre rien d'autre.** Les deux pioches sont Secret Information (108.4.d, 108.5.d) et le
 *    gabarit ne leur donne ni `role` ni `tabindex` : la porte est dans le HTML, pas dans un `if`.
 *
 * <a id="on-y-designe"></a>
 * ## On y DÉSIGNE depuis la task-173 — et ce module n'envoie toujours rien
 *
 * Une ligne porte l'instance qu'elle décrit (`data-instance-id`, `data-card-id`, `data-card-name`),
 * comme toute face de `cards.js` : c'est ce qui permet à `designate.js` de marquer une candidate du
 * Trash là où elle est dessinée, et à la touche `I` de l'aperçu de la lire. Le tiroir OUVERT se
 * redessine à chaque état — une carte recyclée par la désignation précédente en sort sous les yeux
 * du joueur — et `designate.js` l'ouvre quand la question le demande (`#le-tiroir-souvre`). Le
 * geste reste celui de la désignation : ce module ne compose ni n'envoie aucun identifiant.
 */

import { seatName } from './translate.js';

/** Les touches qui activent un `role="button"` — la promesse que le gabarit a posée. */
const KEYS = new Set(['Enter', ' ']);

/**
 * Le siège que porte un côté du plateau — l'inverse exact de `translate.js sideOf()`.
 *
 * Exportée et pure : c'est la seule correspondance de ce module, et l'écrire deux fois dans deux
 * sens sans la vérifier est exactement ce qui produit un tiroir qui montre l'autre défausse.
 *
 * @param   {?string} side `p1` ou `p2`
 * @returns {?number} l'index du siège, ou `null` pour tout le reste
 */
export function seatOfSide(side) {
    if (side === 'p1') {
        return 0;
    }

    return side === 'p2' ? 1 : null;
}

export class TrashDrawer {
    /**
     * @param {HTMLElement}  board   `#board`, d'où les cases sont atteintes par `data-*`
     * @param {?HTMLElement} host    `#trash`, l'offcanvas du gabarit — `null` si la page ne le sert
     *                               pas, auquel cas la case ne fait rien plutôt que de lever
     */
    constructor(board, host) {
        this.board = board;
        this.host = host ?? null;
        this.body = this.host?.querySelector('[data-trash]') ?? null;
        this.title = this.host?.querySelector('[data-trash-title]') ?? null;
        /* Les sièges du dernier état, et le siège que le tiroir montre (`#on-y-designe`). */
        this.seats = [];
        this.shown = null;
    }

    /** Les deux écoutes, déléguées depuis `#board` : les cases sont reconstruites à chaque état. */
    bind() {
        this.board.addEventListener('click', (event) => this.onActivate(event));
        this.board.addEventListener('keydown', (event) => {
            if (KEYS.has(event.key)) {
                this.onActivate(event);
            }
        });
    }

    /**
     * Ce que la boucle d'état lui donne : les sièges décrits, et rien d'autre.
     *
     * Un tiroir **ouvert** n'est pas repeint, et c'est voulu : son contenu a été posé au clic, et le
     * réécrire sous les yeux de quelqu'un qui le lit ferait bouger une liste que rien ne lui a
     * demandé de suivre. La défausse ne bouge de toute façon qu'au pas suivant.
     *
     * @param {?{projection?: {seats?: Array<object>}}} data
     */
    render(data) {
        this.seats = data?.projection?.seats ?? [];

        // Le tiroir ouvert suit l'état : sa liste est celle du Trash SERVI, pas celle de l'ouverture.
        if (this.shown !== null && this.host?.classList.contains('show')) {
            this.fill(this.shown);
        }
    }

    /** Le clic (ou Entrée/Espace) sur une case de défausse — et le refus de la 7b. */
    onActivate(event) {
        const slot = event.target?.closest?.('[data-pile="trash"][data-side]') ?? null;
        if (slot === null || this.host === null) {
            return;
        }

        // Voir « [deux gestes, une case](#deux-gestes-une-case) » — la question ouverte gagne.
        if (slot.hasAttribute('data-discard-drop')) {
            return;
        }

        event.preventDefault();
        this.open(seatOfSide(slot.dataset.side ?? null));
    }

    /** Poser le contenu, PUIS ouvrir : un tiroir qui s'ouvre vide se lit comme un tiroir vide. */
    open(seatIndex) {
        if (seatIndex === null || this.body === null) {
            return;
        }

        this.fill(seatIndex);

        globalThis.bootstrap?.Offcanvas?.getOrCreateInstance(this.host)?.show();
    }

    /** Refermer le tiroir — la question qui l'avait ouvert est tranchée (`designate.js`). */
    close() {
        if (this.host !== null) {
            globalThis.bootstrap?.Offcanvas?.getOrCreateInstance(this.host)?.hide();
        }
    }

    /** Poser le Trash servi d'un siège dans le tiroir, sans l'ouvrir. */
    fill(seatIndex) {
        const seat = this.seats.find((row) => row?.index === seatIndex) ?? null;
        const cards = Array.isArray(seat?.trash) ? seat.trash : [];

        this.shown = seatIndex;

        if (this.title !== null) {
            this.title.textContent = `Trash — ${seatName(this.seats, seatIndex)}`;
        }

        this.body?.replaceChildren(cards.length === 0 ? empty() : list(cards));
    }
}

/**
 * La liste, **du dessus vers le fond**.
 *
 * Un `<ol>` sans marqueur : l'ordre du Trash est une information (359.3.d y empile les sorts
 * résolus) et le balisage doit le dire, mais un numéro affiché se lirait comme un rang de jeu qu'il
 * n'est pas — c'est le commentaire que `rb-bd-play.css` porte déjà sur `.rb-trash__list`.
 */
function list(cards) {
    const node = document.createElement('ol');
    node.className = 'rb-trash__list';

    node.append(...[...cards].reverse().map((card) => {
        const item = document.createElement('li');
        item.className = 'rb-trash__item';
        // L'instance décrite, comme sur toute face (`cards.js`) — `#on-y-designe`.
        if (typeof card?.instanceId === 'string') {
            item.dataset.instanceId = card.instanceId;
        }
        if (typeof card?.cardId === 'string') {
            item.dataset.cardId = card.cardId;
        }
        if (typeof card?.name === 'string') {
            item.dataset.cardName = card.name;
        }
        item.append(
            text('rb-trash__name', card?.name ?? card?.cardId ?? '—'),
            text('rb-trash__id', card?.cardId ?? ''),
        );

        return item;
    }));

    return node;
}

/** Une zone vide reste une zone : elle le dit, elle ne disparaît pas. */
function empty() {
    const node = document.createElement('p');
    node.className = 'rb-label text-body-secondary mb-0';
    node.textContent = 'Cette défausse est vide.';

    return node;
}

function text(className, content) {
    const node = document.createElement('span');
    node.className = className;
    node.textContent = content;

    return node;
}
