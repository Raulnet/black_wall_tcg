/*
 * `public/js/session/drag.js` — la composition PURE de la 353 + 355.2 : « cible de dépôt +
 * exemplaire → identifiant ».
 *
 * Sous-tranche 5.2 de la task-19. Ce qui est ici est ce qui n'a pas de DOM. Le reste — le glissé
 * qui démarre, les cases qui s'allument, la carte qui quitte la main, le `422` qui s'affiche — est
 * un vrai geste de navigateur et se garde par `make js-e2e`, sur une partie réelle. La task-17 a
 * mesuré une fois pour toutes ce que la lecture ne prouve pas ici : `draggable` par défaut n'est
 * pas une ligne de code, c'est une ligne ABSENTE.
 *
 * <a id="ce-quon-eprouve"></a>
 * Ce qu'on éprouve n'est pas la grammaire pour elle-même mais les quatre choses dont l'oubli
 * produirait une faute :
 *
 *  - **la cible décide de la destination, et rien d'autre ne la décide.** Le front ne lit ni le
 *    type de la carte, ni son coût, ni le contrôleur du Battlefield : il compose depuis la case où
 *    la carte tombe (`drag.js` `#la-case-compose`) — sauf quand l'OFFRE nomme la carte jouable
 *    sans Location (un sort, `#un-sort-na-pas-de-case`) : la case n'est alors pas une destination.
 *    Une carte que l'offre ne porte pas compose depuis la case, et c'est le MOTEUR qui refuse —
 *    le renversement de `mulligan.js` `#composer-nest-pas-decider` ;
 *  - **l'aire ne porte AUCUNE destination.** `null` et non `'base'` par défaut, exactement comme
 *    `RiftboundTurnActions::playActionId()` : « cette carte n'entre nulle part » et « elle entre à
 *    la Base » sont deux choses différentes, et la 355.2 ne parle que des unités ;
 *  - **rien n'est échappé.** Un identifiant d'instance contient lui-même des deux-points, et le
 *    serveur découpe par la DROITE en s'appuyant sur le vocabulaire fermé des Locations
 *    (`RiftboundTurnActions` `#decoupe`). Ce test est ce qui empêchera d'ajouter un jour un
 *    `encodeURIComponent` bien intentionné ;
 *  - **une cible inconnue LÈVE.** Elle ne peut être qu'un défaut de ce fichier, et composer
 *    `play:x:undefined` l'enverrait au serveur sous la forme d'un refus dont personne ne saurait
 *    qu'il vient du navigateur.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { DropKind, playAction, playActionId, targetOf, unlocatedPlay } from '../../../public/js/session/drag.js';

/** Un hôte de dépôt tel que `markTargets()` le marque — un `dataset` et rien de plus. */
function host(drop, battlefield = undefined) {
    return { dataset: battlefield === undefined ? { drop } : { drop, battlefield } };
}

const INSTANCE = 'p0:main-3:0';

test('la grammaire est celle du moteur — `play:{instance}[:{destination}]`', () => {
    // `RiftboundTurnActions::playActionId()`, mot pour mot. Elle est COMPOSÉE et non cherchée dans
    // `legalActions` — pas une ligne du dossier ne nomme ce champ — mais elle reste celle du
    // serveur : un humain doit écrire dans `session_decisions` exactement ce qu'une politique CPU
    // y écrit.
    assert.equal(playActionId(INSTANCE), 'play:p0:main-3:0');
    assert.equal(playActionId(INSTANCE, 'base'), 'play:p0:main-3:0:base');
    assert.equal(playActionId(INSTANCE, 'battlefield:2'), 'play:p0:main-3:0:battlefield:2');
});

test('un coût additionnel déclaré est un TROISIÈME segment — 356.2.b.1', () => {
    // `RiftboundTurnActions::playActionId()`, troisième forme. Elle n'arrive JAMAIS d'un glissé :
    // un lâcher désigne une case et pas un prix, donc le seul appelant est le menu contextuel, qui
    // a de quoi énumérer deux formes du même geste.
    assert.equal(
        playActionId(INSTANCE, 'base', 'accelerate'),
        'play:p0:main-3:0:base:accelerate',
    );
    assert.equal(
        playActionId(INSTANCE, 'battlefield:2', 'accelerate'),
        'play:p0:main-3:0:battlefield:2:accelerate',
    );

    // Sans destination, le coût est le SECOND segment (task-174) : `[Repeat]` (820) ne réserve rien
    // aux unités et se déclare sur un sort. L'écran recopie la grammaire du serveur sans trier les
    // coûts : un `[Accelerate]` sans Location (805.1, « *a Unit ability* ») n'est jamais SERVI, donc
    // jamais composé par le menu — et s'il l'était, `POST /action` le refuserait.
    assert.equal(playActionId(INSTANCE, null, 'accelerate'), 'play:p0:main-3:0:accelerate');
});

test('la Base du spectateur — 355.2.a', () => {
    assert.equal(playAction({ kind: DropKind.Base }, INSTANCE), 'play:p0:main-3:0:base');
});

test('un Battlefield porte son INDEX, celui que `PlayLocation::id()` écrit', () => {
    assert.equal(playAction({ kind: DropKind.Battlefield, index: 0 }, INSTANCE), 'play:p0:main-3:0:battlefield:0');
    assert.equal(playAction({ kind: DropKind.Battlefield, index: 2 }, INSTANCE), 'play:p0:main-3:0:battlefield:2');
});

test('l’aire ne porte AUCUNE destination — un sort n’entre nulle part (359.3.d)', () => {
    // Et surtout pas `:base` : la 355.2 dit « *For Units* », donc une destination sur un sort
    // nommerait un choix que la règle ne lui offre pas (`RiftboundTurnActions` `#deux-formes`).
    assert.equal(playAction({ kind: DropKind.Arena }, INSTANCE), 'play:p0:main-3:0');
});

test('les deux-points de l’instance ne sont JAMAIS échappés', () => {
    // Le serveur découpe par la droite en reconnaissant la Location, jamais par la gauche : un
    // `encodeURIComponent` rendrait l'identifiant introuvable, et le refus serait un
    // `action_not_offered` que personne ne saurait imputer au navigateur.
    assert.ok(playAction({ kind: DropKind.Base }, 'p1:champion:0').endsWith('p1:champion:0:base'));
    assert.ok(!playAction({ kind: DropKind.Arena }, 'p1:main-12:1').includes('%3A'));
});

test('sans carte saisie, rien ne se compose', () => {
    // Muet plutôt que bruyant, contrairement à une cible inconnue : un glissé sans exemplaire est
    // un geste qui n'a pas commencé (une carte face cachée n'a pas d'`instanceId`, 108.7), pas un
    // défaut de ce fichier.
    assert.equal(playAction({ kind: DropKind.Base }, null), null);
    assert.equal(playAction({ kind: DropKind.Arena }, ''), null);
});

test('une cible inconnue LÈVE — elle ne peut être qu’un défaut de ce fichier', () => {
    assert.throws(() => playAction({ kind: 'trash' }, INSTANCE), TypeError);
    assert.throws(() => playAction(null, INSTANCE), TypeError);
    assert.throws(() => playAction({}, INSTANCE), TypeError);
});

test('un Battlefield sans index LÈVE — une case rendue sans son rang est un défaut de RENDU', () => {
    // `board.js` pose `data-battlefield` depuis la tranche 1 ; s'il venait à manquer, composer
    // `battlefield:NaN` enverrait au serveur une Location d'un vocabulaire qu'il refuse
    // (`PlayLocation::fromId()`), et le refus se lirait comme une règle du jeu.
    assert.throws(() => playAction({ kind: DropKind.Battlefield }, INSTANCE), TypeError);
    assert.throws(() => playAction({ kind: DropKind.Battlefield, index: Number.NaN }, INSTANCE), TypeError);
    assert.throws(() => playAction({ kind: DropKind.Battlefield, index: '2' }, INSTANCE), TypeError);
    assert.throws(() => playAction({ kind: DropKind.Battlefield, index: -1 }, INSTANCE), TypeError);
});

test('`targetOf()` lit `data-drop` et rien d’autre', () => {
    // La marque est l'unique porte, comme `data-rune-gesture` pour la 164.2 : un nœud qui ne la
    // porte pas n'est pas une cible, quelle que soit sa classe ou sa place dans le plateau.
    assert.deepEqual(targetOf(host(DropKind.Base)), { kind: 'base' });
    assert.deepEqual(targetOf(host(DropKind.Arena)), { kind: 'arena' });
    assert.deepEqual(targetOf(host(DropKind.Battlefield, '2')), { kind: 'battlefield', index: 2 });
    assert.equal(targetOf({ dataset: {} }), null);
    assert.equal(targetOf(null), null);
});

test('la chaîne complète : un hôte marqué et un exemplaire donnent l’identifiant du moteur', () => {
    // Les trois formes, dans l'ordre du tableau de `drag.js` `#la-case-compose`. C'est ce que le
    // parcours e2e rejoue avec un vrai `DataTransfer` ; l'avoir ici rend la faute lisible sans
    // navigateur.
    assert.equal(playAction(targetOf(host(DropKind.Base)), INSTANCE), 'play:p0:main-3:0:base');
    assert.equal(playAction(targetOf(host(DropKind.Battlefield, '1')), INSTANCE), 'play:p0:main-3:0:battlefield:1');
    assert.equal(playAction(targetOf(host(DropKind.Arena)), INSTANCE), 'play:p0:main-3:0');
});

test('820 — `[Repeat]` sans destination compose `play:{instance}:repeat` (task-174)', () => {
    assert.equal(playActionId(INSTANCE, null, 'repeat'), `play:${INSTANCE}:repeat`);
    assert.equal(playActionId(INSTANCE, null, null), `play:${INSTANCE}`, 'la forme nue ne change pas');
});

test('un sort OFFERT sans Location se joue sans destination, quelle que soit la case — 355.2 (task-178)', () => {
    // La session 303 : Gust glissé sur le Battlefield 0 pendant un Showdown partait en
    // `play:…:battlefield:0`, refusé, et rien ne se retentait. L'offre sert un `play` sans
    // `destination` : la case ne nomme rien, le ciblage (355.8) vient après.
    const spell = [{ kind: 'play', rule: '347.1', unavailable: null }];
    assert.equal(unlocatedPlay(spell), true);

    for (const target of [host('base'), host('battlefield', '0'), host('arena')]) {
        assert.equal(playAction(targetOf(target), INSTANCE, unlocatedPlay(spell)), 'play:p0:main-3:0');
    }
});

test('une unité offerte, une carte non offerte : la case compose — l’offre seule nomme l’absence de Location', () => {
    const unit = [
        { kind: 'play', rule: '353', unavailable: null, destination: 'base' },
        { kind: 'play', rule: '353', unavailable: null, destination: 'battlefield:0' },
    ];
    const refused = [{ kind: 'play', rule: '353', unavailable: { code: 'cannot_afford', rule: '356' } }];

    assert.equal(unlocatedPlay(unit), false);
    assert.equal(unlocatedPlay(refused), false, 'une carte que le moteur ne porte pas : il dira pourquoi');
    assert.equal(unlocatedPlay(undefined), false);
    assert.equal(playAction(targetOf(host('base')), INSTANCE, unlocatedPlay(unit)), 'play:p0:main-3:0:base');
});
