/*
 * SELL FOR TURN (cyberpunk E9/5.5, la première moitié de la séquence B4 de `cp-anim-kit.html`). Le point de test est
 * `sell` de `cyberpunk-board` (fiche 4.1) — rang 13, tour 1, la demande `main_phase` posée au siège 0 —, et le spec ne
 * joue QUE cette action : le menu de Take Control (`s0-m37`), « Sell for Turn », l'envoi `sell_for_turn:s0-m37` par
 * `POST /action {seq, actionId}`, puis la page relit `/state` et joue le geste que le pas servi nomme (`sold`) : la carte
 * va de la main à l'Eddies area, FACE VISIBLE (ADR 0667), le nombre d'Eddies peint est celui que le plateau sert.
 * Le lecteur de pas ne fait rien avancer : la demande suivante est encore `main_phase`, au siège 0.
 *
 * La vente du CPU n'a aucun pas dans une partie de fixture (aucune déclaration ne le fait vendre) : son geste s'éprouve
 * au test unitaire (`session-cyberpunk-sell.test.js`), jamais ici.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

test.describe.configure({ mode: 'parallel' });

const READ = { timeout: 30000 };
const FOLDER = '5.5-captures';
const SOLD = 's0-m37';
const SELL = `sell_for_turn:${SOLD}`;

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page) {
    const id = await openPoint(page, 'cyberpunk-board', 'sell');
    const start = await served(page, id);
    const sent = { actions: [], advanced: [] };
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.actions.push(request.postDataJSON());
        } else if (request.url().includes(`/api/sessions/${id}/advance`)) {
            sent.advanced.push(request.postDataJSON());
        }
    });
    await page.addInitScript(() => {
        window.cpGestures = [];
        document.addEventListener('DOMContentLoaded', () => {
            const el = document.querySelector('[data-cyberpunk-board]');
            new MutationObserver(() => window.cpGestures.push(el.dataset.gesture))
                .observe(el, { attributes: true, attributeFilter: ['data-gesture'] });
        });
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, start, sent, board };
}

const eddiesOf = (projection, seat) => projection.state.seats.find((one) => one.seat === seat).zones.eddies;
// E9/5.19 : la somme lit « prêts / total » servis (`board.seats[].eddies`), plus le seul compte (`counts.eddies`).
const servedEddies = (projection, seat) => projection.board.seats.find((one) => one.seat === seat).eddies;
const countOf = (projection, seat) => servedEddies(projection, seat).ready;

test('sell : « Sell for Turn » choisi dans le menu de Take Control, la carte va aux Eddies face visible', async ({ page }) => {
    const { id, start, sent, board } = await open(page);
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    expect(before.turn).toBe(1);
    const offer = before.legalActions.find((one) => one.id === SELL);
    expect(offer, 'la vente est offerte au point sell').toBeTruthy();
    expect(eddiesOf(before, 0)).toEqual([]);

    // Avant : Take Control en main, l'Eddies area vide et son nombre servi.
    const hand = board.locator(`[data-k="p1-hand"] .cp-card[data-id="${SOLD}"]`);
    const eddies = board.locator('[data-k="p1-eddies"]');
    await expect(hand).toBeVisible();
    await expect(eddies.locator('.cp-spot')).toHaveCount(0);
    await expect(eddies.locator('.cp-eddies__sum b')).toHaveText(String(countOf(before, 0)));
    await expect(eddies.locator('.cp-eddies__sum small')).toHaveText(`/ ${servedEddies(before, 0).total}`);
    await capture(page, FOLDER, 'sell-before');

    await hand.click({ button: 'right' });
    const item = page.locator(`.cp-menu__item[data-act="${SELL}"]`);
    await expect(item.locator('.cp-menu__l')).toHaveText(offer.label);
    await capture(page, FOLDER, 'sell-menu');
    await item.click();

    // Le geste, joué après la réponse du serveur : la carte tenue au centre, sous l'étiquette du gabarit.
    const shown = page.locator('.ca-layer .ca-ghost.ca-shown');
    await expect(shown.locator('.ca-say')).toHaveText('Sell for Turn', READ);
    await expect(shown.locator(`.cp-card[data-id="${SOLD}"]`)).toHaveCount(1);
    await expect(board.locator('[data-k="p1-eddies"] .cp-spot.cp-landing')).toHaveCount(1);
    await capture(page, FOLDER, 'sell-centre');

    await expect.poll(() => sent.actions.length, READ).toBe(1);
    expect(sent.actions).toEqual([{ seq: start.sequence, actionId: SELL }]);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-refused]')).toBeHidden();
    await expect(page.locator('[data-state-error]')).toBeHidden();

    // Ce que le serveur sert après : le pas qui a vendu, la carte face visible aux Eddies, la même demande au siège 0.
    const after = (await served(page, id)).projection;
    expect(after.sequence).toBe(start.sequence + 1);
    expect(after.step).toMatchObject({ kind: 'answer', seat: 0, request: 'main_phase', actionId: SELL, sold: SOLD });
    expect(after.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    expect(eddiesOf(after, 0)).toEqual([expect.objectContaining({ id: SOLD, faceUp: true })]);
    expect(after.legalActions.map((one) => one.id)).not.toContain(SELL);
    expect(after.legalActions.map((one) => one.id)).toContain('play_unit:s0-m01');

    // Ce que l'écran peint : le geste nommé par le pas, puis l'état servi.
    expect(await page.evaluate(() => window.cpGestures)).toContain('sell');
    await expect(board).toHaveAttribute('data-sequence', String(after.sequence));
    await expect(board.locator(`[data-k="p1-hand"] .cp-card[data-id="${SOLD}"]`)).toHaveCount(0);
    const sold = eddies.locator(`.cp-spot > .cp-card[data-id="${SOLD}"]`);
    await expect(sold).toBeVisible();
    await expect(eddies.locator('.cp-back')).toHaveCount(0);
    await expect(eddies.locator('.cp-landing')).toHaveCount(0);
    await expect(eddies.locator('.cp-eddies__sum b')).toHaveText(String(countOf(after, 0)));
    await expect(eddies.locator('.cp-eddies__sum small')).toHaveText(`/ ${servedEddies(after, 0).total}`);
    await expect(page.locator('.ca-layer .ca-ghost')).toHaveCount(0);
    expect(sent.advanced, 'une demande au siège 0 : rien à avancer').toEqual([]);
    await capture(page, FOLDER, 'sell-after');

    // La demande suivante : « Jouer » Corpo Security est offert, la vente ne l'est plus.
    await board.locator('[data-k="p1-hand"] .cp-card[data-id="s0-m01"]').click({ button: 'right' });
    await expect(page.locator('.cp-menu__item[data-act="play_unit:s0-m01"]')).toBeVisible();
    await page.keyboard.press('Escape');
    expect(sent.actions, 'une seule action envoyée').toHaveLength(1);
});
