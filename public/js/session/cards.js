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

/** Le miroir local des illustrations du corpus, servi par `public/`. */
const CARD_IMAGE = '/images/game/riftbound/cards/';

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
 * **L'aperçu est posé sur la face et pas sur l'image** : `card-modal.js` délègue depuis `document`
 * sur `[data-card-preview]`, donc l'attribut suffit à rendre la carte consultable — c'est du RENDU
 * et non une décision, et UX §14 le dit : consulter n'envoie aucune Command. Une carte face cachée
 * n'en porte pas, ce qui est la règle (108.7, 128) et non une limite du code.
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

    // 415.1.a : ready, c'est « rotate the card 90 degrees opposite of Exhausting ». Une carte
    // épuisée est donc COUCHÉE, et UX §30 demande un second repère pour que l'état ne repose pas
    // sur la seule rotation — d'où le mot au survol plutôt qu'une teinte (§17).
    if (card.exhausted) {
        node.classList.add('rb-bd__rune--exhausted');
        node.dataset.exhausted = '';
        node.title = 'Exhausted (415.1.a)';
    }

    node.dataset.cardPreview = `/cards/origin/${encodeURIComponent(cardId)}/preview`;
    if (card.name) {
        node.dataset.cardName = card.name;
    }

    node.append(image(cardId));

    return node;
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

/** Un `<span>` de classe et de texte — le tour de main le plus répété de ce dossier. */
export function span(className, content) {
    const node = document.createElement('span');
    if (className) {
        node.className = className;
    }
    node.textContent = content;

    return node;
}
