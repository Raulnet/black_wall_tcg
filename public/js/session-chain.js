/*
 * LA SURIMPRESSION DE CHAIN — ce que `projection.chain` porte, dit dans le vocabulaire du thème.
 *
 * UX §37-38 et design §12.13 : la Chain n'est pas sur le plateau (108.1), donc elle est une
 * **surimpression** et jamais une modale — le plateau reste lu derrière, sinon on perd le contexte
 * au moment précis où il compte (UX §54). Le voile est léger et ne couvre que l'aire de jeu.
 *
 * QUATRE RÈGLES, ET AUCUNE N'EST NÉGOCIABLE :
 *
 * 1. **Le statut est SERVI, jamais déduit** (UX §38). `item.status` vient de `ChainItemStatus`
 *    (329), et le front ne regarde ni le coût, ni la phase, ni ce qui vient de se passer pour
 *    décider qu'un item est finalisé. La transition Pending → Finalized arrive par un pas
 *    d'`advance` ; l'animation ne fait que la rendre.
 * 2. **L'ordre est LU, jamais recalculé.** `chain.items` vient du plus ancien au plus récent et
 *    la 340.1 résout du plus récent : la pile s'affiche donc à l'envers, et `.rb-chain__head`
 *    écrit « résout du haut » plutôt que de laisser une flèche l'insinuer (§12.13, décision 1 —
 *    une flèche se lit aussi bien « A puis B » que « B nourrit A »).
 * 3. **Aucune classe de chaîne n'est inventée ici.** `.rb-chain`, `.rb-chain-veil`,
 *    `.rb-chain__item/ord/name/by/state` et les trois modificateurs viennent de la section 30 du
 *    thème (§12.13). Ce module les consomme ; il n'en écrit aucun.
 * 4. **Un `[Add]` n'atteint jamais cette surimpression**, et c'est structurel plutôt que gardé :
 *    la 429.2 fait résoudre une capacité qui ajoute des ressources **à côté** de la Chain, donc
 *    elle n'y pose aucun item et `projection.chain.items` reste vide. Ce module ne lit que ce
 *    champ, donc il ne peut pas montrer une fenêtre qui n'existe pas. Deux tests le prouvent
 *    depuis le serveur, là où le fait se produit — `GameSessionPlayCardTest::
 *    test_an_add_ability_alone_opens_no_chain_and_asks_nothing` pour le geste seul et
 *    `…::test_paying_with_add_abilities_never_puts_them_on_the_chain` pour celui d'un paiement.
 *    L'écrire ici en garde aurait fait croire que le front sait ce qu'est un `[Add]`.
 *
 * **La carte est décrite par la projection** (`RiftboundChainView` `#public`) : nom, coût, image.
 * La 328 pose le carton face visible, donc rien n'y est masqué — masquer une carte de la Chain
 * rendrait les Reactions injouables. Un item **sans** carte est légitime et arrive déjà : une
 * capacité déclenchée est un item de plein droit dont aucune carte ne quitte sa zone (400).
 */

/**
 * Les deux valeurs de `ChainItemStatus` (329), et ce que chacune donne à l'écran.
 *
 * **La table est fermée, et un statut inconnu s'affiche tel quel sans modificateur.** C'est le
 * repli de `NARRATION` (`session-turn.js`) et pas celui d'`awaiting.kind` : celui-ci ne décide de
 * rien — il étiquette. Un mot brut se remarque ; un `is-final` posé par défaut sur un statut qu'on
 * ne connaît pas affirmerait « finalisé », ce qui serait faux en silence.
 */
const STATUS = {
    pending: { modifier: 'is-pending', word: 'En attente' },
    finalized: { modifier: 'is-final', word: 'Finalisé' },
};

/**
 * La pile, rendue depuis la projection et rien d'autre.
 *
 * @param {{chain: HTMLElement, veil: HTMLElement}} hosts
 * @param {?object} projection  le `data.projection` de `GET /state`
 */
export function renderChain(hosts, projection) {
    // Même garde que les repères du bandeau de tour : un gabarit qui ne servirait pas ces deux
    // éléments ne doit pas faire tomber le repeint du plateau entier.
    if (!hosts.chain || !hosts.veil) {
        return;
    }

    const items = projection?.chain?.items ?? [];

    // 330 — « la Chain existe tant qu'un item est dessus ». Vide, elle n'existe pas : la
    // surimpression disparaît plutôt que de rester en place à zéro ligne, ce qui se lirait comme
    // un composant cassé.
    if (items.length === 0) {
        hosts.chain.replaceChildren();
        hosts.chain.hidden = true;
        hosts.veil.hidden = true;

        return;
    }

    hosts.chain.replaceChildren(head(), ...stackOf(items).map(
        (item, rank) => line(item, rank, projection),
    ));
    hosts.chain.hidden = false;
    hosts.veil.hidden = false;
}

/**
 * La même pile, en une phrase, pour le résumé accessible du plateau.
 *
 * Elle vit ici et pas dans `session-play.js` pour que l'ordre et les mots de la surimpression
 * n'aient qu'une définition : deux descriptions du même objet finiraient par se contredire, et
 * c'est celle qu'on n'affiche pas qui se tromperait sans qu'on le voie.
 *
 * @returns {string} vide quand aucune Chain n'existe — le résumé n'annonce alors rien.
 */
export function summariseChain(projection) {
    const items = projection?.chain?.items ?? [];
    if (items.length === 0) {
        return '';
    }

    const described = stackOf(items)
        .map((item, rank) => `${rank + 1}. ${nameOf(item)} (${byOf(item, projection)}, ${wordOf(item)})`)
        .join(' ');

    return `Chain, résout du haut : ${described}`;
}

/**
 * 340.1 — la Chain résout du plus RÉCENT au plus ancien, et `items` arrive du plus ancien au plus
 * récent. Le premier de la pile affichée est donc le prochain à résoudre, ce que le titre écrit.
 *
 * Une copie et non `items.reverse()` : la liste appartient à la projection, et la retourner en
 * place ferait dépendre le résumé accessible de l'ordre dans lequel on a appelé les deux.
 */
function stackOf(items) {
    return [...items].reverse();
}

function head() {
    const node = document.createElement('p');
    node.className = 'rb-chain__head mb-0';
    node.append(
        span('', 'Chain'),
        // §12.13 décision 1 : l'ordre de résolution s'ÉCRIT.
        span('rb-chain__order', 'résout du haut'),
    );

    return node;
}

/**
 * Un item de la pile.
 *
 * `.is-next` va au sommet — l'item que la 340.1 fera quitter la Chain le premier. Ce n'est pas une
 * légalité dérivée : c'est la position dans la liste que le serveur a servie, lue à l'endroit où
 * la règle dit de la lire. Le thème le rend par les crochets d'angle du système (§5.3), pas par
 * une couleur de plus.
 */
function line(item, rank, projection) {
    const status = STATUS[item.status] ?? null;

    const node = document.createElement('div');
    node.className = 'rb-chain__item'
        + (rank === 0 ? ' is-next' : '')
        + (status ? ` ${status.modifier}` : '');

    node.append(
        span('rb-chain__ord', String(rank + 1)),
        body(item, projection),
        // §17 : le pointillé ne porte pas seul. Le mot l'accompagne, comme §12.13 l'exige.
        span('rb-chain__state', wordOf(item)),
    );

    return node;
}

/*
 * Le nom, la règle et le contrôleur — dans un conteneur, et il n'est pas décoratif.
 *
 * `.rb-chain__item` est une grille `auto 1fr` et `.rb-chain__state` y réclame explicitement
 * `grid-column: 2`. Poser `__name` et `__by` en enfants directs enverrait le second en placement
 * automatique dans la colonne `auto` — celle qui fait 20 px pour l'ordinal. Le conteneur tient les
 * deux dans la colonne large, et l'état passe sous eux comme le thème le prévoit.
 */
function body(item, projection) {
    const node = document.createElement('div');
    const name = document.createElement('div');
    name.className = 'rb-chain__name';
    name.append(nameOf(item));

    // La règle qui met CETTE sorte d'item sur la Chain, servie par la projection : un écran qui
    // affiche une Chain doit pouvoir dire de quoi il parle, et le numéro ne s'écrit pas ici.
    if (item.rule) {
        name.append(' ', span('rb-ruleref', item.rule));
    }

    const by = document.createElement('div');
    by.className = 'rb-chain__by';
    by.append(byOf(item, projection));

    node.append(name, by);

    return node;
}

/** Le nom du corpus quand la projection l'a décrit, son identifiant sinon — jamais rien. */
function nameOf(item) {
    return item.card?.name ?? item.card?.cardId ?? item.kind ?? '—';
}

/**
 * Qui contrôle l'item (337.4).
 *
 * « Vous » plutôt que son propre nom pour le siège qui regarde : la question que cette ligne
 * répond est « dois-je répondre à ça ? », et un nom oblige à se rappeler lequel on est.
 */
function byOf(item, projection) {
    if (item.controller === projection?.viewerSeat) {
        return 'Vous';
    }

    const seat = (projection?.seats ?? []).find((candidate) => candidate.index === item.controller);

    return seat?.name ?? `siège ${item.controller}`;
}

function wordOf(item) {
    return STATUS[item.status]?.word ?? String(item.status ?? '—');
}

function span(className, content) {
    const node = document.createElement('span');
    if (className) { node.className = className; }
    node.textContent = content;

    return node;
}
