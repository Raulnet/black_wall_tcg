/*
 * `card-foil.js` — `foilPosition()`, le seul calcul du module.
 *
 * **Le module n'est pas importable tel quel**, et c'est la seule fois de ce dossier : sa dernière
 * ligne est un `document.querySelectorAll('[data-rb-foil]')` de niveau supérieur, qui s'exécute à
 * l'import. Le refactorer pour l'éviter serait une modification de comportement dans `public/js/`,
 * ce que la task-17 s'interdit ; on pose donc un `document` d'une méthode AVANT l'import, et on
 * importe dynamiquement.
 *
 * Le faux ne cache rien : si le module se mettait à lire autre chose du document au chargement, ce
 * fichier lèverait — ce qui est le comportement voulu, puisque ce serait un module qui a cessé de
 * n'être que du calcul plus un branchement.
 */

import test from 'node:test';
import assert from 'node:assert/strict';

// Le branchement de fin de fichier, et rien de plus. Aucune carte à brancher, donc aucun écouteur.
globalThis.document = { querySelectorAll: () => [] };

const { foilPosition } = await import('../../../public/js/card-foil.js');

/** La carte de la fiche, 100 × 200, coin haut-gauche à (10, 20). */
const rect = { left: 10, top: 20, width: 100, height: 200 };

test('le centre de la carte ne penche pas', () => {
    const { x, y, tiltX, tiltY } = foilPosition(60, 120, rect);

    assert.equal(x, 0.5);
    assert.equal(y, 0.5);
    assert.equal(tiltX, -0);
    assert.equal(tiltY, 0);
});

test('la position du reflet se lit du coin HAUT-GAUCHE, en 0..1', () => {
    assert.deepEqual(
        pick(foilPosition(10, 20, rect), ['x', 'y']),
        { x: 0, y: 0 },
    );
    assert.deepEqual(
        pick(foilPosition(110, 220, rect), ['x', 'y']),
        { x: 1, y: 1 },
    );
});

test('l’inclinaison se lit depuis le CENTRE, en -1..1', () => {
    // Coin haut-gauche : la carte s'incline vers le haut (tiltX positif) et vers la gauche.
    assert.deepEqual(
        pick(foilPosition(10, 20, rect), ['tiltX', 'tiltY']),
        { tiltX: 1, tiltY: -1 },
    );
    assert.deepEqual(
        pick(foilPosition(110, 220, rect), ['tiltX', 'tiltY']),
        { tiltX: -1, tiltY: 1 },
    );
});

test('tiltX dépend de la VERTICALE, et son signe est inversé', () => {
    // Une rotation autour de l'axe X est commandée par le déplacement vertical du curseur, et
    // l'inversion fait que le bord approché s'incline vers l'observateur. Sans elle, la carte fuit
    // le curseur — ce qui se lit immédiatement comme faux.
    const high = foilPosition(60, 20, rect);
    const low = foilPosition(60, 220, rect);

    assert.equal(high.tiltX, 1, 'curseur en haut : le bord haut vient vers l’observateur');
    assert.equal(low.tiltX, -1);
    // Et il ne bouge pas quand seul l'horizontal change.
    assert.equal(foilPosition(10, 120, rect).tiltX, -0);
});

test('un curseur hors de la carte est ramené sur son bord, jamais au-delà', () => {
    // `pointerenter` mesure une fois puis le mouvement est suivi : un événement en retard peut
    // arriver hors du cadre, et une valeur non bornée sortirait l'inclinaison de son intervalle.
    const { x, y, tiltX, tiltY } = foilPosition(-500, 5000, rect);

    assert.equal(x, 0);
    assert.equal(y, 1);
    assert.equal(tiltX, -1);
    assert.equal(tiltY, -1);
});

test('une carte pas encore mise en page rend le centre, jamais une division par zéro', () => {
    const { x, y } = foilPosition(0, 0, { left: 0, top: 0, width: 0, height: 0 });

    assert.equal(Number.isNaN(x), false);
    assert.equal(Number.isNaN(y), false);
});

/** @param {object} source @param {Array<string>} keys */
function pick(source, keys) {
    return Object.fromEntries(keys.map((key) => [key, source[key]]));
}
