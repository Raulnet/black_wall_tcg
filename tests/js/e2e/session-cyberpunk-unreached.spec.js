/*
 * L'ENVOI QUI N'ABOUTIT PAS (cyberpunk E9/5.20). Le kit ne montre pas cette panne. Cinq scénarios courts sur le point
 * `refused` de la partie de test du plateau `cyberpunk-board` (fiche E9/4.1) : la demande `main_phase` au siège 0, où
 * « Passer le tour » (`pass_turn`) est la seule offre.
 *
 *   1. `POST /action` avorté une fois par le spec (`route.abort()`) : la ligne du refus dit la panne par le texte du
 *      gabarit, sans règle ni « Reprendre » ; le bouton se rallume, l'écran est celui du dernier état servi, rien n'est
 *      rejoué ni relu ; le second essai, laissé passer, est accepté et la ligne se retire.
 *   2. La réponse perdue : l'envoi ARRIVE au serveur (`route.fetch()`), qui avance, mais sa réponse n'arrive pas à la
 *      page (`route.abort()`). La page reste sur l'état peint ; le second essai rencontre le rang périmé (`409`), le
 *      chemin de la 5.13 relit `/state`, et la page se remet sur l'état servi.
 *   3. `POST /advance` avorté une fois, après un `pass_turn` accepté : le lecteur de pas s'arrête sur le dernier état
 *      peint, la ligne porte « Reprendre » ; le joueur le presse, et la relecture de `/state`, avortée à son tour une
 *      fois, ramène la même ligne sans rien repeindre ; pressé encore, la page relit `/state` et le lecteur reprend.
 *   4. (E12/5.1) Le moteur qui ne sert pas : `POST /advance` écrit son rang, puis la route répond le `503` de
 *      `src/Api/NativeEngineErrors.php` ; la ligne redit le message servi, et « Reprendre » relit `/state` sans jamais
 *      redemander le pas déjà écrit.
 *   5. (E12/5.1) Le même `503` à `POST /action` : une panne, jamais un refus — ni règle, ni bulle ; le geste se refait.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
/**
 * La marge de `settled()` (E9/5.17.2) : après `pass_turn`, la page lit seule la fin du tour et le tour du CPU, une
 * vingtaine de `/advance` avec leurs gestes, avant de rendre la main au siège 0. Mesuré sous douze processus PHP
 * saturés (charge médiane 17) : le scénario passe en 32 à 33 s, puis rougit dès que chaque pas du serveur dépasse
 * ≈ 650 ms, la lecture étant encore en cours à 30 s (17 à 20 pas servis). 90 s, la marge des lecteurs du point
 * `end-of-turn` (E9/5.17.1).
 */
const TURN = { timeout: 90_000 };
const FOLDER = '5.20-captures';
const ZONES = ['[data-mat="p1"]', '[data-mat="p2"]', '[data-k="p1-hand"]', '[data-k="p2-hand"]', '[data-gigs-band]',
    '[data-k="turnbar"]', '[data-ask]'];

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

const zonesOf = (page) => page.evaluate((selectors) => selectors
    .map((selector) => document.querySelector(selector)?.innerHTML ?? null), ZONES);

/** Le texte de la panne, tel que le gabarit le sert (`data-texts`). */
const unreachedText = (page) => page.locator('[data-cyberpunk-board]')
    .evaluate((root) => JSON.parse(root.dataset.texts)['board.unreached']);

/** Ouvre le point `refused` et compte les requêtes de la session à partir de là. */
async function open(page) {
    const id = await openPoint(page, 'cyberpunk-board', 'refused');
    const start = await served(page, id);
    expect(start.projection.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    expect(start.projection.legalActions.map((one) => one.id)).toEqual(['pass_turn']);
    const sent = { action: [], advance: [], state: [] };
    page.on('request', (request) => {
        const url = request.url();
        for (const kind of Object.keys(sent)) {
            if (url.includes(`/api/sessions/${id}/${kind}`)) {
                sent[kind].push(request.method() === 'POST' ? request.postDataJSON() : url);
            }
        }
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await expect(board).toHaveAttribute('data-sequence', String(start.sequence));

    return { id, seq: start.sequence, sent, board, button: board.locator('[data-ask] [data-action="pass_turn"]') };
}

/** La page a fini de lire le tour du CPU : peinte, son lecteur arrêté, au rang que le serveur sert (marge `TURN`). */
async function settled(page, id, board) {
    await expect.poll(async () => {
        const at = (await served(page, id)).sequence;
        const painted = await board.getAttribute('data-painted');
        const reading = await board.getAttribute('data-reading');

        return painted === 'true' && reading !== 'true' && (await board.getAttribute('data-sequence')) === String(at);
    }, TURN).toBe(true);
}

test('POST /action avorté : la panne dite sans règle, la main rendue sur l\'état servi, le second essai aboutit',
    async ({ page }) => {
        const { id, seq, sent, board, button } = await open(page);
        const before = await zonesOf(page);
        const text = await unreachedText(page);
        expect(text).toBeTruthy();
        await capture(page, FOLDER, 'unreached-before');

        await page.route(`**/api/sessions/${id}/action`, (route) => route.abort(), { times: 1 });
        const states = sent.state.length;
        await button.click();
        const line = board.locator('[data-refused]');
        await expect(line).toBeVisible();
        await expect(line).toHaveAttribute('role', 'alert');
        await expect(line).toHaveAttribute('data-unreached', 'true');
        await expect(line).toHaveText(text);
        await expect(line.locator('.pf-rule')).toHaveCount(0);
        await expect(line.locator('[data-resume]'), 'une réponse se rejoue par son geste').toHaveCount(0);
        await expect(page.locator('.ca-bubble'), 'pas la bulle d\'un refus servi').toHaveCount(0);
        await expect(button).toBeEnabled();
        expect(sent.action).toEqual([{ seq, actionId: 'pass_turn' }]);
        expect(sent.state.length, 'rien n\'est relu tout seul').toBe(states);
        expect(sent.advance, 'rien n\'est avancé tout seul').toEqual([]);
        expect((await served(page, id)).sequence, 'rien n\'a atteint le serveur').toBe(seq);
        await expect(board).toHaveAttribute('data-sequence', String(seq));
        expect(await zonesOf(page), 'l\'écran est celui du dernier état servi').toEqual(before);
        await capture(page, FOLDER, 'unreached-action');

        // Le menu se rouvre lui aussi : la carte de la main n'a que « Info », comme avant l'envoi.
        await board.locator('[data-k="p1-hand"] .cp-card[data-id="s0-m04"]').click({ button: 'right' });
        await expect(page.locator('.cp-menu .cp-menu__item')).toHaveCount(1);
        await page.keyboard.press('Escape');

        const replayed = page.waitForResponse((one) => one.url().includes(`/api/sessions/${id}/action`));
        await button.click();
        expect((await replayed).status()).toBe(200);
        expect(sent.action[1]).toEqual({ seq, actionId: 'pass_turn' });
        await expect(line).toBeHidden();
    });

test('la réponse perdue : le serveur a avancé, la page non ; le second essai rencontre le 409 et la page se remet',
    async ({ page }) => {
        const { id, seq, sent, board, button } = await open(page);
        const text = await unreachedText(page);
        await page.route(`**/api/sessions/${id}/action`, async (route) => {
            await route.fetch();
            await route.abort();
        }, { times: 1 });
        await button.click();
        const line = board.locator('[data-refused]');
        await expect(line).toHaveText(text);
        await expect(button).toBeEnabled();
        await expect(board).toHaveAttribute('data-sequence', String(seq));
        expect((await served(page, id)).sequence, 'l\'action a atteint le serveur').toBeGreaterThan(seq);

        const stale = page.waitForResponse((one) => one.url().includes(`/api/sessions/${id}/action`));
        await button.click();
        const response = await stale;
        expect(response.status()).toBe(409);
        expect((await response.json()).error.code).toBe('STALE_SEQUENCE');
        await expect(line).not.toHaveAttribute('data-unreached', 'true');
        await settled(page, id, board);
        expect(Number(await board.getAttribute('data-sequence'))).toBeGreaterThan(seq);
        expect(sent.action.map((one) => one.seq)).toEqual([seq, seq]);
    });

test('POST /advance avorté : le lecteur arrêté sur l\'état peint, « Reprendre » le relance', async ({ page }) => {
    const { id, seq, sent, board, button } = await open(page);
    const text = await unreachedText(page);
    await page.route(`**/api/sessions/${id}/advance`, (route) => route.abort(), { times: 1 });
    const accepted = page.waitForResponse((one) => one.url().includes(`/api/sessions/${id}/action`));
    await button.click();
    expect((await accepted).status()).toBe(200);
    const line = board.locator('[data-refused]');
    const resume = line.locator('[data-resume]');
    await expect(resume).toBeVisible(READ);
    await expect(line).toHaveAttribute('data-unreached', 'true');
    await expect(line).toContainText(text);
    // L'état peint est celui que `/state` a servi après l'action : aucun pas n'a été écrit depuis.
    const after = await served(page, id);
    expect(after.sequence).toBeGreaterThan(seq);
    await expect(board).toHaveAttribute('data-sequence', String(after.sequence));
    await expect(board).not.toHaveAttribute('data-reading', 'true');
    expect(sent.advance.length, 'un seul pas demandé, aucun redemandé tout seul').toBe(1);
    await capture(page, FOLDER, 'unreached-advance');

    // « Reprendre » relit d'abord `/state` : avortée elle aussi une fois, la ligne revient, l'écran ne bouge pas.
    const painted = await zonesOf(page);
    await page.route(`**/api/sessions/${id}/state**`, (route) => route.abort(), { times: 1 });
    const lost = page.waitForEvent('requestfailed', (one) => one.url().includes(`/api/sessions/${id}/state`));
    await resume.click();
    await lost;
    await expect(resume).toBeVisible();
    await expect(line).toHaveAttribute('data-unreached', 'true');
    await expect(board).toHaveAttribute('data-sequence', String(after.sequence));
    expect(await zonesOf(page), 'une lecture sans réponse ne repeint rien').toEqual(painted);
    expect(sent.advance.length).toBe(1);

    await resume.click();
    await expect(line).toBeHidden();
    await settled(page, id, board);
    expect(sent.advance.length).toBeGreaterThan(1);
    expect(Number(await board.getAttribute('data-sequence'))).toBeGreaterThan(after.sequence);
});

/** Le corps que `NativeEngineErrors` écrit quand le service `engine` est arrêté. */
const DOWN = { status: 503, contentType: 'application/json', body: JSON.stringify({ success: false, error: {
    code: 'ENGINE_UNAVAILABLE', message: 'Le service Rust ne répond pas à http://engine:8080 (arrêté).' } }) };

test('le moteur tombe après l\'écriture d\'un rang : « Reprendre » relit /state, le pas écrit n\'est pas redemandé',
    async ({ page }) => {
        const { id, sent, board, button } = await open(page);
        await page.route(`**/api/sessions/${id}/advance`, async (route) => {
            await route.fetch();
            await route.fulfill(DOWN);
        }, { times: 1 });
        await button.click();
        const line = board.locator('[data-refused]');
        await expect(line.locator('[data-resume]')).toBeVisible(READ);
        await expect(line).toContainText('Le service Rust ne répond pas');
        await expect(line).toHaveAttribute('role', 'alert');
        await expect(board.locator('[data-state-error]')).toBeHidden();
        const lost = sent.advance[0].seq;
        expect(sent.advance.length, 'aucun pas redemandé tout seul').toBe(1);
        await expect(board).toHaveAttribute('data-sequence', String(lost));
        expect((await served(page, id)).sequence, 'le rang est gardé').toBe(lost + 1);

        const states = sent.state.length;
        await line.locator('[data-resume]').click();
        await expect(line).toBeHidden();
        await settled(page, id, board);
        expect(sent.state.length).toBeGreaterThan(states);
        expect(sent.advance.length).toBeGreaterThan(1);
        expect(sent.advance.slice(1).every((one) => one.seq > lost), 'le pas écrit n\'est pas rejoué').toBe(true);
    });

test('le moteur ne sert pas /action : une panne et non un refus, le geste refait aboutit', async ({ page }) => {
    const { id, seq, sent, board, button } = await open(page);
    await page.route(`**/api/sessions/${id}/action`, (route) => route.fulfill(DOWN), { times: 1 });
    await button.click();
    const line = board.locator('[data-refused]');
    await expect(line).toContainText('Le service Rust ne répond pas');
    await expect(line.locator('[data-resume]')).toBeVisible();
    await expect(line.locator('.pf-rule')).toHaveCount(0);
    await expect(page.locator('.ca-bubble')).toHaveCount(0);
    await expect(button).toBeEnabled();
    expect(sent.action).toEqual([{ seq, actionId: 'pass_turn' }]);

    const replayed = page.waitForResponse((one) => one.url().includes(`/api/sessions/${id}/action`));
    await button.click();
    expect((await replayed).status()).toBe(200);
    await expect(line).toBeHidden();
});
