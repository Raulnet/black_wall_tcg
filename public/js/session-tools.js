/*
 * LA COLONNE D'OUTILS — ce qui agit sur la PARTIE et non sur le jeu.
 *
 * Un seul outil aujourd'hui, le retour arrière, et une structure faite pour en accueillir d'autres :
 * la colonne est un conteneur, pas un bouton flottant. Ce qui viendra s'y ajouter (rejouer un pas,
 * exporter un état) sera un `<button>` de plus et un `bind*` de plus, jamais un second endroit d'où
 * l'écran parle au serveur.
 *
 * CE QUE CE MODULE NE FAIT PAS, et qui est la moitié du contrat :
 *
 *  1. **Il n'envoie rien lui-même.** L'appelant lui passe `rollback(target)`, qui traverse le
 *     `CommandChannel` de `session-play.js` — le garde du double envoi doit rester unique, sinon un
 *     clic ici et un pas de la boucle partiraient ensemble.
 *  2. **Il ne repeint pas le plateau.** Il rend `true`/`false` et laisse l'appelant recharger par le
 *     chemin normal. `GET /state` reste le seul chemin par lequel un état atteint l'écran, et un
 *     second rendu depuis la réponse du retour donnerait deux sérialisations du même plateau.
 *  3. **Il ne décide d'aucune cible.** Les points de reprise viennent de
 *     `GET /api/sessions/{id}/rollback`, où ils se dérivent d'un `GROUP BY` sur les rangs. Les
 *     recalculer ici demanderait au navigateur de savoir où commence un tour.
 *
 * <a id="rien-n-est-supprime"></a>
 * **La modale dit ce qui se passe, y compris la moitié qui rassure.** Un retour arrière AJOUTE un
 * état dont le contenu est la copie de l'état visé ; rien n'est supprimé, et l'historique reste
 * lisible en entier. Le taire ferait croire qu'on efface douze tours, ce qui est exactement ce qui
 * empêcherait de se servir d'un outil de mise au point.
 */

/**
 * Branche le retour arrière sur la colonne d'outils.
 *
 * @param {HTMLElement} host    la colonne (`[data-tools]`), qui porte les deux URL
 * @param {object}      hooks   `sequence()` rend le rang courant, `rollback(target)` envoie
 */
export function bindRollback(host, hooks) {
    const modal = document.getElementById('rollback-modal');
    const open = host?.querySelector('[data-rollback-open]');
    if (!host || !modal || !open || !window.bootstrap) {
        return;
    }

    const list = modal.querySelector('[data-rollback-list]');
    const summary = modal.querySelector('[data-rollback-summary]');
    const confirm = modal.querySelector('[data-rollback-confirm]');
    const dialog = window.bootstrap.Modal.getOrCreateInstance(modal);

    let chosen = null;

    open.addEventListener('click', async () => {
        chosen = null;
        confirm.disabled = true;
        summary.textContent = '';
        list.replaceChildren(skeleton());
        dialog.show();

        render(list, await targets(host.dataset.targetsUrl), (target) => {
            chosen = target;
            confirm.disabled = false;
            summary.textContent = phrase(target, hooks.sequence());
        });
    });

    confirm.addEventListener('click', async () => {
        if (chosen === null) {
            return;
        }

        // Fermée AVANT l'envoi : la réponse fait repartir la boucle de pas, et une modale encore
        // ouverte par-dessus un plateau qui s'anime cacherait précisément ce qu'on est venu voir.
        dialog.hide();
        confirm.disabled = true;

        await hooks.rollback(chosen.sequence);
    });

    /*
     * L'outil s'allume quand il a quelque chose à offrir. Il reste VISIBLE et éteint dans le cas
     * contraire — une commande qui disparaîtrait dirait « elle n'existe pas » là où elle attend
     * seulement qu'un tour ait été joué.
     *
     * Rafraîchi à chaque projection par l'appelant, sans quoi le bouton resterait éteint pour toute
     * la partie après une ouverture de page au premier tour.
     */
    return async function refresh() {
        const available = await targets(host.dataset.targetsUrl);
        open.disabled = available.length === 0;
    };
}

async function targets(url) {
    try {
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        const body = await response.json();

        return response.ok && body.success ? body.data.targets : [];
    } catch {
        // Une liste vide n'est pas un mensonge ici : elle veut dire « aucun point de reprise à
        // offrir », ce qui est la conduite juste quand on n'a pas pu les demander. Le retour lui-même
        // reste refusé par le serveur si on en visait un quand même.
        return [];
    }
}

/*
 * Un point de reprise par ligne, du plus ancien au plus récent — l'ordre du serveur, jamais retrié.
 *
 * Deux notes possibles et elles ne s'excluent pas dans les faits mais dans l'affichage : « avant le
 * mulligan » l'emporte, parce que c'est ce qu'un joueur cherche quand il vise le tout début. Le
 * snapshot 0 EST le début du tour 1 (les deux sont un seul état) ; afficher « tour 1 » tout court y
 * serait exact et illisible.
 */
function render(list, available, onPick) {
    if (available.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'rb-label text-body-secondary mb-0';
        empty.textContent = 'Aucun point de reprise : la partie est encore à son premier état.';
        list.replaceChildren(empty);

        return;
    }

    list.replaceChildren(...available.map((target) => {
        const item = document.createElement('label');
        item.className = 'rb-rollback__item';

        const radio = document.createElement('input');
        radio.type = 'radio';
        radio.name = 'rollback-target';
        radio.className = 'form-check-input mt-0';
        radio.addEventListener('change', () => onPick(target));

        item.append(radio, span('rb-rollback__seq', `#${target.sequence}`), span('rb-rollback__label', label(target)));

        const note = target.setup ? 'avant le mulligan' : (target.current ? 'tour courant' : '');
        if (note !== '') {
            item.append(span('rb-rollback__note', note));
        }

        return item;
    }));
}

function label(target) {
    return target.setup ? 'Montage — avant le mulligan (117)' : `Début du tour ${target.turn}`;
}

/*
 * La phrase de confirmation — elle nomme les DEUX rangs.
 *
 * « On revient au 14 » ne dit pas ce qu'on laisse derrière ; « du 27 au 14 » se relit après coup, et
 * c'est la même paire que la réponse du serveur publie (`from` et `to`).
 */
function phrase(target, seq) {
    const from = seq === null ? 'l’état courant' : `l’état #${seq}`;

    return `La partie reprendra à ${label(target).toLowerCase()} (#${target.sequence}), depuis ${from}. `
        + 'Les états intermédiaires restent lisibles.';
}

function skeleton() {
    const node = document.createElement('div');
    node.className = 'rb-skeleton rb-skeleton--line';

    return node;
}

function span(className, text) {
    const node = document.createElement('span');
    node.className = className;
    node.textContent = text;

    return node;
}
