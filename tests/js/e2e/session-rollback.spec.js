/*
 * LE RETOUR ARRIÈRE — et la seule chose qu'il faut prouver de lui : il n'efface RIEN.
 *
 * « Revenir au début du tour 4 » n'est pas une suppression des états 5 à 27 : c'est un 28e état
 * dont le contenu est la copie du quatrième (`.agent/database.md`, décision task-08 « ne rien
 * élaguer »). Le bandeau le dit d'un seul coup d'œil — `snapshot N of M` —, et ce fichier lit
 * exactement ça : le tour REVIENT en arrière pendant que le nombre d'états MONTE.
 *
 * C'est aussi la moitié que le test PHP ne peut pas tenir : `SessionPlayPageTest` garde le HTML
 * servi (la colonne d'outils, la modale vide, le bouton éteint), parce qu'un client HTTP ne peint
 * pas une modale Bootstrap et n'appelle pas `GET /api/sessions/{id}/rollback`. Les deux se
 * complètent — le gabarit d'un côté, le geste de l'autre.
 */

import { expect, test } from '@playwright/test';

import { endTurnButton, openAndKeep, reachMainPhase, startGame } from './_game.js';

test.describe.configure({ mode: 'serial' });

test.describe('Le retour arrière', () => {
    /** @type {import('@playwright/test').Page} */
    let page;

    test.beforeAll(async ({ browser }) => {
        page = await browser.newPage();

        const sessionId = await startGame(page, { label: 'rollback', seed: 909 });
        await openAndKeep(page, sessionId);
        await reachMainPhase(page);
    });

    test.afterAll(async () => {
        await page?.close();
    });

    /**
     * Le bouton part éteint et s'allume tout seul : il n'a de cible qu'une fois un tour joué.
     *
     * Éteint et non absent — une commande qui disparaîtrait dirait « elle n'existe pas » là où elle
     * dit « pas encore ». Le rallumage est ce que `refresh()` fait après chaque projection, et
     * l'oublier laisserait le bouton mort pour toute la partie sur une page ouverte au tour 1.
     */
    test('l’outil s’allume dès qu’un tour a été joué', async () => {
        const open = page.locator('[data-tools] [data-rollback-open]');
        await expect(open).toBeVisible();

        // Le premier tour est déjà entamé, donc le montage est un point de reprise : le bouton est
        // allumé. C'est le rallumage lui-même qu'on éprouve, pas l'état initial du gabarit.
        await expect(open).toBeEnabled({ timeout: 30_000 });
    });

    test('la modale liste des points de reprise et ne confirme rien tant qu’on n’a pas choisi', async () => {
        await page.locator('[data-tools] [data-rollback-open]').click();

        const modal = page.locator('#rollback-modal');
        await expect(modal).toBeVisible();

        const confirm = modal.locator('[data-rollback-confirm]');
        await expect(confirm).toBeDisabled();

        const items = modal.locator('.rb-rollback__item');
        await expect(items.first()).toBeVisible({ timeout: 30_000 });

        // Le tout premier point de reprise est le montage, et il porte sa note : c'est ce qu'un
        // joueur cherche quand il vise le tout début, et « tour 1 » y serait exact et illisible.
        await expect(items.first()).toContainText('avant le mulligan');

        await items.first().locator('input[type="radio"]').check();
        await expect(confirm).toBeEnabled();

        // La phrase de confirmation nomme les DEUX rangs : « on revient au 14 » ne dit pas ce
        // qu'on laisse derrière. Et elle promet ce que la décision task-08 tient.
        const summary = modal.locator('[data-rollback-summary]');
        await expect(summary).toContainText('La partie reprendra');
        await expect(summary).toContainText('Les états intermédiaires restent lisibles');
    });

    test('reprendre AJOUTE un état — le tour recule, le nombre d’états monte', async () => {
        const sequence = page.locator('[data-sequence]');
        const before = await readSequence(sequence);
        expect(before.latest, 'il faut au moins un état écrit pour revenir en arrière').toBeGreaterThan(0);

        await page.locator('#rollback-modal [data-rollback-confirm]').click();
        await expect(page.locator('#rollback-modal')).toBeHidden();

        // Le nombre TOTAL d'états a monté : le retour est un état de plus, jamais une suppression.
        await expect
            .poll(async () => (await readSequence(sequence)).latest, { timeout: 60_000 })
            .toBeGreaterThan(before.latest);

        // Et la partie est bien revenue au montage : le statut retombe sur `setup` (la transition
        // `rewind_to_setup`), donc la modale du Mulligan se rouvre — ce qui est la preuve que le
        // statut suit l'état repris plutôt que de rester sur `in_progress` par-dessus un plateau
        // qui attend la 117.
        await expect(page.locator('[data-mulligan] .rb-setup')).toBeVisible({ timeout: 60_000 });
        await expect(page.locator('[data-status]')).toHaveText('setup');
    });

    test('le bouton End Turn revient après avoir rejoué le mulligan — la partie n’est pas morte', async () => {
        // Ce que la double transition de retour protège : sans elle, une partie ramenée avant son
        // Mulligan resterait `in_progress` et `canBeginPlay()` répondrait non pour toujours.
        await page.locator('[data-mulligan] .rb-setup .rb-setup__foot button').click();
        await reachMainPhase(page);

        await expect(endTurnButton(page)).toBeVisible();
    });
});

/**
 * `snapshot N of M`, lu dans le bandeau.
 *
 * Deux nombres et pas un : le rang AFFICHÉ et le rang le plus récent. C'est la seule paire de
 * l'écran qui distingue « je regarde le passé » de « la partie en est là », et c'est exactement ce
 * qu'un retour arrière déplace en sens contraires.
 *
 * @param {import('@playwright/test').Locator} locator
 * @returns {Promise<{shown: number, latest: number}>}
 */
async function readSequence(locator) {
    const [shown, latest] = (await locator.textContent() ?? '')
        .replace(/[^\d]+/g, ' ')
        .trim()
        .split(/\s+/)
        .map(Number);

    return { shown, latest };
}
