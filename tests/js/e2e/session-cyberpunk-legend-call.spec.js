/*
 * « CALL A LEGEND » AU CLIC DROIT, TOUJOURS PRÉSENT (cyberpunk E9/5.6.1, ADR 0839). Le menu du dos d'une Legend face
 * cachée du siège qui regarde porte toujours le bouton : offert, l'entrée de l'offre servie, son symbole et son prix ;
 * non offert, la même entrée ÉTEINTE (`aria-disabled`, focusable), le libellé, le prix et la raison servis
 * (`projection.legendCall`), et un clic ne fait rien partir.
 *
 * Trois points, à la souris et au clavier :
 *
 *   1. `call-legend` de `cyberpunk-board` (la demande `main_phase` au siège 0) : offert ; le clavier ouvre le menu sur
 *      le dos (Entrée), Entrée sur le bouton envoie l'appel ;
 *   2. après cet appel, un autre dos : éteint, « une Legend a déjà été appelée ce tour » (11.14.2) ;
 *   3. `steal` de `cyberpunk-turn` (la demande `steal` ouverte au siège 0, sans fenêtre) : éteint, « une demande est en
 *      cours » (9.1).
 *
 * Le cas de la partie de Raulnet — `gig-target` de `cyberpunk-effects`, « une demande est en cours » (10.11.1) — ne se
 * montre plus au menu depuis E9/5.26 : une demande d'effet ouvre la fenêtre des déclenchements, qui reste au centre
 * jusqu'à la réponse, et aucun menu ne s'ouvre sous elle. Aucun point des fixtures ne sert cette raison sans fenêtre
 * (toutes les demandes y sont posées au siège 0) : la 10.11.1 reste prouvée par `CyberpunkLegendCallTest` et par le
 * test unitaire `session-cyberpunk-legend-call.test.js`. Le même point relu à son rang (`?sequence=`) est une lecture :
 * ni fenêtre, ni bouton éteint.
 *
 * Aucune identité d'une Legend cachée n'est écrite dans le DOM, menu ouvert compris ; le dos adverse reste nu.
 */

import { readFileSync } from 'node:fs';

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.6.1-captures';

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page, slug, point) {
    const id = await openPoint(page, slug, point);
    const start = await served(page, id);
    const sent = [];
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.push(request.postDataJSON());
        }
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, start, sent, board };
}

/** Les identités et les cartes des Legends face cachée des deux sièges au point, lues dans la fixture : ce que l'écran
 * ignore. */
function hiddenLegendsOf(slug, point) {
    const file = JSON.parse(readFileSync(new URL(`./fixtures/${slug}.json`, import.meta.url), 'utf8'));
    const state = file.record.points.find((one) => one.name === point).state;

    return state.seats.flatMap((seat) => seat.zones.legends.filter((one) => !one.faceUp))
        .flatMap((one) => [one.id, one.card]);
}

/** Aucune identité ni carte d'une Legend cachée dans le DOM, menu ouvert compris. */
async function expectNoHiddenIdentity(page, hidden) {
    expect(hidden.length).toBeGreaterThan(0);
    const html = await page.locator('body').innerHTML();
    for (const one of hidden) {
        expect(html).not.toContain(`"${one}"`);
        expect(html).not.toContain(`>${one}<`);
    }
}

test('offert : le bouton du dos, son symbole et son prix, choisi au clavier, la Legend appelée ; '
    + 'puis un autre dos, éteint « déjà appelé ce tour »', async ({ page }) => {
    const { id, start, sent, board } = await open(page, 'cyberpunk-board', 'call-legend');
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    expect(before.legendCall).toEqual({ label: 'Call a Legend', cost: 1, reason: null });
    const hidden = hiddenLegendsOf('cyberpunk-board', 'call-legend');

    // Les AUTRES entrées du menu : celles d'une carte de la main — libellé et prix servis. Depuis E9/5.4.1 (ADR 0842)
    // chaque action de jeu y porte aussi le symbole de son geste, « Info » non.
    const hand = page.locator('[data-k="p1-hand"] .cp-hcard').first();
    await hand.click({ button: 'right' });
    await expect(page.locator('.cp-menu .cp-menu__item').first()).toBeVisible();
    await expect(page.locator('.cp-menu .cp-menu__item--act'))
        .toHaveCount(await page.locator('.cp-menu .cp-menu__item:not([data-act="#info"])').count());
    await expect(page.locator('.cp-menu .cp-menu__item[data-act="#info"].cp-menu__item--act')).toHaveCount(0);
    await capture(page, FOLDER, '04-autres-entrees');
    await page.keyboard.press('Escape');
    await expect(page.locator('.cp-menu')).toHaveCount(0);

    const legends = board.locator('[data-k="p1-legends"]');
    const first = legends.locator('.cp-back--legend[data-place="s0-legends-00"]');
    await first.focus();
    await page.keyboard.press('Enter');
    const item = page.locator('.cp-menu__item[data-act="call_legend:s0-legends-00"]');
    await expect(item).toBeFocused();
    await expect(item).toHaveClass(/cp-menu__item--act/);
    await expect(item).not.toHaveAttribute('aria-disabled', 'true');
    await expect(item.locator('svg')).toHaveCount(1);
    await expect(item.locator('.cp-menu__l')).toHaveText('Call a Legend');
    await expect(item.locator('.cp-menu__cost')).toHaveText('1 €$');
    await expect(page.locator('.cp-menu .cp-menu__item')).toHaveCount(1);
    await expectNoHiddenIdentity(page, hidden);
    await capture(page, FOLDER, '01-offert');

    await page.keyboard.press('Enter');
    await expect.poll(() => sent.length, READ).toBe(1);
    expect(sent).toEqual([{ seq: start.sequence, actionId: 'call_legend:s0-legends-00' }]);
    await expect(board).toHaveAttribute('data-sequence', String(start.sequence + 1), READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-refused]')).toBeHidden();

    const after = (await served(page, id)).projection;
    expect(after.legendCall).toEqual({ label: 'Call a Legend', cost: 1,
        reason: { cause: 'called', rule: '11.14.2', text: 'une Legend a déjà été appelée ce tour' } });
    const other = legends.locator('.cp-back--legend[data-place]').first();
    await expect(other).toBeVisible(READ);
    await other.click({ button: 'right' });
    const barred = page.locator('.cp-menu .cp-menu__item');
    await expect(barred).toHaveCount(1);
    await expect(barred).toHaveAttribute('aria-disabled', 'true');
    await expect(barred).toHaveClass(/cp-menu__item--act/);
    await expect(barred.locator('.cp-menu__l')).toContainText('Call a Legend');
    await expect(barred.locator('.cp-menu__l small')).toHaveText('une Legend a déjà été appelée ce tour');
    await expect(barred.locator('.cp-menu__cost')).toHaveText('1 €$');
    // Hanako, appelée, est face visible ; son slug est aussi celui d'une Legend cachée adverse : il n'est plus lu.
    const called = ['s0-l1', 'hanako-arasaka-daughter-of-the-emperor'];
    await expectNoHiddenIdentity(page, hidden.filter((one) => !called.includes(one)));
    await capture(page, FOLDER, '02-deja-appele');
    // `aria-disabled` : Playwright ne clique pas un élément éteint sans `force` ; le menu le secoue, rien ne part.
    await barred.click({ force: true });
    await expect(barred).toBeVisible();
    await page.keyboard.press('Escape');
    expect(sent, 'une seule action envoyée').toHaveLength(1);
});

test('une demande ouverte au siège 0 sans fenêtre (`steal`) : le bouton éteint, « une demande est en cours », '
    + 'à la souris et au clavier, rien ne part', async ({ page }) => {
    const { start, sent, board } = await open(page, 'cyberpunk-turn', 'steal');
    const before = start.projection;
    const hidden = hiddenLegendsOf('cyberpunk-turn', 'steal');
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'steal' });
    expect(before.legendCall).toEqual({ label: 'Call a Legend', cost: 1,
        reason: { cause: 'pending', rule: '9.1', text: 'une demande est en cours' } });
    await expect(board).not.toHaveAttribute('data-modal', /./);

    const backs = board.locator('[data-k="p1-legends"] .cp-back--legend[data-place]');
    await expect(backs.first()).toBeVisible();
    await backs.first().click({ button: 'right' });
    const item = page.locator('.cp-menu .cp-menu__item');
    await expect(item).toHaveCount(1);
    await expect(item).toHaveAttribute('data-act', '#cannot-call');
    await expect(item).toHaveAttribute('aria-disabled', 'true');
    await expect(item.locator('svg')).toHaveCount(1);
    await expect(item.locator('.cp-menu__l small')).toHaveText('une demande est en cours');
    await expect(item.locator('.cp-menu__cost')).toHaveText('1 €$');
    await expectNoHiddenIdentity(page, hidden);
    await capture(page, FOLDER, '03-demande-en-cours');
    await item.click({ force: true });
    await expect(item).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.locator('.cp-menu')).toHaveCount(0);

    // Au clavier : le focus sur le dos, Entrée ouvre le menu, le bouton éteint a le focus, Entrée ne fait rien partir.
    await backs.first().focus();
    await page.keyboard.press('Enter');
    const keyed = page.locator('.cp-menu .cp-menu__item[data-act="#cannot-call"]');
    await expect(keyed).toBeFocused();
    await page.keyboard.press('Enter');
    await page.keyboard.press('Escape');
    await expect(page.locator('.cp-menu')).toHaveCount(0);

    // Le dos de l'adversaire reste nu : ni place, ni menu.
    await expect(board.locator('[data-k="p2-legends"] [data-place]')).toHaveCount(0);
    expect(sent, 'aucune action envoyée').toEqual([]);
});

test('`gig-target` : la fenêtre ouverte, aucun menu ; relu à son rang (`?sequence=`), ni fenêtre ni bouton éteint',
    async ({ page }) => {
        const { id, start, sent, board } = await open(page, 'cyberpunk-effects', 'gig-target');
        expect(start.projection.legendCall.reason).toEqual({ cause: 'pending', rule: '10.11.1',
            text: 'une demande est en cours' });
        await expect(board).toHaveAttribute('data-modal', 'react', READ);
        const backs = board.locator('[data-k="p1-legends"] .cp-back--legend[data-place]');
        await backs.first().click({ button: 'right', force: true });
        await expect(page.locator('.cp-menu')).toHaveCount(0);
        await expect(board).toHaveAttribute('data-modal', 'react');

        // Le même rang relu : une lecture, la fenêtre fermée ; le menu du dos ne porte pas l'appel éteint.
        await page.goto(`/sessions/${id}?sequence=${start.sequence}`);
        await expect(board).toHaveAttribute('data-painted', 'true', READ);
        await expect(board).not.toHaveAttribute('data-modal', /./);
        await expect(board.locator('[data-trigger]')).toBeEmpty();
        await backs.first().click({ button: 'right' });
        await expect(page.locator('.cp-menu .cp-menu__item[data-act="#cannot-call"]')).toHaveCount(0);
        await page.keyboard.press('Escape');
        await expectNoHiddenIdentity(page, hiddenLegendsOf('cyberpunk-effects', 'gig-target'));
        expect(sent, 'aucune action envoyée').toEqual([]);
    });
