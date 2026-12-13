/*
 * JOUER UN GEAR (cyberpunk E9/5.8, la séquence B5 de `cp-anim-kit.html`, sa première moitié, le chemin du menu). Le point
 * de test est `play-gear` de `cyberpunk-board` (fiche 4.1) — rang 78, tour 5, la demande `main_phase` posée au siège 0,
 * Augmented Negotiators (`s0-m04`) prête sur le field —, et le scénario ne joue QUE cette action : le menu de Riot Shield
 * (`s0-m19`) dans la main, l'entrée servie qui l'équipe à Negotiators, l'envoi de l'identifiant lu dans `legalActions`
 * par `POST /action {seq, actionId}`, puis la page relit `/state` et joue le geste que le pas servi nomme (`played`, avec
 * son porteur) : le Gear au centre pendant que les cartes servies dans `paid` se couchent, puis sous son porteur, dont la
 * Power servie s'affiche. Le lecteur de pas ne fait rien avancer : la demande suivante est encore `main_phase`, au siège
 * 0.
 *
 * Aucune des quatre parties de fixture ne fait équiper un Gear au CPU : son geste est éprouvé au test unitaire
 * (`session-cyberpunk-gear.test.js`).
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.8-captures';
const GEAR = 's0-m19';
const HOLDER = 's0-m04';

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page, fixture, point) {
    const id = await openPoint(page, fixture, point);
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
        window.cpSaid = [];
        window.cpDeltas = [];
        document.addEventListener('DOMContentLoaded', () => {
            const el = document.querySelector('[data-cyberpunk-board]');
            new MutationObserver(() => window.cpGestures.push(el.dataset.gesture))
                .observe(el, { attributes: true, attributeFilter: ['data-gesture'] });
            new MutationObserver(() => document.querySelectorAll('.ca-layer .ca-say')
                .forEach((one) => window.cpSaid.push(one.textContent)))
                .observe(document.body, { childList: true, subtree: true });
            new MutationObserver(() => document.querySelectorAll('.ca-delta')
                .forEach((one) => window.cpDeltas.push(one.textContent)))
                .observe(document.body, { childList: true, subtree: true });
        });
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, start, sent, board };
}

const seatOf = (projection, seat) => projection.state.seats.find((one) => one.seat === seat);
const boardOf = (projection, seat) => projection.board.seats.find((one) => one.seat === seat);
const bodyOf = (projection, seat, id) => boardOf(projection, seat).bodies.find((one) => one.id === id);

test('play-gear : Riot Shield équipé à Augmented Negotiators par le menu, sous son porteur avec la Power servie', async ({ page }) => {
    const { id, start, sent, board } = await open(page, 'cyberpunk-board', 'play-gear');
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    expect(before.turn).toBe(5);
    // L'identifiant servi, lu dans l'offre : celle qui désigne le Gear ET son porteur.
    const offer = before.legalActions.find((one) => one.kind === 'play_gear'
        && one.id.includes(GEAR) && one.id.includes(HOLDER));
    expect(offer, 'Riot Shield est offert à Negotiators au point play-gear').toBeTruthy();
    expect(seatOf(before, 0).zones.field).toEqual(expect.arrayContaining([expect.objectContaining({ id: HOLDER })]));
    expect(bodyOf(before, 0, HOLDER).gears).toEqual([]);

    const hand = board.locator(`[data-k="p1-hand"] .cp-card[data-id="${GEAR}"]`);
    const field = board.locator('[data-k="p1-field"]');
    await expect(hand).toBeVisible();
    await expect(field.locator('.cp-card[data-gear]')).toHaveCount(0);
    await capture(page, FOLDER, 'gear-before');

    await hand.click({ button: 'right' });
    const item = page.locator(`.cp-menu__item[data-act="${offer.id}"]`);
    await expect(item).toHaveCount(1);
    await expect(item.locator('.cp-menu__l')).toContainText(offer.label);
    await expect(item.locator('.cp-menu__l')).toContainText('Augmented Negotiators');
    // E9/5.19 : le prix servi de l'offre (`legalActions[].cost`), à droite de l'entrée comme dans l'épreuve.
    expect(Number.isInteger(offer.cost)).toBe(true);
    await expect(item.locator('.cp-menu__cost')).toHaveText(`${offer.cost} €$`);
    await capture(page, FOLDER, 'gear-menu');
    await item.click();

    // Le geste, joué après la réponse du serveur : le Gear tenu au centre, sous l'étiquette du montant payé servi.
    const shown = page.locator('.ca-layer .ca-ghost.ca-shown');
    await expect(shown.locator('.ca-say')).toHaveText(/^Gear · \d+ €\$$/, READ);
    await expect(shown.locator(`.cp-card[data-id="${GEAR}"]`)).toHaveCount(1);
    await expect(field.locator(`.cp-card[data-gear][data-id="${GEAR}"].cp-landing`)).toHaveCount(1);
    await capture(page, FOLDER, 'gear-centre');
    if (process.env.CP_CAPTURES === '1') {
        // E9/5.19 : l'écart de la Power du porteur (« +1 »), le temps qu'il reste à l'écran.
        await page.locator('.ca-delta').first().waitFor({ state: 'attached', ...READ });
        await capture(page, '5.19-captures', '10-gear-delta');
    }

    await expect.poll(() => sent.actions.length, READ).toBe(1);
    expect(sent.actions).toEqual([{ seq: start.sequence, actionId: offer.id }]);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-refused]')).toBeHidden();
    await expect(page.locator('[data-state-error]')).toBeHidden();

    // Ce que le serveur sert après : le pas qui a équipé le Gear, son porteur, ce qui a payé, la Power du porteur.
    const after = (await served(page, id)).projection;
    expect(after.sequence).toBe(start.sequence + 1);
    expect(after.step).toMatchObject({ kind: 'answer', seat: 0, request: 'main_phase', actionId: offer.id,
        played: { card: GEAR, printed: 'riot-shield', zone: 'field', holder: HOLDER } });
    expect(after.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    const body = bodyOf(after, 0, HOLDER);
    expect(body.gears).toEqual([GEAR]);
    expect(after.step.powers.holder).toBe(body.power);
    // E9/5.19 : la Power du porteur AVANT le Gear est servie ; l'écran bat de l'une à l'autre et l'écart s'affiche.
    expect(Number.isInteger(after.step.powers.holderBefore)).toBe(true);
    const paid = after.step.paid;
    expect(paid.length).toBeGreaterThan(0);

    // Ce que l'écran peint : le geste nommé par le pas, puis l'état servi.
    expect(await page.evaluate(() => window.cpGestures)).toContain('gear');
    expect(await page.evaluate(() => window.cpGestures)).not.toContain('unit');
    expect(await page.evaluate(() => window.cpSaid)).toContain(`Gear · ${paid.length} €$`);
    const gap = after.step.powers.holder - after.step.powers.holderBefore;
    expect(await page.evaluate(() => window.cpDeltas)).toContain(`${gap > 0 ? '+' : '−'}${Math.abs(gap)}`);
    await expect(board).toHaveAttribute('data-sequence', String(after.sequence));
    await expect(board.locator(`[data-k="p1-hand"] .cp-card[data-id="${GEAR}"]`)).toHaveCount(0);
    const spot = field.locator('.cp-spot').filter({ has: page.locator(`.cp-card[data-id="${HOLDER}"]`) });
    await expect(spot).toHaveCount(1);
    const equip = spot.locator('.cp-equip');
    await expect(equip).toHaveAttribute('data-cp-g', '1');
    await expect(equip.locator(`.cp-card[data-gear][data-id="${GEAR}"]`)).toBeVisible();
    await expect(equip.locator(`.cp-card[data-id="${HOLDER}"] .cp-card__power`)).toHaveText(String(body.power));
    await expect(field.locator('.cp-landing')).toHaveCount(0);
    // E9/5.19 : « prêts / total » servis (`board.seats[].eddies`), plus le seul compte (`counts.eddies`).
    await expect(board.locator('[data-k="p1-eddies"] .cp-eddies__sum b'))
        .toHaveText(String(boardOf(after, 0).eddies.ready));
    await expect(board.locator('[data-k="p1-eddies"] .cp-eddies__sum small'))
        .toHaveText(`/ ${boardOf(after, 0).eddies.total}`);
    await expect(page.locator('.ca-layer .ca-ghost')).toHaveCount(0);
    expect(sent.advanced, 'une demande au siège 0 : rien à avancer').toEqual([]);
    await capture(page, FOLDER, 'gear-after');
    expect(sent.actions, 'une seule action envoyée').toHaveLength(1);
});
