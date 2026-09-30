/*
 * `public/js/session/reading.js` — ce que l'écran REND de ce que la partie sert (task-177).
 *
 * Les fonctions pures seulement : ce qu'elles décident est ce qui pourrait mentir. Le reste (poser un
 * nœud) se garde par l'e2e. Trois choses comptent plus que les autres, et chacune a son test :
 *
 *  - **un seul nombre** : la Might ou le couple « dégâts / Might », jamais les deux (⚖️ n°1, n°2) ;
 *  - **Stunned ne touche pas au nombre** (423.1.b / 423.1.c) : le mot s'ajoute, le chiffre reste ;
 *  - **un objet qui n'est pas une unité du Board n'a aucune lecture** — une carte de main sert une
 *    `might` imprimée et pas de `damage`, et lui dessiner un nombre ferait lire un état qu'elle n'a pas.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import {
    causeLines,
    conditionLines,
    layerWord,
    turnMarker,
    unitReading,
    visibleAttachments,
} from '../../../public/js/session/reading.js';
import { banishedCount } from '../../../public/js/session/banishment.js';

/** L'unité de la maquette : Cithria, 1 imprimée, un Buff, deux attachés (+2, +1), blessée de 2. */
const CITHRIA = {
    instanceId: 'p0:cithria', might: 5, printedMight: 1, damage: 2, buffed: true, buffs: 1,
    empowered: true, stunned: true, prevent: null,
    mightCauses: [
        { cause: 'printed', amount: 1, rule: '142.4.b' },
        { cause: 'buff', amount: 1, rule: '703' },
        { cause: 'attachment', amount: 2, rule: '137', source: { name: "Doran's Blade" } },
        { cause: 'attachment', amount: 1, rule: '137', source: { name: 'Cull' } },
    ],
};

test('une carte de MAIN n’a aucune lecture d’unité — `might` imprimée, pas de `damage`', () => {
    assert.equal(unitReading({ instanceId: 'h', might: 3 }), null);
    assert.equal(unitReading(null), null);
    assert.equal(unitReading({ damage: 0, might: null }), null, 'un gear du Board : pas de Might');
});

test('Stunned ajoute un MOT et ne touche pas au nombre (423.1.b / 423.1.c)', () => {
    const reading = unitReading(CITHRIA);
    assert.equal(reading.might, 5, 'la Might servie, entière');
    assert.deepEqual(reading.marks.map((mark) => mark.kind), ['stun', 'emp', 'buff']);
});

test('l’écart à l’imprimée se lit sur deux nombres SERVIS, jamais calculé', () => {
    assert.equal(unitReading(CITHRIA).trend, 'up');
    assert.equal(unitReading({ damage: 0, might: 3, printedMight: 5 }).trend, 'down');
    assert.equal(unitReading({ damage: 0, might: 3, printedMight: 3 }).trend, null);
    assert.equal(unitReading({ damage: 0, might: 3 }).trend, null, 'sans imprimée servie, rien');
});

test('plusieurs compteurs se comptent (426.1.b.2) ; un Prevent s’écrit avec sa valeur (437.3)', () => {
    const reading = unitReading({ damage: 0, might: 8, buffed: true, buffs: 3, prevent: 3 });
    assert.deepEqual(reading.marks.map((mark) => mark.label), ['buff ×3', 'prévient 3']);
});

test('les causes du panneau I — l’imprimée nue, puis chaque montant signé et sa source', () => {
    assert.deepEqual(causeLines(CITHRIA.mightCauses), [
        '1 imprimée (142.4.b)',
        '+1 compteur de Buff (703)',
        "+2 Doran's Blade (137)",
        '+1 Cull (137)',
    ]);
    assert.deepEqual(causeLines([{ cause: 'printed', amount: 5, rule: '142.4.b' }, { cause: 'effects', amount: -2, rule: '477' }]),
        ['5 imprimée (142.4.b)', '-2 effets en cours (477)']);
});

test('les attachés visibles sont BORNÉS à deux, le reste est un compte (434.1.b.1)', () => {
    assert.deepEqual(visibleAttachments([{}, {}, {}, {}]).more, 2);
    assert.equal(visibleAttachments([{}]).shown.length, 1);
    assert.deepEqual(visibleAttachments(undefined), { shown: [], more: 0 });
});

test('le « * » est SERVI (738) et « puis » n’apparaît qu’avec une file déformée', () => {
    assert.deepEqual(turnMarker({ additional: false, queue: [] }), { star: false, next: null });
    assert.deepEqual(turnMarker({ additional: true, queue: [{ seat: 1, additional: false }] }), {
        star: true,
        next: { seat: 1, additional: false },
    });
});

test('une condition inconnue s’imprime telle quelle ; un Score interdit RETIRE, une fenêtre ouvre', () => {
    const lines = conditionLines([
        { id: 'score_points', rule: '471.1', source: { name: 'Tianna Crownguard' } },
        { id: 'grants_repeat', rule: '820.1.c', source: { cardId: 'sfd-078-221', name: 'Temporal Portal' } },
        { id: 'a_future_window', rule: '999', source: { cardId: 'x-1' } },
    ]);
    assert.deepEqual(lines.map((line) => [line.word, line.denies]), [
        ['ne marque pas', true],
        ['prochain sort : [Repeat]', false],
        ['a_future_window', false],
    ]);
    assert.equal(lines[2].source, 'x-1');
});

test('la couche d’un refus en un mot — et `null` quand la carte est offerte (⚖️ n°9)', () => {
    assert.equal(layerWord(null), null);
    assert.equal(layerWord({ layer: 'not_payable', reason: 'cost_not_payable', rule: '444' }), 'à payer');
    assert.equal(layerWord({ layer: 'restricted' }), 'interdit');
    assert.equal(layerWord({ layer: 'a_new_layer' }), 'a_new_layer', 'jamais un mot inventé');
});

test('le compte du Bannissement additionne les deux sièges, servis (108.6.e)', () => {
    assert.equal(banishedCount([{ banishmentCount: 2 }, { banishmentCount: 1 }]), 3);
    assert.equal(banishedCount([]), 0);
});

/* ---- ⚖️ n°12 — la pile et le Trash refaits ------------------------------ */

import { choiceChips } from '../../../public/js/session/chain.js';
import { trashQuestion, trashTypes } from '../../../public/js/session/trash.js';

test('une puce par choix, NOMMÉE par ce que l’écran dessine — et une clef inconnue telle quelle', () => {
    const chips = choiceChips(
        { location: 'battlefield:0', 'target:0': 'p1:unit', repeat: true, accelerate: false, noted_might: 4 },
        (id) => (id === 'p1:unit' ? 'Cithria of Cloudfield' : id),
        (place) => (place === 'battlefield:0' ? 'Zaun Warrens' : place),
    );
    assert.deepEqual(chips.map((chip) => [chip.label, chip.value]), [
        ['lieu', 'Zaun Warrens'],
        ['cible', 'Cithria of Cloudfield'],
        ['+', '[Repeat]'],
        ['noted_might', '4'],
    ]);
    assert.deepEqual(chips[1].targets, ['p1:unit'], 'la cible se marque au survol');
    assert.deepEqual(choiceChips(null), []);
});

test('le Trash distingue « je regarde » de « je choisis » par la question SERVIE au spectateur', () => {
    const projection = {
        viewerSeat: 0,
        awaiting: { kind: 'choice', seat: 0, rule: '416.6', detail: { remaining: 2, candidates: [{ instanceId: 'p0:a' }] } },
    };
    assert.deepEqual(trashQuestion(projection), { candidates: ['p0:a'], rule: '416.6', remaining: 2 });
    assert.equal(trashQuestion({ ...projection, viewerSeat: 1 }), null, 'la question d’en face ne se pose pas ici');
    assert.equal(trashQuestion({ awaiting: { kind: 'none', seat: null } }), null);
    assert.deepEqual(trashTypes([{ types: ['unit'] }, { types: ['spell'] }, { types: ['unit'] }]), ['unit', 'spell']);
});
