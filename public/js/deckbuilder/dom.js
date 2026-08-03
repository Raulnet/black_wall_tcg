/*
 * Petits utilitaires DOM. Aucune dépendance, aucun `fetch`.
 *
 * La règle que ce fichier fait respecter tient en une phrase : **rien de ce qui vient du
 * serveur n'est inséré en `innerHTML`**. Un nom de carte est de la donnée, pas du balisage,
 * et le corpus en contient qui portent des apostrophes et des guillemets. Tout passe donc
 * par `textContent` ou par un gabarit `<template>` cloné, jamais par une concaténation.
 */

/** Clone le contenu d'un `<template data-template="…">` du document. */
export function cloneTemplate(root, name) {
    const template = root.querySelector(`[data-template="${name}"]`);
    if (!template) {
        throw new Error(`Missing template: ${name}`);
    }

    return template.content.firstElementChild.cloneNode(true);
}

/** Vide un nœud sans passer par `innerHTML = ''` — plus rapide, et sans parseur HTML. */
export function clear(node) {
    while (node.firstChild) {
        node.removeChild(node.firstChild);
    }
}

/**
 * Écrit un texte en surlignant les occurrences du terme recherché.
 *
 * Construit en `<mark>` réels plutôt qu'en balisage injecté : c'est la seule façon de
 * surligner sans faire passer un nom de carte par un parseur HTML. Le thème restyle déjà
 * `mark` (translucide, jamais un aplat jaune).
 */
export function writeHighlighted(node, text, term) {
    clear(node);

    const value = text || '';
    if (!term) {
        node.appendChild(document.createTextNode(value));

        return;
    }

    const haystack = value.toLowerCase();
    const needle = term.toLowerCase();
    let index = 0;

    while (index < value.length) {
        const found = haystack.indexOf(needle, index);
        if (found === -1) {
            node.appendChild(document.createTextNode(value.slice(index)));
            break;
        }

        if (found > index) {
            node.appendChild(document.createTextNode(value.slice(index, found)));
        }

        const mark = document.createElement('mark');
        mark.textContent = value.slice(found, found + needle.length);
        node.appendChild(mark);
        index = found + needle.length;
    }
}

/**
 * Retarde un appel, en annulant le précédent.
 *
 * Utilisé pour la frappe (250 ms) et pour l'écriture de l'url (300 ms) : deux endroits où
 * la dernière intention est la seule qui compte.
 */
export function debounce(fn, delay) {
    let timer = null;

    return function debounced(...args) {
        window.clearTimeout(timer);
        timer = window.setTimeout(() => fn(...args), delay);
    };
}

/**
 * Exécute `fn` seulement si l'attente dépasse `delay`, et retourne l'annulation.
 *
 * C'est ce qui empêche le squelette de clignoter : sous 200 ms, une réponse arrive avant
 * que quoi que ce soit ne soit affiché, et un squelette qui apparaît puis disparaît est
 * plus désagréable que l'attente elle-même (`getdesign.md` §14.1).
 */
/**
 * Le comportement de défilement à utiliser, selon la préférence système.
 *
 * `prefers-reduced-motion` n'est pas qu'une affaire de CSS : `scrollIntoView({behavior:
 * 'smooth'})` anime en JavaScript et ignore complètement les media queries. Quelqu'un qui a
 * demandé moins de mouvement — souvent parce qu'il en est malade — le recevrait quand même.
 */
export function scrollBehavior() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
}

export function afterDelay(fn, delay) {
    const timer = window.setTimeout(fn, delay);

    return () => window.clearTimeout(timer);
}
