/*
 * `card-filters.js` — `toggleDomain()`, la seule décision du module.
 *
 * **Il n'y a pas de jsdom ici et il ne doit pas y en avoir** (`make js-test` l'écrit dans sa
 * propre cible). Ce module n'a pourtant aucune moitié « pure » à extraire : sa décision EST
 * l'écriture — basculer `aria-pressed` et poser ou retirer l'entrée cachée —, et en sortir un
 * booléen à tester séparément aurait produit un test qui vérifie `!x`.
 *
 * Le compromis est celui de `card-foil.test.js` : **un faux DOM d'exactement ce que le module
 * touche**, écrit ici et jamais partagé. Il implémente `closest`, `querySelector`, `after`,
 * `remove`, `get/setAttribute`, `dataset` et `ownerDocument.createElement` — rien d'autre. **Le
 * faux ne cache rien** : le jour où le module lira une septième chose du DOM, ce fichier lèvera,
 * ce qui est le comportement voulu.
 *
 * Ce qu'il ne prouve donc PAS, et qui est gardé ailleurs : que le gabarit rend bien ces nœuds
 * (`CardListPageTest`, sur la page réelle), et que le formulaire part avec (`CardListFilterTest`
 * lit la query string que ce formulaire produit). Trois étages, une propriété chacun.
 *
 * Ce qu'on éprouve est les trois choses dont l'oubli produirait une faute :
 *
 *  - **l'entrée cachée suit l'état pressé**, dans les deux sens : sans elle un badge allumé
 *    n'enverrait rien, et un badge éteint enverrait encore ;
 *  - **l'état initial vient d'`aria-pressed`** servi par Twig, jamais d'une relecture de l'URL —
 *    donc dépresser un badge que le serveur a rendu pressé RETIRE l'entrée que Twig avait posée ;
 *  - **deux clics ne posent pas deux entrées.** Le nom est `domain[]`, donc un doublon partirait
 *    réellement dans l'URL, et le filtre le dédoublonnerait sans que rien ne le dise.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

// Le branchement de fin de fichier, et rien de plus. Aucun groupe à brancher, donc aucun écouteur.
globalThis.document = { querySelectorAll: () => [] };

const { toggleDomain } = await import('../../../public/js/card-filters.js');

/** Le nœud minimal que le module manipule — un bouton de domaine ou son entrée cachée. */
function node(tag, attributes = {}) {
    const self = {
        tag,
        dataset: {},
        attributes: { ...attributes },
        parent: null,
        getAttribute: (name) => self.attributes[name] ?? null,
        setAttribute: (name, value) => {
            self.attributes[name] = value;
        },
        closest: (selector) => (selector === '[data-domain-filter]' ? self.parent : null),
        after: (sibling) => self.parent.insertAfter(self, sibling),
        remove: () => self.parent.drop(self),
        ownerDocument: { createElement: (created) => node(created) },
    };

    return self;
}

/** Le groupe `[data-domain-filter]`, avec ses enfants dans l'ordre du document. */
function group(domainIds, pressedIds = []) {
    const children = [];
    const self = {
        children,
        querySelector: (selector) => {
            const wanted = selector.match(/\[data-domain-input="(.+)"\]/)?.[1];

            return children.find((child) => child.dataset.domainInput === wanted) ?? null;
        },
        insertAfter: (anchor, sibling) => {
            sibling.parent = self;
            children.splice(children.indexOf(anchor) + 1, 0, sibling);
        },
        drop: (child) => children.splice(children.indexOf(child), 1),
        /** Ce que le formulaire enverrait, dans l'ordre du document. */
        submitted: () => children.filter((c) => c.tag === 'input').map((c) => c.value),
        buttonFor: (id) => children.find((c) => c.tag === 'button' && c.dataset.domainId === id),
    };

    for (const id of domainIds) {
        const button = node('button', { 'aria-pressed': pressedIds.includes(id) ? 'true' : 'false' });
        button.dataset.domainId = id;
        button.parent = self;
        children.push(button);

        if (pressedIds.includes(id)) {
            const input = node('input');
            input.name = 'domain[]';
            input.value = id;
            input.dataset.domainInput = id;
            input.parent = self;
            children.push(input);
        }
    }

    return self;
}

test('presser un badge ajoute son entrée cachée, et rien d’autre', () => {
    const filter = group(['4', '6']);

    assert.equal(toggleDomain(filter.buttonFor('6')), true);

    assert.equal(filter.buttonFor('6').getAttribute('aria-pressed'), 'true');
    assert.deepEqual(filter.submitted(), ['6']);
    // L'autre badge n'a pas bougé : une bascule décide d'UN domaine.
    assert.equal(filter.buttonFor('4').getAttribute('aria-pressed'), 'false');
});

test('dépresser retire l’entrée que Twig avait posée — l’état initial vient d’aria-pressed', () => {
    const filter = group(['4', '6'], ['4', '6']);

    assert.deepEqual(filter.submitted(), ['4', '6']);

    assert.equal(toggleDomain(filter.buttonFor('4')), false);

    assert.equal(filter.buttonFor('4').getAttribute('aria-pressed'), 'false');
    assert.deepEqual(filter.submitted(), ['6']);
});

test('deux clics reviennent à l’état de départ, sans laisser de doublon', () => {
    const filter = group(['4']);

    toggleDomain(filter.buttonFor('4'));
    toggleDomain(filter.buttonFor('4'));
    toggleDomain(filter.buttonFor('4'));

    assert.deepEqual(filter.submitted(), ['4']);
    assert.equal(filter.children.filter((c) => c.tag === 'input').length, 1);
});

test('l’entrée cachée suit son badge dans l’ordre du document', () => {
    // L'URL produite se lit alors dans l'ordre des badges affichés. Rien n'en dépend — le filtre
    // trie ce qu'il lit —, mais une URL qui suit ce qu'on voit se relit mieux.
    const filter = group(['4', '6']);

    toggleDomain(filter.buttonFor('6'));
    toggleDomain(filter.buttonFor('4'));

    assert.deepEqual(filter.submitted(), ['4', '6']);
});

test('un bouton hors de son groupe LÈVE plutôt que de ne rien envoyer', () => {
    // Un `?.` sur le groupe aurait basculé la marque sans poser l'entrée : le badge s'allumerait
    // et le filtre ne bougerait pas — exactement le défaut qu'on ne voit qu'après avoir soumis.
    const orphan = node('button', { 'aria-pressed': 'false' });
    orphan.dataset.domainId = '4';

    assert.throws(() => toggleDomain(orphan), /hors de son groupe/);
});
