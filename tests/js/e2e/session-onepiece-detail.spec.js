/*
 * LE DÉTAIL D'UNE CARTE AU PANNEAU « EN JEU » (one-piece E6/4.33, ligne 8.1 de l'épreuve, démo D) — humain (siège 0,
 * liste Ace) contre CPU (liste Luffy).
 *
 * Quatre scénarios, une capture chacun dans `4.33-captures/` :
 *   - survoler une carte de la main, puis un Personnage adverse : le panneau montre la carte, son nom, son numéro, ses
 *     caractéristiques et son texte — ceux du catalogue servi (`data-cards`), rien de plus ;
 *   - `I` au clavier sur la carte qui a le focus (une carte jouable de la main, phase Principale) : le détail s'ouvre,
 *     `I` le referme ;
 *   - le mulligan : survoler une carte de la fenêtre `OpLook` montre son détail ;
 *   - un effet en cours au panneau (le `[Jouée]` de Haruta qui demande sa cible, la partie de la 4.12.1) n'est pas
 *     effacé : le survol fini, le panneau le porte de nouveau, texte compris.
 *
 * Ce qui précède le geste de l'effet se joue PAR LES ROUTES, la politique fixe de `session-onepiece-effect-text.spec.js`.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.33-captures';
const HUMAN = `${TAG}op-detail human`;
const CPU = `${TAG}op-detail cpu`;
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first'];
const ON_PLAY = { seed: 4, card: 'OP17-009' };
// Le texte que l'écran LIT : le serveur sert les mots-clefs en pastilles (E6/4.12.2), leurs crochets dessinés.
const HARUTA = 'Opponent\'s Turn This Character gains +3000 power.\nOn Play K.O. up to 1 of your opponent\'s '
    + 'Characters with 2000 base power or less.';

/** Le texte que l'écran lit d'un balisage servi (E6/4.12.2) : ses balises posées, ses entités lues. */
const readOf = (page, html) => page.evaluate((markup) => {
    const node = document.createElement('div');
    node.innerHTML = markup;

    return node.textContent;
}, html);

test.setTimeout(600_000);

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
        matchId: `${TAG}op-detail ${label}`,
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

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
    await page.screenshot({ path: `${CAPTURES}/${name}.png` });
}

function watchErrors(page) {
    const errors = [];
    page.on('console', (message) => {
        const image = /\.(png|jpe?g|webp|gif)(\?|$)/i.test(message.location()?.url ?? '');
        if (message.type() === 'error' && !(image && message.text().startsWith('Failed to load resource'))) {
            errors.push(message.text());
        }
    });
    page.on('pageerror', (error) => errors.push(String(error)));

    return errors;
}

const detail = (board) => board.locator('.op-side__sec [data-card-detail]');

/** Le détail ouvert est celui du numéro, composé du catalogue servi : nom, numéro, texte. */
async function expectDetailOf(board, number) {
    const printed = JSON.parse(await board.getAttribute('data-cards'))[number];
    const read = printed.text ? await readOf(board.page(), printed.text) : null;
    await expect(board.locator('.op-side__sec .op-side__name[data-card-detail] span')).toHaveText(number);
    await expect(board.locator('.op-side__sec .op-side__name[data-card-detail] strong')).toHaveText(printed.name);
    await expect(board.locator(`.op-side__sec .op-side__card[data-card-detail] .op-card[data-card="${number}"]`))
        .toHaveCount(1);
    if (printed.text) {
        await expect(board.locator('.op-side__sec .op-side__text[data-card-detail] [data-card-text]'))
            .toHaveText(read);
    }
    // Ce que le panneau portait est masqué, pas effacé.
    await expect(board.locator('[data-in-play]')).toBeHidden();
    await expect(board.locator('[data-in-play]')).toHaveCount(1);
}

/** Une partie jusqu'à la fenêtre du mulligan, graine 3 : le joueur gagne le tirage et joue premier. */
async function untilMulligan(page, label) {
    const id = await create(page, 3, label);
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-op-board]');
    const ask = board.locator('[data-ask] .op-side__ask[data-ask-kind="first_or_second"]');
    await expect(ask).toBeVisible({ timeout: 60_000 });
    await ask.locator('[data-answer="play_first"]').click();
    const look = page.locator('.op-look-veil');
    await expect(look.locator('.op-look__item .op-card')).toHaveCount(5);
    await expect(look.locator('[data-act="keep"]')).toBeFocused();

    return { board, look };
}

test('le mulligan : survoler une carte de la fenêtre montre son détail au panneau', async ({ page }) => {
    const errors = watchErrors(page);
    const { board, look } = await untilMulligan(page, 'mulligan');
    const card = look.locator('.op-look__item .op-card').nth(1);
    const number = await card.getAttribute('data-card');

    await card.hover();
    await expectDetailOf(board, number);
    await shot(page, 'op-detail-mulligan');

    await page.mouse.move(2, 2);
    await expect(detail(board)).toHaveCount(0);
    await expect(board.locator('[data-in-play]')).toBeVisible();
    expect(errors).toEqual([]);
});

test('`I` au clavier sur la carte qui a le focus ouvre son détail, `I` le referme', async ({ page }) => {
    const errors = watchErrors(page);
    // La première phase Principale du joueur où une carte de sa main est jouable (la partie de la 4.12, graine 4).
    const id = await create(page, ON_PLAY.seed, 'key');
    await drive(page, id, (projection) => projection.awaiting?.kind === 'main' && projection.awaiting.seat === 0
        && projection.legalActions.some((one) => one.kind === 'play_card'));
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-op-board]');
    await expect(board.locator('[data-ask] [data-ask-kind="main"]')).toBeVisible({ timeout: 60_000 });
    // Une carte jouable de la main prend le focus (E6/4.7, `tabindex`) ; la souris est loin du plateau.
    await page.mouse.move(2, 2);
    const card = board.locator('[data-hand="bottom"] > .op-card[tabindex="0"]').first();
    await expect(card).toHaveCount(1, { timeout: 30_000 });
    const number = await card.getAttribute('data-card');
    await card.focus();

    await page.keyboard.press('i');
    await expectDetailOf(board, number);
    await shot(page, 'op-detail-key');

    await page.keyboard.press('i');
    await expect(detail(board)).toHaveCount(0);
    await expect(board.locator('[data-in-play]')).toBeVisible();
    // Le détail n'a rien envoyé : la partie attend toujours le joueur.
    await expect(board.locator('[data-ask] [data-ask-kind="main"]')).toBeVisible();
    expect(errors).toEqual([]);
});

test('un effet en cours au panneau : le survol d’une carte de la main puis d’un Personnage adverse, et l’effet rendu',
    async ({ page }) => {
        const errors = watchErrors(page);
        const id = await create(page, ON_PLAY.seed, 'effect');
        await drive(page, id, (projection) => projection.awaiting?.kind === 'target'
            && projection.awaiting.seat === 0
            && projection.state.seats[0].zones.character.some((one) => one.card === ON_PLAY.card));
        await page.goto(`/sessions/${id}`);
        const board = page.locator('[data-op-board]');
        await expect(board.locator('[data-ask] [data-ask-kind="target"]')).toBeVisible({ timeout: 60_000 });
        const effectText = board.locator('[data-in-play] .op-side__text [data-card-text]');
        await expect(effectText).toHaveText(HARUTA);
        // La demande est posée à l'écran (E6/4.16) : ses cibles du terrain abaissent les mains, Espace les remonte.
        await expect(board).toHaveAttribute('data-hands', 'lowered');
        await page.keyboard.press('Space');
        await expect(board).toHaveAttribute('data-hands', 'shown');

        const hand = board.locator('[data-hand="bottom"] > .op-card[data-card]').first();
        await hand.hover();
        await expectDetailOf(board, await hand.getAttribute('data-card'));
        await shot(page, 'op-detail-hand');

        const theirs = board.locator('[data-half="top"] [data-zone="chars"] .op-card[data-card]').first();
        await expect(theirs).toHaveCount(1);
        await theirs.hover();
        await expectDetailOf(board, await theirs.getAttribute('data-card'));
        await shot(page, 'op-detail-theirs');

        // Le survol fini, le panneau porte de nouveau l'effet en cours, sa carte et son texte.
        await page.mouse.move(2, 2);
        await expect(detail(board)).toHaveCount(0);
        await expect(effectText).toBeVisible();
        await expect(effectText).toHaveText(HARUTA);
        await expect(board.locator('[data-in-play] [data-in-play-effect] .op-card')).toHaveCount(1);
        await shot(page, 'op-detail-effect-kept');

        // Une carte de dos n'a pas de détail : la main adverse.
        await board.locator('[data-hand="top"] > .op-card').first().hover();
        await page.waitForTimeout(600);
        await expect(detail(board)).toHaveCount(0);
        expect(errors).toEqual([]);
    });
