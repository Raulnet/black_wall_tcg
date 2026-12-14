/*
 * LA CONCESSION (cyberpunk E9/5.16). Le kit ne la montre pas ; sa forme est tranchée par Raulnet le 2026-12-13 : un
 * bouton « Abandonner » dans la colonne d'outils, une fenêtre de confirmation, et seule la confirmation envoie
 * `POST /concede`. Le point de test est `main-phase` de `cyberpunk-turn` (une COPIE par worker : la concéder ne touche
 * aucun autre scénario, `openPoint()` y revient par un retour arrière).
 *
 *   1. `main-phase` : la fenêtre s'ouvre, le focus y reste, Échap puis « Annuler » la referment sans rien envoyer ; la
 *      confirmation envoie `/concede` sans corps, la page relit `/state` et peint l'écran de fin servi (la défaite, la
 *      cause `concession`, sa règle), le bouton disparaît, et le lecteur de pas ne demande plus rien. Ouverte au rang
 *      d'avant (`?sequence=N`), la page est une lecture : pas de bouton.
 *   2. `end-of-turn` : le lecteur de pas joue le tour adverse ; le bouton pressé pendant qu'il tourne le retient (aucun
 *      pas demandé tant que la fenêtre est ouverte), et la confirmation l'arrête : la concession part, sans `409`.
 *   3. `first-or-second` (la mise en place) : la route refuse (`8.2.1`), le refus de la 5.13 s'affiche tel que servi, le
 *      bouton reste.
 *   4. `main-phase`, `/concede` avorté une fois : la panne de la 5.20 — la fenêtre fermée, la ligne, le bouton rallumé.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

test.describe.configure({ mode: 'parallel' });

const READ = { timeout: 30000 };
const FOLDER = '5.16-captures';

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

/** Ouvre la copie du point et compte les requêtes de la session à partir de là. */
async function open(page, slug, point, painted = true) {
    const id = await openPoint(page, slug, point);
    const start = await served(page, id);
    const sent = { action: [], advance: [], concede: [] };
    page.on('request', (request) => {
        for (const kind of Object.keys(sent)) {
            if (request.url().includes(`/api/sessions/${id}/${kind}`)) {
                sent[kind].push(request.postData());
            }
        }
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    if (painted) {
        await expect(board).toHaveAttribute('data-painted', 'true', READ);
    }
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, start, sent, board, tool: board.locator('.cp-bd__tools [data-concede]'),
        dialog: board.locator('.cp-modal[data-modal="concede"] [role="dialog"]') };
}

test('main-phase : la fenêtre s\'ouvre et s\'annule sans rien envoyer, la confirmation concède et peint la fin servie', async ({ page }) => {
    const { id, start, sent, board, tool, dialog } = await open(page, 'cyberpunk-turn', 'main-phase');
    expect(start.projection.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    await expect(tool).toHaveCount(1);
    await expect(tool).toHaveAccessibleName('Abandonner la partie');
    await expect(dialog).toHaveCount(0);

    // Échap referme, le focus revient au bouton ; rien ne part.
    await tool.click();
    await expect(board).toHaveAttribute('data-modal', 'concede');
    await expect(dialog).toBeVisible();
    await expect(dialog.locator('[data-concede-cancel]')).toBeFocused();
    await capture(page, FOLDER, 'confirm-open');
    // E9/5.22 (ADR 0747) : le bouton qui confirme est rouge d'alerte ; E9/5.23 (ADR 0795) : le rouge vif du thème
    // (`--cc-red`, #ED1C2A), le texte gardant l'encre sombre (#05060A).
    await expect(dialog.locator('[data-concede-confirm]')).toHaveClass(/cp-btn--alert/);
    await expect(dialog.locator('[data-concede-confirm]')).toHaveCSS('background-color', 'rgb(237, 28, 42)');
    await capture(page, '5.22-captures', '01-concede-alert');
    await page.keyboard.press('Tab');
    await expect(dialog.locator('[data-concede-confirm]')).toBeFocused();
    await page.keyboard.press('Tab');
    await expect(dialog.locator('[data-concede-cancel]'), 'le focus reste dans la fenêtre').toBeFocused();
    await page.keyboard.press('Shift+Tab');
    await expect(dialog.locator('[data-concede-confirm]')).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(board).toHaveAttribute('data-modal', '');
    await expect(dialog).toHaveCount(0);
    await expect(tool).toBeFocused();

    // « Annuler » referme aussi ; toujours rien.
    await tool.click();
    await dialog.locator('[data-concede-cancel]').click();
    await expect(board).toHaveAttribute('data-modal', '');
    await expect(tool).toBeFocused();
    expect(sent.concede).toEqual([]);
    expect(sent.action).toEqual([]);
    expect((await served(page, id)).sequence).toBe(start.sequence);

    // La confirmation : un seul envoi, sans corps ; l'état servi ensuite porte la fin.
    await tool.click();
    const answered = page.waitForResponse((r) => r.url().endsWith(`/api/sessions/${id}/concede`));
    await dialog.locator('[data-concede-confirm]').click();
    const response = await answered;
    expect(response.status()).toBe(200);
    const body = await response.json();
    expect(body.success).toBe(true);
    expect(body.meta).toEqual({ seat: 0, lifecycle: 'finished' });
    expect(body.data.result).toMatchObject({ winner: 1, cause: 'concession' });

    const end = board.locator('[data-end] .cp-end');
    await expect(end).toHaveAttribute('data-end', 'loss', READ);
    const now = await served(page, id);
    expect(now.sequence).toBe(start.sequence + 1);
    expect(now.projection.result).toMatchObject({ winner: 1, cause: 'concession' });
    expect(now.projection.awaiting).toBeNull();
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(board).toHaveAttribute('data-sequence', String(now.sequence));
    await expect(end).toHaveAttribute('data-cause', 'concession');
    await expect(end).toHaveAttribute('data-winner', '1');
    await expect(end.locator('b')).toHaveText('Défaite');
    await expect(end.locator('span')).toHaveText('vous concédez');
    // La règle de la fin, telle que servie, et le pas qui l'a écrite : la page joue le geste de fin de la 5.14.
    expect(now.projection.result.rule).toBe('1.16');
    await expect(end.locator('[data-end-rule]')).toHaveText('1.16');
    expect(now.projection.step).toMatchObject({ kind: 'concession', seat: 0, actionId: 'concede',
        ended: { winner: 1, cause: 'concession' } });
    await expect(board).toHaveAttribute('data-gesture', 'end');
    await expect(board.locator('[data-end-back]')).toBeVisible();
    await expect(tool).toHaveCount(0);
    await expect(board.locator('[data-ask] [data-action]')).toHaveCount(0);
    await expect(page.locator('[data-refused]')).toBeHidden();
    await expect(page.locator('[data-state-error]')).toBeHidden();
    expect(sent.concede).toEqual([null]);
    expect(sent.advance, 'une partie finie : le lecteur ne redemande rien').toEqual([]);
    expect(sent.action).toEqual([]);
    await capture(page, FOLDER, 'conceded');

    // Une lecture d'un rang passé n'offre pas le bouton.
    await page.goto(`/sessions/${id}?sequence=${start.sequence}`);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(tool).toHaveCount(0);
});

test('end-of-turn : pressé pendant que le lecteur joue le tour adverse, le bouton le retient, la confirmation l\'arrête', async ({ page }) => {
    // Chaque pas répond lentement : le lecteur tourne encore quand le bouton est pressé.
    await page.route('**/api/sessions/*/advance', async (route) => {
        await new Promise((resolve) => { setTimeout(resolve, 400); });
        await route.continue();
    });
    const { id, start, sent, board, tool, dialog } = await open(page, 'cyberpunk-turn', 'end-of-turn', false);
    expect(start.projection.awaiting).toBeNull();
    await expect(board).toHaveAttribute('data-reading', 'true', READ);
    await tool.click();
    await expect(dialog).toBeVisible();
    await page.waitForTimeout(600);
    const asked = sent.advance.length;
    await page.waitForTimeout(1200);
    expect(sent.advance.length, 'aucun pas demandé tant que la fenêtre est ouverte').toBe(asked);

    await dialog.locator('[data-concede-confirm]').click();
    const end = board.locator('[data-end] .cp-end');
    await expect(end).toHaveAttribute('data-end', 'loss', READ);
    await expect(end).toHaveAttribute('data-cause', 'concession');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-refused]')).toBeHidden();
    await expect(page.locator('[data-state-error]')).toBeHidden();
    expect(sent.advance.length, 'le lecteur arrêté ne demande plus rien').toBe(asked);
    expect(sent.concede).toEqual([null]);
    const now = await served(page, id);
    expect(now.projection.result).toMatchObject({ winner: 1, cause: 'concession' });
    await expect(board).toHaveAttribute('data-sequence', String(now.sequence));
});

test('first-or-second : pendant la mise en place, la route refuse, le refus s\'affiche tel que servi', async ({ page }) => {
    const { id, start, sent, board, tool, dialog } = await open(page, 'cyberpunk-setup', 'first-or-second');
    expect(start.projection.turn).toBe(0);
    await expect(tool).toHaveCount(1);
    await tool.click();
    const answered = page.waitForResponse((r) => r.url().endsWith(`/api/sessions/${id}/concede`));
    await dialog.locator('[data-concede-confirm]').click();
    const response = await answered;
    expect(response.status()).toBe(422);
    const { error } = await response.json();
    expect(error).toMatchObject({ code: 'game_not_started', rule: '8.2.1' });

    const line = page.locator('[data-refused]');
    await expect(line).toBeVisible();
    await expect(line).toContainText(error.message);
    await expect(line.locator('.pf-rule')).toHaveText('8.2.1');
    await expect(line).not.toHaveAttribute('data-unreached', /.*/);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(board).toHaveAttribute('data-modal', '');
    await expect(tool).toHaveCount(1);
    await expect(tool).toBeEnabled();
    await expect(board.locator('[data-end] .cp-end')).toHaveCount(0);
    expect((await served(page, id)).sequence, 'un refus n\'écrit aucun rang').toBe(start.sequence);
    expect(sent.advance).toEqual([]);
    await capture(page, FOLDER, 'refused-setup');
});

test('main-phase : /concede sans réponse, la fenêtre se ferme, la ligne dit la panne, le bouton se rallume', async ({ page }) => {
    let aborted = 0;
    await page.route('**/api/sessions/*/concede', async (route) => {
        aborted += 1;
        await route.abort();
    });
    const { id, start, sent, board, tool, dialog } = await open(page, 'cyberpunk-turn', 'main-phase');
    const texts = await board.evaluate((root) => JSON.parse(root.dataset.texts));
    await tool.click();
    await dialog.locator('[data-concede-confirm]').click();

    const line = page.locator('[data-refused]');
    await expect(line).toBeVisible();
    await expect(line).toHaveAttribute('data-unreached', 'true');
    await expect(line).toContainText(texts['board.unreached']);
    await expect(line.locator('[data-resume]'), 'une demande au siège : aucune lecture arrêtée').toHaveCount(0);
    await expect(board).toHaveAttribute('data-modal', '');
    await expect(tool).toBeEnabled();
    await expect(board.locator('[data-end] .cp-end')).toHaveCount(0);
    expect(aborted).toBe(1);
    expect(sent.concede).toEqual([null]);
    expect((await served(page, id)).sequence).toBe(start.sequence);
    await capture(page, FOLDER, 'unreached');
});
