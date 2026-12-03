/*
 * LES TOUCHES DU PLATEAU ET LEUR LISTE (one-piece E6/4.28) — humain (siège 0) contre CPU, les deux listes de
 * démonstration.
 *
 * Le premier scénario ouvre l'outil « ? » (le bouton, puis la touche) : la feuille de l'épreuve, ses trois groupes,
 * une ligne par touche déclarée au registre (`board-keys.js`) ; Échap la ferme.
 *
 * Le second joue un TOUR ENTIER AU CLAVIER, sans un clic : `1` (jouer en premier), `Entrée` (garder la main), `F` au
 * tour 1 ; au tour 3, `Tab` entre dans le plateau et les flèches parcourent les cartes offertes (jamais une autre),
 * `Entrée` prend un Personnage de la main, `Entrée` le pose, `Entrée` paie ; `Tab` mène à une DON!! redressée,
 * `Entrée` la prend, `Entrée` la donne ; `F` finit le tour.
 *
 * CHAQUE SCÉNARIO PART D'UNE PARTIE DE FIXTURE (task 242, `_fixture.js`) : le point `end-turn` de
 * `onepiece-end-turn-end-turn` (la mise en place, graine 3 : le joueur commence), réutilisé tel quel — les gestes
 * du joueur sont libres, et le tour 2 du CPU est celui que la partie déclare. Aucune fixture n'est enregistrée.
 */

import { expect, test } from '@playwright/test';

import { backTo } from './_fixture.js';
import { TAG } from './_game.js';
import { GROUPS, KEYS } from '../../../public/js/session-onepiece/board-keys.js';
import { OFFERED } from '../../../public/js/session-onepiece/board-keys-gesture.js';

const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.28-captures';
const HUMAN = `${TAG}op-end human`;

/** La page ouverte, ses erreurs de console relevées et les `POST /action` qu'elle envoie comptés (`sent`). */
async function open(page, id, errors, sent = []) {
    page.on('console', (message) => {
        // Une image de carte que la base e2e ne sert pas n'est pas une erreur de l'écran (fiche 4.2).
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    page.on('request', (request) => {
        if (request.method() === 'POST' && /\/action$/.test(request.url())) {
            sent.push(request.postDataJSON().actionId);
        }
    });
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

async function shot(locator, name) {
    await locator.page().addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await locator.screenshot({ path: `${CAPTURES}/${name}.png` });
}

const api = async (page, url) => {
    const body = await (await page.request.get(url)).json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

const endTurn = (board) => board.locator('[data-ask] [data-ask-kind="main"] [data-answer="end_main_phase"]');
const logTexts = (board) => board.locator('[data-log] .op-log__what').allTextContents();
const rank = async (board) => Number(await board.getAttribute('data-sequence'));

/** La demande `main` du joueur posée, au tour dit, aucun pas en train d'être joué. */
async function untilMain(page, board, id, turn) {
    await expect.poll(async () => {
        const { projection } = await api(page, `/api/sessions/${id}/state`);

        return `${projection.state.turn} ${projection.awaiting?.kind}`;
    }, { timeout: 90_000 }).toBe(`${turn} main`);
    await expect(board.locator('[data-mid] .op-turn')).toContainText(`Turn ${turn}`, { timeout: 90_000 });
    await expect(endTurn(board)).toBeVisible({ timeout: 90_000 });
    await expect(board.locator('[data-skip]')).toBeHidden({ timeout: 90_000 });
}

/** Ce qui a le focus : la carte (son identité, sa DON!!), et si l'offre l'a rendue prenable. */
const focused = (page) => page.evaluate((offered) => {
    const node = document.activeElement;

    return { id: node?.dataset?.id ?? null, don: node?.dataset?.don ?? null, offered: Boolean(node?.matches?.(offered)),
        hand: Boolean(node?.closest?.('[data-hand="bottom"]')), cost: Boolean(node?.closest?.('[data-zone="cost"]')) };
}, OFFERED);

/** `Tab` jusqu'à ce que le focus vérifie `wanted` (au plus `max` pressions). */
async function tabUntil(page, wanted, max = 40) {
    for (let i = 0; i < max; i += 1) {
        await page.keyboard.press('Tab');
        const now = await focused(page);
        if (wanted(now)) {
            return now;
        }
    }
    throw new Error('le focus n’a pas atteint la carte voulue');
}

test('l’outil « ? » : la feuille de l’épreuve, une ligne par touche déclarée ; la touche « ? » l’ouvre, Échap la ferme',
    async ({ page }) => {
        const errors = [];
        const { id } = await backTo(page, 'onepiece-end-turn-end-turn', 'end-turn');
        const board = await open(page, id, errors);
        await expect(board.locator('[data-answer="play_first"]')).toBeVisible({ timeout: 30_000 });

        const tool = board.locator('.op-tools [data-tool="keys"]');
        const veil = board.locator('[data-keys]');
        await expect(tool).toBeEnabled();
        await expect(tool).toHaveAttribute('title', 'Board keys');
        await expect(veil).toBeHidden();
        await tool.click();
        await expect(veil).toBeVisible();
        await expect(tool).toHaveAttribute('aria-expanded', 'true');
        await expect(veil.locator('.op-modal__title')).toHaveText('Board keys');
        await expect(veil.locator('.op-keys__group')).toHaveText(['Game', 'Reading', 'Tools']);
        await expect(veil.locator('.op-keys__row')).toHaveCount(KEYS.length);
        const ids = GROUPS.flatMap((group) => KEYS.filter((one) => one.group === group).map((one) => one.id));
        expect(await veil.locator('.op-keys__row').evaluateAll((rows) => rows.map((row) => row.dataset.keyId)))
            .toEqual(ids);
        await expect(veil.locator('[data-key-id="hands"]')).toHaveText('SpaceShow / hide the hands');
        await expect(veil.locator('[data-key-id="list"]')).toHaveText('?This list');
        await expect(veil.locator('[data-keys-close]')).toBeFocused();
        await shot(veil.locator('.op-modal'), 'op-keys-list');
        // La liste dépasse la colonne : la feuille défile jusqu'aux Outils.
        await veil.locator('.op-modal').evaluate((modal) => {
            modal.scrollTop = modal.scrollHeight;
        });
        await expect(veil.locator('[data-key-id="close"]')).toBeInViewport();
        await shot(veil.locator('.op-modal'), 'op-keys-list-end');

        // Pendant la feuille, le plateau n'entend rien : `1` ne joue pas en premier.
        await page.keyboard.press('1');
        await page.keyboard.press('Escape');
        await expect(veil).toBeHidden();
        await expect(tool).toHaveAttribute('aria-expanded', 'false');
        await expect(board.locator('[data-answer="play_first"]')).toBeVisible();

        await page.keyboard.press('?');
        await expect(veil).toBeVisible();
        await page.keyboard.press('?');
        await expect(veil).toBeHidden();
        await page.keyboard.press('?');
        await veil.click({ position: { x: 5, y: 5 } });
        await expect(veil).toBeHidden();
        expect(errors).toEqual([]);
    });

test('un tour entier au clavier : parcourir la main, jouer une carte, donner une DON!!, finir le tour', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const { id } = await backTo(page, 'onepiece-end-turn-end-turn', 'end-turn');
    const board = await open(page, id, errors, sent);

    // Tour 1 : `1` joue en premier, `Entrée` garde la main, `F` finit le tour.
    await expect(board.locator('[data-answer="play_first"]')).toBeVisible({ timeout: 30_000 });
    await page.keyboard.press('1');
    const look = page.locator('.op-look-veil');
    await expect(look.locator('[data-act="keep"]')).toBeFocused({ timeout: 30_000 });
    await page.keyboard.press('Enter');
    await expect(look).toHaveCount(0);
    await untilMain(page, board, id, 1);
    await page.keyboard.press('f');
    await untilMain(page, board, id, 3);

    // Tour 3 : ce que le serveur offre de jouer depuis la main, et les DON!! redressées.
    const { projection } = await api(page, `/api/sessions/${id}/state`);
    const playable = projection.legalActions.filter((one) => one.kind === 'play_card').map((one) => one.designates[0]);
    const hand = projection.state.seats[0].zones.hand.map((card) => card.id);
    const dons = projection.state.seats[0].don.filter((don) => don.state === 'active').length;
    // Un Personnage de la main, payé sans prendre toutes les DON!! redressées : il en reste une à donner.
    const target = await board.evaluate((root, { playable, hand, dons }) => {
        const catalogue = JSON.parse(root.dataset.cards);
        const number = (id) => root.querySelector(`[data-hand="bottom"] > .op-card[data-id="${id}"]`)?.dataset.card;

        return playable.find((id) => hand.includes(id) && catalogue[number(id)]?.category === 'personnage'
            && catalogue[number(id)].cost < dons) ?? null;
    }, { playable, hand, dons });
    expect(target, 'une carte de la main jouable au tour 3').toBeTruthy();
    sent.splice(0);

    // `Tab` entre dans le plateau sur une carte offerte ; les flèches parcourent les seules cartes offertes.
    const first = await tabUntil(page, (now) => now.offered);
    const seen = [first];
    for (let i = 0; i < 30; i += 1) {
        await page.keyboard.press('ArrowRight');
        const now = await focused(page);
        expect(now.offered, 'une flèche ne pose le focus que sur une carte offerte').toBe(true);
        if (now.id === first.id && now.don === first.don) {
            break;
        }
        seen.push(now);
    }
    expect(seen.filter((one) => one.hand).map((one) => one.id).sort())
        .toEqual(playable.filter((card) => hand.includes(card)).sort());
    expect(seen.some((one) => one.cost), 'les DON!! redressées se parcourent aussi').toBe(true);
    // `←` revient en arrière : de la première carte, à la dernière.
    await page.keyboard.press('ArrowLeft');
    expect(await focused(page)).toEqual(seen.at(-1));
    await page.keyboard.press('ArrowRight');
    expect(await focused(page)).toEqual(first);

    // Jusqu'à la carte voulue, aux flèches ; `Entrée` la prend, `Entrée` la pose, `Entrée` paie.
    while ((await focused(page)).id !== target) {
        await page.keyboard.press('ArrowRight');
    }
    await shot(board, 'op-keys-browse');
    const before = await rank(board);
    await page.keyboard.press('Enter');
    await expect(board.locator(`.op-card[data-id="${target}"]`)).toHaveClass(/is-held/);
    await expect(board.locator('.is-over')).toHaveCount(1);
    await page.keyboard.press('Enter');
    await expect(board.locator('[data-ask] [data-ask-kind="pay"]')).toBeVisible();
    await page.keyboard.press('Enter');
    await expect.poll(async () => (await logTexts(board)).some((line) => line.startsWith(`${HUMAN} play `)),
        { timeout: 30_000 }).toBe(true);
    await untilMain(page, board, id, 3);
    expect(await rank(board)).toBeGreaterThan(before);
    await expect(board.locator(`[data-half="bottom"] [data-zone="chars"] .op-card[data-id="${target}"]`))
        .toHaveCount(1);

    // `Tab` mène à une DON!! redressée ; `Entrée` la prend, `Entrée` la donne (la première destination servie).
    await tabUntil(page, (now) => now.cost && now.offered, 60);
    await page.keyboard.press('Enter');
    await expect(board.locator('.op-don__card.is-held')).toHaveCount(1);
    await page.keyboard.press('Enter');
    await expect.poll(async () => (await logTexts(board)).some((line) => line.startsWith(`${HUMAN} give 1 DON!! to `)),
        { timeout: 30_000 }).toBe(true);
    await untilMain(page, board, id, 3);

    // `F` finit le tour.
    await page.keyboard.press('f');
    await expect.poll(async () => (await logTexts(board)).includes(`${HUMAN} end the turn`), { timeout: 30_000 })
        .toBe(true);
    expect(sent[0]).toBe(`play_card:${target}`);
    expect(sent).toContain('pay_cost');
    expect(sent.some((one) => one.startsWith('give_don:'))).toBe(true);
    expect(sent.at(-1)).toBe('end_main_phase');
    expect(errors).toEqual([]);
});
