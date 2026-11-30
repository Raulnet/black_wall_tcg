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
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.23-captures';
const HUMAN = `${TAG}op-pile human`;
const CPU = `${TAG}op-pile cpu`;
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first', 'discard_character', 'choose_option'];

test.setTimeout(600_000);

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

async function create(page, seed) {
    const ids = [await deckId(page, LUFFY), await deckId(page, LUFFY)];
    const created = await api(page, 'post', '/api/sessions', {
        seats: [{ deck: ids[0], controller: 'human', name: HUMAN }, { deck: ids[1], controller: 'cpu', name: CPU }],
        seed,
        matchId: `${TAG}op-pile ${seed}`,
    });

    return created.sessionId;
}

/** La politique de la sonde (celle de la 4.17). */
function answerOf(projection, attacked) {
    const { awaiting: asked, legalActions: acts, arrangements: arranged } = projection;
    if (asked.kind === 'main') {
        const play = acts.find((one) => one.kind === 'play_card');
        const attack = acts.find((one) => one.kind === 'declare_attack' && !attacked.has(one.designates[0]));
        if (play) {
            return play.id;
        }
        if (attack) {
            attacked.add(attack.designates[0]);

            return attack.id;
        }

        return acts.find((one) => one.kind === 'end_main_phase').id;
    }
    if (asked.kind === 'attack_target') {
        const leader = projection.state.seats[1].zones.leader[0].id;

        return (acts.find((one) => one.designates?.[0] === leader) ?? acts[0]).id;
    }
    if (asked.kind === 'pay') {
        return 'pay_cost';
    }
    if (asked.kind === 'target') {
        const pick = acts.find((one) => one.kind === 'choose_target');
        const many = arranged.find((one) => one.kind === 'choose_target');
        if (pick) {
            return pick.id;
        }
        if (many) {
            return `choose_target:${many.candidates.slice(0, many.sizes[0]).join(',')}`;
        }
    }
    const declined = DECLINES.map((kind) => acts.find((one) => one.kind === kind)).find(Boolean);
    if (declined || acts[0]) {
        return (declined ?? acts[0]).id;
    }
    const ranged = arranged.find((one) => one.kind === 'place_in_order');

    return `place_in_order:${ranged.candidates.slice(0, ranged.sizes[0]).join(',')}${ranged.sides ? '=0' : ''}`;
}

async function drive(page, id, until) {
    let attacked = new Set();
    let turn = null;
    for (let guard = 0; guard < 3000; guard += 1) {
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
        expect(projection.outcome).toBeNull();
        if (until(projection)) {
            return projection;
        }
        if (projection.state.turn !== turn) {
            attacked = new Set();
            turn = projection.state.turn;
        }
        if (projection.awaiting?.seat !== 0) {
            expect(projection.advance).toBe(true);
            await api(page, 'post', `/api/sessions/${id}/advance`, { seq: projection.sequence });
            continue;
        }
        await api(page, 'post', `/api/sessions/${id}/action`, { seq: projection.sequence,
            actionId: answerOf(projection, attacked) });
    }
    throw new Error('the rank never came');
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
        const id = await create(page, 2);
        const before = await drive(page, id, mainWithTrashes);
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
        const id = await create(page, 2);
        const before = await drive(page, id, mainWithTrashes);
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
