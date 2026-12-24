/*
 * THE CARD PREVIEW OF THE CYBERPUNK TCG BUILDER (cyberpunk E5/5.7, ADR 0607) — against the real API.
 *
 * The parcours of the task: the reference list `gig control GGY` pasted in a new deck; a plain click on a card opens
 * the platform's preview modal (`card-modal.js`, filled from `app_card_preview`) from each place a card is drawn — a
 * catalogue tile, a deck line's name, a card of the interaction matrix (cyberpunk E7/5.1), a card linked in the
 * analysis drawer, its interaction table included (drawn by the server since cyberpunk E6/5.1) —, its title the card's
 * name and its footer the card's page. What already did something else keeps
 * doing it: « + Main » on a tile and the `+` of a line add a copy without opening anything; a rule of the matrix still
 * leads to its page. In the matrix (opened in large by its button since cyberpunk E7/5.1, in place of the graph),
 * Escape closes the preview first, then the window, and the drawer stays open. A Ctrl+click on a card still opens its
 * page in a new tab.
 *
 * Captures go to `docs/tasks/cyberpunk/E5-analyse-de-deck/5.7-captures/`, the one from the matrix to
 * `docs/tasks/cyberpunk/E7-vues-des-interactions/5.1-captures/`.
 */

import { readFileSync } from 'node:fs';

import { expect, test } from '@playwright/test';

const REFERENCE = readFileSync(
    new URL('../../../src/Plugin/CyberpunkTCG/Resources/Decks/gig_control_ggy.txt', import.meta.url),
    'utf8',
);
const CAPTURES = '../../docs/tasks/cyberpunk/E5-analyse-de-deck/5.7-captures';
const MATRIX = '../../docs/tasks/cyberpunk/E7-vues-des-interactions/5.1-captures';
const HIDE_TOOLBAR = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
const BUILDER = '#cp-deckbuilder';
const DRAWER = '#cp-analysis';
const MODAL = '#card-preview-modal';

async function createReferenceDeck(page) {
    await page.goto('/decks');
    const href = await page.locator('a.dropdown-item', { hasText: 'Cyberpunk TCG' }).first().getAttribute('href');
    expect(href, 'the e2e base carries Cyberpunk TCG (`make db-e2e`)').toMatch(/game=\d+/);
    await page.goto(href);
    await page.locator('form[action$="/decks/new"] button[type="submit"]').click();
    await expect(page).toHaveURL(/\/decks\/\d+\/build$/);
    await expect(page.locator(`${BUILDER}[data-ready="1"]`)).toBeVisible();
    await page.locator('[data-import-open]').click();
    const zone = page.locator('#cp-import');
    await zone.locator('[data-import-text]').fill(REFERENCE);
    await Promise.all([
        page.waitForResponse((r) => r.url().endsWith('/import') && r.request().method() === 'POST'),
        zone.locator('[data-import-review]').click(),
    ]);
    await zone.locator('[data-import-apply="replace"]').click();
    await expect(zone).toBeHidden();
    await expect(page.locator('[data-verdict]')).toHaveAttribute('data-state', 'pass');
}

/** A plain click on `link` opens the preview of the card it names; returns the modal, shown and filled. */
async function preview(page, link) {
    const name = await link.getAttribute('data-card-name');
    const href = await link.getAttribute('href');
    const target = await link.getAttribute('data-card-preview');
    expect(target).toBe(`${href}/preview`);
    await page.evaluate((selector) => {
        window.e2ePreviewShown = false;
        document.querySelector(selector).addEventListener('shown.bs.modal', () => {
            window.e2ePreviewShown = true;
        }, { once: true });
    }, MODAL);
    const [answer] = await Promise.all([
        page.waitForResponse((r) => r.url().endsWith(target) && r.request().method() === 'GET'),
        link.click(),
    ]);
    expect(answer.status()).toBe(200);
    const modal = page.locator(MODAL);
    await expect(modal).toBeVisible();
    await expect(modal.locator('[data-card-preview-title]')).toHaveText(name);
    await expect(modal.locator('[data-card-preview-body] [data-card-preview-name]')).toHaveAttribute(
        'data-card-preview-name',
        name,
    );
    await expect(modal.locator('[data-card-preview-link]')).toHaveAttribute('href', href);
    await expect(page).toHaveURL(/\/decks\/\d+\/build$/);
    // Shown: Bootstrap ignores a hide asked during its fade, so the next gesture waits for `shown.bs.modal`.
    await page.waitForFunction(() => window.e2ePreviewShown === true);

    return modal;
}

async function closePreview(page) {
    await page.locator(`${MODAL} .btn-close`).click();
    await expect(page.locator(MODAL)).toBeHidden();
}

test('the builder\'s card preview: catalogue, deck line, matrix, analysis; the other gestures kept',
    async ({ page, context }) => {
        test.setTimeout(180_000);
        await page.setViewportSize({ width: 1280, height: 900 });
        await createReferenceDeck(page);

        await page.locator('[data-analysis-open]').click();
        const drawer = page.locator(DRAWER);
        await expect(drawer).toBeVisible();
        await drawer.locator('[data-cp-tabs] [data-goto="inter"]').click();
        // A card of the server's table (E6/3.3): the preview.
        await preview(page, drawer.locator('[data-cp-supply] a[data-card-preview]').first());
        await closePreview(page);
        // The matrix (cyberpunk E7/5.1, in place of the graph): a card of a row opens the preview over the window; a
        // rule stays a link to its page. Escape closes the preview first, then the window; the drawer stays.
        await drawer.locator('[data-cp-view-open="matrix"]').click();
        const panel = drawer.locator('[data-cp-view="matrix"]');
        await expect(panel).toBeVisible();
        await expect(panel.locator('th[scope="row"] a[href*="/rules/"]').first()).not.toHaveAttribute('data-card-preview');
        await preview(page, panel.locator('th[scope="row"] a[data-card-preview]').first());
        await page.screenshot({ path: `${MATRIX}/14-tiroir-apercu-depuis-la-matrice.png`, style: HIDE_TOOLBAR });
        await page.keyboard.press('Escape');
        await expect(page.locator(MODAL)).toBeHidden();
        await expect(panel).toBeVisible();
        await expect(drawer).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(panel).toBeHidden();
        await expect(drawer).toBeVisible();

        // A card linked in the drawing of the analysis (5.6, drawn by the server since E6/5.1): the preview.
        await Promise.all([
            page.waitForResponse((r) => r.url().endsWith('/analysis') && r.request().method() === 'POST'),
            drawer.locator('[data-analysis-run]').click(),
        ]);
        await expect(drawer).toHaveAttribute('data-state', 'current');
        await drawer.locator('[data-cp-tabs] [data-goto="legends"]').click();
        const chip = drawer.locator('[data-cp-family="legends"]:visible a[data-card-preview]:visible').first();
        await preview(page, chip);
        await page.screenshot({ path: `${CAPTURES}/4-depuis-le-tiroir-d-analyse.png`, style: HIDE_TOOLBAR });
        // Escape closes the preview, never the drawer under it.
        await page.keyboard.press('Escape');
        await expect(page.locator(MODAL)).toBeHidden();
        await expect(drawer).toBeVisible();
        await drawer.locator('.btn-close').click();
        await expect(drawer).toBeHidden();

        // A catalogue tile: the preview. « + Main » still adds a copy, without opening it.
        const entry = page.locator('[data-catalogue-grid] [data-entry][data-admitted="1"]').first();
        await preview(page, entry.locator('[data-entry-link]'));
        await page.screenshot({ path: `${CAPTURES}/1-depuis-le-catalogue.png`, style: HIDE_TOOLBAR });
        await closePreview(page);
        const add = entry.locator('[data-add]').first();
        if (await add.isEnabled()) {
            await Promise.all([
                page.waitForResponse((r) => r.url().endsWith('/cards') && r.request().method() === 'POST'),
                add.click(),
            ]);
            await expect(page.locator(MODAL)).toBeHidden();
        }

        // A deck line's name: the preview. Its `+` and `−` still write, without opening it.
        const line = page.locator('[data-deck-section="main"] [data-line]').first();
        const quantity = Number(await line.getAttribute('data-quantity'));
        await preview(page, line.locator('[data-line-name]'));
        await page.screenshot({ path: `${CAPTURES}/2-depuis-une-ligne-du-deck.png`, style: HIDE_TOOLBAR });
        await closePreview(page);
        const cardId = await line.getAttribute('data-card-id');
        const step = quantity > 1 ? '-1' : '1';
        await Promise.all([
            page.waitForResponse((r) => r.url().endsWith('/cards') && r.request().method() === 'POST'),
            line.locator(`[data-step="${step}"]`).click(),
        ]);
        await expect(page.locator(MODAL)).toBeHidden();
        await expect(page.locator(`[data-deck-section="main"] [data-line][data-card-id="${cardId}"]`))
            .toHaveAttribute('data-quantity', String(quantity + Number(step)));

        // A Ctrl+click on a card keeps the browser's gesture: its page in a new tab, no preview.
        const [tab] = await Promise.all([
            context.waitForEvent('page'),
            line.locator('[data-line-name]').click({ modifiers: ['Control'] }),
        ]);
        await tab.waitForURL(/\/cards\/\d+$/);
        await tab.close();
        await expect(page.locator(MODAL)).toBeHidden();

    });
