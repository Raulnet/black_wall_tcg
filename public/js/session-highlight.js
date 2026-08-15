/*
 * LE SURLIGNAGE LÉGAL — ce que le moteur a listé, posé sur ce que l'écran dessine.
 *
 * Trois marques et pas une (UX §94, §12.13 du design) : ce qui est **jouable**, ce qui est
 * **choisi**, et ce que la partie **restreint**. Aucune n'est calculée ici — chacune traduit un
 * champ que le serveur a servi :
 *
 * | Marque | Source | Ce que le thème en fait |
 * |---|---|---|
 * | `[data-playable]` | `projection.legalActions[].instanceId` | rien en Neutral Open, et **échappe à l'atténuation** hors de lui |
 * | `.fx-select` | la sélection du joueur, locale | les crochets d'angle (§5.3) |
 * | `.fx-source` | les runes de la solution de paiement retenue | un liseré `--rb-info` : elle explique, elle ne se clique pas |
 * | `data-state` | `projection.state` (310) | atténue tout `.rb-bd__face` sans `[data-playable]` |
 *
 * **`[data-playable]` et `data-state` s'activent ENSEMBLE, et c'est une contrainte écrite**
 * (`.agent/roadmap.md`, indicateur de tour) : le sélecteur du thème atténue tout ce qui ne porte
 * pas la marque, donc poser l'état sans poser la marque grise le plateau entier. Ce module est le
 * seul endroit qui pose les deux, ce qui rend la contrainte structurelle plutôt que verbale.
 *
 * **Le plateau entier atténué n'est pas un défaut quand rien n'est jouable**, et depuis la task-12
 * ce n'est plus le cas par défaut : la fenêtre de Reactions offre les deux gestes de la 338.1, donc
 * une carte `[Reaction]` payable arrive ici avec son `instanceId` comme n'importe quelle autre et se
 * marque **sans un cas particulier** — ce module ne lit toujours que des identifiants. Quand la main
 * n'en porte aucune, le moteur passe pour le joueur (le Smart Pass, §45-46) et la fenêtre ne
 * s'affiche même pas ; le plateau tout gris ne reste donc que pour l'adversaire qui regarde, à qui
 * il dit l'exacte vérité de la 309.1.a.
 *
 * **Aucune légalité n'est dérivée ici.** Ce module ne lit ni coût, ni zone, ni phase : il compare
 * des identifiants d'instance. Le jour où il se mettrait à décider qu'une carte est jouable, le
 * front aurait une seconde implémentation des règles (`docs/getdesign.md` §12.12).
 */

/**
 * Les instances que le moteur désigne, quelle que soit la famille d'action.
 *
 * `instanceId` est servi **à côté** de l'identifiant et jamais découpé dedans : un identifiant
 * d'instance contient lui-même des deux-points (`p0:rune-3:0`), et c'est exactement pourquoi
 * `RiftboundTurnActions` le sert séparément.
 *
 * @param {Array<object>} legalActions
 * @returns {Set<string>}
 */
export function playableInstances(legalActions) {
    return new Set(
        (legalActions ?? [])
            .map((action) => action.instanceId)
            .filter((instanceId) => typeof instanceId === 'string'),
    );
}

/**
 * Pose `[data-playable]` sur tout ce qui est jouable, et l'enlève partout ailleurs.
 *
 * Les deux moitiés sont dans la même fonction à dessein : une marque posée sans être retirée
 * survivrait au pas suivant et promettrait une action que le moteur n'offre plus — c'est la forme
 * la plus trompeuse d'un surlignage, puisqu'elle se lit comme une information fraîche.
 *
 * @param {Array<HTMLElement>} scopes  les racines à marquer — le plateau, et les deux mains
 * @param {Set<string>}        instances
 */
export function reflectPlayable(scopes, instances) {
    for (const scope of scopes) {
        if (!scope) {
            continue;
        }

        for (const node of scope.querySelectorAll('[data-instance-id]')) {
            if (instances.has(node.dataset.instanceId)) {
                node.dataset.playable = '';
            } else {
                delete node.dataset.playable;
            }
        }
    }
}

/**
 * **355.2 — les cartes qu'on peut SAISIR pour les poser.**
 *
 * <a id="draggable"></a>
 * La quatrième marque, et elle est ici pour la raison qui met les trois autres ici : elle se dérive
 * de `legalActions` et de rien d'autre. Une carte est saisissable quand le serveur offre de la
 * jouer **quelque part** — c'est-à-dire quand au moins une de ses actions porte une `destination`.
 *
 * **Ce qui n'entre nulle part ne se glisse pas** : un sort n'a aucune destination (355.2 dit « *For
 * Units* »), donc le poser sur la Base affirmerait qu'il y va. Il garde le chemin SELECT + `Play`,
 * qui reste celui de toutes les cartes (`session-drag.js` `#le-clavier-reste`).
 *
 * Les deux moitiés sont dans la même fonction comme pour `[data-playable]`, et pour la même
 * raison : un `draggable` posé sans être retiré laisserait saisir une carte que le moteur n'offre
 * plus — en état Closed, pendant un paiement, hors de son tour.
 *
 * @param {Array<HTMLElement>} scopes les deux mains ; le plateau n'en est pas (bouger une unité est
 *                                    la 144, un autre geste, et son propre chantier)
 * @param {Array<object>}      legalActions
 */
export function reflectDraggable(scopes, legalActions) {
    const graspable = new Set(
        (legalActions ?? [])
            .filter((action) => action.id?.startsWith('play:') && typeof action.destination === 'string')
            .map((action) => action.instanceId),
    );

    for (const scope of scopes) {
        if (!scope) {
            continue;
        }

        for (const node of scope.querySelectorAll('[data-instance-id]')) {
            if (graspable.has(node.dataset.instanceId)) {
                node.setAttribute('draggable', 'true');
            } else {
                node.removeAttribute('draggable');
            }
        }
    }
}

/**
 * Rule 310 — les quatre états du tour, écrits sur le plateau.
 *
 * Le vocabulaire est celui de la règle et pas une invention : 308.1 donne l'axe Showdown/Neutral,
 * 309.1 l'axe Open/Closed, et les deux se combinent. Les sélecteurs du thème lisent chacun le
 * leur (`[data-state^="showdown"]`, `[data-state$="closed"]`), ce qui n'est possible que si les
 * deux mots sont dans cet ordre.
 *
 * `showdown` vaut `null` et non `false` tant que ce moteur n'a ni showdown ni combat : « je ne
 * sais pas répondre » et « il n'y en a pas » se ressemblent à l'écran et pas dans le payload. Les
 * deux donnent `neutral` ici, ce qui est le rendu correct dans les deux cas.
 *
 * @param {HTMLElement} board
 * @param {?{closed: boolean, showdown: ?boolean}} state
 */
export function reflectTurnState(board, state) {
    const axis = state?.showdown === true ? 'showdown' : 'neutral';
    const openness = state?.closed === true ? 'closed' : 'open';

    board.dataset.state = `${axis} ${openness}`;
}

/**
 * Les crochets d'angle sur la carte désignée — le « celui-ci » du thème (§5.3), déjà employé pour
 * la sélection ailleurs dans le système. On réemploie le signe, on n'en invente pas un second.
 *
 * @param {Array<HTMLElement>} scopes
 * @param {?string}            instanceId
 */
export function reflectSelection(scopes, instanceId) {
    for (const scope of scopes) {
        if (!scope) {
            continue;
        }

        for (const node of scope.querySelectorAll('[data-instance-id]')) {
            node.classList.toggle('fx-select', node.dataset.instanceId === instanceId);
        }
    }
}

/**
 * Les runes que la solution de paiement retenue va dépenser (444).
 *
 * `.fx-source` et non `.fx-target` : §12.13 réserve `--rb-info` à ce qui **explique** et
 * `--rb-primary` à ce qui se clique. Ces runes-là ne se cliquent pas — composer un paiement rune
 * par rune obligerait le navigateur à savoir ce qu'une rune produit, ce que
 * `RiftboundPaymentActions` refuse explicitement en n'offrant que des solutions entières.
 *
 * @param {HTMLElement}  board
 * @param {Array<string>} instanceIds
 */
export function reflectPaymentSources(board, instanceIds) {
    const sources = new Set(instanceIds);

    for (const node of board.querySelectorAll('[data-instance-id]')) {
        node.classList.toggle('fx-source', sources.has(node.dataset.instanceId));
    }
}
