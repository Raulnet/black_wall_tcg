/*
 * ORDONNER DES DÉCLENCHEMENTS SIMULTANÉS (382, et la 383.3.d qui en est la sous-règle) — le geste
 * HUMAIN que la tranche 2b de la task-40 avait nommé et laissé ouvert.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Celui-ci est le dernier des neuf genres d'attente à recevoir sa porte humaine, et
 * c'est le SEUL dont la réponse soit une **permutation** plutôt qu'une désignation.
 *
 * ```
 * 383.3.d. If a player has multiple Abilities triggering at the same time, the player that
 *          controls the Abilities selects the order to place them on the Chain.
 * ```
 *
 * <a id="la-question-est-servie"></a>
 * ## Il n'énumère RIEN — `awaiting.detail` porte la question
 *
 * L'attente `order_triggers` sert une clef et une seule (tranche 2b,
 * `RiftboundSessionProjection` `#detail-d-ordre`) :
 *
 * | Clef | Ce qu'elle dit | Ce que ce module en fait |
 * |---|---|---|
 * | `triggers[].rank` | le rang **dans le lot**, celui que `POST /action` vérifiera | il entre dans l'identifiant composé |
 * | `triggers[].source` | la carte qui PORTE la capacité (`{instanceId, cardId, name, location}`) | il la nomme et l'illustre |
 * | `triggers[].event` | le fait qui l'a fait partir (`combat_won`, `permanent_killed`, …) | il l'imprime, sans le traduire |
 * | `triggers[].abilityIndex` + `section` | l'adresse de la capacité dans son artefact | il les imprime ensemble, jamais l'un sans l'autre |
 *
 * **Le rang est SERVI et jamais compté par l'écran** — c'est la puce que `#detail-d-ordre` écrit
 * mot pour mot, et c'est ce qui rend cette liste réordonnable sans danger : la position d'un item
 * dans le DOM est une position d'**affichage**, le `rank` est une position de **règle**, et les
 * confondre ferait envoyer un ordre que le joueur n'a pas donné dès le premier glissement.
 *
 * **Deux entrées peuvent porter la même carte, et même la même instance** : la 808.2.a décrit deux
 * Deathknell d'un **même permanent**. C'est précisément pourquoi le moteur clefe par rang et non
 * par `instanceId`, et pourquoi ce module ne déduplique rien.
 *
 * <a id="le-numero-est-l-ordre-de-resolution"></a>
 * ## ⚠️ LA LISTE EST EN ORDRE DE RÉSOLUTION, ET L'IDENTIFIANT EST EN ORDRE DE PLACEMENT
 *
 * C'est la seule chose de ce fichier qui ne se lise pas d'un coup d'œil, et elle vient de deux
 * règles qui tirent en sens contraire :
 *
 *  - la **383.3.d** fait choisir « *the order to **place them on the Chain*** » — un ordre de POSE,
 *    et c'est ce que `order:{rangs}` porte (`RiftboundOrderTriggersActions` `#forme`) ;
 *  - la **340.1** résout la Chain du plus **récent** au plus ancien — donc le premier posé résout
 *    en DERNIER (`OfferOrderPolicy` `#pire-cas` le dit d'une machine : « elle ordonne à l'envers
 *    aussi souvent qu'à l'endroit »).
 *
 * Deux lectures étaient possibles et une seule est tenable. Afficher l'ordre de POSE aurait été
 * littéral — la liste *serait* l'identifiant — et aurait produit un écran qui se contredit avec le
 * suivant : la surimpression de la Chain affiche déjà la pile **à l'envers** et écrit « résout du
 * haut » (§12.13, `chain.js` `#la-surimpression-entiere`), donc un joueur qui vient d'ordonner
 * verrait son premier item passer en bas une seconde plus tard, sans qu'un mot le prévienne. Et le
 * thème a tranché avant nous : le commentaire de `.rb-order__n` (section 30.7) dit
 * « *le numéro est l'ordre de RÉSOLUTION, pas un rang de liste : il se relit dans la chaîne* ».
 *
 * **L'inversion est donc explicite, nommée, et éprouvée dans les deux sens** — `orderActionId()`
 * ci-dessous, et `tests/js/unit/session-order-triggers.test.js`. Ce n'est pas une règle calculée
 * dans le navigateur : c'est la même convention d'affichage que `chain.js` applique déjà à la même
 * 340.1, et le panneau l'écrit **en toutes lettres** au lieu de la supposer comprise, ce que
 * §12.13 exige des flèches pour exactement ce motif.
 *
 * <a id="ce-quil-ne-fait-pas"></a>
 * ## Ce qu'il ne fait pas
 *
 *  - **il n'énumère pas les ordres.** Le moteur en offre N! bornés à `MAX_ORDERED = 3`
 *    (`RiftboundOrderTriggersActions` `#une-seule-action`) ; ce module compose **un** identifiant
 *    depuis la liste que le joueur vient de ranger, et `POST /action` en vérifie l'appartenance.
 *    Lire l'offre pour griser des permutations serait `legalActions` sous un autre nom ;
 *  - **il n'applique aucun plafond.** Un lot de quatre lève **côté moteur**, avant même que ce
 *    panneau s'ouvre : recopier `MAX_ORDERED` ici serait une règle de plus dans le navigateur, et
 *    une règle qui se tairait plutôt que de dire pourquoi. C'est la stance du plafond de la 117.1
 *    dans la modale de Mulligan (`mulligan.js`) ;
 *  - **il ne dit pas ce qu'une capacité FERA.** L'attente ne le porte pas, comme
 *    `RiftboundTargetActions` `#pas-la-carte` : ce qui est servi est le **fait** qui l'a fait
 *    partir, pas son effet. C'est la Chain qui montrera l'effet, un pas plus tard ;
 *  - **il ne trie pas, il ne déduplique pas, il n'ordonne pas par défaut.** L'ordre d'ouverture est
 *    celui du serveur, c'est-à-dire l'ordre de l'offre — celui que le moteur prenait seul avant la
 *    tranche 2b (`#l-ordre-de-l-offre-est-l-aveu`). Le joueur part donc de l'aveu et le change s'il
 *    veut, ce qui est la seule position neutre ;
 *  - **il ne lit pas `legalActions`** — le champ n'est plus servi, et pas une ligne de ce dossier
 *    ne le nomme.
 *
 * <a id="les-boutons-et-pas-le-glisser"></a>
 * ## Les BOUTONS, et pas de poignée de glissement
 *
 * Le thème porte `.rb-order__grip` (`cursor: grab`) à côté de `.rb-order__btn`, et son propre
 * commentaire dit lequel est le chemin principal : « *RFT-UX-006 : toute action au glisser doit
 * avoir une alternative. Ici les BOUTONS sont le chemin principal et le glisser l'option — l'inverse
 * rendrait l'ordre des déclenchements inaccessible au clavier* ».
 *
 * Ce module rend donc les boutons et **PAS la poignée**. Une poignée dessinée sans gestionnaire
 * serait un `cursor: grab` qui promet un glissement que personne n'écoute — exactement ce que
 * `target.js claim()` refuse pour `role="button"` (« la promesse et le gestionnaire arrivent
 * ensemble ou pas du tout »). Le glisser reste écrivable le jour où quelqu'un le voudra ; il n'est
 * pas nécessaire, et l'option d'un chemin déjà complet n'est pas une dette.
 *
 * <a id="aucune-touche-nouvelle"></a>
 * ## Aucune touche nouvelle, donc aucune ligne de `#help-modal`
 *
 * `.rb-order__btn` sont des `<button>` : `Entrée` et `Espace` les activent déjà, ce qui est le
 * point 3 de la convention des touches (`src/Plugin/Riftbound/.agent/plateau.md#touches`) — on ne recharge pas de sens
 * une touche que le navigateur porte. C'est la stance de la modale de Mulligan, qui n'écrit aucun
 * `keydown` pour la même raison : un gestionnaire par-dessus ferait partir le geste **deux fois**
 * sur `Entrée`.
 *
 * **Et pas d'`Échap` non plus** : la 383.3.d ne rend pas l'ordre facultatif, donc il n'y a rien à
 * renoncer. Une porte de sortie ferait croire qu'on peut ne pas répondre, alors que le tour est
 * gelé tant que le lot n'a pas gagné la Chain.
 */

import { Outcome } from './api.js';
import { span } from './cards.js';

/** Le préfixe d'un ordre de placement — `RiftboundOrderTriggersActions::ORDER`. */
export const ORDER = 'order';

/**
 * `order:1,0` — la grammaire de `declared:0,2` (117.1) et non celle de `target:` ou de `choice:`.
 *
 * **L'argument est l'ordre de RÉSOLUTION** — ce que le joueur vient de ranger de haut en bas — et
 * la fonction rend l'ordre de **placement**, c'est-à-dire son inverse (340.1,
 * « [le numéro est l'ordre de résolution](#le-numero-est-l-ordre-de-resolution) »).
 *
 * Trois choses qu'elle fait, et aucune n'est une règle du jeu :
 *
 *  1. **elle inverse**, et c'est la seule conversion de ce fichier. Elle est ici plutôt qu'au
 *     rendu pour qu'un test puisse la lire dans les deux sens sans navigateur ;
 *  2. **elle ne trie pas et ne déduplique pas.** `declaredId()` fait les deux parce que
 *     `forHandSize()` n'énumère que des positions croissantes ; ici l'ORDRE **est** la réponse,
 *     donc le trier la détruirait — et un rang répété (`order:0,0`) est une réponse que le moteur
 *     refuse déjà en nommant sa règle, ce qui vaut mieux qu'un silence d'ici ;
 *  3. **elle REFUSE ce qui n'est pas un rang**, bruyamment, comme `declaredId()` : un rang non
 *     entier ne peut venir que d'un défaut de ce fichier — jamais d'un joueur — et composer
 *     `order:NaN` l'enverrait au serveur sous la forme d'un refus dont personne ne saurait qu'il
 *     vient d'ici.
 *
 * @param   {Iterable<number>} resolutionOrder les rangs servis, du premier à résoudre au dernier
 * @returns {string}
 */
export function orderActionId(resolutionOrder) {
    const ranks = [...resolutionOrder];

    for (const rank of ranks) {
        if (!Number.isInteger(rank) || rank < 0) {
            throw new TypeError(`Rang de déclenchement invalide : ${String(rank)} (defaut de session/order-triggers.js).`);
        }
    }

    // 340.1 — le premier à résoudre est le DERNIER posé. L'inversion est le geste entier.
    return `${ORDER}:${ranks.reverse().join(',')}`;
}

/**
 * À qui cette question s'adresse — ou `null` quand elle ne s'adresse pas à celui qui regarde.
 *
 * Le montage de `mulliganTarget()`, à une différence près qui vient d'une règle : `detail` est
 * servi aux **deux** sièges (328 — ce qui a déclenché est public), donc l'adversaire *voit* la
 * question dans la ligne d'attente. Ce qu'il ne doit pas avoir, c'est le **panneau** : on ne répond
 * pas à la place d'un autre siège, et le moteur refuserait de toute façon (337.1).
 *
 * **Un lot de moins de deux rend `null`** : la 383.3.d dit « *multiple Abilities* », et le moteur
 * n'ouvre pas l'attente sous deux (`forBatch()` rend `[]`). Le voir ici serait un défaut de
 * payload, et ouvrir un panneau à une entrée offrirait un « ordre » qui n'en est pas un — même
 * arbitrage que la 355.10.d.2 sur une cible unique.
 *
 * @param   {?object} projection
 * @returns {?{triggers: Array<object>}}
 */
export function orderTarget(projection) {
    const awaiting = projection?.awaiting ?? null;
    if (awaiting?.kind !== 'order_triggers' || typeof awaiting.seat !== 'number') {
        return null;
    }

    if (awaiting.seat !== projection.viewerSeat) {
        return null;
    }

    const triggers = awaiting.detail?.triggers ?? null;
    if (!Array.isArray(triggers) || triggers.length < 2) {
        return null;
    }

    return { triggers };
}

/**
 * Ce qu'une entrée DIT — le fait, puis l'adresse de la capacité dans son artefact.
 *
 * **Les identifiants sont imprimés et jamais traduits**, la doctrine de `translate.js` : `event`
 * vaut `combat_won` ou `permanent_killed`, ce sont les mots que `GameEvent` porte et que
 * `riftbound:effects:coverage` compte, donc ceux qu'un joueur peut chercher. Leur inventer un
 * synonyme d'écran romprait le seul fil entre ce qu'il lit et ce que le dépôt mesure.
 *
 * **`abilityIndex` ne s'écrit JAMAIS seul** : l'artefact porte deux listes de capacités depuis le
 * schéma CardAst 2.151, donc un rang seul a cessé d'être une adresse — c'est la leçon que
 * `ChainItem::$sourceAbilitySection` (schéma 1.22) a payée, et l'écran ne doit pas la reperdre.
 * `rules_text` et `effect_text` (136) sont donc écrits avec.
 *
 * @param   {?{event?: ?string, abilityIndex?: ?number, section?: ?string}} trigger
 * @returns {string}
 */
export function triggerLabel(trigger) {
    const parts = [];
    const event = trigger?.event ?? null;
    if (typeof event === 'string' && event !== '') {
        parts.push(event);
    }

    const index = trigger?.abilityIndex;
    const section = trigger?.section ?? null;
    if (Number.isInteger(index) && typeof section === 'string' && section !== '') {
        // Le rang brut du moteur, pas un « +1 » d'affichage : c'est une ADRESSE dans un artefact
        // et non une position qu'on lit à voix haute, à l'inverse du `stepIndex` d'un ciblage
        // (`translate.js` `#pourquoi-le-rang`).
        parts.push(`${section}[${index}]`);
    }

    return parts.join(' · ');
}

export class OrderTriggers {
    /**
     * @param {HTMLElement} host    `[data-order-triggers]`, servi vide et masqué par le gabarit,
     *                              avec sa `data-action-url` — une route se construit avec `path()`,
     *                              jamais en concaténant une chaîne côté navigateur
     * @param {object}   options
     * @param {object}   options.channel le canal de Commands d'`api.js` : **le seul chemin HTTP** de
     *                              cet écran, donc le seul endroit où vit le garde du double envoi
     * @param {Function} options.resume ce que l'écran fait d'une réponse acceptée — redemander des
     *                              pas, ce qui relit l'état et referme le panneau au passage
     */
    constructor(host, { channel, resume }) {
        this.host = host;
        this.channel = channel;
        this.resume = resume;
        /* L'ordre de RÉSOLUTION en cours de composition — une liste de rangs SERVIS, jamais des
           positions de DOM (`#la-question-est-servie`). */
        this.ranks = [];
        /* Le lot qu'on ordonne, clefé par rang : de quoi redessiner sans relire le DOM. */
        this.byRank = new Map();
        /* Le rang de la décision en cours. Sans lui, un second lot garderait l'ordre du premier —
           des rangs qui désignent d'autres capacités. */
        this.key = null;
        /* Le rang de l'état qu'on a sous les yeux, retenu au rendu. Il part avec la Command, et
           c'est lui qui rend un `409` possible : un compteur local ne vieillirait jamais. */
        this.seq = null;
    }

    /**
     * Ouvrir, refermer, ou redessiner — d'après la projection du dernier état, et rien d'autre.
     *
     * Appelée à **chaque** état rendu, comme le plateau et la modale de Mulligan : une seule source,
     * un seul moment. Un module qui s'ouvrirait sur un événement à lui finirait par montrer une
     * question que l'état ne pose plus.
     *
     * @param {?{projection?: object}} data la charge utile de `GET /state`
     */
    render(data) {
        const projection = data?.projection ?? null;
        const target = orderTarget(projection);

        if (target === null) {
            return this.close();
        }

        const key = `${projection.seq}:${projection.awaiting.seat}`;
        if (this.key !== key) {
            this.key = key;
            // L'ordre d'ouverture est celui du SERVEUR — l'aveu, jamais un tri d'ici
            // (`#ce-quil-ne-fait-pas`).
            this.ranks = target.triggers.map((trigger) => trigger.rank);
            this.byRank = new Map(target.triggers.map((trigger) => [trigger.rank, trigger]));
        }
        this.seq = projection.seq;

        this.host.hidden = false;
        this.host.replaceChildren(this.panel());
        // Le focus entre dans le panneau : au clavier, la décision doit être atteignable sans avoir
        // à parcourir tout le plateau qu'elle recouvre.
        this.host.querySelector('.rb-order__btn:not(:disabled)')?.focus();

        return undefined;
    }

    /** Refermer, et **oublier** — l'ordre d'un lot passé ne désigne plus rien. */
    close() {
        this.host.hidden = true;
        this.host.replaceChildren();
        this.ranks = [];
        this.byRank = new Map();
        this.key = null;
        this.seq = null;
    }

    /* ---- Le panneau ---------------------------------------------------------- */

    /**
     * L'overlay et son panneau — `.rb-setup` / `.rb-setup__panel`, **du thème**, et la seule chose
     * de ce module qui soit un emprunt plutôt qu'un usage.
     *
     * La section 30.7 donne la LISTE (`.rb-order*`) et pas son contenant ; la section 30.6 est dans
     * le même cas pour la modale de paiement (`.rb-pay__*` sans conteneur). Le seul overlay du thème
     * est celui de la mise en place (§12.11, section 28), dont la règle énoncée — « **UNE MODALE PAR
     * DÉCISION**, jamais par étape » — vaut mot pour mot ici : la 383.3.d est une décision, et elle
     * gèle le tour tant qu'elle n'a pas de réponse (rien n'est sur la Chain, personne d'autre ne
     * peut agir). Ce sont deux règles génériques — un fond fixe et une boîte bordée —, aucune ne
     * porte de mise en place. La remontée au design est écrite avec (`.agent/plateau.md`).
     */
    panel() {
        const overlay = document.createElement('div');
        overlay.className = 'rb-setup';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-label', 'Ordre des déclenchements');

        const panel = document.createElement('div');
        panel.className = 'rb-setup__panel';
        panel.dataset.orderPanel = '';
        panel.append(head(), lead(), this.list(), this.foot(), notice());
        overlay.append(panel);

        return overlay;
    }

    /**
     * La liste réordonnable — section 30.7, de haut en bas dans l'ordre de RÉSOLUTION.
     *
     * **Une `<ol>` et non une suite de `<div>`** : c'est un ordre, et un lecteur d'écran doit
     * annoncer « 2 sur 3 » sans qu'on le lui écrive. `.list-unstyled` est la classe **Bootstrap**
     * qui retire la puce native — le thème n'a aucun reset de liste, donc sans elle chaque entrée
     * porterait DEUX numéros, celui du navigateur et le `.rb-order__n` du thème. Une utilitaire
     * plutôt qu'une règle dans `app.css`, ce que `.agent/frontend.md` demande dans cet ordre.
     */
    list() {
        const node = document.createElement('ol');
        node.className = 'rb-order list-unstyled';
        node.dataset.orderList = '';
        node.append(...this.ranks.map((rank, position) => this.item(rank, position)));

        return node;
    }

    /**
     * Une capacité du lot — son rang de résolution, la carte qui la porte, et les deux boutons.
     *
     * `data-rank` porte le rang SERVI et non la position : c'est lui qui compose, et c'est ce qui
     * permet à un parcours e2e de vérifier l'ordre sans compter des nœuds.
     *
     * <a id="pas-d-illustration"></a>
     * **Aucune illustration**, à la différence de la modale de Mulligan : `image()` rend une
     * `.rb-bd__img` en `width: 100%; height: 100%`, dimensionnée par la face qui la porte
     * (`.rb-bd__face`) — dans la colonne `1fr` d'un `.rb-order__item`, qui n'a aucune hauteur, elle
     * s'étirerait ou s'effondrerait. La redimensionner demanderait une règle de plus dans
     * `app.css`, c'est-à-dire d'inventer une variante de composant que le thème n'a pas ; le nom et
     * la location suffisent à désigner la carte, et le design tranchera s'il veut une vignette.
     */
    item(rank, position) {
        const trigger = this.byRank.get(rank) ?? {};
        const source = trigger.source ?? {};
        const name = source.name ?? source.cardId ?? 'cette capacité';

        const node = document.createElement('li');
        node.className = 'rb-order__item';
        node.dataset.rank = String(rank);

        // Le numéro est l'ordre de RÉSOLUTION (section 30.7), donc la position dans CETTE liste et
        // non le rang du moteur — les deux ne coïncident que sur l'ordre d'ouverture.
        node.append(span('rb-order__n', String(position + 1)));

        const body = document.createElement('div');
        body.dataset.orderSource = '';
        body.append(span('d-block', name));
        const label = triggerLabel(trigger);
        if (label !== '') {
            // La location vient AVEC le reste : une capacité ne bouge pas sa source (400), donc
            // « où elle est » est ce qui distingue deux exemplaires de la même carte à l'écran —
            // et deux exemplaires est le cas courant d'un lot (`#la-question-est-servie`).
            const where = source.location ?? null;
            const text = typeof where === 'string' && where !== '' ? `${label} · ${where}` : label;
            body.append(span('rb-label text-body-secondary d-block', text));
        }
        node.append(body);

        node.append(this.buttons(position, name));

        return node;
    }

    /**
     * Monter et descendre — le chemin principal (RFT-UX-006), et le seul (`#les-boutons-et-pas-le-glisser`).
     *
     * Les extrémités sont **éteintes** et non masquées : un bouton qui disparaît fait sauter la mise
     * en page à chaque déplacement, et le focus avec lui. Ce n'est pas une légalité calculée — le
     * moteur n'a aucun avis sur le haut d'une liste —, c'est la borne d'un tableau.
     */
    buttons(position, name) {
        const node = document.createElement('div');
        node.className = 'rb-order__btns';

        node.append(
            this.moveButton(position, -1, `Faire résoudre ${name} plus tôt`, '▲'),
            this.moveButton(position, 1, `Faire résoudre ${name} plus tard`, '▼'),
        );

        return node;
    }

    moveButton(position, delta, hint, glyph) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'rb-order__btn';
        button.dataset.orderMove = delta < 0 ? 'up' : 'down';
        button.disabled = position + delta < 0 || position + delta >= this.ranks.length;
        button.title = hint;
        button.setAttribute('aria-label', hint);

        // Le glyphe est décoratif : l'étiquette accessible porte la phrase entière, et un lecteur
        // d'écran qui annoncerait « triangle pointant vers le haut » ne dirait rien de la 340.1.
        const mark = span('', glyph);
        mark.setAttribute('aria-hidden', 'true');
        button.append(mark);

        button.addEventListener('click', () => this.swap(position, position + delta));

        return button;
    }

    /**
     * Échanger deux entrées, et **redessiner la liste seule**.
     *
     * Le redessin est ciblé, comme le pied de la modale de Mulligan : réécrire le panneau entier
     * perdrait le focus sur le bouton qu'on vient d'activer, ce qui rend le réordonnancement au
     * clavier inutilisable au deuxième geste. Le focus est **suivi** — il part avec l'entrée qui
     * bouge, sinon la troisième pression tomberait sur une autre capacité que celle qu'on déplace.
     */
    swap(from, to) {
        if (to < 0 || to >= this.ranks.length) {
            return;
        }

        const moved = this.host.querySelector('[data-order-move]:focus')?.dataset.orderMove ?? null;
        [this.ranks[from], this.ranks[to]] = [this.ranks[to], this.ranks[from]];

        const list = this.host.querySelector('[data-order-list]');
        list?.replaceWith(this.list());
        this.refreshFoot();

        if (moved !== null) {
            const selector = `.rb-order__item:nth-child(${to + 1}) [data-order-move="${moved}"]`;
            const next = this.host.querySelector(selector);
            // Éteint aux extrémités : le focus va sur l'autre bouton de la MÊME entrée plutôt que
            // de retomber sur le `body`, où plus rien ne se répète.
            (next?.disabled === false ? next : this.host.querySelector(`.rb-order__item:nth-child(${to + 1}) [data-order-move]:not(:disabled)`))?.focus();
        }
    }

    /**
     * Le geste, et ce qu'il va envoyer **écrit à côté**.
     *
     * L'identifiant composé est affiché tel quel, comme la modale de Mulligan affiche son compteur :
     * ce n'est pas de la mise au point mais la seule façon de rendre l'inversion de la 340.1
     * vérifiable par le joueur qui la lit (`#le-numero-est-l-ordre-de-resolution`).
     */
    foot() {
        const node = document.createElement('div');
        node.className = 'rb-setup__foot';
        node.dataset.orderFoot = '';

        const send = document.createElement('button');
        send.type = 'button';
        send.className = 'btn btn-primary';
        send.dataset.orderSend = '';
        send.textContent = 'Placer dans cet ordre';
        send.addEventListener('click', () => this.submit());

        node.append(send, span('rb-order__id rb-label text-body-secondary', ''), span('rb-ruleref', '383.3.d'));
        this.refreshFoot(node);

        return node;
    }

    refreshFoot(host = null) {
        const foot = host ?? this.host.querySelector('[data-order-foot]');
        const label = foot?.querySelector('.rb-order__id') ?? null;
        if (label !== null) {
            label.textContent = orderActionId(this.ranks);
        }
    }

    /* ---- L'envoi ------------------------------------------------------------- */

    /**
     * `POST /api/sessions/{id}/action` avec `{seq, actionId}`, et les quatre conduites d'`api.js`.
     *
     * **Le refus s'affiche DANS le panneau**, pour la raison de la modale de Mulligan : `.rb-setup`
     * est un `position: fixed; inset: 0; z-index: 1080` qui recouvre la page, et une décision de
     * FORME se corrige là où on la lit (§14.2). Le panneau **reste ouvert et garde son ordre** : un
     * refus ne change aucun état, donc `seq` n'a pas bougé et rien n'est redessiné — c'est ce qui
     * permet de corriger plutôt que de refaire.
     */
    async submit() {
        if (this.seq === null) {
            return undefined;
        }

        const result = await this.channel.action(this.host.dataset.actionUrl, this.seq, orderActionId(this.ranks));

        if (result.outcome === Outcome.Accepted || result.outcome === Outcome.Stale) {
            // `409` — l'écran était en retard d'un état. Silencieux, comme partout dans ce dossier :
            // `resume()` relit, et le panneau se rouvre sur le bon lot si la question tient encore.
            return this.resume();
        }

        if (result.outcome === Outcome.Dropped) {
            // Une Command est déjà en vol : c'est elle qui rendra la main.
            return undefined;
        }

        return this.notice(result);
    }

    /**
     * Le refus, avec son code fermé et sa règle **à côté** de la phrase — le montage du Mulligan.
     *
     * Le code est ce qu'on cherche (`action_not_offered`, dans `RefusalCode`), la phrase ce qu'on
     * lit, et le numéro dit *qui* a refusé : la 383.3.d ici, là où l'attente cite la 382.
     */
    notice(result) {
        const box = this.host.querySelector('[data-order-error]');
        if (box === null) {
            return undefined;
        }

        const children = [document.createTextNode(result.message ?? '')];
        if (result.code) {
            children.push(' ', span('rb-label text-body-secondary', `[${result.code}]`));
        }
        if (result.rule) {
            children.push(' ', span('rb-ruleref', result.rule));
        }

        box.replaceChildren(...children);
        box.hidden = false;

        return undefined;
    }
}

/* ---- Les morceaux de panneau qui ne dépendent que d'eux-mêmes ---------------- */

function head() {
    const node = document.createElement('div');
    node.className = 'rb-setup__head';
    const title = document.createElement('h2');
    title.className = 'rb-setup__title';
    title.textContent = 'Ordre des déclenchements';
    node.append(title, span('rb-ruleref', '382'));

    return node;
}

/**
 * L'inversion de la 340.1, **écrite en toutes lettres**.
 *
 * §12.13 refuse la flèche seule pour l'ordre de la Chain — « *elle se lit aussi bien « A puis B »
 * que « B nourrit A »* » — et le même argument vaut ici en plus fort : le joueur choisit un ordre
 * de POSE et lit un ordre de RÉSOLUTION, donc la phrase qui les relie est la seule chose qui
 * empêche de se tromper de sens. C'est le second endroit de cet écran où une phrase française porte
 * une règle plutôt qu'un identifiant, après le « Recyclées » du Mulligan, et pour la même raison :
 * elle décrit une **conséquence** que rien à l'écran ne montrera avant le pas suivant.
 */
function lead() {
    const node = document.createElement('p');
    node.className = 'rb-setup__lead';
    const strong = (content) => {
        const em = document.createElement('strong');
        em.textContent = content;

        return em;
    };

    node.append(
        document.createTextNode('Plusieurs de vos capacités partent en même temps : rangez-les. '),
        strong('En haut, celle qui résout en premier'),
        document.createTextNode(' — la Chain résout du plus récent au plus ancien, donc elle sera posée en dernier. '),
        span('rb-ruleref', '383.3.d'),
        document.createTextNode(' '),
        span('rb-ruleref', '340.1'),
    );

    return node;
}

/** La boîte de refus, servie vide et masquée : elle ne parle que quand le moteur a dit non. */
function notice() {
    const node = document.createElement('div');
    node.className = 'alert alert-danger mt-3 mb-0';
    node.setAttribute('role', 'alert');
    node.dataset.orderError = '';
    node.hidden = true;

    return node;
}
