/*
 * Les plateaux pré-montés One Piece ne se partagent pas (one-piece E6/4.38.1). Un plateau se reprend par retour arrière :
 * c'est un état partagé, et `make js-e2e-onepiece` joue ses fichiers à quatre workers. Chaque état qu'un scénario
 * `tests/js/e2e/scenarios/onepiece-*.json` nomme doit donc être repris par UN seul test d'UN seul fichier e2e — deux
 * tests qui reprendraient la même partie en même temps se feraient reculer l'un l'autre.
 *
 * Le garde lit les fichiers, il ne joue rien : un nom d'état cité une fois dans un `test(` et nulle part ailleurs.
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync, readdirSync } from 'node:fs';

const E2E = new URL('../e2e/', import.meta.url);
const SCENARIOS = new URL('scenarios/', E2E);

/** Les noms d'état des scénarios One Piece, par leurs points de contrôle. */
function stagedNames() {
    return readdirSync(SCENARIOS).filter((file) => /^onepiece-.*\.json$/.test(file)).flatMap((file) => {
        const scenario = JSON.parse(readFileSync(new URL(file, SCENARIOS), 'utf8'));

        return scenario.script.filter((step) => step.checkpoint).map((step) => step.checkpoint.name);
    });
}

/** Chaque test de chaque fichier e2e, découpé à ses `test(` de premier niveau. */
function e2eTests() {
    return readdirSync(E2E).filter((file) => file.endsWith('.spec.js')).flatMap((file) => {
        const source = readFileSync(new URL(file, E2E), 'utf8');

        return source.split(/^test\(/m).slice(1).map((body) => ({ file, body }));
    });
}

test('chaque plateau pré-monté One Piece est repris par un seul test d’un seul fichier', () => {
    const names = stagedNames();
    assert.ok(names.length >= 1, 'au moins un plateau One Piece');
    const tests = e2eTests();
    for (const name of names) {
        const readers = tests.filter(({ body }) => body.includes(`'${name}'`));
        assert.equal(readers.length, 1, `« ${name} » : ${readers.map(({ file }) => file).join(', ') || 'aucun lecteur'}`);
    }
});
