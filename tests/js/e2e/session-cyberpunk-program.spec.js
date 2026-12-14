/*
 * JOUER UN PROGRAM (cyberpunk E9/5.30, la séquence B5 de `cp-anim-kit.html`, sa seconde moitié ; ligne 3.7 du document
 * des actions). Le point de test est `activate` de `cyberpunk-effects` — rang 94, tour 5, la demande `main_phase`
 * posée au siège 0, trois Programs offerts (`play_program:s0-m32`, `s0-m37`, `s0-m40`) — : le seul point des cinq
 * parties de fixture où un Program est offert au joueur dans la partie d'effets (`go-solo` en offre deux, au rang 167).
 * Safety Override (`s0-m32`, 2 €$) est le Program joué : son effet ouvre une demande `choose_targets` d'une seule offre
 * (`choose_targets:s0-m04`), que la fenêtre de la 5.26 sert telle quelle (sa forme propre reste à la 5.32).
 *
 * Deux scénarios, chacun ne jouant QUE ce chemin :
 *   - le MENU : le clic droit sur la carte, l'entrée servie « Jouer · 2 €$ » avec le symbole de VOS GESTES, l'envoi ;
 *     la carte se montre au centre sous « Program · N €$ » pendant que `paid` se couche, son effet entre dans la file
 *     de la barre latérale, la fenêtre s'ouvre ; la demande répondue par l'écran, le pas `finish_effect` met la carte
 *     au trash (le geste va du centre au trash) et la demande `main_phase` revient au siège 0 ;
 *   - le GLISSER : la carte lâchée sur la silhouette du centre de la table, sous le cartouche « Jouer · 2 €$ » ; le
 *     même identifiant part, la carte part du point de lâcher vers le centre.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.30-captures';
const PROGRAM = 's0-m32';
const TARGET = 'choose_targets:s0-m04';

async function served(page, id, sequence = null) {
    const response = await page.request.get(`/api/sessions/${id}/state${sequence === null ? '' : `?sequence=${sequence}`}`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page) {
    const id = await openPoint(page, 'cyberpunk-effects', 'activate');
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
        window.cpQueued = [];
        document.addEventListener('DOMContentLoaded', () => {
            const el = document.querySelector('[data-cyberpunk-board]');
            new MutationObserver(() => window.cpGestures.push(el.dataset.gesture))
                .observe(el, { attributes: true, attributeFilter: ['data-gesture'] });
            new MutationObserver(() => {
                document.querySelectorAll('.ca-layer .ca-say').forEach((one) => window.cpSaid.push(one.textContent));
                document.querySelectorAll('[data-queue]:not([hidden])')
                    .forEach((one) => window.cpQueued.push(one.textContent));
            }).observe(document.body, { childList: true, subtree: true });
        });
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, start, sent, board };
}

/** L'offre servie qui joue Safety Override, lue dans `legalActions` au point de test. */
function offerOf(projection) {
    expect(projection.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    const offer = projection.legalActions.find((one) => one.kind === 'play_program'
        && one.designates.length === 1 && one.designates[0] === PROGRAM);
    expect(offer, 'Safety Override est offert au point activate').toBeTruthy();
    expect(Number.isInteger(offer.cost)).toBe(true);

    return offer;
}

const centre = (box) => ({ x: box.x + box.width / 2, y: box.y + box.height / 2 });

test('activate : Safety Override joué par le menu, au centre, son effet en file, puis au trash', async ({ page }) => {
    const { id, start, sent, board } = await open(page);
    const offer = offerOf(start.projection);
    const hand = board.locator(`[data-k="p1-hand"] .cp-card[data-id="${PROGRAM}"]`);
    await expect(hand).toBeVisible();
    await capture(page, FOLDER, '01-avant');

    await hand.click({ button: 'right' });
    const item = page.locator(`.cp-menu__item[data-act="${offer.id}"]`);
    await expect(item).toHaveCount(1);
    await expect(item.locator('.cp-menu__l')).toContainText(offer.label);
    await expect(item.locator('.cp-menu__cost')).toHaveText(`${offer.cost} €$`);
    // ADR 0842 : l'entrée prend la forme du bouton « Jouer » de VOS GESTES, son symbole compris.
    await expect(item).toHaveClass(/cp-menu__item--act/);
    await expect(item.locator('svg')).toHaveCount(1);
    await capture(page, FOLDER, '02-menu');
    await item.click();

    // Le geste du pas servi : la carte tenue au centre, sous l'étiquette du montant payé servi.
    const shown = page.locator('.ca-layer .ca-ghost.ca-shown');
    await expect(shown.locator('.ca-say')).toHaveText(/^Program · \d+ €\$$/, READ);
    await expect(shown.locator(`.cp-card[data-id="${PROGRAM}"]`)).toHaveCount(1);
    await capture(page, FOLDER, '03-centre');

    // Ce que le serveur sert au rang de la réponse : la carte jouée hors de toute zone, ce qui a payé, son effet en file.
    await expect.poll(() => sent.actions.length, READ).toBe(1);
    expect(sent.actions[0]).toEqual({ seq: start.sequence, actionId: offer.id });
    const played = (await served(page, id, start.sequence + 1)).projection;
    expect(played.step).toMatchObject({ kind: 'answer', seat: 0, request: 'main_phase', actionId: offer.id,
        played: { card: PROGRAM, printed: 'safety-override', zone: null, holder: null } });
    const paid = played.step.paid;
    expect(paid.length).toBeGreaterThan(0);
    expect(played.effects.queue).toEqual([expect.objectContaining({ source: PROGRAM, card: 'safety-override' })]);

    // L'effet ouvre une demande au siège 0 : la fenêtre de la 5.26 s'ouvre, Safety Override en source.
    const modal = board.locator('[data-trigger]');
    await expect(modal.locator(`[data-action="${TARGET}"]`)).toBeVisible(READ);
    await expect(modal.locator('[data-trigger-source] b')).toHaveText('Safety Override');
    await capture(page, FOLDER, '04-la-demande');
    expect(await page.evaluate(() => window.cpQueued.join(' '))).toContain('Safety Override');
    await modal.locator(`[data-action="${TARGET}"]`).click();

    // Le pas qui finit l'effet met la carte au trash ; la demande `main_phase` revient au siège 0.
    await expect.poll(async () => (await served(page, id)).projection.awaiting?.kind ?? null, READ).toBe('main_phase');
    const after = (await served(page, id)).projection;
    await expect(board).toHaveAttribute('data-sequence', String(after.sequence), READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    const finished = [];
    for (let sequence = start.sequence + 2; sequence <= after.sequence; sequence += 1) {
        finished.push((await served(page, id, sequence)).projection.step);
    }
    expect(finished).toEqual(expect.arrayContaining([expect.objectContaining({ kind: 'imposed', step: 'finish_effect',
        revealed: expect.objectContaining({ program: { card: PROGRAM, printed: 'safety-override', to: 'trash' } }) })]));
    expect(after.state.seats[0].zones.trash[0].id).toBe(PROGRAM);
    expect(after.effects.queue).toEqual([]);
    expect(after.effects.resolving).toBeNull();

    expect(await page.evaluate(() => window.cpGestures)).toEqual(expect.arrayContaining(['program', 'programTrash']));
    expect(await page.evaluate(() => window.cpSaid)).toContain(`Program · ${paid.length} €$`);
    const trash = board.locator('[data-k="p1-trash"]');
    await expect(trash.locator(`.cp-pile > .cp-card[data-id="${PROGRAM}"]`)).toBeVisible();
    await expect(trash.locator('.cp-landing')).toHaveCount(0);
    await expect(board.locator(`[data-k="p1-hand"] .cp-card[data-id="${PROGRAM}"]`)).toHaveCount(0);
    await expect(page.locator('.ca-layer .ca-ghost')).toHaveCount(0);
    await expect(page.locator('[data-refused]')).toBeHidden();
    await capture(page, FOLDER, '05-au-trash');
    expect(sent.actions.map((one) => one.actionId), 'deux réponses : le Program, puis sa demande')
        .toEqual([offer.id, TARGET]);
});

test('activate : Safety Override glissé au centre de la table, la même offre envoyée', async ({ page }) => {
    const { id, start, sent, board } = await open(page);
    const offer = offerOf(start.projection);
    const hand = board.locator(`[data-k="p1-hand"] .cp-card[data-id="${PROGRAM}"]`);
    await hand.scrollIntoViewIfNeeded();
    const at = centre(await hand.boundingBox());
    await page.mouse.move(at.x, at.y);
    await page.mouse.down();
    await page.mouse.move(at.x + 4, at.y - 20, { steps: 4 });
    await expect(page.locator('.ca-layer .ca-ghost.ca-drag')).toHaveCount(1);
    // La silhouette du centre, posée par la couche du kit : la seule destination de cette offre.
    const silhouette = page.locator('.cp-drop--center');
    await expect(silhouette).toHaveCount(1);
    const to = centre(await silhouette.boundingBox());
    await page.mouse.move(to.x, to.y, { steps: 12 });
    await expect(silhouette).toHaveClass(/is-over/);
    await expect(page.locator('.ca-layer .cp-drop__tag')).toHaveText(`${offer.label} · ${offer.cost} €$`);
    await capture(page, FOLDER, '06-glisser');
    expect(sent.actions, 'rien ne part avant le lâcher').toEqual([]);
    await page.mouse.up();

    await expect.poll(() => sent.actions.length, READ).toBe(1);
    expect(sent.actions).toEqual([{ seq: start.sequence, actionId: offer.id }]);
    await expect(page.locator('.ca-layer .ca-ghost.ca-shown .ca-say')).toHaveText(/^Program · \d+ €\$$/, READ);
    await expect(board.locator('[data-trigger]').locator(`[data-action="${TARGET}"]`)).toBeVisible(READ);
    expect(await page.evaluate(() => window.cpGestures)).toContain('program');
    await expect(page.locator('.cp-drop--center')).toHaveCount(0);
    const played = (await served(page, id, start.sequence + 1)).projection;
    expect(played.step).toMatchObject({ actionId: offer.id, played: { card: PROGRAM, zone: null } });
});
