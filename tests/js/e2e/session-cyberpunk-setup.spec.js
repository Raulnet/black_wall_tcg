/*
 * LA MISE EN PLACE À L'ÉCRAN (cyberpunk E9/5.1, B1) : un scénario par point de `cyberpunk-setup`, chacun parti de la
 * copie de SON worker (`_cyberpunk-fixture.js`), au compte `player` (le siège 0, humain).
 *
 * Les deux décisions du siège humain se jouent À L'ÉCRAN : un clic sur un bouton que la page a peint depuis
 * `legalActions` (son libellé servi, dans l'ordre servi) envoie `POST /action {seq, actionId}`, puis la page relit
 * `/state` et repeint. Elle n'appelle JAMAIS `/advance` (la 5.2) : après une décision, la partie attend un pas imposé
 * ou celui du CPU, et chaque scénario s'arrête là — le point suivant est celui de la fixture, pas un rang joué ici.
 *
 * Un refus du serveur s'affiche tel qu'il l'a écrit ; le mouvement réduit garde la fenêtre et retire les trajets.
 * Une capture par état montré, dans `docs/tasks/cyberpunk/E9-plateau/5.1-captures/`, pour être comparée à B1.
 */

import { expect, test } from '@playwright/test';

import { openPoint } from './_cyberpunk-fixture.js';

test.describe.configure({ mode: 'parallel' });

const CAPTURES = '../../docs/tasks/cyberpunk/E9-plateau/5.1-captures';

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page, point) {
    const id = await openPoint(page, 'cyberpunk-setup', point);
    const advanced = [];
    page.on('request', (request) => {
        if (request.url().includes('/advance')) {
            advanced.push(request.url());
        }
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true');
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, board, advanced, data: await served(page, id) };
}

/** Le clic sur une offre, puis la page repeinte au rang suivant. */
async function answer(page, board, button, sequence) {
    await button.click();
    await expect(board).toHaveAttribute('data-sequence', String(sequence + 1));
    await expect(board).toHaveAttribute('data-painted', 'true');
}

async function capture(page, name) {
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
}

test('first-or-second : « Jouer premier » est envoyé tel que servi, la page repeint la réponse', async ({ page }) => {
    const { id, board, data, advanced } = await open(page, 'first-or-second');
    const offer = data.projection.legalActions;
    const buttons = board.locator('.cp-ask [data-action]');
    await expect(buttons).toHaveCount(offer.length);
    for (const [i, action] of offer.entries()) {
        await expect(buttons.nth(i)).toHaveAttribute('data-action', action.id);
        await expect(buttons.nth(i)).toHaveText(action.label);
    }
    await expect(board.locator('[data-modal="mull"].cp-modal')).toBeHidden();
    await capture(page, 'first-or-second');

    const sent = page.waitForRequest((r) => r.url().endsWith(`/api/sessions/${id}/action`) && r.method() === 'POST');
    await answer(page, board, buttons.filter({ hasText: offer[0].label }), data.sequence);
    expect((await sent).postDataJSON()).toEqual({ seq: data.sequence, actionId: offer[0].id });

    const after = await served(page, id);
    expect(after.projection.step).toMatchObject({ kind: 'answer', actionId: 'go_first', seat: 0 });
    await expect(board).toHaveAttribute('data-gesture', 'chosen');
    await expect(board.locator('[data-action]')).toHaveCount(0);
    await expect(board.locator('[data-ask]')).toContainText("Rien n'est demandé");
    await capture(page, 'first-or-second-answered');
    expect(advanced, 'la page n\'appelle jamais /advance (5.2)').toEqual([]);
});

test('mulligan : la main servie dans la fenêtre, « Garder sa main » envoyé, l\'attente de l\'adversaire', async ({ page }) => {
    const { id, board, data, advanced } = await open(page, 'mulligan');
    const hand = data.projection.state.seats[0].zones.hand.map((card) => card.id);
    await expect(board).toHaveAttribute('data-modal', 'mull');
    const box = board.locator('.cp-modal[data-modal="mull"]');
    await expect(box).toBeVisible();
    await expect(box.locator('.cp-card.cp-card--l')).toHaveCount(hand.length);
    expect(await box.locator('.cp-card').evaluateAll((cards) => cards.map((c) => c.dataset.id))).toEqual(hand);
    expect(await box.locator('.cp-landing').count(), 'chaque carte a fini son vol').toBe(0);
    const offer = data.projection.legalActions;
    expect(await box.locator('[data-action]').evaluateAll((b) => b.map((one) => one.dataset.action)))
        .toEqual(offer.map((action) => action.id));
    await capture(page, 'mulligan-window');

    const keep = offer.find((action) => action.id === 'keep_hand');
    const sent = page.waitForRequest((r) => r.url().endsWith(`/api/sessions/${id}/action`) && r.method() === 'POST');
    await answer(page, board, box.getByRole('button', { name: keep.label }), data.sequence);
    expect((await sent).postDataJSON()).toEqual({ seq: data.sequence, actionId: 'keep_hand' });

    const after = await served(page, id);
    expect(after.projection.step).toMatchObject({ kind: 'answer', actionId: 'keep_hand', seat: 0 });
    expect(after.projection.awaiting).toMatchObject({ seat: 1, kind: 'mulligan' });
    await expect(board).toHaveAttribute('data-modal', '');
    await expect(box).toBeHidden();
    await expect(board.locator('[data-wait="mulligan"]'))
        .toHaveText(`En attente de l'adversaire · ${after.projection.awaiting.label}`);
    await expect(board.locator('.cp-hand > .cp-hcard > .cp-card')).toHaveCount(after.projection.board.seats[0].counts.hand);
    await capture(page, 'mulligan-kept-waiting');
    expect(advanced, 'la page n\'appelle jamais /advance (5.2)').toEqual([]);
});

test('mulligan : « Mulligan » est envoyé, la main rendue au deck se repeint telle que servie', async ({ page }) => {
    const { id, board, data, advanced } = await open(page, 'mulligan');
    const redo = data.projection.legalActions.find((action) => action.id === 'use_mulligan');
    const box = board.locator('.cp-modal[data-modal="mull"]');
    await answer(page, board, box.getByRole('button', { name: redo.label }), data.sequence);

    const after = await served(page, id);
    expect(after.projection.step).toMatchObject({ kind: 'answer', actionId: 'use_mulligan', seat: 0 });
    await expect(board).toHaveAttribute('data-gesture', 'returned');
    await expect(box).toBeHidden();
    await expect(board.locator('.cp-hand > .cp-hcard')).toHaveCount(after.projection.board.seats[0].counts.hand);
    await expect(board.locator('[data-k="p1-deck"] .cp-count'))
        .toHaveText(String(after.projection.board.seats[0].counts.deck));
    await capture(page, 'mulligan-returned');
    expect(advanced, 'la page n\'appelle jamais /advance (5.2)').toEqual([]);
});

test('first-turn : aucune question, aucun bouton, le tour 1 peint', async ({ page }) => {
    const { board, data, advanced } = await open(page, 'first-turn');
    expect(data.projection.awaiting).toBeNull();
    await expect(board.locator('[data-action]')).toHaveCount(0);
    await expect(board).toHaveAttribute('data-modal', '');
    await expect(board.locator('.cp-turnbar__n')).toHaveText(`TOUR ${data.projection.turn}`);
    await expect(board).toHaveAttribute('data-gesture', '');
    await capture(page, 'first-turn');
    expect(advanced, 'la page n\'appelle jamais /advance (5.2)').toEqual([]);
});

test('un refus du serveur s\'affiche tel qu\'il l\'a écrit', async ({ page }) => {
    const { id, board, data, advanced } = await open(page, 'first-or-second');
    // Un autre onglet a déjà répondu : le rang que la page a peint est périmé.
    const first = data.projection.legalActions[0].id;
    expect((await page.request.post(`/api/sessions/${id}/action`, { data: { seq: data.sequence, actionId: first } }))
        .status()).toBe(200);
    await board.locator('.cp-ask [data-action]').first().click();
    const line = board.locator('[data-refused]');
    await expect(line).toBeVisible();
    const again = await page.request.post(`/api/sessions/${id}/action`, { data: { seq: data.sequence, actionId: first } });
    expect(again.status()).toBe(409);
    await expect(line).toHaveText((await again.json()).error.message);
    await expect(board).toHaveAttribute('data-sequence', String(data.sequence + 1));
    await capture(page, 'refused');
    expect(advanced, 'la page n\'appelle jamais /advance (5.2)').toEqual([]);
});

test('mouvement réduit : la fenêtre du mulligan s\'ouvre sans trajet, l\'information reste', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const { board, advanced } = await open(page, 'mulligan');
    expect(await board.evaluate((el) => getComputedStyle(el).getPropertyValue('--ca-reduced').trim())).toBe('1');
    await expect(board.locator('.cp-modal[data-modal="mull"]')).toBeVisible();
    await expect(board.locator('.cp-landing')).toHaveCount(0);
    await expect(page.locator('.ca-ghost')).toHaveCount(0);
    expect(advanced, 'la page n\'appelle jamais /advance (5.2)').toEqual([]);
});
