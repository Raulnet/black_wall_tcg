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
 * | `discretionary`, une carte sélectionnée | `Play` + `Cancel` + le détail de la carte | 353 |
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
 * — et c'est ce que UX §57 demande d'écrire. La puce de règle affiche `305` à côté, et l'infobulle
 * dit les deux : le libellé ne remplace jamais la règle, il la présente.
 */
const LABELS = {
    pass: 'End Turn',
    'chain:pass_priority': 'Pass Priority',
};

const TITLES = {
    pass: '305 — passer : ne rien faire, et finir la phase. C’est la dernière décision du tour.',
    'chain:pass_priority': '338.1.b — passer Priority. Quand tous ont passé d’affilée, la Chain résout (339.1).',
};

/**
 * La zone d'action principale, rendue pour ce que le moteur attend.
 *
 * @param {HTMLElement} host    le conteneur servi par le gabarit (`[data-turn-actions]`)
 * @param {object}      view    `{kind, awaiting, legalActions, chain, viewerSeat, selection, solution}`
 * @param {object}      on      `{submit, cancel, details, chooseSolution}`
 */
export function renderControl(host, view, on) {
    const rendered = BY_KIND[view.kind]?.(view, on);

    if (!rendered) {
        return clear(host);
    }

    host.replaceChildren(...rendered);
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
        line('Votre phase principale', view.awaiting.rule),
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
 * **`action` est `null` pour une carte injouable, et c'est un cas NORMAL, pas un raccourci
 * défensif** : §14 fait de la consultation un droit de toute carte, donc `selectInHand()` accepte
 * la sélection et `revalidateSelection()` la relit à chaque projection — les deux posent
 * explicitement `action: null` quand `legalActions` n'offre rien pour cette instance. Le panneau
 * rend alors les deux gestes qui restent vrais, Détails et Cancel, sans bouton `Play` — en
 * afficher un qui promettrait un `422` serait pire que l'absence (§29). Trouvé en cliquant une
 * carte injouable d'une vraie partie : le panneau lisait `action.rule` sans garde et l'écran
 * tombait en `Blocked` sur une consultation parfaitement légitime.
 */
function selectionPanel(view, on) {
    const { card, action } = view.selection;
    const nodes = [cardLine(card, action?.rule ?? null)];

    if (action) {
        nodes.push(button(action, on.submit, 'btn-primary'));
    }

    if (card.cardId) {
        nodes.push(plainButton('Détails', 'btn-outline-light', () => on.details(card.cardId)));
    }

    nodes.push(plainButton('Cancel', 'btn-outline-secondary', () => on.cancel()));

    return nodes;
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
 * **Ce qui reste à faire ici, et qui est de la tranche UX** : un `play:{id}` n'a pas d'entrée dans
 * `LABELS`, donc son bouton affiche l'identifiant brut. C'est « vrai et ça se remarque » comme la
 * table le promet, et ce n'est pas présentable — la carte est déjà décrite par la projection, donc
 * le libellé se prendra là (`cardLine()` le fait déjà pour le paiement).
 */
function reactionPanel(view, on) {
    return [
        line('Fenêtre de Reactions — vous pouvez répondre', view.awaiting.rule),
        ...view.legalActions.map((action) => button(action, on.submit, 'btn-warning')),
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
    host.hidden = false;
}

/** Rien à afficher : ni bouton, ni narration. */
export function clear(host) {
    host.replaceChildren();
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
    element.append(override ?? label(action), span('rb-ruleref', action.rule ?? ''));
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
function cardLine(card, rule) {
    const node = document.createElement('p');
    node.className = 'rb-label mb-0';
    node.append(card.name ?? card.cardId ?? '—');
    node.append(' ', span('rb-runes__l', 'energy'), ' ', span('', String(card.energy ?? 0)));
    node.append(' ', span('rb-runes__l', 'power'), ' ', span('', String(card.power ?? 0)));
    if (rule) {
        node.append(' ', span('rb-ruleref', rule));
    }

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
