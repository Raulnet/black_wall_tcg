/*
 * `chain-reading.js` — le vocabulaire fermé et les deux compositions d'affichage.
 *
 * Le premier module converti de l'idiome « lecture de la source » (task-17), et le plus facile :
 * il n'a aucun DOM, ni à son niveau supérieur ni dans ses deux fonctions. Il s'importe donc tel
 * quel — aucune ligne de `public/js/` n'a bougé pour ce fichier-ci.
 *
 * Ce qu'on éprouve n'est pas la traduction (« pratique » plutôt que « practical » est une décision
 * de langue, pas une propriété) mais les trois choses dont l'oubli produirait une faute :
 *
 *  - le vocabulaire est **complet**, clef pour clef, sur ce que le serveur peut servir. Un motif
 *    absent s'afficherait `undefined` là où le module promet de montrer l'identifiant brut ;
 *  - `listenColumn()` **compose sans dédoubler** — c'est la moitié du correctif du 2026-08-15 ;
 *  - `bothEndsIds()` lit `selfPaired` et **ne recroise jamais** `providers` × `consumers`, ce qui
 *    serait la seconde dérivation que les deux écrans refusent.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

import {
    BOTH_ENDS,
    BOTH_ENDS_GLYPH,
    LINK,
    LISTENS,
    PLANLESS,
    PROVIDES,
    REASONS,
    UNCOUNTED,
    bothEndsIds,
    listenColumn,
} from '../../../public/js/chain-reading.js';

test('les quatre motifs du dériveur sont tous traduits', () => {
    // Recopiés de `riftbound:playbook:derive` : un motif que le serveur mesure et que ce module
    // ignorerait s'afficherait `undefined` dans une colonne d'aveu.
    for (const reason of ['practically_inert', 'out_of_hand', 'degenerate', 'not_a_trigger_chain']) {
        assert.equal(typeof REASONS[reason], 'string', `motif non traduit : ${reason}`);
        assert.notEqual(REASONS[reason].length, 0);
    }
});

test('les trois niveaux de lien de l’étape 14.1 portent un libellé ET une explication', () => {
    for (const level of ['practical', 'nominal', 'indeterminate']) {
        assert.equal(typeof LINK[level]?.label, 'string', `niveau non traduit : ${level}`);
        assert.equal(typeof LINK[level]?.hint, 'string', `niveau sans explication : ${level}`);
    }

    // `null` n'est PAS un niveau : une clef de zone ou de ressource n'a aucun déclenchement dont on
    // puisse confronter le sujet, et lui donner une entrée ici affirmerait une compatibilité que
    // rien n'a mesurée.
    assert.equal(LINK.null, undefined);
    assert.equal(Object.keys(LINK).length, 3);
});

test('les deux motifs d’absence de plan sont des phrases, pas des identifiants recopiés', () => {
    for (const reason of ['no_playbook', 'side_specific']) {
        assert.match(PLANLESS[reason], /\s/, `un motif d’absence de plan doit se lire : ${reason}`);
    }
});

test('les deux extrémités sont nommées une seule fois, en-tête et verbe', () => {
    // L'en-tête porte le mot de la donnée entre parenthèses — c'est ce qui laisse un lecteur du
    // payload retrouver la colonne qu'il regarde.
    assert.match(PROVIDES.head, /\(provider\)/);
    assert.match(LISTENS.head, /\(listen\)/);
    assert.equal(typeof PROVIDES.verb, 'string');
    assert.equal(typeof LISTENS.verb, 'string');
    assert.equal(typeof UNCOUNTED, 'string');
    assert.equal(typeof BOTH_ENDS, 'string');
    assert.equal(BOTH_ENDS_GLYPH, '⇄');
});

test('listenColumn ajoute les cartes des deux bouts aux consommateurs publiés', () => {
    const row = {
        consumers: [{ id: 'a' }, { id: 'b' }],
        selfPaired: [{ id: 'c' }],
    };

    assert.deepEqual(listenColumn(row).map((card) => card.id), ['a', 'b', 'c']);
});

test('listenColumn ne dédouble pas une carte que l’inventaire publie déjà des deux côtés', () => {
    // Cinq des 54 cartes du corpus sont dans ce cas : l'inventaire publie ses consommateurs
    // entiers. Sans la déduplication, la même vignette s'afficherait deux fois dans une cellule.
    const row = {
        consumers: [{ id: 'a' }, { id: 'b' }],
        selfPaired: [{ id: 'b' }, { id: 'c' }],
    };

    assert.deepEqual(listenColumn(row).map((card) => card.id), ['a', 'b', 'c']);
});

test('listenColumn survit à une ligne sans selfPaired', () => {
    // Le champ est optionnel dans le payload ; une chaîne sans carte aux deux bouts ne le porte pas.
    assert.deepEqual(listenColumn({ consumers: [{ id: 'a' }] }).map((card) => card.id), ['a']);
});

test('bothEndsIds lit selfPaired et ne recroise jamais les deux listes', () => {
    // `a` est fournisseur ET consommateur dans le payload sans être rangée dans `selfPaired` : une
    // implémentation qui intersecterait les deux listes la marquerait, et donnerait une réponse
    // DIFFÉRENTE de la mesure.
    const row = {
        providers: [{ id: 'a' }],
        consumers: [{ id: 'a' }],
        selfPaired: [{ id: 'z' }],
    };

    assert.deepEqual([...bothEndsIds(row)], ['z']);
});

test('bothEndsIds rend un ensemble vide plutôt que de lever sur une ligne sans selfPaired', () => {
    assert.equal(bothEndsIds({ providers: [], consumers: [] }).size, 0);
});
