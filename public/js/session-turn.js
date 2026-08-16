/*
 * LA ZONE D'ACTION PRINCIPALE — un emplacement stable, une action à la fois.
 *
 * UX §58 l'appelle le *Primary Game Action Control* et §41 en fixe la place : en bas à droite,
 * toujours au même endroit, « pour éviter au Player de rechercher constamment l'action permettant
 * de continuer ». Ce module est le seul propriétaire de cette zone (`.rb-bd-turn`), et il y rend
 * **quatre choses selon ce que le moteur attend**, plus la narration du dernier pas quand la
 * partie n'attend personne :
 *
 * | `awaiting.kind` | Ce que la zone porte | Règle |
 * |---|---|---|
 * | `discretionary`, rien de sélectionné | `End Turn` | 305 |
 * | `discretionary`, une carte sélectionnée | un `Play` **par Location** + `Cancel` + le détail | 353 / 355.2 |
 * | `pay` | le coût, les façons de le payer, `Pay` | 444 |
 * | `reaction` | « vous pouvez réagir » + `Pass Priority` | 359.3.c / 338.1.b |
 * | `none` | le dernier pas accompli, et sa règle | — |
 *
 * TROIS RÈGLES QUI N'ONT PAS BOUGÉ DEPUIS LA TASK-10, et qu'il ne faut pas défaire :
 *
 * 1. **Aucun identifiant d'action n'est fabriqué ici.** Chaque bouton est construit à partir d'une
 *    entrée de `legalActions`. Écrire `pass` en dur marcherait aujourd'hui et ferait de ce fichier
 *    une seconde implémentation de la 305.
 * 2. **Aucune légalité n'est décidée ici.** Une liste vide veut dire qu'on n'a rien à jouer, pas
 *    qu'il faut chercher pourquoi.
 * 3. **Le rythme ne vit pas ici.** La boucle de pas est dans `session-play.js`, seul à connaître
 *    `GET /state`.
 *
 * <a id="libelles"></a>
 * **Les libellés : les termes du jeu en anglais, la phrase qui les entoure en français.** C'est
 * RFT-UX-015 lu à la lettre — « éviter de remplacer ces termes par une terminologie générique
 * propre au moteur ». `Play`, `Pass Priority`, `Pay`, `End Turn` sont ce que le règlement et la
 * spec UX écrivent (§57, §58, §42) ; « Passer » et « Jouer » seraient la terminologie générique
 * que la règle refuse. La table reste **côté écran** et jamais dans le payload : un serveur qui
 * enverrait le libellé déciderait de la langue de l'interface.
 *
 * <a id="cancel"></a>
 * **Cancel existe avant le commit et pas après, et c'est le moteur qui le décide.** RFT-UX-014
 * demande d'annuler « une interaction préparatoire » ; UX §26 ajoute qu'après acceptation, UNDO
 * « n'est plus une interaction normale de jeu ». La sélection d'une carte est préparatoire —
 * aucune Command n'est partie — donc elle s'annule. Le **paiement ne l'est pas** : la carte est
 * déjà sur la Chain (354.2), le `play:` a été accepté, et le moteur n'offre aucune action pour
 * l'en retirer. La zone n'affiche donc pas de `Cancel` en paiement, et ce n'est pas un oubli :
 * afficher un bouton qui n'a pas d'action derrière lui serait promettre une annulation impossible.
 */

/** Ce qu'un pas de tour raconte, en français, d'après ce que son `detail` porte. */
const NARRATION = {
    'awaken:ready': (detail) => count(detail.readied, 'objet prêt', 'objets prêts', 'rien à préparer'),
    'beginning:effects': () => 'Aucun effet de début de phase',
    'beginning:hold': (detail) => count(detail.held, 'battlefield tenu', 'battlefields tenus', 'aucun battlefield tenu'),
    'channel:runes': (detail) => count(detail.channeled, 'rune channelée', 'runes channelées', 'aucune rune à channeler'),
    'draw:card': (detail) => count(detail.drawn, 'carte piochée', 'cartes piochées', 'rien à piocher'),
    // 316.3 — le Rune Pool de chaque joueur se vide à l'entrée en Main Phase. Elle MANQUAIT, et
    // son absence se voyait une fois par tour : le pas est émis à chaque tour (`TurnTaskId::
    // MainRunePool`), donc le bandeau affichait l'identifiant brut `main:rune_pool` au moment
    // précis où la phase du joueur s'ouvre. « Vrai et ça se remarque » a fait son travail.
    'main:rune_pool': () => 'Rune Pool vidé, la phase principale s’ouvre',
    'ending:effects': () => 'Aucun effet de fin de tour',
    'ending:expiration': () => 'Expiration, puis la main passe',
    'chain:finalize_ability': () => 'Capacité déclenchée finalisée',
    'chain:pass_priority': () => 'Priority passée',
    'chain:resolve': () => 'Sort résolu',
    'chain:resolve_ability': () => 'Capacité résolue',
    pass: () => 'Phase principale passée',
};

/*
 * Les libellés d'action — voir `#libelles`. Un identifiant absent de la table s'affiche tel quel,
 * ce qui reste vrai et se remarque.
 *
 * `pass` porte « End Turn » et non « Pass » alors que la 305 dit bien *pass* : dans ce moteur, la
 * Main Phase est la **seule** position du tour qui attende un joueur, donc la passer finit le tour
 * — et c'est ce que UX §57 demande d'écrire.
 */
const LABELS = {
    pass: 'End Turn',
    'chain:pass_priority': 'Pass Priority',
};

const TITLES = {
    pass: '305 — passer : ne rien faire, et finir la phase. C’est la dernière décision du tour.',
    'chain:pass_priority': '338.1.b — passer Priority. Quand tous ont passé d’affilée, la Chain résout (339.1).',
};

/*
 * <a id="sans-puce"></a>
 * Les seules actions dont le bouton porte sa puce `.rb-ruleref` — décision Raulnet, étendue le
 * 2026-08-16 à tout le plateau après ne l'avoir été qu'à `End Turn` la veille.
 *
 * **La règle de décision est une propriété du geste, pas une liste** : la puce reste là où le
 * MOMENT se discute, et nulle part ailleurs. `Play` (353, ou 338.1.a dans la fenêtre) et `Pay`
 * (444) sont les deux seuls dans ce cas — quand jouer une carte, et comment la payer, sont des
 * questions ouvertes auxquelles le numéro répond. Passer (305), rendre la parole (338.1.b), faire
 * tourner le Focus (347.2), épuiser ou recycler une rune (164.2.a/b), bouger une unité (144) : le
 * libellé dit déjà tout ce qu'il y a à décider, et un `§305` accolé n'ajoute qu'un chiffre à
 * écarter du regard — sur `End Turn`, que UX §41 veut « toujours au même endroit », c'est le
 * bouton qu'on cherche le plus vite et qu'on lit le moins.
 *
 * **Elle est donc écrite en LISTE BLANCHE**, ce qui est la forme de la décision : une action
 * nouvelle n'a pas de puce tant que personne n'a montré que son moment se discute. Une liste noire
 * aurait fait l'inverse et redemandé la même correction à chaque producteur.
 *
 * **Clefée sur la FAMILLE et non sur l'identifiant**, parce que les deux qui restent sont
 * dynamiques : `play:{instance}` en a un par carte et `pay:{rang}` un par solution du
 * `PaymentSolver`, donc les énumérer reviendrait à lister le corpus et les paiements. La famille
 * est le préfixe que le moteur écrit lui-même (`familyOf`, plus bas), jamais une taxonomie
 * inventée ici — c'est ce qui garde la règle 1 du bandeau intacte : aucun identifiant n'est
 * fabriqué, on lit celui que `legalActions` a servi.
 *
 * **La règle ne disparaît pas, elle change de place** : `TITLES` ci-dessus porte « 305 — passer :
 * … » et « 338.1.b — passer Priority … », qui restent au survol. Et cette table ne touche qu'à
 * l'AFFICHAGE — `action.rule` est servi par le moteur et consigné par le journal, rien de tout ça
 * ne bouge.
 */
const RULE_CHIP_FAMILIES = new Set(['play', 'pay']);

/**
 * `play:{id}` — le seul identifiant que `LABELS` et `TITLES` ne peuvent PAS porter.
 *
 * Il en existe un par instance de carte (`play:p0:ogn-083-298:0`), donc l'énumérer reviendrait à
 * lister le corpus dans ce fichier. Le libellé se compose : le terme du jeu — `Play`, ce que la
 * 353 et UX §57 écrivent — et **le nom que la projection sert**, jamais un nom que le navigateur
 * assemblerait (task-09).
 *
 * **La carte n'est nommée que là où elle ne l'est pas déjà.** En Main Phase, le panneau de
 * sélection affiche la carte au-dessus du bouton (`cardLine`) : le bouton dit `Play` tout court,
 * parce que répéter le nom sur le seul bouton d'un panneau qui ne parle que d'elle serait du
 * bruit. Dans la fenêtre de Reactions, plusieurs cartes peuvent être offertes côte à côte et rien
 * ne les décrit : le bouton porte alors le nom, sans quoi deux Reactions seraient deux boutons
 * identiques.
 *
 * **C'est le défaut que la tranche 1 avait nommé, et il était plus large qu'annoncé** : le bouton
 * `Play` de la Main Phase l'avait déjà, la task-11 ayant construit le panneau de sélection sans
 * `override`. Les deux se corrigent au même endroit parce que c'est le même identifiant — ce que
 * la 338.1.a.4 dit du geste lui-même.
 */
function playLabel(action, hand) {
    const card = (hand ?? []).find((candidate) => candidate.instanceId === action.instanceId);

    return card ? `Play ${card.name}` : 'Play';
}

/**
 * La zone d'action principale, rendue pour ce que le moteur attend.
 *
 * @param {HTMLElement} host    le conteneur servi par le gabarit (`[data-turn-actions]`)
 * @param {object}      view    `{kind, awaiting, legalActions, chain, hand, selection, solution}`
 * @param {object}      on      `{submit, cancel, details, chooseSolution}`
 */
export function renderControl(host, view, on) {
    const rendered = BY_KIND[view.kind]?.(view, on);

    if (!rendered) {
        return clear(host);
    }

    host.replaceChildren(...rendered);
    // Un panneau d'action n'est pas un pas : la famille du dernier pas ne doit pas lui prêter son
    // mouvement, sinon un bouton `Play` entrerait par la droite parce qu'un sort venait d'y résoudre.
    delete host.dataset.step;
    host.hidden = false;
}

/**
 * Un rendu par attente. La table est **fermée** comme celle de `session-play.js`, et pour la même
 * raison : un `kind` sans entrée doit se voir, pas se replier sur un plateau muet. Ici le repli est
 * doux — la zone s'efface — parce que l'aiguillage bruyant vit en amont, dans le seul module qui
 * connaisse le vocabulaire complet.
 */
const BY_KIND = {
    discretionary: (view, on) => (view.selection ? selectionPanel(view, on) : mainPhasePanel(view, on)),
    pay: (view, on) => paymentPanel(view, on),
    reaction: (view, on) => reactionPanel(view, on),
};

/**
 * 305 — la Main Phase, sans rien de sélectionné.
 *
 * **Une action portée par une carte se joue SUR la carte**, pas ici. Le critère est `instanceId` et
 * non une liste d'identifiants écrite dans ce fichier : le serveur le sert précisément pour dire
 * « celle-ci désigne un objet du plateau ». Sans ce filtre, une Main Phase à cinq runes afficherait
 * onze boutons pour ce que le plateau montre déjà.
 */
function mainPhasePanel(view, on) {
    const free = view.legalActions.filter((action) => !action.instanceId);

    return [
        // Sans puce (`#sans-puce`) : « votre phase principale » n'est pas un geste dont le moment
        // se discute, c'est l'annonce du moment lui-même — la 410.1 y répondrait à une question
        // que la ligne vient de fermer.
        line('Votre phase principale', null),
        ...free.map((action) => button(action, on.submit, 'btn-primary')),
    ];
}

/**
 * 353 — une carte de la main est désignée. Rien n'est parti : c'est le SELECT de UX §95, et le
 * COMMIT est le bouton `Play`.
 *
 * §29 : « afficher uniquement les actions disponibles. Ne pas afficher une longue liste d'actions
 * impossibles. » La carte sélectionnée n'en a qu'une, plus deux gestes qui ne sont pas des actions
 * de jeu — consulter (§14, aucune Command) et annuler (RFT-UX-014).
 *
 * **`actions` est VIDE pour une carte injouable, et c'est un cas NORMAL, pas un raccourci
 * défensif** : §14 fait de la consultation un droit de toute carte, donc `selectInHand()` accepte
 * la sélection et `revalidateSelection()` la relit à chaque projection — les deux rendent
 * explicitement une liste vide quand `legalActions` n'offre rien pour cette instance. Le panneau
 * rend alors les deux gestes qui restent vrais, Détails et Cancel, sans bouton `Play` — en
 * afficher un qui promettrait un `422` serait pire que l'absence (§29). Trouvé en cliquant une
 * carte injouable d'une vraie partie : le panneau lisait `action.rule` sans garde et l'écran
 * tombait en `Blocked` sur une consultation parfaitement légitime.
 *
 * **La liste a remplacé l'entrée unique quand la 355.2 a eu son producteur** : une unité est
 * offerte une fois par Location valide, donc une boucle est ce qui rend le choix atteignable
 * au clavier comme à la souris — voir `playHere()`.
 */
function selectionPanel(view, on) {
    const { card, actions } = view.selection;
    // Sans puce (`#sans-puce`) : la ligne décrit une CARTE, pas un geste. Le geste est le bouton
    // `Play` juste en dessous, et c'est lui qui porte la 353 — l'afficher deux fois, une fois sur
    // la description et une fois sur l'action, ferait chercher la différence entre les deux.
    const nodes = [cardLine(card)];
    const offered = actions ?? [];

    // 355.2 — **un bouton par Location offerte**, et c'est ce qui garde le chemin sans souris
    // complet : tout ce qu'un glissé peut poser, un clic doit pouvoir le nommer. Un seul bouton
    // aurait joué la première destination en silence, ce qui est exactement le défaut que
    // `.agent/roadmap.md` avait prévu pour `move:`.
    for (const action of offered) {
        nodes.push(button(action, on.submit, 'btn-primary', playHere(action, offered.length)));
    }

    if (card.cardId) {
        nodes.push(plainButton('Détails', 'btn-outline-light', () => on.details(card.cardId)));
    }

    nodes.push(plainButton('Cancel', 'btn-outline-secondary', () => on.cancel()));

    return nodes;
}

/**
 * Le libellé d'un `Play` quand la 355.2 offre le choix.
 *
 * **`Play` tout court quand il n'y a qu'une façon** : la ligne au-dessus vient de nommer la carte,
 * et « Play — Base » sur un bouton unique ferait chercher l'alternative qui n'existe pas. Dès qu'il
 * y en a deux, la destination devient l'information qui les distingue, et sans elle les boutons
 * seraient identiques.
 *
 * **Le battlefield est nommé par son RANG affiché**, de 1 à 3 dans l'ordre où le plateau les
 * dessine. Le payload ne porte pas son nom — `projection` ne décrit pas les battlefields — et le
 * composer depuis le snapshot brut serait la lecture de `state` que `.agent/roadmap.md` demande
 * d'arrêter d'ajouter. Un rang est vrai et se voit à l'écran.
 *
 * `export` pour le test unitaire (`tests/js/unit/session-turn.test.js`) : la fonction est pure et
 * l'exporter est le geste le plus petit qui la mette à portée du runner `node:test`. Aucun autre
 * module ne l'importe — le libellé appartient à ce panneau.
 */
export function playHere(action, count) {
    if (count < 2 || typeof action.destination !== 'string') {
        return 'Play';
    }

    if (action.destination === 'base') {
        return 'Play — Base';
    }

    const index = Number.parseInt(action.destination.slice('battlefield:'.length), 10);

    return Number.isNaN(index) ? 'Play' : `Play — Battlefield ${index + 1}`;
}

/**
 * 444 — le coût doit être payé, et plusieurs façons existent.
 *
 * **Le joueur choisit une SOLUTION, jamais une rune**, et c'est le contrat du moteur et non une
 * simplification d'écran : `PaymentSolver` énumère des paiements entiers et le front en rejoue un
 * par son rang (`RiftboundPaymentActions` `#rang`). Composer rune par rune obligerait le navigateur
 * à savoir ce qu'une rune produit — la seconde définition de la carte que §12.12 interdit.
 *
 * UX §35 est respecté sur les deux points qui comptent : la **proposition du moteur est
 * pré-sélectionnée** (le rang 0, celui que `PaymentSolver` rend en premier) et le joueur **peut la
 * changer**. Le total se lit en permanence, sinon « il manque quoi ? » se calcule de tête.
 */
function paymentPanel(view, on) {
    const options = view.legalActions;
    const chosen = options[view.solution] ?? options[0];
    const card = pendingCard(view);

    return [
        line('Payer le coût', view.awaiting.rule),
        costLine(card),
        solutions(options, view.solution, on.chooseSolution),
        totalLine(options.length, view.solution),
        chosen ? button(chosen, on.submit, 'btn-primary', 'Pay') : line('Aucune façon de payer offerte', null),
    ];
}

/**
 * 359.3.c — un sort attend sur la Chain, et la fenêtre est ouverte.
 *
 * UX §39 : l'exécution automatique s'arrête et l'écran doit rendre immédiatement visible que le
 * joueur **peut** réagir. RFT-UX-008 en fait une exigence. **Les deux moitiés de la 338.1 sont
 * ouvertes depuis la task-12** — passer Priority (338.1.b) et jouer une carte `[Reaction]`
 * (338.1.a) — et le panneau les rend toutes les deux sans le savoir : il boucle sur `legalActions`,
 * ce qui est la règle 1 de ce fichier.
 *
 * **Ce que la task-12 y a ajouté**, et les trois points se tiennent :
 *
 * 1. **La ligne est impossible à rater** (§97, RFT-UX-008). Un `.rb-label` de plus dans un bandeau
 *    qui en porte déjà ne disait rien de particulier — la ligne prend l'aplat `--rb-warning` de
 *    `rb-bd-chain.css`, la MÊME teinte que la bande d'état affiche au même moment (« reaction
 *    seulement », 309.1.a). Deux repères d'un même moment, une seule couleur.
 * 2. **Chaque Reaction offerte porte le nom de sa carte** (`playLabel`) : elles arrivent côte à
 *    côte et rien d'autre ne les décrit, là où le panneau de sélection nomme déjà la sienne.
 * 3. **Le PASS reste en tête**, parce que le serveur le met en tête (`forReactionWindow`) : §41
 *    veut que l'action qui permet de continuer soit toujours au même endroit, et cet ordre-là
 *    n'est pas construit ici — la règle 1 de ce fichier vaut aussi pour l'ordre.
 */
function reactionPanel(view, on) {
    return [
        // Sans puce (`#sans-puce`), comme l'annonce de la Main Phase : la ligne dit le moment, elle
        // n'est pas un geste dont le moment se discute. Ce qu'elle doit être est IMPOSSIBLE À RATER
        // (§97), et c'est l'aplat qui s'en charge — un `§359.3.c` de plus dans un bandeau
        // d'alerte n'ajoute qu'un chiffre à écarter, exactement ce qu'un moment d'urgence ne veut
        // pas. La 338.1.b reste au survol du PASS (`TITLES`).
        alertLine('Fenêtre de Reactions — vous pouvez répondre', null),
        ...view.legalActions.map((action) => button(
            action,
            on.submit,
            // `--rb-primary` est l'accent d'ACTION du thème, celui qui marque déjà les cartes
            // jouables du plateau et de la main (`rb-bd-play.css`) : jouer une Reaction est ce
            // que ces cartes-là promettaient. Le PASS garde la teinte de la fenêtre.
            action.id.startsWith('play:') ? 'btn-primary' : 'btn-warning',
            action.id.startsWith('play:') ? playLabel(action, view.hand) : null,
        )),
    ];
}

/** L'item Pending de la Chain, celui dont on est en train de payer le coût (354.2). */
function pendingCard(view) {
    const items = view.chain?.items ?? [];

    return items.find((item) => item.status === 'pending')?.card ?? null;
}

/*
 * Le coût imprimé de la carte qu'on paie.
 *
 * Il vient de la carte décrite par `projection.chain`, et non d'un champ que la liste d'actions
 * porterait : c'est la même source que le moteur lit pour construire le `CardCost` (l'entité de
 * corpus), donc l'écran ne peut pas afficher un coût que le moteur ne facturerait pas.
 */
function costLine(card) {
    const node = document.createElement('span');
    node.className = 'rb-pay__cost';

    if (!card) {
        node.textContent = '—';

        return node;
    }

    node.append(
        span('rb-runes__l', 'energy'), span('', String(card.energy ?? 0)),
        span('rb-runes__l', 'power'), span('', String(card.power ?? 0)),
    );

    return node;
}

/**
 * Les solutions, chacune une puce sélectionnable.
 *
 * `.rb-pay__rune` du thème porte un bouton dont l'état se dit par `aria-pressed` — c'est le
 * composant, employé pour l'unité que le moteur offre réellement. `.is-suggested` marque le rang 0,
 * la proposition du moteur, et le thème la trace en pointillé (§12.13 : un pointillé `--rb-primary`
 * sur fond `--rb-primary` serait invisible, d'où le `--rb-void` qu'il emploie).
 */
function solutions(options, selected, choose) {
    const host = document.createElement('div');
    host.className = 'rb-pay__runes';

    options.forEach((option, index) => {
        const chip = document.createElement('button');
        chip.type = 'button';
        chip.className = `rb-pay__rune${index === 0 ? ' is-suggested' : ''}`;
        chip.setAttribute('aria-pressed', String(index === selected));
        chip.setAttribute('aria-label', describeSpends(option));
        chip.title = describeSpends(option);
        chip.textContent = String(index + 1);
        chip.addEventListener('click', () => choose(index));
        host.append(chip);
    });

    return host;
}

/** Ce qu'une solution consomme, en toutes lettres : sans ça, un rang seul serait illisible. */
function describeSpends(option) {
    const spends = option.spends ?? [];

    if (spends.length === 0) {
        return 'Rien à dépenser — le pool suffit déjà';
    }

    return spends
        .map((spend) => `${spend.mode === 'recycle' ? 'Recycle' : 'Exhaust'} ${spend.cardId}`)
        .join(' · ');
}

/* `totalLine` et non `total` : `count()`, plus bas, déclare une locale de ce nom, et deux
   « total » dans un même module se relisent mal même quand les portées ne se croisent pas. */
function totalLine(available, selected) {
    const node = document.createElement('p');
    node.className = 'rb-pay__total mb-0';
    node.append(
        span('', `solution ${selected + 1} / ${available}`),
        // 358.2 : une solution offerte couvre le coût par construction — le moteur n'énumère que
        // des paiements légaux. Le mot le dit plutôt que de laisser le joueur le supposer.
        span('', 'coût couvert'),
    );
    node.classList.add('is-met');

    return node;
}

/**
 * Le dernier pas accompli, et la règle qui l'a produit.
 *
 * `step` vaut `null` quand le moteur n'avait rien à faire ; on efface alors plutôt que de laisser
 * à l'écran une narration qui ne correspond plus à l'état affiché.
 *
 * @param {HTMLElement} host
 * @param {?object}     step  le `data.step` de `POST /advance`
 */
export function renderStep(host, step) {
    if (!step) {
        return clear(host);
    }

    const narrate = NARRATION[step.actionId];
    host.replaceChildren(line(
        // Un identifiant inconnu n'est pas une erreur bruyante ici, contrairement à un `kind` :
        // celui-ci sert à afficher une phrase, pas à décider quoi faire. On montre l'identifiant
        // brut, ce qui reste vrai et se remarque.
        narrate ? narrate(step.detail ?? {}) : step.actionId,
        step.rule,
    ));
    // UX §71 — la représentation courte du pas. Elle est portée par un attribut et jouée par le
    // CSS : rien ici n'attend, donc l'animation ne retarde jamais la requête suivante. Le contenu
    // vient d'être remplacé, donc l'élément est neuf et son animation repart d'elle-même — y
    // compris entre deux pas de même famille, qu'un attribut inchangé n'aurait pas relancés.
    host.dataset.step = familyOf(step.actionId);
    host.hidden = false;
}

/**
 * La famille d'un pas — **le préfixe que le moteur écrit lui-même**, jamais une taxonomie inventée.
 *
 * `TurnTaskId` nomme ses valeurs `phase:tâche` (`draw:card`, `channel:runes`, `main:rune_pool`…) et
 * les pas de chaîne portent `chain:` (`chain:resolve`, `chain:pass_priority`…). Découper sur le
 * deux-points rend donc exactement le vocabulaire du moteur ; `pass` (305), qui n'en a pas, est sa
 * propre famille. `rb-bd-chain.css` décide ce que chacune vaut à l'écran, et n'en distingue que
 * trois : une direction par famille serait de la décoration, le MOT porte déjà (§17).
 *
 * **Deux lecteurs et une seule découpe** : `RULE_CHIP_FAMILIES` s'en sert aussi, sur des
 * identifiants d'ACTION (`play:{instance}`, `add:recycle:{instance}`, `move:{instance}:{location}`)
 * et non de pas. C'est le même fait dans les deux cas — le verbe que le moteur a écrit devant le
 * premier deux-points — et en découper une seconde fois ailleurs serait la taxonomie inventée que
 * ce commentaire refuse.
 *
 * `export` pour le test unitaire, même raison que `playHere()` : une découpe unique mérite une
 * épreuve unique, et c'est exactement ce qu'un export rend possible.
 */
export function familyOf(actionId) {
    return String(actionId ?? '').split(':')[0];
}

/** Rien à afficher : ni bouton, ni narration. */
export function clear(host) {
    host.replaceChildren();
    // La famille du dernier pas part avec lui : la laisser ferait animer le prochain panneau
    // d'action — un bouton `Play` — comme s'il était le résultat d'un pas du moteur.
    delete host.dataset.step;
    host.hidden = true;
}

/**
 * Le bouton « tour suivant ».
 *
 * Il existe parce que la boucle s'arrête à la fin d'un tour (317.3) : sans lui, l'écran
 * enchaînerait les tours indéfiniment et personne ne verrait rien. Reprendre est donc un geste,
 * ce qui est aussi la seule façon d'observer une partie qui, faute de combat, ne se termine que
 * par épuisement des decks.
 */
export function renderResume(host, onResume) {
    const resume = document.createElement('button');
    resume.type = 'button';
    resume.className = 'btn btn-outline-light btn-sm';
    resume.textContent = 'Tour suivant';
    resume.addEventListener('click', () => onResume());

    host.append(resume);
    host.hidden = false;
}

function button(action, submit, variant, override = null) {
    const element = document.createElement('button');
    element.type = 'button';
    element.className = `btn ${variant} btn-sm`;
    // L'identifiant vient de `legalActions`, jamais d'ici — règle 1 du bandeau de ce fichier.
    element.dataset.actionId = action.id;
    if (TITLES[action.id]) {
        element.title = TITLES[action.id];
    }
    element.append(override ?? label(action));
    // La puce répond à « quand ai-je le droit ? », donc seuls les deux gestes dont le moment se
    // discute la portent — voir `#sans-puce`. Un `rule` absent ne pose rien plutôt qu'une puce
    // vide, qui se lirait comme un `§` seul.
    if (RULE_CHIP_FAMILIES.has(familyOf(action.id)) && action.rule) {
        element.append(span('rb-ruleref', action.rule));
    }
    element.addEventListener('click', () => submit(action.id));

    return element;
}

/** Un bouton qui n'envoie aucune Command : consulter (§14) et annuler (RFT-UX-014). */
function plainButton(text, variant, onClick) {
    const element = document.createElement('button');
    element.type = 'button';
    element.className = `btn ${variant} btn-sm`;
    element.textContent = text;
    element.addEventListener('click', onClick);

    return element;
}

function label(action) {
    return document.createTextNode(LABELS[action.id] ?? action.id);
}

/**
 * La carte sélectionnée, avec ce qu'il faut pour décider : son nom et son coût (UX §33 — « afficher
 * son Cost pertinent »). Les deux viennent de la projection, qui les a lus dans le corpus.
 */
function cardLine(card) {
    const node = document.createElement('p');
    node.className = 'rb-label mb-0';
    node.append(card.name ?? card.cardId ?? '—');
    node.append(' ', span('rb-runes__l', 'energy'), ' ', span('', String(card.energy ?? 0)));
    node.append(' ', span('rb-runes__l', 'power'), ' ', span('', String(card.power ?? 0)));

    return node;
}

function line(text, rule) {
    const paragraph = document.createElement('p');
    paragraph.className = 'rb-label mb-0';
    paragraph.append(text);
    if (rule) {
        paragraph.append(' ', span('rb-ruleref', rule));
    }

    return paragraph;
}

/**
 * La même ligne, mais qu'on ne peut pas manquer (§97).
 *
 * Une classe de plus et rien d'autre : le contenu, la puce de règle et la structure restent ceux
 * de `line()`, pour qu'une ligne mise en avant reste la même chose qu'une ligne. `rb-bd-chain.css`
 * porte l'emphase et dit pourquoi le thème ne l'avait pas.
 */
function alertLine(text, rule) {
    const paragraph = line(text, rule);
    paragraph.classList.add('rb-bd-turn__alert');

    return paragraph;
}

function count(list, one, many, none) {
    const total = Array.isArray(list) ? list.length : 0;

    return total === 0 ? none : `${total} ${total === 1 ? one : many}`;
}

function span(className, content) {
    const element = document.createElement('span');
    element.className = className;
    element.textContent = content;

    return element;
}
