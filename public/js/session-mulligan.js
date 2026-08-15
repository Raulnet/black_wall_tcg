/*
 * La modale de mulligan — règle 117, la seule décision de la mise en place.
 *
 * Elle est branchée sur `awaiting`, et sur rien d'autre. C'est tout le contrat de §12.12 :
 * ce module ne regarde jamais le plateau pour deviner si une décision est attendue, il lit
 * un champ que le moteur a rempli. La différence n'est pas théorique — un écran qui déduirait
 * « le mulligan est en cours » de « les deux mains font quatre cartes » se tromperait dès le
 * premier tour, 117.2 remettant la main à quatre.
 *
 * TROIS RÈGLES QUE CE FICHIER APPLIQUE, ET QU'IL NE FAUT PAS ASSOUPLIR :
 *
 * 1. **Un `kind` inconnu est une erreur bruyante.** Pas de `default:` qui retombe sur un
 *    plateau en lecture seule : ça masquerait un blocage de partie au lieu de le signaler.
 *    Les neuf valeurs du vocabulaire sont fermées ; six n'ont pas encore de producteur, et
 *    le jour où l'une arrive, on doit le voir. **L'aiguillage a déménagé dans
 *    `session-play.js`** le jour où une deuxième attente a eu un producteur (la 410.1) : une
 *    valeur nouvelle trouvait sinon deux réponses différentes selon le module appelé le
 *    premier. Ce fichier ne rend plus que la sienne.
 *
 * 2. **Le front ne fabrique jamais un identifiant d'action.** La sélection de cartes est
 *    convertie en action en **cherchant** l'entrée correspondante dans `legalActions`. Si
 *    aucune ne correspond, on n'envoie rien : construire `declared:0,2` à la main marcherait
 *    aujourd'hui et ferait de ce fichier une seconde implémentation de 117.1, qui divergerait.
 *
 * 3. **La décision n'est pas rejouée depuis la réponse.** Une action réussie déclenche un
 *    rechargement de `GET /state` : c'est le seul chemin par lequel un état atteint l'écran,
 *    y compris ici. Rendre le plateau depuis la réponse de l'action donnerait deux
 *    sérialisations du même plateau, dont une seule serait éprouvée.
 *
 * 4. **On ne décide pas depuis le passé.** `?sequence=N` rend un état antérieur, et la projection
 *    est calculée sur CET état : remonter à un snapshot où un siège devait encore son mulligan
 *    rouvrait la modale sur une décision déjà prise. Le serveur l'aurait refusée — `seq` périmé,
 *    `409` — mais proposer une action impossible est le défaut, pas la laisser passer.
 */

/** 117.1 — « up to two cards ». Le compteur l'affiche, il ne le décide pas. */
const MAX_SET_ASIDE = 2;

/*
 * Le rail d'étapes de §12.11. Chaque étape porte SON numéro de règle : une mise en place qui
 * ne dit pas d'où vient chaque étape est une mise en place qu'on ne peut pas vérifier, et
 * c'est précisément le moment où une erreur se fige pour toute la partie.
 *
 * `choice` marque la seule qui demande quelque chose — on distingue ce qu'on subit de ce
 * qu'on décide avant même d'y arriver.
 */
const STEPS = [
    { rule: '101', label: 'Légalité' },
    { rule: '111-112', label: 'Legend' },
    { rule: '485.5', label: 'Battlefield' },
    { rule: '114', label: 'Mélanges' },
    { rule: '115', label: 'Ordre' },
    { rule: '116', label: 'Pioche 4' },
    { rule: '117', label: 'Mulligan', choice: true },
    { rule: '118', label: 'Début' },
];

const CARD_IMAGE = '/images/game/riftbound/cards/';

/** Les cartes mises de côté, par position en main. Remis à zéro à chaque ouverture. */
let aside = new Set();
let openFor = null;

/**
 * Affiche — ou retire — la modale, d'après la projection du dernier état.
 *
 * @param {HTMLElement} host   le conteneur vide servi par le gabarit
 * @param {object}      data   le payload de `GET /state`, `state` + `projection`
 * @param {object}      meta   le `meta` de la même réponse — pour `latestSequence`
 * @param {function}    submit appelé avec l'identifiant d'action choisi
 */
export function renderMulligan(host, data, meta, submit) {
    const projection = data.projection;
    if (!projection) {
        // Un jeu sans moteur n'a pas de projection : deux des trois jeux chargés n'ont qu'un
        // règlement. Ce n'est pas une erreur, c'est une partie qui n'existe pas.
        return close(host);
    }

    if (meta && projection.seq !== meta.latestSequence) {
        // Un état antérieur : ce qui y était attendu l'a été, et l'a été il y a longtemps.
        return close(host);
    }

    const awaiting = projection.awaiting ?? { kind: 'none' };

    if (awaiting.kind === 'none') {
        return close(host);
    }

    if (awaiting.kind !== 'mulligan') {
        // Ce module n'est appelé que pour la 117 : l'aiguillage sur `kind` — et le refus bruyant
        // d'une valeur inconnue — vit dans `session-play.js`, une fois pour toutes les attentes.
        // Le garde reste, parce qu'un module qui rend une décision doit pouvoir dire non à ce
        // qui n'est pas la sienne, mais il referme au lieu de lever : ce n'est plus lui qui
        // arbitre le vocabulaire.
        return close(host);
    }

    if (awaiting.seat !== projection.viewerSeat) {
        // La partie attend quelqu'un d'autre. Le plateau reste lisible, sans modale : on ne
        // décide pas à la place d'un autre siège, et le moteur refuserait de toute façon.
        return close(host);
    }

    const seat = projection.seats.find((candidate) => candidate.index === awaiting.seat);
    if (!seat?.hand) {
        // Le siège attendu est le nôtre mais sa main ne nous est pas servie : c'est une
        // incohérence de masquage, pas un cas de bord. La dire vaut mieux qu'une modale vide.
        throw new Error('Le siège attendu est le vôtre, mais sa main n’est pas dans la projection.');
    }

    if (openFor !== `${data.sessionId}:${projection.seq}:${awaiting.seat}`) {
        // Une nouvelle décision : la sélection précédente ne veut plus rien dire. Sans cette
        // remise à zéro, un mulligan enchaîné garderait les positions cochées du précédent —
        // qui désignent d'autres cartes.
        aside = new Set();
        openFor = `${data.sessionId}:${projection.seq}:${awaiting.seat}`;
    }

    paint(host, data, projection, seat, submit);
}

function paint(host, data, projection, seat, submit) {
    host.hidden = false;
    host.replaceChildren(panel(data, projection, seat, submit));

    const first = host.querySelector('.rb-hand__card');
    first?.focus();
}

/**
 * Referme la modale — exporté parce qu'une **autre** attente doit pouvoir la fermer.
 *
 * `openFor` est remis à zéro avec elle : c'est ce qui garantit qu'une décision suivante rouvre
 * sur une sélection vide. Sans ça, un mulligan enchaîné garderait les positions cochées du
 * précédent, qui désignent d'autres cartes.
 */
export function closeMulligan(host) {
    close(host);
}

function close(host) {
    host.hidden = true;
    host.replaceChildren();
    openFor = null;
}

function panel(data, projection, seat, submit) {
    const overlay = el('div', 'rb-setup');
    overlay.setAttribute('role', 'dialog');
    overlay.setAttribute('aria-modal', 'true');
    overlay.setAttribute('aria-label', 'Mulligan');

    const panel = el('div', 'rb-setup__panel');
    panel.append(
        steps(),
        head(),
        lead(),
        hand(seat, data, projection, submit),
        seed(data),
        foot(projection, submit),
    );
    overlay.append(panel);

    return overlay;
}

function steps() {
    const rail = el('div', 'rb-steps');

    for (const step of STEPS) {
        // Tout ce qui précède 117 a été joué par le montage, qui s'arrête à 116 : les étapes
        // antérieures sont donc `is-done` de fait, pas par convention d'affichage.
        const current = step.rule === '117';
        const node = el('div', `rb-step${current ? ' is-current' : ''}${step.choice ? ' is-choice' : ''}`);
        if (!current && STEPS.indexOf(step) < STEPS.length - 1) {
            node.classList.add('is-done');
        }
        node.append(span('rb-step__n', step.rule), span('rb-step__l', step.label));
        rail.append(node);
    }

    return rail;
}

function head() {
    const node = el('div', 'rb-setup__head');
    const title = el('h2', 'rb-setup__title');
    title.textContent = 'Mulligan';
    node.append(title);

    return node;
}

/*
 * « Écartée » n'est pas « défaussée », et le texte doit le dire : 117.1 dit *set aside* et
 * 117.3 *Recycle*, donc les cartes reviennent au fond du deck. Un libellé « défaussées »
 * ferait croire à une perte et changerait la décision.
 */
function lead() {
    const node = el('p', 'rb-setup__lead');
    node.append(
        document.createTextNode('Écartez jusqu’à '),
        strong('deux'),
        document.createTextNode(' cartes. Vous en repiochez autant, puis les écartées sont '),
        strong('Recyclées'),
        document.createTextNode(' — rendues au fond du deck, pas défaussées. '),
        span('rb-ruleref', '117'),
        document.createTextNode(' '),
        span('rb-ruleref', '416'),
    );

    return node;
}

function hand(seat, data, projection, submit) {
    const node = el('div', 'rb-hand mb-4');

    for (const card of seat.hand) {
        node.append(cardButton(card, data, projection, seat, submit));
    }

    return node;
}

function cardButton(card, data, projection, seat, submit) {
    const picked = aside.has(card.position);
    const button = el('button', `rb-hand__card${picked ? ' is-set-aside' : ''}`);
    button.type = 'button';
    button.dataset.position = String(card.position);
    button.dataset.cardId = card.cardId;
    button.setAttribute('aria-pressed', String(picked));

    const image = document.createElement('img');
    image.src = `${CARD_IMAGE}${card.cardId}.png`;
    image.alt = card.name;
    image.loading = 'lazy';
    // Même règle que la fabrique du plateau (`session-play.js` `#draggable-false`) : une `<img>`
    // est nativement glissable, et rien de cet écran ne l'est. Sans ça, saisir une carte de la
    // 117 démarre le drag NATIF de l'image — un fantôme qui suit la souris pour un geste que
    // personne n'écoute. Ici AUCUNE carte n'est saisissable : la 117 se joue au clic (ou au
    // clavier), et une carte écartée l'est par `aria-pressed`, jamais par un déplacement.
    image.draggable = false;

    button.append(image, span('rb-draw__cap d-block mt-1', card.name));
    button.addEventListener('click', () => {
        toggle(card.position);
        paint(document.querySelector('[data-mulligan]'), data, projection, seat, submit);
    });

    return button;
}

/*
 * Le plafond est appliqué à la sélection, jamais à l'envoi.
 *
 * Une troisième carte est simplement refusée sans message : le compteur passe en `is-max` et
 * le geste ne fait rien, ce qui est plus clair qu'une alerte à écarter. La légalité réelle
 * reste celle du moteur — `legalActions` ne contient pas de triplet, donc un contournement de
 * cette ligne ne produirait pas d'action à envoyer.
 */
function toggle(position) {
    if (aside.has(position)) {
        aside.delete(position);

        return;
    }

    if (aside.size < MAX_SET_ASIDE) {
        aside.add(position);
    }
}

/*
 * La graine, et elle seule.
 *
 * §12.11 : afficher la graine est la promesse de déterminisme du projet rendue visible plutôt
 * qu'affirmée. Un compteur global de tirages n'est PAS affiché — `rngDrawCount` a été retiré
 * par `Boardgame` 1.1 au profit d'un compteur par opération nommée, et en republier un global
 * donnerait un nombre faux.
 */
function seed(data) {
    const node = el('div', 'rb-seed');
    node.append(
        span('rb-seed__k', 'rngSeed'),
        span('rb-seed__v', String(data.seed)),
        span('', '— la partie est rejouable à l’identique'),
    );

    return node;
}

/*
 * Le bouton porte l'action réelle : « Garder cette main » à zéro, « Mulligan de n » sinon.
 * Jamais « Valider », qui ne dit pas ce qui va se passer.
 */
function foot(projection, submit) {
    const node = el('div', 'rb-setup__foot');
    const count = aside.size;

    const action = actionFor(projection, aside);
    const button = el('button', 'btn btn-primary');
    button.type = 'button';
    button.textContent = count === 0 ? 'Garder cette main' : `Mulligan de ${count}`;
    button.disabled = action === null;
    button.addEventListener('click', () => submit(action.id));

    const counter = el('span', `rb-mull__count${count === MAX_SET_ASIDE ? ' is-max' : ''}`);
    counter.textContent = `${count} / ${MAX_SET_ASIDE} écartée${count > 1 ? 's' : ''}`;

    node.append(button, counter);

    return node;
}

/**
 * L'action légale qui correspond à la sélection — **cherchée, jamais construite**.
 *
 * C'est la règle 2 du bandeau de tête, et la ligne qui la rend vraie. Le moteur a énuméré les
 * onze décisions que 117.1 ouvre sur une main de quatre ; le rôle de cet écran s'arrête à
 * retrouver laquelle a été désignée. Rendre `null` désactive le bouton, ce qui est le bon
 * comportement d'un écran qui ne sait pas ce qu'il enverrait.
 */
function actionFor(projection, selection) {
    const wanted = [...selection].sort((a, b) => a - b).join(',');

    return projection.legalActions.find(
        (action) => [...action.setAside].sort((a, b) => a - b).join(',') === wanted,
    ) ?? null;
}

function el(tag, className) {
    const node = document.createElement(tag);
    if (className) {
        node.className = className;
    }

    return node;
}

function span(className, content) {
    const node = el('span', className);
    node.textContent = content;

    return node;
}

function strong(content) {
    const node = document.createElement('strong');
    node.textContent = content;

    return node;
}
