/*
 * UN FAUX DOM DE TROIS CUILLÈRES — juste ce que les modules de marquage touchent.
 *
 * Ce n'est pas un jsdom, et il ne doit pas le devenir. Les fonctions éprouvées ici
 * (`reflectPlayable`, `reflectDraggable`, `reflectSelection`, `reflectTurnState`) ne font qu'une
 * chose : parcourir `querySelectorAll('[data-instance-id]')` et écrire un `dataset`, un attribut ou
 * une classe. Le faux couvre exactement ça, ce qui a deux conséquences voulues :
 *
 *  - **il ne peut pas mentir par excès de capacité.** Un module qui se mettrait à lire un parent, un
 *    `getBoundingClientRect()` ou une feuille de style planterait ici au lieu de passer — et c'est
 *    le signal qu'il a cessé d'être un module de marquage ;
 *  - **il ne demande aucune dépendance.** `node:test` et rien d'autre, ce que la task-17 vise pour
 *    l'étage unitaire : la dépendance npm unique du dossier est Playwright, et elle est pour l'e2e.
 *
 * Ce que le faux NE couvre PAS, dit une fois : les sélecteurs. `querySelectorAll()` rend tous les
 * nœuds de la portée quel que soit l'argument. Éprouver qu'un module vise la bonne famille de nœuds
 * est le travail de l'e2e, qui a un vrai navigateur — le confondre ici donnerait une confiance que
 * le faux ne fonde pas.
 */

/**
 * Un nœud marquable : un `dataset`, des attributs, une liste de classes.
 *
 * @param {string} instanceId
 * @returns {object}
 */
export function fakeNode(instanceId) {
    const attributes = new Map();
    const classes = new Set();

    return {
        dataset: { instanceId },
        attributes,
        classes,
        setAttribute: (name, value) => attributes.set(name, String(value)),
        removeAttribute: (name) => attributes.delete(name),
        getAttribute: (name) => attributes.get(name) ?? null,
        classList: {
            add: (name) => classes.add(name),
            remove: (name) => classes.delete(name),
            contains: (name) => classes.has(name),
            toggle: (name, on) => (on ? classes.add(name) : classes.delete(name)),
        },
    };
}

/**
 * Une portée : la racine que les modules reçoivent, plus ses nœuds.
 *
 * @param {Array<object>} nodes
 * @returns {object}
 */
export function fakeScope(nodes) {
    return {
        dataset: {},
        querySelectorAll: () => nodes,
    };
}
