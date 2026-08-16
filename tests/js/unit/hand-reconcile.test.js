/*
 * `public/js/hand.js` — `reconcileKeys()`, ce qui change entre deux mains.
 *
 * Correctif du 2026-08-16, tranche 1 de la task-19 (défaut constaté en navigateur par Raulnet) : à
 * chaque pas de la boucle d'`advance` — donc cinq fois entre l'Awaken Phase et la Main Phase —
 * l'éventail se **redéployait**, parce que `render()` vidait la main et recréait tous ses nœuds. Un
 * rendu qui reconstruit est un rendu où chaque carte vient d'arriver.
 *
 * Ce que ce fichier éprouve est la moitié PURE du correctif, et c'est la moitié qui porte la
 * garantie : `kept` est l'ensemble des cartes que le rendu ne touchera pas, donc celles dont le
 * nœud survit, donc celles qui ne rejouent rien. La moitié DOM — le nœud est réellement le même
 * après deux pas — se garde par `make js-e2e`, sur une partie réelle.
 *
 * Ce qu'on éprouve n'est pas une préférence mais quatre propriétés dont l'oubli produirait le
 * défaut d'origine, ou un nouveau :
 *
 *  - **une main inchangée ne bouge d'aucun nœud** — le cas de la boucle de pas, et le seul qui
 *    comptait vraiment : cinq états d'affilée où la main est identique ;
 *  - **une pioche n'ajoute que la carte piochée**, elle ne réécrit pas les autres ;
 *  - **un ordre qui change ne recrée rien** : les mêmes cartes rangées autrement sont les mêmes
 *    cartes, et les recréer serait le redéploiement sous un autre nom ;
 *  - **`added` et `kept` suivent l'ordre d'ARRIVÉE**, parce que c'est l'ordre dans lequel le rendu
 *    pose ses nœuds ; `removed` suit celui de départ, la seule liste où ces clefs existent encore.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { reconcileKeys } from '../../../public/js/hand.js';

/** Une main de quatre (116), telle que la projection la sert : une clef par instance. */
const HAND = ['i0', 'i1', 'i2', 'i3'];

test('une main INCHANGÉE ne fait bouger aucun nœud — le cas de la boucle de pas', () => {
    // C'est le défaut d'origine réduit à sa plus simple expression : entre deux pas d'`advance`,
    // la main est le plus souvent identique, et l'ancien rendu la reconstruisait quand même.
    const plan = reconcileKeys(HAND, HAND);

    assert.deepEqual(plan.kept, HAND);
    assert.deepEqual(plan.added, []);
    assert.deepEqual(plan.removed, []);
});

test('une pioche n’ajoute QUE la carte piochée', () => {
    const plan = reconcileKeys(HAND, [...HAND, 'i4']);

    assert.deepEqual(plan.kept, HAND);
    assert.deepEqual(plan.added, ['i4']);
    assert.deepEqual(plan.removed, []);
});

test('une carte jouée s’en va, et les autres restent en place', () => {
    const plan = reconcileKeys(HAND, ['i0', 'i2', 'i3']);

    assert.deepEqual(plan.kept, ['i0', 'i2', 'i3']);
    assert.deepEqual(plan.added, []);
    assert.deepEqual(plan.removed, ['i1']);
});

test('un mulligan de deux : deux partent, deux arrivent, deux restent', () => {
    // 117.1 puis 117.2 — la main est de nouveau à quatre, et deux de ses cartes n'ont jamais bougé.
    const plan = reconcileKeys(HAND, ['i0', 'i3', 'i7', 'i8']);

    assert.deepEqual(plan.kept, ['i0', 'i3']);
    assert.deepEqual(plan.added, ['i7', 'i8']);
    assert.deepEqual(plan.removed, ['i1', 'i2']);
});

test('un ORDRE qui change ne recrée rien', () => {
    // Les mêmes cartes rangées autrement sont les mêmes cartes. Les recréer serait le
    // redéploiement sous un autre nom — le rendu les DÉPLACE, et seulement celles qui bougent.
    const plan = reconcileKeys(HAND, ['i3', 'i2', 'i1', 'i0']);

    assert.deepEqual(plan.kept, ['i3', 'i2', 'i1', 'i0']);
    assert.deepEqual(plan.added, []);
    assert.deepEqual(plan.removed, []);
});

test('`kept` et `added` sont dans l’ordre d’ARRIVÉE, `removed` dans celui de départ', () => {
    const plan = reconcileKeys(['a', 'b', 'c'], ['z', 'c', 'a']);

    assert.deepEqual(plan.kept, ['c', 'a']);
    assert.deepEqual(plan.added, ['z']);
    assert.deepEqual(plan.removed, ['b']);
});

test('une main de DOS se clefe par le rang, et cinq dos gardent les quatre premiers', () => {
    // La projection ne décrit que la main du spectateur (108.7, 128) et sert un compte pour
    // l'autre : deux dos sont interchangeables, donc le rang est la clef EXACTE et non un repli.
    const plan = reconcileKeys(['#0', '#1', '#2', '#3'], ['#0', '#1', '#2', '#3', '#4']);

    assert.deepEqual(plan.added, ['#4']);
    assert.equal(plan.kept.length, 4);
    assert.deepEqual(plan.removed, []);
});

test('la première main : tout arrive, rien ne reste, rien ne part', () => {
    const plan = reconcileKeys([], HAND);

    assert.deepEqual(plan.kept, []);
    assert.deepEqual(plan.added, HAND);
    assert.deepEqual(plan.removed, []);
});

test('une main vidée : tout part', () => {
    const plan = reconcileKeys(HAND, []);

    assert.deepEqual(plan.kept, []);
    assert.deepEqual(plan.added, []);
    assert.deepEqual(plan.removed, HAND);
});
