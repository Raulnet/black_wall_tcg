/*
 * LE TEXTE DE L'EFFET AU PANNEAU « EN JEU » (one-piece E6/4.12.1, ADR 0455 point 1) — humain (siège 0, liste Ace)
 * contre CPU (liste Luffy), la partie de la 4.12 : graine 4, le joueur paie Haruta (`OP17-009`), son `[Jouée]` est
 * exécuté au rang imposé suivant et demande sa cible (`target`).
 *
 * Ce qui précède le geste se joue PAR LES ROUTES, la politique fixe de `session-onepiece-effect.spec.js` (jouer la
 * première carte offerte, attaquer le Leader adverse une fois par attaquant et par tour, payer, refuser). Un observateur
 * posé avant le chargement note le texte que le panneau écrit sous la carte (`[data-card-text]`) pendant l'animation ;
 * la page rechargée sur la demande de l'effet écrit le même au rendu direct. Le texte attendu est celui du catalogue
 * servi (`data-cards`), en anglais dans les deux langues de la page (ADR 0206) : le texte ENTIER de Haruta, ses deux
 * effets, jamais le seul `[On Play]` qui joue.
 *
 * DEPUIS LA E6/4.12.2 (ADR 0458 point 2), le catalogue sert ce texte DÉJÀ BALISÉ — échappé, ses deux mots-clefs en
 * pastilles (`.op-kw`, les crochets dessinés par le thème) — et le panneau le pose tel quel : le texte LU à l'écran est
 * celui de la carte sans ses crochets, et les deux pastilles sont là, à l'animation comme au rendu direct. Les captures
 * de cette spec vont dans `4.12.2-captures/`.
 *
 * DEPUIS LA E6/4.12.3 (ADR 0489 point 2), la pastille d'un texte annulé est barrée du même trait que le texte : le
 * second scénario recharge la page sur la même demande `target`, la réponse de `/state` portant un effet `negate` sur
 * Haruta, et mesure le trait (`text-decoration-line`) sur chaque pastille. Aucune partie des deux listes de l'e2e
 * n'annule les effets de la carte qui agit : l'effet `negate` est AJOUTÉ à la réponse servie (`page.route`), le rendu,
 * la feuille et le thème étant ceux de la page réelle. Sa capture va dans `4.12.3-captures/`.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.12.2-captures';
const NEGATED_CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.12.3-captures';
const HUMAN = `${TAG}op-effect-text human`;
const CPU = `${TAG}op-effect-text cpu`;
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first'];
const ON_PLAY = { seed: 4, card: 'OP17-009' };
// Le texte servi (`data-cards`), balisé par le serveur ; et ce qu'en lit l'écran, les crochets étant dessinés.
const HARUTA = '<span class="op-kw">Opponent&apos;s Turn</span> This Character gains +3000 power.\n'
    + '<span class="op-kw">On Play</span> K.O. up to 1 of your opponent&apos;s Characters with 2000 base power or less.';
const HARUTA_READ = 'Opponent\'s Turn This Character gains +3000 power.\nOn Play K.O. up to 1 of your opponent\'s '
    + 'Characters with 2000 base power or less.';
const KEYWORDS = ['Opponent\'s Turn', 'On Play'];

test.setTimeout(600_000);

function observe() {
    window.__texts = [];
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            m.addedNodes.forEach((node) => {
                const text = node.nodeType === 1 ? node.querySelector?.('[data-card-text]') : null;
                if (text && node.closest('.op-side__sec')) {
                    const pastilles = [...text.querySelectorAll('.op-kw')].map((kw) => kw.textContent).join('|');
                    window.__texts.push([text.textContent, pastilles, node.closest('.op-side__sec')
                        .querySelector('.op-side__hint')?.textContent ?? null]);
                }
            });
        }
    }).observe(document, { subtree: true, childList: true });
}

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

async function create(page, seed, label) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await api(page, 'post', '/api/sessions', {
        seats: [{ deck: decks[0], controller: 'human', name: HUMAN }, { deck: decks[1], controller: 'cpu', name: CPU }],
        seed,
        matchId: `${TAG}op-effect-text ${label}`,
    });

    return created.sessionId;
}

function inOrder(projection) {
    const lists = Object.values(projection.state.resolution?.current?.designated ?? {});
    const rest = lists.find((list) => list.length === projection.awaiting.amount);

    return rest ? `place_in_order:${rest.join(',')}` : null;
}

/** La politique de la sonde de la 4.12, recopiée : mêmes gestes, même partie à graine égale. */
function answerOf(projection, attacked) {
    const { awaiting: asked, legalActions: acts } = projection;
    if (asked.kind === 'main') {
        const play = acts.find((one) => one.kind === 'play_card');
        const attack = acts.find((one) => one.kind === 'declare_attack' && !attacked.has(one.designates[0]));
        if (play) {
            return play.id;
        }
        if (attack) {
            attacked.add(attack.designates[0]);

            return attack.id;
        }

        return acts.find((one) => one.kind === 'end_main_phase').id;
    }
    if (asked.kind === 'attack_target') {
        const leader = projection.state.seats[1].zones.leader[0].id;

        return (acts.find((one) => one.designates?.[0] === leader) ?? acts[0]).id;
    }
    if (asked.kind === 'pay') {
        return 'pay_cost';
    }
    if (asked.kind === 'discard_character') {
        return acts.find((one) => one.kind === 'discard_character').id;
    }

    return DECLINES.map((kind) => acts.find((one) => one.kind === kind)).find(Boolean)?.id
        ?? acts[0]?.id ?? inOrder(projection);
}

async function drive(page, id, until) {
    let attacked = new Set();
    let turn = null;
    for (let guard = 0; guard < 3000; guard += 1) {
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
        expect(projection.outcome).toBeNull();
        if (until(projection)) {
            return projection;
        }
        if (projection.state.turn !== turn) {
            attacked = new Set();
            turn = projection.state.turn;
        }
        if (projection.awaiting?.seat !== 0) {
            expect(projection.advance).toBe(true);
            await api(page, 'post', `/api/sessions/${id}/advance`, { seq: projection.sequence });
            continue;
        }
        await api(page, 'post', `/api/sessions/${id}/action`, { seq: projection.sequence,
            actionId: answerOf(projection, attacked) });
    }
    throw new Error('the gesture never came');
}

async function shot(page, name, captures = CAPTURES) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
    await page.screenshot({ path: `${captures}/${name}.png` });
}

/** Un effet en cours `negate` sur la carte de l'effet en cours, ajouté à l'état servi (`effects[]`, E6/4.14). */
function negateCurrent(state) {
    const card = state?.resolution?.current?.effect?.card;
    if (typeof card === 'string') {
        state.effects = [...(state.effects ?? []), { seat: 1, modifies: 'negate', verb: 'all', cards: [card],
            until: 'this_turn' }];
    }
}

const payingFor = (number) => (projection) => projection.awaiting?.kind === 'pay' && projection.awaiting.seat === 0
    && projection.state.seats[0].zones.hand.find((one) => one.id === projection.payment?.for?.card)?.card === number;
const inPlayText = (board) => board.locator('[data-in-play] .op-side__text [data-card-text]');

test('le `[Jouée]` de Haruta au panneau « En jeu » avec son texte imprimé, à l’animation puis rechargé', async ({
    page,
}) => {
    const errors = [];
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    const id = await create(page, ON_PLAY.seed, 'on-play');
    await drive(page, id, payingFor(ON_PLAY.card));
    await page.addInitScript(observe);
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-op-board]');
    const ask = (kind) => board.locator(`[data-ask] [data-ask-kind="${kind}"]`);
    await expect(ask('pay')).toBeVisible({ timeout: 60_000 });
    // Le catalogue servi : le texte anglais entier de la carte (ADR 0206), balisé par le serveur (E6/4.12.2).
    expect(JSON.parse(await board.getAttribute('data-cards'))[ON_PLAY.card].text).toBe(HARUTA);
    await expect(inPlayText(board)).toHaveCount(0);

    await page.keyboard.press('Enter');
    // L'animation : la carte au panneau sous « Effect · On Play », son texte écrit sous elle.
    await expect.poll(() => page.evaluate(() => window.__texts), { timeout: 60_000 })
        .toContainEqual([HARUTA_READ, KEYWORDS.join('|'), 'Effect · On Play']);
    await shot(page, 'op-effect-keywords-on-play');
    await expect(ask('target')).toBeVisible({ timeout: 90_000 });
    await expect(inPlayText(board)).toHaveText(HARUTA_READ);
    await expect(inPlayText(board).locator('.op-kw')).toHaveText(KEYWORDS);

    // Le rendu direct : la page rechargée pendant l'effet (sa demande `target`) écrit le même texte.
    await page.reload();
    await expect(ask('target')).toBeVisible({ timeout: 60_000 });
    await expect(inPlayText(board)).toHaveText(HARUTA_READ);
    await expect(inPlayText(board).locator('.op-kw')).toHaveText(KEYWORDS);
    await expect(board.locator('[data-in-play] [data-in-play-effect] .op-card')).toHaveCount(1);
    await shot(page, 'op-effect-keywords-reloaded');
    // La page française sert le même texte anglais : `SessionOnePiecePagesTest` le tient (l'application n'offre aucun
    // moyen de demander le français à un navigateur).
    expect(errors).toEqual([]);
});

test('le texte annulé de Haruta au panneau « En jeu » : ses pastilles barrées du même trait (E6/4.12.3)', async ({
    page,
}) => {
    const errors = [];
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));
    const id = await create(page, ON_PLAY.seed, 'negated');
    await drive(page, id, (projection) => projection.awaiting?.kind === 'target' && projection.awaiting.seat === 0
        && projection.state.seats[0].zones.character.some((one) => one.card === ON_PLAY.card));
    await page.route(`**/api/sessions/${id}/state*`, async (route) => {
        const response = await route.fetch();
        const body = await response.json();
        negateCurrent(body.data?.projection?.state);
        negateCurrent(body.data?.state);
        await route.fulfill({ response, json: body });
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-op-board]');
    await expect(board.locator('[data-ask] [data-ask-kind="target"]')).toBeVisible({ timeout: 60_000 });
    const text = inPlayText(board);
    await expect(text).toHaveText(HARUTA_READ);
    await expect(text).toHaveAttribute('data-negated', '');
    await expect(text.locator('.op-kw')).toHaveText(KEYWORDS);
    // Le trait mesuré : celui du texte, puis celui de chaque pastille, qui le reprend (`op-app.css`).
    const lines = await text.evaluate((node) => [getComputedStyle(node).textDecorationLine,
        ...[...node.querySelectorAll('.op-kw')].map((kw) => getComputedStyle(kw).textDecorationLine)]);
    expect(lines).toEqual(['line-through', 'line-through', 'line-through']);
    await shot(page, 'op-effect-keywords-negated', NEGATED_CAPTURES);
    expect(errors).toEqual([]);
});
