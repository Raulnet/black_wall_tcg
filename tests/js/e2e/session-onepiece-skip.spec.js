/*
 * PASSER UN GESTE : SAUTER À LA FIN D'UN PAS (one-piece E6/4.24, ligne 8.6, § 7 bis) — humain (siège 0, Ace) contre
 * CPU (Luffy), les deux listes de démonstration, graine 7 : le CPU commence, si bien que son tour 1 se rejoue avant la
 * première demande `main` du joueur, au tour 2.
 *
 * Ce que le saut fait se LIT pendant qu'il le fait : un observateur posé avant le chargement note chaque vitesse posée
 * sur le plateau (`--op-speed` en ligne), chaque passage de la classe du saut (`op-anim-skipping`) et chaque fois que
 * « Skip » se montre ou se cache. À la fin, la demande suivante est posée entière — sa Demande, ses boutons, aucune
 * vitesse ni saut restés posés — et la page rechargée pose le même plateau au même octet : le rendu direct du rang.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const HUMAN = `${TAG}op-skip human`;
const CPU = `${TAG}op-skip cpu`;
const SEED = 7;

/** L'observateur : vitesses, sauts et bouton, dans l'ordre (`window.__skip`). */
function observe() {
    window.__skip = [];
    const note = (...entry) => window.__skip.push(entry);
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            const node = m.target;
            if (node.matches?.('[data-op-board]') && m.attributeName === 'style') {
                note('speed', node.style.getPropertyValue('--op-speed') || null);
            } else if (node.matches?.('[data-op-board]') && m.attributeName === 'class') {
                const on = node.classList.contains('op-anim-skipping');
                const was = (m.oldValue ?? '').split(' ').includes('op-anim-skipping');
                if (on !== was) {
                    note('skipping', on);
                }
            } else if (node.matches?.('[data-skip]') && m.attributeName === 'hidden') {
                note('button', !node.hidden);
            }
        }
    }).observe(document, { subtree: true, attributes: true, attributeFilter: ['style', 'class', 'hidden'],
        attributeOldValue: true });
}

async function create(page, label) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await page.request.post('/api/sessions', {
        data: {
            seats: [{ deck: decks[0], controller: 'human', name: HUMAN },
                { deck: decks[1], controller: 'cpu', name: CPU }],
            seed: SEED,
            matchId: `${TAG}op-skip ${label}`,
        },
    });
    expect(created.status(), await created.text()).toBe(201);

    return (await created.json()).data.sessionId;
}

async function open(page, id) {
    await page.addInitScript(observe);
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
}

/** Le mulligan de la mise en place : garder (Entrée). Le CPU a gagné le tirage, il n'y a pas de « premier ». */
async function keep(page) {
    const look = page.locator('.op-look-veil');
    await expect(look.locator('[data-act="keep"]')).toBeFocused({ timeout: 30_000 });
    await page.keyboard.press('Enter');
    await expect(look).toHaveCount(0);
}

const seen = (page) => page.evaluate(() => window.__skip);
const mainAsked = async (board, turn) => (await board.locator(`[data-mid] .op-turn[data-turn="${turn}"]`).count()) > 0
    && board.locator('[data-ask] [data-ask-kind="main"] [data-answer="end_main_phase"]').isVisible();

/**
 * Le tour du CPU rejoué jusqu'à la demande `main` du joueur au tour `turn` : à chaque fois que « Skip » se montre, un
 * saut — un clic au milieu du plateau (`by: 'board'`) ou sur le bouton (`by: 'button'`). Une question que l'écran pose
 * au joueur entre-temps (`block`, `counter`…) est vérifiée posée entière, puis reçoit son refus par les routes et la
 * page est rechargée. `by: null` ne saute rien (la mesure de référence). Rend le nombre de sauts, les questions
 * rencontrées et la durée jusqu'à la demande `main` (`ms`).
 */
async function skipUntilMain(page, board, id, turn, by, shotAt = null) {
    const button = board.locator('[data-skip]');
    const mid = board.locator('[data-mid]');
    const stopped = board.locator('[data-ask] .op-side__ask:not(.is-theirs):not([data-ask-kind="main"])');
    const out = { skips: 0, asked: [], ms: 0 };
    const started = Date.now();
    while (Date.now() - started < 300_000) {
        if (await mainAsked(board, turn)) {
            out.ms = Date.now() - started;

            return out;
        }
        const projection = await stoppedOn(page, board, id, stopped);
        if (projection) {
            await expectPosedWhole(board);
            const declines = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost',
                'choose_nothing', 'decline_replacement'];
            const action = declines.map((kind) => projection.legalActions.find((one) => one.kind === kind))
                .find(Boolean) ?? projection.legalActions[0];
            out.asked.push(`${projection.awaiting.kind}→${action.kind}`);
            const sent = await page.request.post(`/api/sessions/${id}/action`,
                { data: { seq: projection.sequence, actionId: action.id } });
            expect((await sent.json()).success).toBe(true);
            await page.reload();
            continue;
        }
        if (by !== null && await button.isVisible()) {
            if (shotAt && await board.locator('[data-ask] [data-ask-kind="opponent"]').isVisible()) {
                // « Skip » montré pendant la tenue « l'adversaire décide » d'un pas du CPU, avant de sauter.
                await shot(page, shotAt);
                shotAt = null;
            }
            if (by === 'button') {
                await button.click({ timeout: 2_000 }).catch(() => null);
            } else {
                const box = await mid.boundingBox();
                if (box) {
                    await page.mouse.click(box.x + 8, box.y + box.height / 2);
                }
            }
            out.skips += 1;
        }
        await page.waitForTimeout(25);
    }
    throw new Error(`no main request on turn ${turn}`);
}

/**
 * La projection d'une question posée au joueur que la page tient au dernier rang (sa Demande à lui, pas la phrase d'un
 * pas en cours) ; `null` sinon.
 */
async function stoppedOn(page, board, id, stopped) {
    if (!(await stopped.isVisible())) {
        return null;
    }
    const { projection } = (await (await page.request.get(`/api/sessions/${id}/state`)).json()).data;
    const asked = projection.awaiting?.seat === 0 && projection.awaiting.kind !== 'main';
    const posedThere = String(projection.sequence) === await board.getAttribute('data-sequence');

    return asked && posedThere ? projection : null;
}

/** La demande posée entière : aucune vitesse ni saut restés sur le plateau, « Skip » caché, la Demande en place. */
async function expectPosedWhole(board) {
    await expect(board.locator('[data-skip]')).toBeHidden();
    expect(await board.evaluate((root) => ({
        speed: root.style.getPropertyValue('--op-speed'),
        skipping: root.classList.contains('op-anim-skipping'),
    }))).toEqual({ speed: '', skipping: false });
    await expect(board.locator('[data-ask] .op-side__ask:not(.is-theirs)')).toBeVisible();
}

/** Le plateau tel qu'il est posé, images retirées. */
const posed = (board) => board.evaluate((root) => {
    const copy = root.cloneNode(true);
    copy.querySelectorAll('img').forEach((img) => img.remove());

    return { board: copy.querySelector('.op-bd').innerHTML, rank: root.dataset.sequence };
});

async function expectPosedLikeDirect(page, board) {
    const live = await posed(board);
    await page.reload();
    await expect(board).toHaveAttribute('data-sequence', live.rank);
    await expect(board.locator('[data-ask] [data-ask-kind="main"]')).toBeVisible();
    expect(await posed(board)).toEqual(live);
}

test('sans saut : le tour 1 du CPU rejoué à 1,5, « Skip » montré à chaque pas, la vitesse de la page rendue', async ({
    page,
}) => {
    const id = await create(page, 'whole');
    const board = await open(page, id);
    await keep(page);
    const done = await skipUntilMain(page, board, id, 2, null);
    await expectPosedWhole(board);
    const entries = await seen(page);
    const speeds = entries.filter((e) => e[0] === 'speed').map((e) => e[1]);
    console.log(`partie #${id} : sans saut en ${done.ms} ms, rang ${await board.getAttribute('data-sequence')}, `
        + `vitesses : ${speeds.join(' ')}`);
    expect(speeds).toContain('1.5');
    expect(speeds).not.toContain('0.02');
    expect(entries.filter((e) => e[0] === 'skipping')).toEqual([]);
    expect(entries.filter((e) => e[0] === 'button' && e[1]).length).toBeGreaterThan(0);
});

test('sauter le tour du CPU au clic sur le plateau : rejoué à 1,5, chaque pas sauté, la demande `main` posée entière', async ({
    page,
}) => {
    const id = await create(page, 'board');
    const board = await open(page, id);
    await keep(page);
    const done = await skipUntilMain(page, board, id, 2, 'board', 'op-skip-1-button');
    await expectPosedWhole(board);
    await expect(board.locator('[data-ask] [data-answer="end_main_phase"]')).toBeEnabled();
    await shot(page, 'op-skip-1-main');
    const entries = await seen(page);
    console.log(`partie #${id} : ${done.skips} sauts en ${done.ms} ms, rang ${await board.getAttribute('data-sequence')}, `
        + `questions : ${done.asked.join(', ') || 'aucune'}`);

    expect(done.skips).toBeGreaterThan(0);
    // Le geste adverse se rejoue à 1,5 ; sauté, la vitesse tombe à 0,02 ; à la fin de chaque pas, celle de la page.
    expect(entries.filter((e) => e[0] === 'speed').map((e) => e[1])).toContain('1.5');
    expect(entries.filter((e) => e[0] === 'speed').map((e) => e[1])).toContain('0.02');
    expect(entries.filter((e) => e[0] === 'skipping' && e[1]).length).toBeGreaterThan(0);
    expect(entries.filter((e) => e[0] === 'button' && e[1]).length).toBeGreaterThan(0);
    // Chaque saut posé est retiré : autant d'entrées que de sorties.
    const skipping = entries.filter((e) => e[0] === 'skipping');
    expect(skipping.filter((e) => e[1]).length).toBe(skipping.filter((e) => !e[1]).length);

    await expectPosedLikeDirect(page, board);
});

test('sauter au bouton « Skip » : le tour 3 du CPU sauté, la demande suivante posée entière, la page rechargée égale', async ({
    page,
}) => {
    const id = await create(page, 'button');
    const board = await open(page, id);
    await keep(page);
    await expect.poll(() => mainAsked(board, 2), { timeout: 120_000 }).toBe(true);
    await expect(board.locator('[data-skip]')).toHaveText('Skip ▸▸');
    await board.locator('[data-ask] [data-answer="end_main_phase"]').click();
    const done = await skipUntilMain(page, board, id, 4, 'button');
    await expectPosedWhole(board);
    await shot(page, 'op-skip-2-main');
    console.log(`partie #${id} : ${done.skips} sauts au bouton en ${done.ms} ms, rang ${await board.getAttribute('data-sequence')}, `
        + `questions : ${done.asked.join(', ') || 'aucune'}`);
    expect(done.skips).toBeGreaterThan(0);
    expect((await seen(page)).filter((e) => e[0] === 'speed').map((e) => e[1])).toContain('0.02');

    await expectPosedLikeDirect(page, board);
});
