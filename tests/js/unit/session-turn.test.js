/*
 * `session-turn.js` — la découpe des identifiants, et le libellé de la 355.2.
 *
 * Le module s'importe tel quel : malgré ses `document.createElement()`, il n'en fait aucun à son
 * niveau supérieur. Deux `export` ont été ajoutés pour ce fichier (`familyOf`, `playHere`), tous
 * deux sur des fonctions déjà pures.
 *
 * `familyOf()` est la découpe d'identifiant que le front fait UNE fois pour deux lecteurs (les pas
 * du moteur et les actions), et c'est ce qui la rend intéressante à éprouver : elle doit rendre
 * exactement le vocabulaire que le moteur écrit, et jamais une taxonomie qu'elle inventerait.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { familyOf, playHere } from '../../../public/js/session-turn.js';

test('familyOf rend le verbe que le moteur écrit devant le premier deux-points', () => {
    // `TurnTaskId` nomme ses valeurs `phase:tâche`, les pas de chaîne portent `chain:`.
    assert.equal(familyOf('draw:card'), 'draw');
    assert.equal(familyOf('channel:runes'), 'channel');
    assert.equal(familyOf('main:rune_pool'), 'main');
    assert.equal(familyOf('chain:pass_priority'), 'chain');
});

test('familyOf lit un identifiant d’ACTION avec la même découpe, et une seule', () => {
    // Le second lecteur, `RULE_CHIP_FAMILIES`. En découper une seconde fois ailleurs serait la
    // taxonomie inventée que le docblock refuse.
    assert.equal(familyOf('play:p0:hand-0:0:base'), 'play');
    assert.equal(familyOf('add:recycle:p0:rune-3:0'), 'add');
    assert.equal(familyOf('move:p0:board-1:0:battlefield:2'), 'move');
    assert.equal(familyOf('target:0:p1:board-0:0'), 'target');
});

test('rule 305 — `pass` n’a pas de deux-points et reste sa propre famille', () => {
    assert.equal(familyOf('pass'), 'pass');
});

test('familyOf rend une chaîne vide plutôt que de lever sur une absence', () => {
    // Le champ `actionId` d'un pas peut manquer ; l'attribut `data-step` sera vide, ce qui est
    // « aucune famille » et non une erreur.
    assert.equal(familyOf(null), '');
    assert.equal(familyOf(undefined), '');
});

test('rule 355.2 — `Play` tout court quand il n’y a qu’une façon', () => {
    // La ligne au-dessus vient de nommer la carte : « Play — Base » sur un bouton unique ferait
    // chercher l'alternative qui n'existe pas.
    assert.equal(playHere({ destination: 'base' }, 1), 'Play');
    assert.equal(playHere({ destination: 'battlefield:0' }, 1), 'Play');
});

test('rule 355.2.a — dès deux destinations, la destination est ce qui distingue les boutons', () => {
    assert.equal(playHere({ destination: 'base' }, 2), 'Play — Base');
    // Le battlefield est nommé par son RANG AFFICHÉ, de 1 à 3 : le payload ne porte pas son nom.
    assert.equal(playHere({ destination: 'battlefield:0' }, 2), 'Play — Battlefield 1');
    assert.equal(playHere({ destination: 'battlefield:2' }, 3), 'Play — Battlefield 3');
});

test('une carte sans destination garde `Play`, même parmi plusieurs offres', () => {
    // 355.2 dit « *For Units* » : un sort n'a aucune destination, et le nommer en inventerait une.
    assert.equal(playHere({ id: 'play:p0:hand-1:0' }, 2), 'Play');
    // Et une destination que l'écran ne sait pas lire ne produit jamais `Play — Battlefield NaN`.
    assert.equal(playHere({ destination: 'battlefield:zzz' }, 2), 'Play');
});
