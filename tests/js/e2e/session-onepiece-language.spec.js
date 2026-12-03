/*
 * LE SÉLECTEUR DE LANGUE DU PLATEAU (one-piece E6/4.26, ADR 0514, 0515) — humain (siège 0) contre CPU, les deux listes
 * de démonstration : le joueur garde sa main et arrive à sa phase Principale du tour 2, le journal écrit en anglais.
 * Il choisit « FR » dans la barre d'outils : le plateau se recharge en français, au même rang, et le journal DÉJÀ ÉCRIT
 * se relit en français — le serveur l'écrit dans la langue de la requête, que le Core retient en session ; le choix tient
 * à la page suivante sans paramètre, puis « EN » le défait.
 *
 * PART D'UNE PARTIE DE FIXTURE EXISTANTE (task 242, `_fixture.js`) : le point `reload` de `onepiece-journal-reload`,
 * celui du journal rechargé (`session-onepiece-journal.spec.js`) — même conduite jusqu'au tour 2, aucun point enregistré
 * pour cette task. La capture de la barre va dans `4.26-captures/`.
 *
 * SA PROPRE SESSION PHP : la langue se retient dans la session du serveur (ADR 0514), et les scénarios partagent celle
 * de `auth.setup.js` (`.auth/player.json`) — à plusieurs workers (`make js-e2e-onepiece`), un « FR » choisi ici
 * mettrait en français les pages qu'un autre worker ouvre au même moment. Ce fichier part donc sans état et se connecte
 * lui-même, par le formulaire, avec le même compte : une autre session, que rien d'autre ne lit.
 */

import { expect, test } from '@playwright/test';

import { backTo } from './_fixture.js';

const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.26-captures';

test.use({ storageState: { cookies: [], origins: [] } });

async function login(page) {
    await page.goto('/login');
    await page.fill('#username', 'player@blackwall.local');
    await page.fill('#password', 'player');
    await page.click('form.rb-form button[type="submit"]');
    await expect(page).not.toHaveURL(/\/login/);
}

const endTurn = (board) => board.locator('[data-ask] [data-ask-kind="main"] [data-answer="end_main_phase"]');
const logText = (board) => board.locator('[data-log]').evaluate((list) => [...list.children]
    .map((li) => li.querySelector('.op-log__what')?.textContent ?? '').join('\n'));

test('changer de langue en cours de partie : le plateau et le journal déjà écrit se relisent en français', async ({
    page,
}) => {
    const errors = [];
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    await login(page);
    const { id } = await backTo(page, 'onepiece-journal-reload', 'reload');
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-op-board]');
    const look = page.locator('.op-look-veil');
    await expect(look.locator('[data-act="keep"]')).toBeFocused({ timeout: 30_000 });
    await page.keyboard.press('Enter');
    await expect(look).toHaveCount(0);
    await expect(endTurn(board)).toBeVisible({ timeout: 90_000 });
    await expect(board.locator('[data-mid] .op-turn')).toContainText('Turn 2');

    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
    const tools = board.locator('nav.op-tools');
    const languages = tools.getByRole('group', { name: 'Language' });
    await expect(languages.getByRole('link')).toHaveText(['EN', 'FR']);
    await expect(languages.getByRole('link', { name: 'EN' })).toHaveAttribute('aria-current', 'true');
    const english = await logText(board);
    expect(english).toMatch(/start turn/);
    const rank = await board.locator('[data-rank]').textContent();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await tools.screenshot({ path: `${CAPTURES}/op-tools-language-en.png` });

    await languages.getByRole('link', { name: 'FR' }).click();
    await expect(page).toHaveURL(new RegExp(`/sessions/${id}\\?locale=fr$`));
    await expect(page.locator('html')).toHaveAttribute('lang', 'fr');
    await expect(endTurn(board)).toBeVisible({ timeout: 30_000 });
    await expect(board.locator('[data-mid] .op-turn')).toContainText('Tour 2');
    await expect(board.locator('[data-rank]')).toHaveText(rank ?? '');
    const french = tools.getByRole('group', { name: 'Langue' });
    await expect(french.getByRole('link', { name: 'FR' })).toHaveAttribute('aria-current', 'true');
    await expect(tools).toHaveAttribute('aria-label', 'Outils de la partie');
    await expect.poll(() => logText(board)).toMatch(/commence le tour/);
    const relu = await logText(board);
    expect(relu).not.toMatch(/start turn|keep hand/);
    // La page rechargée tient les dernières lignes que le serveur sert (E6/4.32) : chacune en français, aucune vide.
    expect(relu.split('\n').every((line) => line.trim() !== '')).toBe(true);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await tools.screenshot({ path: `${CAPTURES}/op-tools-language-fr.png` });
    await page.screenshot({ path: `${CAPTURES}/op-board-fr.png` });

    // Le choix tient : la même page, sans paramètre, reste en français ; « EN » le défait.
    await page.goto(`/sessions/${id}`);
    await expect(page.locator('html')).toHaveAttribute('lang', 'fr');
    await expect(endTurn(board)).toBeVisible({ timeout: 30_000 });
    await page.locator('nav.op-tools').getByRole('link', { name: 'EN' }).click();
    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
    await expect(endTurn(board)).toBeVisible({ timeout: 30_000 });
    await expect.poll(() => logText(board)).toMatch(/start turn/);
    expect(errors).toEqual([]);
});
