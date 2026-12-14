/*
 * ORDONNER LES EFFETS DÉCLENCHÉS ENSEMBLE (cyberpunk E9/5.27, règle 10.12, ligne 6.12 ; ADR 0828, 0845 ; la séquence
 * B15 de `cp-anim-kit.html`). Le point de test est `effect-order` de `cyberpunk-effects` (fiche E9/4.1) — tour 4, le
 * CPU attaque, Augmented Negotiators a bloqué et s'est dépensée : rien ne se résout, Zetatech Faceplate et Augmented
 * Negotiators attendent ensemble, et la demande `order_effects` est posée au siège 0, une offre `resolve_effect` par
 * effet. La fenêtre montre une entrée par effet offert (sa carte, son nom, le texte servi de sa ligne) ; le scénario ne
 * joue QUE la réponse que la partie enregistrée a jouée, `resolve_effect:e2` (Zetatech Faceplate d'abord). L'état
 * suivant est celui que la partie attend : Zetatech Faceplate en cours, Augmented Negotiators seul en attente — la file
 * du milieu le recopie —, puis la demande suivante du même effet (`choose_targets`, le point `gig-target`), que la
 * fenêtre rouvre. Avec deux effets, la demande d'ordre ne revient pas : le dernier n'a plus d'ordre à choisir.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.27-captures';
const CHOSEN = 'resolve_effect:e2';

async function served(page, id, sequence = null) {
    const query = sequence === null ? '' : `?sequence=${sequence}`;
    const response = await page.request.get(`/api/sessions/${id}/state${query}`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

test('effect-order : un effet par entrée, le premier choisi se résout, la file suit, la fenêtre revient', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-effects', 'effect-order');
    const start = await served(page, id);
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'order_effects', rule: '10.12', effect: null });
    expect(before.effects.resolving).toBeNull();
    expect(before.effects.queue.map((one) => [one.effect, one.card]))
        .toEqual([[2, 'zetatech-faceplate'], [3, 'augmented-negotiators']]);
    expect(before.legalActions.map((one) => one.id)).toEqual([CHOSEN, 'resolve_effect:e3']);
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

    // La file : les deux effets en attente, dans l'ordre servi, aucun en cours.
    const items = board.locator('[data-queue] .ca-queue__item');
    await expect(items).toHaveCount(2);
    await expect(items.locator('.ca-queue__src')).toHaveText(['Zetatech Faceplate', 'Augmented Negotiators']);
    await expect(board.locator('[data-queue] .is-now')).toHaveCount(0);

    // La fenêtre : le libellé servi, le nombre d'effets, une entrée par offre servie dans l'ordre servi.
    await expect(board).toHaveAttribute('data-modal', 'react', READ);
    const modal = board.locator('[data-trigger]');
    await expect(modal.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'order_effects');
    await expect(modal.locator('[data-trigger-q]')).toHaveText(before.awaiting.label);
    await expect(modal.locator('[data-order-count]'))
        .toHaveText("2 effets attendent ensemble : choisissez celui qui se résout d'abord.");
    await expect(modal.locator('[data-trigger-source]')).toHaveCount(0);
    const entries = modal.locator('[data-trigger-entry]');
    expect(await entries.evaluateAll((all) => all.map((one) => one.dataset.action)))
        .toEqual(before.legalActions.map((one) => one.id));
    for (const one of before.effects.queue) {
        const entry = modal.locator(`[data-action="resolve_effect:e${one.effect}"]`);
        await expect(entry.locator('b')).toHaveText(before.cards[one.card].name);
        await expect(entry.locator('small')).toHaveText(one.text);
        await expect(entry.locator('.cp-card')).toHaveCount(1);
    }
    await expect(modal.locator('[data-trigger-last]')).toHaveCount(0);
    await expect(modal.locator('.cp-card[data-id]:not([data-id=""])')).toHaveCount(0);
    await expect(entries.first()).toBeFocused();
    await capture(page, FOLDER, '01-effect-order');
    expect(sent).toHaveLength(0);

    const answered = page.waitForResponse((response) => response.url().includes(`/api/sessions/${id}/action`), READ);
    await modal.locator(`[data-action="${CHOSEN}"]`).click();
    expect((await answered).status()).toBe(200);
    expect(sent).toEqual([{ seq: start.sequence, actionId: CHOSEN }]);
    await expect(page.locator('[data-refused]')).toBeHidden();

    // L'état suivant est celui que la partie enregistrée attend : l'effet choisi en cours, l'autre en attente.
    const chosen = (await served(page, id, start.sequence + 1)).projection;
    expect(chosen.effects.resolving).toMatchObject({ effect: 2, card: 'zetatech-faceplate' });
    expect(chosen.effects.queue.map((one) => one.effect)).toEqual([3]);

    // Le plateau avance les pas imposés jusqu'à la demande suivante du même effet : la fenêtre revient, pour elle.
    await expect(modal.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'choose_targets', READ);
    const now = (await served(page, id)).projection;
    expect(now.awaiting).toMatchObject({ seat: 0, kind: 'choose_targets', effect: { card: 'zetatech-faceplate' } });
    // La file suit le choix : Zetatech Faceplate en cours, Augmented Negotiators seul en attente.
    await expect(items).toHaveCount(2);
    await expect(items.nth(0)).toHaveClass(/is-now/);
    await expect(items.locator('.ca-queue__src')).toHaveText(['Zetatech Faceplate', 'Augmented Negotiators']);
    await expect(items.nth(1)).not.toHaveClass(/is-now/);
    await capture(page, FOLDER, '02-la-file-suit');
    expect(sent).toHaveLength(1);
});
