/*
 * `public/js/session/mulligan.js` — les deux fonctions PURES de la 117.
 *
 * Tranche 2 de la task-19, et le premier geste que ce dossier envoie. Ce qui est ici est ce qui n'a
 * pas de DOM : composer l'identifiant d'une décision, et savoir à qui la modale s'adresse. Le reste
 * — le panneau, le marquage, l'envoi, le refus affiché — est du placement de nœuds et un aller-retour
 * HTTP : ça se garde par `make js-e2e`, sur une partie réelle.
 *
 * Ce qu'on éprouve n'est pas la langue mais les quatre choses dont l'oubli produirait une faute :
 *
 *  - **la grammaire de l'identifiant est celle du moteur** (`declared:none`, `declared:1,3`) — un
 *    humain doit produire la même trace qu'une machine, sans quoi le journal cesse d'être comparable ;
 *  - **l'ordre est croissant** : `forHandSize()` énumère ainsi, donc `declared:3,1` désignerait la
 *    même main sans jamais figurer dans la liste — un refus qui ne parlerait que de l'ordre des clics ;
 *  - **AUCUN plafond n'est appliqué** : trois positions composent un identifiant parfaitement formé,
 *    que le moteur refusera en citant 117.1. C'est le contrat de la tranche, et c'est la ligne qui le
 *    tient — un `if (size < 2)` réintroduit ici la ferait rougir ;
 *  - **la modale s'ouvre pour un siège et un seul** : le `kind` dit quoi, `awaiting.seat` dit à qui,
 *    et `viewerSeat` dit qui regarde. Les trois, ou rien.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { declaredId, mulliganTarget } from '../../../public/js/session/mulligan.js';

/** Une main de quatre (116), telle que `RiftboundHandView::describe()` la sert. */
const HAND = [
    { position: 0, instanceId: 'i0', cardId: 'ogn-001-298', name: 'Une' },
    { position: 1, instanceId: 'i1', cardId: 'ogn-002-298', name: 'Deux' },
    { position: 2, instanceId: 'i2', cardId: 'ogn-003-298', name: 'Trois' },
    { position: 3, instanceId: 'i3', cardId: 'ogn-004-298', name: 'Quatre' },
];

function projection({ kind = 'mulligan', seat = 0, viewerSeat = 0, hand = HAND, max = 2 } = {}) {
    return {
        seq: 7,
        viewerSeat,
        awaiting: { kind, seat, rule: '117', min: 0, max },
        seats: [
            { index: 0, name: 'Joueur', hand: viewerSeat === 0 ? hand : null },
            { index: 1, name: 'CPU', hand: viewerSeat === 1 ? hand : null },
        ],
    };
}

test('garder sa main est une DÉCISION, et son identifiant le dit', () => {
    // 117.1 dit « up to two », donc zéro est une réponse et non une abstention — c'est aussi ce que
    // `awaiting.min` sert à 0. `DeclaredMulliganPolicy::NONE` écrit ce mot-là.
    assert.equal(declaredId([]), 'declared:none');
    assert.equal(declaredId(new Set()), 'declared:none');
});

test('les positions sont jointes par des virgules, dans l’ordre CROISSANT', () => {
    assert.equal(declaredId([0]), 'declared:0');
    assert.equal(declaredId([3, 1]), 'declared:1,3');
    // L'ordre des clics ne doit pas décider de la forme : `forHandSize()` énumère les paires en
    // ordre croissant, donc `declared:3,1` serait refusé pour une raison qui n'a aucun sens.
    assert.equal(declaredId(new Set([2, 0])), 'declared:0,2');
});

test('AUCUN plafond : trois positions composent un identifiant parfaitement formé', () => {
    // C'est tout le contrat de la tranche 2. L'ancien module refusait la troisième carte EN SILENCE
    // et le refus du moteur n'était jamais atteint ; ici il l'est, et 117.1 s'affiche avec lui.
    assert.equal(declaredId([0, 1, 2]), 'declared:0,1,2');
    assert.equal(declaredId([3, 2, 1, 0]), 'declared:0,1,2,3');
});

test('un doublon ne peut pas produire `declared:1,1`', () => {
    // Depuis l'écran le cas n'arrive pas — la sélection EST un `Set`. Le tenir ici est ce qui
    // empêche un second appelant de fabriquer un identifiant que l'énumération ne produit jamais.
    assert.equal(declaredId([1, 1, 1]), 'declared:1');
});

test('une position qui n’est pas un entier LÈVE, plutôt que d’envoyer `declared:NaN`', () => {
    // Ce n'est pas 117.1 appliquée par la petite porte : « une position est un entier » est la
    // grammaire de l'identifiant, pas une borne du jeu. Une valeur non entière ne peut venir que
    // d'un défaut de ce fichier, jamais d'un joueur.
    assert.throws(() => declaredId([1.5]), TypeError);
    assert.throws(() => declaredId(['0']), TypeError);
    assert.throws(() => declaredId([-1]), TypeError);
});

test('la modale s’ouvre quand le moteur attend CE siège, et elle rend sa main', () => {
    const target = mulliganTarget(projection());

    assert.equal(target.seat.index, 0);
    assert.equal(target.seat.hand.length, 4);
    // Le plafond est SERVI par `awaiting.max` : il est affiché, jamais appliqué.
    assert.equal(target.max, 2);
});

test('elle reste fermée quand le moteur attend QUELQU’UN D’AUTRE', () => {
    // Le siège 1 doit sa 117, le spectateur tient le 0 : on ne décide pas à la place d'un autre
    // siège, et le moteur refuserait de toute façon (`not_your_seat`, 117).
    assert.equal(mulliganTarget(projection({ seat: 1, viewerSeat: 0 })), null);
});

test('elle reste fermée pour un SPECTATEUR — une partie CPU contre CPU n’ouvre rien', () => {
    // `viewerSeat` est servi par le serveur plutôt que déduit : une déduction qui marche par
    // coïncidence (« le seul siège dont `hand` n'est pas nul ») casse quand le masquage bouge.
    assert.equal(mulliganTarget(projection({ viewerSeat: null, hand: null })), null);
});

test('elle reste fermée sur toute autre attente, et sur une projection absente', () => {
    for (const kind of ['discretionary', 'reaction', 'pay', 'target', 'none']) {
        assert.equal(mulliganTarget(projection({ kind })), null, `ouverte sur ${kind}`);
    }
    assert.equal(mulliganTarget(null), null);
    assert.equal(mulliganTarget({}), null);
});

test('un `max` non servi n’est pas remplacé par un 2 inventé', () => {
    // Le compteur tombe alors sur le seul compte : un aveu, pas une constante recopiée du moteur.
    const without = projection();
    delete without.awaiting.max;

    assert.equal(mulliganTarget(without).max, null);
});

test('le siège attendu est le nôtre mais sa main n’est pas décrite : ça LÈVE', () => {
    // La projection décrit la main de `viewerSeat` par contrat (108.7, 128) : son absence est une
    // incohérence de masquage, pas un cas de bord. Une modale sans cartes ne se relierait à rien.
    assert.throws(() => mulliganTarget(projection({ hand: null })), /main/);
});
