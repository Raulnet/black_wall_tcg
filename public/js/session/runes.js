/*
 * TAPER UNE RUNE (164.2) — le premier geste de cet écran qui touche une RESSOURCE.
 *
 * Principe de la reprise (décision Raulnet, 2026-08-16) : **le JS rend et envoie un geste, il ne
 * décide rien.** Les tranches 2 et 3 avaient posé une décision de mise en place (117) puis une
 * décision de tour (305) ; celle-ci est la première qui produise de quoi PAYER, et c'est sur elle
 * que la tranche 5 s'appuiera — un joueur qui joue une carte tapera ses runes lui-même.
 *
 * <a id="la-regle"></a>
 * ## Les deux capacités que la 164.2 donne à toute rune de base
 *
 * ```
 * 164.2.   Basic Runes have the following two abilities:
 * 164.2.a. [Exhaust]: [Reaction] — Add 1 Energy
 * 164.2.b. Recycle this: [Reaction] — Add 1 Power  (164.2.b.1 : de son Domaine)
 * ```
 *
 * Ce sont des capacités `[Add]`, donc elles se résolvent **dès leur finalisation** et n'ouvrent
 * aucune fenêtre : 429.2, 429.2.a, 400.2 et 337.2 le disent quatre fois, et `Seal of Discord`
 * l'imprime sur la carte (« *Abilities that add resources can't be reacted to* »). Rien ne peut
 * donc arriver entre le clic et son effet — ce qui est aussi pourquoi ce geste peut exister
 * avant que la Chain ait un rendu.
 *
 * Une rune Recyclée retourne **sous** le Rune Deck (416.1.b, 416.5) ; le Rune Pool qu'elle a
 * rempli se vide à l'entrée en Main Phase (316.3) et à l'Expiration Step (317.2.d).
 *
 * <a id="les-annulations"></a>
 * ## Deux ANNULATIONS, qui ne sont pas des règles
 *
 * `add:ready:` et `add:takeback:` défont les deux gestes ci-dessus. **Aucune règle ne les
 * autorise** — 315.1.b redresse à l'Awaken Phase, et rien n'un-Recycle quoi que ce soit : elles
 * existent parce qu'un écran a des clics et qu'un clic peut être une erreur, et elles sont bornées
 * par la seule chose qui rend une erreur réversible — ce que la rune a produit doit être **encore
 * intact** dans le Rune Pool. `AddAbilities` `#undo` porte le raisonnement, et le refus qui va avec
 * (`added_resources_spent`). Le front n'en sait rien : il envoie, le moteur tranche.
 *
 * Une rune Recyclée alors qu'elle était **prête** reste *flottante* jusqu'à la fin du tour
 * (`Boardgame::$floatingRunes`) : elle existe encore, elle compte encore, et elle se reprend.
 *
 * <a id="les-gestes"></a>
 * ## Les quatre gestes — décidés par Raulnet, 2026-08-16
 *
 * | Geste | Ce qu'il envoie |
 * |---|---|
 * | clic gauche sur une rune PRÊTE de la Base du spectateur | `add:exhaust:{rune}` |
 * | clic gauche sur une rune COUCHÉE | `add:ready:{rune}` — l'annulation de la précédente |
 * | clic droit sur une rune (prête ou couchée) | `add:recycle:{rune}` |
 * | clic gauche sur l'icône de domaine des recyclées | `add:takeback:{une flottante de ce domaine}` |
 *
 * **Un seul clic gauche pour deux actions, et ce n'est pas le navigateur qui choisit** : une rune
 * est prête ou épuisée, jamais les deux, donc `exhaust` et `ready` ne sont jamais ouverts en même
 * temps. L'état lu est celui que la **projection** sert (`RiftboundBaseView`), pas une déduction —
 * le front imprime un champ, il ne calcule pas une légalité.
 *
 * <a id="ce-quil-ne-fait-pas"></a>
 * ## Ce qu'il ne fait pas — et c'est le critère de recette
 *
 *  - **il ne lit pas `legalActions`.** Pas une ligne de ce dossier ne nomme ce champ. L'ancien
 *    écran y *cherchait* son action, ce qui revenait à filtrer : une rune que le serveur n'offrait
 *    pas ne partait pas, donc le refus n'était jamais atteint et le joueur ne lisait jamais
 *    pourquoi. Ici l'identifiant est **composé** dans la grammaire du moteur
 *    (`RiftboundTurnActions::actionId()`), et le `422` s'affiche ;
 *  - **il ne regarde ni la phase, ni le tour, ni qui a la main.** Un geste hors de son tour part et
 *    revient en `not_your_seat` (316.5.b) dans la boîte du plateau. C'est le seul endroit où le
 *    joueur apprend *pourquoi*, et le lui cacher par un bouton éteint serait la règle appliquée
 *    dans le navigateur par la bande ;
 *  - **il ne touche pas les runes d'en face.** Ce n'est pas une règle qu'il applique mais un
 *    **rendu** : la Base de l'adversaire n'a aucune attente pour le spectateur, et `viewerSeat` est
 *    SERVI par le serveur (`RiftboundSessionProjection`) plutôt que deviné ;
 *  - **il ne touche pas les FLOTTANTES**, pour la même raison : la projection les sert dans une
 *    liste séparée de la Base, donc « celle-ci n'est plus sur le plateau » est un fait servi et non
 *    une conséquence de la 416.1.b que le navigateur aurait tirée. Elles sont dessinées, elles ne
 *    sont pas saisissables — l'icône de domaine est le bouton de leur reprise ;
 *  - **il ne repeint pas le plateau.** La réponse de `POST /action` porte pourtant une projection
 *    complète ; `GET /state` reste le seul chemin, comme pour la boucle, la modale et la 305.
 *
 * <a id="hors-tranche"></a>
 * **Nommé et NON fait : les permanents à `[Add]`.** `Seal of Discord` est un **Gear** qui lit
 * `[E]: [Reaction] — [Add] [Chaos]`, et 27 cartes du corpus portent cette forme : même règle
 * (429.2), même grammaire (`add:exhaust:{id}`), et le serveur les liste déjà — `RiftboundBaseView`
 * range dans `adds` les runes ET les permanents. Ce qui manque n'est donc pas le moteur mais la
 * décision d'affichage : ils vivent dans la case **Base** et pas dans la rangée des runes, un
 * `[Add]` de Gear n'a pas de Recycle, et leur donner le clic gauche sans leur donner leur propre
 * lecture de ressource ferait deux gestes qui se ressemblent pour deux choses différentes.
 *
 * <a id="le-clavier"></a>
 * ## Le clavier, et pourquoi la touche n'est pas choisie au goût
 *
 * Une carte de plateau est un `<div>` : contrairement aux `<button>` des tranches 2 et 3, elle
 * n'est ni focusable ni activable toute seule. Les runes du spectateur reçoivent donc
 * `tabindex="0"` et `role="button"` — le même montage que la case du Trash dans le gabarit — et ce
 * module écrit le `keydown` que ces deux attributs **promettent** ; ce n'est pas le gestionnaire en
 * double dont `turn.js` se protège, c'est ce qui manquerait sans lui.
 *
 * - **Entrée et Espace** épuisent ou redressent : c'est ce que `role="button"` annonce, et rien
 *   d'autre n'est à décider ;
 * - **la touche Menu contextuel** — et `Shift+F10`, que les navigateurs traitent comme son synonyme
 *   — recycle. Ce n'est pas une lettre choisie pour sa mnémonique : le geste souris **est** un clic
 *   droit, et la touche du clavier qui ouvre un menu contextuel est son nom au clavier. Une lettre
 *   (`R`) serait un raccourci que cet écran inventerait, et qui entrerait en collision avec le
 *   premier champ de saisie qu'on y posera.
 */

import { Outcome } from './api.js';
import { EXHAUSTED_TITLE } from './cards.js';
import { sideOf } from './translate.js';

/**
 * Le préfixe des actions portées par une carte du plateau qui **ajoute des ressources** —
 * `RiftboundTurnActions::ADD`.
 *
 * `add` et non `rune` : la 429.2 parle des capacités `[Add]`, et un Gear fait exactement la même
 * chose (`#hors-tranche`). Le préfixe a porté `rune` le temps d'un commit côté serveur, et c'était
 * déjà un nom faux.
 */
export const ADD = 'add';

/**
 * Les deux gestes qu'une rune reçoit. Vocabulaire **fermé** : un troisième ne s'ajoute qu'avec le
 * verbe du moteur qui va avec.
 */
export const Gesture = {
    /** Clic gauche, Entrée, Espace — épuiser (164.2.a) ou annuler l'épuisement. */
    Tap: 'tap',
    /** Clic droit, touche Menu contextuel — recycler (164.2.b). */
    Recycle: 'recycle',
};

/**
 * `add:{verbe}:{instance}` — la grammaire du moteur, mot pour mot.
 *
 * Elle est **composée** et non cherchée, pour la raison que `mulligan.js`
 * `#composer-nest-pas-decider` a écrite une fois pour tout ce dossier : chercher, c'est filtrer, et
 * un geste qui ne part pas parce qu'il n'a rien trouvé applique la règle par la bande sans jamais
 * laisser le moteur la dire. Ce qui reste de l'ancienne prudence tient en une phrase — la grammaire
 * est celle du serveur (`RiftboundTurnActions::actionId()`), pas une invention d'ici — et c'est ce
 * qui fait qu'un humain écrit dans `session_decisions` exactement ce qu'une politique CPU y écrit.
 *
 * @param {string} verb `exhaust`, `ready`, `recycle` ou `takeback`
 * @param {string} instanceId
 */
export function runeActionId(verb, instanceId) {
    return `${ADD}:${verb}:${instanceId}`;
}

/**
 * L'identifiant qu'un geste sur une rune envoie — ou `null` quand il n'y a pas de rune.
 *
 * **L'état décide du verbe, et l'état est SERVI.** `exhausted` vient de
 * `RiftboundBaseView::describe()`, qui le lit sur l'instance (415.1.a parle de CETTE rune-ci) ;
 * le navigateur n'en dérive rien, il choisit entre deux verbes que le serveur ouvre déjà l'un ou
 * l'autre — jamais les deux, une rune n'étant jamais prête et épuisée.
 *
 * Un geste hors du vocabulaire **lève**, comme `declaredId()` refuse une position non entière : ce
 * ne peut être qu'un défaut de ce fichier, et composer `add:undefined:` l'enverrait au serveur sous
 * la forme d'un refus dont personne ne saurait qu'il vient d'ici.
 *
 * @param   {string} gesture une valeur de `Gesture`
 * @param   {?{instanceId?: string, exhausted?: boolean}} rune la rune telle que la projection la sert
 * @returns {?string}
 */
export function runeAction(gesture, rune) {
    const verb = verbFor(gesture, rune);

    return typeof rune?.instanceId === 'string' ? runeActionId(verb, rune.instanceId) : null;
}

function verbFor(gesture, rune) {
    if (gesture === Gesture.Recycle) {
        return 'recycle';
    }

    if (gesture === Gesture.Tap) {
        return rune?.exhausted === true ? 'ready' : 'exhaust';
    }

    throw new TypeError(`Geste de rune inconnu : ${String(gesture)} (defaut de session/runes.js).`);
}

/**
 * La reprise que l'icône d'un domaine envoie — ou `null` quand ce domaine n'a aucune flottante.
 *
 * **L'icône ne connaît qu'un domaine, le moteur ne connaît que des instances**, et le pont est la
 * liste des flottantes que la projection sert au spectateur (`seats[i].floating`, avec le `domains`
 * du corpus). C'est la seule chose que cette fonction fait : traduire l'une dans l'autre.
 *
 * **La PREMIÈRE de ce domaine, et l'ordre est celui du serveur.** Ce n'est pas un choix de règle :
 * deux flottantes d'un même domaine rendent le même Power et sont interchangeables — reprendre
 * l'une ou l'autre remet la même rune sous le même Rune Deck et retire le même Power du pool.
 * Il n'y a donc rien à choisir, et prétendre le contraire demanderait une attente que le moteur
 * n'ouvre pas.
 *
 * `null` n'est pas un refus déguisé : sans flottante, l'icône **reste un compteur** et n'envoie
 * rien. C'est la seule chose de ce module qui ressemble à une décision, et c'en est une
 * d'affichage — un bouton dont le serveur n'a servi aucune cible n'a pas de cible à nommer, ce qui
 * est autre chose que « le serveur dirait non ».
 *
 * @param   {Array<{instanceId?: string, domains?: Array<string>}>} floating `seats[i].floating`
 * @param   {?string} domain le domaine de l'icône
 * @returns {?string}
 */
export function takebackAction(floating, domain) {
    if (typeof domain !== 'string' || domain === '') {
        return null;
    }

    // Une rune n'a qu'un domaine (163.2.a) et c'est le premier ; une carte que le corpus ne connaît
    // pas n'en a aucun, et elle ne correspond alors à aucune icône plutôt qu'à toutes.
    const rune = (floating ?? []).find((candidate) => candidate?.domains?.[0] === domain) ?? null;

    return typeof rune?.instanceId === 'string' ? runeActionId('takeback', rune.instanceId) : null;
}

/**
 * Les deux nombres de la case des compteurs : combien de runes sont couchées, sur combien.
 *
 * <a id="les-flottantes-comptent"></a>
 * **Les flottantes comptent des DEUX côtés de la barre.** Elles ne sont plus dans la Base — un
 * Recycle les a mises au fond du Rune Deck (416.1.b) — mais elles peuvent revenir, donc les
 * décompter ferait clignoter le total à chaque recyclage et laisserait croire qu'une rune est
 * perdue. Une flottante porte l'état dans lequel elle a **quitté** le plateau, servi par la
 * projection et jamais relu sur l'instance (`RiftboundBaseView::describeFloating()`) : recycler ne
 * déplace donc ce compteur ni dans un sens ni dans l'autre, ce qui est exactement ce qu'il annonce
 * — ce que ce siège a déjà couché, sur ce qu'il a.
 *
 * C'est aussi ce qui oblige la rangée à **dessiner** les flottantes : un dénominateur qui compte
 * une carte que l'écran ne montre nulle part est un nombre que rien n'explique.
 *
 * @param   {?{runes?: Array<object>, floating?: Array<object>}} seat une entrée de `projection.seats`
 * @returns {{exhausted: number, total: number}}
 */
export function runeTally(seat) {
    const all = [...(seat?.runes ?? []), ...(seat?.floating ?? [])];

    // `=== true` et pas une véracité lâche, comme partout dans ce dossier : un champ que le serveur
    // cesserait de servir doit se lire « je ne sais pas » et non « c'est faux ».
    return { exhausted: all.filter((rune) => rune?.exhausted === true).length, total: all.length };
}

/** Ce que le survol dit d'une rune saisissable — l'état d'abord, le geste ensuite. */
const HINT = {
    ready: `Prête — Entrée : l’épuiser pour 1 Energy (164.2.a) · Menu contextuel : la recycler pour 1 Power (164.2.b)`,
    exhausted: `${EXHAUSTED_TITLE} — Entrée : annuler l’épuisement · Menu contextuel : la recycler pour 1 Power (164.2.b)`,
};

/** Et ce qu'il dit de l'icône d'un domaine dont une flottante est reprenable. */
const TAKEBACK_HINT = 'Reprendre la rune recyclée de ce domaine — annule la 164.2.b';

export class RuneGestures {
    /**
     * @param {HTMLElement} board   `#board`, d'où TOUT est atteint par `data-*` : c'est ce qui a
     *                              permis à la rangée des runes de changer de structure le
     *                              2026-08-16 sans qu'une ligne de JS bouge, et c'est ce qui permet
     *                              à ce module de ne connaître aucune imbrication
     * @param {object}   options
     * @param {object}   options.channel   le canal de Commands d'`api.js` — **le seul chemin HTTP**
     *                                     de cet écran, donc le seul endroit où vit le garde du
     *                                     double envoi. Un geste de plateau n'a pas de bouton à
     *                                     éteindre : deux clics rapides sur la même rune seraient
     *                                     deux Commands identiques, dont la seconde partirait avec
     *                                     un `seq` déjà consommé
     * @param {string}   options.actionUrl `POST /action`, lue dans le `data-*` du gabarit où
     *                                     `path()` l'a écrite. Elle vient de l'hôte du bandeau et
     *                                     non de `#board` : la recopier sur une seconde balise
     *                                     ferait deux endroits à tenir d'accord pour une seule route
     * @param {Function} options.resume    ce que l'écran fait d'un geste accepté — relire l'état et
     *                                     redemander des pas
     * @param {Function} options.notice    ce qu'il fait d'un refus : le chrome l'affiche, et lui
     *                                     seul possède la boîte d'erreur
     */
    constructor(board, { channel, actionUrl, resume, notice }) {
        this.board = board;
        this.channel = channel;
        this.actionUrl = actionUrl;
        this.resume = resume;
        this.notify = notice;
        /* Le côté du plateau que le SPECTATEUR tient, ou `null` — une partie CPU contre CPU n'en a
           aucun, et personne n'y tape de rune. */
        this.side = null;
        /* Les runes du spectateur, par instance, telles que la projection vient de les servir.
           C'est la SOURCE de l'état qu'un geste lit : relire `data-exhausted` sur le nœud
           marcherait aussi, et ferait du DOM une seconde copie de la projection. */
        this.runes = new Map();
        /* Le rang de l'état qu'on a sous les yeux. Il part avec la Command, et c'est lui qui rend
           un `409` possible : un compteur local ne vieillirait jamais. */
        this.seq = null;
    }

    /**
     * Les trois écoutes, **déléguées depuis `#board` et posées une seule fois**.
     *
     * Déléguées parce que le plateau se redessine à chaque état : un écouteur par carte serait
     * reposé soixante fois par pas, et surtout il faudrait le retirer des cartes qui partent.
     */
    bind() {
        this.board.addEventListener('click', (event) => this.onClick(event));
        this.board.addEventListener('contextmenu', (event) => this.onContextMenu(event));
        this.board.addEventListener('keydown', (event) => this.onKeyDown(event));
    }

    /**
     * Poser les affordances d'après le dernier état — et rien d'autre.
     *
     * Appelée à **chaque** état, comme le plateau, le chrome, le bouton de tour et la modale : une
     * seule source, un seul moment. Elle passe **après** `BoardView.render()`, et l'ordre est
     * porteur — c'est lui qui vient de (re)dessiner les cartes que cette passe marque, et c'est lui
     * qui vient d'écrire le `title` d'état que ce module remplace par la phrase du geste.
     *
     * @param {?{projection?: object}} data la charge utile de `GET /state`
     */
    render(data) {
        const projection = data?.projection ?? null;
        const viewer = typeof projection?.viewerSeat === 'number' ? projection.viewerSeat : null;

        this.seq = projection?.seq ?? null;
        this.side = viewer === null ? null : sideOf(viewer);
        this.runes = new Map();

        const seat = this.side === null
            ? null
            : (projection.seats ?? []).find((candidate) => candidate.index === viewer) ?? null;

        // **On MARQUE d'abord, on efface ensuite ce qui n'a pas été marqué**, et l'ordre n'est pas
        // une élégance : `release()` retire `tabindex`, ce qui **défocalise** le nœud qui le porte.
        // Effacer tout puis reposer aurait donc perdu le focus clavier à chaque état — c'est-à-dire
        // à chaque geste, et c'est exactement ce que la réconciliation du flux venait de sauver
        // (`board.js` `#flux-reconcilie`). Mesuré : le parcours clavier tombait dessus.
        const marked = this.markRunes(seat);
        const chips = this.markChips(seat);

        // Une marque qui ne serait jamais retirée survivrait à la raison qui l'a posée : un nœud
        // gardé par la réconciliation traverse les états, et une rune devenue flottante doit cesser
        // d'être saisissable.
        for (const node of this.board.querySelectorAll('[data-rune-gesture]')) {
            if (!marked.has(node)) {
                release(node);
            }
        }
        for (const chip of this.board.querySelectorAll('[data-takeback]')) {
            if (!chips.has(chip)) {
                releaseChip(chip);
            }
        }
    }

    /**
     * Les runes de la Base du spectateur deviennent saisissables — **les flottantes, non**.
     *
     * Le sélecteur exclut `[data-floating]` parce que la projection les sert dans une liste à part :
     * c'est un fait servi, pas la 416.1.b appliquée par le navigateur (`#ce-quil-ne-fait-pas`).
     *
     * @returns {Set<HTMLElement>} les nœuds marqués — voir `render()` pour ce que l'appelant en fait
     */
    markRunes(seat) {
        const marked = new Set();

        for (const rune of seat?.runes ?? []) {
            if (typeof rune.instanceId !== 'string') {
                continue;
            }
            this.runes.set(rune.instanceId, rune);
        }

        const faces = this.side === null ? [] : this.board.querySelectorAll(
            `[data-runes="${this.side}"] .rb-bd__face[data-instance-id]:not([data-floating])`,
        );

        for (const face of faces) {
            const rune = this.runes.get(face.dataset.instanceId);
            if (rune === undefined) {
                continue;
            }

            const hint = rune.exhausted === true ? HINT.exhausted : HINT.ready;
            face.dataset.runeGesture = '';
            face.tabIndex = 0;
            face.setAttribute('role', 'button');
            // Le `title` d'état posé par `applyState()` est REMPLACÉ et non doublé : la phrase du
            // geste commence par le même mot (`EXHAUSTED_TITLE`), donc le second repère que UX §30
            // exige au-delà de la rotation est toujours là, et il dit en plus quoi en faire.
            face.title = hint;
            face.setAttribute('aria-label', `${face.dataset.cardName ?? rune.cardId ?? 'Rune'} — ${hint}`);
            marked.add(face);
        }

        return marked;
    }

    /**
     * L'icône d'un domaine devient le bouton de la reprise **tant qu'une flottante de ce domaine
     * existe** — et redevient un pur compteur après (Power dépensé, tour fini).
     *
     * L'identifiant est posé sur l'icône plutôt que résolu au clic, et c'est ce qui rend la
     * traduction « domaine → instance » éprouvable sans navigateur : elle a lieu une fois par état,
     * dans une fonction pure (`takebackAction()`).
     *
     * @returns {Set<HTMLElement>} les icônes marquées — même contrat que `markRunes()`
     */
    markChips(seat) {
        const marked = new Set();
        const floating = seat?.floating ?? [];
        const chips = this.side === null
            ? []
            : this.board.querySelectorAll(`[data-runes-recycled="${this.side}"] [data-domain]`);

        for (const chip of chips) {
            const actionId = takebackAction(floating, chip.dataset.domain);
            if (actionId === null) {
                continue;
            }

            chip.dataset.takeback = actionId;
            // La classe est celle de l'écran précédent, et `app.css` la dessine déjà : le même
            // accent `--rb-primary` que la Priority, parce que c'est la même chose — « c'est ici
            // qu'on peut agir ».
            chip.classList.add('is-takebackable');
            chip.tabIndex = 0;
            chip.setAttribute('role', 'button');
            chip.title = TAKEBACK_HINT;
            marked.add(chip);
        }

        return marked;
    }

    /* ---- Les gestes ---------------------------------------------------------- */

    onClick(event) {
        const chip = event.target.closest?.('[data-takeback]') ?? null;
        if (chip !== null) {
            return this.send(chip.dataset.takeback);
        }

        const face = this.faceUnder(event.target);

        return face === null ? undefined : this.send(this.actionOn(Gesture.Tap, face));
    }

    /**
     * Le clic droit recycle — et **le menu contextuel n'est coupé que sur une rune**.
     *
     * Le couper partout sur la page prendrait à l'utilisateur son inspecteur et ses raccourcis pour
     * rien, sur un écran où l'immense majorité des pixels n'a aucun geste.
     */
    onContextMenu(event) {
        const face = this.faceUnder(event.target);
        if (face === null) {
            return undefined;
        }

        event.preventDefault();

        return this.send(this.actionOn(Gesture.Recycle, face));
    }

    /**
     * Le clavier — voir « [le clavier](#le-clavier) » pour le choix des touches.
     *
     * C'est le seul `keydown` de ce dossier, et il ne contredit pas la règle des tranches 2 et 3
     * (« ce sont des `<button>`, donc ne rien écrire par-dessus ») : une carte de plateau est un
     * `<div>`, donc `role="button"` **promet** une activation que rien ne fournirait sans ces
     * lignes.
     */
    onKeyDown(event) {
        const target = event.target;
        const activation = event.key === 'Enter' || event.key === ' ' || event.key === 'Spacebar';

        if (target.matches?.('[data-takeback]')) {
            if (!activation) {
                return undefined;
            }
            // Espace fait défiler la page par défaut : sur un élément qui se dit bouton, c'est
            // l'activation qui doit gagner.
            event.preventDefault();

            return this.send(target.dataset.takeback);
        }

        if (!target.matches?.('[data-rune-gesture]')) {
            return undefined;
        }

        if (activation) {
            event.preventDefault();

            return this.send(this.actionOn(Gesture.Tap, target));
        }

        // `Shift+F10` est le synonyme que les navigateurs donnent à la touche Menu contextuel, et
        // c'est le seul chemin d'un clavier qui n'a pas cette touche.
        if (event.key === 'ContextMenu' || (event.shiftKey && event.key === 'F10')) {
            event.preventDefault();

            return this.send(this.actionOn(Gesture.Recycle, target));
        }

        return undefined;
    }

    /** La carte saisissable sous le pointeur, ou `null`. La marque est la seule porte. */
    faceUnder(target) {
        return target.closest?.('[data-rune-gesture]') ?? null;
    }

    /**
     * L'identifiant qu'un geste sur ce nœud envoie.
     *
     * L'état vient de la **projection retenue** et non du nœud : le DOM en est déjà un rendu, et le
     * relire ferait du navigateur la source de ce que le serveur a servi. Un nœud marqué dont
     * l'instance a disparu de la projection est une incohérence entre deux passes du même état —
     * elle ne peut pas se produire (la marque et la table sont posées ensemble), et si elle se
     * produisait, se taire la rendrait introuvable.
     */
    actionOn(gesture, face) {
        const rune = this.runes.get(face.dataset.instanceId) ?? null;

        if (rune === null) {
            console.error(`[session] rune marquée mais absente de la projection : ${face.dataset.instanceId}`);

            return null;
        }

        return runeAction(gesture, rune);
    }

    /**
     * `POST /api/sessions/{id}/action` avec `{seq, actionId}`, et les quatre conduites d'`api.js`.
     *
     * **Aucun bouton à éteindre avant l'envoi**, contrairement à la 305 : le geste porte sur une
     * carte, et il n'y a donc rien dont l'extinction dirait « c'est parti ». Le garde qui compte est
     * celui du canal, qui vit là où tout passe — et un `Dropped` reste **muet** : un clic sans effet
     * sur une carte n'est pas une erreur du joueur, et lui ouvrir un message le serait (UX §22).
     */
    async send(actionId) {
        if (actionId === null || actionId === undefined || this.seq === null) {
            return undefined;
        }

        const result = await this.channel.action(this.actionUrl, this.seq, actionId);

        if (result.outcome === Outcome.Accepted || result.outcome === Outcome.Stale) {
            // `409` — l'écran était en retard d'un état. Silencieux, comme partout ailleurs dans ce
            // dossier : ce n'est pas un refus, et `resume()` relit.
            return this.resume();
        }

        if (result.outcome !== Outcome.Dropped) {
            // `422` ou panne : le chrome l'affiche, avec le code fermé et la règle. La boîte du
            // gabarit est atteignable ici — aucune modale ne la recouvre.
            this.notify(result);
        }

        return undefined;
    }
}

/* ---- Retirer une marque ------------------------------------------------------ */

function release(node) {
    delete node.dataset.runeGesture;
    node.removeAttribute('tabindex');
    node.removeAttribute('role');
    node.removeAttribute('aria-label');
}

function releaseChip(chip) {
    delete chip.dataset.takeback;
    chip.classList.remove('is-takebackable');
    chip.removeAttribute('tabindex');
    chip.removeAttribute('role');
    chip.removeAttribute('title');
}
