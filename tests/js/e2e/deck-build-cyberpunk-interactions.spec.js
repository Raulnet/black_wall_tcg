/*
 * THE MATRIX OF THE CYBERPUNK TCG BUILDER'S ANALYSIS DRAWER (cyberpunk E7/5.1, ADR 0648, ADR 0657) — against the real
 * API. It took over this file from the interaction graph (cyberpunk E5/5.4, E6/5.1), which no button opens any more.
 *
 * The parcours: the reference list `gig control` pasted in a new deck; the drawer, tab « Interactions »: under the
 * table, « Open the matrix » opens the matrix in large over the drawer — the one the server drew in the fragment, no
 * request made (`/interactions` is never read); « Close » and Escape close it, focus back on the button, the drawer
 * staying; a card's preview opens over the window and Escape closes the preview, then the window, then the drawer; a
 * copy added, the drawing is read again on the next opening and the matrix follows the deck (the card's `×N`). Then the
 * largest list (RareTotem's YYR) and Hanako Control: the matrix scrolls in its frame with its header row and its column
 * of names stuck, a cell's detail shows on hover and on focus by the keyboard.
 *
 * It does NOT freeze a number of rows or columns: the compiler learns forms in parallel (ADR 0602). Captures in
 * `docs/tasks/cyberpunk/E7-vues-des-interactions/5.1-captures/` (`1x-tiroir-…`).
 */

import { readFileSync } from 'node:fs';

import { expect, test } from '@playwright/test';

const REFERENCE = readFileSync(
    new URL('../../../src/Plugin/CyberpunkTCG/Resources/Decks/gig_control.txt', import.meta.url),
    'utf8',
);
const CAPTURES = '../../docs/tasks/cyberpunk/E7-vues-des-interactions/5.1-captures';
const HIDE_TOOLBAR = '.sf-toolbar, .sf-minitoolbar { display: none !important; }';
const BUILDER = '#cp-deckbuilder';
const DRAWER = '#cp-analysis';
const OPEN = `${DRAWER} [data-cp-view-open="matrix"]`;
const WINDOW = `${DRAWER} [data-cp-view="matrix"]`;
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
}

async function openImported(page, name) {
    await page.goto(`/decks?game=0&q=${encodeURIComponent(name)}`);
    const href = await page.locator('a.rb-cell-link', { hasText: name }).first().getAttribute('href');
    await page.goto(`${href}/build`);
    await expect(page.locator(`${BUILDER}[data-ready="1"]`)).toBeVisible();
}

/** Opens the drawer on « Interactions », then the matrix by its button; returns the window, shown. */
async function openMatrix(page) {
    await Promise.all([
        page.waitForResponse((r) => r.url().endsWith('/analysis/drawing') && r.request().method() === 'GET'),
        page.locator('[data-analysis-open]').click(),
    ]);
    const drawer = page.locator(DRAWER);
    await expect(drawer).toBeVisible();
    await drawer.locator('[data-cp-tabs] [data-goto="inter"]').click();
    await expect(drawer.locator('[data-cp-supply]')).toBeVisible();
    const button = page.locator(OPEN);
    await expect(button).toHaveText('Open the matrix');
    await expect(drawer.locator('[data-cp-view-open]')).toHaveCount(1);
    await expect(page.locator(WINDOW)).toBeHidden();
    await button.click();
    const view = page.locator(WINDOW);
    await expect(view).toHaveClass(/rb-cp-graphview/);
    await expect(view).toBeVisible();
    await expect(view).toHaveAttribute('role', 'dialog');
    await expect(view).toHaveAttribute('aria-label', 'Cards × keys');
    await expect(view.locator('.rb-cp-graphview__head h3')).toHaveText('Cards × keys');
    await expect(view.locator('[data-cp-view-close]')).toBeFocused();
    await expect(button).toHaveAttribute('aria-expanded', 'true');
    await expect(view.locator('[data-cp-matrix] table')).toBeVisible();

    return view;
}

async function expectClosed(page) {
    await expect(page.locator(WINDOW)).toBeHidden();
    await expect(page.locator(DRAWER)).toBeVisible();
    await expect(page.locator(OPEN)).toHaveAttribute('aria-expanded', 'false');
    await expect(page.locator(OPEN)).toBeFocused();
}

/** The frame scrolled: it scrolls, its corner and its column of names stay at its edge. */
async function holdsStuck(view) {
    const frame = view.locator('.rb-cp-matrix__frame');
    const measure = await frame.evaluate((node) => {
        node.scrollTo({ left: 420, top: 260 });
        const box = node.getBoundingClientRect();
        const corner = node.querySelector('.rb-cp-matrix__corner').getBoundingClientRect();
        const name = node.querySelector('th[scope="row"]').getBoundingClientRect();

        return { wide: node.scrollWidth > node.clientWidth, tall: node.scrollHeight > node.clientHeight,
            left: node.scrollLeft, top: node.scrollTop, cornerX: corner.left - box.left,
            cornerY: corner.top - box.top, nameX: name.left - box.left };
    });
    expect(measure.wide && measure.tall, JSON.stringify(measure)).toBe(true);
    expect(measure.left).toBeGreaterThan(0);
    expect(measure.top).toBeGreaterThan(0);
    expect(Math.abs(measure.cornerX)).toBeLessThanOrEqual(2);
    expect(Math.abs(measure.cornerY)).toBeLessThanOrEqual(2);
    expect(Math.abs(measure.nameX)).toBeLessThanOrEqual(2);

    return measure;
}

/** A cell's detail on hover, then on focus reached by the keyboard from the frame. */
async function holdsDetail(page, view) {
    const frame = view.locator('.rb-cp-matrix__frame');
    await frame.evaluate((node) => node.scrollTo({ left: 0, top: 0 }));
    const cell = view.locator('td.rb-cp-matrix__cell[tabindex="0"]').first();
    await expect(cell.locator('.rb-cp-matrix__tip')).toBeHidden();
    await cell.hover();
    await expect(cell.locator('.rb-cp-matrix__tip')).toBeVisible();
    expect((await cell.locator('.rb-cp-matrix__tip').textContent()).trim()).not.toBe('');
    await page.mouse.move(0, 0);
    await expect(cell.locator('.rb-cp-matrix__tip')).toBeHidden();

    await frame.focus();
    let reached = false;
    for (let i = 0; i < 8 && !reached; i += 1) {
        await page.keyboard.press('Tab');
        reached = await page.evaluate(() => document.activeElement.matches('td.rb-cp-matrix__cell'));
    }
    expect(reached, 'a cell is reached by Tab from the frame').toBe(true);
    const focused = view.locator('td.rb-cp-matrix__cell:focus');
    await expect(focused.locator('.rb-cp-matrix__tip')).toBeVisible();
    expect(await focused.getAttribute('aria-label')).not.toBe('');
}

test('the matrix opened by its button over the drawer: no request, the preview, Escape in order, a reload',
    async ({ page }) => {
        test.setTimeout(180_000);
        await page.setViewportSize({ width: 1280, height: 900 });
        const graphReads = [];
        page.on('request', (request) => {
            if (request.url().endsWith('/interactions')) {
                graphReads.push(request.url());
            }
        });
        try {
            await createReferenceDeck(page);
            let view = await openMatrix(page);

            // « Close » closes it, focus back on the button.
            await view.locator('[data-cp-view-close]').click();
            await expectClosed(page);

            // Opened again: a card's preview over the window; Escape: the preview, the window, then the drawer.
            await page.locator(OPEN).click();
            await expect(view).toBeVisible();
            const card = view.locator('th[scope="row"] a[data-card-preview]').first();
            await card.click();
            await expect(page.locator(MODAL)).toBeVisible();
            await expect(page.locator(`${MODAL} [data-card-preview-title]`))
                .toHaveText(await card.getAttribute('data-card-name'));
            await page.waitForTimeout(400);
            await page.keyboard.press('Escape');
            await expect(page.locator(MODAL)).toBeHidden();
            await expect(view).toBeVisible();
            await page.keyboard.press('Escape');
            await expectClosed(page);
            await page.keyboard.press('Escape');
            await expect(page.locator(DRAWER)).toBeHidden();

            // A copy added: the drawing is read again on the next opening, and the matrix follows the deck.
            const line = page.locator('[data-deck-section="main"] [data-line]').first();
            const name = (await line.locator('[data-line-name]').textContent()).trim();
            view = await openMatrix(page);
            const row = view.locator('th[scope="row"]').filter({ has: page.locator(`[data-card-name="${name}"]`) });
            const before = (await row.count()) ? (await row.locator('.rb-cp-matrix__n').textContent()).trim() : null;
            await page.evaluate((selector) => {
                document.querySelector(selector).dataset.e2eOld = '1';
            }, WINDOW);
            await page.keyboard.press('Escape');
            await page.keyboard.press('Escape');
            await expect(page.locator(DRAWER)).toBeHidden();
            await Promise.all([
                page.waitForResponse((r) => r.url().endsWith('/cards') && r.request().method() === 'POST'),
                line.locator('[data-step="1"]').click(),
            ]);
            view = await openMatrix(page);
            await expect(view).not.toHaveAttribute('data-e2e-old', '1');
            await expect(page.locator(DRAWER)).toHaveAttribute('data-state', 'none');
            expect(before, `${name} has a row of the matrix`).toMatch(/^×\d+$/);
            await expect(row.locator('.rb-cp-matrix__n')).toHaveText(`×${Number(before.slice(1)) + 1}`);
            await page.keyboard.press('Escape');
            await expectClosed(page);

            // The largest list: it scrolls with its headers stuck; a cell's detail on hover and by the keyboard.
            await openImported(page, 'RareTotem');
            view = await openMatrix(page);
            await page.screenshot({ path: `${CAPTURES}/11-tiroir-rare-totem.png`, style: HIDE_TOOLBAR });
            const stuck = await holdsStuck(view);
            await page.screenshot({ path: `${CAPTURES}/12-tiroir-rare-totem-defile.png`, style: HIDE_TOOLBAR });
            await view.locator('.rb-cp-matrix__frame').evaluate((node) => node.scrollTo({ left: 0, top: 0 }));
            await view.locator('td.rb-cp-matrix__cell[tabindex="0"]').nth(2).hover();
            await page.screenshot({ path: `${CAPTURES}/13-tiroir-case-survolee.png`, style: HIDE_TOOLBAR });
            await holdsDetail(page, view);
            await page.keyboard.press('Escape');
            await expectClosed(page);

            await openImported(page, 'Hanako Control');
            view = await openMatrix(page);
            await page.screenshot({ path: `${CAPTURES}/10-tiroir-hanako.png`, style: HIDE_TOOLBAR });

            expect(graphReads, 'the window reads nothing: the matrix is in the drawing').toEqual([]);
            console.log(`matrix scroll ${JSON.stringify(stuck)}`);
        } finally {
            await page.goto('/decks?game=0');
        }
    });
