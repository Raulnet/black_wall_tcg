/*
 * JOUER UNE UNIT (cyberpunk E9/5.7, la séquence B3 de `cp-anim-kit.html`, le chemin du menu). Le point de test est
 * `play-unit` de `cyberpunk-board` (fiche 4.1) — rang 14, tour 1, la demande `main_phase` posée au siège 0, Take Control
 * aux Eddies —, et le premier scénario ne joue QUE cette action : le menu de Corpo Security (`s0-m01`), « Jouer »,
 * l'envoi `play_unit:s0-m01` par `POST /action {seq, actionId}`, puis la page relit `/state` et joue le geste que le pas
 * servi nomme (`played`) : la Unit au centre pendant que les cartes servies dans `paid` se couchent, puis sur le field
 * avec le Lag et la Power que `board` sert. Le lecteur de pas ne fait rien avancer : la demande suivante est encore
 * `main_phase`, au siège 0.
 *
 * Le second scénario ne joue AUCUNE action : il ouvre le point `end-of-turn` de `cyberpunk-turn` (rang 16), d'où le
 * lecteur fait avancer le tour du CPU, qui joue une Unit (fiche 5.2, rangs 30 à 33) ; le geste nommé est le même, côté
 * adverse.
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
const FOLDER = '5.7-captures';
const UNIT = 's0-m01';
const PLAY = `play_unit:${UNIT}`;

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page, fixture, point, reading = READ) {
    const id = await openPoint(page, fixture, point);
    const start = await served(page, id);
    const sent = { actions: [], advanced: [] };
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.actions.push(request.postDataJSON());
        } else if (request.url().includes(`/api/sessions/${id}/advance`)) {
            sent.advanced.push(request.postDataJSON());
        }
    });
    await page.addInitScript(() => {
        window.cpGestures = [];
        window.cpSaid = [];
        document.addEventListener('DOMContentLoaded', () => {
            const el = document.querySelector('[data-cyberpunk-board]');
            new MutationObserver(() => window.cpGestures.push(el.dataset.gesture))
                .observe(el, { attributes: true, attributeFilter: ['data-gesture'] });
            new MutationObserver(() => document.querySelectorAll('.ca-layer .ca-say')
                .forEach((one) => window.cpSaid.push(one.textContent)))
                .observe(document.body, { childList: true, subtree: true });
        });
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', reading);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, start, sent, board };
}

const seatOf = (projection, seat) => projection.state.seats.find((one) => one.seat === seat);
const boardOf = (projection, seat) => projection.board.seats.find((one) => one.seat === seat);
const bodyOf = (projection, seat, id) => boardOf(projection, seat).bodies.find((one) => one.id === id);

test('play-unit : « Jouer » choisi dans le menu de Corpo Security, la Unit arrive sur le field avec son Lag', async ({ page }) => {
    const { id, start, sent, board } = await open(page, 'cyberpunk-board', 'play-unit');
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    expect(before.turn).toBe(1);
    const offer = before.legalActions.find((one) => one.id === PLAY);
    expect(offer, 'la Unit est offerte au point play-unit').toBeTruthy();
    expect(seatOf(before, 0).zones.field).toEqual([]);
    expect(seatOf(before, 0).zones.eddies).toEqual([expect.objectContaining({ id: 's0-m37' })]);

    const hand = board.locator(`[data-k="p1-hand"] .cp-card[data-id="${UNIT}"]`);
    const field = board.locator('[data-k="p1-field"]');
    const eddies = board.locator('[data-k="p1-eddies"]');
    await expect(hand).toBeVisible();
    await expect(field.locator('.cp-spot')).toHaveCount(0);
    await expect(eddies.locator('.cp-spot.is-spent')).toHaveCount(0);
    await capture(page, FOLDER, 'unit-before');

    await hand.click({ button: 'right' });
    const item = page.locator(`.cp-menu__item[data-act="${PLAY}"]`);
    await expect(item.locator('.cp-menu__l')).toHaveText(offer.label);
    await capture(page, FOLDER, 'unit-menu');
    await item.click();

    // Le geste, joué après la réponse du serveur : la Unit tenue au centre, sous l'étiquette du montant payé servi.
    const shown = page.locator('.ca-layer .ca-ghost.ca-shown');
    await expect(shown.locator('.ca-say')).toHaveText(/^Unit · \d+ €\$$/, READ);
    await expect(shown.locator(`.cp-card[data-id="${UNIT}"]`)).toHaveCount(1);
    await expect(field.locator('.cp-spot.cp-landing')).toHaveCount(1);
    await capture(page, FOLDER, 'unit-centre');

    await expect.poll(() => sent.actions.length, READ).toBe(1);
    expect(sent.actions).toEqual([{ seq: start.sequence, actionId: PLAY }]);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-refused]')).toBeHidden();
    await expect(page.locator('[data-state-error]')).toBeHidden();

    // Ce que le serveur sert après : le pas qui a joué la Unit, sur le field, ready, avec Lag ; ce qui a payé.
    const after = (await served(page, id)).projection;
    expect(after.sequence).toBe(start.sequence + 1);
    expect(after.step).toMatchObject({ kind: 'answer', seat: 0, request: 'main_phase', actionId: PLAY,
        played: { card: UNIT, printed: 'corpo-security', zone: 'field', lag: true, holder: null } });
    expect(after.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    expect(seatOf(after, 0).zones.field).toEqual([expect.objectContaining({ id: UNIT, lag: true })]);
    const body = bodyOf(after, 0, UNIT);
    expect(body).toMatchObject({ lag: true, state: 'ready', power: after.step.powers.played });
    // Take Control aux Eddies, puis une Legend face cachée nommée par sa place (rang 2 du Legends area).
    const paid = after.step.paid;
    expect(paid).toEqual(['s0-m37', 's0-legends-02']);

    // Ce que l'écran peint : le geste nommé par le pas, puis l'état servi.
    expect(await page.evaluate(() => window.cpGestures)).toContain('unit');
    expect(await page.evaluate(() => window.cpSaid)).toContain(`Unit · ${paid.length} €$`);
    await expect(board).toHaveAttribute('data-sequence', String(after.sequence));
    await expect(board.locator(`[data-k="p1-hand"] .cp-card[data-id="${UNIT}"]`)).toHaveCount(0);
    const spot = field.locator('.cp-spot').filter({ has: page.locator(`.cp-card[data-id="${UNIT}"]`) });
    await expect(spot).toHaveCount(1);
    await expect(spot.locator('.cp-card')).toBeVisible();
    await expect(spot.locator('.cp-mark--lag')).toHaveText('LAG');
    await expect(spot).not.toHaveClass(/is-spent/);
    await expect(field.locator('.cp-landing')).toHaveCount(0);
    await expect(eddies.locator('.cp-spot > .cp-card[data-id="s0-m37"]').locator('..')).toHaveClass(/is-spent/);
    await expect(board.locator('[data-k="p1-legends"] .cp-legend-slot > .cp-spot').nth(2)).toHaveClass(/is-spent/);
    // E9/5.19 : « prêts / total » servis (`board.seats[].eddies`), plus le seul compte (`counts.eddies`).
    await expect(eddies.locator('.cp-eddies__sum b')).toHaveText(String(boardOf(after, 0).eddies.ready));
    await expect(eddies.locator('.cp-eddies__sum small')).toHaveText(`/ ${boardOf(after, 0).eddies.total}`);
    await expect(page.locator('.ca-layer .ca-ghost')).toHaveCount(0);
    expect(sent.advanced, 'une demande au siège 0 : rien à avancer').toEqual([]);
    await capture(page, FOLDER, 'unit-after');
    expect(sent.actions, 'une seule action envoyée').toHaveLength(1);
});

test('play-unit du CPU : le tour adverse lu par le lecteur joue le même geste, côté adverse', async ({ page }) => {
    const { sent, board } = await open(page, 'cyberpunk-turn', 'end-of-turn', TURN);
    expect(await page.evaluate(() => window.cpGestures)).toContain('unit');
    expect((await page.evaluate(() => window.cpSaid)).some((one) => /^Unit · \d+ €\$$/.test(one))).toBe(true);
    await expect(board.locator('[data-k="p2-field"] .cp-spot > .cp-card')).not.toHaveCount(0);
    await expect(page.locator('.ca-layer .ca-ghost')).toHaveCount(0);
    expect(sent.actions, 'aucune action envoyée').toEqual([]);
});
