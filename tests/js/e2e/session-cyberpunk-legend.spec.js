/*
 * UNE LEGEND AU FIELD, ET {GO SOLO} (cyberpunk E9/5.38, séquence B13). Les points de test sont `go-solo`, puis `removed`,
 * de `cyberpunk-effects` :
 *
 *   - `go-solo` (tour 7, `main_phase` au siège 0) : une seule offre `go_solo:s0-l3`, Rogue Amendiares face visible dans
 *     le Legends area, « Go Solo » à 7 €$ au menu de sa carte. Envoyée, la Legend paie, part de sa place, arrive au
 *     field ready avec LAG et le badge servi « GO SOLO · PEUT ATTAQUER », et sa place du Legends area dit
 *     « sur le field · Go Solo » ; la partie enregistrée l'attaque ensuite (`attack:s0-l3,s1-gig` offert) ;
 *   - `removed` : depuis `defeat-choice` (tour 8, la `choose_targets` de Live with the Aftermath posée au siège 0), la
 *     réponse enregistrée `choose_targets:s0-l3` part de la fenêtre ; l'instruction `defeat` envoie Rogue au Removed
 *     from game (B13 : le tampon, puis la pile hors du jeu qui compte +1) et la page lit les pas jusqu'au roll in du
 *     tour 9 — l'état du point `removed`.
 *
 * `play_legend` n'est offert à aucun point des parties de fixture : son geste est éprouvé par
 * `tests/js/unit/session-cyberpunk-legend.test.js`.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const LONG = { timeout: 90000 };
const FOLDER = '5.38-captures';
const ROGUE = 's0-l3';
const SOLO = `go_solo:${ROGUE}`;
const CHOSEN = `choose_targets:${ROGUE}`;

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page, point) {
    const id = await openPoint(page, 'cyberpunk-effects', point);
    const start = await served(page, id);
    const sent = [];
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.push(request.postDataJSON());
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

const inArea = (board, area) => board.locator(`[data-k="p1-${area}"] .cp-card[data-id="${ROGUE}"]`);
const spotOf = (card) => card.locator('xpath=ancestor::*[contains(@class,"cp-spot")][1]');
const away = (board) => board.locator(`[data-k="p1-legends"] [data-legend-away="${ROGUE}"] .cp-pile__empty`);

test('go-solo : le menu envoie {Go Solo}, la Legend arrive au field ready, LAG et son badge, sa place le dit', async ({ page }) => {
    const { id, start, sent, board } = await open(page, 'go-solo');
    expect(start.projection.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    const offer = start.projection.legalActions.find((one) => one.id === SOLO);
    expect(offer).toMatchObject({ kind: 'go_solo', label: 'Go Solo', rule: '11.29.1', designates: [ROGUE], cost: 7 });
    expect(start.projection.legalActions.some((one) => one.kind === 'play_legend')).toBe(false);
    await expect(inArea(board, 'legends')).toBeVisible();
    await expect(away(board)).toHaveCount(0);
    await capture(page, FOLDER, '01-avant');

    await inArea(board, 'legends').click({ button: 'right' });
    const item = page.locator(`.cp-menu__item[data-act="${SOLO}"]`);
    await expect(item).toHaveCount(1);
    await expect(item.locator('.cp-menu__l')).toContainText('Go Solo');
    await expect(item.locator('.cp-menu__cost')).toHaveText('7 €$');
    await capture(page, FOLDER, '02-menu');
    await item.click();

    await expect.poll(() => sent.length, READ).toBe(1);
    expect(sent[0]).toEqual({ seq: start.sequence, actionId: SOLO });
    await expect(inArea(board, 'field')).toBeVisible(READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    const after = (await served(page, id)).projection;
    expect(after.step).toMatchObject({ kind: 'answer', seat: 0, actionId: SOLO,
        played: { card: ROGUE, zone: 'field', state: 'ready', lag: true, holder: null } });
    const body = after.board.seats[0].bodies.find((one) => one.id === ROGUE);
    expect(body).toMatchObject({ zone: 'field', state: 'ready', lag: true, cannotAttack: null,
        goSolo: { text: 'GO SOLO · PEUT ATTAQUER', rule: '11.29.1' } });
    expect(after.board.seats[0].legendsAway).toEqual([{ card: ROGUE, zone: 'field', text: 'sur le field · Go Solo' }]);
    expect(after.legalActions.map((one) => one.id), 'la partie enregistrée l’attaque ensuite')
        .toContain(`attack:${ROGUE},s1-gig`);

    await expect(inArea(board, 'legends')).toHaveCount(0);
    await expect(spotOf(inArea(board, 'field'))).not.toHaveClass(/is-spent/);
    await expect(spotOf(inArea(board, 'field')).locator('.cp-mark--lag')).toBeVisible();
    await expect(spotOf(inArea(board, 'field')).locator('.cp-mark--solo')).toHaveText('GO SOLO · PEUT ATTAQUER');
    await expect(away(board)).toHaveText('sur le field · Go Solo');
    await expect.poll(() => page.evaluate(() => window.cpGestures), READ).toContain('legend');
    await expect(page.locator('.ca-layer .ca-ghost')).toHaveCount(0, READ);
    await expect(page.locator('[data-refused]')).toBeHidden();
    await capture(page, FOLDER, '03-apres');
    expect(sent.map((one) => one.actionId)).toEqual([SOLO]);
});

test('removed : vaincue par un effet, la Legend jouée par {Go Solo} va au Removed from game', async ({ page }) => {
    const { id, start, sent, board } = await open(page, 'defeat-choice');
    expect(start.projection.awaiting).toMatchObject({ seat: 0, kind: 'choose_targets' });
    expect(start.projection.board.seats[0].legendsAway).toEqual([{ card: ROGUE, zone: 'field', text: 'sur le field' }]);
    await expect(inArea(board, 'field')).toBeVisible();
    await expect(spotOf(inArea(board, 'field')).locator('.cp-mark--solo')).toHaveCount(0);
    await expect(away(board)).toHaveText('sur le field');
    await expect(board.locator('[data-removed="p1"] .cp-bd__tool-key')).toHaveText('0');
    const modal = board.locator('[data-trigger]');
    await expect(modal.locator(`[data-action="${CHOSEN}"]`)).toBeVisible(READ);
    await capture(page, FOLDER, '04-la-demande');
    await modal.locator(`[data-action="${CHOSEN}"]`).click();

    await expect.poll(() => sent.length, READ).toBe(1);
    expect(sent[0]).toEqual({ seq: start.sequence, actionId: CHOSEN });
    await expect.poll(async () => (await served(page, id)).projection.awaiting?.kind ?? null, LONG).toBe('roll_in');
    const end = (await served(page, id)).projection;
    await expect(board).toHaveAttribute('data-sequence', String(end.sequence), LONG);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    // L'état du point `removed` de la partie enregistrée.
    expect(end).toMatchObject({ turn: 9, activeSeat: 0, awaiting: { seat: 0, kind: 'roll_in' } });
    expect(end.state.seats[0].zones.removed.map((one) => one.id)).toEqual([ROGUE]);
    expect(end.board.seats[0].legendsAway).toEqual([{ card: ROGUE, zone: 'removed', text: 'hors du jeu' }]);
    expect(await page.evaluate(() => window.cpGestures)).toContain('defeat');

    await expect(inArea(board, 'field')).toHaveCount(0);
    await expect(board.locator('[data-removed="p1"] .cp-bd__tool-key')).toHaveText('1');
    await expect(board.locator('[data-removed="p1"]')).toHaveAttribute('aria-label', /\(1\)/);
    await expect(away(board)).toHaveText('hors du jeu');
    await expect(page.locator('[data-refused]')).toBeHidden();
    await capture(page, FOLDER, '05-hors-du-jeu');
    expect(sent.map((one) => one.actionId)).toEqual([CHOSEN]);
});
