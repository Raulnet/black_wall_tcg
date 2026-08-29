/*
 * `public/js/session/board.js` — l'ORDRE DE DESSIN des Battlefields, et rien d'autre.
 *
 * Le reste de ce module est du placement de nœuds, donc hors de portée d'ici (`make js-test` ne
 * touche aucun DOM) et gardé par l'e2e. `physicalOrder()` est la seule décision du fichier qui
 * soit une fonction pure, et elle est extraite précisément pour être éprouvée ici.
 *
 * Ce qu'on éprouve n'est pas « BF2 au milieu » — c'est une décision d'affichage (Raulnet,
 * 2026-08-29), pas une propriété — mais les trois choses dont l'oubli produirait une faute :
 *
 *  - **c'est une PERMUTATION, jamais un tri** : les mêmes éléments ressortent, tous, une fois
 *    chacun. Un `sort()` sur un champ quelconque passerait le premier test et perdrait un lieu le
 *    jour où deux d'entre eux se compareraient égaux ;
 *  - **elle ne s'applique QU'À TROIS** : à deux — le Duel d'aujourd'hui — il n'y a pas de centre,
 *    donc l'ordre servi doit ressortir intact, et c'est le cas que tous les plateaux pré-montés
 *    de l'e2e exercent réellement ;
 *  - **elle ne MUTE pas son entrée.** `render()` la rappelle à chaque état sur la liste que la
 *    projection vient de servir ; une permutation en place réordonnerait la liste du serveur, donc
 *    la seconde lecture ne verrait plus l'ordre servi et l'index du repli deviendrait faux.
 *
 * L'IDENTITÉ D'UNE CASE N'EST PAS TESTÉE ICI, et c'est voulu : `data-battlefield` reste l'index
 * SERVI, ce qui est une propriété du rendu et se garde par l'e2e (`session-move.spec.js` et les
 * cinq autres visent `[data-battlefield="N"]`, jamais un rang de DOM).
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { physicalOrder } from '../../../public/js/session/board.js';

/** Trois lieux servis, réduits à ce qui les distingue — la fonction ne lit aucun champ. */
const THREE = [{ index: 0 }, { index: 1 }, { index: 2 }];

test('à TROIS lieux, le troisième est dessiné au CENTRE — BF0 · BF2 · BF1', () => {
    assert.deepEqual(
        physicalOrder(THREE).map((field) => field.index),
        [0, 2, 1],
        'l’ordre physique de la table : le lieu disputé entre celui de chaque joueur',
    );
});

test('ce sont les MÊMES objets, jamais des copies', () => {
    const ordered = physicalOrder(THREE);

    assert.equal(ordered[0], THREE[0]);
    assert.equal(ordered[1], THREE[2], 'le troisième servi est bien celui du milieu');
    assert.equal(ordered[2], THREE[1]);
});

test('à DEUX lieux — le Duel d’aujourd’hui — l’ordre servi ressort intact', () => {
    const two = [{ index: 0 }, { index: 1 }];

    assert.deepEqual(physicalOrder(two).map((field) => field.index), [0, 1]);
});

test('une liste vide ou d’un seul lieu ne lève pas et ne déplace rien', () => {
    assert.deepEqual(physicalOrder([]), []);
    assert.deepEqual(physicalOrder([{ index: 0 }]).map((field) => field.index), [0]);
});

test('au-delà de trois, aucune règle ne dit où irait le quatrième — l’ordre servi est rendu tel quel', () => {
    const four = [{ index: 0 }, { index: 1 }, { index: 2 }, { index: 3 }];

    assert.deepEqual(physicalOrder(four).map((field) => field.index), [0, 1, 2, 3]);
});

test('l’entrée n’est PAS mutée — la liste servie garde son ordre pour la lecture suivante', () => {
    const served = [{ index: 0 }, { index: 1 }, { index: 2 }];

    physicalOrder(served);

    assert.deepEqual(served.map((field) => field.index), [0, 1, 2]);
});

test('c’est une permutation : rien ne se perd, rien ne se double', () => {
    const ordered = physicalOrder(THREE);

    assert.equal(ordered.length, THREE.length);
    assert.deepEqual(
        [...ordered].sort((a, b) => a.index - b.index),
        THREE,
        'les trois lieux servis sont tous là, une fois chacun',
    );
});
