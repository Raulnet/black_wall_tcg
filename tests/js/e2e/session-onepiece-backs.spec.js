/*
 * LE DOS DES CARTES SUR LE PLATEAU (one-piece E6/4.36) — humain (siège 0) contre CPU, les deux listes de
 * démonstration, la graine 3 (le joueur joue en premier). La feuille applicative `op-app.css` branche les trois dos et
 * la face des DON!! que le thème laisse à `none` ; le parcours LIT ce que le navigateur peint à chaque endroit où une
 * carte est de dos — les deux decks, les deux decks DON!!, la main adverse, la Vie des deux sièges, une carte née de
 * dos pendant une animation (un observateur note chaque carte de dos insérée et l'image qu'elle porte) — et la face
 * des DON!! de la zone de Coût.
 *
 * Les deux captures vont dans `4.36-captures/` : la mise en place (le mulligan ouvert) et la partie en cours (le
 * tour 3 du joueur, après le premier tour du CPU).
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.36-captures';
const RESIZED_CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.36.1-captures';
const HUMAN = `${TAG}op-backs human`;
const CPU = `${TAG}op-backs cpu`;
const IMAGES = '/images/game/one_piece/';
const BACK = `${IMAGES}back-deck.png`;
const BACK_DON = `${IMAGES}back-don.png`;
const FACE_DON = `${IMAGES}don_face.jpg`;

/** Chaque carte de dos insérée pendant la partie, avec l'image que le navigateur lui peint à l'image suivante. */
function observe() {
    window.__born = [];
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            m.addedNodes.forEach((node) => {
                if (node.nodeType !== 1) {
                    return;
                }
                const cards = node.matches('.op-card.is-facedown') ? [node]
                    : [...node.querySelectorAll('.op-card.is-facedown')];
                cards.forEach((card) => requestAnimationFrame(() => {
                    if (card.isConnected && card.classList.contains('is-facedown')) {
                        window.__born.push({ image: getComputedStyle(card).backgroundImage,
                            don: card.classList.contains('op-card--don') });
                    }
                }));
            });
        }
    }).observe(document, { subtree: true, childList: true });
}

async function create(page) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await page.request.post('/api/sessions', {
        data: {
            seats: [{ deck: decks[0], controller: 'human', name: HUMAN },
                { deck: decks[1], controller: 'cpu', name: CPU }],
            seed: 3,
            matchId: `${TAG}op-backs`,
        },
    });
    expect(created.status(), await created.text()).toBe(201);

    return (await created.json()).data.sessionId;
}

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
}

/** L'image peinte (`background-image`) de chaque élément que `selector` désigne. */
const painted = (board, selector) => board.locator(selector)
    .evaluateAll((nodes) => nodes.map((node) => getComputedStyle(node).backgroundImage));

/** Chaque élément désigné peint `file`, et il y en a au moins `min`. */
async function expectPainted(board, selector, file, min = 1) {
    const images = await painted(board, selector);
    expect(images.length, selector).toBeGreaterThanOrEqual(min);
    images.forEach((image) => expect(image, selector).toContain(file));
}

const endTurn = (board) => board.locator('[data-ask] [data-ask-kind="main"] [data-answer="end_main_phase"]');

test('chaque carte de dos montre le dos du jeu, chaque DON!! piochée sa face ; les fichiers sont servis', async ({
    page,
}) => {
    for (const file of ['back-deck.png', 'back-don.png', 'back-leader.png', 'don_face.jpg']) {
        const response = await page.request.get(`${IMAGES}${file}`);
        expect(response.status(), file).toBe(200);
    }
    const id = await create(page);
    await page.addInitScript(observe);
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-op-board]');

    // La mise en place : les decks et les decks DON!! des deux sièges sont de dos dès le premier rang posé.
    await board.locator('[data-answer="play_first"]').click();
    const look = page.locator('.op-look-veil');
    await expect(look.locator('[data-act="keep"]')).toBeFocused({ timeout: 30_000 });
    await expectPainted(board, '[data-zone="deck"] .op-pile', BACK, 2);
    await expectPainted(board, '[data-zone="dond"] .op-pile--don', BACK_DON, 2);
    await expectPainted(board, '[data-hand="top"] > .op-card.is-facedown', BACK, 5);
    await shot(page, 'op-backs-setup');
    await page.keyboard.press('Enter');
    await expect(look).toHaveCount(0);

    // Le tour 1 du joueur, puis celui du CPU, jusqu'au tour 3 : la Vie posée, une DON!! en Coût, la main adverse.
    await expect(endTurn(board)).toBeVisible({ timeout: 90_000 });
    await endTurn(board).click();
    await expect(board.locator('[data-mid] .op-turn')).toContainText('Turn 3', { timeout: 120_000 });
    await expect(endTurn(board)).toBeVisible({ timeout: 60_000 });
    await expect(board.locator('.op-banner')).toHaveCount(0);
    await expect(board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card')).toHaveCount(3);
    await expectPainted(board, '[data-zone="deck"] .op-pile', BACK, 2);
    await expectPainted(board, '[data-zone="dond"] .op-pile--don', BACK_DON, 2);
    await expectPainted(board, '[data-hand="top"] > .op-card.is-facedown', BACK);
    await expectPainted(board, '[data-half="bottom"] .op-life .op-card.is-facedown', BACK, 1);
    await expectPainted(board, '[data-half="top"] .op-life .op-card.is-facedown', BACK, 1);
    await expectPainted(board, '[data-zone="cost"] .op-don__card', FACE_DON, 3);
    await shot(page, 'op-backs-in-game');
    // Le dos allégé (E6/4.36.1, ADR 0460) : servi au gabarit des dos de Riftbound, et peint à l'identique.
    const natural = await page.evaluate(async (src) => {
        const image = new Image();
        image.src = src;
        await image.decode();
        return [image.naturalWidth, image.naturalHeight];
    }, BACK);
    expect(natural).toEqual([515, 719]);
    await page.screenshot({ path: `${RESIZED_CAPTURES}/op-back-deck-515x719.png` });

    // Les cartes nées de dos pendant les animations (la Vie posée, les pioches adverses) : toutes portent un dos.
    const born = await page.evaluate(() => window.__born);
    expect(born.length).toBeGreaterThan(0);
    born.forEach(({ image, don }) => expect(image).toContain(don ? BACK_DON : BACK));
});
