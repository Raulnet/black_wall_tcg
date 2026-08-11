/*
 * Le tour — ce que l'écran affiche entre deux pas, et le seul bouton qu'il offre.
 *
 * Ce module est le pendant de `session-mulligan.js` pour l'attente que la structure du tour
 * produit : la 410.1, quand la Main Phase attend le joueur actif. Il obéit aux mêmes règles, et
 * pour les mêmes raisons :
 *
 * 1. **Il ne fabrique aucun identifiant d'action.** Le bouton est construit à partir de
 *    `legalActions`, entrée par entrée. Écrire `pass` en dur marcherait aujourd'hui et ferait de
 *    ce fichier une seconde implémentation de la 305, qui divergerait le jour où la Main Phase
 *    ouvrira autre chose.
 * 2. **Il ne décide pas de la légalité.** Une liste vide veut dire qu'on n'a rien à jouer, pas
 *    qu'il faut chercher pourquoi.
 * 3. **Il ne rythme pas la partie non plus.** La boucle de pas vit dans `session-play.js`, qui est
 *    le seul endroit à connaître `GET /state` ; ici on rend ce qu'on a reçu.
 *
 * Ce qu'il affiche quand personne n'attend rien : **le dernier pas accompli**, avec la règle qui
 * l'a rendu Outstanding. C'est ce qui rend un tour lisible — cinq snapshots défilent sans qu'un
 * joueur touche à rien, et sans cette ligne l'écran changerait tout seul sans dire pourquoi.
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
    pass: () => 'Phase principale passée',
};

/**
 * Le bouton de la 305 — ou rien, quand la partie n'attend pas ce siège.
 *
 * @param {HTMLElement} host   le conteneur vide servi par le gabarit
 * @param {object}      data   le payload de `GET /state`
 * @param {function}    submit appelé avec l'identifiant d'action choisi
 */
export function renderTurnActions(host, data, submit) {
    const projection = data.projection;
    const awaiting = projection.awaiting;

    if (awaiting.seat !== projection.viewerSeat || projection.legalActions.length === 0) {
        // La partie attend quelqu'un d'autre — ou nous, sans rien à lui offrir. Le plateau reste
        // lisible dans les deux cas ; on ne décide pas à la place d'un autre siège.
        return clear(host);
    }

    // **Une action portée par une carte se joue SUR la carte**, pas dans le bandeau. Le critère
    // est `instanceId` et non une liste d'identifiants : le serveur le sert précisément pour dire
    // « celle-ci désigne un objet du plateau », et une liste écrite ici redeviendrait une seconde
    // connaissance des actions du jeu. Sans ce filtre, une Main Phase à cinq runes afficherait
    // onze boutons pour ce que le plateau montre déjà.
    const buttons = projection.legalActions.filter((action) => !action.instanceId);

    host.replaceChildren(
        line('Votre phase principale', awaiting.rule),
        ...buttons.map((action) => button(action, submit)),
    );
    host.hidden = false;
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

function button(action, submit) {
    const element = document.createElement('button');
    element.type = 'button';
    element.className = 'btn btn-primary btn-sm';
    // L'identifiant vient de `legalActions`, jamais d'ici — règle 1 du bandeau de ce fichier.
    element.dataset.actionId = action.id;
    element.append(label(action), span('rb-ruleref', action.rule ?? ''));
    element.addEventListener('click', () => submit(action.id));

    return element;
}

/*
 * Le libellé d'une action, par son identifiant.
 *
 * La table est ici et pas dans le payload : un libellé est de l'affichage, et le serveur qui
 * l'enverrait déciderait de la langue de l'écran. Un identifiant absent de la table s'affiche
 * tel quel — visible, et vrai.
 */
const LABELS = { pass: 'Passer' };

function label(action) {
    return document.createTextNode(LABELS[action.id] ?? action.id);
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
