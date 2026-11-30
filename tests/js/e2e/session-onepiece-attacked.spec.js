/*
 * ÊTRE ATTAQUÉ À L'ÉCRAN : L'ATTAQUE ADVERSE, BLOQUER, CONTRER (one-piece E6/4.8) — humain (siège 0, liste Ace) contre
 * CPU (liste Luffy), graines fixées :
 *
 *   - graine 5 : le CPU commence ; à son tour 3, il attaque le Leader du joueur, qui n'a aucun Personnage — l'étape de
 *     Blocage est sautée, la demande `counter` posée, chaque Contre offert n'a qu'un receveur, le Leader ;
 *   - graine 3 : le joueur commence ; à son tour 3, il joue Blenheim (`[Bloqueur]`, coût 2) ; au tour 4, le CPU attaque
 *     son Leader : la demande `block` est posée, puis `counter`, dont chaque Contre a deux receveurs offerts (le Leader
 *     et Blenheim) — le double clic l'envoie à la carte attaquée (E6/4.30, ADR 0428).
 *
 * Aucune ligne de journal n'est tenue mot pour mot (E6/4.30) : leur libellé appartient au moteur, qui le reprend.
 *
 * Ce que l'écran joue se LIT pendant qu'il le joue (la méthode des 4.4 à 4.7) : un observateur posé avant le chargement
 * note chaque tracé de la flèche et chaque rétractation, chaque carte posée dans le panneau « En jeu », chaque écart de
 * puissance affiché.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.8-captures';
const HUMAN = `${TAG}op-attacked human`;
const CPU = `${TAG}op-attacked cpu`;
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
                if (target.matches?.('.op-strike')) {
                    for (const cls of ['op-anim-draw', 'op-anim-retract']) {
                        if (target.classList.contains(cls) && !was.includes(cls)) {
                            note(cls === 'op-anim-draw' ? 'strike' : 'retract');
                        }
                    }
                }
                continue;
            }
            m.addedNodes.forEach((node) => {
                if (node.nodeType !== 1) {
                    return;
                }
                if (node.classList.contains('op-delta')) {
                    note('delta', node.textContent);
                } else if (node.classList.contains('op-card') && target.classList?.contains('op-side__stack')) {
                    note('in_play', node.dataset.id ?? null);
                } else if (node.classList.contains('op-clash')) {
                    note('clash');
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
            matchId: `${TAG}op-attacked ${label}`,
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

/**
 * La demande `main` du joueur au tour dit, POSÉE : le rang que l'écran montre est celui que le serveur sert — le bouton
 * « End turn » d'un rang d'avant reste affiché pendant que le pas suivant se joue, et la gouttière dit déjà le tour
 * neuf (sa bannière) avant la pose.
 */
async function untilMain(page, board, id, turn) {
    await expect.poll(async () => (await endTurn(board).isVisible())
        && (await board.locator('[data-mid] .op-turn').textContent()).includes(`Turn ${turn}`)
        && Number(await board.getAttribute('data-sequence')) === (await state(page, id)).sequence,
    { timeout: 120_000 }).toBe(true);
}

/**
 * La demande dite posée par l'écran au rang que le serveur sert : la Demande d'avant reste affichée pendant le pas.
 * `after` : le rang que l'écran montrait au geste. Tant que la réponse n'est pas revenue, le serveur sert encore ce
 * rang et l'écran le montre — la même demande, déjà répondue : la condition est vraie AVANT le geste. Le rang posé
 * doit donc être plus récent que lui (mesuré sous charge : posée lue au rang 20, servi 21 l'instant d'après).
 */
async function posed(page, board, id, kind, after = -1) {
    await expect.poll(async () => {
        const served = await state(page, id);
        const shown = Number(await board.getAttribute('data-sequence'));

        return served.awaiting?.kind === kind && await ask(board, kind).isVisible()
            && shown === served.sequence && shown > after;
    }, { timeout: 60_000 }).toBe(true);
}

const rank = async (board) => Number(await board.getAttribute('data-sequence'));

/** La flèche telle que l'écran la montre : affichée, et les deux cartes qu'elle relie. */
const drawn = (board) => arrow(board).evaluate((svg) => ({
    shown: svg.style.display !== 'none' && (svg.querySelector('path')?.getAttribute('d') ?? '') !== '',
    attacker: svg.dataset.attacker ?? null,
    target: svg.dataset.target ?? null,
}));

test('le CPU attaque le Leader : « Counter? », un Contre d’un double clic, puis « Don’t counter » ; la carte au Trash', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 5, 'counter');
    const board = await open(page, id, errors, sent);
    await setUp(page, board);
    await untilMain(page, board, id, 2);
    await endTurn(board).click();

    // Le tour 3 du CPU : l'attaquant s'épuise, la flèche part vers le Leader, la bande dit l'étape.
    const counter = ask(board, 'counter');
    await posed(page, board, id, 'counter');
    const served = await state(page, id);
    const { battle } = served.state;
    expect(battle).toMatchObject({ step: 'counter', target: 's0-c00' });
    expect(await drawn(board)).toEqual({ shown: true, attacker: battle.attacker, target: 's0-c00' });
    await expect(board.locator('[data-mid] .op-phase .is-current .op-phase__step')).toHaveText('› Battle › Counter');
    await expect(board.locator('[data-mid] .op-clash')).toBeVisible();
    await expect(counter.locator('.op-side__q')).toHaveText('Counter?');
    const attack = served.derived[battle.attacker].power;
    const defense = served.derived['s0-c00'].power;
    await expect(counter.locator('[data-counter-why]')).toContainText(`${attack} against `);
    await expect(counter.locator('[data-counter-why] b').nth(1)).toHaveText(String(defense));
    await expect(counter.locator('[data-answer="no_counter"]')).toHaveText("Don't counter Esc");
    const seen = await played(page);
    expect(seen).toEqual(expect.arrayContaining([['strike'], ['clash']]));

    // Les cartes marquées : exactement les Personnages offerts en Contre.
    const offers = served.legalActions.filter((one) => one.kind === 'counter_character');
    const cards = [...new Set(offers.map((one) => one.designates[0]))];
    expect(offers.every((one) => one.designates[1] === 's0-c00')).toBe(true);
    const marked = await board.locator('[data-hand="bottom"] > .op-card.fx-select').evaluateAll(
        (nodes) => nodes.map((node) => node.dataset.id));
    expect(marked.sort()).toEqual([...cards].sort());
    await shot(page, 'op-attacked-counter');

    // Un clic simple n'envoie rien ; le double clic, l'identifiant servi vers la carte attaquée ; la carte passe par
    // « En jeu », puis au Trash (E6/4.30, ADR 0428).
    const chosen = cards[0];
    const trash = served.state.seats[0].zones.trash.length;
    const start = (await played(page)).length;
    const quiet = sent.length;
    await handCard(board, chosen).click();
    await page.waitForTimeout(600);
    expect(sent).toHaveLength(quiet);
    const countered = await rank(board);
    await handCard(board, chosen).dblclick();
    await expect.poll(() => sent.at(-1)).toBe(`counter_character:${chosen},s0-c00`);
    await posed(page, board, id, 'counter', countered);
    await expect.poll(async () => (await played(page)).slice(start), { timeout: 30_000 })
        .toEqual(expect.arrayContaining([['in_play', chosen], ['delta', expect.stringMatching(/^\+\d+$/)]]));
    const after = await state(page, id);
    expect(after.state.seats[0].zones.trash.map((one) => one.id)).toContain(chosen);
    expect(after.state.seats[0].zones.trash).toHaveLength(trash + 1);
    await expect(boardCard(board, 's0-c00').locator('.op-card__pow')).toHaveText(String(after.derived['s0-c00'].power));
    await expect(counter.locator('[data-counter-why] b').nth(1)).toHaveText(String(after.derived['s0-c00'].power));

    // `C` prend la première carte offerte, `Entrée` l'envoie vers la carte attaquée — comme son double clic.
    await page.keyboard.press('c');
    const picked = board.locator('[data-hand="bottom"] > .op-card.fx-answer');
    await expect(picked).toHaveCount(1);
    const second = await picked.getAttribute('data-id');
    await expect(counter.locator('[data-counter-why]')).toContainText('Enter confirms');
    const keyed = await rank(board);
    await page.keyboard.press('Enter');
    await expect.poll(() => sent.at(-1)).toBe(`counter_character:${second},s0-c00`);
    await posed(page, board, id, 'counter', keyed);

    // `Échap` : « Don't counter » ; la bande se referme quand le combat n'est plus servi.
    await page.keyboard.press('Escape');
    await expect.poll(() => sent.at(-1)).toBe('no_counter');
    await expect.poll(async () => (await state(page, id)).state.battle, { timeout: 60_000 }).toBeNull();
    await expect.poll(async () => (await drawn(board)).shown, { timeout: 30_000 }).toBe(false);
    await expect(board.locator('[data-mid] .op-clash')).toHaveCount(0);
    expect(errors).toEqual([]);
});

test('le CPU attaque, le joueur bloque avec son `[Bloqueur]` : la flèche vise le bloqueur ; le Contre va au bloqueur', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const id = await create(page, 3, 'block');
    const board = await open(page, id, errors, sent);
    await setUp(page, board);
    await untilMain(page, board, id, 1);
    await endTurn(board).click();
    await untilMain(page, board, id, 3);

    // Le tour 3 : Blenheim joué au clic, le tampon confirmé.
    const hand = (await state(page, id)).state.seats[0].zones.hand;
    const blenheim = hand.find((one) => one.card === BLENHEIM).id;
    await handCard(board, blenheim).click();
    await expect(ask(board, 'pay')).toBeVisible({ timeout: 30_000 });
    await page.keyboard.press('Enter');
    await expect(boardCard(board, blenheim)).toBeVisible({ timeout: 30_000 });
    await expect(endTurn(board)).toBeVisible({ timeout: 30_000 });
    await endTurn(board).click();

    // Le tour 4 du CPU : la demande `block`.
    const block = ask(board, 'block');
    await posed(page, board, id, 'block');
    await expect(block.locator('.op-side__q')).toHaveText('Block?');
    await expect(block.locator('.op-side__why')).toContainText(' attacks ');
    await expect(block.locator('[data-answer="no_block"]')).toHaveText("Don't block Esc");
    const served = await state(page, id);
    const attacker = served.state.battle.attacker;
    expect(await drawn(board)).toEqual({ shown: true, attacker, target: 's0-c00' });
    const offered = served.legalActions.filter((one) => one.kind === 'block').map((one) => one.designates[0]);
    const marked = await board.locator('[data-half="bottom"] .op-card.fx-select').evaluateAll(
        (nodes) => nodes.map((node) => node.dataset.id));
    expect(marked).toEqual(offered);
    expect(offered).toEqual([blenheim]);
    await shot(page, 'op-attacked-block');

    // Le blocage : le bloqueur s'épuise, la flèche se rétracte et se retrace vers lui.
    const start = (await played(page)).length;
    await boardCard(board, blenheim).click();
    await expect.poll(() => sent.at(-1)).toBe(`block:${blenheim}`);
    const counter = ask(board, 'counter');
    await posed(page, board, id, 'counter');
    expect((await played(page)).slice(start)).toEqual(expect.arrayContaining([['retract'], ['strike']]));
    expect(await drawn(board)).toEqual({ shown: true, attacker, target: blenheim });
    await expect(boardCard(board, blenheim)).toHaveClass(/is-rested/);
    expect((await state(page, id)).state.battle.target).toBe(blenheim);
    await expect(board.locator('[data-mid] .op-phase .is-current .op-phase__step')).toHaveText('› Battle › Counter');
    await expect(board.locator('[data-mid] .op-clash__side--def .op-clash__name')).toHaveText('Blenheim');
    await expect.poll(async () => (await logTexts(board)).length, { timeout: 30_000 }).toBeGreaterThan(0);

    // Deux receveurs offerts (le Leader et Blenheim) : aucun choix à l'écran, le bonus va à la carte attaquée,
    // Blenheim (ADR 0428). `C` prend la première carte offerte, `Échap` défait le choix, rien n'est envoyé.
    const offers = (await state(page, id)).legalActions.filter((one) => one.kind === 'counter_character');
    const card = offers[0].designates[0];
    const receivers = offers.filter((one) => one.designates[0] === card).map((one) => one.designates[1]);
    expect(receivers.sort()).toEqual(['s0-c00', blenheim].sort());
    const before = sent.length;
    await page.keyboard.press('c');
    await expect(board.locator('[data-hand="bottom"] > .op-card.fx-answer')).toHaveCount(1);
    const first = await board.locator('[data-hand="bottom"] > .op-card.fx-answer').getAttribute('data-id');
    await expect(counter.locator('[data-counter-why]')).toContainText('Enter confirms');
    await page.keyboard.press('Escape');
    await expect(board.locator('[data-hand="bottom"] > .op-card.fx-answer')).toHaveCount(0);
    expect(sent.length).toBe(before);
    await expect(counter).toBeVisible();

    // Le double clic sur un Personnage offert : vers Blenheim, la carte attaquée. (`C` prend la première carte offerte
    // dans l'ordre de la main, ici l'Événement `[Contre]` : `first` n'est pas relu comme un Personnage.)
    expect(first).toBeTruthy();
    const countered = await rank(board);
    await handCard(board, card).dblclick();
    await expect.poll(() => sent.at(-1)).toBe(`counter_character:${card},${blenheim}`);
    await posed(page, board, id, 'counter', countered);
    await counter.locator('[data-answer="no_counter"]').click();
    await expect.poll(() => sent.at(-1)).toBe('no_counter');
    await expect.poll(async () => (await state(page, id)).state.battle?.step ?? null, { timeout: 60_000 })
        .not.toBe('counter');
    expect(errors).toEqual([]);
});

test('rechargée pendant la demande `counter`, la page repose la flèche, la bande et la Demande', async ({ page }) => {
    const errors = [];
    const id = await create(page, 5, 'reload');
    const board = await open(page, id, errors);
    await setUp(page, board);
    await untilMain(page, board, id, 2);
    await endTurn(board).click();
    const counter = ask(board, 'counter');
    await posed(page, board, id, 'counter');
    const live = await drawn(board);
    const why = await counter.locator('[data-counter-why]').innerHTML();

    await page.reload();
    await expect(counter).toBeVisible({ timeout: 30_000 });
    expect(await drawn(board)).toEqual(live);
    await expect(counter.locator('[data-counter-why]')).toHaveJSProperty('innerHTML', why);
    await expect(board.locator('[data-mid] .op-phase .is-current .op-phase__step')).toHaveText('› Battle › Counter');
    await expect(board.locator('[data-mid] .op-clash')).toBeVisible();
    await shot(page, 'op-attacked-reloaded');
    await counter.locator('[data-answer="no_counter"]').click();
    await expect.poll(async () => (await state(page, id)).state.battle, { timeout: 60_000 }).toBeNull();
    expect(errors).toEqual([]);
});
