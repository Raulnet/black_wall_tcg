/*
 * LES COMPTES DE LA RECHERCHE SUR LA PAGE D'UNE CAMPAGNE (cyberpunk E15/3.2) : ce que les tables montrent est ce que l'API sert.
 *
 * Aucune partie n'est jouée ici : une campagne créée par l'API, sa réponse remplacée par la synthèse que le moteur rend dans son propre
 * test (`native/cyberpunk/tests/campaign-search-vector.json`), où les deux sièges cherchent. Une partie de `mcts` au budget d'une
 * campagne prend des secondes.
 */

import { readFileSync } from 'node:fs';

import { expect, test } from '@playwright/test';

const CAMPAIGNS = '/api/cyberpunk_tcg/simulation-campaigns';
const played = JSON.parse(
    readFileSync(new URL('../../../native/cyberpunk/tests/campaign-search-vector.json', import.meta.url), 'utf8'),
);

/** La page d'une campagne qui répond `synthesis`. */
async function show(page, synthesis) {
    await page.goto('/games');
    const game = await page.locator('a[href^="/games/"]', { hasText: 'Cyberpunk TCG' }).first().getAttribute('href');
    const created = await page.request.post(CAMPAIGNS, { data: { configuration: played.configuration, seed: 11 } });
    expect(created.status(), await created.text()).toBe(201);
    const campaign = (await created.json()).data;
    await page.route(`**${CAMPAIGNS}/${campaign.id}`, (route) => route.fulfill({ json: { success: true, data: {
        ...campaign, status: 'finished', games: synthesis.games, settings: { search: { campaignPlayouts: 6 } }, synthesis,
    } } }));
    await page.goto(`${game}/simulations/${campaign.id}`);
    await expect(page.locator('[data-detail]')).toBeVisible();
}

const seat = (page, name) => page.locator(`[data-search="${name}"]`);

test.afterEach(async ({ page }) => { await page.goto('/sessions?game=0'); });

test('chaque siège qui cherche a ses tables sous les choix, et leurs nombres sont ceux servis', async ({ page }) => {
    const faults = [];
    page.on('pageerror', (error) => faults.push(String(error)));
    await show(page, played.synthesis);
    const { deck, opponent } = played.synthesis.opponents[0].first.search;
    await expect(page.locator('[data-search]')).toHaveCount(2);
    await expect(seat(page, 'deck').locator('h2')).toHaveText('The searches of the studied deck, played first against rry');
    await expect(seat(page, 'opponent').locator('h2')).toContainText('The searches of the opponent');
    await expect(seat(page, 'deck')).toContainText('not a win rate');

    // Une ligne par demande, ses décisions telles que servies.
    for (const [name, counts] of [['deck', deck], ['opponent', opponent]]) {
        const rows = seat(page, name).locator('table').first().locator('tbody tr');
        await expect(rows).toHaveCount(counts.requests.length);
        await expect(rows.first().locator('td').first()).toHaveText(String(counts.requests[0].decisions));
    }

    // L'effet optionnel : les deux réponses, chacune avec ses deux estimations ; celle jamais donnée est un trou.
    const [effect] = deck.optionalEffects;
    await seat(page, 'deck').locator('summary', { hasText: 'Optional effects' }).click();
    const cells = seat(page, 'deck').locator('details', { hasText: 'Optional effects' }).locator('tbody tr').first().locator('td');
    const mean = ({ estimates, decisions }) => `${(estimates / decisions / 100).toFixed(1)}%`;
    await expect(cells.nth(0)).toHaveText(`${effect.applied.chosen.decisions} / ${effect.applied.chosen.decisions} (100.0%)`);
    await expect(cells.nth(1)).toContainText(mean(effect.applied.chosen));
    await expect(cells.nth(1)).toContainText(`${effect.applied.chosen.playouts} playouts`);
    await expect(cells.nth(2)).toContainText(mean(effect.applied.rejected));
    expect(effect.declined.chosen.decisions).toBe(0);
    await expect(cells.nth(3)).toHaveText('—');

    // Les choix, un bloc par tour cherché.
    const turns = new Set(deck.choices.map(({ turn }) => turn));
    const blocks = seat(page, 'deck').locator('summary', { hasText: 'Searched choices of turn' });
    await expect(blocks).toHaveCount(turns.size);
    await blocks.first().click();
    await expect(seat(page, 'deck').locator('details[open]', { hasText: 'Searched choices' }).locator('tbody tr').first())
        .toContainText(mean(deck.choices[0].chosen));
    expect(faults).toEqual([]);
    if (process.env.CP_CAPTURES) {
        await page.addStyleTag({ content: '.navbar, .sf-toolbar { display: none !important; }' });
        await seat(page, 'deck').screenshot({ path: '/app/var/e2e-search/deck.png' });
    }
});

test('un siège qui ne cherche pas n\'a aucune table, et une campagne sans recherche non plus', async ({ page }) => {
    const alone = structuredClone(played.synthesis);
    alone.opponents[0].first.search.opponent = null;
    await show(page, alone);
    await expect(seat(page, 'deck')).toBeVisible();
    await expect(seat(page, 'opponent')).toHaveCount(0);

    const none = structuredClone(played.synthesis);
    delete none.opponents[0].first.search;
    delete none.opponents[0].second.search;
    await show(page, none);
    await expect(page.locator('[data-search]')).toHaveCount(0);
});
