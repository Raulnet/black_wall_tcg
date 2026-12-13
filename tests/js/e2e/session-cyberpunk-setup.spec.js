/*
 * LA MISE EN PLACE À L'ÉCRAN (cyberpunk E9/5.1, B1) : un scénario par point de `cyberpunk-setup`, chacun parti de la
 * copie de SON worker (`_cyberpunk-fixture.js`), au compte `player` (le siège 0, humain).
 *
 * Les deux décisions du siège humain se jouent À L'ÉCRAN : un clic sur un bouton que la page a peint depuis
 * `legalActions` (son libellé servi, dans l'ordre servi) envoie `POST /action {seq, actionId}`, puis la page relit
 * `/state` et repeint. Depuis E9/5.2, la page fait ensuite AVANCER la partie (`POST /advance`, un pas à la fois) tant
 * qu'aucune demande n'est posée au siège 0 : après « Jouer premier », les mélanges et la main jusqu'à la fenêtre du
 * mulligan ; après la main gardée ou rendue, le mulligan du CPU, la dépense des Legends et le début de partie, jusqu'à
 * la première demande du tour 1. Les attentes de la 5.1 qui s'arrêtaient « faute de `/advance` » vont désormais
 * jusqu'à cette demande (fiche 5.2).
 *
 * Un refus du serveur s'affiche tel qu'il l'a écrit ; le mouvement réduit garde la fenêtre et retire les trajets.
 * Une capture par état montré (`CP_CAPTURES=1`) : `5.1-captures/` pour ceux que la 5.2 ne change pas, `5.2-captures/`
 * pour ceux où la page avance désormais.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

test.describe.configure({ mode: 'parallel' });

/** Le lecteur traverse les gestes de B1 (le deal seul dure ~3,6 s) : une attente large pour son arrêt. */
const READ = { timeout: 30000 };

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page, point) {
    const id = await openPoint(page, 'cyberpunk-setup', point);
    const advanced = [];
    const states = [];
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/advance`)) {
            advanced.push(request.postDataJSON());
        } else if (request.url().includes(`/api/sessions/${id}/state`)) {
            states.push(request.url());
        }
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    // Les gestes que la page joue, dans l'ordre : `data-gesture` relevé à chaque pas peint.
    await board.evaluate((el) => {
        window.cpGestures = [];
        new MutationObserver(() => window.cpGestures.push(el.dataset.gesture))
            .observe(el, { attributes: true, attributeFilter: ['data-gesture'] });
    });

    return { id, board, advanced, states, data: await served(page, id) };
}

/** Le clic sur une offre ; la page envoie, relit, puis lit les pas jusqu'à son arrêt. */
async function answer(board, button) {
    await button.click();
    await expect(board).toHaveAttribute('data-painted', 'false');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
}

/** La page arrêtée au rang que le serveur sert, sur une demande posée au siège 0 (ou rien à demander). */
async function stoppedAt(page, board, id) {
    const now = await served(page, id);
    await expect(board).toHaveAttribute('data-sequence', String(now.sequence));
    await expect(page.locator('[data-state-error]')).toBeHidden();

    return now;
}

/** Chaque pas demandé au rang que le précédent a rendu : `{seq}` seul, des rangs qui se suivent. */
function oneAtATime(advanced, from) {
    expect(advanced.length).toBeGreaterThan(0);
    advanced.forEach((body, i) => {
        expect(Object.keys(body)).toEqual(['seq']);
        expect(body.seq).toBe(from + i);
    });
}

test('first-or-second : « Jouer premier » envoyé tel que servi, la page avance jusqu\'à la fenêtre du mulligan', async ({ page }) => {
    const { id, board, data, advanced } = await open(page, 'first-or-second');
    const offer = data.projection.legalActions;
    const buttons = board.locator('.cp-ask [data-action]');
    await expect(buttons).toHaveCount(offer.length);
    for (const [i, action] of offer.entries()) {
        await expect(buttons.nth(i)).toHaveAttribute('data-action', action.id);
        await expect(buttons.nth(i)).toHaveText(action.label);
    }
    await expect(board.locator('[data-modal="mull"].cp-modal')).toBeHidden();
    expect(advanced, 'une question au siège 0 : la page n\'avance pas').toEqual([]);
    await capture(page, '5.1-captures', 'first-or-second');

    const sent = page.waitForRequest((r) => r.url().endsWith(`/api/sessions/${id}/action`) && r.method() === 'POST');
    await answer(board, buttons.filter({ hasText: offer[0].label }));
    expect((await sent).postDataJSON()).toEqual({ seq: data.sequence, actionId: offer[0].id });

    const now = await stoppedAt(page, board, id);
    oneAtATime(advanced, data.sequence + 1);
    expect(now.projection.awaiting).toMatchObject({ seat: 0, kind: 'mulligan' });
    expect(await page.evaluate(() => window.cpGestures)).toEqual(expect.arrayContaining(['chosen', 'deal']));
    await expect(board).toHaveAttribute('data-modal', 'mull');
    await expect(board.locator('.cp-modal[data-modal="mull"] [data-action]')).toHaveCount(2);
    await capture(page, '5.2-captures', 'first-or-second-to-mulligan');
});

test('les deux décisions jouées à l\'écran mènent au premier tour, jusqu\'à la première demande du siège 0', async ({ page }) => {
    const { id, board, data, advanced, states } = await open(page, 'first-or-second');
    await answer(board, board.locator('.cp-ask [data-action]').first());
    await expect(board).toHaveAttribute('data-modal', 'mull');
    const mulligan = await served(page, id);
    const keep = mulligan.projection.legalActions.find((action) => action.id === 'keep_hand');
    await answer(board, board.locator('.cp-modal[data-modal="mull"]').getByRole('button', { name: keep.label }));

    const now = await stoppedAt(page, board, id);
    expect(now.projection.turn, 'le premier tour').toBe(1);
    expect(now.projection.awaiting?.seat, 'arrêtée sur une demande au siège 0').toBe(0);
    await expect(board.locator('[data-ask-kind]')).toHaveAttribute('data-ask-kind', now.projection.awaiting.kind);
    await expect(board.locator('.cp-turnbar__n')).toHaveText('TOUR 1');
    await expect(board).toHaveAttribute('data-modal', '');
    const gestures = await page.evaluate(() => window.cpGestures);
    expect(gestures).toEqual(expect.arrayContaining(['chosen', 'deal', 'kept', 'spend', 'begin']));
    expect(gestures.indexOf('spend')).toBeLessThan(gestures.indexOf('begin'));
    // Deux suites de pas, chacune au rang que la réponse a rendu : aucune lecture de `/state` entre deux pas.
    expect(advanced.every((body) => Object.keys(body).join() === 'seq')).toBe(true);
    expect(states.length, 'une lecture au chargement, une après chaque réponse').toBe(3);
    expect(advanced.at(-1).seq).toBe(now.sequence - 1);
    expect(advanced[0].seq).toBe(data.sequence + 1);
    await capture(page, '5.2-captures', 'two-decisions-first-turn');
});

test('mulligan : la main servie dans la fenêtre, « Garder sa main » envoyé, la page avance jusqu\'au tour 1', async ({ page }) => {
    const { id, board, data, advanced } = await open(page, 'mulligan');
    const hand = data.projection.state.seats[0].zones.hand.map((card) => card.id);
    await expect(board).toHaveAttribute('data-modal', 'mull');
    const box = board.locator('.cp-modal[data-modal="mull"]');
    await expect(box).toBeVisible();
    await expect(box.locator('.cp-card.cp-card--l')).toHaveCount(hand.length);
    expect(await box.locator('.cp-card').evaluateAll((cards) => cards.map((c) => c.dataset.id))).toEqual(hand);
    expect(await box.locator('.cp-landing').count(), 'chaque carte a fini son vol').toBe(0);
    const offer = data.projection.legalActions;
    expect(await box.locator('[data-action]').evaluateAll((b) => b.map((one) => one.dataset.action)))
        .toEqual(offer.map((action) => action.id));
    expect(advanced, 'une question au siège 0 : la page n\'avance pas').toEqual([]);
    await capture(page, '5.1-captures', 'mulligan-window');

    const keep = offer.find((action) => action.id === 'keep_hand');
    const sent = page.waitForRequest((r) => r.url().endsWith(`/api/sessions/${id}/action`) && r.method() === 'POST');
    await answer(board, box.getByRole('button', { name: keep.label }));
    expect((await sent).postDataJSON()).toEqual({ seq: data.sequence, actionId: 'keep_hand' });

    const now = await stoppedAt(page, board, id);
    oneAtATime(advanced, data.sequence + 1);
    expect(now.projection.turn).toBe(1);
    expect(now.projection.awaiting?.seat).toBe(0);
    await expect(box).toBeHidden();
    await expect(board.locator('.cp-hand > .cp-hcard > .cp-card')).toHaveCount(now.projection.board.seats[0].counts.hand);
    await capture(page, '5.2-captures', 'mulligan-kept-first-turn');
});

test('mulligan : « Mulligan » envoyé, la main rendue au deck, repiochée, puis le tour 1', async ({ page }) => {
    const { id, board, data, advanced } = await open(page, 'mulligan');
    const redo = data.projection.legalActions.find((action) => action.id === 'use_mulligan');
    const box = board.locator('.cp-modal[data-modal="mull"]');
    await answer(board, box.getByRole('button', { name: redo.label }));

    const now = await stoppedAt(page, board, id);
    oneAtATime(advanced, data.sequence + 1);
    expect(await page.evaluate(() => window.cpGestures)).toEqual(expect.arrayContaining(['returned', 'redraw']));
    expect(now.projection.turn).toBe(1);
    expect(now.projection.awaiting?.seat).toBe(0);
    await expect(box).toBeHidden();
    await expect(board.locator('.cp-hand > .cp-hcard')).toHaveCount(now.projection.board.seats[0].counts.hand);
    await expect(board.locator('[data-k="p1-deck"] .cp-count'))
        .toHaveText(String(now.projection.board.seats[0].counts.deck));
    await capture(page, '5.2-captures', 'mulligan-returned-first-turn');
});

test('first-turn : rien n\'est demandé au siège 0, la page avance seule jusqu\'à sa première demande', async ({ page }) => {
    const { id, board, data, advanced, states } = await open(page, 'first-turn');
    expect(data.projection.awaiting?.seat, 'servi après la lecture : une demande au siège 0').toBe(0);
    const now = await stoppedAt(page, board, id);
    expect(advanced.length).toBeGreaterThan(0);
    oneAtATime(advanced, advanced[0].seq);
    expect(advanced.at(-1).seq).toBe(now.sequence - 1);
    expect(states, 'une seule lecture de /state, au chargement').toHaveLength(1);
    await expect(board.locator('[data-ask-kind]')).toHaveAttribute('data-ask-kind', now.projection.awaiting.kind);
    await expect(board.locator('.cp-turnbar__n')).toHaveText(`TOUR ${now.projection.turn}`);
    await capture(page, '5.2-captures', 'first-turn-advanced');
});

test('un refus du serveur s\'affiche tel qu\'il l\'a écrit', async ({ page }) => {
    const { id, board, data } = await open(page, 'first-or-second');
    // Un autre onglet a déjà répondu : le rang que la page a peint est périmé.
    const first = data.projection.legalActions[0].id;
    expect((await page.request.post(`/api/sessions/${id}/action`, { data: { seq: data.sequence, actionId: first } }))
        .status()).toBe(200);
    await board.locator('.cp-ask [data-action]').first().click();
    const line = board.locator('[data-refused]');
    await expect(line).toBeVisible();
    const again = await page.request.post(`/api/sessions/${id}/action`, { data: { seq: data.sequence, actionId: first } });
    expect(again.status()).toBe(409);
    await expect(line).toHaveText((await again.json()).error.message);
    // L'état relu, la page reprend la partie là où l'autre onglet l'a laissée : jusqu'à la fenêtre du mulligan.
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await stoppedAt(page, board, id);
    await expect(board).toHaveAttribute('data-modal', 'mull');
    await capture(page, '5.2-captures', 'refused');
});

test('mouvement réduit : la fenêtre du mulligan s\'ouvre sans trajet, l\'information reste', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    const { board, advanced } = await open(page, 'mulligan');
    expect(await board.evaluate((el) => getComputedStyle(el).getPropertyValue('--ca-reduced').trim())).toBe('1');
    await expect(board.locator('.cp-modal[data-modal="mull"]')).toBeVisible();
    await expect(board.locator('.cp-landing')).toHaveCount(0);
    await expect(page.locator('.ca-ghost')).toHaveCount(0);
    expect(advanced, 'une question au siège 0 : la page n\'avance pas').toEqual([]);
});
