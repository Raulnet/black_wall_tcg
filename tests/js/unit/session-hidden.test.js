/*
 * `public/js/session/hidden.js` — ce que la Facedown Zone DESSINE et ce que ses deux gestes
 * COMPOSENT, sans DOM (task-174).
 *
 * Le rendu lui-même — une `<img>` du dos officiel par carte — se garde par l'e2e
 * (`session-hidden.spec.js`). Ce qui est éprouvé ici est ce qui DÉCIDE, à partir de ce que le
 * serveur sert : combien de dos, lesquels sont décrits, et quel identifiant part.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import {
    BACK,
    BACK_ALT,
    facedownFaces,
    hideActionId,
    hideDestinations,
    offeredPlay,
} from '../../../public/js/session/hidden.js';

const HIDDEN = { instanceId: 'p0:ogn-094-298:2', cardId: 'ogn-094-298', hiddenAtTurn: 3, gestures: [] };
const SECOND = { instanceId: 'p0:ven-066-166:1', cardId: 'ven-066-166', hiddenAtTurn: 3, gestures: [] };

test('le dos officiel est une image du dépôt, et son texte ne nomme RIEN de la carte', () => {
    assert.equal(BACK, '/images/game/riftbound/back-blue.png', 'la règle d’affichage de Raulnet');
    assert.ok(!BACK_ALT.includes('ogn-'), 'aucun identifiant de corpus dans le texte alternatif');
});

test('autant de dos que le compte SERVI — deux sous Bandle Tree (107.3.b.1)', () => {
    assert.deepEqual(facedownFaces({ count: 0 }), [], '0 est un fait : la case reste vide');
    assert.equal(facedownFaces({ count: 2, cards: [HIDDEN, SECOND] }).length, 2);
    assert.deepEqual(
        facedownFaces({ count: 2, cards: [HIDDEN, SECOND] }).map((card) => card?.instanceId),
        [HIDDEN.instanceId, SECOND.instanceId],
        'l’ordre de la zone, jamais un tri',
    );
});

test('107.3.f — l’adversaire lit le compte et des dos ANONYMES, rien de plus', () => {
    // La clef `cards` lui est ABSENTE : chaque face est `null`, donc aucun nœud ne portera d'instance,
    // d'identifiant de corpus ni d'art. Le compte, lui, voyage : la zone est publique.
    assert.deepEqual(facedownFaces({ count: 2 }), [null, null]);
    assert.deepEqual(facedownFaces(undefined), [], 'un payload sans `facedown` ne dessine rien');
});

test('`hide:` recopie la destination SERVIE, toujours un Battlefield (107.3.a)', () => {
    assert.equal(hideActionId(HIDDEN.instanceId, 'battlefield:0'), `hide:${HIDDEN.instanceId}:battlefield:0`);
    assert.equal(hideActionId(HIDDEN.instanceId, 'base'), null, 'la Base n’a pas de Facedown Zone');
    assert.equal(hideActionId(HIDDEN.instanceId, null), null);
    assert.equal(hideActionId('', 'battlefield:1'), null);
});

test('le glissé ne cache que vers les lieux que `gestures` nomme', () => {
    const gestures = [
        { kind: 'play', rule: '353', unavailable: null },
        { kind: 'hide', rule: '421', unavailable: null, destination: 'battlefield:0' },
        { kind: 'hide', rule: '421', unavailable: { reason: 'x', rule: '421' }, destination: 'battlefield:1' },
    ];
    assert.deepEqual([...hideDestinations(gestures)], ['battlefield:0'], 'un geste grisé ne compose rien');
    assert.equal(hideDestinations(undefined).size, 0);
});

test('la case ne devient un bouton que sur un `play` OFFERT, et dans sa forme nue', () => {
    assert.equal(offeredPlay([]), null, 'cachée ce tour-ci ou fermée par un Saboteur : le geste est absent');
    assert.equal(
        offeredPlay([{ kind: 'play', rule: '353', unavailable: { reason: 'awaiting_payment', rule: '444' } }]),
        null,
        'un geste grisé ne se promet pas',
    );
    assert.deepEqual(
        offeredPlay([
            { kind: 'play', rule: '347.1', unavailable: null, destination: 'battlefield:0', accelerate: true },
            { kind: 'play', rule: '347.1', unavailable: null, destination: 'battlefield:0' },
        ]),
        { destination: 'battlefield:0', rule: '347.1' },
        '811.1.d.1 — la destination servie, et la forme nue ; la forme déclarée reste au menu',
    );
});
