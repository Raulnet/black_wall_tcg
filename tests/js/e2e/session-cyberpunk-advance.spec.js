/*
 * LE LECTEUR DE PAS (cyberpunk E9/5.2) : la page fait avancer la partie par `POST /advance`, un pas à la fois, tant
 * qu'aucune demande n'est posée au siège qui regarde. Le point de test est `end-of-turn` de `cyberpunk-turn` — la fin
 * du tour 1 du siège 0, rien n'y est demandé — : la page avance seule, la fin du tour puis le tour du CPU, jusqu'à la
 * première demande posée au siège 0, sans un geste du joueur et sans relire `/state`.
 *
 * Un refus de `/advance` arrête le lecteur, son message affiché tel que le serveur l'a écrit (la route est répondue
 * par le spec, le serveur ne refusant pas un pas légal) ; une page ouverte à un rang passé n'avance rien.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

test.describe.configure({ mode: 'parallel' });

const READ = { timeout: 30000 };
/*
 * La lecture du point `end-of-turn` (E9/5.17.1) : vingt pas, la fin du tour 1 puis le tour 2 du CPU jusqu'à la
 * demande posée au siège 0, dont ≈ 12,8 s joués par construction (les gestes, deux tenues de 900 ms) et vingt
 * `/advance` servis un à un. Mesurée de `goto` à `data-painted` : 16,5 s au repos, 22 s sous la suite entière, 39 s
 * sous la suite et douze processus PHP saturés (charge médiane 37). Trente secondes ne couvraient pas la charge ;
 * 90 s, plus du double de la pire.
 */
const TURN = { timeout: 90_000 };

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

/** Les requêtes de la page à la partie `id` : les corps de `/advance`, les adresses de `/state`. */
function watch(page, id) {
    const seen = { advanced: [], states: [] };
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/advance`)) {
            seen.advanced.push(request.postDataJSON());
        } else if (request.url().includes(`/api/sessions/${id}/state`)) {
            seen.states.push(request.url());
        }
    });

    return seen;
}

test('end-of-turn : la page avance seule, un pas à la fois, jusqu\'à la première demande posée au siège 0', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-turn', 'end-of-turn');
    const start = await served(page, id);
    expect(start.projection.awaiting, 'rien n\'est demandé au point').toBeNull();
    const seen = watch(page, id);

    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', TURN);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    const now = await served(page, id);
    expect(now.projection.awaiting?.seat, 'arrêtée sur une demande au siège 0').toBe(0);
    expect(now.projection.state.result ?? null).toBeNull();
    await expect(board).toHaveAttribute('data-sequence', String(now.sequence));
    await expect(board).toHaveAttribute('data-reading', 'false');
    await expect(board.locator('[data-ask-kind]')).toHaveAttribute('data-ask-kind', now.projection.awaiting.kind);
    await expect(board.locator('.cp-turnbar__n')).toHaveText(`TOUR ${now.projection.turn}`);
    expect(now.projection.turn, 'le tour du CPU a été joué').toBeGreaterThan(start.projection.turn);

    // Un pas à la fois : chaque `/advance` porte `{seq}` seul, au rang que le pas précédent a rendu.
    expect(seen.advanced.length).toBe(now.sequence - start.sequence);
    seen.advanced.forEach((body, i) => expect(body).toEqual({ seq: start.sequence + i }));
    expect(seen.states, 'une seule lecture de /state, au chargement').toHaveLength(1);

    // Chaque côté peint tel que le dernier pas le sert.
    for (const [side, seat] of [['p1', 0], ['p2', 1]]) {
        const counts = now.projection.board.seats[seat].counts;
        await expect(board.locator(`[data-k="${side}-deck"] .cp-count`)).toHaveText(String(counts.deck));
        await expect(board.locator(`[data-k="${side}-trash"] .cp-count`)).toHaveText(String(counts.trash));
    }
    await capture(page, '5.2-captures', 'end-of-turn-advanced');
});

test('un refus de /advance arrête le lecteur, son message affiché tel que le serveur l\'a écrit', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-turn', 'end-of-turn');
    const start = await served(page, id);
    const message = 'This game is at sequence 99, not 1.';
    await page.route(`**/api/sessions/${id}/advance`, (route) => route.fulfill({ status: 409,
        contentType: 'application/json',
        body: JSON.stringify({ success: false, error: { code: 'STALE_SEQUENCE', message } }) }));
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toHaveText(message);
    await expect(board).toHaveAttribute('data-sequence', String(start.sequence));
    await capture(page, '5.2-captures', 'advance-refused');
});

test('le garde-fou : le même rang rendu sans demande ni fin arrête le lecteur, l\'erreur affichée', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-turn', 'end-of-turn');
    const start = await served(page, id);
    let calls = 0;
    await page.route(`**/api/sessions/${id}/advance`, (route) => {
        calls += 1;

        return route.fulfill({ status: 200, contentType: 'application/json',
            body: JSON.stringify({ success: true, data: { step: { kind: 'imposed' }, projection: start.projection } }) });
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toContainText(`le rang ${start.sequence} est revenu`);
    expect(calls, 'le lecteur ne redemande pas').toBe(1);
});

test('une page ouverte à un rang passé est une lecture : elle n\'avance rien', async ({ page }) => {
    const id = await openPoint(page, 'cyberpunk-turn', 'end-of-turn');
    const start = await served(page, id);
    const seen = watch(page, id);
    await page.goto(`/sessions/${id}?sequence=${start.sequence}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true');
    await expect(board).toHaveAttribute('data-sequence', String(start.sequence));
    expect(seen.advanced).toEqual([]);
    expect((await served(page, id)).sequence).toBe(start.sequence);
});
