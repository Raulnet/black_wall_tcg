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
 * <a id="le-sort-finalise"></a>
 * ## Et le sort FINALISÉ depuis la sous-tranche 5.4 — ⚖️ tranché (Raulnet, 2026-08-20)
 *
 * Le cadrage de 5.4 laissait toute la Chain à la tranche 8 ; à la lettre, le bandeau « Vous pouvez
 * réagir » aurait annoncé une fenêtre **sans montrer à quoi** — une question sans objet, ce que
 * UX §39 ne peut pas vouloir. Un sort finalisé *lingers* sur la Chain (359.3) pendant toute la
 * fenêtre de la 359.3.c : c'est exactement ce qu'on réagit contre, donc c'est ce qu'il faut voir.
 *
 * L'extension est **minimale**, et la table dit tout ce qui change :
 *
 * | Statut | Mot | Puce | C4 | `data-unplay` |
 * |---|---|---|---|---|
 * | `pending` | « EN ATTENTE » | `444` | oui | contrôleur seul |
 * | `finalized` | « FINALISÉ » | `359.3` | **non** | **jamais** |
 *
 * Le **C4 reste aux Pending seuls** : il marque « attend TON paiement », et le poser sur un sort
 * qui résout dirait deux choses avec un seul signe. Et **aucune marque de reprise sur un
 * Finalized** — il n'y a plus rien à défaire (358.5 ; le moteur répondrait `nothing_to_withdraw` à
 * qui contournerait la marque).
 *
 * <a id="la-surimpression-entiere"></a>
 * ## LA SURIMPRESSION ENTIÈRE — tranche 8 (2026-08-24)
 *
 * Ce module portait le nom de l'HÔTE et non du geste précisément pour que la tranche 8 l'étende au
 * lieu d'en écrire un second. Cinq choses sont arrivées, et chacune était nommée d'avance :
 *
 *  - **la TÊTE** (`.rb-chain__head`) et « résout du haut » **en toutes lettres** — §12.13 refuse la
 *    flèche seule, « qui se lit aussi bien *A puis B* que *B nourrit A* » ;
 *  - **l'ORDRE AFFICHÉ est inversé.** `items` est servi du plus ancien au plus récent — l'ordre de
 *    la Chain — et la 340.1 résout **du plus récent**. Le sommet de la pile est donc le premier
 *    rendu, et il porte `.is-next` (« le prochain à résoudre », section 30.1). **L'ordinal reste
 *    celui de l'ordre SERVI** : le numéro dit où l'item est *sur la Chain*, pas où il est à
 *    l'écran, sinon deux lecteurs de la même partie ne se comprendraient pas ;
 *  - **les CAPACITÉS** (400) sont rendues. Elles portent `card: null` — aucune carte ne quitte sa
 *    zone — donc elles n'ont pas de face, et leur ligne dit ce que la projection sert : la sorte,
 *    le contrôleur, la règle. La tranche notait ici une remontée au design, « §12.13 leur donne un
 *    `.rb-chain__name` (*Écho de faille*) que rien ne peut remplir » ; **elle est PAYÉE depuis le
 *    2026-08-25** — voir `#le-nom-dune-capacite` ;
 *  - **le VOILE** (`[data-chain-veil]`) est montré, et il a coûté **une** propriété de CSS — voir
 *    `rb-bd-chain.css`, section 4. La 5.3 l'avait laissé masqué pour une raison exacte : à
 *    `z-index: 29` sur toute l'aire, il prend les clics des runes que le joueur doit précisément
 *    taper. Le correctif n'est pas un `if` mais `pointer-events: none` — un voile est une teinte
 *    (`aria-hidden="true"`), et une teinte qui vole les clics **est** la modale que UX §54 refuse ;
 *  - **l'état SUSPENDU** (419.3) — l'item qui résout et qui attend une désignation, servi par
 *    `items[].suspended` depuis le ⚖️ n°2 de la tranche 8. Voir `#la-resolution-arretee`.
 *
 * Reste dehors, nommée : la transition `is-final`. Le thème l'anime (`@keyframes rb-chain-settle`)
 * et la 5.4 a déjà décidé qu'un changement de statut **redessine** le nœud (`#la-clef`), donc
 * l'animation part d'elle-même à l'insertion — il n'y a aucune classe à poser pour ça.
 *
 * <a id="la-resolution-arretee"></a>
 * ## Un item peut être FINALISÉ *et* en train d'attendre
 *
 * La 329 ne connaît que deux statuts, et la 7b n'en a pas inventé un troisième : une résolution qui
 * s'arrête pour demander (419.3, 422.1.a) laisse son item **Finalized**. Une surimpression qui
 * n'afficherait que le statut dirait donc « finalisé » d'un item qui attend quelqu'un.
 *
 * D'où une **seconde** ligne d'état sur cet item-là, et pas un mot qui remplacerait le premier :
 * les deux faits sont vrais en même temps, et les fondre en ferait perdre un. Elle cite la
 * **419.3** — la règle qui permet à une résolution de s'arrêter — et non la 422.1.a, qui est celle
 * de la QUESTION et vit dans `awaiting.rule`, sur la ligne d'attente, servie au seul siège qui doit
 * répondre.
 *
 * `remaining` est **public** au même titre (422.5 : le « *Discard X* » est imprimé sur la carte que
 * tout le monde voit), là où *ce que le joueur tient* ne l'est pas — c'est le ⚖️ n°1 de la 7b lu
 * dans l'autre sens.
 *
 * <a id="le-nom-dune-capacite"></a>
 * ## Le nom d'une CAPACITÉ — `items[].source` (décision Raulnet, 2026-08-25)
 *
 * La tranche 8 rendait la sorte (« Capacité ») dans le `.rb-chain__name` d'un item de capacité,
 * faute d'un champ à lire : `card` vaut `null` puisque aucune carte ne quitte sa zone (400), et la
 * projection ne servait que l'`instanceId` de la source et son `sourceAbilityIndex`.
 *
 * Elle sert désormais la **source** — la carte qui porte la capacité, décrite par le serveur dans
 * la forme de la 7a (`{instanceId, cardId, name, location}`, `RiftboundChainView` `#source`). Le
 * module ne fait donc rien de neuf : il lit un nom de plus, exactement comme il lisait déjà celui
 * de `card`, et `nameOf()` est la seule ligne qui les rassemble.
 *
 * **Les deux champs ne sont jamais posés ensemble** — un item est une carte OU une capacité (328,
 * 400), et le serveur en met un à `null` — donc « le premier des deux » n'est pas une préférence,
 * c'est le seul qui existe. La **sorte** reste dite, sur la sous-ligne `.rb-chain__by` où elle a
 * toujours été (« J2 · capacité ») : c'est le nom qui manquait, pas la sorte qui était de trop.
 *
 * <a id="ce-quil-rend"></a>
 * ## Ce qu'il rend — un item, et ce que §12.13 appelle une ligne
 *
 * Ce qu'il y met est ce que §12.13 appelle un item, plus la **face** que le ⚖️ de 5.3 y a mise :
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
 *  - **le mot** (§17 : la forme ne porte pas seule) — `.rb-chain__state` du thème, le vocabulaire
 *    que la section 30.2 donne aux deux statuts (`#le-sort-finalise`), avec sa puce `.rb-ruleref` ;
 *  - **le marquage** : `data-unplay="unplay:{instance}"` quand l'item est **Pending** et que
 *    `controller === viewerSeat`, avec `tabindex="0"`. Pas de `role="button"` — il promettrait une
 *    activation à Entrée/Espace que rien ne fournit, la raison que 5.2 a donnée pour les cartes de
 *    la main.
 *
 * **Plusieurs items s'empilent, et le plus RÉCENT est en haut depuis la tranche 8** — la 340.1
 * résout de là. `[sort finalisé, Reaction Pending]` est le cas réel : jouer une Reaction dans la
 * fenêtre pose une seconde carte au-dessus de la première (338.1.a.4), et c'est elle qui résoudra
 * la première. La tête l'écrit en toutes lettres plutôt que de le laisser à une flèche (§12.13).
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
 *  - **il ne décide pas si la carte PEUT être reprise.** La plus ancienne Pending ou non : il
 *    marque ce que la projection sert `status: pending`, et le moteur dit le reste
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
import { seatName } from './translate.js';

/**
 * Le préfixe de la reprise — `RiftboundTurnActions::UNPLAY`.
 *
 * `unplay` et non `withdraw`/`cancel` : c'est l'inverse exact de `play:` — la 358.5 défait le
 * **Process of Play**, pas un paiement — et un identifiant se lit à côté de son contraire dans un
 * journal.
 */
export const UNPLAY = 'unplay';

/**
 * Les sortes d'item de Chain qui sont une **carte** — donc les seules qui portent une FACE.
 *
 * Vocabulaire **fermé**, miroir de `ChainItemKind` : `spell` (328), `permanent` (351.1) et pas
 * `ability` (400). Une capacité déclenchée posée au-dessus de la carte qui attend (le cas
 * `#au-dessus` de 5.1.5) porte `card: null` : depuis la tranche 8 elle **est** rendue, en ligne et
 * sans illustration, parce qu'aucune carte ne quitte sa zone pour elle.
 *
 * Le `token` de la 328.1 n'y figure pas, pour la raison qui le tient hors de l'enum du moteur :
 * rien n'en produit, et une valeur sans producteur est une promesse que rien ne tient.
 */
export const CARD_KINDS = new Set(['spell', 'permanent']);

/**
 * Ce qu'une ligne d'item annonce à gauche de son contrôleur — vocabulaire **fermé**, miroir de
 * `ChainItemKind` une seconde fois.
 *
 * C'est le `.rb-chain__by` de §12.13 (« J2 · Reaction »), et il reste la **sous-ligne** d'un item de
 * capacité même depuis que son nom est servi (`#le-nom-dune-capacite`) : le nom dit *quelle carte*,
 * la sorte dit *ce que c'est*, et les deux réponses sont utiles. Un `kind` hors table s'imprime
 * **brut** — bruyant, jamais silencieux, comme un `awaiting.kind` inconnu.
 */
const KINDS = {
    spell: 'sort',
    permanent: 'permanent',
    ability: 'capacité',
};

/** La tête de la surimpression — §12.13 : l'ordre de résolution s'ÉCRIT, une flèche est ambiguë. */
export const HEAD = { title: 'Chain', order: 'résout du haut' };

/**
 * <a id="les-choix-en-puces"></a>
 * **Les choix d'un item, une puce chacun** (task-177, ⚖️ n°12 pile A). `items[].choices` est servi
 * depuis toujours (355) et ne se voyait nulle part : « qui vise quoi » ne se lisait que dans le
 * journal. La puce NOMME ce que l'écran dessine déjà — `nameOf(instanceId)` lit le `data-card-name`
 * du nœud de l'instance, `placeOf(id)` le nom du Battlefield —, jamais une description composée ici.
 * Une clef que ce module ne connaît pas s'imprime telle quelle : un identifiant du moteur, jamais
 * un mot inventé.
 *
 * Pure et exportée : les deux lectures du DOM sont injectées.
 *
 * @param   {?Object<string, *>} choices `items[].choices`
 * @param   {(instanceId: string) => string} nameOf
 * @param   {(location: string) => string} placeOf
 * @returns {Array<{key: string, label: string, value: string, targets: Array<string>}>}
 */
export function choiceChips(choices, nameOf = (id) => id, placeOf = (id) => id) {
    if (choices === null || typeof choices !== 'object') {
        return [];
    }

    return Object.entries(choices).flatMap(([key, value]) => {
        const verb = key.split(':')[0];
        const ids = typeof value === 'string' ? [value] : (Array.isArray(value) ? value.filter((v) => typeof v === 'string') : []);

        if (verb === 'target') {
            return ids.length === 0 ? [] : [{ key, label: 'cible', value: ids.map(nameOf).join(', '), targets: ids }];
        }
        if (verb === 'location') {
            return typeof value === 'string' ? [{ key, label: 'lieu', value: placeOf(value), targets: [] }] : [];
        }
        if (verb === 'mode') {
            return [{ key, label: 'mode', value: String(typeof value === 'number' ? value + 1 : value), targets: [] }];
        }
        if (value === true) {
            return [{ key, label: '+', value: `[${key.charAt(0).toUpperCase()}${key.slice(1)}]`, targets: [] }];
        }
        if (value === false || value === null) {
            return [];
        }

        return [{ key, label: key, value: ids.length > 0 ? ids.map(nameOf).join(', ') : String(value), targets: ids }];
    });
}

/**
 * Ce que dit une résolution ARRÊTÉE — voir « [la résolution arrêtée](#la-resolution-arretee) ».
 *
 * La règle est la **419.3**, celle qui permet à une résolution de s'arrêter ; la 422.1.a est celle
 * de la QUESTION, et elle vit sur la ligne d'attente, servie au seul siège qui doit répondre.
 */
const SUSPENDED_RULE = '419.3';

/**
 * Ce que porte le mot sous la face, par **statut** — vocabulaire fermé, miroir de
 * `ChainItemStatus` (329).
 *
 * La règle citée est celle qui décrit **ce statut-là** et pas la sorte de l'item : la 444 pour un
 * Pending, parce que ce qui le retient est son paiement (354.2) ; la 359.3 pour un Finalized,
 * parce que ce qui le retient est qu'un sort *lingers* sur la Chain le temps de la fenêtre.
 * `item.rule` (servi) dit la sorte — `spell`/`permanent` — et répondrait à une autre question.
 *
 * Un statut absent de cette table n'est pas rendu : c'est le même refus que `CARD_KINDS`, et il
 * n'y en a pas de troisième aujourd'hui.
 */
const STATES = {
    pending: { word: 'EN ATTENTE', rule: '444' },
    finalized: { word: 'FINALISÉ', rule: '359.3' },
};

/** Le statut qui, seul, attend un paiement — donc le seul que le C4 marque et qu'une reprise défait. */
const PENDING = 'pending';

/** Ce que le survol dit d'une carte Pending reprenable, avant et après l'armement. */
const HINT = {
    // **Une seule phrase depuis la task-32** : le clic droit n'arme plus, il OUVRE le menu, où
    // « Reprendre la carte » est une entrée nommée avec sa règle. Il n'y a donc plus d'état
    // intermédiaire à annoncer — `armed` disait « recliquez pour confirmer », ce que le menu
    // remplace par une entrée qu'on lit avant de cliquer.
    idle: 'En attente de paiement (444) — clic droit (ou touche Menu contextuel) pour les gestes de cette carte',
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
 * Les items de la Chain, dans l'ordre où la projection les sert.
 *
 * Elle s'appelait `pendingCards()` jusqu'à la 5.4 (qui y a fait entrer les **Finalized**), puis
 * `cardItems()` jusqu'à la tranche 8 — qui a retiré le dernier filtre, celui par **sorte** : une
 * capacité (400) est un item de plein droit, et ne pas la montrer laissait la surimpression mentir
 * sur la hauteur de la pile. Les deux noms sont devenus faux l'un après l'autre pour la même
 * raison, et c'est pourquoi celui-ci ne nomme plus qu'une chose : ce sont les items.
 *
 * **L'ordre servi est GARDÉ ici** : c'est le serveur qui décide de l'ordre de la Chain, et un tri
 * d'écran serait une seconde définition de « la plus ancienne Pending » (337.1). L'inversion
 * d'AFFICHAGE est une étape à part, `displayOrder()`, et elle ne touche pas cette liste.
 *
 * **Aucun filtre sur le spectateur** : la Chain est publique (108.1.b, 328 pose le carton face
 * visible), et masquer un item rendrait les Reactions injouables. Le siège décide de la **marque**,
 * jamais du rendu (`#ce-quil-ne-fait-pas`).
 *
 * @param   {?{chain?: {items?: Array<object>}}} projection
 * @returns {Array<object>}
 */
export function chainItems(projection) {
    return (projection?.chain?.items ?? []).filter((item) => stateOf(item) !== null);
}

/**
 * La pile telle qu'on la LIT — le plus récent en tête, et l'ordinal de l'ordre SERVI.
 *
 * Deux ordres cohabitent, et les confondre est la seule façon de se tromper ici : `items` arrive du
 * plus ancien au plus récent (l'ordre de la Chain), et la 340.1 résout **du plus récent**. La pile
 * s'affiche donc à l'envers, et la tête l'écrit — §12.13 refuse la flèche seule.
 *
 * **L'ordinal ne suit pas l'affichage.** Il dit où l'item est *sur la Chain*, pas où il est à
 * l'écran : un joueur qui lit « 3 » et un journal qui cite le troisième item doivent parler du
 * même objet.
 *
 * Pure et exportée : c'est une inversion et un comptage, donc exactement ce que `make js-test`
 * éprouve sans DOM.
 *
 * @param   {Array<object>} items dans l'ordre servi
 * @returns {Array<{item: object, ordinal: number, next: boolean}>}
 */
export function displayOrder(items) {
    return items
        .map((item, index) => ({ item, ordinal: index + 1, next: index === items.length - 1 }))
        .reverse();
}

/**
 * De QUELLE carte cet item parle — sa propre carte, ou la **source** de sa capacité.
 *
 * Un item est une carte **ou** une capacité (328, 400), donc le serveur pose `card` ou `source` et
 * met l'autre à `null` : « le premier des deux » n'est pas une préférence d'affichage, c'est le
 * seul qui existe (`#le-nom-dune-capacite`).
 *
 * Le repli va au `cardId` avant la sorte, pour la raison qui le met déjà là sur une carte : un
 * identifiant de corpus est **cherchable**, un « Capacité » ne l'est pas. Le dernier repli reste la
 * sorte capitalisée, qui est ce que la tranche 8 affichait pour tout le monde.
 *
 * Pure et exportée : c'est un choix de champ, donc exactement ce que `make js-test` éprouve sans
 * DOM.
 *
 * @param   {?{card?: ?{name?: ?string, cardId?: ?string}, source?: ?{name?: ?string, cardId?: ?string}}} item
 * @param   {?string} fallback ce qu'on écrit quand rien n'est nommé
 * @returns {?string}
 */
export function nameOf(item, fallback = null) {
    const named = item?.card ?? item?.source ?? null;

    return named?.name ?? named?.cardId ?? fallback;
}

/**
 * Le mot d'une résolution arrêtée, ou `null` quand cet item ne l'est pas.
 *
 * `remaining` est **public** (422.5 : le « *Discard X* » est imprimé sur la carte que tout le monde
 * voit), là où *ce que le joueur tient* ne l'est pas. La clef `suspended` est toujours présente et
 * vaut `null` pour tous les items sauf un — la 419.3 n'en suspend qu'une à la fois.
 *
 * @param   {?{suspended?: ?{remaining?: number}}} item
 * @returns {?{word: string, rule: string}}
 */
export function suspendedOf(item) {
    const remaining = item?.suspended?.remaining;

    if (typeof remaining !== 'number') {
        return null;
    }

    return {
        word: `EN RÉSOLUTION — ${remaining} à désigner`,
        rule: SUSPENDED_RULE,
    };
}

/**
 * Le mot et la puce d'un item, d'après son **statut** — voir `STATES`.
 *
 * Exportée parce que c'est la moitié de la table que `make js-test` peut éprouver : le rendu est du
 * DOM, le vocabulaire n'en est pas, et c'est le vocabulaire qui ment quand il se trompe de statut.
 *
 * @param   {?{status?: string}} item
 * @returns {?{word: string, rule: string}}
 */
export function stateOf(item) {
    const status = item?.status;

    // `Object.hasOwn` et pas un `??` : `STATES['constructor']` rendrait une fonction, donc un statut
    // servi sous ce nom passerait pour connu. Le vocabulaire est fermé, la lecture doit l'être aussi.
    return typeof status === 'string' && Object.hasOwn(STATES, status) ? STATES[status] : null;
}

/**
 * Cet item porte-t-il la marque de reprise pour le siège qui regarde ?
 *
 * **Deux conditions et pas une**, et c'est ce que la sous-tranche 5.4 a ajouté : le statut
 * (`pending` — un Finalized n'a plus d'acte de jeu à défaire, 358.5) **et** le contrôleur (312.1.b
 * ne donne aucune parole à l'autre siège). Elle est pure et exportée pour la même raison que
 * `stateOf()` : c'est la règle d'affichage, pas son rendu.
 *
 * Ce n'est pas la 337.1 appliquée à l'écran (`#ce-quil-ne-fait-pas`) : le moteur reste seul à
 * refuser, cette fonction ne décide que d'une **marque**.
 *
 * @param   {?{status?: string, controller?: number}} item
 * @param   {?number} viewerSeat
 * @returns {boolean}
 */
export function withdrawable(item, viewerSeat) {
    return item?.status === PENDING
        && typeof viewerSeat === 'number'
        && item.controller === viewerSeat;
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
        /* Les clefs des items actuellement dessinés, dans l'ordre, ou `null` — la réconciliation :
           tant que la MÊME liste attend, les nœuds sont GARDÉS et le focus clavier survit aux taps
           de rune (`board.js` `#flux-reconcilie`, la leçon de la tranche 4).

           <a id="la-clef"></a>
           LA CLEF PORTE LE STATUT ET PAS SEULEMENT L'EXEMPLAIRE (sous-tranche 5.4), donc un item
           qui passe de Pending à Finalized est REDESSINÉ. C'est voulu, et c'est le seul choix qui
           tienne les trois marques ensemble : le mot, la puce, le C4 et `data-unplay` changent tous
           les quatre à cet instant précis. Garder le nœud demanderait de défaire chacun à la main —
           dont le C4, dont la classe est justement ce qui déclenche l'animation d'entrée — pour
           conserver un focus qui disparaît de toute façon avec la marque de reprise. Ce que la
           réconciliation protège reste protégé : tant que la carte ATTEND, rien ne bouge. */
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
        // **Plus aucune écoute (task-32).** Le clic droit et la touche `Menu` armaient ici une
        // reprise ; ils ouvrent désormais le menu contextuel, où `unplay:` est une entrée nommée
        // (`context-menu.js`). Ce module redevient ce que son nom dit : il REND la surimpression de
        // la Chain, il n'écoute plus rien.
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

        this.seq = projection?.seq ?? null;

        if (this.host === null) {
            return;
        }

        // 328 pose le carton FACE VISIBLE : un item de sorte CARTE que la projection ne décrit pas
        // est un défaut de payload, et en dessiner le dos affirmerait le contraire de la règle. On
        // se tait à l'écran et on crie à la console — jamais l'inverse. Il est écarté SEUL depuis
        // 5.4 : la liste peut en porter plusieurs, et vider l'hôte entier cacherait les items sains
        // pour le défaut d'un voisin. Une CAPACITÉ (400) n'est pas concernée : elle n'a pas de
        // carte à décrire, puisqu'aucune ne quitte sa zone pour elle.
        const items = chainItems(projection).filter((item) => {
            if (!CARD_KINDS.has(item?.kind)) {
                return true;
            }

            if (item.card?.cardId === undefined || item.card?.cardId === null) {
                console.error(`[session] item de Chain sans carte décrite : ${item.instanceId}`);

                return false;
            }

            return true;
        });

        if (items.length === 0) {
            this.clear();

            return;
        }

        this.draw(items, viewer, projection?.seats ?? [], projection?.chain?.passes ?? 0);
    }

    /** L'hôte redevient vide et `hidden`, et le voile s'éteint avec lui (330.1). */
    clear() {
        this.rendered = null;
        this.host.replaceChildren();
        this.host.hidden = true;
        this.veil(false);
    }

    /**
     * La tête, les lignes, et la marque du geste — le plus RÉCENT en haut (340.1).
     *
     * **Les nœuds sont gardés tant que la liste des clefs ne bouge pas** : tant que la même carte
     * attend, ni la face ni le mot ne sont reconstruits, donc un focus clavier survit à un tap de
     * rune — et l'animation d'entrée du C4 ne rejoue pas, ce qui est ce que « déclenché et terminé,
     * jamais en boucle » veut dire (`rb-bd-fx.css` `#c4`). La clef porte le statut ET le compte de
     * désignations restantes : voir `#la-clef`, et `#la-resolution-arretee` pour le second — une
     * réponse de la 422.1.a fait descendre `remaining` sans rien changer d'autre, et la ligne
     * doit suivre.
     */
    draw(items, viewer, seats, passes = 0) {
        this.seats = seats;
        this.host.hidden = false;
        this.veil(true);

        // task-177 — la clef porte aussi les CHOIX : un item Pending gagne sa cible pendant qu'il
        // attend (355.8), et la puce doit suivre (`#les-choix-en-puces`).
        const keys = items.map(
            (item) => `${item.instanceId}|${item.status}|${item.suspended?.remaining ?? ''}|${JSON.stringify(item.choices ?? {})}`,
        );
        keys.push(`passes:${passes}`);

        if (this.rendered === null || keys.join('\n') !== this.rendered.join('\n')) {
            this.rendered = keys;
            this.host.replaceChildren(
                head(passes),
                ...displayOrder(items).map((row) => this.entry(row, seats)),
            );
        }

        // Les lignes sont dans l'ordre AFFICHÉ, donc on retrouve la face par l'exemplaire et jamais
        // par un index : depuis la tranche 8, la liste est inversée et une capacité n'a pas de
        // face — deux raisons pour lesquelles « la n-ième face est celle du n-ième item » a cessé
        // d'être vrai.
        for (const item of items) {
            this.mark(this.faceOf(item.instanceId), item, viewer);
        }
    }

    /**
     * Le voile de §12.13 — il ne couvre que l'aire de jeu, et il ne prend AUCUN clic.
     *
     * Voir `#la-surimpression-entiere` : la 5.3 l'avait laissé masqué parce qu'à `z-index: 29` sur
     * toute l'aire il volait les clics des runes qu'un paiement demande précisément de taper. Le
     * `pointer-events: none` de `rb-bd-chain.css` a réglé ça une fois pour toutes — ce module se
     * contente donc de le montrer et de le cacher avec la Chain (330.1).
     */
    veil(shown) {
        const node = this.board.querySelector('[data-chain-veil]');

        if (node !== null) {
            node.hidden = !shown;
        }
    }

    /** Le nom qu'un nœud du plateau porte pour cette instance, ou l'instance elle-même. */
    nameOfInstance(instanceId) {
        // 355.9.a — un JOUEUR désigné (`player:{siège}`) se nomme par son siège servi.
        const seat = /^player:(\d+)$/.exec(instanceId)?.[1] ?? null;
        if (seat !== null) {
            return seatName(this.seats ?? [], Number(seat));
        }

        for (const node of this.board.querySelectorAll('[data-instance-id]')) {
            if (node.dataset.instanceId === instanceId && node.dataset.cardName) {
                return node.dataset.cardName;
            }
        }

        return instanceId;
    }

    /** Le nom d'une Location : `base`, ou le Battlefield que la case nomme. */
    nameOfPlace(location) {
        if (location === 'base') {
            return 'Base';
        }
        const index = /^battlefield:(\d+)$/.exec(location)?.[1] ?? null;
        const field = index === null ? null : this.board.querySelector(`[data-battlefield="${index}"]`);

        return field?.dataset.battlefieldName ?? location;
    }

    /**
     * <a id="survoler-un-item"></a>
     * Survoler un item marque sa SOURCE (`.fx-source`, §12.13 : elle explique) et ses CIBLES
     * (`.fx-chain-target`) sur le plateau. Une classe à elle pour les cibles et non `.fx-target`,
     * que la désignation pose et retire : le survol n'a pas le droit d'effacer une question ouverte.
     */
    highlight(source, targets) {
        for (const node of this.board.querySelectorAll('[data-chain-hover]')) {
            node.classList.remove('fx-chain-source', 'fx-chain-target');
            delete node.dataset.chainHover;
        }

        for (const node of this.board.querySelectorAll('[data-instance-id]')) {
            if (node.closest('[data-chain]') !== null) {
                continue;
            }
            const id = node.dataset.instanceId;
            if (id === source || targets.includes(id)) {
                node.classList.add(id === source ? 'fx-chain-source' : 'fx-chain-target');
                node.dataset.chainHover = '';
            }
        }
    }

    /** La face d'un exemplaire dans l'hôte, ou `null` — une capacité n'en a pas. */
    faceOf(instanceId) {
        for (const node of this.host.querySelectorAll('.rb-bd__face')) {
            if (node.dataset.instanceId === instanceId) {
                return node;
            }
        }

        return null;
    }

    /**
     * Un item : son ordinal, ce qu'il est, et son ou ses mots d'état.
     *
     * La grille de `.rb-chain__item` est `auto 1fr` (section 30.1) : l'ordinal en colonne 1,
     * l'identité en colonne 2, et les lignes d'état s'y rangent dessous — le thème leur pose
     * `grid-column: 2`, donc elles s'alignent sur l'identité sans qu'on l'écrive ici.
     *
     * @param   {{item: object, ordinal: number, next: boolean}} row
     * @returns {HTMLElement}
     */
    entry({ item, ordinal, next }, seats) {
        const node = document.createElement('div');
        const status = stateOf(item);
        const suspended = suspendedOf(item);

        // `is-next` est le SOMMET, donc le plus récent — la 340.1 résout de là. `is-pending` et
        // `is-final` viennent du STATUT servi et jamais d'une déduction (UX §38).
        node.className = `rb-chain__item ${item.status === PENDING ? 'is-pending' : 'is-final'}`
            + (next ? ' is-next' : '');

        node.append(span('rb-chain__ord', String(ordinal)), this.identity(item, seats));

        // ⚖️ n°12 (task-177) — ce que l'item a choisi, en puces (`#les-choix-en-puces`).
        const chips = choiceChips(item.choices, (id) => this.nameOfInstance(id), (id) => this.nameOfPlace(id));
        if (chips.length > 0) {
            const row = document.createElement('div');
            row.className = 'rb-chain__choices';
            row.append(...chips.map((chip) => {
                const node = span('rb-chain__choice', '');
                node.dataset.choice = chip.key;
                node.append(span('rb-chain__choice-k', chip.label), ' ', chip.value);

                return node;
            }));
            node.append(row);
        }
        node.append(state(status.word, status.rule));

        // Au survol, la source et les cibles se marquent SUR LE PLATEAU (`#survoler-un-item`).
        const targets = chips.flatMap((chip) => chip.targets);
        const source = item.source?.instanceId ?? null;
        node.addEventListener('pointerenter', () => this.highlight(source, targets));
        node.addEventListener('pointerleave', () => this.highlight(null, []));

        if (suspended !== null) {
            // Une SECONDE ligne et pas un mot qui remplacerait le premier : les deux faits sont
            // vrais en même temps (`#la-resolution-arretee`).
            node.append(state(suspended.word, suspended.rule));
        }

        return node;
    }

    /**
     * Ce qu'est cet item : sa face quand il en a une, son nom, et son contrôleur.
     *
     * La face vient de `cards.js face(card)`, la même fabrique que la main et le plateau — donc
     * `data-instance-id`, `data-card-id`, `data-card-name` et la touche `I` (`preview.js`) marchent
     * sans une ligne. Une capacité (400) n'a pas de carte : sa ligne dit sa sorte, ce qui est tout
     * ce que la projection sait d'elle.
     */
    identity(item, seats) {
        const node = document.createElement('div');
        const kind = Object.hasOwn(KINDS, item.kind) ? KINDS[item.kind] : item.kind;

        if (CARD_KINDS.has(item.kind)) {
            const card = face(item.card);

            if (item.status === PENDING) {
                // C4 — les scanlines portent l'état tant que la carte attend son paiement, et le
                // décalage joue UNE fois : il part à l'insertion du nœud, et le nœud n'est plus
                // recréé tant que le statut ne change pas. Un item FINALIZED ne le porte pas : il
                // n'attend aucun paiement, et le poser dirait deux choses avec un seul signe.
                card.classList.add('fx-glitch');
            }

            node.append(card);
        }

        node.append(
            // Le nom de la carte, ou celui de la SOURCE quand l'item est une capacité — la sorte
            // n'est plus le repli que du cas où le serveur ne nomme ni l'une ni l'autre
            // (`#le-nom-dune-capacite`).
            span('rb-chain__name', nameOf(item, capitalise(kind))),
            span('rb-chain__by', `${seatName(seats, item.controller)} · ${kind}`),
        );

        return node;
    }

    /**
     * La marque du geste — posée sur un item **Pending** dont le spectateur est le contrôleur, et
     * sur lui seul.
     *
     * Ce n'est pas la 337.1 appliquée à l'écran : c'est le même rendu que `data-rune-gesture`, où
     * « la Base de l'adversaire n'a aucune attente pour le spectateur ». Un compte sans siège voit
     * la carte (108.1.b) et ne la reprend pas.
     *
     * **Un FINALIZED n'est jamais marqué, même pour son contrôleur** (sous-tranche 5.4) : il n'y a
     * plus d'acte de jeu à défaire (358.5), et le moteur répondrait `nothing_to_withdraw`. Marquer
     * ici promettrait un geste que la règle a déjà consommé.
     */
    mark(node, item, viewer) {
        if (node === null) {
            return;
        }

        const { word, rule } = stateOf(item);
        // La MÊME lecture que la ligne (`#le-nom-dune-capacite`) : une capacité n'atteint jamais ce
        // point (`faceOf()` rend `null`, pas de face), mais deux façons de nommer une carte
        // finiraient par diverger — ici la phrase accessible, là le texte visible.
        const name = nameOf(item, 'Carte');

        if (!withdrawable(item, viewer)) {
            node.removeAttribute('data-unplay');
            node.removeAttribute('data-unplay-armed');
            node.removeAttribute('tabindex');
            node.removeAttribute('title');
            node.setAttribute('aria-label', `${name} — ${word.toLowerCase()} (${rule})`);

            return;
        }

        // `data-unplay` reste POSÉ bien que ce module ne le lise plus (task-32) : il dit qu'une
        // reprise est ouverte sur cette face, et c'est ce que le parcours e2e interroge pour savoir
        // que la carte Pending est bien celle du contrôleur. L'identifiant qu'il porte est composé
        // par la même fonction que le menu appelle, donc les deux ne peuvent pas diverger.
        node.dataset.unplay = unplayActionId(item.instanceId);
        // Focalisable SANS `role` — voir « [le clavier](#le-clavier) ». `role="button"` promettrait
        // une activation à Entrée/Espace que rien ne fournit ; `Menu` y ouvre le menu contextuel,
        // qui porte l'entrée « Reprendre la carte » (444.2.a).
        node.tabIndex = 0;
        node.title = HINT.idle;
        node.setAttribute('aria-label', `${name} — ${HINT.idle}`);
    }

    /* ---- Les gestes ---------------------------------------------------------- */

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

/**
 * La tête : ce que c'est, et dans quel sens ça résout.
 *
 * « résout du haut » est écrit **en toutes lettres** parce que §12.13 refuse la flèche seule : elle
 * se lit aussi bien « A puis B » que « B nourrit A », et la 340.1 n'a qu'une réponse.
 */
function head(passes = 0) {
    const node = document.createElement('div');
    node.className = 'rb-chain__head';
    // 339.1 (task-177) — combien ont passé d'affilée : ce qui dit que la résolution est proche.
    const title = passes > 0 ? `${HEAD.title} · ${passes} passe${passes > 1 ? 's' : ''}` : HEAD.title;
    node.append(span('', title), span('rb-chain__order', HEAD.order));

    return node;
}

/**
 * Une ligne d'état : le MOT (§17 — la forme ne porte pas seule) et sa puce de règle.
 *
 * Un `<span>` et non un `<p>`, et c'est la CONFRONTATION à `/design/board-kit.html` qui l'a
 * corrigé : l'épreuve met `.rb-chain__state` dans l'item, en `<span>`. La 5.3 en avait fait un
 * paragraphe direct de `.rb-chain`, faute d'item où le poser — d'où une règle de marge dans
 * `rb-bd-chain.css` qui n'a plus lieu d'être.
 */
function state(word, rule) {
    const node = document.createElement('span');
    node.className = 'rb-chain__state';
    node.append(word, ' ', span('rb-ruleref', rule));

    return node;
}

/** Le nom de repli d'une capacité : sa sorte, avec une majuscule — jamais son `instanceId`. */
function capitalise(word) {
    return word.charAt(0).toUpperCase() + word.slice(1);
}
