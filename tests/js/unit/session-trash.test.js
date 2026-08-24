/*
 * `public/js/session/trash.js` — la seule correspondance PURE du tiroir du Trash (tranche 8).
 *
 * Un côté du plateau contre un siège, et c'est tout ce que ce module décide : le contenu vient de
 * `projection.seats[i].trash`, décrit par le serveur depuis la task-11, et l'ouverture est une
 * modale de Bootstrap. Le reste se garde par `make js-e2e`.
 *
 * <a id="pourquoi-ce-test"></a>
 * **Pourquoi cette fonction mérite un test à elle seule** : elle est l'INVERSE de
 * `translate.js sideOf()`, écrite dans l'autre sens et dans un autre fichier. Deux tables de
 * correspondance qui ne se vérifient pas l'une l'autre est exactement ce qui produit un tiroir qui
 * montre la défausse d'en face — un défaut qui ne se voit qu'en jouant le siège 1, c'est-à-dire
 * jamais dans une partie montée par défaut. Le test les confronte donc **toutes les deux**.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import { seatOfSide } from '../../../public/js/session/trash.js';
import { sideOf } from '../../../public/js/session/translate.js';

test('les deux sens se referment — c’est la seule chose qui compte ici', () => {
    // Le siège 0 est EN BAS quel que soit celui qu'on tient (`translate.js sideOf()`) : ce qui
    // dépend du spectateur est ce qu'il a le droit de VOIR, et la projection s'en charge. Le Trash,
    // lui, est public pour les deux (108.2.d) — donc rien à masquer, seulement à ne pas confondre.
    for (const seat of [0, 1]) {
        assert.equal(seatOfSide(sideOf(seat)), seat);
    }
});

test('un côté inconnu ne rend AUCUN siège — jamais le siège 0 par défaut', () => {
    // Un repli sur 0 ouvrirait la défausse du bas sur un clic qui ne la désignait pas, ce qui est la
    // pire des trois issues : silencieux et plausible.
    for (const nothing of [null, undefined, '', 'p3', 'P1']) {
        assert.equal(seatOfSide(nothing), null);
    }
});
