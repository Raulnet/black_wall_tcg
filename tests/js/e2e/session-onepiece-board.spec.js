/*
 * LE PLATEAU ONE PIECE SE RELIT À CHAQUE RANG (one-piece E6/4.2) — une partie CPU contre CPU jouée par
 * `POST /api/sessions/{id}/advance`, puis le plateau ouvert à trois rangs par `?sequence=N` : l'origine (les deux
 * Leaders, les decks pleins, ni main ni Vie), la fin de la mise en place (cinq cartes en main, la Vie posée) et un
 * rang de milieu de partie.
 *
 * Le plateau est en LECTURE SEULE : le parcours ne clique rien, il lit ce que `/state` sert au rang demandé et ce que
 * l'écran en dessine. Les trois captures (`test-results/op-board-*.png`) sont celles que la fiche dépose pour être
 * comparées à l'épreuve `op-anim-kit.html`.
 *
 * Aucune classe `.op-*` hors d'un `.op-ink` dans la page RENDUE (ADR 0184), état dessiné compris.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';

async function state(page, id, sequence = null) {
    const query = sequence === null ? '' : `?sequence=${sequence}`;

    return (await (await page.request.get(`/api/sessions/${id}/state${query}`)).json()).data;
}

/** Avance d'un pas tant que `until` ne tient pas sur le dernier état ; rend ce dernier état. */
async function advanceUntil(page, id, until, bound = 400) {
    for (let i = 0; i < bound; i += 1) {
        const data = await state(page, id);
        if (until(data.projection.state)) {
            return data;
        }
        const response = await page.request.post(`/api/sessions/${id}/advance`, { data: { seq: data.sequence } });
        expect(response.status(), await response.text()).toBe(200);
        if ((await response.json()).data?.step === null) {
            return state(page, id);
        }
    }
    throw new Error('the game did not reach the expected state');
}

/** Une capture du plateau seul : la barre de débogage du serveur `dev` de l'e2e n'appartient pas à l'écran. */
async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
}

async function expectInsideInk(page) {
    const outside = await page.evaluate(() => [...document.querySelectorAll('[class]')]
        .filter((node) => [...node.classList].some((name) => name.startsWith('op-')) && !node.closest('.op-ink'))
        .length);
    expect(outside).toBe(0);
}

test('le plateau One Piece d’une partie CPU contre CPU, relu à l’origine, après la mise en place et en jeu', async ({
    page,
}) => {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await page.request.post('/api/sessions', {
        data: {
            seats: decks.map((deck, i) => ({ deck, controller: 'cpu', name: `${TAG}op-board cpu${i}` })),
            seed: 4242,
            matchId: `${TAG}op-board`,
        },
    });
    expect(created.status(), await created.text()).toBe(201);
    const id = (await created.json()).data.sessionId;

    // L'origine : les deux Leaders posés, les decks pleins, ni main ni Vie (ADR 0365).
    await page.goto(`/sessions/${id}?sequence=0`);
    const board = page.locator('[data-op-board]');
    await expect(board).toHaveAttribute('data-sequence', '0');
    const bottom = board.locator('[data-half="bottom"]');
    const top = board.locator('[data-half="top"]');
    await expect(bottom.locator('[data-zone="lead"] .op-card')).toHaveAttribute('data-card', 'OP16-001');
    await expect(top.locator('[data-zone="lead"] .op-card')).toHaveAttribute('data-card', 'OP16-022');
    await expect(bottom.locator('[data-zone="deck"] .op-zone__n')).toHaveText('50');
    await expect(top.locator('[data-zone="deck"] .op-zone__n')).toHaveText('50');
    await expect(bottom.locator('[data-zone="dond"] .op-zone__n')).toHaveText('10');
    await expect(board.locator('[data-hand="bottom"] .op-card')).toHaveCount(0);
    await expect(board.locator('[data-mid] .op-turn')).toContainText('Setup');
    await expect(board.locator('.op-log li')).toHaveCount(0);
    await expectInsideInk(page);
    await shot(page, 'op-board-origin');

    // La mise en place jouée par `/advance` : le premier tour ouvert, la Vie posée.
    const setUp = await advanceUntil(page, id, (s) => s.turn >= 1);
    await page.goto(`/sessions/${id}?sequence=${setUp.sequence}`);
    await expect(board).toHaveAttribute('data-sequence', String(setUp.sequence));
    const life = setUp.projection.state.seats.map((seat) => seat.zones.life.length);
    expect(life[0]).toBeGreaterThan(0);
    await expect(bottom.locator('[data-zone="life"] .op-life > li:not(.is-gone)')).toHaveCount(life[0]);
    await expect(top.locator('[data-zone="life"] .op-life > li:not(.is-gone)')).toHaveCount(life[1]);
    const hand = setUp.projection.state.seats[0].zones.hand.length;
    expect(hand).toBeGreaterThanOrEqual(5);
    await expect(board.locator('[data-hand="bottom"] .op-card:not(.is-facedown)')).toHaveCount(hand);
    await expect(board.locator('[data-hand="top"] .op-card.is-facedown'))
        .toHaveCount(setUp.projection.state.seats[1].zones.hand.length);
    await expect(board.locator('[data-mid] .op-turn')).toContainText('Turn 1');
    await expectInsideInk(page);
    await shot(page, 'op-board-setup');

    // En cours de partie : quelques tours plus loin, le dernier état, relu sans rang.
    const later = await advanceUntil(page, id, (s) => s.turn >= 5 || s.outcome !== null);
    await page.goto(`/sessions/${id}`);
    await expect(board).toHaveAttribute('data-sequence', String(later.sequence));
    await expect(board.locator('[data-mid] .op-turn')).toContainText(`Turn ${later.projection.state.turn}`);
    await expectInsideInk(page);
    await shot(page, 'op-board-midgame');

    // Et l'origine se relit toujours à l'identique.
    await page.goto(`/sessions/${id}?sequence=0`);
    await expect(board.locator('[data-hand="bottom"] .op-card')).toHaveCount(0);
});
