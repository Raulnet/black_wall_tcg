/*
 * BLOQUER (cyberpunk E9/5.28, règles 9.9, 9.9.1, 11.28 ; ligne 4.2.3 ; séquences B7 et B15 de `cp-anim-scenes.js` ; ADR
 * 0828, 0840, 0845, 0846). Le point de test est `block` de `cyberpunk-effects` (fiche E9/4.1) — tour 4, Secondhand
 * Bombus attaque le Gig area du siège 0 : la demande `react` posée au siège 0, deux offres, `block:s0-m04` (Augmented
 * Negotiators, ready, 4 power, équipée de Zetatech Faceplate) et `end_react_step`. La fenêtre habille l'offre `block`
 * (la vignette, « Bloquer · Augmented Negotiators », ce qui la distingue), « Clore le React Step » restant la dernière
 * entrée sur Entrée. Le scénario ne joue QUE la réponse que la partie enregistrée a jouée, `block:s0-m04` ; l'état
 * suivant est celui que la partie attend : l'Unit dépensée, cible de l'attaque, le pas servi `blocked`, ses deux effets
 * en attente ; le geste (dépense, flèche retirée puis redirigée, « CIBLE · BLOCKER ») se joue, puis la fenêtre revient
 * pour la demande suivante (`order_effects`, le point `effect-order`).
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.28-captures';
const CHOSEN = 'block:s0-m04';

async function served(page, id, sequence = null) {
    const query = sequence === null ? '' : `?sequence=${sequence}`;
    const response = await page.request.get(`/api/sessions/${id}/state${query}`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

/** Où pointe la flèche tracée : la tête (x2, y2) en coordonnées de la page, et le centre de la carte visée. */
function arrowHits(id) {
    const head = document.querySelector('.ca-layer .ca-arrow polygon');
    const card = document.querySelector(`[data-k="play"] .cp-card[data-id="${id}"]`);
    if (!head || !card) {
        return null;
    }
    const [x, y] = head.getAttribute('points').split(' ').map(Number);
    const svg = head.ownerSVGElement.getBoundingClientRect();
    const box = card.getBoundingClientRect();

    return Math.abs(svg.left + x - (box.left + box.width / 2)) < 2 && svg.top + y > box.top - 10
        && svg.top + y < box.bottom + 10;
}

test('block : la fenêtre habille {Blocker}, la réponse enregistrée redirige l\'attaque sur l\'Unit', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-effects', 'block');
    const start = await served(page, id);
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'react', rule: '9.7' });
    expect(before.legalActions.map((one) => one.id)).toEqual([CHOSEN, 'end_react_step']);
    expect(before.state.attack).toMatchObject({ attacker: 's1-m01', target: null, step: 'react' });
    const sent = [];
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.push(request.postDataJSON());
        }
    });
    await page.addInitScript(() => {
        window.cpGestures = [];
        window.cpMarks = [];
        document.addEventListener('DOMContentLoaded', () => {
            const el = document.querySelector('[data-cyberpunk-board]');
            new MutationObserver(() => window.cpGestures.push(el.dataset.gesture))
                .observe(el, { attributes: true, attributeFilter: ['data-gesture'] });
            new MutationObserver(() => {
                const text = el.querySelector('.cp-card[data-id="s0-m04"]')?.closest('.cp-spot')
                    ?.querySelector('[data-attack-mark="target"]')?.textContent ?? null;
                if (text !== null && window.cpMarks.at(-1) !== text) {
                    window.cpMarks.push(text);
                }
            }).observe(el, { childList: true, subtree: true, characterData: true });
        });
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    // La fenêtre : la question servie, le duel, l'offre block habillée, « Clore le React Step » en dernier.
    await expect(board).toHaveAttribute('data-modal', 'react', READ);
    const modal = board.locator('[data-trigger]');
    await expect(modal.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'react');
    await expect(modal.locator('[data-trigger-q]')).toHaveText(before.awaiting.question);
    await expect(modal.locator('[data-trigger-duel] .cp-duel__side')).toHaveCount(2);
    const entries = modal.locator('[data-trigger-entry]');
    expect(await entries.evaluateAll((all) => all.map((one) => one.dataset.action)))
        .toEqual(before.legalActions.map((one) => one.id));
    const blocker = modal.locator(`[data-action="${CHOSEN}"]`);
    await expect(blocker.locator('b')).toHaveText(`Bloquer · ${before.cards['augmented-negotiators'].name}`);
    await expect(blocker.locator('small'))
        .toHaveText(`Votre Field · Ready · 4 power · équipée de ${before.cards['zetatech-faceplate'].name}`);
    await expect(blocker.locator('.cp-card')).toHaveCount(1);
    await expect(blocker.locator('kbd')).toHaveCount(0);
    const end = modal.locator('[data-action="end_react_step"]');
    await expect(end).toHaveAttribute('data-trigger-last', '');
    await expect(end.locator('kbd')).toHaveText('Entrée');
    await expect(end).toBeFocused();
    await expect(modal.locator('.cp-card[data-id]:not([data-id=""])')).toHaveCount(0);
    await capture(page, FOLDER, '01-block');
    expect(sent).toHaveLength(0);

    const answered = page.waitForResponse((response) => response.url().includes(`/api/sessions/${id}/action`), READ);
    await blocker.click();
    expect((await answered).status()).toBe(200);
    expect(sent).toEqual([{ seq: start.sequence, actionId: CHOSEN }]);
    await expect(page.locator('[data-refused]')).toBeHidden();

    // L'état suivant est celui que la partie enregistrée attend : l'Unit dépensée devient la cible, ses effets attendent.
    const blocked = (await served(page, id, start.sequence + 1)).projection;
    expect(blocked.step).toMatchObject({ kind: 'answer', request: 'react', actionId: CHOSEN,
        blocked: { unit: 's0-m04', attacker: 's1-m01', from: 's0-gig' } });
    expect(blocked.state.attack).toMatchObject({ attacker: 's1-m01', target: 's0-m04', step: 'react' });
    expect(blocked.board.seats[0].bodies.find((one) => one.id === 's0-m04').state).toBe('spent');
    expect(blocked.effects.queue.map((one) => one.card)).toEqual(['zetatech-faceplate', 'augmented-negotiators']);

    // Le geste s'est joué, puis la fenêtre revient pour l'ordre des deux effets (le point `effect-order`).
    await expect(modal.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'order_effects', READ);
    expect(await page.evaluate(() => window.cpGestures)).toContain('block');
    expect(await page.evaluate(() => window.cpMarks)).toContain('CIBLE · BLOCKER');
    const spot = board.locator('[data-k="play"] .cp-card[data-id="s0-m04"]').locator('xpath=ancestor::*[contains(@class,"cp-spot")][1]');
    await expect(spot).toHaveClass(/is-spent/);
    await expect(spot.locator('[data-attack-mark="target"]')).toHaveCount(1);
    await expect(page.locator('.ca-layer .ca-arrow')).toHaveCount(1);
    expect(await page.evaluate(arrowHits, 's0-m04')).toBe(true);
    await capture(page, FOLDER, '02-la-cible-redirigee');
    expect(sent).toHaveLength(1);
});
