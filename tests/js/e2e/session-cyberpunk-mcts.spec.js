/*
 * UN HUMAIN CONTRE LE MCTS (cyberpunk E15/4.2) : la partie naît sur l'écran de création, qui dit le budget du plateau, et
 * se joue quelques coups contre un siège qui cherche.
 *
 * LE BUDGET EST MINUSCULE parce que les serveurs Playwright le reçoivent d'une variable (`CYBERPUNK_E2E_PLAYOUTS`, douze
 * tirages, `E2E_SEARCH_PLAYOUTS` du Makefile) : ni `native_config.json`, ni le service, ni leurs défauts ne bougent. Le
 * parcours lit ce budget sur l'écran et le retrouve au journal ; il ne l'écrit nulle part.
 *
 * On éprouve : le budget en toutes lettres, `baseline` restant présélectionné ; l'attente dite et la page libre tant que
 * `/advance` ne répond pas (la réponse est retenue par le parcours) ; au journal du joueur, une recherche dont il n'y a rien
 * à lire, sans un seul compte ; au journal d'un compte qui n'est aucun siège, une rangée par action offerte, dont les
 * tirages font le budget ; et une recherche que le serveur coupe, dite avec « Reprendre », la partie reprenant après.
 */

import { expect, test } from '@playwright/test';

import { READ, answer, choose, served, settled } from './_cyberpunk-play.js';
import { TAG } from './_game.js';

const HIDE = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
const FOLDER = '../../docs/tasks/cyberpunk/E15-siege-mcts/4.2-captures';
/** Le coût d'un `/advance` retenu : assez pour voir l'attente et toucher la page. */
const HELD = 2500;
/** La réponse du serveur quand le service n'a pas répondu à temps. */
const CUT = { status: 503, contentType: 'application/json', body: JSON.stringify({ success: false,
    error: { code: 'ENGINE_UNAVAILABLE', message: 'pas de réponse en 10 s' } }) };

async function capture(page, name) {
    if (process.env.CP_CAPTURES === '1') {
        await page.screenshot({ path: `${FOLDER}/${name}.png` });
    }
}

/** La création à l'écran contre `mcts` ; rend la session et le budget que l'écran a dit. */
async function create(page) {
    await page.goto('/games');
    const game = await page.locator('a[href^="/games/"]', { hasText: 'Cyberpunk TCG' }).first().getAttribute('href');
    await page.goto(`${game}/sessions/new`);
    await page.addStyleTag({ content: HIDE });
    await expect(page.locator('#behaviour-1')).toHaveValue('baseline');
    const said = page.locator('[data-seat="1"] [data-behaviour-description]');
    await expect(said).not.toContainText('native_config.json');
    await page.locator('#behaviour-1').selectOption('mcts');
    await expect(said).toContainText(/\d[\d\s]* (tirages par décision|playouts per decision)/);
    const budget = Number(/(\d[\d\s]*) (?:tirages|playouts) p/.exec(await said.innerText())[1].replace(/\s/g, ''));
    expect(budget, 'le budget des serveurs Playwright : `make e2e-server-stop` si un serveur d\'avant tourne encore')
        .toBeLessThan(100);
    await page.locator('#deck-0').selectOption({ label: 'gig control GGY' });
    await page.locator('#deck-1').selectOption({ label: 'Hanako Control BBG' });
    await page.locator('#name-0').fill(`${TAG}cyberpunk mcts`);
    await page.locator('#seed').fill('7');
    await said.scrollIntoViewIfNeeded();
    await capture(page, '01-creation');
    await page.locator('[data-submit]').click();
    await page.waitForURL(/\/sessions\/\d+$/);

    return { id: Number(new URL(page.url()).pathname.split('/').pop()), budget };
}

/** Le joueur répond jusqu'à rendre la main au CPU `turns` fois. */
async function play(page, id, board, turns) {
    let now = await settled(page, id, board, -1);
    for (let passed = 0; passed < turns;) {
        const offer = choose(now.projection);
        await answer(page, board, now.projection.awaiting.kind, offer);
        passed += offer.id === 'pass_turn' ? 1 : 0;
        now = await settled(page, id, board, now.sequence);
        expect(now.projection.state.result).toBeNull();
    }

    return now;
}

test('contre mcts : le budget dit, l\'attente dite sans figer la page, les comptes au journal, une coupure qui se reprend', async ({ page, browser }) => {
    test.setTimeout(300_000);
    try {
        const { id, budget } = await create(page);
        const board = page.locator('[data-cyberpunk-board]');
        await expect(board).toHaveAttribute('data-searching', '[1]');
        await page.addStyleTag({ content: HIDE });
        await play(page, id, board, 1);
        await expect(page.locator('[data-searching-now]')).toHaveCount(0);

        // Le tour suivant du CPU, ses pas retenus : l'écran dit qu'il cherche, les outils répondent.
        // Une seule interception, dont le mode change : retirer la route laisserait en l'air la requête qu'elle retient.
        let mode = 'held';
        await page.route(`**/api/sessions/${id}/advance`, async (route) => {
            if (mode === 'held') {
                await new Promise((resolve) => { setTimeout(resolve, HELD); });
            }
            await (mode === 'cut' ? route.fulfill(CUT) : route.continue());
        });
        let now = await served(page, id);
        while (now.projection.awaiting.kind !== 'main_phase') {
            await answer(page, board, now.projection.awaiting.kind, choose(now.projection));
            now = await settled(page, id, board, now.sequence);
        }
        await board.locator('[data-ask] [data-action="pass_turn"]').click();
        await expect(page.locator('[data-searching-now]')).toBeVisible({ timeout: 90_000 });
        const labels = await board.getAttribute('data-labels');
        await page.keyboard.press('l');
        await expect(board).not.toHaveAttribute('data-labels', labels, { timeout: 1000 });
        await expect(page.locator('[data-searching-now]'), 'la page a répondu pendant la recherche').toBeVisible();
        await page.keyboard.press('l');
        await capture(page, '02-il-cherche');

        // La recherche que le serveur coupe : la panne dite, le dernier état gardé, « Reprendre » relit et repart.
        mode = 'cut';
        const line = page.locator('[data-refused]');
        await expect(line).toContainText('pas de réponse en 10 s', READ);
        await expect(page.locator('[data-searching-now]')).toHaveCount(0);
        mode = 'free';
        await line.locator('[data-resume]').click();
        now = await settled(page, id, board, now.sequence);
        await expect(line).toBeHidden();

        // Le journal du joueur : la recherche est nommée, rien n'en est lisible, et aucun compte n'est écrit.
        const log = board.locator('[data-k="log"]');
        const mine = log.locator('.cp-log__search').last();
        await expect(mine).toBeVisible(READ);
        await mine.locator('summary').click();
        await expect(mine.locator('[data-search-hidden]')).toBeVisible();
        await expect(mine).toContainText(`${budget} tirages`);
        await expect(log.locator('.cp-log__search td')).toHaveCount(0);
        await capture(page, '03-journal-du-joueur');

        await expectCounts(browser, id, budget);
    } finally {
        await page.goto('/sessions?game=0');
    }
});

/** Le même journal, lu par un compte qui n'est aucun siège : chaque compte servi, recopié. */
async function expectCounts(browser, id, budget) {
    const context = await browser.newContext({ storageState: { cookies: [], origins: [] } });
    const page = await context.newPage();
    await page.goto('/login');
    await page.fill('#username', 'admin@blackwall.local');
    await page.fill('#password', 'admin');
    await page.click('form.rb-form button[type="submit"]');
    await expect(page).not.toHaveURL(/\/login/);
    await page.goto(`/sessions/${id}`);
    await page.addStyleTag({ content: HIDE });
    const journal = (await (await page.request.get(`/api/sessions/${id}/journal`)).json()).data;
    const searched = journal.filter((one) => one.search);
    expect(searched.length).toBeGreaterThan(2);
    const found = page.locator('[data-k="log"] .cp-log__search');
    await expect(found).toHaveCount(searched.length, READ);
    for (const [index, { search }] of searched.entries()) {
        const rows = found.nth(index).locator('tbody tr');
        await expect(rows).toHaveCount(search.offers.length);
        const cells = await rows.evaluateAll((all) => all.map((tr) => [...tr.cells].map((cell) => cell.textContent)));
        expect(cells.map((row) => row.slice(1).map(Number))).toEqual(search.offers
            .map((one) => [one.playouts, one.wins, one.draws, one.losses]));
        expect(cells.reduce((sum, row) => sum + Number(row[1]), 0)).toBe(budget);
        expect(search.offers.filter((one) => one.played)).toHaveLength(1);
        for (const one of search.offers) {
            expect(one.text, 'une phrase, jamais un identifiant').not.toMatch(/\bs[01]-|^\w+:/);
        }
    }
    const largest = searched.reduce((best, one, at) => (one.search.offers.length
        > searched[best].search.offers.length ? at : best), 0);
    await found.nth(largest).locator('summary').click();
    await expect(found.nth(largest).locator('table')).toBeInViewport();
    await capture(page, '04-journal-sans-siege');
    await context.close();
}
