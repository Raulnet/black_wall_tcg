/*
 * `public/js/session/move.js` — la composition PURE du Standard Move (144) : « cible de dépôt +
 * unité → identifiant ».
 *
 * Tranche 6 de la task-19. Ce qui est ici est ce qui n'a pas de DOM. Le reste — l'unité qui se
 * saisit, les Locations qui s'allument, l'armement au clavier, le `422` du Move retenu — est un vrai
 * geste de navigateur et se garde par `make js-e2e`, sur une partie réelle.
 *
 * <a id="ce-quon-eprouve"></a>
 * Ce qu'on éprouve n'est pas la grammaire pour elle-même mais les quatre choses dont l'oubli
 * produirait une faute :
 *
 *  - **la destination est OBLIGATOIRE**, contrairement à `play:` (`RiftboundTurnActions::MOVE` :
 *    « il porte une destination pour la même raison que `play:` en porte une »). Un sort n'entre
 *    nulle part ; une unité qui bouge va forcément quelque part ;
 *  - **l'aire ne compose RIEN**, et ce n'est pas un filtre : `move:` n'a pas de forme sans
 *    destination, donc il n'y a pas d'identifiant à envoyer. Composer `move:{instance}` enverrait au
 *    serveur une action que sa découpe ne sait pas lire, et le refus se lirait comme une règle du
 *    jeu (`move.js` `#la-regle`) ;
 *  - **la cible est la MÊME que celle du PLAY**, et elle n'a qu'une définition : `destinationOf()`
 *    est importée de `drag.js` plutôt que réécrite. Ce test la relit par les deux verbes pour que
 *    les deux ne puissent pas diverger sans rougir ;
 *  - **rien n'est échappé**, comme pour `play:` : le serveur découpe par la DROITE en s'appuyant sur
 *    le vocabulaire fermé des Locations (`RiftboundTurnActions` `#decoupe`).
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { DropKind, playAction, targetOf } from '../../../public/js/session/drag.js';
import { MOVE, destinationLabel, moveAction, moveActionId } from '../../../public/js/session/move.js';

/** Un hôte de dépôt tel que `CardDrag.markTargets()` le marque — un `dataset` et rien de plus. */
function host(drop, battlefield = undefined) {
    return { dataset: battlefield === undefined ? { drop } : { drop, battlefield } };
}

const INSTANCE = 'p0:main-3:0';

test('la grammaire est celle du moteur — `move:{instance}:{destination}`', () => {
    // `RiftboundTurnActions::moveActionId()`, mot pour mot. Elle est COMPOSÉE et non cherchée dans
    // `legalActions` — le champ n'est plus servi depuis la sous-tranche 5.5 — mais elle reste celle
    // du serveur : un humain doit écrire dans `session_decisions` exactement ce qu'une politique CPU
    // y écrit.
    assert.equal(MOVE, 'move');
    assert.equal(moveActionId(INSTANCE, 'base'), 'move:p0:main-3:0:base');
    assert.equal(moveActionId(INSTANCE, 'battlefield:2'), 'move:p0:main-3:0:battlefield:2');
});

test('la Base et les Battlefields sont les deux destinations de la 144.4', () => {
    assert.equal(moveAction({ kind: DropKind.Base }, INSTANCE), 'move:p0:main-3:0:base');
    assert.equal(moveAction({ kind: DropKind.Battlefield, index: 0 }, INSTANCE), 'move:p0:main-3:0:battlefield:0');
    assert.equal(moveAction({ kind: DropKind.Battlefield, index: 2 }, INSTANCE), 'move:p0:main-3:0:battlefield:2');
});

test('l’aire ne compose RIEN — `move:` n’a pas de forme sans destination', () => {
    // C'est la seule différence de grammaire avec le PLAY, et elle vient de la règle : la 144.4
    // fait choisir une Location, quand la 355.2 dit « *For Units* » et laisse un sort sans
    // destination. Le silence est donc exact — il n'y a rien à envoyer, pas quelque chose qu'on
    // retiendrait.
    assert.equal(moveAction({ kind: DropKind.Arena }, INSTANCE), null);
    // Et le contraste est le point : la MÊME cible compose un identifiant pour l'autre verbe.
    assert.equal(playAction({ kind: DropKind.Arena }, INSTANCE), 'play:p0:main-3:0');
});

test('les deux-points de l’instance ne sont JAMAIS échappés', () => {
    assert.ok(moveAction({ kind: DropKind.Base }, 'p1:champion:0').endsWith('p1:champion:0:base'));
    assert.ok(!moveAction({ kind: DropKind.Battlefield, index: 1 }, 'p1:main-12:1').includes('%3A'));
});

test('sans unité saisie, rien ne se compose', () => {
    // Muet plutôt que bruyant, comme pour le PLAY : un glissé sans exemplaire est un geste qui n'a
    // pas commencé, pas un défaut de ce fichier.
    assert.equal(moveAction({ kind: DropKind.Base }, null), null);
    assert.equal(moveAction({ kind: DropKind.Battlefield, index: 0 }, ''), null);
});

test('une cible inconnue LÈVE, et un Battlefield sans rang aussi', () => {
    // Le même refus bruyant que le PLAY, et pour la même raison : `destinationOf()` est partagée,
    // donc les deux verbes tombent ensemble. Composer `move:x:battlefield:NaN` enverrait une
    // Location d'un vocabulaire que `PlayLocation::fromId()` refuse.
    assert.throws(() => moveAction({ kind: 'trash' }, INSTANCE), TypeError);
    assert.throws(() => moveAction(null, INSTANCE), TypeError);
    assert.throws(() => moveAction({ kind: DropKind.Battlefield }, INSTANCE), TypeError);
    assert.throws(() => moveAction({ kind: DropKind.Battlefield, index: '2' }, INSTANCE), TypeError);
});

test('la chaîne complète : un hôte marqué et une unité donnent l’identifiant du moteur', () => {
    // Les hôtes sont ceux que `CardDrag.markTargets()` pose à chaque état : ce module les LIT, il
    // n'en pose aucun (`move.js` `#deux-glisses`).
    assert.equal(moveAction(targetOf(host(DropKind.Base)), INSTANCE), 'move:p0:main-3:0:base');
    assert.equal(moveAction(targetOf(host(DropKind.Battlefield, '1')), INSTANCE), 'move:p0:main-3:0:battlefield:1');
    assert.equal(moveAction(targetOf(host(DropKind.Arena)), INSTANCE), null);
});

test('la destination se DIT, et le nom du champ y est entré avec projection.battlefields', () => {
    // Le rang SEUL était un aveu daté : `projection` ne décrivait pas les battlefields, donc
    // l'écran n'avait que l'index de `PlayLocation`. `projection.battlefields` existe depuis la
    // task-23 (⚖️ n°3), et le nom vient exactement là où l'aveu disait qu'il viendrait.
    assert.equal(destinationLabel({ kind: DropKind.Base }), 'Base');
    assert.equal(destinationLabel({ kind: DropKind.Battlefield, index: 0 }), 'Battlefield 1');
    assert.equal(destinationLabel({ kind: DropKind.Battlefield, index: 2 }), 'Battlefield 3');
    // Le nom SERVI, et le rang gardé à côté : c'est lui que `move:` porte (`battlefield:1`), donc
    // un joueur qui lit un refus doit pouvoir relier la phrase à l'identifiant.
    assert.equal(
        destinationLabel({ kind: DropKind.Battlefield, index: 0 }, 'Ionia'),
        'Ionia (Battlefield 1)',
    );
    // Rien de servi → le rang seul, jamais un identifiant recopié en guise de nom.
    assert.equal(destinationLabel({ kind: DropKind.Battlefield, index: 1 }, ''), 'Battlefield 2');
    assert.equal(destinationLabel({ kind: DropKind.Battlefield, index: 1 }, null), 'Battlefield 2');
    // Le nom n'atteint jamais une Base : elle n'en a pas, et la 355.2.a la nomme par le siège.
    assert.equal(destinationLabel({ kind: DropKind.Base }, 'Ionia'), 'Base');
    // Un libellé lisible plutôt qu'une levée : il n'entre dans aucun identifiant, donc s'y tromper
    // ne peut pas produire une action fausse — seulement une phrase moins précise.
    assert.equal(destinationLabel(null), 'Base');
});
