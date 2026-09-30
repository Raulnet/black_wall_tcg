/*
 * LA FABRIQUE DE CARTES — une seule pour tout l'écran.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Ici, il rend, et c'est tout : une face, une illustration, un dos. Rien n'y
 * consulte `legalActions`, rien n'y pose de marque « jouable » — la tranche 1 n'a aucun geste de
 * jeu, et la marque positive viendra avec le geste qu'elle sert, pas avant.
 *
 * <a id="une-seule-fabrique"></a>
 * **Une seule fabrique, et c'est ce que l'écran précédent avait appris.** Main, garnison d'un
 * Battlefield, Base, runes, Trash, Legend, Chosen Champion : les sept dessinent la MÊME carte de
 * plateau. Deux fabriques auraient fini par diverger sur le repère d'épuisement, sur l'attribut
 * d'aperçu ou sur `draggable`, et la divergence ne se serait vue que sur l'une des sept.
 *
 * <a id="cardid-decide"></a>
 * **C'est la DONNÉE qui décide de ce qu'on voit, jamais la position.** Une carte sans `cardId` est
 * une carte qu'on n'a pas le droit de voir : la projection ne décrit que la main du spectateur
 * (108.7, 128) et sert un simple compte pour l'autre. Le dos est donc la conséquence du masquage,
 * pas un choix de mise en page — la moitié basse du plateau est le siège 0, pas « le joueur ».
 */

import { applyUnit } from './reading.js';

/** Le miroir local des illustrations du corpus, servi par `public/`. */
const CARD_IMAGE = '/images/game/riftbound/cards/';

/**
 * Le mot que porte une carte épuisée, au survol.
 *
 * 415.1.a : *ready*, c'est « rotate the card 90 degrees opposite of Exhausting ». Une carte épuisée
 * est donc COUCHÉE, et UX §30 demande un second repère pour que l'état ne repose pas sur la seule
 * rotation — d'où ce mot plutôt qu'une teinte (§17).
 *
 * **Il est exporté parce qu'un second module l'écrit** : `runes.js` remplace le `title` des runes
 * qu'un geste atteint par une phrase qui dit l'état **et** le geste, et cette phrase-là doit
 * commencer par le même mot. Deux orthographes de « Exhausted » dans deux modules seraient deux
 * façons de nommer un état que la 415.1.a nomme une fois.
 */
export const EXHAUSTED_TITLE = 'Exhausted (415.1.a)';

/**
 * L'illustration d'une carte.
 *
 * <a id="draggable-false"></a>
 * **`draggable = false`, et ce n'est pas une précaution théorique.** Une `<img>` est nativement
 * glissable — le défaut du navigateur, hérité du geste « faire glisser une image vers un autre
 * onglet ». Sans cette ligne, saisir n'importe quelle carte démarre un drag NATIF : fantôme sous
 * la souris, curseur d'interdiction, et aucun gestionnaire du dépôt qui tourne. Le défaut a été
 * diagnostiqué en navigateur par Raulnet le 2026-08-16 sur le glisser-déposer de la 355.2, livré
 * la veille ; il est reposé ici **avant** qu'un geste existe, parce qu'il ne dépend d'aucun geste.
 *
 * `data-card-id` porte l'identifiant de **corpus**, le seul que le snapshot nomme.
 */
export function image(cardId) {
    const node = document.createElement('img');
    node.className = 'rb-bd__img';
    node.src = `${CARD_IMAGE}${cardId}.png`;
    node.alt = cardId;
    node.loading = 'lazy';
    node.draggable = false;
    node.dataset.cardId = cardId;

    return node;
}

/**
 * Une face de carte — l'unité de rendu du plateau.
 *
 * `variant` est une classe du **thème** (`--fill`, `--legend`, `--champ`, `--main-deck`,
 * `--rune-deck`) et non un vocabulaire inventé ici : ce fichier ne décide pas de la mise en forme,
 * il désigne celle que la feuille de style porte déjà.
 *
 * <a id="pas-dapercu-au-clic"></a>
 * **AUCUN `data-card-preview` ici, et c'est une décision de Raulnet (2026-08-16).** L'attribut y
 * était : `card-modal.js` délègue depuis `document`, donc le poser suffisait à rendre une carte
 * consultable au clic. Sur cet écran-là, c'est un geste **parasite** — un clic sur le plateau est
 * un geste de JEU (une rune qu'on tape depuis la tranche 4, une carte qu'on jouera à la 5), et la
 * modale s'ouvrait par-dessus en volant le pointeur. Constaté en jouant par Raulnet, et reproduit
 * par le parcours e2e des runes, qui n'arrivait plus à cliquer la seconde fois.
 *
 * Le retrait est **ici** et non dans `card-modal.js`, ce qui était le second chemin possible : ce
 * module est partagé avec le catalogue et les fiches de deck, où le clic reste la bonne façon
 * d'ouvrir une carte, et le neutraliser « pour cette page » l'aurait fait dépendre de l'écran qui
 * le charge. Une fabrique qui ne pose pas l'attribut n'a besoin de convaincre personne.
 *
 * Consulter reste possible — c'est UX §14, et ça n'envoie aucune Command — mais **au clavier**, sur
 * la carte survolée ou focalisée : `session/preview.js` et la touche `I`. C'est `data-card-id` qui
 * la désigne, et c'est pourquoi il est posé sur la face autant que sur l'illustration : une carte
 * atteinte au pointeur l'est par l'image, une carte atteinte au Tab l'est par la face.
 *
 * Une carte face cachée n'en porte pas, ce qui est la règle (108.7, 128) et non une limite du code.
 *
 * @param {?{cardId?: ?string, instanceId?: ?string, name?: ?string, exhausted?: boolean}} card
 * @param {{variant?: ?string}} options
 */
export function face(card, { variant = null } = {}) {
    const node = document.createElement('div');
    const cardId = card?.cardId ?? null;

    if (cardId === null) {
        // Le dos de deck principal du thème — le MÊME que la pioche, parce que c'est le même dos
        // physique. Voir « [c'est la donnée qui décide](#cardid-decide) ».
        node.className = 'rb-bd__face rb-bd__face--down rb-bd__face--main-deck';

        return node;
    }

    node.className = `rb-bd__face rb-bd__face--img${variant ? ` rb-bd__face--${variant}` : ''}`;

    // L'instance et non la carte : deux runes du même domaine sont deux objets distincts, et c'est
    // l'instance que les actions du moteur nommeront. Elle est posée dès maintenant parce qu'elle
    // décrit l'objet rendu, pas parce qu'un geste la lit — aucun ne la lit encore.
    if (card.instanceId) {
        node.dataset.instanceId = card.instanceId;
    }

    applyState(node, card);

    // L'identifiant de CORPUS, le seul que le snapshot nomme, et le seul repère de la consultation
    // au clavier (`preview.js`). Sur la face en plus de l'image, parce que le pointeur atteint
    // l'une et le Tab l'autre — voir « [pas d'aperçu au clic](#pas-dapercu-au-clic) ».
    node.dataset.cardId = cardId;
    if (card.name) {
        node.dataset.cardName = card.name;
    }

    node.append(image(cardId));

    return node;
}

/**
 * <a id="ce-qui-bouge"></a>
 * Les deux marques d'une carte de plateau qui CHANGENT d'un état au suivant.
 *
 * Tout le reste de `face()` est figé sous une instance — l'illustration, le nom, l'aperçu, la
 * variante de zone — parce qu'un `instanceId` nomme un exemplaire et pas une place. Ces deux-là
 * bougent, donc ce sont les seules qu'un nœud **gardé** doit se voir réécrire :
 *
 *  - **`exhausted`** (415.1.a) — un clic gauche la pose, le suivant l'enlève, l'Awaken Phase la
 *    remet à zéro (315.1.b) ;
 *  - **`floating`** — une rune recyclée que la Main Phase courante laisse encore reprendre
 *    (`AddAbilities` `#undo`). Elle n'est plus dans la Base : la projection la sert dans une liste
 *    à part (`RiftboundBaseView::describeFloating()`), et cet attribut est ce qui rend cette
 *    séparation-là visible sans que le navigateur ait à savoir ce qu'est un Recycle.
 *
 * Elle est appelée à deux endroits, et c'est ce qui rend le rendu réconcilié possible : par
 * `face()` sur un nœud neuf, et par `board.js` sur un nœud réutilisé (`#flux-reconcilie`). Sans le
 * second appel, une rune gardée afficherait l'état d'avant le clic, **en silence** — exactement ce
 * dont `hand.js` `#rendu-stable` prévient.
 *
 * <a id="la-troisieme-marque"></a>
 * **Une TROISIÈME marque depuis la task-32 — les cartes attachées (718, 719).** Elle est ici et non
 * dans `board.js strip()`, où vivent `damage`, `might` et `buffed`, pour une raison de couverture :
 * le serveur sert `attachments` sur les **deux** Locations du Board — la garnison d'un Battlefield
 * *et* la Base (`.agent/routing.md`) — et la Base passe par `flow()`, qui ne pose aucune de ces
 * trois-là. Une unité s'équipe le plus souvent **chez elle** avant de marcher
 * (`.agent/mesures.md#might-a-la-base`), donc la poser côté garnison seulement aurait laissé le cas
 * le plus fréquent aveugle.
 *
 * Le NOMBRE est écrit, là où `data-buffed` est une présence nue : la 702.3 borne un compteur à un,
 * la 434.1.b.1 ne borne pas le nombre d'attachés (« *one or more cards* ») et précise que leur
 * ordre ne veut rien dire. Absente quand il n'y en a aucun, pour la raison qui vaut pour les deux —
 * `data-attachments="0"` écrirait un fait là où il n'y a rien.
 *
 * **Les attachés se DESSINENT depuis la task-177** (⚖️ n°3) : un onglet par attaché, posé à côté de
 * son porteur par `board.js` (`reading.js attachedTabs()`), borné à deux et un « +N ». Cet attribut
 * reste le compte, que les parcours lisent.
 *
 * @param {HTMLElement} node
 * @param {?{exhausted?: boolean, floating?: boolean, attachments?: Array<object>}} card
 */
export function applyState(node, card) {
    const exhausted = card?.exhausted === true;

    node.classList.toggle('rb-bd__rune--exhausted', exhausted);
    node.toggleAttribute('data-exhausted', exhausted);
    node.toggleAttribute('data-floating', card?.floating === true);

    const attached = Array.isArray(card?.attachments) ? card.attachments.length : 0;
    if (attached > 0) {
        node.dataset.attachments = String(attached);
    } else {
        node.removeAttribute('data-attachments');
    }

    // task-177 — l'état d'une UNITÉ du Board, aux deux Locations (`reading.js` `#appliquer-une-unite`).
    // Ici et non dans `board.js strip()` pour la raison qui y a mis les attachés : la Base passe par
    // `flow()`, et un nœud réutilisé doit se voir réécrire ce qui a bougé.
    applyUnit(node, card);

    // Retiré et non vidé : un `title=""` reste un attribut, et il masquerait le titre qu'un autre
    // module a le droit de poser sur cette carte (`runes.js`).
    if (exhausted) {
        node.title = EXHAUSTED_TITLE;
    } else {
        node.removeAttribute('title');
    }
}

/**
 * Un dos par carte — le COMPTE est public, l'identité non.
 *
 * Des objets vides et pas des `null` : `face()` lit `cardId` pour décider ce qu'il dessine, et une
 * carte sans `cardId` est exactement ce qu'est une carte qu'on n'a pas le droit de voir.
 */
export function backs(count) {
    return Array.from({ length: Math.max(0, count | 0) }, () => ({}));
}

/**
 * <a id="symbolise"></a>
 * Les domaines qui ont un tracé dans le sprite inliné par `base.html.twig` — la même liste que
 * `card/_domains.html.twig`, et pour la même raison : `colorless` est « no domain » (163.1.a),
 * aucune icône officielle n'existe, et lui en fabriquer une inventerait un septième domaine. Il
 * tombe donc sur son initiale, qui porte seule l'information — ce que §17.2 admet puisqu'il n'y a
 * aucune couleur à doubler.
 *
 * **Elle a MONTÉ ici avec la sous-tranche 5.3**, pour la raison qui a fait monter `seatName()`
 * dans `translate.js` : un second lecteur est arrivé. La rangée des runes disait déjà un domaine
 * (`board.js`), la ligne d'attente doit le dire aussi (« reste à payer : 1 Fury », `chrome.js`),
 * et deux copies de cette liste auraient fini par dessiner six domaines d'un côté et cinq de
 * l'autre. Ce fichier est déjà la petite fabrique de nœuds du dossier — `span()` y vit —, et
 * l'appelant reste libre du repli : la rangée des runes l'habille de sa propre classe, la ligne
 * d'attente n'en a pas besoin.
 */
export const SYMBOLISED = ['fury', 'calm', 'mind', 'body', 'order', 'chaos'];

/**
 * Le symbole d'un domaine, depuis le sprite que `base.html.twig` inline — `<use>` exige que le
 * `<symbol>` soit dans le MÊME document. Aucun tracé n'est écrit ici.
 *
 * `aria-hidden` : c'est à l'appelant de nommer le domaine en toutes lettres sur l'ensemble qui le
 * porte, parce que lui seul sait ce que l'ensemble dit (« fury : 2 recyclées » d'un côté,
 * « reste à payer : 1 Fury » de l'autre).
 *
 * @param {string} domain un domaine de `SYMBOLISED` — les autres n'ont pas de tracé
 */
export function domainSymbol(domain) {
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('class', 'rb-sym rb-sym--sm');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');

    const use = document.createElementNS(ns, 'use');
    use.setAttribute('href', `#rb-domain-${domain}`);
    svg.append(use);

    return svg;
}

/** Un `<span>` de classe et de texte — le tour de main le plus répété de ce dossier. */
export function span(className, content) {
    const node = document.createElement('span');
    if (className) {
        node.className = className;
    }
    node.textContent = content;

    return node;
}
