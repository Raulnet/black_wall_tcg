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

 */

import { image } from './cards.js';

/** Le dos officiel — la règle d'affichage de Raulnet (`#le-dos-officiel`). */
export const BACK = '/images/game/riftbound/back-blue.png';

/** Le texte alternatif d'un dos : il ne nomme RIEN de la carte, pour aucun des deux sièges. */
export const BACK_ALT = 'Carte face cachée';

/** Le préfixe du moteur (`RiftboundTurnActions::HIDE`). */
const HIDE = 'hide';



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
