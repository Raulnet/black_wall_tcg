/*
 * LES CHAÎNES SUR LA PAGE D'UNE CAMPAGNE ET CÔTE À CÔTE (cyberpunk E15/3.3, E17/2.8) : ce que les tables montrent est ce que l'API sert.
 *
 * Aucune partie n'est jouée ici : des campagnes créées par l'API, leurs réponses remplacées par la synthèse que le moteur rend dans
 * son propre test (`native/cyberpunk/tests/campaign-combos-vector.json`), l'exemple entier de `document/engine/combos.md`,
 * ou celle qu'il rendait au format `2.0` (`campaign-format-2-0.json`).
 */

import { readFileSync } from 'node:fs';

import { expect, test } from '@playwright/test';

const CAMPAIGNS = '/api/cyberpunk_tcg/simulation-campaigns';
const played = JSON.parse(
    readFileSync(new URL('../../../native/cyberpunk/tests/campaign-combos-vector.json', import.meta.url), 'utf8'),
);
const { combos } = played.synthesis.opponents[0].first;
const former = JSON.parse(
    readFileSync(new URL('../../../native/cyberpunk/tests/campaign-format-2-0.json', import.meta.url), 'utf8'),
).synthesis.opponents[0].first.combos;

/** La synthèse telle que la page la reçoit : ses combos réduites à leur limite et à leurs points. */
function shown() {
    const synthesis = structuredClone(played.synthesis);
    for (const position of ['first', 'second']) {
        const { limit, points } = synthesis.opponents[0][position].combos;
        synthesis.opponents[0][position].combos = { limit, points };
    }

    return synthesis;
}

async function create(page, answer = combos) {
    const created = await page.request.post(CAMPAIGNS, { data: { configuration: played.configuration, seed: 819 } });
    expect(created.status(), await created.text()).toBe(201);
    const campaign = { ...(await created.json()).data, status: 'finished', games: 2, settings: {} };
    await page.route(`**/api/cyberpunk/simulation-campaigns/${campaign.id}/combos?**`, (route) => route.fulfill({
        json: { success: true, data: { opponent: 'bbg', position: 'first', combos: answer } },
    }));

    return campaign;
}

async function simulations(page) {
    await page.goto('/games');

    return `${await page.locator('a[href^="/games/"]', { hasText: 'Cyberpunk TCG' }).first().getAttribute('href')}/simulations`;
}

async function show(page, answer = combos, format = played.synthesis.format) {
    const pages = await simulations(page);
    const campaign = await create(page, answer);
    await page.route(`**${CAMPAIGNS}/${campaign.id}`, (route) => route.fulfill({
        json: { success: true, data: { ...campaign, synthesis: { ...shown(), format } } },
    }));
    await page.goto(`${pages}/${campaign.id}`);
}

const seat = (page, name) => page.locator(`[data-combos-seat="${name}"]`);
const rows = (host) => host.locator('[data-paged]').first().locator(':scope > .rb-table-wrap > table > tbody > tr');
const cell = (row, rank) => row.locator(':scope > td').nth(rank);

test.afterEach(async ({ page }) => { await page.goto('/sessions?game=0'); });

test('chaque siège a sa table, la value totale la plus grande d\'abord, puis ce qu\'on choisit', async ({ page }) => {
    const faults = [];
    page.on('pageerror', (error) => faults.push(String(error)));
    await show(page);
    await expect(seat(page, 'deck').locator('h2')).toHaveText('The combos of the studied deck, played first against bbg');
    await expect(seat(page, 'opponent').locator('h2')).toContainText('The combos of the opponent');

    const deck = seat(page, 'deck');
    const largest = Math.max(...combos.deck.chains.suites.map(({ value }) => value.total));
    await expect(cell(rows(deck).first(), 0)).toHaveText(`+${largest}`);
    await page.locator('#combos-deck-chains-length').selectOption('2');
    await expect(rows(deck)).toHaveCount(combos.deck.chains.suites.filter(({ cards }) => cards.length === 2).length);
    const first = rows(deck).first();
    await expect(first.locator('th')).toContainText('River Ward: Detective on the Hunt → Zetatech Faceplate');
    await expect(first.locator('[data-links] li')).toHaveText(['Zetatech Faceplate (2) equipped to River Ward: Detective on the Hunt (1)']);
    await expect(cell(first, 0)).toHaveText('+38');
    await expect(cell(first, 1)).toHaveText('38 / 2 = 19.00');
    await expect(cell(first, 2)).toHaveText('2 / 2 (100.0%)');
    await expect(cell(first, 3)).toHaveText('1 / 2 (50.0%)');
    await expect(cell(first, 4)).toHaveText('6 / 2 = 3.00');

    await page.locator('#combos-deck-chains-order').selectOption('mean');
    await expect(cell(rows(deck).first(), 1)).toHaveText('23 / 1 = 23.00');

    // Ses mesures, ses façons et ses parties sont sous son nom, et ce que la limite a écarté sous la table.
    await rows(deck).first().locator('summary').click();
    await expect(rows(deck).first()).toContainText('First games, by rank: 1');
    await expect(rows(deck).first()).toContainText('Its ways');
    await deck.locator('summary', { hasText: 'Played, not written' }).first().click();
    await expect(deck.locator('table', { hasText: 'What was played and is not written' }).first().locator('tbody tr')).toHaveCount(3);
    expect(faults).toEqual([]);
    if (process.env.CP_CAPTURES) {
        await page.addStyleTag({ content: '.navbar, .sf-toolbar { display: none !important; }' });
        await page.locator('[data-combos]').screenshot({ path: '/app/var/e2e-combos/campaign.png' });
        await page.setViewportSize({ width: 390, height: 800 });
        await page.locator('[data-combos]').screenshot({ path: '/app/var/e2e-combos/phone.png' });
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);
    }
});

test('une synthèse au format 2.0 montre ses combos, liées sur le papier, et à part les suites que rien ne lie', async ({ page }) => {
    await show(page, former, '2.0');
    const deck = seat(page, 'deck');
    await page.locator('#combos-deck-graph-length').selectOption('2');
    await expect(rows(deck).first().locator('th')).toContainText('6th Street Recruits → Zetatech Faceplate');
    await expect(cell(rows(deck).first(), 0)).toHaveText('+43');
    await expect(deck.locator('[data-links]')).toHaveCount(0);
    await deck.locator('summary', { hasText: 'Suites without any link' }).click();
    await expect(deck).toContainText('Candidates, not combos');
    await expect(page.locator('[data-combos]')).toContainText('20 largest total values, all lengths together');
    await expect(page.locator('[data-combos]')).toContainText('linked on paper');
});

test('une synthèse au format 1.3 dit la limite qu\'elle a eue', async ({ page }) => {
    await show(page, former, '1.3');
    await expect(page.locator('[data-combos]')).toContainText('20 largest total values of each length');
});

test('des combos et des chaînes ne se comparent pas, et la page le dit', async ({ page }) => {
    const pages = await simulations(page);
    const [one, other] = [await create(page), await create(page, former)];
    const counts = { games: [2, 2] };
    for (const [key, count] of Object.entries({ games: 2, wins: 1, draws: 0 })) {
        counts[`opponents[bbg].first.${key}`] = [count, count];
    }
    await page.route(`**${CAMPAIGNS}/comparison?**`, (route) => route.fulfill({
        json: { success: true, data: { one, other, comparison: { counts, notCompared: ['combos'] } } },
    }));
    await page.goto(`${pages}/comparison?one=${one.id}&other=${other.id}`);
    await expect(page.locator('body')).toContainText('one counted linked cards and the other chains');
    await expect(page.locator('[data-combos]')).toHaveCount(0);
});

test('une campagne qui ne les compte pas n\'en demande pas', async ({ page }) => {
    const pages = await simulations(page);
    const campaign = await create(page);
    const without = shown();
    for (const position of ['first', 'second']) {
        delete without.opponents[0][position].combos;
    }
    const asked = [];
    page.on('request', (request) => { if (request.url().includes('/combos?')) { asked.push(request.url()); } });
    await page.route(`**${CAMPAIGNS}/${campaign.id}`, (route) => route.fulfill({
        json: { success: true, data: { ...campaign, synthesis: without } },
    }));
    await page.goto(`${pages}/${campaign.id}`);
    await expect(page.locator('[data-detail] h2').first()).toBeVisible();
    await expect(page.locator('[data-combos]')).toHaveCount(0);
    expect(asked).toEqual([]);
});

test('deux campagnes montrent les suites que les deux écrivent, et disent combien une seule écrit', async ({ page }) => {
    const pages = await simulations(page);
    const shorter = structuredClone(combos);
    shorter.deck.chains.suites = shorter.deck.chains.suites.slice(0, 5);
    const [one, other] = [await create(page), await create(page, shorter)];
    const counts = { games: [2, 2] };
    for (const [key, count] of Object.entries({ games: 2, wins: 1, draws: 0 })) {
        counts[`opponents[bbg].first.${key}`] = [count, count];
    }
    await page.route(`**${CAMPAIGNS}/comparison?**`, (route) => route.fulfill({
        json: { success: true, data: { one, other, comparison: { counts, notCompared: [] } } },
    }));
    await page.goto(`${pages}/comparison?one=${one.id}&other=${other.id}`);
    const section = page.locator('[data-combos]');
    await expect(section).toContainText('5 are written by both campaigns');
    await expect(section).toContainText(`${combos.deck.chains.suites.length - 5} are written by #${one.id} only`);
    await expect(section).toContainText('not zero there');
    await expect(section.locator('tbody tr')).toHaveCount(5);
    await page.locator('#compared-combos-seat').selectOption('opponent');
    await expect(section).toContainText(`${combos.opponent.chains.suites.length} are written by both campaigns`);
});
