/*
 * `public/js/session/target.js` — la composition PURE d'un choix de cible (355.8) : « ce que
 * l'attente sert + l'objet désigné → identifiant ».
 *
 * Tranche 7a de la task-19. Ce qui est ici est ce qui n'a pas de DOM. Le reste — la candidate qui
 * s'allume, le clic qui vise, la porte du Move qui lui est retirée — est un vrai geste de navigateur
 * et se garde par `make js-e2e`, sur une partie réelle.
 *
 * <a id="ce-quon-eprouve"></a>
 * Ce qu'on éprouve n'est pas la grammaire pour elle-même mais les trois choses dont l'oubli
 * produirait une faute :
 *
 *  - **le rang vient de l'attente et de nulle part ailleurs.** C'est ce qui distingue ce geste de
 *    tous les autres du dossier : `play:`, `move:` et `add:` se composent depuis ce que l'écran
 *    dessine déjà, celui-ci a besoin d'une donnée SERVIE — un rang d'instruction n'est pas
 *    devinable (`TargetView` `#plus-servie`, le coût que la sous-tranche 5.5 avait nommé) ;
 *  - **le rang vient EN PREMIER**, à l'inverse de `move:{instance}:{location}` : le serveur découpe
 *    en `explode(':', $id, 3)` parce qu'un identifiant d'instance porte lui-même des deux-points, et
 *    inverser les deux champs enverrait une action que sa découpe ne sait pas lire ;
 *  - **rien n'est filtré ici.** Composer n'est pas décider : l'appartenance aux candidates est
 *    vérifiée par `POST /action` contre l'offre du moteur, et la refaire dans le navigateur serait
 *    une seconde implémentation de la 355.9.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { TARGET, candidateIds, targetAction, targetActionId } from '../../../public/js/session/target.js';
import { targetLine } from '../../../public/js/session/translate.js';

/** Ce que l'attente sert sous `kind: target` — trois clefs, `RiftboundSessionProjection` `#detail-de-cible`. */
const DETAIL = {
    stepIndex: 0,
    source: { instanceId: 'p0:ogs-022-024:0', cardId: 'ogs-022-024', name: 'Final Spark' },
    candidates: [
        { instanceId: 'p1:ogn-142-298:0', cardId: 'ogn-142-298', name: 'Mountain Drake', location: 'base:1' },
        { instanceId: 'p1:ogn-142-298:1', cardId: 'ogn-142-298', name: 'Mountain Drake', location: 'battlefield:0' },
    ],
};

test('la grammaire est celle du moteur — `target:{stepIndex}:{instance}`', () => {
    // `RiftboundTargetActions::actionId()`, mot pour mot. Elle est COMPOSÉE et non cherchée dans une
    // liste servie : aucune candidate ne porte d'identifiant d'action (⚖️ n°1 de la tranche 7).
    assert.equal(TARGET, 'target');
    assert.equal(targetActionId(0, 'p1:ogn-142-298:1'), 'target:0:p1:ogn-142-298:1');
    assert.equal(targetActionId(5, 'p0:main-3:0'), 'target:5:p0:main-3:0');
});

test('le rang vient du DÉTAIL, et sans lui rien ne se compose', () => {
    // C'est toute la tranche en trois lignes : le front sait dessiner l'objet visé, il ne sait pas
    // à quelle instruction il répond. `Icathian Rain` en pose six d'affilée.
    assert.equal(targetAction(DETAIL, 'p1:ogn-142-298:1'), 'target:0:p1:ogn-142-298:1');
    assert.equal(targetAction({ ...DETAIL, stepIndex: 3 }, 'p1:ogn-142-298:1'), 'target:3:p1:ogn-142-298:1');
    // Muet plutôt que bruyant : « la question n'est pas posée » n'est pas un défaut de ce fichier.
    assert.equal(targetAction(null, 'p1:ogn-142-298:1'), null);
    assert.equal(targetAction({}, 'p1:ogn-142-298:1'), null);
    assert.equal(targetAction({ stepIndex: '0' }, 'p1:ogn-142-298:1'), null);
    assert.equal(targetAction({ stepIndex: -1 }, 'p1:ogn-142-298:1'), null);
});

test('sans objet désigné, rien ne se compose non plus', () => {
    assert.equal(targetAction(DETAIL, null), null);
    assert.equal(targetAction(DETAIL, ''), null);
});

test('les deux-points de l’instance ne sont JAMAIS échappés', () => {
    // Le serveur découpe par la GAUCHE ici (`explode(':', $id, 3)`), là où `move:` découpe par la
    // droite : le champ variable est en queue, donc l'instance passe telle quelle.
    assert.ok(targetAction(DETAIL, 'p1:champion:0').endsWith(':p1:champion:0'));
    assert.ok(!targetAction(DETAIL, 'p1:main-12:1').includes('%3A'));
});

test('rien n’est FILTRÉ — composer n’est pas décider', () => {
    // Une instance hors des candidates compose quand même : c'est `POST /action` qui confronte
    // l'identifiant à l'offre (355.9), et un contrôle de plus ici en serait une seconde lecture.
    // Ce qui borne le geste est le MARQUAGE, pas la composition.
    assert.equal(targetAction(DETAIL, 'p0:une-autre:0'), 'target:0:p0:une-autre:0');
});

test('les candidates se LISENT, et deux-points compris', () => {
    const ids = candidateIds(DETAIL);

    assert.ok(ids.has('p1:ogn-142-298:0'));
    assert.ok(ids.has('p1:ogn-142-298:1'));
    assert.equal(ids.size, 2);
    // Une attente `target` en porte toujours au moins deux (355.10.d.2) ; le module ne s'en sert
    // pas pour décider, mais un écran peut compter dessus.
    assert.ok(ids.size >= 2);
});

test('un détail absent ou malformé rend un ensemble VIDE plutôt que de lever', () => {
    // Un rendu ne doit pas casser sur un payload : la ligne d'attente porte déjà le pourquoi, et
    // une exception ici effacerait le plateau entier.
    assert.equal(candidateIds(null).size, 0);
    assert.equal(candidateIds({}).size, 0);
    assert.equal(candidateIds({ candidates: 'deux' }).size, 0);
    assert.equal(candidateIds({ candidates: [{}, { instanceId: '' }, { instanceId: 'p0:x:0' }] }).size, 1);
});

test('la ligne d’attente DIT qui demande, et pour quelle instruction', () => {
    // Le rang est écrit +1 parce qu'il se LIT — `destinationLabel()` fait déjà ce choix pour un
    // Battlefield —, là où l'identifiant composé porte le rang brut du moteur.
    const line = targetLine(DETAIL);

    assert.equal(line.source, 'Final Spark');
    assert.equal(line.step, 0);
    assert.equal(line.count, 2);
    assert.equal(line.text, '« Final Spark » vise — instruction 1, 2 cibles');
    assert.equal(targetLine({ ...DETAIL, stepIndex: 3 }).text, '« Final Spark » vise — instruction 4, 2 cibles');
});

test('la ligne ne traduit RIEN de ce que la cible subira', () => {
    // « Deal 3 » et « Ready » produisent le même `target:0:{id}` (`RiftboundTargetActions`
    // `#pas-la-carte`) : ce que l'instruction fait est sur la carte, que `projection.chain` sert
    // déjà, et c'est la surimpression de §12.13 qui le reliera (tranche 8).
    const line = targetLine(DETAIL);

    assert.ok(!line.text.includes('dégât'));
    assert.ok(!line.text.includes('Deal'));
});

test('un détail incomplet donne une phrase VRAIE plutôt qu’une phrase vide', () => {
    // Le repli nomme ce qu'on sait : « la carte qui vise » est exact, là où un nom inventé ou un
    // identifiant recopié seraient l'un faux et l'autre illisible.
    assert.equal(targetLine(null).source, 'la carte qui vise');
    assert.equal(targetLine(null).text, '« la carte qui vise » vise');
    assert.equal(targetLine({ stepIndex: 0, candidates: [] }).text, '« la carte qui vise » vise — instruction 1');
    assert.equal(targetLine({ source: { name: 'Incinerate' } }).text, '« Incinerate » vise');
    // Une seule candidate ne se dit pas au pluriel : le moteur ne sert pas cet état (355.10.d.2),
    // et une phrase fausse sur un état impossible resterait une phrase fausse.
    assert.equal(targetLine({ stepIndex: 0, candidates: [{}] }).text, '« la carte qui vise » vise — instruction 1, 1 cible');
});
