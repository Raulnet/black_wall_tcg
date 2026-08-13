/*
 * LE TRASH, CONSULTABLE — UX §67, et la 108.2.d qui le fonde.
 *
 * « *Le contenu du Trash étant Public, il doit pouvoir être consulté* » : la case du plateau montre
 * la carte du dessus et son compte, ce qui répond à « combien » mais jamais à « lesquelles ». Un
 * joueur qui ne peut pas relire les sorts déjà résolus joue sans une information que la table lui
 * donne — d'où ce tiroir.
 *
 * **Un tiroir et pas une modale**, et c'est le même arbitrage que partout ailleurs dans ce dépôt :
 * `offcanvas` de Bootstrap thémé par `.rb-kpi-drawer` (§12.7), le composant que le journal des
 * décisions emploie déjà. Lui en donner un second serait deux tiroirs qui se ressemblent.
 *
 * **LES DEUX SIÈGES, et c'est la règle.** 108.2.d rend le Trash public : masquer celui d'en face
 * serait un masquage que le règlement ne demande pas. Le contenu vient de `projection.seats[].trash`
 * — donc du serveur, qui a lu le corpus — et jamais d'un assemblage fait ici : dire qu'une carte
 * porte tel nom demande de connaître le corpus (task-09).
 *
 * Il ne fait **aucune Command** : consulter n'est pas un geste de jeu (UX §14).
 */

/**
 * Branche l'ouverture du tiroir sur les deux cases de Trash.
 *
 * Le geste est le **clic**, comme partout : UX §13 fait du clic l'interaction principale d'une
 * carte, et une pile n'est qu'une carte de plus. Rien ne part vers le moteur, donc le garde du
 * double envoi et l'état UX ne sont pas concernés — c'est précisément ce que §14 exige.
 *
 * @param {HTMLElement} board
 * @param {function(string): void} open appelé avec le côté (`p1` / `p2`)
 */
export function bindTrash(board, open) {
    for (const slot of board.querySelectorAll('[data-pile="trash"]')) {
        slot.addEventListener('click', (event) => {
            // Ne jamais avaler le clic d'une carte : la case de Trash ne porte aucune action de
            // jeu, mais un futur geste posé dessus doit rester atteignable.
            event.stopPropagation();
            open(slot.dataset.side);
        });

        slot.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                open(slot.dataset.side);
            }
        });
    }
}

/**
 * Remplit le tiroir avec le Trash d'un siège.
 *
 * L'ordre servi est celui de la zone ; on l'inverse à l'affichage pour que **la carte du dessus
 * vienne en premier**. C'est la seule façon de lire une défausse à une table — et c'est aussi la
 * carte que la case du plateau montre, donc l'œil retrouve ce qu'il vient de quitter.
 *
 * @param {HTMLElement} host
 * @param {HTMLElement} title
 * @param {string}      name  le nom du siège, tel que la projection le sert
 * @param {Array<object>} cards
 */
export function renderTrash(host, title, name, cards) {
    title.textContent = `Trash — ${name}`;

    if (cards.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'rb-empty__text mb-0';
        empty.textContent = 'Rien dans ce Trash.';
        host.replaceChildren(empty);

        return;
    }

    // Une liste ORDONNÉE : l'ordre du Trash est une information (359.3.d y empile les sorts
    // résolus), et un `<ul>` dirait qu'il n'en a pas. Aucun numéro n'est affiché — ce qu'on lit
    // est « du dessus vers le fond », pas un rang.
    const list = document.createElement('ol');
    list.className = 'rb-trash__list';

    for (const card of [...cards].reverse()) {
        list.append(entry(card));
    }

    host.replaceChildren(list);
}

function entry(card) {
    const item = document.createElement('li');
    item.className = 'rb-trash__item';
    item.dataset.cardId = card.cardId;

    const name = document.createElement('span');
    name.className = 'rb-trash__name';
    name.textContent = card.name ?? card.cardId;

    const id = document.createElement('span');
    id.className = 'rb-trash__id';
    id.textContent = card.cardId;

    item.append(name, id);

    return item;
}
