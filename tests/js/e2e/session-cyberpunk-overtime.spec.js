/*
 * L'OVERTIME (cyberpunk E9/5.15 ; `cp-anim-kit.html` 2.16 et 7.2, la bannière « Overtime », primitive 14). La forme est
 * celle que Raulnet a tranchée le 2026-12-13 : un bandeau « OVERTIME » au centre au pas qui l'ouvre, puis l'état allumé
 * de la barre du tour jusqu'à la fin. Trois points de `cyberpunk-overtime` :
 *
 *   - `overtime-begins` (fin du tour 14, `state.overtime: false`) : le lecteur de pas sert `begin_overtime` — la
 *     bannière passe, la barre du tour s'allume —, puis le début du tour 15 jusqu'à la Main Phase du siège qui regarde ;
 *   - `overtime-steal` (la demande `steal` au siège 0, `state.overtime: true`, `toSteal: 1`) : la page ouverte en plein
 *     overtime montre l'état allumé sans rejouer la bannière ; le joueur vole un Gig, son septième, et gagne sur le
 *     champ (1.11) — le vol servi se joue (5.10), puis l'écran de fin de la 5.14, cause `overtime` ;
 *   - `overtime-won` : la partie ouverte déjà gagnée en overtime, l'écran de fin et l'état allumé, sans geste ni pas.
 *
 * Le vol à deux Gigs (un envoi par Gig, `is-picked`) n'a pas de point : l'attaque de `overtime-steal` en vole un seul.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

test.describe.configure({ mode: 'parallel' });

const READ = { timeout: 30000 };
const FOLDER = '5.15-captures';
const SLUG = 'cyberpunk-overtime';
const STOLEN = 's1-d4';

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

/** Ouvre la page sur la copie du point ; relève les gestes, les bannières et les pas servis par `/advance`. */
async function open(page, point, during = null) {
    const id = await openPoint(page, SLUG, point);
    const start = await served(page, id);
    const sent = { actions: [], advanced: [], steps: [] };
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.actions.push(request.postDataJSON());
        } else if (request.url().includes(`/api/sessions/${id}/advance`)) {
            sent.advanced.push(request.postDataJSON());
        }
    });
    page.on('response', async (response) => {
        if (response.url().includes(`/api/sessions/${id}/advance`)) {
            const data = (await response.json().catch(() => null))?.data ?? null;
            sent.steps.push({ sequence: data?.projection?.sequence ?? data?.sequence ?? null, step: data?.projection?.step ?? null,
                overtime: data?.projection?.state?.overtime ?? null, turn: data?.projection?.turn ?? null,
                phase: data?.projection?.phase ?? null, awaiting: data?.projection?.awaiting?.kind ?? null });
        }
    });
    await page.addInitScript(() => {
        window.cpGestures = [];
        window.cpBanners = [];
        document.addEventListener('DOMContentLoaded', () => {
            const el = document.querySelector('[data-cyberpunk-board]');
            new MutationObserver(() => window.cpGestures.push(el.dataset.gesture))
                .observe(el, { attributes: true, attributeFilter: ['data-gesture'] });
            // La bannière de la couche ne vit que le temps de son geste : on note son texte à son passage.
            new MutationObserver(() => {
                const banner = el.querySelector('[data-k="play"] .ca-banner:not(.cp-end)');
                const text = banner?.textContent?.trim() ?? null;
                if (text && window.cpBanners.at(-1) !== text) {
                    window.cpBanners.push(text);
                }
            }).observe(el, { childList: true, subtree: true });
        });
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await during?.(board);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, start, sent, board };
}

const lit = (board) => board.locator('[data-k="turnbar"] [data-overtime]');

/** L'écran de fin d'une victoire en overtime : la cause et la règle servies, l'état allumé gardé. */
async function expectWonInOvertime(board, result) {
    expect(result).toMatchObject({ winner: 0, cause: 'overtime' });
    const end = board.locator('[data-end] .cp-end');
    await expect(end).toHaveCount(1);
    await expect(end).toBeVisible();
    await expect(end).toHaveAttribute('data-end', 'win');
    await expect(end).toHaveAttribute('data-cause', 'overtime');
    await expect(end.locator('b')).toHaveText('Victoire');
    await expect(end.locator('span').first()).toHaveText('7 Gigs en overtime');
    await expect(end.locator('[data-end-rule]')).toHaveText(result.rule);
    await expect(board.locator('[data-k="turnbar"]')).toContainText('VOUS GAGNEZ');
    await expect(lit(board)).toHaveText('OVERTIME');
    await expect(board.locator('[data-ask] [data-action], [data-roll], [data-steal]')).toHaveCount(0);
}

test('overtime-begins : le pas qui ouvre l\'overtime passe la bannière, puis la barre du tour reste allumée', async ({ page }) => {
    // La bannière passe pendant la lecture des pas, avant que la page ne se dise peinte : on la saisit à son passage.
    const { id, start, sent, board } = await open(page, 'overtime-begins', async (shown) => {
        const banner = shown.locator('[data-k="play"] .ca-banner[role="status"]', { hasText: 'OVERTIME' });
        await expect(banner).toBeVisible(READ);
        await capture(page, FOLDER, 'overtime-banner');
    });
    expect(start.projection.state.overtime).toBe(false);
    await expect(board).toHaveAttribute('data-reading', 'false', READ);

    const opened = sent.steps.find((one) => one.step?.step === 'begin_overtime');
    expect(opened, 'le lecteur a servi begin_overtime').toBeTruthy();
    expect(opened.step).toMatchObject({ kind: 'imposed', step: 'begin_overtime' });
    expect(opened.step.ended).toBeUndefined();
    expect(opened.overtime).toBe(true);
    expect(sent.steps[0].step.step, 'le premier pas lu est celui qui ouvre l\'overtime').toBe('begin_overtime');
    expect(await page.evaluate(() => window.cpGestures)).toContain('overtime');
    const gigs = opened.step.revealed?.gigs;
    const banners = await page.evaluate(() => window.cpBanners);
    expect(banners[0]).toContain('OVERTIME');
    if (Array.isArray(gigs)) {
        expect(banners[0]).toContain(`vous ${gigs[0]} · adversaire ${gigs[1]}`);
    }

    const now = await served(page, id);
    expect(now.projection.state.overtime).toBe(true);
    expect(now.projection.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    await expect(board).toHaveAttribute('data-sequence', String(now.sequence));
    await expect(lit(board)).toHaveText('OVERTIME');
    await expect(lit(board)).toHaveClass(/is-lit/);
    expect(sent.actions).toEqual([]);
    test.info().annotations.push({ type: 'steps', description: JSON.stringify(sent.steps) });
    await capture(page, FOLDER, 'overtime-begun');
});

test('overtime-steal : la page ouverte en plein overtime est allumée sans bannière ; le septième Gig volé gagne', async ({ page }) => {
    const { id, start, sent, board } = await open(page, 'overtime-steal');
    expect(start.projection.state.overtime).toBe(true);
    expect(start.projection.awaiting).toMatchObject({ seat: 0, kind: 'steal' });
    expect(start.projection.board.attack.toSteal, 'un seul Gig à voler : le vol à deux Gigs n\'a pas de point').toBe(1);
    await expect(lit(board)).toHaveText('OVERTIME');
    expect(await page.evaluate(() => window.cpGestures)).not.toContain('overtime');
    expect(sent.advanced).toEqual([]);
    await capture(page, FOLDER, 'overtime-steal-opened');

    const steal = start.projection.legalActions.find((one) => one.id === `steal_gig:${STOLEN}`);
    expect(steal, 'le vol du d4 du CPU est offert').toBeTruthy();
    const target = board.locator(`[data-steal="${steal.id}"]`);
    await expect(target).toHaveCount(1);
    await target.click();
    const button = board.locator(`[data-ask] [data-action="${steal.id}"]`);
    await expect(button).toHaveText(steal.label);
    await button.click();
    await expect(board.locator('[data-end] .cp-end')).toHaveCount(1, READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(board).toHaveAttribute('data-reading', 'false', READ);

    const now = await served(page, id);
    expect(sent.actions).toEqual([{ seq: start.sequence, actionId: steal.id }]);
    expect(now.projection.state.result).toMatchObject({ winner: 0, cause: 'overtime' });
    await expect(board).toHaveAttribute('data-sequence', String(now.sequence));
    await expectWonInOvertime(board, now.projection.result);
    await expect(board.locator('[data-k="p1-gigs"] .cp-gig')).toHaveCount(now.projection.state.seats[0].zones.gig.length);
    // Le vol servi se joue, puis la bannière de fin (`stealWon`) : lu seul par la fin, le dé qui gagne ne volerait pas.
    expect(await page.evaluate(() => window.cpGestures)).toContain('stealWon');
    const landed = board.locator(`[data-k="p1-gigs"] .cp-gig:has(.cp-die[data-die="${STOLEN}"])`);
    await expect(landed).toHaveAttribute('data-owner', 'p2');
    await expect(board.locator('.ca-picked, .cp-landing')).toHaveCount(0);
    test.info().annotations.push({ type: 'steps', description: JSON.stringify(sent.steps) });
    await capture(page, FOLDER, 'overtime-steal-won');
});

test('overtime-won : la partie ouverte déjà gagnée en overtime, l\'écran de fin et l\'état allumé', async ({ page }) => {
    const { start, sent, board } = await open(page, 'overtime-won');
    await expectWonInOvertime(board, start.projection.result);
    expect(sent.advanced, 'une partie finie ne fait plus avancer').toEqual([]);
    expect(sent.actions).toEqual([]);
    const gestures = await page.evaluate(() => window.cpGestures);
    expect(gestures).not.toContain('overtime');
    expect(gestures).not.toContain('end');
    await capture(page, FOLDER, 'overtime-won-opened');
});
