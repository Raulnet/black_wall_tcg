/*
 * CALL A LEGEND (cyberpunk E9/5.6, la seconde moitié de la séquence B4 de `cp-anim-kit.html`, le chemin du menu). Le
 * point de test est `call-legend` de `cyberpunk-board` (fiche 4.1) — rang 38, tour 3, la demande `main_phase` posée au
 * siège 0, ses trois Legends prêtes face cachée —, et le scénario ne joue QUE cette action.
 *
 * Le siège 0 ne voit pas ses propres Legends face cachée (5.7.4.1) : la projection les sert `{id: s0-legends-0N, hidden}`
 * et l'offre les désigne par cette place (`call_legend:s0-legends-00`), jamais par leur identité. La partie enregistrée
 * appelle Hanako Arasaka: Daughter of the Emperor (`s0-l1`, sans `{Call}`) : le SCÉNARIO lit dans le fichier de la
 * fixture à quelle place elle dort, pour rejouer cette partie-là ; l'écran, lui, n'en sait rien et n'en peint rien.
 *
 * Le joueur ouvre le menu sur le dos que l'offre désigne (`data-place`), choisit l'entrée servie, l'envoi part par
 * `POST /action {seq, actionId}`, puis la page relit `/state` et joue le geste que le pas servi nomme (`called`) : ce
 * qui a payé se couche, la Legend se retourne sur place. Le lecteur de pas ne fait rien avancer : la demande suivante
 * est encore `main_phase`, au siège 0.
 *
 * Le geste du CPU n'a pas de scénario : aucun point d'une partie de fixture ne laisse le lecteur lire un appel du CPU
 * sans qu'une action soit envoyée (`cyberpunk-effects` appelle aux tours 2 et 4 du CPU, son premier point est au tour 1
 * avec une demande au siège 0, le suivant au tour 4 après l'appel). Il est éprouvé au test unitaire.
 */

import { readFileSync } from 'node:fs';

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.6-captures';
const LEGEND = 's0-l1';

const FIXTURE = JSON.parse(readFileSync(new URL('./fixtures/cyberpunk-board.json', import.meta.url), 'utf8'));

/** La place où dort la Legend appelée par la partie enregistrée, lue dans la fixture : ce que l'écran ne sait pas. */
function placeOf(id) {
    const point = FIXTURE.record.points.find((one) => one.name === 'call-legend');
    const rank = point.state.seats.find((one) => one.seat === 0).zones.legends.findIndex((one) => one.id === id);
    expect(rank, `${id} est au Legends area du siège 0 au point call-legend`).toBeGreaterThanOrEqual(0);

    return `s0-legends-${String(rank).padStart(2, '0')}`;
}

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page) {
    const id = await openPoint(page, 'cyberpunk-board', 'call-legend');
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

const seatOf = (projection, seat) => projection.state.seats.find((one) => one.seat === seat);
const boardOf = (projection, seat) => projection.board.seats.find((one) => one.seat === seat);

test('call-legend : « Call a Legend » choisi dans le menu du dos que l\'offre désigne, la Legend se retourne', async ({ page }) => {
    const { id, start, sent, board } = await open(page);
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    expect(before.turn).toBe(3);
    const place = placeOf(LEGEND);
    const call = `call_legend:${place}`;
    const offer = before.legalActions.find((one) => one.id === call);
    expect(offer, 'la Legend est offerte par sa place au point call-legend').toBeTruthy();
    expect(offer.designates).toEqual([place]);
    expect(seatOf(before, 0).zones.legends).toEqual([0, 1, 2]
        .map((rank) => ({ id: `s0-legends-0${rank}`, hidden: true, state: 'ready' })));

    // Avant l'appel : trois dos, chacun désigné par sa place servie ; rien de l'identité dans le DOM, des deux côtés.
    const legends = board.locator('[data-k="p1-legends"]');
    await expect(legends.locator('.cp-back--legend[data-place]')).toHaveCount(3);
    await expect(legends.locator('.cp-card')).toHaveCount(0);
    await expect(board.locator('[data-k="p2-legends"] [data-place]')).toHaveCount(0);
    const html = await board.innerHTML();
    for (const one of seatOf(FIXTURE.record.points.find((p) => p.name === 'call-legend'), 0)?.zones?.legends ?? []) {
        expect(html).not.toContain(one.id);
    }
    expect(html).not.toContain('hanako-arasaka-daughter-of-the-emperor');
    await expect(legends.locator('[data-card]')).toHaveCount(0);
    await capture(page, FOLDER, 'call-before');

    const back = legends.locator(`.cp-back--legend[data-place="${place}"]`);
    await back.click({ button: 'right' });
    const item = page.locator(`.cp-menu__item[data-act="${call}"]`);
    await expect(item.locator('.cp-menu__l')).toHaveText(offer.label);
    await expect(page.locator('.cp-menu .cp-menu__item')).toHaveCount(1);
    await capture(page, FOLDER, 'call-menu');
    await item.click();

    // Le geste, joué après la réponse du serveur sur l'état d'après déjà peint : le dos de la Legend remis à sa place
    // (sans place servie : ce n'est plus une cible) le temps du paiement, avant qu'elle se retourne.
    await expect(legends.locator('.cp-legend-slot > .cp-spot > .cp-back--legend:not([data-place])'))
        .toHaveCount(1, READ);
    await capture(page, FOLDER, 'call-flip');

    await expect.poll(() => sent.actions.length, READ).toBe(1);
    expect(sent.actions).toEqual([{ seq: start.sequence, actionId: call }]);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-refused]')).toBeHidden();
    await expect(page.locator('[data-state-error]')).toBeHidden();

    // Ce que le serveur sert après : le pas qui a appelé la Legend, face visible, et ce qui a payé.
    const after = (await served(page, id)).projection;
    expect(after.sequence).toBe(start.sequence + 1);
    expect(after.step).toMatchObject({ kind: 'answer', seat: 0, request: 'main_phase', called: { card: LEGEND } });
    expect(after.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    expect(after.legalActions.filter((one) => one.id.startsWith('call_legend:')), 'une fois par tour (8.12)')
        .toEqual([]);
    const called = seatOf(after, 0).zones.legends.find((one) => one.id === LEGEND);
    expect(called).toMatchObject({ card: 'hanako-arasaka-daughter-of-the-emperor', faceUp: true,
        state: after.step.called.state });
    const paid = after.step.paid;
    expect(paid.length).toBe(1);

    // Ce que l'écran peint : le geste nommé par le pas, puis l'état servi.
    expect(await page.evaluate(() => window.cpGestures)).toContain('call');
    await expect(board).toHaveAttribute('data-sequence', String(after.sequence));
    const card = legends.locator(`.cp-card[data-id="${LEGEND}"]`);
    await expect(card).toBeVisible();
    await expect(card).toHaveAttribute('data-card', /^Hanako Arasaka/);
    await expect(legends.locator('.cp-legend-slot > .cp-spot')).toHaveCount(3);
    await expect(legends.locator('.cp-back--legend[data-place]')).toHaveCount(2);
    const spot = legends.locator('.cp-legend-slot > .cp-spot')
        .filter({ has: page.locator(`.cp-card[data-id="${LEGEND}"]`) });
    if (after.step.called.state === 'spent') {
        await expect(spot).toHaveClass(/is-spent/);
    } else {
        await expect(spot).not.toHaveClass(/is-spent/);
    }
    // E9/5.19 : « prêts / total » servis (`board.seats[].eddies`), plus le seul compte (`counts.eddies`).
    await expect(board.locator('[data-k="p1-eddies"] .cp-eddies__sum b'))
        .toHaveText(String(boardOf(after, 0).eddies.ready));
    await expect(board.locator('[data-k="p1-eddies"] .cp-eddies__sum small'))
        .toHaveText(`/ ${boardOf(after, 0).eddies.total}`);
    await expect(page.locator('.ca-layer .ca-ghost')).toHaveCount(0);
    expect(sent.advanced, 'une demande au siège 0 : rien à avancer').toEqual([]);
    await capture(page, FOLDER, 'call-after');
    expect(sent.actions, 'une seule action envoyée').toHaveLength(1);
});
