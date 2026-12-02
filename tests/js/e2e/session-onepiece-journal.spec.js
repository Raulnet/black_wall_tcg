/*
 * LE JOURNAL QUI DÉFILE (one-piece E6/4.6.2) — humain (siège 0) contre CPU, les deux listes de démonstration, graine 7 :
 * le CPU commence, le joueur arrive à sa phase Principale du tour 2 après la mise en place et le tour 1 adverse.
 *
 * Le défilement est celui de l'épreuve (`OpAnim.log`, `OpAnim.logReady`, `op-anim.js` chargé tel quel) : calé en bas,
 * remonté il ne bouge plus et le bouton « ↓ N nouveaux » compte les lignes arrivées — dans la langue rendue (ADR 0387).
 * Le plateau garde les lignes qu'il a lues : une pose n'en retire aucune du haut, et ne remet pas le défilement à zéro.
 *
 * CHAQUE SCÉNARIO PART D'UNE PARTIE DE FIXTURE (task 242, ADR 0492, 0508, `_fixture.js`) : il revient par retour
 * arrière au point de sa partie — la position où la conduite décrite plus haut ouvrait la page —, relevée sur la
 * partie à graine que ce fichier jouait (la provenance de chaque fixture nomme sa session et sa graine) ; la conduite
 * ne se rejoue plus, la page ouverte joue la suite, ses réponses du CPU déclarées. SAUF « rechargée après plusieurs
 * tours » (`pages`), qui monte toujours sa partie : il relit TOUT le journal de sa session en remontant, et sur une
 * copie déjà rejouée il ne le trouvait pas entier (task 242, tranche 2, `#laisses-tels-quels`).
 */

import { expect, test } from '@playwright/test';

import { backTo } from './_fixture.js';
import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const HUMAN = `${TAG}op-journal human`;
const CPU = `${TAG}op-journal cpu`;

async function create(page, seed, label) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await page.request.post('/api/sessions', {
        data: {
            seats: [{ deck: decks[0], controller: 'human', name: HUMAN },
                { deck: decks[1], controller: 'cpu', name: CPU }],
            seed,
            matchId: `${TAG}op-journal ${label}`,
        },
    });
    expect(created.status(), await created.text()).toBe(201);

    return (await created.json()).data.sessionId;
}

/** La page ouverte, ses erreurs de console relevées — les images de carte refusées exceptées (4.5). */
async function open(page, id, errors) {
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
}

const endTurn = (board) => board.locator('[data-ask] [data-ask-kind="main"] [data-answer="end_main_phase"]');
const log = (board) => board.locator('[data-log]');
const jump = (board) => board.locator('.op-side__sec--log .op-log__jump');

async function untilMain(page, board) {
    const look = page.locator('.op-look-veil');
    await expect(look.locator('[data-act="keep"]')).toBeFocused({ timeout: 30_000 });
    await page.keyboard.press('Enter');
    await expect(look).toHaveCount(0);
    await expect(endTurn(board)).toBeVisible({ timeout: 90_000 });
    await expect(board.locator('[data-mid] .op-turn')).toContainText('Turn 2');
}

/**
 * L'écran au repos : il attend le joueur — sa phase Principale, ou une question qu'il ne sait pas encore poser (un
 * Contre pendant l'attaque adverse) et qu'il imprime.
 */
async function idle(board) {
    const stopped = board.locator('[data-ask] .op-side__ask:not(.is-theirs):not([data-ask-kind="main"])'
        + ':not([data-ask-kind="mulligan"]):not([data-ask-kind="first_or_second"])');
    await expect(endTurn(board).or(stopped).first()).toBeVisible({ timeout: 120_000 });
}

/** Ce que la liste montre : ses lignes, la première et la dernière visibles dans sa boîte, son défilement. */
const reading = (board) => log(board).evaluate((list) => {
    const box = list.getBoundingClientRect();
    const inside = (li) => {
        const r = li.getBoundingClientRect();

        return r.top >= box.top - 1 && r.bottom <= box.bottom + 1;
    };
    const items = [...list.children];
    const side = list.closest('.op-side').getBoundingClientRect();

    return {
        lines: items.length,
        shown: items.filter(inside).length,
        firstShown: items.length > 0 && inside(items[0]),
        lastShown: items.length > 0 && inside(items.at(-1)),
        top: list.scrollTop,
        atBottom: list.scrollHeight - list.scrollTop - list.clientHeight < 8,
        faded: list.classList.contains('is-scrolled'),
        newTurns: items.filter((li) => li.classList.contains('op-log__newturn')).length,
        quarter: list.closest('.op-side__sec--log').getBoundingClientRect().height <= side.height / 4 + 1,
    };
});

test('plusieurs tours : le journal garde tout et défile ; remonté, il ne bouge plus et le bouton compte',
    async ({ page }) => {
        const errors = [];
        const { id } = await backTo(page, 'onepiece-journal-scroll', 'scroll');
        const board = await open(page, id, errors);
        await untilMain(page, board);

        // Calé sur la plus récente, plus de lignes qu'il n'en montre, le quart du panneau au plus, le fondu du haut.
        await expect.poll(async () => (await reading(board)).atBottom).toBe(true);
        const opened = await reading(board);
        console.log(`partie #${id} : ${opened.lines} lignes, ${opened.shown} montrées`);
        expect(opened.lines).toBeGreaterThan(opened.shown);
        expect(opened.lastShown).toBe(true);
        expect(opened.firstShown).toBe(false);
        expect(opened.faded).toBe(true);
        expect(opened.quarter).toBe(true);
        expect(opened.newTurns).toBeGreaterThanOrEqual(2);
        await expect(log(board).locator('li').first().locator('.op-log__turn')).toHaveText('—');

        // La liste prend le focus : Début rejoint la première ligne, sans fondu au-dessus.
        await log(board).focus();
        await page.keyboard.press('Home');
        await expect.poll(async () => (await reading(board)).top).toBe(0);
        const up = await reading(board);
        expect(up.firstShown).toBe(true);
        expect(up.faded).toBe(false);
        await expect(jump(board)).toBeHidden();

        // Un rang neuf arrive (le tour fini, le CPU joue) : le journal n'a pas bougé, le bouton compte, en anglais.
        await endTurn(board).click();
        await expect(jump(board)).toBeVisible({ timeout: 60_000 });
        await expect(jump(board)).toHaveText(/^↓ \d+ new$/);
        await expect.poll(async () => Number(/\d+/.exec(await jump(board).textContent())[0]),
            { timeout: 60_000 }).toBeGreaterThan(1);
        // L'écran au repos : un clic pendant l'arrivée des lignes lance un défilement doux que la ligne suivante
        // interrompt (fiche 4.6.2, question 3).
        await idle(board);
        const still = await reading(board);
        expect(still.top).toBe(0);
        expect(still.firstShown).toBe(true);
        expect(still.lines).toBeGreaterThan(up.lines);
        await shot(page, 'op-log-jump');

        // Un clic ramène en bas, le bouton s'efface.
        await jump(board).click();
        await expect.poll(async () => (await reading(board)).atBottom).toBe(true);
        await expect(jump(board)).toBeHidden();
        expect(errors).toEqual([]);
    });

test('une page rechargée s’ouvre calée en bas, ses traits de tour posés', async ({ page }) => {
    const errors = [];
    const { id } = await backTo(page, 'onepiece-journal-reload', 'reload');
    const board = await open(page, id, errors);
    await untilMain(page, board);
    await log(board).focus();
    await page.keyboard.press('Home');
    await expect.poll(async () => (await reading(board)).top).toBe(0);

    await page.reload();
    await expect(endTurn(board)).toBeVisible({ timeout: 30_000 });
    await expect.poll(async () => (await reading(board)).atBottom).toBe(true);
    const again = await reading(board);
    expect(again.lastShown).toBe(true);
    expect(again.lines).toBeGreaterThan(0);
    await expect(jump(board)).toBeHidden();
    expect(errors).toEqual([]);
});

/*
 * LE JOURNAL CHARGÉ AU DÉFILEMENT (one-piece E6/4.32, ADR 0426) : une page rechargée tient les six lignes que le serveur
 * sert ; en haut de la liste, la page d'avant se demande (`?journalBefore=S&journalSkip=K`, E5/4.34) et se pose
 * au-dessus — jusqu'à la première ligne de la partie, la même que celle de la page jouée en direct depuis le rang 0.
 */

/** Les lignes de la liste : tour, phrase, trait de nouveau tour. */
const lines = (board) => log(board).evaluate((list) => [...list.children].map((li) => [
    li.querySelector('.op-log__turn')?.textContent, li.querySelector('.op-log__what')?.textContent,
    li.classList.contains('op-log__newturn'),
]));

/** Les demandes de page, comptées ; chacune retenue `delay` ms pour que le repère se voie. */
async function pagesAsked(page, delay) {
    const asked = { total: 0, inFlight: 0, most: 0 };
    await page.route(/\/api\/sessions\/\d+\/state\?.*journalBefore=/, async (route) => {
        asked.total++;
        asked.inFlight++;
        asked.most = Math.max(asked.most, asked.inFlight);
        const response = await route.fetch();
        await new Promise((resolve) => { setTimeout(resolve, delay); });
        asked.inFlight--;
        await route.fulfill({ response });
    });

    return asked;
}

/** Remonte en haut de la liste une fois (`Début`), et attend que la page demandée soit posée — ou qu'il n'y ait rien. */
async function climb(page, board) {
    const held = (await reading(board)).lines;
    await log(board).focus();
    await page.keyboard.press('Home');
    await expect.poll(async () => (await reading(board)).lines > held
        || await log(board).getAttribute('data-log-whole') !== null).toBe(true);
    await expect(log(board)).not.toHaveAttribute('aria-busy', 'true');
}

test('rechargée après plusieurs tours : six lignes, puis toute la partie en remontant, ni doublon ni trou',
    async ({ page }) => {
        const errors = [];
        const id = await create(page, 7, 'pages');
        const board = await open(page, id, errors);
        await untilMain(page, board);
        await endTurn(board).click();
        await expect(endTurn(board)).toBeHidden({ timeout: 30_000 });
        await idle(board);
        await expect(log(board)).toHaveAttribute('data-log-whole', '');
        const whole = await lines(board);
        console.log(`partie #${id} : ${whole.length} lignes jouées en direct`);

        const asked = await pagesAsked(page, 1500);
        await page.reload();
        await idle(board);
        await expect.poll(async () => (await reading(board)).atBottom).toBe(true);
        expect(await lines(board)).toEqual(whole.slice(-6).map((one, i) => (i === 0 ? [one[0], one[1], false] : one)));
        await expect(log(board)).not.toHaveAttribute('data-log-whole');
        expect(asked.total).toBe(0);
        await expect(board.locator('[data-log-more]')).toBeHidden();

        // La première remontée : le repère pendant la demande, la ligne lue gardée à sa place.
        await log(board).focus();
        await page.keyboard.press('Home');
        await expect(board.locator('[data-log-more]')).toBeVisible();
        await expect(board.locator('[data-log-hint]')).toBeHidden();
        await shot(page, 'op-log-loading');
        await expect(log(board)).not.toHaveAttribute('aria-busy', 'true');
        await expect(board.locator('[data-log-more]')).toBeHidden();
        await expect(board.locator('[data-log-hint]')).toBeVisible();
        const first = await reading(board);
        expect(first.lines).toBeGreaterThan(6);
        expect(first.top).toBeGreaterThan(0);
        expect(first.firstShown).toBe(false);
        await shot(page, 'op-log-pages');

        let guard = 0;
        while (await log(board).getAttribute('data-log-whole') === null && guard++ < 20) {
            await climb(page, board);
        }
        await expect(log(board)).toHaveAttribute('data-log-whole', '');
        expect(await lines(board)).toEqual(whole);
        expect(asked.most).toBe(1);
        const total = asked.total;
        await climb(page, board);
        expect(asked.total).toBe(total);
        console.log(`${asked.total} pages demandées pour ${whole.length} lignes`);
        expect(errors).toEqual([]);
    });

test('remonté après un rechargement, un rang neuf arrive : la liste ne bouge pas, « ↓ N new » compte toujours',
    async ({ page }) => {
        const errors = [];
        const { id } = await backTo(page, 'onepiece-journal-pages-new', 'pages-new');
        const board = await open(page, id, errors);
        await untilMain(page, board);
        await page.reload();
        await expect(endTurn(board)).toBeVisible({ timeout: 30_000 });
        await expect.poll(async () => (await reading(board)).atBottom).toBe(true);
        await climb(page, board);
        const up = await reading(board);
        expect(up.lines).toBeGreaterThan(6);
        const read = await log(board).evaluate((list) => list.scrollTop);

        // La première ligne s'écrit PENDANT le pas de fin de tour, avant sa pose : « ↓ 1 new » et le « End turn »
        // du rang d'avant sont alors affichés ensemble, et l'écran passerait pour « au repos » au premier compte
        // (mesuré sous charge). Le repos se lit à un rang plus récent que celui du geste.
        const ended = Number(await board.getAttribute('data-sequence'));
        await endTurn(board).click();
        await expect(jump(board)).toBeVisible({ timeout: 60_000 });
        await expect.poll(async () => Number(await board.getAttribute('data-sequence')), { timeout: 60_000 })
            .toBeGreaterThan(ended);
        await idle(board);
        await expect(jump(board)).toHaveText(/^↓ \d+ new$/);
        expect(Number(/\d+/.exec(await jump(board).textContent())[0])).toBeGreaterThan(1);
        const still = await reading(board);
        expect(await log(board).evaluate((list) => list.scrollTop)).toBe(read);
        expect(still.lines).toBeGreaterThan(up.lines);

        await jump(board).click();
        await expect.poll(async () => (await reading(board)).atBottom).toBe(true);
        expect(errors).toEqual([]);
    });
