/*
 * LE REFUS (cyberpunk E9/5.13, la séquence B9 de `cp-anim-kit.html`). Un scénario, sur le point `refused` de la partie
 * de test du plateau `cyberpunk-board` (fiche E9/4.1) : tour 1, rang 15 de la partie (0 de sa copie), la demande
 * `main_phase` au siège 0, Corpo Security jouée, aucun €$ payable. Augmented Negotiators (`s0-m04`, coût 3) est en
 * main et N'EST PAS OFFERTE : `legalActions` ne sert que `pass_turn`.
 *
 * Aucun geste du joueur ne peut donc envoyer `play_unit:s0-m04` : le menu ne liste que les offres servies (contrat de
 * la 5.4) et celui de la carte n'a que « Info », ce que le scénario vérifie d'abord. L'envoi passe par le CANAL DE LA
 * PAGE : le joueur presse le seul bouton servi (« Passer le tour »), la page envoie par sa fonction d'envoi
 * (`send()` → `sendAction()` → `POST /action {seq, actionId}`), et le scénario réécrit en route l'identifiant de ce
 * seul envoi en `play_unit:s0-m04` — le rang reste celui que la page a peint. La réponse n'est pas touchée : c'est
 * celle du serveur, `422`, que la page lit et peint. UN SEUL refus est joué.
 *
 * Puis l'écran est celui de l'état servi : la bulle et la marque retirées, les zones repeintes à l'identique, aucun
 * rang écrit, aucun `/advance`, le bouton servi rendu ; le joueur rejoue (« Passer le tour », accepté).
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.13-captures';
const REFUSED = 'play_unit:s0-m04';
const ZONES = ['[data-mat="p1"]', '[data-mat="p2"]', '[data-k="p1-hand"]', '[data-k="p2-hand"]', '[data-gigs-band]',
    '[data-k="turnbar"]', '[data-ask]'];

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

const zonesOf = (page) => page.evaluate((selectors) => selectors
    .map((selector) => document.querySelector(selector)?.innerHTML ?? null), ZONES);

async function menuLabels(page, locator) {
    await locator.click({ button: 'right' });
    const labels = await page.locator('.cp-menu .cp-menu__item').evaluateAll((items) => items
        .map((item) => item.dataset.act));
    await page.keyboard.press('Escape');
    await expect(page.locator('.cp-menu')).toHaveCount(0);

    return labels;
}

test('refused : le 422 de la règle affiché mot pour mot, puis l\'état servi, et le joueur rejoue', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-board', 'refused');
    const start = await served(page, id);
    // La copie du point est au rang 0 de sa session (le rang 15 de la partie enregistrée).
    const seq = start.sequence;
    expect(start.projection.turn).toBe(1);
    expect(start.projection.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    expect(start.projection.legalActions.map((one) => one.id)).toEqual(['pass_turn']);

    const actions = [];
    const advanced = [];
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            actions.push(request.postDataJSON());
        }
        if (request.url().includes(`/api/sessions/${id}/advance`)) {
            advanced.push(request.postDataJSON());
        }
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await expect(board).toHaveAttribute('data-sequence', String(seq));
    expect(advanced, 'une demande au siège 0 : la page n\'avance pas').toEqual([]);

    // La carte refusée est en main, et son menu n'offre que « Info » : l'écran ne peut pas l'envoyer de lui-même.
    const card = board.locator('[data-k="p1-hand"] .cp-card[data-id="s0-m04"]');
    await expect(card).toBeVisible();
    expect(await menuLabels(page, card)).toEqual(['#info']);
    const before = await zonesOf(page);
    await capture(page, FOLDER, 'refused-before');

    // Le seul envoi de la page, réécrit en route : son rang gardé, l'identifiant de la carte non offerte.
    await page.route(`**/api/sessions/${id}/action`, async (route) => {
        const sent = route.request().postDataJSON();
        await route.continue({ postData: JSON.stringify({ seq: sent.seq, actionId: REFUSED }) });
    }, { times: 1 });
    const answered = page.waitForResponse((response) => response.url().includes(`/api/sessions/${id}/action`));
    const button = board.locator('[data-ask] [data-action="pass_turn"]');
    await button.click();
    const response = await answered;
    expect(actions[0], 'la page envoie ce qu\'elle a peint').toEqual({ seq, actionId: 'pass_turn' });
    expect(response.request().postDataJSON()).toEqual({ seq, actionId: REFUSED });
    expect(response.status()).toBe(422);
    const body = await response.json();
    expect(body).toMatchObject({ success: false, error: { code: 'not_offered', rule: '11.1.2' } });
    // E9/5.42 : le siège par son nom servi, jamais par son numéro.
    expect(body.error.message).toMatch(/^Missing 3 €\$: Augmented Negotiators costs 3, .+ has 0 €\$ payable\. A cost is paid in full\.$/);
    expect(body.error.message).not.toMatch(/\bseat \d/);
    const shown = `${body.error.message} ${body.error.rule}`;

    // B9 : la pièce qui a envoyé secoue sous la marque du refus, la bulle redit le refus servi ; la ligne le garde.
    const bubble = page.locator('.ca-bubble');
    await expect(bubble).toBeVisible();
    await expect(bubble).toHaveAttribute('role', 'alert');
    await expect(bubble).toHaveText(shown);
    await expect(bubble.locator('.pf-rule')).toHaveText(body.error.rule);
    await expect(board.locator('.ca-refused')).toHaveCount(1);
    const line = board.locator('[data-refused]');
    await expect(line).toBeVisible();
    await expect(line).toHaveText(shown);
    // E9/5.22 (ADR 0787) : le refus n'est annoncé qu'une fois — la bulle du kit le dit, la ligne ne le redit pas.
    await expect(line).not.toHaveAttribute('role');
    expect(await page.evaluate(() => [...document.querySelectorAll('[role="alert"]')]
        .filter((one) => !one.hidden && one.checkVisibility()).map((one) => one.className)), 'une seule annonce')
        .toEqual(['ca-bubble']);
    await capture(page, FOLDER, 'refused-bubble');
    await capture(page, '5.22-captures', '05-refused-once');

    // L'état servi : rien n'a été écrit, la page a relu `/state` et repeint les mêmes zones, sans marque ni bulle.
    await expect(bubble).toHaveCount(0, { timeout: 10000 });
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(board.locator('.ca-refused')).toHaveCount(0);
    expect((await served(page, id)).sequence, 'un refus n\'écrit aucun rang').toBe(seq);
    await expect(board).toHaveAttribute('data-sequence', String(seq));
    expect(await zonesOf(page), 'les zones repeintes à l\'identique').toEqual(before);
    expect(advanced, 'le lecteur de pas reste sur la même demande').toEqual([]);
    await expect(card).toBeVisible();
    await expect(line).toHaveText(shown);
    await expect(button).toBeEnabled();
    await capture(page, FOLDER, 'refused-served');

    // Le joueur rejoue : le bouton servi part tel quel, accepté, et la ligne du refus se retire.
    const replayed = page.waitForResponse((one) => one.url().includes(`/api/sessions/${id}/action`));
    await button.click();
    expect((await replayed).status()).toBe(200);
    expect(actions[1]).toEqual({ seq, actionId: 'pass_turn' });
    await expect(line).toBeHidden();
});
