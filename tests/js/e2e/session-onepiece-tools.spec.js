/*
 * LE LIEN « GAMES » DE LA BARRE D'OUTILS, EN BOUTON (one-piece E6/4.35) — une partie humain contre CPU ouverte, la
 * barre d'outils lue telle que le navigateur la peint : le retour à la liste des parties est un bouton de la barre
 * (44 × 44, le cadre, l'icône, l'encre du survol) qui reste un lien, et le rang reste l'étiquette qu'il est.
 *
 * La capture de la barre va dans `4.35-captures/` ; celle du retour en premier, flèche à gauche, dans
 * `4.37.1-captures/` (E6/4.37.1).
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.35-captures';

test('« games » est un bouton de la barre qui reste un lien vers la liste des parties du jeu', async ({ page }) => {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await page.request.post('/api/sessions', {
        data: {
            seats: [{ deck: decks[0], controller: 'human', name: `${TAG}op-tools human` },
                { deck: decks[1], controller: 'cpu', name: `${TAG}op-tools cpu` }],
            seed: 3,
            matchId: `${TAG}op-tools`,
        },
    });
    expect(created.status(), await created.text()).toBe(201);
    await page.goto(`/sessions/${(await created.json()).data.sessionId}`);
    const board = page.locator('[data-op-board]');
    await expect(board.locator('[data-answer="play_first"]')).toBeVisible();

    const tools = board.locator('nav.op-tools');
    const games = tools.getByRole('link', { name: 'games' });
    await expect(games).toHaveClass('op-tools__btn');
    await expect(games).toHaveAttribute('title', 'Games played');
    await expect(games).toHaveText('');
    await expect(games.locator('svg')).toHaveCount(1);
    // Son icône est une flèche de sortie (E6/4.36.1, ADR 0460) : la porte et la flèche, plus la grille de quatre carrés.
    await expect(games.locator('svg rect')).toHaveCount(0);
    await expect(games.locator('svg path')).toHaveCount(3);
    await expect(games.locator('svg')).toHaveAttribute('viewBox', '0 0 24 24');
    await expect(games.locator('svg')).toHaveAttribute('stroke-width', '2');
    // Le premier enfant de la barre, avant « reprendre », et sa flèche pointe vers la GAUCHE (E6/4.37.1, ADR 0465) :
    // la pointe est le point le plus à gauche du dessin, la porte à droite.
    await expect(tools.locator('> *').first()).toHaveAttribute('href', /\/sessions\?game=\d+$/);
    await expect(tools.locator('> *').nth(1)).toHaveAttribute('title', 'Resume at the start of a turn (to come)');
    const arrow = await games.locator('svg path').evaluateAll((paths) => paths.map((one) => {
        const box = one.getBBox();

        return { x: box.x, width: box.width };
    }));
    const [door, head, shaft] = arrow;
    expect(head.x).toBe(3);
    expect(shaft.x).toBe(3);
    expect(door.x).toBeGreaterThan(head.x + head.width);
    const hands = tools.locator('[data-tool="hands"]');
    const size = async (node) => node.evaluate((n) => {
        const box = n.getBoundingClientRect();
        const style = getComputedStyle(n);
        return { width: box.width, height: box.height, border: style.borderTopWidth, color: style.color,
            background: style.backgroundColor };
    });
    const link = await size(games);
    const button = await size(hands);
    // Le soulignement d'un lien (Bootstrap) n'est pas comparé : il reste calculé et ne peint rien, le bouton ne porte
    // aucun texte (fiche 4.35, écarts).
    expect(link).toEqual(button);
    await expect(tools.locator('.op-tools__label[data-rank]')).toHaveCount(1);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await tools.screenshot({ path: `${CAPTURES}/op-tools-after.png` });
    await tools.screenshot({ path: '../../docs/tasks/one-piece/E6-plateau/4.36.1-captures/op-tools-exit.png' });
    await tools.screenshot({ path: '../../docs/tasks/one-piece/E6-plateau/4.37.1-captures/op-tools-back-first.png' });

    // Le survol prend l'encre de guidage des autres boutons ; le clic suit le lien, sans JS.
    await games.hover();
    const hovered = await size(games);
    await hands.hover();
    expect(hovered.background).toBe((await size(hands)).background);
    await games.click();
    await expect(page).toHaveURL(/\/sessions(\?|$)/);
});
