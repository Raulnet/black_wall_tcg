/*
 * `public/js/session/designate.js` — la désignation UNIQUE (task-173) : ce qui se compose et ce qui
 * se lit, sans DOM. Le marquage lui-même — une candidate qui s'allume là où elle est dessinée — est
 * un geste de navigateur, et se garde par `make js-e2e`.
 *
 * Ce qu'on éprouve est ce dont l'oubli produirait une faute silencieuse :
 *
 *  - **une source de plus n'est pas un genre de plus** : `target` et `choice` servent la même forme,
 *    et la seule différence est le verbe composé — jamais la zone ;
 *  - **une part de répartition n'est pas une candidate** (355.14.e) : elle se dit en montants ;
 *  - **l'appartenance au Trash se LIT** dans `seats[].trash`, jamais dans le `kind` ni la `location` ;
 *  - **l'objet d'une question n'est pas une candidate** — il se marque, il ne se clique pas.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import {
    KINDS, designatable, designationAction, hintOf, question, subjectsOf, trashSeatOf,
} from '../../../public/js/session/designate.js';

const CULL = {
    stepIndex: 1,
    remaining: 1,
    source: { instanceId: 'p1:ogn-001:0', cardId: 'ogn-001-298', name: 'Cull the Weak' },
    candidates: [
        { instanceId: 'p0:ogn-087-298:0', cardId: 'ogn-087-298', name: 'Unit A' },
        { instanceId: 'p0:ogs-016-024:1', cardId: 'ogs-016-024', name: 'Unit B' },
    ],
};

function projection(awaiting, seats = []) {
    return { viewerSeat: 0, seq: 12, seats, awaiting };
}

test('deux attentes désignent, et elles seules', () => {
    assert.deepEqual([...KINDS].sort(), ['choice', 'target']);

    for (const kind of ['pay', 'reaction', 'order_triggers', 'mulligan', 'discretionary']) {
        assert.equal(question(projection({ kind, seat: 0, rule: 'x', detail: CULL })), null, kind);
    }
});

test('la question est celle du SPECTATEUR, et elle porte un rang', () => {
    const asked = question(projection({ kind: 'choice', seat: 0, rule: '422.1.a', detail: CULL }));

    assert.deepEqual(asked, { kind: 'choice', step: 1, rule: '422.1.a', detail: CULL });
    // 337.1 — une question posée à l'autre siège ne se marque pas ici.
    assert.equal(question(projection({ kind: 'choice', seat: 1, rule: '422.1.a', detail: CULL })), null);
    // Le `detail` masqué (108.7) : l'autre siège ne reçoit rien, donc rien ne se compose.
    assert.equal(question(projection({ kind: 'choice', seat: 0, rule: '422.1.a' })), null);
    assert.equal(question(projection({ kind: 'target', seat: 0, rule: '355.8', detail: { candidates: [] } })), null);
    assert.equal(question({ awaiting: { kind: 'target', seat: 0, detail: CULL } }), null, 'sans siège tenu');
});

test('le verbe suit l’ATTENTE, jamais la zone', () => {
    // La même instance, deux questions : la grammaire de `RiftboundTargetActions` et celle de
    // `RiftboundChoiceActions`, mot pour mot, deux-points de l'instance compris.
    assert.equal(designationAction('target', 0, 'p1:ogn-142-298:1'), 'target:0:p1:ogn-142-298:1');
    assert.equal(designationAction('choice', 3, 'p0:ogn-087-298:0'), 'choice:3:p0:ogn-087-298:0');
    assert.equal(designationAction('pay', 0, 'p0:x:0'), null);
    assert.equal(designationAction('choice', -1, 'p0:x:0'), null);
    assert.equal(designationAction('choice', 0, ''), null);
    assert.equal(designationAction('choice', 0, null), null);
});

test('les candidates se lisent dans l’ordre servi, et une part de répartition n’en est pas une', () => {
    assert.deepEqual(designatable(CULL).map((row) => row.instanceId), ['p0:ogn-087-298:0', 'p0:ogs-016-024:1']);

    const split = {
        stepIndex: 0,
        candidates: [
            { instanceId: 'p1:a:0', name: 'A', min: 0, max: 3 },
            { instanceId: 'p1:b:0', name: 'B' },
            { instanceId: '', name: 'vide' },
            null,
        ],
    };
    assert.deepEqual(designatable(split).map((row) => row.instanceId), ['p1:b:0']);
    assert.deepEqual(designatable(null), []);
    assert.deepEqual(designatable({ players: [{ index: 1 }] }), [], '355.9.a — un joueur n’est pas une carte');
});

test('le Trash d’une candidate se LIT dans `seats[].trash`', () => {
    const seats = [
        { index: 0, trash: [{ instanceId: 'p0:ogn-010:0' }, { instanceId: 'p0:ogn-011:0' }] },
        { index: 1, trash: [{ instanceId: 'p1:ogn-020:0' }] },
    ];
    const at = projection(null, seats);

    assert.equal(trashSeatOf(at, 'p0:ogn-011:0'), 0);
    assert.equal(trashSeatOf(at, 'p1:ogn-020:0'), 1);
    // Une candidate du Board, de la main ou du dessus d'un deck : aucun Trash ne la porte.
    assert.equal(trashSeatOf(at, 'p0:ogn-087-298:0'), null);
    assert.equal(trashSeatOf({}, 'p0:ogn-011:0'), null);
});

test('l’objet de la question se marque sans être offert — 371.2.a et 702.2.b', () => {
    const replacement = { kind: 'choice', seat: 0, rule: '371.2.a', detail: { replacement: { instanceId: 'p0:u:0' } } };
    const member = { kind: 'choice', seat: 0, rule: '383.3.a.3', detail: { memberInstanceId: 'p0:m:1', sourceInstanceId: 'p0:s:0' } };

    assert.deepEqual(subjectsOf(projection(replacement)), ['p0:u:0']);
    // La SOURCE n'est pas l'objet : c'est le membre qu'on interroge.
    assert.deepEqual(subjectsOf(projection(member)), ['p0:m:1']);
    assert.deepEqual(subjectsOf(projection({ kind: 'choice', seat: 0, detail: CULL })), []);
    // Servi aux deux sièges (107.1.d) : l'objet se montre aussi à celui qui attend.
    assert.deepEqual(subjectsOf({ viewerSeat: 1, awaiting: { ...replacement, seat: 0 } }), ['p0:u:0']);
});

test('la phrase dit le geste et la règle SERVIE', () => {
    assert.equal(hintOf('target', 'Mountain Drake', '355.8'), 'Viser Mountain Drake (355.8)');
    assert.equal(hintOf('choice', 'Unit A', '422.1.a'), 'Désigner Unit A (422.1.a)');
    assert.equal(hintOf('choice', 'Unit A', null), 'Désigner Unit A');
});
