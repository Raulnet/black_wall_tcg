/*
 * DONNER DES DON!! À L'ÉCRAN (one-piece E6/4.6) — humain (siège 0) contre CPU, les deux listes de démonstration. La
 * graine 7 fait commencer le CPU : au tour 2, le joueur a deux DON!! redressées et son seul Leader sur le terrain.
 *
 * Ce que l'écran joue se LIT pendant qu'il le joue, comme aux 4.4 et 4.5 : un observateur posé avant le chargement de
 * la page note chaque DON!! qui quitte une zone de Coût, chaque languette posée ou montée, chaque puissance qui change
 * et son écart, chaque DON!! qui entre, chaque languette qui s'efface — dans l'ordre.
 *
 * Le tour 3 est celui du CPU : son attaque peut poser au joueur une question (`block`, `counter`…) que l'écran ne sait
 * pas encore poser. Le scénario y répond alors PAR LES ROUTES — le refus offert —, puis recharge la page, qui reprend
 * la partie seule : la méthode du scénario `@long` de la 4.5 (fiche 4.6, écarts au cadrage).
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const HUMAN = `${TAG}op-give human`;
const CPU = `${TAG}op-give cpu`;

/** L'observateur : ce que l'écran a joué, dans l'ordre (`window.__played`). */
function observe() {
    window.__played = [];
    const note = (...entry) => window.__played.push(entry);
    const half = (node) => node.closest?.('[data-half]')?.dataset.half ?? null;
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            const target = m.target.nodeType === 1 ? m.target : m.target.parentElement;
            const power = target?.closest?.('.op-card__pow');
            if (power) {
                note('power', half(power), power.textContent);
                continue;
            }
            const count = target?.closest?.('.op-card__don > b');
            if (count && m.type === 'childList') {
                note('badge', half(count), count.parentElement.textContent);
                continue;
            }
            m.addedNodes.forEach((node) => {
                if (node.nodeType !== 1) {
                    return;
                }
                if (node.classList.contains('op-card__don')) {
                    note('badge', half(target), node.textContent);
                } else if (node.classList.contains('op-delta')) {
                    note('delta', half(target), node.textContent);
                } else if (node.classList.contains('op-don__card')) {
                    note('don_in', half(node), node.classList.contains('is-rested') ? 'rested' : 'active');
                }
            });
            m.removedNodes.forEach((node) => {
                if (node.nodeType !== 1) {
                    return;
                }
                if (node.classList.contains('op-don__card')) {
                    note('don_out', half(target), node.classList.contains('is-chosen') ? 'chosen' : 'other');
                } else if (node.classList.contains('op-card__don')) {
                    note('unbadge', half(target), target.closest('.op-card')?.dataset.id ?? null);
                }
            });
        }
    }).observe(document, { subtree: true, childList: true, characterData: true });
}

async function create(page, seed, label) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await page.request.post('/api/sessions', {
        data: {
            seats: [{ deck: decks[0], controller: 'human', name: HUMAN },
                { deck: decks[1], controller: 'cpu', name: CPU }],
            seed,
            matchId: `${TAG}op-give ${label}`,
        },
    });
    expect(created.status(), await created.text()).toBe(201);

    return (await created.json()).data.sessionId;
}

/** La page ouverte, ses erreurs de console relevées (`errors`) — les images de carte refusées exceptées (4.5). */
async function open(page, id, errors) {
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    await page.addInitScript(observe);
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
}

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

const played = (page) => page.evaluate(() => window.__played);
const logTexts = (board) => board.locator('[data-log] .op-log__what').allTextContents();
const endTurn = (board) => board.locator('[data-ask] [data-ask-kind="main"] [data-answer="end_main_phase"]');
const activeDons = (board) => board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card:not(.is-rested)');
const leader = (board) => board.locator('[data-half="bottom"] [data-zone="lead"] .op-card');
const lit = (board) => board.locator('[data-half="bottom"] .op-card.fx-drop');
const rank = async (board) => Number(await board.getAttribute('data-sequence'));

/**
 * Où cliquer une DON!! : sa tête. À 1 600 × 900, l'éventail de la main du joueur couvre le bas de la zone de Coût : mains
 * affichées, un joueur clique ce qui dépasse de la main, le scénario aussi. Mains masquées (Espace, E6/4.6.2), la DON!!
 * se prend par son centre — le dernier scénario de ce fichier.
 */
const TOP = { position: { x: 30, y: 8 } };

async function untilMain(board, turn) {
    await expect(endTurn(board)).toBeVisible({ timeout: 90_000 });
    await expect(board.locator('[data-mid] .op-turn')).toContainText(`Turn ${turn}`);
}

async function keep(page) {
    const look = page.locator('.op-look-veil');
    await expect(look.locator('[data-act="keep"]')).toBeFocused({ timeout: 30_000 });
    await page.keyboard.press('Enter');
    await expect(look).toHaveCount(0);
}

/** Ce que le serveur offre de donner, pour `n` DON!! : les cartes désignées. */
async function offered(page, id, n) {
    const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);

    return projection.legalActions.filter((action) => action.kind === 'give_don' && action.value === n)
        .map((action) => action.designates[0]).sort();
}

/** La puissance et le nombre de DON!! que l'état SERT à une carte. */
async function servedOf(page, id, card) {
    const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);

    return projection.derived[card];
}

/** Le plateau tel qu'il est posé, images retirées. */
const posed = (board) => board.evaluate((root) => {
    const copy = root.cloneNode(true);
    copy.querySelectorAll('img').forEach((img) => img.remove());

    return { board: copy.querySelector('.op-bd').innerHTML, log: [...copy.querySelectorAll('[data-log] > li')]
            .map((li) => ({ newturn: li.classList.contains('op-log__newturn'), html: li.innerHTML })),
        rank: root.dataset.sequence };
});

/**
 * La page rechargée pose ce que l'écran posait (E6/4.6.2) : le plateau et le rang au même octet, et le journal servi —
 * les DERNIÈRES lignes, que le serveur sert seules (fiche 4.6.2, écart 1) — égal à la fin de celui que l'écran tenait,
 * le trait de tour de sa première ligne excepté (le trait de la première ligne d'une liste n'est jamais posé).
 */
function expectReloadedLike(again, live) {
    expect({ ...again, log: null }).toEqual({ ...live, log: null });
    expect(again.log.length).toBeGreaterThan(0);
    const tail = live.log.slice(-again.log.length);
    expect(again.log.slice(1)).toEqual(tail.slice(1));
    expect(again.log[0].html).toEqual(tail[0].html);
}

async function expectPosedLikeDirect(page, board) {
    const live = await posed(board);
    await page.reload();
    await expect(board).toHaveAttribute('data-sequence', live.rank);
    await expect(endTurn(board)).toBeVisible();
    expectReloadedLike(await posed(board), live);
}

/**
 * Le don joué et la page revenue à la demande `main` : le rang posé est le dernier du serveur — le fait `give_don`,
 * puis le pas imposé qui le suit —, et « End turn » est reposé.
 */
async function settled(page, board, id, before) {
    await expect.poll(async () => {
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
        const posedRank = await rank(board);

        return posedRank > before && posedRank === projection.sequence && projection.awaiting?.kind === 'main';
    }, { timeout: 30_000 }).toBe(true);
    await expect(endTurn(board)).toBeVisible();
}

/** Le refus offert à une question que l'écran ne sait pas encore poser. */
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement'];

/**
 * Le tour du CPU joué par la page jusqu'à la demande `main` du joueur au tour `turn` ; une question que l'écran ne
 * pose pas encore reçoit son refus par les routes, puis la page est rechargée. Rend les réponses ainsi données.
 */
async function untilOwnTurn(page, board, id, turn) {
    const stopped = board.locator('[data-ask] .op-side__ask:not(.is-theirs):not([data-ask-kind="main"])'
        + ':not([data-ask-kind="mulligan"]):not([data-ask-kind="first_or_second"])');
    const mine = board.locator(`[data-mid] .op-turn[data-turn="${turn}"]`);
    const answered = [];
    for (let guard = 0; guard < 40; guard += 1) {
        await expect.poll(async () => ((await mine.count()) > 0 && (await endTurn(board).isVisible()))
            || stopped.isVisible(), { timeout: 120_000 }).toBe(true);
        if (!(await stopped.isVisible())) {
            return answered;
        }
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
        const action = DECLINES.map((kind) => projection.legalActions.find((one) => one.kind === kind))
            .find(Boolean) ?? projection.legalActions[0];
        answered.push(`${projection.awaiting.kind}→${action.kind}`);
        await api(page, 'post', `/api/sessions/${id}/action`, { seq: projection.sequence, actionId: action.id });
        await page.reload();
    }
    throw new Error(`no main request on turn ${turn}`);
}

test('deux DON!! sélectionnées, données au Leader d’un clic ; au tour suivant elles reviennent', async ({ page }) => {
    const errors = [];
    const id = await create(page, 7, 'two');
    const board = await open(page, id, errors);
    await keep(page);
    await untilMain(board, 2);
    await expect(activeDons(board)).toHaveCount(2);
    const ace = await leader(board).getAttribute('data-id');
    const shown = Number(await leader(board).locator('.op-card__pow').textContent());

    // Un clic, puis Ctrl + clic : les deux sélectionnées, les destinations que le serveur offre pour 2 allumées.
    await activeDons(board).nth(0).click(TOP);
    await expect(board.locator('.op-don__card.is-chosen')).toHaveCount(1);
    await activeDons(board).nth(1).click({ ...TOP, modifiers: ['Control'] });
    await expect(board.locator('.op-don__card.is-chosen')).toHaveCount(2);
    const destinations = await lit(board).evaluateAll((nodes) => nodes.map((node) => node.dataset.id).sort());
    expect(destinations).toEqual(await offered(page, id, 2));
    expect(destinations).toContain(ace);
    // La Demande ne change pas (écart 3), « End turn » reste offert.
    await expect(board.locator('[data-ask] .op-side__q')).toHaveText('Your turn');
    await expect(endTurn(board)).toBeVisible();
    await leader(board).hover();
    await expect(leader(board)).toHaveClass(/is-over/);
    await expect(leader(board)).toHaveAttribute('data-drop-label', 'DON!! ×2 · +2000');
    await shot(page, 'op-give-selected');

    const before = await rank(board);
    const start = (await played(page)).length;
    await leader(board).click();
    await settled(page, board, id, before);
    expect((await logTexts(board)).filter((line) => line.startsWith(`${HUMAN} give `)))
        .toEqual([expect.stringMatching(new RegExp(`^${HUMAN} give 2 DON!! to `))]);

    const served = await servedOf(page, id, ace);
    expect(served.don).toBe(2);
    expect(served.power).toBeGreaterThan(shown);
    const seen = (await played(page)).slice(start);
    expect(seen.filter((entry) => entry[0] === 'don_out')).toEqual([['don_out', 'bottom', 'chosen'],
        ['don_out', 'bottom', 'chosen']], 'les deux DON!! sélectionnées partent');
    const badge = seen.findIndex((entry) => entry[0] === 'badge');
    expect(seen[badge]).toEqual(['badge', 'bottom', 'DON!! ×2']);
    expect(seen.findIndex((entry) => entry[0] === 'don_out')).toBeLessThan(badge);
    const rise = seen.findIndex((entry) => entry[0] === 'power' && entry[2] === String(served.power));
    expect(rise).toBeGreaterThan(badge);
    expect(seen).toContainEqual(['delta', 'bottom', `+${served.power - shown}`]);

    // Posé : la languette « ×2 » (bonus actif), la puissance servie, la zone de Coût vide, le bilan.
    await expect(leader(board).locator('.op-card__don')).toHaveText('DON!! ×2');
    await expect(leader(board).locator('.op-card__don')).toHaveClass(/is-live/);
    await expect(leader(board).locator('.op-card__pow')).toHaveText(String(served.power));
    await expect(board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card')).toHaveCount(0);
    await expect(board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__more b').first()).toHaveText('2');
    await expect(lit(board)).toHaveCount(0);
    await shot(page, 'op-give-leader');
    await expectPosedLikeDirect(page, board);

    // Le tour fini, le CPU joue ; au tour 4 du joueur, les deux DON!! reviennent épuisées (4.4).
    await endTurn(board).click();
    await expect(board.locator('[data-ask] .op-side__ask.is-theirs')).toBeVisible({ timeout: 60_000 });
    const answered = await untilOwnTurn(page, board, id, 4);
    console.log(`partie #${id} : réponses par les routes au tour 3 : ${answered.join(', ') || 'aucune'}`);
    const back = only(await played(page), ['unbadge', 'don_in']).filter((entry) => entry[1] === 'bottom');
    const unbadge = back.findIndex((entry) => entry[0] === 'unbadge');
    expect(back[unbadge]).toEqual(['unbadge', 'bottom', ace]);
    expect(back.slice(unbadge + 1, unbadge + 3)).toEqual([['don_in', 'bottom', 'rested'],
        ['don_in', 'bottom', 'rested']]);
    await expect(leader(board).locator('.op-card__don')).toHaveCount(0);
    expect(errors).toEqual([]);
});

function only(entries, kinds) {
    return entries.filter((entry) => kinds.includes(entry[0]));
}

test('une DON!! puis une autre, en deux gestes : la languette dit « ×2 », le journal deux lignes', async ({ page }) => {
    const errors = [];
    const id = await create(page, 7, 'twice');
    const board = await open(page, id, errors);
    await keep(page);
    await untilMain(board, 2);
    const ace = await leader(board).getAttribute('data-id');

    // Échap vide la sélection et éteint les destinations.
    await activeDons(board).nth(0).click(TOP);
    await expect(lit(board)).toHaveCount((await offered(page, id, 1)).length);
    await page.keyboard.press('Escape');
    await expect(board.locator('.op-don__card.is-chosen')).toHaveCount(0);
    await expect(lit(board)).toHaveCount(0);
    // Une DON!! épuisée ne se sélectionne pas (posée épuisée ici : aucune ne l'est à ce rang).
    await board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card').nth(1)
        .evaluate((node) => node.classList.add('is-rested'));
    await board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card').nth(1).click({ ...TOP, force: true });
    await expect(board.locator('.op-don__card.is-chosen')).toHaveCount(0);
    await expect(lit(board)).toHaveCount(0);
    await board.locator('[data-half="bottom"] [data-zone="cost"] .op-don__card').nth(1)
        .evaluate((node) => node.classList.remove('is-rested'));

    for (const n of [1, 2]) {
        await activeDons(board).first().click(TOP);
        await expect(leader(board)).toHaveAttribute('data-drop-label', 'DON!! ×1 · +1000');
        const before = await rank(board);
        await leader(board).click();
        await settled(page, board, id, before);
        await expect(leader(board).locator('.op-card__don')).toHaveText(`DON!! ×${n}`);
    }
    const lines = (await logTexts(board)).filter((line) => line.startsWith(`${HUMAN} give `));
    expect(lines).toHaveLength(2);
    expect(lines.every((line) => line.startsWith(`${HUMAN} give 1 DON!! to `))).toBe(true);
    expect((await servedOf(page, id, ace)).don).toBe(2);
    const badges = only(await played(page), ['badge']).filter((entry) => entry[1] === 'bottom')
        .map((entry) => entry[2]);
    expect(badges).toEqual(['DON!! ×1', 'DON!! ×2'], 'la languette se pose, puis son compte monte');
    await expect(activeDons(board)).toHaveCount(0);
    expect(errors).toEqual([]);
});

test('mains masquées (Espace) : la DON!! se prend par son centre, la pastille dit la main', async ({ page }) => {
    const errors = [];
    const id = await create(page, 7, 'hidden');
    const board = await open(page, id, errors);
    await keep(page);
    await untilMain(board, 2);
    const ace = await leader(board).getAttribute('data-id');

    await page.keyboard.press('Space');
    await expect(board).toHaveAttribute('data-hands', 'hidden');
    await expect(board.locator('[data-hand="bottom"]')).toBeHidden();
    await expect(board.locator('[data-hand="top"]')).toBeHidden();
    const bar = board.locator('[data-handbar="bottom"]');
    await expect(bar).toBeVisible();
    await expect(bar).toHaveText(/^Your hand · \d+ cards Space$/);
    await expect(board.locator('[data-tool="hands"]')).toHaveAttribute('aria-pressed', 'true');
    await shot(page, 'op-hands-hidden');

    // Par son centre, au clic : ce que la main couvrait est libre.
    await activeDons(board).first().click();
    await expect(board.locator('.op-don__card.is-chosen')).toHaveCount(1);
    const before = await rank(board);
    await leader(board).click();
    await settled(page, board, id, before);
    await expect(leader(board).locator('.op-card__don')).toHaveText('DON!! ×1');
    expect((await servedOf(page, id, ace)).don).toBe(1);
    await expect(board, 'gardé à la pose du rang suivant').toHaveAttribute('data-hands', 'hidden');
    await expect(bar).toBeVisible();

    // Le bouton de la barre d'outils fait le même geste.
    await board.locator('[data-tool="hands"]').click();
    await expect(board).toHaveAttribute('data-hands', 'shown');
    await expect(bar).toBeHidden();
    await expect(board.locator('[data-hand="bottom"]')).toBeVisible();
    expect(errors).toEqual([]);
});
