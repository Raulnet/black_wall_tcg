/*
 * CHOISIR UNE CIBLE PARMI DES CARTES (cyberpunk E9/5.32, ligne 6.3, ADR 0828, 0845). Le point de test est
 * `defeat-choice` de `cyberpunk-effects` (fiche E8/4.7) — tour 8, Live with the Aftermath du CPU se résout (« Each
 * player defeats one of their Units ») et la demande `choose_targets` est posée au siège 0 : une carte, trois Units de
 * son field offertes, une offre par carte. La fenêtre montre chaque carte offerte (vignette, nom, ce qui la distingue
 * tel que servi) et le compte demandé ; le scénario ne joue QUE la réponse que la partie enregistrée a jouée,
 * `choose_targets:s0-l3` (Rogue Amendiares), et l'état suivant est celui que la partie attend : la cible liée au rang
 * suivant, puis, les pas imposés avancés par le plateau, Rogue au removed pile.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.32-captures';
const CHOSEN = 'choose_targets:s0-l3';

async function served(page, id, sequence = null) {
    const query = sequence === null ? '' : `?sequence=${sequence}`;
    const response = await page.request.get(`/api/sessions/${id}/state${query}`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

test('defeat-choice : les cartes offertes dans la fenêtre, le compte, la réponse enregistrée', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-effects', 'defeat-choice');
    const start = await served(page, id);
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'choose_targets', rule: '10.31.2',
        effect: { card: 'live-with-the-aftermath', min: 1, max: 1 } });
    expect(before.legalActions.map((one) => one.id))
        .toEqual(['choose_targets:s0-m04', 'choose_targets:s0-m07', CHOSEN]);
    const sent = [];
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.push(request.postDataJSON());
        }
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    // La fenêtre : la source et son texte servi, le compte demandé, une entrée par carte offerte dans l'ordre servi.
    await expect(board).toHaveAttribute('data-modal', 'react', READ);
    const modal = board.locator('[data-trigger]');
    await expect(modal.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'choose_targets');
    await expect(modal.locator('[data-trigger-source] b')).toHaveText('Live with the Aftermath');
    await expect(modal.locator('[data-trigger-text]')).toHaveText(before.awaiting.effect.text);
    await expect(modal.locator('[data-target-count]')).toHaveText('Choisissez 1 carte.');
    const entries = modal.locator('[data-trigger-entry]');
    expect(await entries.evaluateAll((all) => all.map((one) => one.dataset.action)))
        .toEqual(before.legalActions.map((one) => one.id));
    const name = (key) => before.cards[before.state.seats[0].zones.field.find((c) => c.id === key).card].name;
    const body = (key) => before.board.seats[0].bodies.find((one) => one.id === key);
    for (const key of ['s0-m04', 's0-m07', 's0-l3']) {
        const entry = modal.locator(`[data-action="choose_targets:${key}"]`);
        await expect(entry.locator('b')).toHaveText(name(key));
        await expect(entry.locator('.cp-card')).toHaveCount(1);
        await expect(entry.locator('small')).toContainText(`Votre Field · ${body(key).state === 'ready' ? 'Ready'
            : 'Spent'} · ${body(key).power} power`);
    }
    await expect(modal.locator('[data-action="choose_targets:s0-m04"] small')).toContainText('équipée de');
    // Aucune carte de la fenêtre ne double une carte de la table : ni identité, ni focus.
    await expect(modal.locator('.cp-card[data-id]:not([data-id=""])')).toHaveCount(0);
    await expect(entries.first()).toBeFocused();
    await capture(page, FOLDER, '01-defeat-choice');
    expect(sent).toHaveLength(0);

    const answered = page.waitForResponse((response) => response.url().includes(`/api/sessions/${id}/action`), READ);
    await modal.locator(`[data-action="${CHOSEN}"]`).click();
    expect((await answered).status()).toBe(200);

    // L'état suivant est celui que la partie enregistrée attend.
    expect(sent).toHaveLength(1);
    expect(sent[0]).toEqual({ seq: start.sequence, actionId: CHOSEN });
    await expect(page.locator('[data-refused]')).toBeHidden();
    // La réponse lie la cible (rang suivant, rien n'a encore bougé) ; le plateau avance les pas imposés, et la défaite
    // retire Rogue du field — la Legend part au removed pile (5.3.12).
    const bound = (await served(page, id, start.sequence + 1)).projection;
    expect(bound.state.seats[0].zones.field.map((one) => one.id)).toContain('s0-l3');
    await expect.poll(async () => (await served(page, id)).projection.state.seats[0].zones.field
        .map((one) => one.id).includes('s0-l3'), READ).toBe(false);
    expect((await served(page, id)).projection.state.seats[0].zones.removed.map((one) => one.id)).toContain('s0-l3');
    await expect(board.locator('[data-k="p1-field"] [data-id="s0-l3"]')).toHaveCount(0, READ);
    await capture(page, FOLDER, '02-la-cible-vaincue');
});
