/*
 * LA FILE DES EFFETS ET LA FENÊTRE DES DÉCLENCHEMENTS (cyberpunk E9/5.26, ADR 0828, 0840 ; la séquence B15 de
 * `cp-anim-kit.html`). Le point de test est `gig-target` de `cyberpunk-effects` (fiche E9/4.1) — tour 4, le CPU attaque,
 * Augmented Negotiators a bloqué : Zetatech Faceplate se résout, Augmented Negotiators attend, et la demande
 * `choose_targets` (« adjust a Gig by up to 1 ») est posée au siège 0, quatre dés offerts. Elle s'ouvre dans la
 * fenêtre — la carte source et son texte, une entrée par offre servie, chacune son dé depuis E9/5.33 —, et le scénario
 * ne joue QUE la réponse que la partie enregistrée a jouée, `choose_targets:s0-d4`.
 * L'état suivant est celui du point `gig-adjust` : la demande `choose_number`, que la fenêtre rouvre.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.26-captures';
const CHOSEN = 'choose_targets:s0-d4';

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page) {
    const id = await openPoint(page, 'cyberpunk-effects', 'gig-target');
    const start = await served(page, id);
    const sent = [];
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.push(request.postDataJSON());
        }
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, start, sent, board };
}

test('gig-target : la file, l\'effet en cours, et la demande choose_targets répondue dans la fenêtre', async ({ page }) => {
    const { id, start, sent, board } = await open(page);
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'choose_targets', rule: '10.31.2' });
    expect(before.effects.resolving).toMatchObject({ effect: 2, card: 'zetatech-faceplate' });
    expect(before.effects.queue.map((one) => one.card)).toEqual(['augmented-negotiators']);

    // La file : l'effet en cours d'abord (`is-now`), puis celui qui attend, chacun le texte servi de sa ligne.
    const queue = board.locator('[data-queue]');
    await expect(queue).toBeVisible();
    const items = queue.locator('.ca-queue__item');
    await expect(items).toHaveCount(2);
    await expect(items.nth(0)).toHaveClass(/is-now/);
    await expect(items.nth(0).locator('.ca-queue__src')).toHaveText('Zetatech Faceplate');
    await expect(items.nth(0).locator('[data-queue-text]')).toHaveText(before.effects.resolving.text);
    await expect(items.nth(1).locator('.ca-queue__src')).toHaveText('Augmented Negotiators');
    await expect(items.nth(1).locator('[data-queue-text]')).toHaveText(before.effects.queue[0].text);
    // Sur la table, la source qui attend porte « EN ATTENTE » (B15, 5.8.5).
    await expect(board.locator('[data-k="p1-field"] .cp-mark--wait')).toHaveText(['EN ATTENTE']);

    // La fenêtre : ouverte, la source et le texte servi de l'instruction, une entrée par dé offert, le focus dedans.
    await expect(board).toHaveAttribute('data-modal', 'react', READ);
    const modal = board.locator('[data-trigger]');
    await expect(modal.locator('[role="dialog"]')).toHaveAttribute('aria-modal', 'true');
    await expect(modal.locator('[data-trigger-q]')).toHaveText(before.awaiting.label);
    await expect(modal.locator('[data-trigger-source] b')).toHaveText('Zetatech Faceplate');
    await expect(modal.locator('[data-trigger-text]')).toHaveText(before.awaiting.effect.text);
    const entries = modal.locator('[data-trigger-entry]');
    expect(await entries.evaluateAll((all) => all.map((one) => one.dataset.action)))
        .toEqual(before.legalActions.map((one) => one.id));
    await expect(entries.first()).toBeFocused();
    // E9/5.33 : les dés ont leur rendu (`session-cyberpunk-gig-target.spec.js`) ; le cadre reste celui-ci.
    await expect(modal.locator(`[data-action="${CHOSEN}"] b`)).toContainText('d4');
    await expect(modal.locator(`[data-action="${CHOSEN}"] small`)).toContainText('Gig area');
    // La boîte du bas dit de répondre dans la fenêtre, sans bouton.
    await expect(board.locator('[data-ask] [data-trigger-ask]')).toContainText('Répondez dans la fenêtre.');
    await expect(board.locator('[data-ask] [data-action]')).toHaveCount(0);
    await capture(page, FOLDER, '01-gig-target');

    // Le clavier : Tab tourne dans la fenêtre, Échap ne répond à rien et ne la ferme pas.
    await page.keyboard.press('Shift+Tab');
    await expect(entries.last()).toBeFocused();
    await page.keyboard.press('Tab');
    await expect(entries.first()).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(board).toHaveAttribute('data-modal', 'react');
    expect(sent).toHaveLength(0);

    // Fenêtre ouverte, le plateau ne répond plus : un clic droit sur une carte, un dé ou le bandeau n'ouvre aucun menu,
    // et le focus, qu'un tour complet de Tab promène, ne sort jamais de la fenêtre.
    const inside = () => page.evaluate(() => Boolean(document.activeElement?.closest('[data-trigger]')));
    for (const target of [board.locator('.cp-card[data-id]').first(), board.locator('.cp-die[data-die]').first(),
        board.locator('[data-k="turnbar"]'), board.locator('[data-k="p1-legends"] [data-place]').first()]) {
        await target.click({ button: 'right', force: true });
        await expect(page.locator('.cp-menu')).toHaveCount(0);
        expect(await inside(), 'le focus reste dans la fenêtre').toBe(true);
    }
    for (let i = 0; i <= await entries.count(); i += 1) {
        await page.keyboard.press('Tab');
        expect(await inside(), 'Tab ne sort pas de la fenêtre').toBe(true);
    }
    await expect(board).toHaveAttribute('data-modal', 'react');
    expect(sent).toHaveLength(0);

    await modal.locator(`[data-action="${CHOSEN}"]`).click();

    // L'état suivant est celui que la partie enregistrée attend (`gig-adjust`) : la fenêtre revient pour choose_number.
    await expect(board.locator('[data-trigger] [data-trigger-box]'))
        .toHaveAttribute('data-trigger-kind', 'choose_number', READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(board).toHaveAttribute('data-modal', 'react');
    expect(sent).toEqual([{ seq: start.sequence, actionId: CHOSEN }]);
    const after = (await served(page, id)).projection;
    expect(after.awaiting).toMatchObject({ seat: 0, kind: 'choose_number' });
    expect(after.awaiting.effect).toMatchObject({ card: 'zetatech-faceplate', line: 1 });
    await expect(board).toHaveAttribute('data-sequence', String(after.sequence));
    // E9/5.34 : la demande revient dans la fenêtre d'ajustement — « Annuler » porte `n0`, « OK » le nombre montré.
    expect(after.legalActions.map((one) => one.id)).toContain('choose_number:n0');
    await expect(board.locator('[data-trigger] [data-adjust="s0-d4"]')).toBeVisible();
    await expect(board.locator('[data-trigger] [data-adjust-cancel]')).toHaveAttribute('data-action',
        'choose_number:n0');
    await expect(board.locator('[data-trigger] [data-adjust-ok]')).toBeFocused();
    await expect(page.locator('[data-refused]')).toBeHidden();
    await capture(page, FOLDER, '02-la-fenetre-revient');
});
