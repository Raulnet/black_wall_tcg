/*
 * JOUER UNE CARTE EN LA POSANT — le drag-and-drop de la 355.2.
 *
 * ```
 * 355.2.   For Units, choose a valid Location where that Unit will enter upon being Played.
 * 355.2.a. By default, Valid locations include the controller's Base or a Battlefield the
 *          controller controls.
 * ```
 *
 * Deux destinations, donc un geste qui **désigne** : on prend la carte, on la pose là où elle doit
 * entrer, et l'annonce et le choix se font dans le même mouvement — ce que la règle décrit, la 355.2
 * étant l'étape 2 du Process of Play, faite à l'annonce.
 *
 * <a id="pas-une-legalite"></a>
 * ## Rien n'est décidé ici, et c'est la seule règle de ce fichier
 *
 * Une carte est saisissable parce que `legalActions` porte une action de jeu pour elle ; une case
 * s'allume parce que `legalActions` porte une action **vers cette destination-là, pour cette
 * carte-là**. Le module ne lit ni coût, ni zone, ni phase, ni contrôle de Battlefield : il compare
 * des identifiants, comme `session-highlight.js`. Le jour où il déciderait qu'une case est valide,
 * le front aurait une seconde implémentation de la 355.2.a (`docs/getdesign.md` §12.12).
 *
 * Conséquence directe : en état Closed, pendant un paiement, hors de son tour, un joueur ne peut
 * rien saisir — non par un contrôle d'état, mais parce que le serveur n'offre rien.
 *
 * <a id="seules-les-unites"></a>
 * ## Seules les cartes qui entrent QUELQUE PART se saisissent
 *
 * La 355.2 dit « *For Units* ». Un sort n'entre nulle part — la 359.3.d l'envoie au Trash en
 * résolvant — donc son action ne porte aucune destination (`RiftboundTurnActions` `#deux-formes`)
 * et **il ne se glisse pas** : le poser sur la Base affirmerait qu'il y va. Il garde le chemin en
 * deux temps, SELECT puis `Play`, qui est celui de toutes les cartes.
 *
 * <a id="le-clavier-reste"></a>
 * ## Le chemin clic/clavier reste entier
 *
 * Le drag est un geste **en plus**. Une souris n'est pas un prérequis : le clic sélectionne toujours
 * la carte et le panneau rend un bouton `Play` par destination offerte (`session-turn.js`), donc
 * tout ce qu'on peut poser, on peut aussi le nommer. C'est l'exigence d'accessibilité que la
 * task-11 avait payée une fois — une carte doit rester activable sans souris.
 *
 * <a id="deux-marques"></a>
 * ## Deux marques et pas une, parce qu'elles répondent à deux questions
 *
 * | Marque | Sur quoi | Ce qu'elle dit |
 * |---|---|---|
 * | `.fx-drop` | toutes les cases valides, pendant tout le glissé | « on peut lâcher ici » (RFT-UX-004) |
 * | `.is-over` | la seule case survolée | « c'est ICI que ça tombera » |
 * | `.is-dragging` | la carte saisie | « celle-ci est en l'air » — **déjà dans le thème de la main** |
 *
 * La troisième n'a rien coûté : `rb-bd-hand.css` l'avait posée d'avance, sous un commentaire qui
 * disait « pour que le glisser-déposer n'ait pas à réécrire la géométrie quand il arrivera ».
 *
 * La première est celle que le thème porte et que RFT-UX-004 exige en REQUIS — *seuls les valides
 * sont marqués, donc seuls les valides sont utilisables*, et rien ne décore l'invalide. La seconde
 * est ce que Raulnet a demandé, et elle est en CSS custom : le thème n'a pas d'état de survol pour
 * cette famille. Les deux ensemble évitent le défaut du « highlight au survol » seul, où le joueur
 * doit promener la carte au hasard pour découvrir où elle peut aller.
 */

/** Le type MIME du transfert. Aucun texte utile n'y transite — l'état vit dans ce module. */
const MIME = 'application/x-riftbound-play';

/**
 * Câble le geste sur le plateau et les mains.
 *
 * @param {object}   hosts        `{board, hands}` — le plateau, et les racines des deux mains
 * @param {Function} legalActions rend la liste courante servie par le serveur
 * @param {Function} onDrop       reçoit l'identifiant d'action à rejouer
 */
export function bindDragAndDrop(hosts, legalActions, onDrop) {
    // Ce que le glissé en cours désigne : la carte saisie et les cases qu'elle ouvre. `null` hors
    // d'un glissé, ce qui rend chaque gestionnaire trivialement inerte au repos.
    let dragged = null;

    const zonesFor = (instanceId) => {
        const zones = new Map();

        for (const action of playActionsFor(legalActions(), instanceId)) {
            const zone = zoneOf(hosts.board, action.destination);
            if (zone) {
                zones.set(zone, action.id);
            }
        }

        return zones;
    };

    for (const hand of hosts.hands) {
        hand?.addEventListener('dragstart', (event) => {
            const face = event.target.closest('[data-instance-id][draggable="true"]');
            if (!face) {
                return;
            }

            dragged = zonesFor(face.dataset.instanceId);
            // `.is-dragging` était POSÉ D'AVANCE dans `rb-bd-hand.css` — « le glisser-déposer n'aura
            // pas à réécrire la géométrie quand il arrivera » — et c'est exactement ce jour-là. La
            // carte source s'atténue et cesse de capter le pointeur, ce qui est nécessaire et pas
            // décoratif : sans ça, la carte qu'on tient masquerait la case qu'on vise.
            face.closest('.rb-bd-hand__card')?.classList.add('is-dragging');
            // `move` et non `copy` : la carte quitte la main, elle ne s'y duplique pas. Le curseur
            // du système le dit à la place d'une infobulle.
            event.dataTransfer.effectAllowed = 'move';
            // Une donnée doit être posée pour que Firefox accepte de démarrer le glissé ; sa
            // valeur ne sert à rien puisque le drop lit `dragged` — et surtout, la lire serait
            // accepter un identifiant venu du dehors.
            event.dataTransfer.setData(MIME, face.dataset.instanceId);

            for (const zone of dragged.keys()) {
                zone.classList.add('fx-drop');
            }
        });

        // `dragend` et non `drop` : il part MÊME quand la carte est lâchée hors de toute case, ce
        // qui est le geste raté de UX §14 — la carte revient, et rien n'est envoyé ni signalé.
        hand?.addEventListener('dragend', () => release());
    }

    hosts.board.addEventListener('dragover', (event) => {
        const zone = event.target.closest('.fx-drop');
        if (!dragged || !zone || !dragged.has(zone)) {
            return;
        }

        // Sans ce refus du défaut, le navigateur n'autorise aucun dépôt : c'est l'API HTML5 telle
        // qu'elle est, et pas une précaution.
        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';
        mark(hosts.board, zone);
    });

    // Le survol quitte la case : la marque forte tombe, la marque de validité reste. Sans ça, une
    // case survolée puis abandonnée continuerait de promettre le dépôt.
    hosts.board.addEventListener('dragleave', (event) => {
        if (event.target.closest('.fx-drop')?.contains(event.relatedTarget) === false) {
            mark(hosts.board, null);
        }
    });

    hosts.board.addEventListener('drop', (event) => {
        const zone = event.target.closest('.fx-drop');
        const actionId = zone === null ? undefined : dragged?.get(zone);

        // Avant tout le reste : un `drop` non refusé laisse le navigateur faire le sien, et sur un
        // plateau qui porte des images ça veut dire ouvrir l'illustration à la place de jouer.
        event.preventDefault();
        release();

        if (actionId !== undefined) {
            onDrop(actionId);
        }
        // Sinon : rien. Lâcher hors d'une case valide n'est pas une erreur (UX §14) — la carte
        // revient, et un message le dirait à la place du plateau, qui vient de le montrer en ne
        // bougeant pas.
    });

    function release() {
        dragged = null;
        mark(hosts.board, null);
        for (const zone of hosts.board.querySelectorAll('.fx-drop')) {
            zone.classList.remove('fx-drop');
        }
        for (const hand of hosts.hands) {
            for (const card of hand?.querySelectorAll('.is-dragging') ?? []) {
                card.classList.remove('is-dragging');
            }
        }
    }
}

/**
 * Les actions de jeu de CETTE carte qui nomment une destination.
 *
 * `destination` est servie à côté de l'identifiant et jamais découpée dedans, pour la raison qui
 * fait déjà servir `instanceId` séparément : un identifiant d'instance contient lui-même des
 * deux-points (`RiftboundTurnActions` `#decoupe`).
 */
function playActionsFor(actions, instanceId) {
    return (actions ?? []).filter((action) => action.instanceId === instanceId
        && typeof action.destination === 'string'
        && action.id?.startsWith('play:'));
}

/**
 * La case qu'une destination désigne, dans le vocabulaire de `PlayLocation`.
 *
 * **La Base est celle du siège qui regarde**, retrouvée par la marque que le gabarit pose sur le
 * flux (`data-base`) puis remontée à son `.rb-bd__slot` — c'est ce dernier que le thème sait
 * allumer (`.rb-bd__slot.fx-drop`). Elle n'est pas déduite d'une position : la moitié basse est
 * celle du siège 0 et non celle du joueur (`.agent/roadmap.md`), donc c'est le seul point où ce
 * module a besoin de savoir qui regarde — et il l'obtient de l'attribut que `render()` a posé.
 *
 * Rend `null` pour une destination que l'écran ne dessine pas : le serveur en offre plus que le
 * plateau n'en montre est un cas qui ne devrait pas exister, et ne rien allumer est la façon sûre
 * de s'en apercevoir plutôt que d'allumer la mauvaise case.
 */
function zoneOf(board, destination) {
    if (destination === 'base') {
        const side = board.dataset.viewerSide;

        return board.querySelector(`[data-base="${side}"]`)?.closest('.rb-bd__slot') ?? null;
    }

    const index = destination.startsWith('battlefield:') ? destination.slice('battlefield:'.length) : null;

    return index === null ? null : board.querySelector(`[data-battlefield="${index}"]`);
}

/** La case survolée, et elle seule : `null` efface la marque forte partout. */
function mark(board, zone) {
    for (const node of board.querySelectorAll('.is-over')) {
        node.classList.remove('is-over');
    }

    zone?.classList.add('is-over');
}
