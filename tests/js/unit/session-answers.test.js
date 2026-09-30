/*
 * `public/js/session/answers.js` — la composition PURE du panneau des réponses (task-172).
 *
 * Ce qu'on éprouve : ce que l'attente sert (`detail.answers`, les listes énumérées) devient des
 * boutons dont l'identifiant est la grammaire du moteur, mot pour mot — et rien de plus. Le clic et
 * l'envoi sont un vrai geste de navigateur, gardé par `make js-e2e`.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { answerPanel, faceButtons, sourceLine, verbAction } from '../../../public/js/session/answers.js';
import { designationAction } from '../../../public/js/session/designate.js';
import { ANSWER_LABELS, answerLabel, remainingCostLine } from '../../../public/js/session/translate.js';

const SEATS = [{ index: 0, name: 'Moi' }, { index: 1, name: 'Elle' }];

function projection(awaiting, chain = []) {
    return { viewerSeat: 0, seats: SEATS, awaiting, chain: { items: chain } };
}

const ids = (panel) => panel.buttons.map((b) => b.actionId);

test('aucune question pour le spectateur : rien ne s’affiche', () => {
    const awaiting = { kind: 'target', seat: 1, rule: '355.8', detail: { stepIndex: 0, answers: ['done'] } };

    assert.equal(answerPanel(projection(awaiting)), null);
    assert.equal(answerPanel(projection({ kind: 'discretionary', seat: 0, rule: '410.1' })), null);
});

test('une attente sans verbe ni liste n’a pas de panneau — les candidates restent aux cartes', () => {
    const awaiting = {
        kind: 'target', seat: 0, rule: '355.8',
        detail: { stepIndex: 0, source: { name: 'X' }, candidates: [{ instanceId: 'p1:a' }] },
    };

    assert.equal(answerPanel(projection(awaiting)), null);
});

test('355.13 / 753 — `done` et `keep` sous `target` composent le rang servi', () => {
    const detail = { stepIndex: 2, answers: ['done'], candidates: [{ instanceId: 'p1:a' }] };
    const panel = answerPanel(projection({ kind: 'target', seat: 0, rule: '355.8', detail }));

    assert.deepEqual(ids(panel), ['target:2:done']);
    assert.equal(verbAction('target', 'keep', { stepIndex: 0 }, null), 'target:0:keep');
});

test('436.1.a / 411.1 / 355.13 — `keep` sous `choice` est le `predict:` du moteur', () => {
    const detail = { stepIndex: 1, remaining: 1, answers: ['keep'], candidates: [{ instanceId: 'p0:deck-1' }] };
    const panel = answerPanel(projection({ kind: 'choice', seat: 0, rule: '436.1', detail }));

    assert.deepEqual(ids(panel), ['predict:1:keep']);
    assert.equal(panel.buttons[0].label, ANSWER_LABELS.keep);
});

test('371.2.a — le remplacement compose sur l’objet qui allait mourir', () => {
    const detail = { replacement: { instanceId: 'p0:unit', sourceInstanceId: 'p0:boss' }, answers: ['accept', 'decline'] };
    const panel = answerPanel(projection({ kind: 'choice', seat: 0, rule: '371.2.a', detail }));

    assert.deepEqual(ids(panel), ['replace:accept:p0:unit', 'replace:decline:p0:unit']);
});

test('383.3.a.3 — le coût en résolution compose sur la source, un MEMBRE sur le membre (702.2.b)', () => {
    const plain = { stepIndex: 0, sourceInstanceId: 'p1:spell', answers: ['accept', 'decline'] };
    const member = { ...plain, memberInstanceId: 'p0:unit' };

    assert.deepEqual(ids(answerPanel(projection({ kind: 'choice', seat: 0, rule: '383.3.a.3', detail: plain }))), [
        'rescost:accept:p1:spell', 'rescost:decline:p1:spell',
    ]);
    assert.deepEqual(ids(answerPanel(projection({ kind: 'choice', seat: 0, rule: '383.3.a.3', detail: member }))), [
        'rescost:accept:p0:unit', 'rescost:decline:p0:unit',
    ]);
});

test('204.3.b — un montant est une BORNE servie, un bouton par valeur, jamais au-delà', () => {
    const detail = { stepIndex: 0, sourceInstanceId: 'p0:bt', answers: ['amount', 'decline'], amount: { min: 1, max: 3 } };
    const panel = answerPanel(projection({ kind: 'choice', seat: 0, rule: '383.3.a.3', detail }));

    assert.deepEqual(ids(panel), [
        'rescost:amount:1:p0:bt', 'rescost:amount:2:p0:bt', 'rescost:amount:3:p0:bt', 'rescost:decline:p0:bt',
    ]);
});

test('383.3.a — le coût de base optionnel compose sur l’item PENDING de la Chain', () => {
    const chain = [
        { instanceId: 'p1:spell', status: 'finalized', controller: 1, card: { name: 'Spell' } },
        { instanceId: 'p0:legend', status: 'pending', controller: 0, source: { name: 'Grand Duelist' } },
    ];
    const detail = { energy: 0, paidWith: ['exhaust'], answers: ['pay', 'decline'] };
    const panel = answerPanel(projection({ kind: 'pay', seat: 0, rule: '444', detail }, chain));

    assert.deepEqual(ids(panel), ['basecost:pay:p0:legend', 'basecost:decline:p0:legend']);
    assert.equal(panel.source, '« Grand Duelist »');
});

test('355.3 / 449.1 / 355.9.a — ce que le detail ÉNUMÈRE devient un bouton sans verbe', () => {
    const modes = { stepIndex: 0, source: { name: 'Party Favors' }, modes: [{ rank: 0, steps: ['draw'] }, { rank: 1, steps: ['channel'] }] };
    const locations = { stepIndex: 1, locations: [{ id: 'base', index: null, name: null }, { id: 'battlefield:0', index: 0, name: 'Sunken Temple' }] };
    const players = { stepIndex: 0, source: { name: 'Blade Twirler' }, players: [{ index: 1 }, { index: 0 }] };

    assert.deepEqual(ids(answerPanel(projection({ kind: 'choice', seat: 0, rule: '355.3', detail: modes }))), ['mode:0:0', 'mode:0:1']);

    const where = answerPanel(projection({ kind: 'choice', seat: 0, rule: '449.1', detail: locations }));
    assert.deepEqual(ids(where), ['location:1:base', 'location:1:battlefield:0']);
    assert.deepEqual(where.buttons.map((b) => b.label), ['Base', 'Sunken Temple']);

    const who = answerPanel(projection({ kind: 'target', seat: 0, rule: '355.8', detail: players }));
    assert.deepEqual(ids(who), ['target:0:player:1', 'target:0:player:0']);
    assert.deepEqual(who.buttons.map((b) => b.label), ['Elle', 'Moi (vous)']);
});

test('355.14.e — une part par candidate, bornée par SES min/max', () => {
    const detail = {
        stepIndex: 0, remaining: 3,
        candidates: [{ instanceId: 'p1:a', name: 'A', min: 1, max: 2 }, { instanceId: 'p1:b', name: 'B', min: 1, max: 1 }],
    };
    const panel = answerPanel(projection({ kind: 'choice', seat: 0, rule: '355.14.e', detail }));

    assert.deepEqual(ids(panel), ['split:0:p1:a:1', 'split:0:p1:a:2', 'split:0:p1:b:1']);
});

test('un verbe sans composition s’affiche ÉTEINT en forme brute, et se signale', () => {
    const warned = [];
    const detail = { stepIndex: 0, answers: ['teleport'] };
    const panel = answerPanel(projection({ kind: 'target', seat: 0, rule: '355.8', detail }), { warn: (m) => warned.push(m) });

    assert.equal(panel.buttons[0].actionId, null);
    assert.equal(panel.buttons[0].label, 'teleport');
    assert.equal(warned.length, 1);
    assert.equal(answerLabel('constructor'), 'constructor', 'la table est fermée : aucun libellé hérité');
});

test('une question posée par un sort ADVERSE le dit', () => {
    const chain = [{ instanceId: 'p1:shakedown', status: 'finalized', controller: 1, card: { name: 'Shakedown' } }];
    const detail = { stepIndex: 0, sourceInstanceId: 'p1:shakedown', answers: ['accept', 'decline'] };

    assert.equal(sourceLine(detail, projection(null, chain), 0), '« Shakedown » — sort de Elle');
});

test('135.2.e.6.c — le reste-à-payer d’un Power bi-domaine se lit « l’un OU l’autre »', () => {
    const line = remainingCostLine({ energy: 1, power: {}, powerOneOf: { domains: ['mind', 'order'], amount: 1 } });

    assert.equal(line.text, 'reste à payer : 1 Energy · 1 Mind ou Order');
    assert.equal(line.parts[1].domain, null, 'aucun symbole : ce n’est pas un domaine');
});

test('173 — les candidates SANS CASE ouvrent le panneau, faces d’abord, verbes ensuite', () => {
    // 436.1.a — le dessus d'un deck prédit : deux faces servies, et « Garder ».
    const detail = {
        stepIndex: 0,
        remaining: 1,
        answers: ['keep'],
        candidates: [
            { instanceId: 'p0:ogn-010-298:3', cardId: 'ogn-010-298', name: 'Top' },
        ],
    };
    const awaiting = { kind: 'choice', seat: 0, rule: '422.1.a', detail };
    const unseen = { kind: 'choice', step: 0, cards: detail.candidates };
    const panel = answerPanel(projection(awaiting), { unseen });

    assert.deepEqual(ids(panel), ['choice:0:p0:ogn-010-298:3', 'predict:0:keep']);
    assert.equal(panel.buttons[0].cardId, 'ogn-010-298');

    // Toutes dessinées : les candidates restent aux cartes, le panneau ne porte que le verbe.
    assert.deepEqual(ids(answerPanel(projection(awaiting), { unseen: { ...unseen, cards: [] } })), ['predict:0:keep']);
});

test('une candidate sans case devient une FACE du panneau, dans l’ordre servi', () => {
    const unseen = {
        kind: 'choice',
        step: 2,
        cards: [
            { instanceId: 'p0:ogn-300:4', cardId: 'ogn-300-298', name: 'Second' },
            { instanceId: 'p0:ogn-100:1', cardId: 'ogn-100-298', name: 'Premier' },
        ],
    };
    const faces = faceButtons('choice', unseen, '422.1.a');

    // Jamais réordonnées : l'ordre du dessus d'un deck est celui du regard, jamais un tri de l'écran.
    assert.deepEqual(faces.map((face) => face.label), ['Second', 'Premier']);
    assert.deepEqual(faces.map((face) => face.actionId), ['choice:2:p0:ogn-300:4', 'choice:2:p0:ogn-100:1']);
    assert.deepEqual(faces.map((face) => face.cardId), ['ogn-300-298', 'ogn-100-298']);
    assert.equal(faces[0].title, 'Désigner Second (422.1.a)');

    // Une désynchronisation (la désignation a lu une autre question) ne dessine rien.
    assert.deepEqual(faceButtons('target', unseen, '355.8'), []);
    assert.deepEqual(faceButtons('choice', null, '422.1.a'), []);
    assert.deepEqual(faceButtons('choice', { kind: 'choice', step: 0, cards: [] }, '422.1.a'), []);
});

/*
 * task-175 — les questions neuves des règles partielles empruntent des formes EXISTANTES, et ce
 * fichier le prouve sur le `detail` que le serveur sert, mot pour mot : aucune ligne de JS n'a été
 * ajoutée pour elles.
 */
test('372 — l’ordre des remplacements : une face par Replacement sans case, puis « décliner »', () => {
    const detail = {
        replacement: { instanceId: 'p0:unit', sourceInstanceId: null, cost: null },
        stepIndex: 0,
        candidates: [
            { instanceId: 'd:0', cardId: 'ogn-023-298', name: 'Unlicensed Armory' },
            { instanceId: 'p0:boss', cardId: 'ogn-269-298', name: 'The Boss' },
        ],
        answers: ['decline'],
    };
    const awaiting = { kind: 'choice', seat: 0, rule: '372', detail };
    // L'entrée retardée n'a aucune case : la désignation la rend en face ; The Boss se désigne au plateau.
    const unseen = { kind: 'choice', step: 0, cards: [detail.candidates[0]] };

    assert.deepEqual(ids(answerPanel(projection(awaiting), { unseen })), ['choice:0:d:0', 'replace:decline:p0:unit']);
    assert.equal(designationAction('choice', 0, 'p0:boss'), 'choice:0:p0:boss');
});

test('355.11.b — le sous-ensemble est une question de cible : les cartes au plateau, « s’arrêter » au panneau', () => {
    const detail = { stepIndex: 0, answers: ['done'], candidates: [{ instanceId: 'p1:one' }, { instanceId: 'p1:three' }] };

    assert.deepEqual(ids(answerPanel(projection({ kind: 'target', seat: 0, rule: '355.8', detail }))), ['target:0:done']);
    assert.equal(designationAction('target', 0, 'p1:three'), 'target:0:p1:three');
});

test('416.5.a / 752.1 — l’ordre des runes se désigne à la Base, le mode refait se choisit au panneau', () => {
    assert.equal(designationAction('choice', 0, 'p1:fury-b'), 'choice:0:p1:fury-b');

    const detail = { stepIndex: 0, sourceInstanceId: 'p1:mesmerize', modes: [{ rank: 0, steps: ['return'] }, { rank: 1, steps: ['modifier'] }] };
    assert.deepEqual(ids(answerPanel(projection({ kind: 'choice', seat: 0, rule: '355.3', detail }))), ['mode:0:0', 'mode:0:1']);
});
