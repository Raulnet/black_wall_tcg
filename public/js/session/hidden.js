/*
 * LA FACEDOWN ZONE — une carte cachée à un Battlefield (107.3, 421, 811), et le geste qui la joue.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Ce module dessine ce que `battlefields[].facedown` sert et compose deux
 * identifiants — `hide:` et le `play:` d'une carte cachée — depuis ce que `gestures` porte. Il ne
 * calcule ni le tour d'arrivée (811.1.b), ni la fermeture d'une case par `Noxus Saboteur`, ni un
 * prix : un geste que le serveur n'offre pas est ABSENT, jamais grisé ici.
 *
 * <a id="le-dos-officiel"></a>
 * ## Une case occupée montre le DOS OFFICIEL, une `<img>` par carte
 *
 * La règle d'affichage est tranchée par Raulnet (`src/Plugin/Riftbound/.agent/plateau.md#la-case-hidden`) :
 * `public/images/game/riftbound/back-blue.png`, par une `<img>`. **Jamais l'art à l'adversaire** —
 * la 107.3.f fait de la zone un espace PUBLIC dont la carte est PRIVÉE —, **jamais le dos CSS des
 * pioches** (`.rb-bd__face--down`, un `background`), **jamais `face()`**, qui décide du dos par
 * l'absence de `cardId` (`cards.js` `#cardid-decide`) et rendrait le dos de deck principal.
 *
 * **Autant de dos que `count`**, et c'est le compte SERVI qui décide, pas la liste : sous
 * `Bandle Tree` (107.3.b.1) la zone porte deux cartes, donc deux dos. L'adversaire lit le même
 * compte et voit les mêmes dos, sans rien de plus — la clef `cards` lui est ABSENTE, donc aucun
 * nœud ne porte d'instance, d'identifiant de corpus ni de texte alternatif qui la nommerait.
 *
 * <a id="le-controleur-relit-sa-carte"></a>
 * ## Le contrôleur relit ce qu'il a caché — pour lui seul (⚖️ n°1 de la task-174, A)
 *
 * Le dos reste le dos, et l'art se montre **au survol ou au focus** (une seconde `<img>` que la case
 * découvre), et par `I` (`preview.js`, UX §14) : la face porte `data-card-id` pour cette seule
 * raison. Rien de cela n'est posé chez l'adversaire, puisque rien ne le lui est servi.
 *
 * <a id="jouer-depuis-la-case"></a>
 * ## Jouer depuis la case — une destination qui n'est PAS un choix (811.1.d.1)
 *
 * La face devient un bouton **seulement** quand ses `gestures` portent un `play` offert
 * (`unavailable: null`), c'est-à-dire à partir du tour qui suit la cache (811.1.b), en Main Phase
 * et dans les deux fenêtres (811.6), et jamais quand un Saboteur ennemi ferme la case (⚖️ n°2 de la
 * task-174, A : aucune marque — le geste est absent). L'identifiant recopie la `destination` servie
 * : le joueur ne la choisit pas, donc l'écran n'en propose aucune. Le coût de base est ignoré
 * (811.1.b, 356.1.b) : l'écran le DIT dans la bulle, par la règle, et n'imprime aucun montant que le
 * serveur ne sert pas — ce qui resterait dû se lit dans le paiement, comme pour toute carte.
 *
 * `data-playable` est posé sur la face pour la même raison et par le même fait : c'est ce qui la
 * garde lisible quand un Showdown ou un état Closed atténue le plateau (`theme-neon-rift.css`,
 * `:not([data-playable])`). La marque suit l'offre, jamais une déduction de l'écran.
 */

import { Outcome } from './api.js';
import { image } from './cards.js';

/** Le dos officiel — la règle d'affichage de Raulnet (`#le-dos-officiel`). */
export const BACK = '/images/game/riftbound/back-blue.png';

/** Le texte alternatif d'un dos : il ne nomme RIEN de la carte, pour aucun des deux sièges. */
export const BACK_ALT = 'Carte face cachée';

/** Le préfixe du moteur (`RiftboundTurnActions::HIDE`). */
const HIDE = 'hide';

/** La marque de ce module sur une face jouable — lue par `designate.js`, qui la retire au besoin. */
const GESTURE = 'hiddenGesture';

/** La bulle d'une face jouable : le POURQUOI du prix, par la règle et sans montant inventé. */
export const PLAY_HINT = 'Jouer la carte cachée, sans son coût de base (811.1.b)';

/**
 * `hide:{instance}:{destination}` — la grammaire du moteur, mot pour mot
 * (`RiftboundTurnActions::hideActionId()`). La destination est toujours un `battlefield:{n}`
 * (107.3.a) ; elle vient de `gestures`, jamais d'une case que l'écran supposerait libre.
 *
 * @param {string} instanceId
 * @param {string} destination
 * @returns {?string}
 */
export function hideActionId(instanceId, destination) {
    if (typeof instanceId !== 'string' || instanceId === '' || !/^battlefield:\d+$/.test(destination ?? '')) {
        return null;
    }

    return `${HIDE}:${instanceId}:${destination}`;
}

/**
 * Ce que la case dessine : une entrée par carte COMPTÉE, décrite si et seulement si le serveur la
 * décrit (`#le-dos-officiel`). `null` est un dos anonyme — celui de l'adversaire.
 *
 * @param   {?{count?: number, cards?: Array<object>}} facedown `battlefields[i].facedown`
 * @returns {Array<?{instanceId: string, cardId: string}>}
 */
export function facedownFaces(facedown) {
    const count = Number.isInteger(facedown?.count) && facedown.count > 0 ? facedown.count : 0;
    const cards = Array.isArray(facedown?.cards) ? facedown.cards : [];

    return Array.from({ length: count }, (_, rank) => {
        const card = cards[rank] ?? null;

        return typeof card?.instanceId === 'string' && typeof card?.cardId === 'string'
            ? { instanceId: card.instanceId, cardId: card.cardId }
            : null;
    });
}

/**
 * Le `play` OFFERT d'une carte cachée, dans sa forme nue, ou `null`.
 *
 * Nue : une seconde forme qui déclarerait un coût additionnel est une entrée du menu contextuel
 * (`context-menu.js` `#les-couts-declares`), jamais ce qu'un clic sur la case envoie.
 *
 * @param   {?Array<object>} gestures
 * @returns {?{destination: string, rule: ?string}}
 */
export function offeredPlay(gestures) {
    for (const gesture of Array.isArray(gestures) ? gestures : []) {
        if (gesture?.kind !== 'play' || gesture.unavailable !== null || typeof gesture.destination !== 'string') {
            continue;
        }
        if (Object.values(gesture).includes(true)) {
            continue;
        }

        return { destination: gesture.destination, rule: typeof gesture.rule === 'string' ? gesture.rule : null };
    }

    return null;
}

/**
 * Les destinations d'un `hide` offert pour une carte de main — ce que le glissé vers une case
 * Hidden peut composer, et rien d'autre (UX §22 : un dépôt que les destinations communiquées
 * permettent de refuser ne crée aucune Command).
 *
 * @param   {?Array<object>} gestures
 * @returns {Set<string>}
 */
export function hideDestinations(gestures) {
    const destinations = new Set();
    for (const gesture of Array.isArray(gestures) ? gestures : []) {
        if (gesture?.kind === HIDE && gesture.unavailable === null && typeof gesture.destination === 'string') {
            destinations.add(gesture.destination);
        }
    }

    return destinations;
}

/**
 * Une face de la Facedown Zone — le dos officiel, et pour le seul contrôleur l'instance, la carte
 * et l'art que le survol découvre (`#le-controleur-relit-sa-carte`).
 *
 * @param {?{instanceId: string, cardId: string}} card
 * @returns {HTMLElement}
 */
export function hiddenFace(card) {
    const node = document.createElement('div');
    node.className = 'rb-bd__face rb-bd__face--img rb-bd__face--hidden';

    const back = document.createElement('img');
    back.className = 'rb-bd__img';
    back.src = BACK;
    back.alt = BACK_ALT;
    back.loading = 'lazy';
    // Une `<img>` est nativement glissable (`cards.js` `#draggable-false`).
    back.draggable = false;
    node.append(back);

    if (card === null) {
        return node;
    }

    node.dataset.instanceId = card.instanceId;
    node.dataset.cardId = card.cardId;
    // Focalisable SANS `role` tant qu'aucun geste n'est offert : le focus désigne la carte pour `I`
    // et découvre l'art, comme une carte de main (`drag.js` `#le-clavier`).
    node.tabIndex = 0;
    const peek = image(card.cardId);
    peek.classList.add('rb-bd__hz-peek');
    node.append(peek);

    return node;
}

/**
 * Le geste : jouer une carte cachée depuis sa case (`#jouer-depuis-la-case`).
 */
export class HiddenPlay {
    /**
     * @param {HTMLElement} board `#board`
     * @param {{channel: object, actionUrl: string, resume: Function, notice: Function}} deps
     */
    constructor(board, { channel, actionUrl, resume, notice }) {
        this.board = board;
        this.channel = channel;
        this.actionUrl = actionUrl;
        this.resume = resume;
        this.notify = notice;
        this.seq = null;
        /** @type {Map<string, {destination: string, rule: ?string}>} instance → `play` offert */
        this.plays = new Map();
    }

    bind() {
        this.board.addEventListener('click', (event) => this.onClick(event));
        this.board.addEventListener('keydown', (event) => this.onKeyDown(event));
    }

    /**
     * Poser la porte d'après le dernier état. APRÈS `board.js`, qui vient de reconstruire les cases,
     * et AVANT `designate.js`, qui la retire quand une question prend le nœud.
     *
     * @param {?{projection?: object}} data
     */
    render(data) {
        const projection = data?.projection ?? null;
        this.seq = projection?.seq ?? null;
        this.plays = new Map();
        for (const field of Array.isArray(projection?.battlefields) ? projection.battlefields : []) {
            for (const card of Array.isArray(field?.facedown?.cards) ? field.facedown.cards : []) {
                const play = typeof card?.instanceId === 'string' ? offeredPlay(card.gestures) : null;
                if (play !== null) {
                    this.plays.set(card.instanceId, play);
                }
            }
        }

        for (const node of this.board.querySelectorAll('.rb-bd__hz [data-instance-id]')) {
            if (this.plays.has(node.dataset.instanceId ?? '')) {
                claim(node);
            } else {
                release(node);
            }
        }
    }

    onClick(event) {
        const node = event.target?.closest?.('[data-hidden-gesture]') ?? null;

        return node === null ? undefined : this.send(node.dataset.instanceId ?? null);
    }

    /** Entrée ou Espace sur la face focalisée — le chemin sans souris. */
    onKeyDown(event) {
        const activation = event.key === 'Enter' || event.key === ' ' || event.key === 'Spacebar';
        const node = activation ? event.target?.closest?.('[data-hidden-gesture]') ?? null : null;
        if (node === null) {
            return undefined;
        }
        event.preventDefault();

        return this.send(node.dataset.instanceId ?? null);
    }

    /** `POST /action` — `play:{instance}:{destination servie}`. */
    async send(instanceId) {
        const play = this.plays.get(instanceId ?? '') ?? null;
        if (play === null || this.seq === null) {
            return undefined;
        }
        const result = await this.channel.action(this.actionUrl, this.seq, `play:${instanceId}:${play.destination}`);
        if (result.outcome === Outcome.Accepted || result.outcome === Outcome.Stale) {
            return this.resume();
        }
        if (result.outcome !== Outcome.Dropped) {
            this.notify(result);
        }

        return undefined;
    }
}

/** La promesse et le gestionnaire arrivent ensemble : `role` (la face est déjà focalisable) et l'écoute de `bind()`. */
function claim(node) {
    node.dataset[GESTURE] = '';
    node.dataset.playable = '';
    node.setAttribute('role', 'button');
    node.title = PLAY_HINT;
    node.setAttribute('aria-label', PLAY_HINT);
}

function release(node) {
    if (node.dataset[GESTURE] === undefined) {
        return;
    }
    delete node.dataset[GESTURE];
    delete node.dataset.playable;
    if (node.dataset.designation !== undefined) {
        return;
    }
    node.removeAttribute('role');
    node.removeAttribute('title');
    node.removeAttribute('aria-label');
}
