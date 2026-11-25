/*
 * DONNER DES DON!! AU GLISSER (one-piece E6/4.6.1) — humain (siège 0) contre CPU, les deux listes de démonstration. La
 * graine 7 fait commencer le CPU : au tour 2, le joueur a deux DON!! redressées et son seul Leader sur le terrain, le
 * rang de la 4.6.
 *
 * Le glisser est celui de l'épreuve (`op-dnd.js`), branché par `board-drag.js` : la souris le joue par
 * `page.mouse` (au-delà des 6 px du seuil, par pas), le clavier par Entrée, →, Entrée. Les gestes au clic de la 4.6
 * restent ceux de `session-onepiece-give-don.spec.js`.
 *
 * Une DON!! se prend par sa TÊTE, comme à la 4.6 : à 1 600 × 900, l'éventail de la main couvre le reste de la zone de
 * Coût. `op-anim.css` laisse passer le pointeur ENTRE les cartes de la main, pas sous elles (fiche 4.6.1, question 1).
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const HUMAN = `${TAG}op-drag human`;
const CPU = `${TAG}op-drag cpu`;

async function create(page, seed, label) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await page.request.post('/api/sessions', {
        data: {
            seats: [{ deck: decks[0], controller: 'human', name: HUMAN },
                { deck: decks[1], controller: 'cpu', name: CPU }],
            seed,
            matchId: `${TAG}op-drag ${label}`,
        },
    });
    expect(created.status(), await created.text()).toBe(201);

    return (await created.json()).data.sessionId;
}

/**
 * La page ouverte, ses erreurs de console relevées (`errors`) — les images de carte refusées exceptées (4.5) — et les
 * `POST /action` qu'elle envoie comptés (`sent`).
 */
async function open(page, id, errors, sent) {
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    page.on('request', (request) => {
        if (request.method() === 'POST' && /\/action$/.test(request.url())) {
            sent.push(request.postDataJSON());
        }
    });
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
}

const api = async (page, method, url) => {
    const response = await page.request[method](url);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

const logTexts = (board) => board.locator('[data-log] .op-log__what').allTextContents();
const endTurn = (board) => board.locator('[data-ask] [data-ask-kind="main"] [data-answer="end_main_phase"]');
const activeDons = (board) => board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card:not(.is-rested)');
const leader = (board) => board.locator('[data-half="bottom"] [data-zone="lead"] .op-card');
const held = (board) => board.locator('.op-drag-layer > .op-don__card');
const rank = async (board) => Number(await board.getAttribute('data-sequence'));
const gives = async (board) => (await logTexts(board)).filter((line) => line.startsWith(`${HUMAN} give `));

async function untilMain(page, board) {
    const look = page.locator('.op-look-veil');
    await expect(look.locator('[data-act="keep"]')).toBeFocused({ timeout: 30_000 });
    await page.keyboard.press('Enter');
    await expect(look).toHaveCount(0);
    await expect(endTurn(board)).toBeVisible({ timeout: 90_000 });
    await expect(board.locator('[data-mid] .op-turn')).toContainText('Turn 2');
    await expect(activeDons(board)).toHaveCount(2);
}

/** Ce que le serveur offre de donner, pour `n` DON!! : les identifiants. */
async function offered(page, id, n) {
    const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);

    return projection.legalActions.filter((action) => action.kind === 'give_don' && action.value === n)
        .map((action) => action.id);
}

/** Le don joué et la page revenue à la demande `main`, au dernier rang du serveur. */
async function settled(page, board, id, before) {
    await expect.poll(async () => {
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
        const posedRank = await rank(board);

        return posedRank > before && posedRank === projection.sequence && projection.awaiting?.kind === 'main';
    }, { timeout: 30_000 }).toBe(true);
    await expect(endTurn(board)).toBeVisible();
    await expect(held(board)).toHaveCount(0);
}

const centre = async (locator) => {
    const box = await locator.boundingBox();

    return { x: box.x + box.width / 2, y: box.y + box.height / 2 };
};

/** Où prendre une DON!! : ce qui dépasse de la main, sa tête (la position du clic des scénarios de la 4.6). */
const TOP = { position: { x: 30, y: 8 } };
const head = async (locator) => {
    const box = await locator.boundingBox();

    return { x: box.x + TOP.position.x, y: box.y + TOP.position.y };
};

/** Prend la DON!! `from` à la souris, par sa tête, et la mène au point `to` par pas ; le bouton reste enfoncé. */
async function hold(page, from, to) {
    const a = await head(from);
    const b = await to;
    await page.mouse.move(a.x, a.y);
    await page.mouse.down();
    await page.mouse.move(a.x + 3, a.y - 3);
    await page.mouse.move(b.x, b.y, { steps: 12 });
}

test('une DON!! glissée sur le Leader à la souris : la languette « ×1 », la ligne au journal', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 7, 'one');
    const board = await open(page, id, errors, sent);
    await untilMain(page, board);
    sent.splice(0);
    const ace = await leader(board).getAttribute('data-id');

    await hold(page, activeDons(board).first(), centre(leader(board)));
    // Tenue au-dessus du Leader : dans le calque, le Leader ouvert et survolé, son cartouche.
    await expect(held(board)).toHaveCount(1);
    await expect(held(board)).toHaveClass(/is-dragging/);
    await expect(leader(board)).toHaveClass(/fx-drop/);
    await expect(leader(board)).toHaveClass(/is-over/);
    await expect(leader(board)).toHaveAttribute('data-drop-label', 'DON!! ×1 · +1000');
    const open1 = await board.locator('[data-half="bottom"] .op-card.fx-drop').evaluateAll((nodes) => nodes
        .map((node) => node.dataset.id).sort());
    expect(open1).toEqual((await offered(page, id, 1)).map((one) => one.replace(/^give_don:|=1$/g, '')).sort());
    await shot(page, 'op-drag-held');

    const before = await rank(board);
    await page.mouse.up();
    await settled(page, board, id, before);
    expect(sent.map((body) => body.actionId)).toEqual([`give_don:${ace}=1`]);
    await expect(leader(board).locator('.op-card__don')).toHaveText('DON!! ×1');
    expect(await gives(board)).toEqual([expect.stringMatching(new RegExp(`^${HUMAN} give 1 DON!! to `))]);
    await expect(activeDons(board)).toHaveCount(1);
    await shot(page, 'op-drag-given');
    expect(errors).toEqual([]);
});

test('deux DON!! sélectionnées, l’une glissée sur le Leader : « ×2 »', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 7, 'two');
    const board = await open(page, id, errors, sent);
    await untilMain(page, board);
    sent.splice(0);
    const ace = await leader(board).getAttribute('data-id');

    await activeDons(board).nth(0).click(TOP);
    await activeDons(board).nth(1).click({ ...TOP, modifiers: ['Control'] });
    await expect(board.locator('.op-don__card.is-chosen')).toHaveCount(2);

    await hold(page, activeDons(board).nth(1), centre(leader(board)));
    await expect(held(board).locator('.op-drag-count')).toHaveText('×2');
    await expect(leader(board)).toHaveAttribute('data-drop-label', 'DON!! ×2 · +2000');
    const before = await rank(board);
    await page.mouse.up();
    await settled(page, board, id, before);
    expect(sent.map((body) => body.actionId)).toEqual([`give_don:${ace}=2`]);
    await expect(leader(board).locator('.op-card__don')).toHaveText('DON!! ×2');
    expect(await gives(board)).toEqual([expect.stringMatching(new RegExp(`^${HUMAN} give 2 DON!! to `))]);
    await expect(board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card')).toHaveCount(0);
    expect(errors).toEqual([]);
});

test('une DON!! lâchée hors destination revient ; aucune requête /action n’est partie', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 7, 'away');
    const board = await open(page, id, errors, sent);
    await untilMain(page, board);
    sent.splice(0);
    const rankBefore = await rank(board);

    await hold(page, activeDons(board).first(), centre(board.locator('[data-mid]')));
    await expect(held(board)).toHaveCount(1);
    await expect(leader(board)).not.toHaveClass(/is-over/);
    await page.mouse.up();
    await expect(held(board)).toHaveCount(0);
    await expect(activeDons(board)).toHaveCount(2);
    await expect(board.locator('[data-half="bottom"] [data-zone="cost"] .op-don .op-dragged')).toHaveCount(0);
    await expect(leader(board)).not.toHaveClass(/fx-drop/);
    expect(sent).toEqual([]);
    expect(await rank(board)).toBe(rankBefore);
    expect(await gives(board)).toEqual([]);

    // La DON!! revenue se reprend : un clic la sélectionne encore (la 4.6 inchangée).
    await activeDons(board).first().click(TOP);
    await expect(board.locator('.op-don__card.is-chosen')).toHaveCount(1);
    await expect(leader(board)).toHaveClass(/fx-drop/);
    expect(errors).toEqual([]);
});

test('au clavier : Entrée prend la DON!!, → parcourt, Entrée la donne', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 7, 'keys');
    const board = await open(page, id, errors, sent);
    await untilMain(page, board);
    sent.splice(0);
    const ace = await leader(board).getAttribute('data-id');

    await activeDons(board).first().focus();
    await page.keyboard.press('Enter');
    await expect(activeDons(board).first()).toHaveClass(/is-held/);
    await expect(leader(board)).toHaveClass(/is-over/);
    await expect(leader(board)).toHaveAttribute('data-drop-label', 'DON!! ×1 · +1000');
    await page.keyboard.press('ArrowRight');
    await expect(leader(board)).toHaveClass(/is-over/);
    const before = await rank(board);
    await page.keyboard.press('Enter');
    await settled(page, board, id, before);
    expect(sent.map((body) => body.actionId)).toEqual([`give_don:${ace}=1`]);
    await expect(leader(board).locator('.op-card__don')).toHaveText('DON!! ×1');
    expect(await gives(board)).toEqual([expect.stringMatching(new RegExp(`^${HUMAN} give 1 DON!! to `))]);

    // Échap pose : une DON!! prise puis lâchée au clavier ne donne rien.
    await activeDons(board).first().focus();
    await page.keyboard.press('Enter');
    await expect(leader(board)).toHaveClass(/is-over/);
    await page.keyboard.press('Escape');
    await expect(leader(board)).not.toHaveClass(/fx-drop/);
    expect(sent).toHaveLength(1);
    expect(errors).toEqual([]);
});

/** Prend la DON!! `from` par son CENTRE et la mène au point `to` ; le bouton reste enfoncé (E6/4.6.2). */
async function holdCentre(page, from, to) {
    const a = await centre(from);
    const b = await to;
    await page.mouse.move(a.x, a.y);
    await page.mouse.down();
    await page.mouse.move(a.x + 3, a.y - 3);
    await page.mouse.move(b.x, b.y, { steps: 12 });
}

test('mains masquées (Espace) : la DON!! se prend par son centre et se glisse sur le Leader', async ({ page }) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 7, 'hidden');
    const board = await open(page, id, errors, sent);
    await untilMain(page, board);
    sent.splice(0);
    const ace = await leader(board).getAttribute('data-id');

    await page.keyboard.press('Space');
    await expect(board).toHaveAttribute('data-hands', 'hidden');
    await expect(board.locator('[data-hand="bottom"]')).toBeHidden();
    await holdCentre(page, activeDons(board).first(), centre(leader(board)));
    await expect(held(board)).toHaveCount(1);
    await expect(leader(board)).toHaveClass(/is-over/);
    const before = await rank(board);
    await page.mouse.up();
    await settled(page, board, id, before);
    expect(sent.map((body) => body.actionId)).toEqual([`give_don:${ace}=1`]);
    await expect(leader(board).locator('.op-card__don')).toHaveText('DON!! ×1');
    // L'état tient à la pose du rang suivant ; Espace les remonte.
    await expect(board).toHaveAttribute('data-hands', 'hidden');
    await page.keyboard.press('Space');
    await expect(board).toHaveAttribute('data-hands', 'shown');
    await expect(board.locator('[data-hand="bottom"]')).toBeVisible();
    expect(errors).toEqual([]);
});
