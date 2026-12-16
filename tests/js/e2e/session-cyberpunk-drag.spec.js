/*
 * LE GLISSER-DÉPOSER (cyberpunk E9/5.17, la séquence B3b de `cp-anim-kit.html`, le second chemin de `cp-play.js`). Trois
 * points de `cyberpunk-board` (fiche 4.1), la demande `main_phase` posée au siège 0 : `play-unit` (rang 14), `sell`
 * (rang 13), `play-gear` (rang 78). Chaque scénario glisse une carte de la main par de VRAIS événements de pointeur
 * (`page.mouse` : `pointerdown` sur le plateau, `pointermove` et `pointerup` sur le document, ceux que `cp-play.js`
 * écoute), vérifie qu'à la saisie seules les destinations des offres servies qui désignent la carte s'allument, lâche
 * la carte sur l'une d'elles, et vérifie que l'envoi porte l'identifiant servi de l'offre, que le pas qui y répond joue
 * son geste depuis le point de lâcher (sans la tenue au centre du chemin du menu), puis que l'état servi est peint.
 *
 * Le quatrième ne joue AUCUNE action : une carte lâchée hors de toute destination, puis sur l'Eddies area qu'aucune offre
 * ne lui ouvre, revient à son rang dans la main, et rien ne part.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

test.describe.configure({ mode: 'parallel' });

const READ = { timeout: 30000 };
const FOLDER = '5.17-captures';

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page, point) {
    const id = await openPoint(page, 'cyberpunk-board', point);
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
        document.addEventListener('DOMContentLoaded', () => {
            const el = document.querySelector('[data-cyberpunk-board]');
            new MutationObserver(() => window.cpGestures.push(el.dataset.gesture))
                .observe(el, { attributes: true, attributeFilter: ['data-gesture'] });
            new MutationObserver(() => document.querySelectorAll('.ca-layer .ca-say')
                .forEach((one) => window.cpSaid.push(one.textContent)))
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

const centre = (box) => ({ x: box.x + box.width / 2, y: box.y + box.height / 2 });

/** Saisit une carte de la main : appui au centre, puis un premier mouvement au-delà des 6 px du kit. */
async function grab(page, card) {
    await card.scrollIntoViewIfNeeded();
    const at = centre(await card.boundingBox());
    await page.mouse.move(at.x, at.y);
    await page.mouse.down();
    await page.mouse.move(at.x + 4, at.y - 20, { steps: 4 });
    await expect(page.locator('.ca-layer .ca-ghost.ca-drag')).toHaveCount(1);

    return at;
}

/** Porte la carte tenue jusqu'au centre de `target` (un localisateur), en plusieurs pas. */
async function carry(page, target) {
    const to = centre(await target.boundingBox());
    await page.mouse.move(to.x, to.y, { steps: 12 });
}

/** Les offres servies qui désignent une carte, par genre. */
const offersOf = (projection, id) => projection.legalActions.filter((one) => one.designates.includes(id));

test('play-unit : Corpo Security glissée sur le field, l’offre servie envoyée, la Unit posée d’un seul trajet', async ({ page }) => {
    const UNIT = 's0-m01';
    const { id, start, sent, board } = await open(page, 'play-unit');
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    const mine = offersOf(before, UNIT);
    const play = mine.find((one) => one.kind === 'play_unit');
    expect(play, 'Corpo Security est offerte au field au point play-unit').toBeTruthy();
    const sells = mine.some((one) => one.kind === 'sell_for_turn');

    const hand = board.locator(`[data-k="p1-hand"] .cp-card[data-id="${UNIT}"]`);
    const field = board.locator('[data-k="p1-field"]');
    const fieldBefore = await field.locator('.cp-spot').count();
    await grab(page, hand);
    // À la saisie : l'emplacement neuf du field, et l'Eddies area seulement si la vente est servie pour cette carte.
    await expect(board.locator(`[data-k="p1-hand"] .cp-hcard.is-hollow .cp-card[data-id="${UNIT}"]`)).toHaveCount(1);
    await expect(field.locator('.cp-spot.cp-drop .cp-drop__sil')).toHaveCount(1);
    await expect(board.locator('[data-k="p1-eddies"].cp-drop-target')).toHaveCount(sells ? 1 : 0);
    await expect(board.locator('[data-k="p2-field"].cp-drop-target, [data-k="p2-field"] .cp-drop')).toHaveCount(0);
    await expect(board.locator('.cp-drop-target, .cp-drop')).toHaveCount(sells ? 2 : 1);

    await carry(page, field.locator('.cp-drop .cp-drop__sil'));
    await expect(field.locator('.cp-drop.is-over')).toHaveCount(1);
    // E9/5.19 : le cartouche porte le prix servi de l'offre (`legalActions[].cost`), la forme de l'épreuve.
    expect(Number.isInteger(play.cost)).toBe(true);
    await expect(page.locator('.ca-layer .cp-drop__tag')).toHaveText(`${play.label} · ${play.cost} €$`);
    await capture(page, FOLDER, 'unit-over');
    await capture(page, '5.19-captures', '08-drop-cost');
    expect(sent.actions, 'rien ne part avant le lâcher').toEqual([]);
    // E9/5.22 (ADR 0742) : la réponse du serveur est retenue, le temps de voir la carte rester où elle est lâchée.
    let answer;
    const gate = new Promise((resolve) => { answer = resolve; });
    await page.route(`**/api/sessions/${id}/action`, async (route) => {
        await gate;
        await route.continue();
    }, { times: 1 });
    // Le point de lâcher est le fantôme que la main tient, pas le centre de la silhouette (E9/5.17.1) : la carte
    // saisie garde l'écart de la saisie, et le survol de la main la lève de 40 px en .15 s (`--lift`), lus au départ
    // du glisser ; ce centre est mesuré de 29,7 à 40,01 px au-dessus du pointeur selon l'instant du départ.
    const at = centre(await page.locator('.ca-layer .ca-ghost.ca-drag').boundingBox());
    await page.mouse.up();

    await expect.poll(() => sent.actions.length, READ).toBe(1);
    const still = page.locator('.ca-layer .cp-dropped');
    await expect(still).toBeVisible();
    await expect(still.locator('[data-id]')).toHaveCount(0);
    const kept = centre(await still.boundingBox());
    expect(Math.abs(kept.x - at.x), 'la carte reste au point de lâcher').toBeLessThan(2);
    expect(Math.abs(kept.y - at.y)).toBeLessThan(2);
    await expect(hand).toBeHidden();
    await capture(page, '5.22-captures', '06-drag-held');
    const answered = page.waitForResponse((one) => one.url().includes(`/api/sessions/${id}/action`));
    answer();
    expect((await answered).status()).toBe(200);
    await expect(board).toHaveAttribute('data-sequence', String(start.sequence + 1), READ);
    expect(sent.actions).toEqual([{ seq: start.sequence, actionId: play.id }]);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-refused]')).toBeHidden();
    await expect(page.locator('[data-state-error]')).toBeHidden();

    const after = (await served(page, id)).projection;
    expect(after.sequence).toBe(start.sequence + 1);
    expect(after.step).toMatchObject({ kind: 'answer', seat: 0, actionId: play.id,
        played: { card: UNIT, zone: 'field' } });
    expect(after.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });

    // Le geste du pas : la Unit, depuis le point de lâcher, sans la tenue « Unit · N €$ » du chemin du menu.
    await expect(board).toHaveAttribute('data-sequence', String(after.sequence), READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    expect(await page.evaluate(() => window.cpGestures)).toContain('unit');
    expect((await page.evaluate(() => window.cpSaid)).filter((one) => one.startsWith('Unit'))).toEqual([]);
    await expect(board).toHaveAttribute('data-sequence', String(after.sequence));
    await expect(board.locator(`[data-k="p1-hand"] .cp-card[data-id="${UNIT}"]`)).toHaveCount(0);
    await expect(field.locator(`.cp-spot > .cp-card[data-id="${UNIT}"]`)).toBeVisible();
    await expect(field.locator('.cp-spot')).toHaveCount(fieldBefore + 1);
    await expect(board.locator('.cp-drop, .cp-drop-target, .cp-landing, .is-hollow')).toHaveCount(0);
    await expect(page.locator('.ca-layer .ca-ghost, .ca-layer .cp-dropped')).toHaveCount(0);
    expect(sent.advanced, 'une demande au siège 0 : rien à avancer').toEqual([]);
    await capture(page, FOLDER, 'unit-after');
    expect(sent.actions, 'une seule action envoyée').toHaveLength(1);
});

test('sell : Take Control glissée sur les Eddies, la vente servie envoyée, la carte aux Eddies face visible', async ({ page }) => {
    const SOLD = 's0-m37';
    const { id, start, sent, board } = await open(page, 'sell');
    const before = start.projection;
    const sell = offersOf(before, SOLD).find((one) => one.kind === 'sell_for_turn');
    expect(sell, 'la vente de Take Control est offerte au point sell').toBeTruthy();
    const plays = offersOf(before, SOLD).some((one) => one.kind === 'play_unit');

    const hand = board.locator(`[data-k="p1-hand"] .cp-card[data-id="${SOLD}"]`);
    const eddies = board.locator('[data-k="p1-eddies"]');
    await grab(page, hand);
    // À la saisie : l'Eddies area entière ; aucun emplacement du field (Take Control n'est pas une Unit offerte).
    await expect(eddies).toHaveClass(/cp-drop-target/);
    await expect(board.locator('[data-k="p1-field"] .cp-drop')).toHaveCount(plays ? 1 : 0);

    await carry(page, eddies);
    await expect(eddies).toHaveClass(/is-over/);
    expect(sell.cost, 'la vente est servie sans prix').toBeNull();
    // E9/5.23 (ADR 0743) : le cartouche porte le gain servi de la vente (`legalActions[].gain`).
    await expect(page.locator('.ca-layer .cp-drop__tag')).toHaveText(`${sell.label} · +${sell.gain} €$`);
    await capture(page, FOLDER, 'sell-over');
    expect(sent.actions, 'rien ne part avant le lâcher').toEqual([]);
    await page.mouse.up();

    await expect.poll(() => sent.actions.length, READ).toBe(1);
    expect(sent.actions).toEqual([{ seq: start.sequence, actionId: sell.id }]);
    // E9/5.17.1 : `data-painted` reste `true` pendant l'envoi (la page ne le baisse qu'à sa réponse) ; l'état d'après
    // s'attend par son rang peint, sans quoi `served()` peut lire le rang d'avant.
    await expect(board).toHaveAttribute('data-sequence', String(start.sequence + 1), READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-refused]')).toBeHidden();

    const after = (await served(page, id)).projection;
    expect(after.step).toMatchObject({ kind: 'answer', seat: 0, actionId: sell.id, sold: SOLD });
    expect(after.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    const count = after.board.seats.find((one) => one.seat === 0).eddies.ready;

    await expect(board).toHaveAttribute('data-sequence', String(after.sequence), READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    expect(await page.evaluate(() => window.cpGestures)).toContain('sell');
    expect(await page.evaluate(() => window.cpSaid)).not.toContain('Sell for Turn');
    await expect(board).toHaveAttribute('data-sequence', String(after.sequence));
    await expect(board.locator(`[data-k="p1-hand"] .cp-card[data-id="${SOLD}"]`)).toHaveCount(0);
    await expect(eddies.locator(`.cp-spot > .cp-card[data-id="${SOLD}"]`)).toBeVisible();
    await expect(eddies.locator('.cp-back')).toHaveCount(0);
    await expect(eddies.locator('.cp-eddies__sum b')).toHaveText(String(count));
    await expect(board.locator('.cp-drop, .cp-drop-target, .cp-landing, .is-hollow')).toHaveCount(0);
    await expect(page.locator('.ca-layer .ca-ghost')).toHaveCount(0);
    expect(sent.advanced, 'une demande au siège 0 : rien à avancer').toEqual([]);
    await capture(page, FOLDER, 'sell-after');
    expect(sent.actions, 'une seule action envoyée').toHaveLength(1);
});

test('play-gear : Riot Shield glissé sur Augmented Negotiators, l’offre servie envoyée, le Gear sous son porteur', async ({ page }) => {
    const GEAR = 's0-m19';
    const HOLDER = 's0-m04';
    const { id, start, sent, board } = await open(page, 'play-gear');
    const before = start.projection;
    const gears = offersOf(before, GEAR).filter((one) => one.kind === 'play_gear');
    const offer = gears.find((one) => one.designates.includes(HOLDER));
    expect(offer, 'Riot Shield est offert à Negotiators au point play-gear').toBeTruthy();
    const holders = gears.map((one) => one.designates.find((key) => key !== GEAR));

    const hand = board.locator(`[data-k="p1-hand"] .cp-card[data-id="${GEAR}"]`);
    const field = board.locator('[data-k="p1-field"]');
    const carrier = field.locator(`.cp-card[data-id="${HOLDER}"]:not([data-gear])`);
    await grab(page, hand);
    // À la saisie : chaque porteur servi est entouré, et rien d'autre du field ; aucun emplacement neuf.
    await expect(board.locator('.cp-card.cp-drop-target')).toHaveCount(holders.length);
    for (const key of holders) {
        await expect(board.locator(`.cp-card.cp-drop-target[data-id="${key}"]`)).toHaveCount(1);
    }
    await expect(field.locator('.cp-drop')).toHaveCount(0);

    await carry(page, carrier);
    await expect(carrier).toHaveClass(/is-over/);
    await expect(page.locator('.ca-layer .cp-drop__tag')).toContainText(offer.label);
    await expect(page.locator('.ca-layer .cp-drop__tag')).toContainText('Augmented Negotiators');
    await capture(page, FOLDER, 'gear-over');
    expect(sent.actions, 'rien ne part avant le lâcher').toEqual([]);
    await page.mouse.up();

    await expect.poll(() => sent.actions.length, READ).toBe(1);
    expect(sent.actions).toEqual([{ seq: start.sequence, actionId: offer.id }]);
    // E9/5.17.1 : `data-painted` reste `true` pendant l'envoi (la page ne le baisse qu'à sa réponse) ; l'état d'après
    // s'attend par son rang peint, sans quoi `served()` peut lire le rang d'avant.
    await expect(board).toHaveAttribute('data-sequence', String(start.sequence + 1), READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-refused]')).toBeHidden();

    const after = (await served(page, id)).projection;
    expect(after.step).toMatchObject({ kind: 'answer', seat: 0, actionId: offer.id,
        played: { card: GEAR, holder: HOLDER } });
    const body = after.board.seats.find((one) => one.seat === 0).bodies.find((one) => one.id === HOLDER);
    expect(body.gears).toEqual([GEAR]);

    await expect(board).toHaveAttribute('data-sequence', String(after.sequence), READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    expect(await page.evaluate(() => window.cpGestures)).toContain('gear');
    expect((await page.evaluate(() => window.cpSaid)).filter((one) => one.startsWith('Gear'))).toEqual([]);
    await expect(board).toHaveAttribute('data-sequence', String(after.sequence));
    await expect(board.locator(`[data-k="p1-hand"] .cp-card[data-id="${GEAR}"]`)).toHaveCount(0);
    const equip = field.locator('.cp-spot').filter({ has: page.locator(`.cp-card[data-id="${HOLDER}"]`) })
        .locator('.cp-equip');
    await expect(equip.locator(`.cp-card[data-gear][data-id="${GEAR}"]`)).toBeVisible();
    await expect(equip.locator(`.cp-card[data-id="${HOLDER}"] .cp-card__power`)).toHaveText(String(body.power));
    await expect(board.locator('.cp-drop, .cp-drop-target, .cp-landing, .is-hollow')).toHaveCount(0);
    await expect(page.locator('.ca-layer .ca-ghost')).toHaveCount(0);
    expect(sent.advanced, 'une demande au siège 0 : rien à avancer').toEqual([]);
    await capture(page, FOLDER, 'gear-after');
    expect(sent.actions, 'une seule action envoyée').toHaveLength(1);
});

test('play-unit sans réponse : la carte lâchée reste au point de lâcher, puis revient à sa place, rien d’écrit', async ({ page }) => {
    const UNIT = 's0-m01';
    const { id, start, sent, board } = await open(page, 'play-unit');
    const play = offersOf(start.projection, UNIT).find((one) => one.kind === 'play_unit');
    expect(play, 'Corpo Security est offerte au field au point play-unit').toBeTruthy();
    const hand = board.locator(`[data-k="p1-hand"] .cp-card[data-id="${UNIT}"]`);
    const field = board.locator('[data-k="p1-field"]');

    // ADR 0742 : la requête ne reçoit aucune réponse (E9/5.20) — la copie se retire, la carte revient à son rang.
    await page.route(`**/api/sessions/${id}/action`, (route) => route.abort('failed'), { times: 1 });
    await grab(page, hand);
    await carry(page, field.locator('.cp-drop .cp-drop__sil'));
    await page.mouse.up();

    await expect.poll(() => sent.actions.length, READ).toBe(1);
    const line = board.locator('[data-refused]');
    await expect(line).toBeVisible();
    await expect(line).toHaveAttribute('data-unreached', 'true');
    await expect(page.locator('.ca-layer .cp-dropped, .ca-layer .ca-ghost')).toHaveCount(0);
    await expect(board.locator('.cp-landing, .is-hollow')).toHaveCount(0);
    await expect(hand).toBeVisible();
    await expect(board).toHaveAttribute('data-sequence', String(start.sequence));
    expect((await served(page, id)).sequence, 'rien n\'a été écrit').toBe(start.sequence);
    await capture(page, '5.22-captures', '07-drag-back');
});

test('hors cible : lâchée sur la bande des Gigs puis sur des Eddies non offerts, la carte revient, rien ne part', async ({ page }) => {
    const { id, start, sent, board } = await open(page, 'play-unit');
    const before = start.projection;
    // Une carte de la main à qui aucune vente n'est offerte : l'Eddies area n'est pas une destination pour elle.
    const ids = await board.locator('[data-k="p1-hand"] .cp-card[data-id]').evaluateAll((all) => all
        .map((one) => one.dataset.id));
    const unsold = ids.find((key) => !offersOf(before, key).some((one) => one.kind === 'sell_for_turn'));
    expect(unsold, 'une carte de la main sans vente offerte').toBeTruthy();
    const hand = board.locator(`[data-k="p1-hand"] .cp-card[data-id="${unsold}"]`);
    const eddies = board.locator('[data-k="p1-eddies"]');

    // 1. Lâchée au milieu de la bande des Gigs, qui n'est la destination d'aucune offre.
    await grab(page, hand);
    await carry(page, board.locator('[data-gigs-band]'));
    await expect(page.locator('.ca-layer .cp-drop__tag')).toHaveCount(0);
    await capture(page, FOLDER, 'off-target');
    await page.mouse.up();
    await expect(page.locator('.ca-layer .ca-ghost')).toHaveCount(0);
    await expect(board.locator('.cp-drop, .cp-drop-target, .is-hollow')).toHaveCount(0);
    await expect(hand).toBeVisible();

    // 2. Lâchée sur l'Eddies area, qu'aucune offre ne lui ouvre : elle n'y est pas allumée, et revient.
    await grab(page, hand);
    await expect(eddies).not.toHaveClass(/cp-drop-target/);
    await carry(page, eddies);
    await expect(page.locator('.ca-layer .cp-drop__tag')).toHaveCount(0);
    await page.mouse.up();
    await expect(page.locator('.ca-layer .ca-ghost')).toHaveCount(0);
    await expect(board.locator('.cp-drop, .cp-drop-target, .is-hollow')).toHaveCount(0);
    await expect(hand).toBeVisible();

    // Rien n'est parti, rien n'a bougé : le même rang, la même demande, la carte à son rang dans la main.
    await page.waitForTimeout(300);
    expect(sent.actions, 'aucune action envoyée').toEqual([]);
    expect(sent.advanced).toEqual([]);
    await expect(board).toHaveAttribute('data-sequence', String(start.sequence));
    expect((await served(page, id)).sequence).toBe(start.sequence);
    expect(await board.locator('[data-k="p1-hand"] .cp-card[data-id]').evaluateAll((all) => all
        .map((one) => one.dataset.id))).toEqual(ids);
    await capture(page, FOLDER, 'off-target-back');
});
