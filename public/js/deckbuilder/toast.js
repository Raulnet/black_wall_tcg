/*
 * Notifications. Aucun `fetch`, aucun état partagé — on lui donne un message, il l'affiche.
 *
 * **Un succès de mutation ne produit jamais de toast.** Construire un deck, c'est quarante
 * clics : quarante notifications rendraient l'écran inutilisable, et le compteur de groupe
 * qui bouge dit déjà que le clic a été pris. Seul l'échec parle, et il reste affiché
 * jusqu'à ce qu'on le ferme — une action perdue en silence est pire qu'une action refusée.
 *
 * Le balisage est celui du composant Bootstrap (`.toast-container`, `.toast`,
 * `.toast-body`), que le thème habille déjà (`--rb-*`, rail gauche coloré par sévérité,
 * chamfer). Inventer des classes ici aurait produit un composant non thémé.
 */

const MAX_STACKED = 3;

let container = null;
const live = [];

export function failure(message, { rule = null, action = null } = {}) {
    show(message, 'danger', { rule, action, persistent: true });
}

export function notice(message) {
    show(message, 'success', { persistent: false });
}

function show(message, severity, { rule = null, action = null, persistent = true } = {}) {
    const stack = ensureContainer();

    // Au-delà de trois, on fusionne plutôt que d'empiler : une coupure réseau produit autant
    // d'échecs que de clics, et vingt toasts empilés cachent l'écran qu'ils commentent.
    if (live.length >= MAX_STACKED) {
        merge(stack);
    }

    const toast = element(severity, message);

    // Le numéro de règle accompagne le refus : sans lui, un refus n'est pas vérifiable.
    if (rule) {
        const reference = document.createElement('span');
        reference.className = 'rb-ruleref';
        reference.textContent = rule;
        toast.querySelector('.toast-body').appendChild(reference);
    }

    if (action) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'btn btn-secondary btn-sm ms-2';
        button.textContent = action.label;
        button.addEventListener('click', () => {
            action.run();
            dismiss(toast);
        });
        toast.querySelector('.toast-body').appendChild(button);
    }

    stack.appendChild(toast);
    live.push(toast);

    if (!persistent) {
        window.setTimeout(() => dismiss(toast), 5000);
    }
}

function element(severity, message) {
    const toast = document.createElement('div');
    toast.className = `toast show align-items-center rb-toast--${severity}`;
    // `assertive` est réservé aux erreurs : une annonce polie serait lue après le reste,
    // c'est-à-dire trop tard pour une action qui n'a pas été enregistrée.
    toast.setAttribute('role', severity === 'danger' ? 'alert' : 'status');
    toast.setAttribute('aria-live', severity === 'danger' ? 'assertive' : 'polite');

    const row = document.createElement('div');
    row.className = 'd-flex';

    const body = document.createElement('div');
    body.className = 'toast-body';
    body.appendChild(document.createTextNode(message));
    row.appendChild(body);

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn-close me-2 m-auto';
    close.setAttribute('aria-label', 'Dismiss');
    close.addEventListener('click', () => dismiss(toast));
    row.appendChild(close);

    toast.appendChild(row);

    return toast;
}

function merge(stack) {
    const removed = live.splice(0, live.length);
    removed.forEach((toast) => toast.remove());

    const summary = element('danger', `${removed.length} actions were not saved.`);
    stack.appendChild(summary);
    live.push(summary);
}

/**
 * Retire tout ce qui est affiché.
 *
 * Appelé quand un rejeu a réussi : les toasts disaient « non enregistré », et c'est
 * redevenu faux. Un avertissement de perte de données qui survit à la réparation est pire
 * qu'inutile — il apprend à ne plus les lire.
 */
export function dismissAll() {
    live.splice(0, live.length).forEach((toast) => toast.remove());
}

function dismiss(toast) {
    const index = live.indexOf(toast);
    if (index !== -1) {
        live.splice(index, 1);
    }

    toast.remove();
}

function ensureContainer() {
    if (container && document.body.contains(container)) {
        return container;
    }

    container = document.createElement('div');
    container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
    document.body.appendChild(container);

    return container;
}
