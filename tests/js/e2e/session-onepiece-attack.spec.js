/*
 * ATTAQUER À L'ÉCRAN : L'ATTAQUANT, LA CIBLE, LA VALIDATION (one-piece E6/4.10) — humain (siège 0, liste Ace) contre
 * CPU (liste Luffy), graines fixées :
 *
 *   - graine 3 : le joueur commence ; à son tour 3, son Leader peut attaquer le Leader adverse (seule cible servie).
 *     La même attaque y est jouée par les trois chemins — au clic, au glisser, au clavier — et ANNULÉE ;
 *   - graine 7 : le CPU commence ; le joueur joue un Personnage à son tour 2 (le premier `play_card` offert), puis passe
 *     ses tours (par les routes) ; à son tour 8, le Personnage adverse qui a attaqué est épuisé : le Personnage du joueur
 *     l'attaque, au clic.
 *
 * Ce que l'écran joue se LIT pendant qu'il le joue (la méthode des 4.4 à 4.9) : un observateur posé avant le chargement
 * note chaque tracé de la flèche, chaque rétractation, la comparaison et le rebond d'une attaque ratée ; un relevé des
 * envois `/action` dit ce qui est parti, et quand.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.10-captures';
const HUMAN = `${TAG}op-attack human`;
const CPU = `${TAG}op-attack cpu`;
const BLENHEIM = 'OP17-012';

/** L'observateur : ce que l'écran a joué, dans l'ordre (`window.__played`). */
function observe() {
    window.__played = [];
    const note = (...entry) => window.__played.push(entry);
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            const target = m.target;
            if (m.type === 'attributes') {
                const was = (m.oldValue ?? '').split(' ');
                const added = (cls) => target.classList.contains(cls) && !was.includes(cls);
                if (target.matches?.('.op-strike')) {
                    if (added('op-anim-draw')) {
                        note('strike');
                    }
                    if (added('op-anim-retract')) {
                        note('retract');
                    }
                } else if (target.matches?.('.op-clash__total') && added('op-anim-rebound')) {
                    note('rebound', target.textContent);
                } else if (target.matches?.('.op-card') && added('op-anim-ko')) {
                    note('ko', target.dataset.id ?? null);
                } else if (target.matches?.('.op-card') && added('is-rested')) {
                    note('rested', target.dataset.id ?? null);
                }
                continue;
            }
            m.addedNodes.forEach((node) => {
                if (node.nodeType === 1 && node.matches('.op-clash[data-clash-result]:not([data-held])')) {
                    note('clash', node.classList.contains('is-losing'));
                }
            });
        }
    }).observe(document, { subtree: true, childList: true, attributes: true, attributeFilter: ['class'],
        attributeOldValue: true });
}

async function create(page, seed, label) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await page.request.post('/api/sessions', {
        data: {
            seats: [{ deck: decks[0], controller: 'human', name: HUMAN },
                { deck: decks[1], controller: 'cpu', name: CPU }],
            seed,
            matchId: `${TAG}op-attack ${label}`,
        },
    });
    expect(created.status(), await created.text()).toBe(201);

    return (await created.json()).data.sessionId;
}

/** La page ouverte, ses erreurs de console et ses envois `/action` relevés — les images refusées exceptées (4.5). */
async function open(page, id, errors, sent = []) {
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    page.on('request', (request) => {
        if (request.method() === 'POST' && /\/action$/.test(request.url())) {
            sent.push(request.postDataJSON().actionId);
        }
    });
    await page.addInitScript(observe);
    await page.goto(`/sessions/${id}`);

    return page.locator('[data-op-board]');
}

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
}

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

const played = (page) => page.evaluate(() => window.__played);
const logTexts = (board) => board.locator('[data-log] .op-log__what').allTextContents();
const ask = (board, kind) => board.locator(`[data-ask] [data-ask-kind="${kind}"]`);
const endTurn = (board) => ask(board, 'main').locator('[data-answer="end_main_phase"]');
const handCard = (board, id) => board.locator(`[data-hand="bottom"] > .op-card[data-id="${id}"]`);
const boardCard = (board, id) => board.locator(`[data-half] .op-card[data-id="${id}"]`);
const arrow = (board) => board.locator('.op-bd > .op-strike');
const state = async (page, id) => (await api(page, 'get', `/api/sessions/${id}/state`)).projection;
const shown = (board) => arrow(board).evaluate((svg) => svg.style.display !== 'none'
    && (svg.querySelector('path')?.getAttribute('d') ?? '') !== '');

/** La mise en place : « premier » si l'écran le demande, puis garder la main. */
async function setUp(page, board) {
    const first = board.locator('[data-answer="play_first"]');
    const look = page.locator('.op-look-veil [data-act="keep"]');
    await expect(first.or(look).first()).toBeVisible({ timeout: 30_000 });
    if (await first.isVisible()) {
        await first.click();
    }
    await expect(look).toBeFocused({ timeout: 30_000 });
    await page.keyboard.press('Enter');
    await expect(page.locator('.op-look-veil')).toHaveCount(0);
}

/** La demande `main` du joueur au tour dit, POSÉE au rang que le serveur sert. */
async function untilMain(page, board, id, turn) {
    await expect.poll(async () => (await endTurn(board).isVisible())
        && (await board.locator('[data-mid] .op-turn').textContent()).includes(`Turn ${turn}`)
        && Number(await board.getAttribute('data-sequence')) === (await state(page, id)).sequence,
    { timeout: 120_000 }).toBe(true);
}

/** Graine 3, jusqu'à la demande `main` du tour 3 du joueur, à l'écran. */
async function turnThree(page, label, errors, sent) {
    const id = await create(page, 3, label);
    const board = await open(page, id, errors, sent);
    await setUp(page, board);
    await untilMain(page, board, id, 1);
    await endTurn(board).click();
    await untilMain(page, board, id, 3);

    return { id, board };
}

/** Le centre d'une carte à l'écran. */
async function centre(locator) {
    const box = await locator.boundingBox();

    return { x: box.x + box.width / 2, y: box.y + box.height / 2 };
}

/**
 * La validation posée : « Attack X with Y? », la flèche fixe, RIEN d'envoyé depuis `start` ; l'attaquant toujours
 * redressé (ADR 0423 : rien ne se joue avant la réponse du serveur).
 */
async function validating(board, sent, start, attacker) {
    const question = ask(board, 'attack');
    await expect(question).toBeVisible({ timeout: 10_000 });
    await expect(question.locator('.op-side__q')).toHaveText(/^Attack .+ with .+\?$/);
    await expect(question.locator('[data-attack="go"]')).toHaveText('Attack Enter');
    await expect(question.locator('[data-attack="cancel"]')).toHaveText('Cancel Esc');
    expect(await shown(board)).toBe(true);
    expect(sent.slice(start)).toEqual([]);
    await expect(boardCard(board, attacker)).not.toHaveClass(/is-rested/);

    return question;
}

/** L'attaque jouée après les deux réponses : l'attaquant épuisé, la flèche tracée, le combat comparé, le journal. */
async function attacked(page, board, id, attacker, target, sent, start) {
    await expect.poll(() => sent.slice(start)).toEqual([`declare_attack:${attacker}`, `attack_target:${target}`]);
    await expect(boardCard(board, attacker)).toHaveClass(/is-rested/, { timeout: 30_000 });
    await expect.poll(async () => (await logTexts(board)).some((line) => line.startsWith(`${HUMAN} target `)),
        { timeout: 60_000 }).toBe(true);
    const lines = await logTexts(board);
    expect(lines.some((line) => line.startsWith(`${HUMAN} attack with `))).toBe(true);
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'clash'), { timeout: 90_000 })
        .toBe(true);
    const seen = await played(page);
    expect(seen.findIndex((entry) => entry[0] === 'rested' && entry[1] === attacker))
        .toBeLessThan(seen.findIndex((entry) => entry[0] === 'strike'));
    await expect.poll(async () => (await state(page, id)).state.battle, { timeout: 90_000 }).toBeNull();
}

test('au clic : l’attaquant marqué, ses cibles allumées, le survol nomme le combat ; « Attack » envoie les deux réponses',
    async ({ page }) => {
        const errors = [];
        const sent = [];
        const { id, board } = await turnThree(page, 'click', errors, sent);
        const served = await state(page, id);
        const offers = served.legalActions.filter((one) => one.kind === 'declare_attack');
        expect(offers.map((one) => [one.designates[0], one.targets])).toEqual([['s0-c00', ['s1-c00']]]);
        const marked = await board.locator('[data-half="bottom"] .op-card.fx-select').evaluateAll(
            (nodes) => nodes.map((node) => node.dataset.id));
        expect(marked).toEqual(['s0-c00']);
        const start = sent.length;

        // Le clic sur l'attaquant : ses cibles s'allument, aucune flèche, les mains s'abaissent.
        await boardCard(board, 's0-c00').click();
        await expect(board).toHaveClass(/is-aiming/);
        await expect(board).toHaveAttribute('data-hands', 'lowered');
        await expect(board.locator('[data-handbar="lowered"]')).toBeVisible();
        const lit = await board.locator('.op-card.fx-drop').evaluateAll((nodes) => nodes.map((node) => node.dataset.id));
        expect(lit).toEqual(['s1-c00']);
        expect(await shown(board)).toBe(false);
        await boardCard(board, 's1-c00').hover();
        const label = `Attack · ${served.derived['s0-c00'].power} vs ${served.derived['s1-c00'].power}`;
        await expect(boardCard(board, 's1-c00')).toHaveAttribute('data-drop-label', label);
        await expect(boardCard(board, 's1-c00')).toHaveClass(/is-over/);
        await shot(page, 'op-attack-targets-lit');

        // Le clic sur la cible : la flèche se fixe, la Demande demande validation ; rien n'est parti.
        await boardCard(board, 's1-c00').click();
        const question = await validating(board, sent, start, 's0-c00');
        await expect(question.locator('.op-side__why')).toContainText(
            `${served.derived['s0-c00'].power} against ${served.derived['s1-c00'].power}.`);
        await expect(boardCard(board, 's1-c00')).toHaveClass(/fx-target/);
        await shot(page, 'op-attack-validate');

        await question.locator('[data-attack="go"]').click();
        await expect(board).toHaveAttribute('data-hands', 'shown');
        await expect.poll(async () => board.locator('[data-mid] .op-clash').count(), { timeout: 60_000 })
            .toBeGreaterThan(0);
        await shot(page, 'op-attack-played');
        await attacked(page, board, id, 's0-c00', 's1-c00', sent, start);
        await expect(endTurn(board)).toBeVisible({ timeout: 60_000 });
        expect(errors).toEqual([]);
    });

test('au glisser : la flèche suit le pointeur, s’accroche à la cible ; Entrée valide', async ({ page }) => {
    const errors = [];
    const sent = [];
    const { id, board } = await turnThree(page, 'drag', errors, sent);
    const start = sent.length;
    const from = await centre(boardCard(board, 's0-c00'));
    const to = await centre(boardCard(board, 's1-c00'));
    await page.mouse.move(from.x, from.y);
    await page.mouse.down();
    await page.mouse.move(from.x, from.y - 30, { steps: 4 });
    await expect(board).toHaveClass(/is-aiming/);
    expect(await shown(board)).toBe(true);
    await page.mouse.move(to.x, to.y, { steps: 12 });
    await expect(boardCard(board, 's1-c00')).toHaveClass(/is-over/);
    await page.mouse.up();
    await validating(board, sent, start, 's0-c00');
    await page.keyboard.press('Enter');
    await attacked(page, board, id, 's0-c00', 's1-c00', sent, start);
    expect(errors).toEqual([]);
});

test('au clavier : `A` sur l’attaquant montre la cible, Entrée vise, Entrée valide', async ({ page }) => {
    const errors = [];
    const sent = [];
    const { id, board } = await turnThree(page, 'keyboard', errors, sent);
    const start = sent.length;
    await boardCard(board, 's0-c00').focus();
    await page.keyboard.press('a');
    await expect(board).toHaveClass(/is-aiming/);
    await expect(board).toHaveAttribute('data-hands', 'lowered');
    expect(await shown(board)).toBe(true);
    await expect(boardCard(board, 's1-c00')).toHaveClass(/is-over/);
    await page.keyboard.press('ArrowRight');
    await expect(boardCard(board, 's1-c00')).toHaveClass(/is-over/);
    await page.keyboard.press('Enter');
    await validating(board, sent, start, 's0-c00');
    await page.keyboard.press('Enter');
    await attacked(page, board, id, 's0-c00', 's1-c00', sent, start);
    expect(errors).toEqual([]);
});

test('annuler : la flèche se rétracte, rien n’est parti ; une carte jouée ce tour n’est pas marquée et ne part pas',
    async ({ page }) => {
        const errors = [];
        const sent = [];
        const { id, board } = await turnThree(page, 'cancel', errors, sent);

        // Blenheim joué au clic, le tampon confirmé : sur le terrain, sans offre d'attaque.
        const hand = (await state(page, id)).state.seats[0].zones.hand;
        const blenheim = hand.find((one) => one.card === BLENHEIM).id;
        await handCard(board, blenheim).click();
        await expect(ask(board, 'pay')).toBeVisible({ timeout: 30_000 });
        await page.keyboard.press('Enter');
        await expect(boardCard(board, blenheim)).toBeVisible({ timeout: 30_000 });
        await untilMain(page, board, id, 3);
        const served = await state(page, id);
        expect(served.legalActions.filter((one) => one.kind === 'declare_attack').map((one) => one.designates[0]))
            .toEqual(['s0-c00']);
        await expect(boardCard(board, blenheim)).not.toHaveClass(/fx-select/);
        const start = sent.length;

        // Tirée vers le haut, elle ne part pas : aucune visée, aucune flèche.
        const from = await centre(boardCard(board, blenheim));
        await page.mouse.move(from.x, from.y);
        await page.mouse.down();
        await page.mouse.move(from.x, from.y - 120, { steps: 8 });
        await expect(board).not.toHaveClass(/is-aiming/);
        expect(await shown(board)).toBe(false);
        await page.mouse.up();

        // Viser, puis annuler (Échap) : la flèche se rétracte, la Demande revient, l'attaquant reste redressé.
        await boardCard(board, 's0-c00').click();
        await boardCard(board, 's1-c00').click();
        await validating(board, sent, start, 's0-c00');
        const before = (await played(page)).length;
        await page.keyboard.press('Escape');
        await expect(ask(board, 'main')).toBeVisible();
        await expect.poll(async () => shown(board)).toBe(false);
        expect((await played(page)).slice(before)).toContainEqual(['retract']);
        await expect(board).toHaveAttribute('data-hands', 'shown');
        await expect(boardCard(board, 's0-c00')).not.toHaveClass(/is-rested|fx-source/);
        await expect(boardCard(board, 's1-c00')).not.toHaveClass(/fx-target|fx-drop/);

        // Viser au clic, puis « Cancel » au clic : rien non plus.
        await boardCard(board, 's0-c00').click();
        await boardCard(board, 's1-c00').click();
        await ask(board, 'attack').locator('[data-attack="cancel"]').click();
        await expect(ask(board, 'main')).toBeVisible();
        await page.waitForTimeout(1_000);
        expect(sent.slice(start)).toEqual([]);
        expect((await state(page, id)).sequence).toBe(served.sequence);
        expect(errors).toEqual([]);
    });

/** Graine 7, par les routes : le premier Personnage offert joué au tour 2, puis chaque tour passé, jusqu'au tour dit. */
async function driveSeven(page, id, turn) {
    const declines = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
        'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first'];
    for (let guard = 0; guard < 400; guard += 1) {
        const projection = await state(page, id);
        if (projection.awaiting?.seat === 0 && projection.awaiting.kind === 'main' && projection.state.turn === turn) {
            return projection;
        }
        if (projection.awaiting?.seat !== 0) {
            expect(projection.advance).toBe(true);
            await api(page, 'post', `/api/sessions/${id}/advance`, { seq: projection.sequence });
            continue;
        }
        const { kind } = projection.awaiting;
        const find = (k) => projection.legalActions.find((one) => one.kind === k);
        const playing = projection.state.turn <= 2 && projection.state.seats[0].zones.character.length < 1;
        const action = (kind === 'main' ? (playing ? find('play_card') : null) ?? find('end_main_phase') : null)
            ?? (kind === 'pay' ? find('pay_cost') ?? find('engage_don') : null)
            ?? declines.map(find).find(Boolean) ?? projection.legalActions[0];
        await api(page, 'post', `/api/sessions/${id}/action`, { seq: projection.sequence, actionId: action.id });
    }
    throw new Error('turn not reached');
}

test('un Personnage attaque un Personnage adverse épuisé ; la comparaison jouée après les réponses du serveur',
    async ({ page }) => {
        test.setTimeout(300_000);
        const errors = [];
        const sent = [];
        const id = await create(page, 7, 'character');
        const served = await driveSeven(page, id, 8);
        const offers = served.legalActions.filter((one) => one.kind === 'declare_attack');
        const mine = served.state.seats[0].zones.character[0].id;
        const rested = served.state.seats[1].zones.character.find((one) => one.state === 'rested').id;
        expect(offers.find((one) => one.designates[0] === mine).targets).toContain(rested);
        const board = await open(page, id, errors, sent);
        await untilMain(page, board, id, 8);
        const marked = await board.locator('[data-half="bottom"] .op-card.fx-select').evaluateAll(
            (nodes) => nodes.map((node) => node.dataset.id));
        expect(marked.sort()).toEqual(offers.map((one) => one.designates[0]).sort());
        const start = sent.length;

        await boardCard(board, mine).click();
        const lit = await board.locator('.op-card.fx-drop').evaluateAll((nodes) => nodes.map((node) => node.dataset.id));
        expect(lit.sort()).toEqual([...offers.find((one) => one.designates[0] === mine).targets].sort());
        await boardCard(board, rested).click();
        await validating(board, sent, start, mine);
        await page.keyboard.press('Enter');
        await attacked(page, board, id, mine, rested, sent, start);

        // L'issue est celle que le combat a servie : ratée, le rebond (4.9) ; passée, le K.O.
        const attack = served.derived[mine].power;
        const defense = served.derived[rested].power;
        // L'issue se joue APRÈS la frappe du choc (`clash`, puis `rebound` ou `ko`, ~750 ms) : elle s'attend, elle ne se
        // lit pas au premier relevé — le rang servi peut être posé avant que l'écran ait fini de le jouer.
        await expect.poll(async () => (await played(page)).some((entry) => ['rebound', 'ko'].includes(entry[0])),
            { timeout: 30_000 }).toBe(true);
        const seen = await played(page);
        const clash = seen.find((entry) => entry[0] === 'clash');
        console.log(`graine 7, tour 8 : ${mine} (${attack}) attaque ${rested} (${defense}) : `
            + `${clash[1] ? 'ratée' : 'passée'} ; ${JSON.stringify(seen.filter((entry) => ['rebound', 'ko'].includes(entry[0])))}`);
        if (clash[1]) {
            expect(seen.some((entry) => entry[0] === 'rebound')).toBe(true);
            expect(seen.filter((entry) => entry[0] === 'ko')).toEqual([]);
            await expect.poll(async () => (await logTexts(board)).some((line) => line.startsWith('The attack fails')),
                { timeout: 30_000 }).toBe(true);
        } else {
            expect(seen).toContainEqual(['ko', rested]);
        }
        expect(errors).toEqual([]);
    });
