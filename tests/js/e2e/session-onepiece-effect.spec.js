/*
 * L'EFFET JOUÉ À L'ÉCRAN (one-piece E6/4.12) — humain (siège 0, liste Ace) contre CPU (liste Luffy).
 *
 * Ce qui précède le geste se joue PAR LES ROUTES (la méthode des 4.10 et 4.20) : une politique fixe — jouer la première
 * carte offerte, attaquer le Leader adverse avec chaque attaquant offert une fois par tour, payer, refuser chaque
 * question —, rejouée à l'identique à graine égale. Les graines viennent d'une sonde non suivie qui a joué cette
 * politique sur les graines 1 à 8, les deux listes de chaque côté (fiche 4.12, mesures) :
 *
 *   - graine 4 : le joueur paie Haruta (`OP17-009`) ; son `[Jouée]` est exécuté au rang imposé suivant et demande sa
 *     cible (`target`, la 4.16) — l'écran s'y arrête, imprimée par son genre ;
 *   - graine 4 : au tour 6 (la page ouverte au rang 82), Bunkov (`OP16-025`) attaque pour le CPU (rangs 83 et 84) ; son
 *     `[En attaquant]` est exécuté au rang imposé 85, puis la demande `counter` est posée au joueur ;
 *   - graine 1, la liste Luffy au joueur : au rang 7, `activate_effect` de son Leader est offert `idle` (6.13) ;
 *   - graine 1 : le joueur paie Rakuyo (`OP17-016`) ; le rang du paiement met son `[Jouée]` en file (« en attente »),
 *     le rang imposé suivant l'exécute sans rien changer — `effect.nothing`, 6.13.
 *
 * Un observateur posé avant le chargement note ce que l'écran joue : la carte montrée au panneau « En jeu » et son
 * étiquette, le mot-clef de son illumination (`.op-anim-kw`), la ligne de calcul du panneau, la marque « en attente »
 * posée sur une carte, et la Demande « Waiting for your opponent ».
 *
 * CHAQUE SCÉNARIO PART D'UNE PARTIE DE FIXTURE (task 242, ADR 0492, 0508, `_fixture.js`) : il revient par retour
 * arrière au point de sa partie — la position où la conduite décrite plus haut ouvrait la page —, relevée sur la
 * partie à graine que ce fichier jouait (la provenance de chaque fixture nomme sa session et sa graine) ; la conduite
 * ne se rejoue plus, la page ouverte joue la suite, ses réponses du CPU déclarées.
 */

import { expect, test } from '@playwright/test';

import { backTo } from './_fixture.js';
import { TAG } from './_game.js';

const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.12-captures';
const CPU = `${TAG}op-effect cpu`;

const ON_PLAY = { seed: 4, card: 'OP17-009' };
const WHEN_ATTACKING = { card: 'OP16-025' };
const NOTHING = { seed: 1, card: 'OP17-016' };

test.setTimeout(600_000);

function observe() {
    window.__played = [];
    const note = (...entry) => window.__played.push(entry);
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            const target = m.target.nodeType === 1 ? m.target : m.target.parentElement;
            if (!target) {
                continue;
            }
            m.addedNodes.forEach((node) => {
                if (node.nodeType !== 1) {
                    return;
                }
                const sec = node.closest('.op-side__sec') ?? target.closest('.op-side__sec');
                if (node.classList.contains('op-side__head') && sec) {
                    note('panel', node.querySelector('.op-side__hint')?.textContent ?? null);
                } else if (node.classList.contains('op-side__calc')) {
                    note('calc', node.textContent);
                } else if (node.classList.contains('op-anim-kw')) {
                    note('glow', target.dataset?.id ?? null, node.textContent,
                        target.closest('[data-half]')?.dataset.half ?? 'panel');
                } else if (node.matches?.('[data-fx-wait]')) {
                    note('wait', target.dataset?.id ?? null);
                } else if (node.matches?.('[data-ask-kind="opponent_effect"]')) {
                    note('ask', node.querySelector('.op-side__q')?.textContent ?? null);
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

/** Le point de la partie de fixture, servi : la position que la conduite par les routes cherchait (`until`). */
async function reached(page, id, until = () => true) {
    const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
    expect(until(projection), `le point de la session ${id} n’est plus la position cherchée`).toBe(true);

    return projection;
}

/** La page ouverte, ses erreurs de console et ses envois `/action` relevés — les images refusées exceptées (4.5). */
async function open(page, id, errors, sent) {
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

const played = (page) => page.evaluate(() => window.__played);
const logTexts = (board) => board.locator('[data-log] .op-log__what').allTextContents();
const ask = (board, kind) => board.locator(`[data-ask] [data-ask-kind="${kind}"]`);
const state = async (page, id) => (await api(page, 'get', `/api/sessions/${id}/state`)).projection;
const nameOf = async (board, number) => JSON.parse(await board.getAttribute('data-cards'))[number].name;

/** La demande `pay` du joueur pour la carte `number` de sa main : le tampon ouvert, le geste suivant la paie. */
const payingFor = (number) => (projection) => projection.awaiting?.kind === 'pay' && projection.awaiting.seat === 0
    && projection.state.seats[0].zones.hand.find((one) => one.id === projection.payment?.for?.card)?.card === number;

/**
 * Le point est la demande `main` d'avant le paiement : le jeu de la carte `number` ouvre le tampon de paiement sans
 * écrire de rang (E6/4.7), donc aucun point ne peut être la demande `pay` elle-même. Le geste est envoyé par la route,
 * comme la conduite le faisait, puis la demande `pay` est affirmée.
 */
async function toPayment(page, id, number) {
    const main = await reached(page, id, (projection) => projection.awaiting?.kind === 'main'
        && projection.awaiting.seat === 0);
    const hand = main.state.seats[0].zones.hand;
    const play = main.legalActions.find((one) => one.kind === 'play_card'
        && hand.find((card) => card.id === one.designates[0])?.card === number);
    expect(play, `${number} n’est pas offert au point`).toBeTruthy();
    await api(page, 'post', `/api/sessions/${id}/action`, { seq: main.sequence, actionId: play.id });

    return reached(page, id, payingFor(number));
}

/** L'écran arrêté au rang servi, sur la demande que le serveur pose au joueur. */
async function settled(page, board, id) {
    await expect.poll(async () => {
        const served = await state(page, id);

        return served.awaiting?.seat === 0 && Number(await board.getAttribute('data-sequence')) === served.sequence
            && await ask(board, served.awaiting.kind).isVisible();
    }, { timeout: 90_000 }).toBe(true);

    return state(page, id);
}

test('le `[Jouée]` du joueur : payé, la carte arrive, s’illumine « On Play » au panneau « En jeu », puis sa demande', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const { id } = await backTo(page, 'onepiece-effect-on-play', 'on-play');
    const paying = await toPayment(page, id, ON_PLAY.card);
    const haruta = paying.payment.for.card;
    const board = await open(page, id, errors, sent);
    await expect(ask(board, 'pay')).toBeVisible({ timeout: 60_000 });

    await page.keyboard.press('Enter');
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'glow' && entry[1] === haruta),
        { timeout: 60_000 }).toBe(true);
    await shot(page, 'op-effect-on-play');
    const after = await settled(page, board, id);
    expect(sent).toEqual(['pay_cost']);
    // L'écran s'arrête sur la demande de l'effet, imprimée par son genre (4.16) : il ne casse pas.
    expect(after.awaiting.kind).toBe('target');
    const seen = await played(page);
    const glow = seen.find((entry) => entry[0] === 'glow' && entry[1] === haruta);
    expect(glow).toEqual(['glow', haruta, 'On Play', 'bottom']);
    expect(seen.findIndex((entry) => entry[0] === 'panel' && entry[1] === 'Effect · On Play'))
        .toBeLessThan(seen.indexOf(glow));
    expect(seen.some((entry) => entry[0] === 'calc')).toBe(false);
    const name = await nameOf(board, ON_PLAY.card);
    await expect.poll(() => logTexts(board), { timeout: 30_000 }).toContain(`${name}: [On Play]`);
    await shot(page, 'op-effect-on-play-asked');
    expect(errors).toEqual([]);
});

test('l’`[En attaquant]` du CPU : sa carte s’illumine en haut, la Demande attend l’adversaire, puis le Contre', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const { id } = await backTo(page, 'onepiece-effect-when-attacking', 'when-attacking');
    // Le CPU va déclarer l'attaque de Bunkov : la page s'ouvre avant, au début de son tour.
    const before = await reached(page, id);
    const bunkov = before.state.seats[1].zones.character.find((one) => one.card === WHEN_ATTACKING.card).id;
    const board = await open(page, id, errors, sent);

    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'glow' && entry[1] === bunkov),
        { timeout: 120_000 }).toBe(true);
    await shot(page, 'op-effect-when-attacking');
    const after = await settled(page, board, id);
    expect(after.awaiting.kind).toBe('counter');
    expect(sent).toEqual([]);
    const seen = await played(page);
    const glow = seen.find((entry) => entry[0] === 'glow' && entry[1] === bunkov);
    expect(glow).toEqual(['glow', bunkov, 'When Attacking', 'top']);
    const at = seen.indexOf(glow);
    expect(seen.slice(0, at).some((entry) => entry[0] === 'ask' && entry[1] === 'Waiting for your opponent')).toBe(true);
    expect(seen.slice(0, at).some((entry) => entry[0] === 'panel' && entry[1] === 'Effect · When Attacking'))
        .toBe(true);
    const name = await nameOf(board, WHEN_ATTACKING.card);
    await expect.poll(() => logTexts(board), { timeout: 30_000 }).toContain(`${name}: [When Attacking]`);
    expect(errors).toEqual([]);
});

test('l’effet sans effet (6.13) : « en attente » au paiement, puis l’illumination et « nothing happens » au panneau', async ({
    page,
}) => {
    const errors = [];
    const sent = [];
    const { id } = await backTo(page, 'onepiece-effect-nothing', 'nothing');
    const paying = await toPayment(page, id, NOTHING.card);
    const rakuyo = paying.payment.for.card;
    const board = await open(page, id, errors, sent);
    await expect(ask(board, 'pay')).toBeVisible({ timeout: 60_000 });

    await page.keyboard.press('Enter');
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'wait' && entry[1] === rakuyo),
        { timeout: 60_000 }).toBe(true);
    await expect.poll(async () => (await played(page)).some((entry) => entry[0] === 'calc'), { timeout: 60_000 })
        .toBe(true);
    await shot(page, 'op-effect-nothing');
    const after = await settled(page, board, id);
    expect(after.awaiting.kind).toBe('main');
    expect(sent).toEqual(['pay_cost']);
    const seen = await played(page);
    const wait = seen.findIndex((entry) => entry[0] === 'wait' && entry[1] === rakuyo);
    const glow = seen.findIndex((entry) => entry[0] === 'glow' && entry[1] === rakuyo && entry[2] === 'On Play');
    const calc = seen.findIndex((entry) => entry[0] === 'calc' && entry[1] === 'Condition not met: nothing happens');
    expect(wait).toBeGreaterThanOrEqual(0);
    expect(wait).toBeLessThan(glow);
    expect(glow).toBeLessThan(calc);
    // Posé : la marque est retombée, l'effet a son issue.
    await expect(board.locator(`[data-half="bottom"] .op-card[data-id="${rakuyo}"] [data-fx-wait]`)).toHaveCount(0);
    const name = await nameOf(board, NOTHING.card);
    await expect.poll(() => logTexts(board), { timeout: 30_000 }).toContain(`${name}: [On Play] — nothing happens`);
    expect(errors).toEqual([]);
});

test('6.13 : l’action offerte sans effet — « activatable · no effect » sur la carte que `idle` désigne', async ({ page }) => {
    const errors = [];
    const sent = [];
    const { id } = await backTo(page, 'onepiece-effect-idle', 'idle');
    const projection = await reached(page, id);
    const idle = projection.legalActions.filter((one) => one.idle === true);
    expect(idle.map((one) => one.kind)).toEqual(['activate_effect']);
    const board = await open(page, id, errors, sent);
    await expect(ask(board, 'main')).toBeVisible({ timeout: 60_000 });

    const leader = board.locator(`[data-half="bottom"] .op-card[data-id="${idle[0].designates[0]}"]`);
    await expect(leader.locator('[data-fx-void]')).toHaveText('activatable · no effect');
    // Deux marques, la carte et le bouton « Activate » de la Demande qui envoie l'action `idle` (E6/4.18 : l'épreuve
    // pose le repère « aussi dans le bouton de l'offre », 6.13) ; les autres actions offertes n'en portent pas. Le menu
    // de la carte ouvert (E6/4.18.1), son entrée « Activate » porte le troisième.
    await expect(ask(board, 'main').locator(`[data-activate][data-answer="${idle[0].id}"] [data-fx-void]`))
        .toHaveCount(1);
    await expect(board.locator('[data-fx-void]')).toHaveCount(2);
    await leader.click({ button: 'right' });
    await expect(board.locator(`[data-card-menu] [data-menu-answer="${idle[0].id}"] [data-fx-void]`))
        .toHaveText('no effect');
    await expect(board.locator('[data-fx-void]')).toHaveCount(3);
    await shot(page, 'op-effect-idle');
    await page.keyboard.press('Escape');
    await expect(board.locator('[data-card-menu]')).toHaveCount(0);
    expect(sent).toEqual([]);
    expect(errors).toEqual([]);
});
