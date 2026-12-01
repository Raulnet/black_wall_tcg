/*
 * REPRENDRE LA PARTIE : LE RETOUR ARRIÈRE À L'ÉCRAN (one-piece E6/4.27) — humain (siège 0) contre CPU, les deux listes
 * de démonstration, des parties NEUVES (jamais un plateau pré-monté : un retour arrière sur un plateau partagé ferait
 * reculer les autres scénarios). L'outil « Reprendre » (touche `R`) ouvre la feuille de l'épreuve : les points de reprise
 * que le serveur sert, du plus récent au plus ancien ; le point choisi envoie `POST /rollback`, l'état repris se pose par
 * le rendu direct, et la partie se rejoue.
 *
 * Les rangs se trouvent par leur CONTENU (le point « Turn 2 · start » de la liste servie), jamais écrits d'avance. Après
 * un retour arrière, le rang affiché peut être plus ancien que celui du geste, mais la séquence servie est plus grande
 * (un état de plus) : les attentes s'appuient sur elle. Ce que l'écran pose se LIT pendant qu'il le pose : un
 * observateur note chaque tour affiché par la bande du milieu.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.27-captures';
const HUMAN = `${TAG}op-rewind human`;
const CPU = `${TAG}op-rewind cpu`;
const NAMUR = 'OP16-010';

/** L'observateur : chaque tour que la bande du milieu affiche, dans l'ordre (`window.__turns`), sans doublon voisin. */
function observe() {
    window.__turns = [];
    new MutationObserver(() => {
        const shown = document.querySelector('[data-mid] .op-turn')?.textContent ?? null;
        if (shown !== null && window.__turns[window.__turns.length - 1] !== shown) {
            window.__turns.push(shown);
        }
    }).observe(document, { subtree: true, childList: true, characterData: true });
}

async function create(page, label, seed) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await page.request.post('/api/sessions', {
        data: {
            seats: [{ deck: decks[0], controller: 'human', name: HUMAN },
                { deck: decks[1], controller: 'cpu', name: CPU }],
            seed,
            matchId: `${TAG}op-rewind ${label}`,
        },
    });
    expect(created.status(), await created.text()).toBe(201);

    return (await created.json()).data.sessionId;
}

async function open(page, id, errors, posts) {
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    page.on('request', (request) => {
        if (request.method() === 'POST' && /\/rollback$/.test(request.url())) {
            posts.push(request.postDataJSON());
        }
    });
    await page.addInitScript(observe);
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
}

const api = async (page, url) => {
    const body = await (await page.request.get(url)).json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body;
};
const served = async (page, id) => (await api(page, `/api/sessions/${id}/state`)).data;
const ask = (board, kind) => board.locator(`[data-ask] [data-ask-kind="${kind}"]`);
const endTurn = (board) => ask(board, 'main').locator('[data-answer="end_main_phase"]');
const rank = async (board) => Number(await board.getAttribute('data-sequence'));

async function keep(page) {
    const look = page.locator('.op-look-veil');
    await expect(look.locator('[data-act="keep"]')).toBeFocused({ timeout: 30_000 });
    await page.keyboard.press('Enter');
    await expect(look).toHaveCount(0);
}

async function untilMain(board, turn) {
    await expect(endTurn(board)).toBeVisible({ timeout: 90_000 });
    await expect(board.locator('[data-mid] .op-turn')).toContainText(`Turn ${turn}`);
}

/**
 * La demande `main` du tour `turn` posée au DERNIER rang servi : le rang affiché est celui du serveur, et la page
 * attend le joueur (un bouton visible pendant le pas qui y mène ne suffit pas).
 */
async function settled(page, board, id, turn, floor = -1) {
    let reached = null;
    await expect.poll(async () => {
        const { sequence, turn: shown, projection } = await served(page, id);
        // Le tour servi compte : sans lui, la demande `main` du tour d'avant passerait le garde avant que le geste qui
        // la quitte ait écrit son rang (la course relevée à la seconde passe de `js-e2e-onepiece`).
        reached = sequence;

        return sequence > floor && shown === turn && await rank(board) === sequence
            && projection.awaiting?.kind === 'main' && projection.awaiting?.seat === 0 && projection.advance === false;
    }, { timeout: 90_000 }).toBe(true);
    await untilMain(board, turn);

    return reached;
}

/** Le point de reprise servi d'un tour, trouvé par son contenu. */
async function pointOf(page, id, turn) {
    const { data, meta } = await api(page, `/api/sessions/${id}/rollback`);

    return { point: data.targets.find((one) => one.turn === turn && !one.setup) ?? null, latest: meta.latestSequence };
}

test('au tour 3, reprendre au début du tour 2 : la feuille, Échap n’envoie rien, le tour 2 posé, la partie se rejoue',
    async ({ page }) => {
        test.setTimeout(240_000);
        const errors = [];
        const posts = [];
        const id = await create(page, 'turn 3', 3);
        const board = await open(page, id, errors, posts);
        const button = board.locator('[data-tool="rewind"]');
        const veil = board.locator('[data-rewind]');

        // Pendant la mise en place, l'outil est là : « Avant le mulligan » est servi dès qu'un rang a suivi l'origine.
        await expect(board.locator('[data-answer="play_first"]')).toBeVisible({ timeout: 30_000 });
        await expect(button).toBeVisible();
        await expect(button).toHaveAttribute('title', 'Resume the game at the start of a turn');
        await board.locator('[data-answer="play_first"]').click();
        // La fenêtre du mulligan ouverte, l'outil n'ouvre rien par-dessus (`R` y est « Redraw », non pressée ici).
        await expect(page.locator('.op-look-veil [data-act="keep"]')).toBeFocused({ timeout: 30_000 });
        await button.click();
        await page.waitForTimeout(300);
        await expect(veil).toBeHidden();
        await page.locator('.op-look-veil [data-act="keep"]').click();
        await expect(page.locator('.op-look-veil')).toHaveCount(0);
        await untilMain(board, 1);
        await endTurn(board).click();
        const before = await settled(page, board, id, 3);
        const { point: turnTwo } = await pointOf(page, id, 2);
        expect(turnTwo, 'le début du tour 2 est servi').not.toBeNull();

        // `R` : la feuille, les points du plus récent au plus ancien, le plus récent coché. Le début du tour 3 est l'état
        // courant (le rang qui l'ouvre attend le joueur) : le serveur ne le sert pas, rien n'est marqué « current turn ».
        await page.keyboard.press('r');
        await expect(veil).toBeVisible();
        await expect(button).toHaveAttribute('aria-expanded', 'true');
        await expect(veil.locator('.op-modal__title')).toHaveText('Resume the game');
        const options = veil.locator('.op-rewind__opt');
        await expect(options).toHaveCount(3);
        await expect(options.locator('.op-rewind__what')).toHaveText(['Turn 2 · start (opponent)',
            'Turn 1 · start (you)', 'Before the mulligan']);
        await expect(options.locator('.op-rewind__note')).toHaveText(['', '', 'setup']);
        await expect(options.first().locator('.op-rewind__n')).toHaveText(`#${turnTwo.sequence}`);
        await expect(options.first().locator('input')).toBeChecked();
        await expect(options.first().locator('input')).toBeFocused();
        await expect(veil.locator('[data-rewind-confirm]')).toHaveText('Resume at turn 2');
        await shot(page, 'op-rewind-sheet');

        // Échap la referme ; « F » tapé sous elle ne finit pas le tour ; rien n'est parti.
        await page.keyboard.press('f');
        await page.keyboard.press('Escape');
        await expect(veil).toBeHidden();
        await expect(button).toBeFocused();
        await page.waitForTimeout(500);
        expect(posts).toEqual([]);
        expect((await served(page, id)).sequence).toBe(before);

        // Le bouton, le tour 2 choisi : le libellé suit ; « Reprendre » envoie le rang de ce point.
        await button.click();
        await expect(options).toHaveCount(3);
        await options.nth(2).click();
        await expect(veil.locator('[data-rewind-confirm]')).toHaveText('Resume before the mulligan');
        await options.nth(1).click();
        await expect(veil.locator('[data-rewind-confirm]')).toHaveText('Resume at turn 1');
        await options.first().click();
        await expect(veil.locator('[data-rewind-confirm]')).toHaveText('Resume at turn 2');
        await veil.locator('[data-rewind-confirm]').click();
        await expect(veil).toBeHidden();
        await expect.poll(() => posts.length).toBe(1);
        expect(posts[0]).toEqual({ seq: before, target: turnTwo.sequence });

        // Un état de plus, copie du début du tour 2 : la séquence servie grandit, le tour 2 est posé.
        const copy = await api(page, `/api/sessions/${id}/state?sequence=${before + 1}`);
        expect(copy.data.rolledBackFrom).toBe(turnTwo.sequence);
        expect(copy.data.turn).toBe(2);
        // La partie se rejoue : le CPU rejoue son tour 2, le joueur retrouve sa demande `main` au tour 3.
        await settled(page, board, id, 3, before + 1);
        const turns = await page.evaluate(() => window.__turns);
        const third = turns.findIndex((shown) => shown.startsWith('Turn 3'));
        const back = turns.findLastIndex((shown) => shown.startsWith('Turn 2'));
        expect(third, turns.join(' | ')).toBeGreaterThan(-1);
        expect(back, turns.join(' | ')).toBeGreaterThan(third);
        expect(turns[turns.length - 1], 'rejoué jusqu’au tour 3').toMatch(/^Turn 3/);
        expect((await served(page, id)).sequence).toBeGreaterThan(before + 1);
        // Le journal est celui du rang repris, puis du tour rejoué : la fin de tour abandonnée ne s'y lit qu'une fois.
        const log = await board.locator('[data-log] .op-log__what').allTextContents();
        expect(log.filter((line) => line === `${HUMAN} start turn 3`)).toHaveLength(1);
        await shot(page, 'op-rewind-replayed');
        expect(errors).toEqual([]);
    });

test('un retour arrière pendant un paiement : le tampon a disparu, la carte est en main, rien n’est payé',
    async ({ page }) => {
        test.setTimeout(180_000);
        const errors = [];
        const posts = [];
        // Graine 7 : le CPU commence ; au tour 2, le joueur a deux Namur (coût 1) que le serveur offre de jouer (4.7).
        const id = await create(page, 'payment', 7);
        const board = await open(page, id, errors, posts);
        await keep(page);
        await settled(page, board, id, 2);
        const hand = (await served(page, id)).projection.state.seats[0].zones.hand;
        const namur = hand.find((card) => card.card === NAMUR).id;
        const card = board.locator(`[data-hand="bottom"] > .op-card[data-id="${namur}"]`);
        await card.hover();
        await card.click({ position: { x: 30, y: 20 } });
        await expect(ask(board, 'pay')).toBeVisible();
        const dons = board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card');
        await dons.nth(1).click({ position: { x: 30, y: 8 } });
        await expect(board.locator('[data-half="bottom"] .op-don__card.is-chosen')).toHaveCount(1);
        expect((await served(page, id)).projection.payment).not.toBeNull();
        const before = await rank(board);
        // Le tampon n'écrit aucun rang : l'état courant est encore le début du tour 2, que le serveur ne sert pas comme
        // point. Le plus récent est le début du tour 1, celui du CPU.
        const { point } = await pointOf(page, id, 1);

        await board.locator('[data-tool="rewind"]').click();
        const veil = board.locator('[data-rewind]');
        const options = veil.locator('.op-rewind__opt');
        await expect(options).toHaveCount(2);
        await expect(options.locator('.op-rewind__what')).toHaveText(['Turn 1 · start (opponent)',
            'Before the mulligan']);
        await expect(options.first().locator('input')).toBeChecked();
        await veil.locator('[data-rewind-confirm]').click();

        // Le rang repris se pose — le tampon fermé —, puis le CPU rejoue son tour 1 et la demande `main` revient au
        // tour 2 : aucun tampon, la carte en main, aucune DON!! engagée.
        await expect(ask(board, 'pay')).toHaveCount(0, { timeout: 30_000 });
        expect(posts).toEqual([{ seq: before, target: point.sequence }]);
        const copy = await api(page, `/api/sessions/${id}/state?sequence=${before + 1}`);
        expect(copy.data.rolledBackFrom).toBe(point.sequence);
        expect(copy.data.projection.payment).toBeNull();
        await settled(page, board, id, 2, before + 1);
        await expect(card).toHaveCount(1);
        await expect(board.locator('[data-half="bottom"] .op-don__card.is-chosen')).toHaveCount(0);
        await expect(board.locator('[data-half="bottom"] .op-don__card[data-engaged]')).toHaveCount(0);
        expect((await served(page, id)).projection.payment).toBeNull();
        await shot(page, 'op-rewind-payment');
        expect(errors).toEqual([]);
    });

test('une partie concédée, reprise au début du tour 1 : la bannière part, la partie reprend, le tour courant marqué',
    async ({ page }) => {
        test.setTimeout(180_000);
        const errors = [];
        const posts = [];
        const id = await create(page, 'conceded', 3);
        const board = await open(page, id, errors, posts);
        await board.locator('[data-answer="play_first"]').click({ timeout: 30_000 });
        await keep(page);
        await settled(page, board, id, 1);
        await board.locator('[data-tool="concede"]').click();
        await board.locator('[data-concede] [data-concede-confirm]').click();
        await expect(board.locator('.op-bd > .op-banner--end')).toHaveCount(1, { timeout: 60_000 });
        const ended = (await served(page, id)).sequence;
        await expect(board).toHaveAttribute('data-sequence', String(ended));
        const { point } = await pointOf(page, id, 1);

        // La boucle est arrêtée sur la fin : l'outil reste, et le début du tour 1 est le tour courant.
        await page.keyboard.press('r');
        const veil = board.locator('[data-rewind]');
        const options = veil.locator('.op-rewind__opt');
        await expect(options).toHaveCount(2);
        await expect(options.locator('.op-rewind__what')).toHaveText(['Turn 1 · start (you)', 'Before the mulligan']);
        await expect(options.locator('.op-rewind__note')).toHaveText(['current turn', 'setup']);
        await expect(options.first().locator('input')).toBeChecked();
        await veil.locator('[data-rewind-confirm]').click();

        // L'état repris se pose sans la fin ; la partie repart, et la demande `main` revient au tour 1.
        await expect(board.locator('.op-bd > .op-banner--end')).toHaveCount(0, { timeout: 30_000 });
        expect(posts).toEqual([{ seq: ended, target: point.sequence }]);
        await settled(page, board, id, 1, ended);
        const after = await served(page, id);
        expect(after.status).toBe('in_progress');
        expect(after.projection.outcome).toBeNull();
        await expect(board.locator('[data-half="bottom"]')).not.toHaveClass(/is-out/);
        await expect(board.locator('[data-tool="concede"]')).toBeVisible();
        expect(errors).toEqual([]);
    });
