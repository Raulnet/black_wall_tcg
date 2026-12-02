/*
 * CONSULTER UNE PILE (one-piece E6/4.23) — humain (siège 0) contre CPU, sur une partie réelle.
 *
 * Ce qui précède se joue PAR LES ROUTES, avec la politique de la 4.17 (jouer la première carte offerte, attaquer le
 * Leader adverse une fois par attaquant et par tour, payer, désigner la première cible offerte, refuser le reste) ;
 * la liste Luffy contre elle-même, graine 2, jusqu'au premier rang où le joueur a la main en phase principale et où
 * les deux Trash portent chacun au moins une carte (fiche 4.23, mesures).
 *
 * Un clic sur un Trash ouvre la fenêtre de consultation en lecture seule : ses cartes sont exactement celles du Trash
 * servi, dans l'ordre servi ; « Close » et Échap la referment ; rien n'est envoyé. Puis, pendant le tour adverse, la
 * fenêtre ouverte fait attendre le pas suivant, et la partie reprend à sa fermeture.
 *
 * CHAQUE SCÉNARIO PART D'UNE PARTIE DE FIXTURE (task 242, ADR 0492, 0508, `_fixture.js`) : il revient par retour
 * arrière au point de sa partie — la position où la conduite décrite plus haut ouvrait la page —, relevée sur la
 * partie à graine que ce fichier jouait (la provenance de chaque fixture nomme sa session et sa graine) ; la conduite
 * ne se rejoue plus, la page ouverte joue la suite, ses réponses du CPU déclarées.
 */

import { expect, test } from '@playwright/test';

import { backTo } from './_fixture.js';
import { TAG } from './_game.js';

const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.23-captures';
const CPU = `${TAG}op-pile cpu`;

test.setTimeout(600_000);

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

/** Le point de la partie de fixture, servi : la position que la conduite par les routes cherchait (`until`). */
async function reached(page, id, until = () => true) {
    const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
    expect(until(projection), `le point de la session ${id} n’est plus la position cherchée`).toBe(true);

    return projection;
}

async function open(page, id, errors, sent) {
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    page.on('request', (request) => {
        if (request.method() === 'POST' && /\/(action|advance|concede|rollback)$/.test(request.url())) {
            sent.push(request.url().split('/').pop());
        }
    });
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
}

const state = async (page, id) => (await api(page, 'get', `/api/sessions/${id}/state`)).projection;
const rankOf = async (board) => Number(await board.getAttribute('data-sequence'));
const veilOf = (board) => board.locator('.op-look-veil');
const trashOf = (board, half) => board.locator(`[data-half="${half}"] [data-zone="trash"]`);
const shownIds = (veil) => veil.locator('.op-look__zone[data-zone="pile"] .op-look__item .op-card')
    .evaluateAll((nodes) => nodes.map((node) => node.dataset.id ?? null));
const trashIds = (projection, seat) => projection.state.seats[seat].zones.trash.map((one) => one.id);
const mainWithTrashes = (projection) => projection.awaiting?.seat === 0 && projection.awaiting.kind === 'main'
    && trashIds(projection, 0).length > 0 && trashIds(projection, 1).length > 0;

test('consulter son Trash et celui de l’adversaire : les cartes servies, dans l’ordre ; fermer ; rien n’est envoyé',
    async ({ page }) => {
        const errors = [];
        const sent = [];
        const { id } = await backTo(page, 'onepiece-pile-consult', 'consult');
        const before = await reached(page, id, mainWithTrashes);
        const board = await open(page, id, errors, sent);
        await expect(board).toHaveAttribute('data-sequence', String(before.sequence), { timeout: 60_000 });
        await expect(board.locator('[data-ask] [data-ask-kind="main"]')).toBeVisible({ timeout: 60_000 });
        const veil = veilOf(board);

        // Son Trash : un clic, la fenêtre en lecture seule, les cartes du Trash servi dans l'ordre servi.
        await trashOf(board, 'bottom').click();
        await expect(veil).toBeVisible();
        await expect(veil.locator('.op-modal')).toHaveClass(/is-readonly/);
        await expect(veil.locator('.op-modal__title')).toHaveText('Your Trash');
        await expect(veil.locator('.op-cartouche')).toHaveText(`Cards: ${trashIds(before, 0).length}`);
        await expect(veil.locator('[data-act]')).toHaveCount(1);
        await expect(veil.locator('[data-act="close"]')).toHaveText('Close Esc');
        await expect.poll(() => shownIds(veil)).toEqual(trashIds(before, 0));
        await expect(veil.locator('.op-look__acts')).toHaveCount(0);
        // La fenêtre écoute son bouton une fois ses cartes sorties de la pile : il a alors le focus.
        await expect(veil.locator('[data-act="close"]')).toBeFocused();
        await shot(page, 'op-pile-mine');
        await page.keyboard.press('Escape');
        await expect(veil).toHaveCount(0);

        // Celui de l'adversaire : le sien ; « Close » referme.
        await trashOf(board, 'top').click();
        await expect(veil.locator('.op-modal__title')).toHaveText('Your opponent\'s Trash');
        await expect.poll(() => shownIds(veil)).toEqual(trashIds(before, 1));
        await expect(veil.locator('[data-act="close"]')).toBeFocused();
        await shot(page, 'op-pile-theirs');
        await veil.locator('[data-act="close"]').click();
        await expect(veil).toHaveCount(0);

        // Rien n'a été envoyé, le rang est le même, et la Demande attend toujours le joueur.
        expect(sent).toEqual([]);
        expect(await rankOf(board)).toBe(before.sequence);
        expect((await state(page, id)).sequence).toBe(before.sequence);
        await expect(board.locator('[data-ask] [data-answer="end_main_phase"]')).toBeVisible();
        expect(errors).toEqual([]);
    });

test('pendant le tour adverse : la fenêtre ouverte fait attendre le pas suivant, la partie reprend à sa fermeture',
    async ({ page }) => {
        const errors = [];
        const sent = [];
        const { id } = await backTo(page, 'onepiece-pile-their-turn', 'their-turn');
        const before = await reached(page, id, mainWithTrashes);
        const board = await open(page, id, errors, sent);
        const end = board.locator('[data-ask] [data-ask-kind="main"] [data-answer="end_main_phase"]');
        await expect(end).toBeVisible({ timeout: 60_000 });
        await end.click();
        // Le tour adverse se joue pas à pas : un clic pendant un pas animé n'ouvre rien, le suivant l'ouvre.
        const veil = veilOf(board);
        await expect.poll(async () => {
            if (await veil.count() === 0 && await rankOf(board) > before.sequence + 1) {
                await trashOf(board, 'top').click({ force: true }).catch(() => {});
            }

            return veil.count();
        }, { timeout: 60_000, intervals: [150] }).toBe(1);
        await expect(veil.locator('.op-modal__title')).toHaveText('Your opponent\'s Trash');
        await expect(veil.locator('[data-act="close"]')).toBeFocused();
        const held = await rankOf(board);
        expect(held).toBeGreaterThan(before.sequence + 1);
        expect((await state(page, id)).state.activeSeat).toBe(1);
        await shot(page, 'op-pile-their-turn');
        // Ouverte trois secondes : aucun pas n'est joué à l'écran (une réponse déjà en vol attend sa fermeture).
        await page.waitForTimeout(3_000);
        expect(await rankOf(board)).toBe(held);
        expect((await state(page, id)).sequence).toBeLessThanOrEqual(held + 1);
        await page.keyboard.press('Escape');
        await expect(veil).toHaveCount(0);
        // Fermée : la partie reprend, pas à pas.
        await expect.poll(() => rankOf(board), { timeout: 120_000 }).toBeGreaterThan(held);
        expect(sent).toContain('advance');
        expect(errors).toEqual([]);
    });
