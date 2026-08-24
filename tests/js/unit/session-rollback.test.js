/*
 * `public/js/session/rollback.js` — le vocabulaire PUR du retour arrière (tranche 8, task-19).
 *
 * Deux fonctions, et ce sont les deux seules choses que ce module DISE : le libellé d'un point de
 * reprise et sa note. Tout le reste est un aller-retour HTTP et une modale de Bootstrap, qui se
 * gardent par `make js-e2e` sur une partie réelle.
 *
 * <a id="rien-nest-derive"></a>
 * **Rien de ce que la modale affiche n'est dérivé ici**, et c'est le point : `setup` et `current`
 * sont des booléens que `GET /rollback` sert (`GameSessionRollback::targets()`), le tour est un
 * numéro, et le rang de snapshot est ce que la Command envoie. Le raccourci tentant aurait été
 * « c'est le montage si `sequence === 0` » — une règle de la route recopiée dans le navigateur,
 * donc une seconde définition, celle qui se trompe le jour où la route change d'avis.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { labelFor, noteFor } from '../../../public/js/session/rollback.js';

test('le libellé nomme le TOUR — c’est ce qu’un joueur reconnaît', () => {
    assert.equal(labelFor({ turn: 4, sequence: 27 }), 'Tour 4');
});

test('un point sans tour se dit quand même — jamais un libellé vide', () => {
    // Une ligne muette dans un groupe de boutons radio serait un choix qu'on ne peut pas nommer.
    assert.equal(labelFor(null), 'Tour ?');
    assert.equal(labelFor({}), 'Tour ?');
});

test('la note du MONTAGE est servie, jamais déduite du rang', () => {
    // C'est le seul point dont la reprise change le STATUT de la partie (`rewind_to_setup`,
    // `.agent/moteur.md`) : revenir avant le Mulligan ramène la session en `setup`. Le dire est ce
    // qui évite qu'on le choisisse par surprise.
    assert.equal(noteFor({ setup: true, current: false }), 'avant le mulligan');
});

test('la note du TOUR COURANT est servie aussi — et les deux peuvent se cumuler', () => {
    // Sur une partie encore au premier tour, le rang 0 est à la fois le montage et le tour courant.
    // Les deux notes s'écrivent, parce que ce sont deux faits et non deux étiquettes concurrentes.
    assert.equal(noteFor({ current: true }), 'tour courant');
    assert.equal(noteFor({ setup: true, current: true }), 'avant le mulligan · tour courant');
});

test('un point ordinaire n’a AUCUNE note — et pas une note vide', () => {
    // L'appelant n'ajoute alors aucun nœud : `.rb-rollback__note` porte `margin-left: auto` et une
    // note vide pousserait la mise en page sans rien dire.
    assert.equal(noteFor({ setup: false, current: false }), '');
    assert.equal(noteFor(null), '');
});
