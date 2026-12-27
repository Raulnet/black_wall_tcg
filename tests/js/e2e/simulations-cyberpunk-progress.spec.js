/*
 * LA PROGRESSION D'UNE CAMPAGNE À L'ÉCRAN (cyberpunk E14/5.3) : une campagne de quatre mille parties, une dizaine de secondes à
 * un fil, dit ses parties finies pendant qu'elle se joue, puis sa synthèse ; une progression qui ne parle plus se lit comme telle.
 *
 * Le consommateur est celui que `make js-e2e` démarre ; `SIMULATION_PROGRESS_SECONDS` (`.env`, cinq) est son rythme.
 */

import { expect, test } from '@playwright/test';

test('une campagne en cours dit ses parties finies, sans redessiner la page', async ({ page }) => {
    test.setTimeout(120_000);
    try {
        await page.goto('/games');
        const game = await page.locator('a[href^="/games/"]', { hasText: 'Cyberpunk TCG' }).first().getAttribute('href');
        await page.goto(`${game}/simulations/new`);
        await expect(page.locator('#campaign-form')).toHaveAttribute('data-ready', 'true');
        await page.locator('#campaign-deck').selectOption('yyr_river');
        await page.locator('[data-opponent][value="hanako_control_bbg"]').check();
        await page.locator('#campaign-seeds').fill('500');
        await page.locator('#campaign-seed').fill('11');
        await page.locator('button', { hasText: 'Create and launch' }).click();
        await page.waitForURL(/\/simulations\/\d+$/);
        const id = Number(new URL(page.url()).pathname.split('/').pop());

        const games = page.locator('[data-games]');
        await expect(games).toHaveText(/^[\d,]+ \/ 4,000$/, { timeout: 20_000 });
        await expect(page.locator('main')).toContainText('The engine is playing it.');
        // La même cellule, gardée : seul son texte bouge.
        const cell = await games.elementHandle();
        await expect(games).toHaveText(/^[1-9][\d,]* \/ 4,000$/, { timeout: 20_000 });
        expect(await cell.evaluate((node) => node.isConnected)).toBe(true);

        await expect(page.locator('[data-status]')).toHaveText('finished', { timeout: 60_000 });
        await expect(games).toHaveText('4,000');
        await expect(page.locator('table', { hasText: 'Results by opponent signature and position' })).toBeVisible();

        // Le processus qui la jouait s'est arrêté : la dernière nouvelle garde son heure, à la liste comme sur sa page.
        const silent = (campaign) => ({
            ...campaign, status: 'running', games: 4000, synthesis: null,
            progress: { games: 1200, at: '2026-12-27T14:03:59+00:00', silent: true },
        });
        await page.route(/simulation-campaigns(\/\d+)?$/, async (route) => {
            const { data } = await (await route.fetch()).json();
            const read = Array.isArray(data)
                ? data.map((campaign) => (campaign.id === id ? silent(campaign) : campaign)) : silent(data);
            await route.fulfill({ json: { success: true, data: read } });
        });
        await page.reload();
        await expect(games).toHaveText('1,200 / 4,000, no news since 2026-12-27 14:03');
        await expect(page.locator('main')).toContainText('docker compose ps worker');
        await page.locator('.breadcrumb a', { hasText: 'Simulations' }).click();
        await expect(page.locator(`[data-games="${id}"]`)).toHaveText(/^1,200 \/ 4,000, no news since/);
    } finally {
        await page.unrouteAll({ behavior: 'ignoreErrors' });
        await page.goto('/sessions?game=0');
    }
});
