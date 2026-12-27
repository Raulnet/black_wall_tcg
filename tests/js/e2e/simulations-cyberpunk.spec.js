/*
 * LES CAMPAGNES DE SIMULATIONS À L'ÉCRAN (cyberpunk E14/5.1) : deux petites campagnes créées, lancées, lues et
 * comparées ; un refus à côté de son champ ; les réglages écrits et appliqués.
 *
 * **Une campagne lancée demande un consommateur**, que `make js-e2e` démarre avant Playwright (`make
 * e2e-campaign-worker`) : le service `worker` ne lit que la base de développement, et le conteneur `node` ne peut pas le faire. Sans lui, la première attente échoue en disant
 * que la campagne est restée `running`. Le service `engine` les joue, à un fil : seize parties chacune.
 *
 * **Les réglages de la machine ne changent pas** : `native_config.json` est celui de la pile, donc le parcours réécrit
 * les valeurs qu'il y lit, et l'écart entre écrit et appliqué se voit sur une réponse interceptée.
 */

import { expect, test } from '@playwright/test';

const PLAYED = { timeout: 60_000 };

/** La page des campagnes, ouverte depuis la fiche du jeu comme on y va. */
async function openSimulations(page) {
    await page.goto('/games');
    const game = await page.locator('a[href^="/games/"]', { hasText: 'Cyberpunk TCG' }).first().getAttribute('href');
    await page.goto(String(game));
    await page.locator('main a', { hasText: 'Simulations' }).click();
    await expect(page.locator('h1')).toHaveText('Simulations');
}

/** Le formulaire rempli : un adversaire, une graine, les huit variantes. */
async function fill(page, { opponents = [], seed }) {
    await page.locator('main a', { hasText: 'New campaign' }).click();
    await expect(page.locator('#campaign-form')).toHaveAttribute('data-ready', 'true');
    await page.locator('#campaign-deck').selectOption('yyr_river');
    for (const opponent of opponents) {
        await page.locator(`[data-opponent][value="${opponent}"]`).check();
    }
    await page.locator('#campaign-seeds').fill('2');
    await page.locator('#campaign-seed').fill(String(seed));
}

const idOf = (page) => Number(new URL(page.url()).pathname.split('/').pop());

test('deux campagnes sont créées, lancées, lues, puis comparées', async ({ page }) => {
    const faults = [];
    page.on('pageerror', (error) => faults.push(String(error)));
    try {
        await openSimulations(page);

        // La première : créée et lancée d'un geste.
        await fill(page, { opponents: ['hanako_control_bbg'], seed: 11 });
        await expect(page.locator('[data-variant]:checked')).toHaveCount(8);
        await expect(page.locator('[data-total]')).toContainText('16 games');
        await expect(page.locator('[data-ceiling]')).toContainText('the ceiling the engine applies');
        await page.locator('button', { hasText: 'Create and launch' }).click();
        await page.waitForURL(/\/simulations\/\d+$/);
        const one = idOf(page);
        await expect(page.locator('[data-status]'), 'jouée : `make e2e-campaign-worker` tourne-t-il ?')
            .toHaveText('finished', PLAYED);

        // Sa synthèse : les seize parties, moitié à chaque position, chaque taux à côté de ses comptes.
        const results = page.locator('table', { hasText: 'Results by opponent signature and position' });
        await expect(results.locator('tbody tr')).toHaveCount(2);
        await expect(results).toContainText('8 / 16 (50.0%)');
        await expect(page.locator('table', { hasText: 'Results by variant' }).locator('tbody tr')).toHaveCount(8);
        await expect(page.locator('table', { hasText: 'The four measures' })).toContainText('Gigs stolen');
        await expect(page.locator('table', { hasText: 'Opening hands by shape' })).toContainText('Changing − keeping');
        const hands = page.locator('details', { hasText: /^Exact hands/ });
        await hands.locator('summary').click();
        await expect(hands.locator('tbody tr').first()).toBeVisible();
        await page.locator('#synthesis-position').selectOption('second');
        await expect(page.locator('[data-detail]')).toContainText('played second against bbg');

        // La seconde : créée seulement, puis lancée depuis la liste, qui se rafraîchit toute seule.
        await page.locator('.breadcrumb a', { hasText: 'Simulations' }).click();
        await fill(page, { opponents: ['hanako_control_bbg'], seed: 12 });
        await page.locator('[data-part][value="measures"]').uncheck();
        await page.locator('button', { hasText: 'Create only' }).click();
        await page.waitForURL(/\/simulations\/\d+$/);
        const other = idOf(page);
        await expect(page.locator('[data-status]')).toHaveText('created');
        await page.locator('.breadcrumb a', { hasText: 'Simulations' }).click();
        const row = page.locator('tr', { has: page.locator(`[data-campaign-id="${other}"]`) });
        await row.locator('[data-launch]').click();
        await expect(row.locator('[data-status]')).toHaveText('finished', PLAYED);
        // Une campagne finie s'ouvre seule depuis sa ligne, sans en cocher une seconde.
        await expect(row.locator('[data-results]')).toHaveAttribute('href', new RegExp(`/simulations/${other}$`));

        // Les deux, choisies dans la liste ; la partie que la seconde n'a pas comptée est nommée.
        await expect(page.locator('[data-compare]')).toBeDisabled();
        await page.locator(`[data-tick="${one}"]`).check();
        await page.locator(`[data-tick="${other}"]`).check();
        await page.locator('[data-compare]').click();
        await page.waitForURL(new RegExp(`comparison\\?one=${one}&other=${other}$`));
        const compared = page.locator('table', { hasText: 'Results of the two campaigns' });
        await expect(compared).toContainText(`#${one} — wins / games`);
        await expect(compared).toContainText(`#${other} — wins / games`);
        await expect(compared.locator('tbody tr')).toHaveCount(2);
        await expect(page.locator('[data-not-compared]')).toContainText('the four measures: only one');
        await expect(page.locator('[data-not-compared]')).toContainText('the exact hands');
        await page.locator('summary', { hasText: 'counts, by path' }).click();
        await page.locator('#count-search').fill('first.wins');
        await expect(page.locator('table', { hasText: 'Every count' })).toContainText('opponents[bbg].first.wins');
        expect(faults).toEqual([]);
    } finally {
        await page.goto('/sessions?game=0');
    }
});

test('un refus se lit à côté de son champ, et rien n\'est créé', async ({ page }) => {
    try {
        await openSimulations(page);
        await fill(page, { seed: 13 });
        const [answer] = await Promise.all([
            page.waitForResponse((response) => response.request().method() === 'POST'),
            page.locator('button', { hasText: 'Create only' }).click(),
        ]);
        expect(answer.status()).toBe(422);
        await expect(page.locator('[data-path="$.opponents"] [data-refusals] p')).not.toHaveCount(0);
        await expect(page.locator('[data-path="$.seeds"] [data-refusals] p')).toHaveCount(0);
        await expect(page.locator('[data-error]')).toBeVisible();

        // Au-dessus du plafond appliqué : refusé par le champ, sans requête.
        await page.locator('[data-opponent][value="yyr"]').check();
        await expect(page.locator('#campaign-threads')).toHaveAttribute('max', /\d+/);
        await page.locator('#campaign-threads').fill('4096');
        await page.locator('button', { hasText: 'Create only' }).click();
        await expect(page.locator('[data-path="$.threads"] [data-refusals] p')).toHaveCount(1);
        await expect(page.locator('[data-path="$.opponents"] [data-refusals] p')).toHaveCount(0);
        await expect(page).toHaveURL(/\/simulations\/new$/);
    } finally {
        await page.goto('/sessions?game=0');
    }
});

test('les réglages montrent l\'écrit à côté de l\'appliqué, et disent le redémarrage', async ({ page }) => {
    try {
        await openSimulations(page);
        await page.locator('main a', { hasText: 'Engine settings' }).click();
        const table = page.locator('table', { hasText: 'The settings, written and applied' });
        await expect(table).toContainText('maxThreads');
        await expect(page.locator('main')).toContainText('docker compose restart engine');

        // Les valeurs lues, réécrites telles quelles.
        await expect(page.locator('#max-threads')).toHaveValue(/\d+/);
        await page.locator('[data-submit]').click();
        await expect(page.locator('[data-written]')).toContainText('applies only after docker compose restart engine');

        // Un plafond écrit que le moteur n'applique pas encore.
        await page.route('**/simulation-settings', (route) => route.fulfill({ json: { success: true, data: {
            written: { maxThreads: 5, search: { playouts: null } },
            applied: { serviceThreads: 1, maxThreads: 12, search: { playouts: null } },
            appliedError: null,
            applyWith: 'docker compose restart engine',
        } } }));
        await page.reload();
        await expect(table.locator('[data-waits]')).toHaveCount(1);
        await expect(table.locator('[data-waits="maxThreads"]')).toHaveText('waits for a restart');
        await expect(page.locator('#max-threads')).toHaveValue('5');
    } finally {
        await page.goto('/sessions?game=0');
    }
});
