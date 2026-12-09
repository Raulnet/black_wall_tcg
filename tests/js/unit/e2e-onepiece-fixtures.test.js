/*
 * Les scénarios One Piece partent de parties de fixture (task 242, ADR 0492, 0494, 0505) — garde de lecture, rien
 * n'est joué. Il remplace celui de la E6/4.38.1 (« un plateau pré-monté, un seul test ») : une partie de fixture est
 * recopiée une fois par worker (`_fixture.js`, `test.info().parallelIndex`), donc deux workers ne la partagent jamais,
 * et plusieurs scénarios d'un même worker y reviennent chacun à son point.
 *
 *   - aucun plateau pré-monté One Piece ne reste : le staging rejoué de One Piece est sorti de `make db-e2e` ;
 *   - chaque partie de fixture a des points nommés et un enregistrement, et un fichier e2e au moins la nomme ;
 *   - aucun fichier One Piece ne lit plus le manifeste des plateaux pré-montés (`stagedEntry`) ;
 *   - seuls la création par le formulaire et la partie entière (`-board`) montent une partie (task 242, tranche 2).
 */

import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync, readdirSync } from 'node:fs';

const E2E = new URL('../e2e/', import.meta.url);
const FIXTURES = new URL('fixtures/', E2E);
const SCENARIOS = new URL('scenarios/', E2E);

const specs = () => readdirSync(E2E).filter((file) => /^session-(onepiece-|new-onepiece).*\.spec\.js$/.test(file))
    .map((file) => ({ file, source: readFileSync(new URL(file, E2E), 'utf8') }));

test('aucun plateau pré-monté One Piece ne reste', () => {
    assert.deepEqual(readdirSync(SCENARIOS).filter((file) => /^onepiece-/.test(file)), []);
    for (const { file, source } of specs()) {
        assert.ok(!source.includes('stagedEntry'), `${file} lit encore un plateau pré-monté`);
    }
});

test('chaque partie de fixture est enregistrée, a des points, et un scénario la nomme', () => {
    // Les fixtures d'un autre jeu ont leur propre garde (Cyberpunk : PHP, cyberpunk E8/4.5 ; ses scénarios naissent en E9).
    const fixtures = readdirSync(FIXTURES).filter((file) => file.startsWith('onepiece-') && file.endsWith('.json'));
    assert.ok(fixtures.length >= 1);
    const sources = specs().map(({ source }) => source).join('\n');
    for (const file of fixtures) {
        const fixture = JSON.parse(readFileSync(new URL(file, FIXTURES), 'utf8'));
        const slug = file.replace(/\.json$/, '');
        assert.ok(fixture.points.length >= 1, `${slug} : aucun point`);
        assert.equal(fixture.record?.points?.length, fixture.points.length,
            `${slug} : enregistrement absent ou périmé`);
        assert.ok(sources.includes(`'${slug}'`), `${slug} : aucun scénario ne la nomme`);
    }
});

test('une seule partie est jouée en entier : aucun autre scénario ne monte la sienne (ADR 0499)', () => {
    const mounting = specs().filter(({ source }) => /['`]\/api\/sessions['`]/.test(source)).map(({ file }) => file);
    // `session-new-onepiece` crée sa session par le formulaire (elle s'arrête à l'ouverture) ; `-board` est la partie
    // entière, CPU contre CPU ; `-rewind` compte les points de reprise de sa session, que chaque retour au point d'une
    // copie déjà rejouée allonge, et `-journal` « pages » relit tout le journal de sa session : laissés tels quels
    // (task 242, tranche 2, `#laisses-tels-quels`).
    assert.deepEqual(mounting.sort(), ['session-new-onepiece.spec.js', 'session-onepiece-board.spec.js',
        'session-onepiece-journal.spec.js', 'session-onepiece-rewind.spec.js']);
});

test('la copie d’une partie de fixture est celle du worker', () => {
    const helper = readFileSync(new URL('_fixture.js', E2E), 'utf8');
    assert.match(helper, /test\.info\(\)\.parallelIndex/);
});
