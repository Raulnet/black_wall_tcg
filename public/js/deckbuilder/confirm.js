/*
 * Une confirmation destructive.
 *
 * **Pas `window.confirm`.** Une boîte native ne peut ni être thémée, ni contenir la liste
 * de ce qui va disparaître — et c'est précisément ce qu'on veut relire avant de dire oui :
 * une confirmation qui demande seulement « êtes-vous sûr ? » ne donne rien à vérifier.
 *
 * Le bouton destructif porte `--rb-danger-text` et **jamais** `--rb-danger` en fond : §2.3
 * interdit ce dernier sous du texte. Le focus part sur *Annuler*, parce qu'une modale qui
 * arme le bouton destructif sous la touche Entrée transforme une confirmation en piège.
 */

let element = null;
let modal = null;
let resolver = null;

/**
 * @param {{title: string, message: string, inventory: string[], confirmLabel: string}} options
 * @return {Promise<boolean>}
 */
export function confirmDestructive({ title, message, inventory = [], confirmLabel = 'Confirm' }) {
    ensureModal();

    element.querySelector('[data-confirm-title]').textContent = title;
    element.querySelector('[data-confirm-message]').textContent = message;

    const list = element.querySelector('[data-confirm-inventory]');
    list.replaceChildren();
    inventory.forEach((entry) => {
        const item = document.createElement('li');
        item.textContent = entry;
        list.appendChild(item);
    });
    list.hidden = inventory.length === 0;

    element.querySelector('[data-confirm-accept]').textContent = confirmLabel;
    modal.show();

    return new Promise((resolve) => {
        resolver = resolve;
    });
}

function ensureModal() {
    if (element) {
        return;
    }

    element = document.createElement('div');
    element.className = 'modal fade';
    element.tabIndex = -1;
    element.setAttribute('aria-labelledby', 'confirm-title');

    const dialog = document.createElement('div');
    dialog.className = 'modal-dialog';

    const content = document.createElement('div');
    content.className = 'modal-content';

    const header = document.createElement('div');
    header.className = 'modal-header';
    const title = document.createElement('h2');
    title.className = 'rb-hud-title';
    title.id = 'confirm-title';
    title.setAttribute('data-confirm-title', '');
    header.appendChild(title);

    const body = document.createElement('div');
    body.className = 'modal-body';
    const message = document.createElement('p');
    message.setAttribute('data-confirm-message', '');
    const inventory = document.createElement('ul');
    inventory.setAttribute('data-confirm-inventory', '');
    body.append(message, inventory);

    const footer = document.createElement('div');
    footer.className = 'modal-footer';

    const cancel = document.createElement('button');
    cancel.type = 'button';
    cancel.className = 'btn btn-secondary';
    cancel.setAttribute('data-confirm-cancel', '');
    cancel.textContent = 'Cancel';

    const accept = document.createElement('button');
    accept.type = 'button';
    accept.className = 'btn btn-secondary rb-rail rb-rail--danger';
    accept.setAttribute('data-confirm-accept', '');

    footer.append(cancel, accept);
    content.append(header, body, footer);
    dialog.appendChild(content);
    element.appendChild(dialog);
    document.body.appendChild(element);

    modal = new bootstrap.Modal(element);

    accept.addEventListener('click', () => settle(true));
    cancel.addEventListener('click', () => settle(false));
    // Fermer par `Échap` ou par le fond est un refus, pas une absence de réponse : sans
    // cela, la promesse resterait en attente et l'appelant serait bloqué pour toujours.
    element.addEventListener('hidden.bs.modal', () => settle(false));
    element.addEventListener('shown.bs.modal', () => cancel.focus());
}

function settle(value) {
    if (resolver === null) {
        return;
    }

    const resolve = resolver;
    resolver = null;
    resolve(value);
    modal.hide();
}
