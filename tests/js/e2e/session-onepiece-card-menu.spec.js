/*
 * LE MENU CONTEXTUEL D'UNE CARTE, ET SON DÉTAIL EN FENÊTRE (one-piece E6/4.37, ADR 0461) — humain (siège 0, liste
 * Ace) contre CPU (liste Luffy).
 *
 * Quatre scénarios, une capture par geste dans `4.37.1-captures/` (celles de la 4.37 restent dans `4.37-captures/`,
 * la forme d'avant) :
 *   - le clic droit sur une carte de la main, puis « Details » : la fenêtre au centre montre la carte en grand, son
 *     nom, son numéro, son texte — ceux du catalogue servi ; puis sur un Personnage adverse, pendant que l'effet de
 *     Haruta attend sa cible (la partie de la 4.12.1) : la question garde ses gestes, l'effet reste au panneau ; une
 *     carte de dos n'a pas de menu ;
 *   - dans la fenêtre du mulligan : la fenêtre de détail passe au-dessus d'elle, et la rend telle quelle ;
 *   - au clavier seul : `Maj` + `F10` sur la carte qui a le focus, `Entrée`, puis `Échap` rend le focus à la carte ;
 *     `Échap` sur le menu le ferme et rend aussi le focus ;
 *   - la fenêtre disposée en fiche (E6/4.37.1, ADR 0465), mesurée à trois tailles d'écran : la carte à gauche, 300 px
 *     de haut, le texte à sa droite ; puis la largeur sous laquelle le texte passe sous la carte. Le menu n'a qu'un
 *     trait (ADR 0464, point 2) : chaque scénario qui l'ouvre le vérifie.
 *
 * Ce qui précède le geste se joue PAR LES ROUTES, la politique fixe de `session-onepiece-detail.spec.js`.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.37.1-captures';
const HUMAN = `${TAG}op-card-menu human`;
const CPU = `${TAG}op-card-menu cpu`;
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement', 'keep_hand', 'play_first'];
const ON_PLAY = { seed: 4, card: 'OP17-009' };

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
        matchId: `${TAG}op-card-menu ${label}`,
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

const menuOf = (board) => board.locator('[data-card-menu]');
const windowOf = (board) => board.locator('[data-card-window]');

/** Le menu ouvert n'a qu'UN trait (E6/4.37.1, ADR 0464 point 2) : pas de double trait, une entrée sans cadre. */
async function expectOneStroke(board) {
    const menu = menuOf(board);
    await expect(menu).not.toHaveClass(/op-modal/);
    const look = await menu.evaluate((node) => {
        const entry = node.querySelector('[data-menu-entry]');
        const [own, item] = [getComputedStyle(node), getComputedStyle(entry)];

        return { outline: own.outlineStyle, border: own.borderTopStyle, entry: item.borderTopColor,
            height: entry.getBoundingClientRect().height };
    });
    expect(look.outline).toBe('none');
    expect(look.border).toBe('solid');
    expect(look.entry).toBe('rgba(0, 0, 0, 0)');
    expect(look.height).toBeGreaterThanOrEqual(40);
}

/**
 * La fenêtre disposée en fiche (E6/4.37.1, ADR 0465) : la carte à gauche, 300 px de haut à ±1 px, le nom et le texte à
 * sa droite. Rend les boîtes lues, pour les mesures.
 */
async function expectFiche(board) {
    // L'entrée de la fenêtre est animée (`op-anim-swap`, ses blocs décalés un à un) : on mesure l'état posé.
    await windowOf(board).evaluate((veil) => Promise.all(veil.getAnimations({ subtree: true })
        .map((animation) => animation.finished)));
    const boxes = await windowOf(board).evaluate((veil) => {
        const box = (selector) => {
            const node = veil.querySelector(selector);

            return node ? node.getBoundingClientRect().toJSON() : null;
        };
        const image = veil.querySelector('.op-side__card .op-card img');

        return { card: box('.op-side__card .op-card'), name: box('.op-side__name'), text: box('.op-side__text'),
            image: image ? { natural: image.naturalHeight, width: image.naturalWidth } : null };
    });
    expect(Math.abs(boxes.card.height - 300)).toBeLessThanOrEqual(1);
    expect(boxes.name.left).toBeGreaterThanOrEqual(boxes.card.right);
    expect(boxes.name.top).toBeLessThan(boxes.card.bottom);
    if (boxes.text) {
        expect(boxes.text.left).toBeGreaterThanOrEqual(boxes.card.right);
        expect(boxes.text.bottom).toBeLessThanOrEqual(boxes.card.bottom + 1);
    }

    return boxes;
}

/** La fenêtre ouverte montre le numéro, composé du catalogue servi : la carte, son nom, son numéro, son texte. */
async function expectWindowOf(board, number) {
    const printed = JSON.parse(await board.getAttribute('data-cards'))[number];
    const veil = windowOf(board);
    await expect(veil).toBeVisible();
    await expect(veil.locator('.op-side__name span')).toHaveText(number);
    await expect(veil.locator('.op-side__name strong')).toHaveText(printed.name);
    await expect(veil.locator(`.op-side__card .op-card[data-card="${number}"]`)).toHaveCount(1);
    if (printed.text) {
        await expect(veil.locator('.op-side__text [data-card-text]')).toHaveText(printed.text);
    }
}

/** Le clic droit sur une carte, puis « Details ». */
async function details(page, board, card) {
    await card.click({ button: 'right' });
    const menu = menuOf(board);
    await expect(menu).toBeVisible();
    await expect(menu.locator('[data-menu-entry]')).toHaveText(['Details']);
    await expectOneStroke(board);
    await menu.locator('[data-menu-entry="details"]').click();
    await expect(menu).toHaveCount(0);
}

test('le clic droit sur une carte de la main puis sur un Personnage adverse : « Details » ouvre la fenêtre',
    async ({ page }) => {
        const errors = watchErrors(page);
        const id = await create(page, ON_PLAY.seed, 'effect');
        await drive(page, id, (projection) => projection.awaiting?.kind === 'target'
            && projection.awaiting.seat === 0
            && projection.state.seats[0].zones.character.some((one) => one.card === ON_PLAY.card));
        await page.goto(`/sessions/${id}`);
        const board = page.locator('[data-op-board]');
        const ask = board.locator('[data-ask] [data-ask-kind="target"]');
        await expect(ask).toBeVisible({ timeout: 60_000 });

        const hand = board.locator('[data-hand="bottom"] > .op-card[data-card]').first();
        await hand.click({ button: 'right' });
        await expect(menuOf(board)).toBeVisible();
        await expectOneStroke(board);
        await shot(page, 'op-menu-hand');
        await menuOf(board).locator('[data-menu-entry="details"]').hover();
        await shot(page, 'op-menu-hand-hover');
        await menuOf(board).locator('[data-menu-entry="details"]').click();
        await expectWindowOf(board, await hand.getAttribute('data-card'));
        await expectFiche(board);
        await shot(page, 'op-menu-hand-details');
        await windowOf(board).locator('[data-card-window-close]').click();
        await expect(windowOf(board)).toBeHidden();

        const theirs = board.locator('[data-half="top"] [data-zone="chars"] .op-card[data-card]').first();
        await expect(theirs).toHaveCount(1);
        await details(page, board, theirs);
        await expectWindowOf(board, await theirs.getAttribute('data-card'));
        await expectFiche(board);
        await shot(page, 'op-menu-theirs-details');
        // Un clic sur le voile ferme la fenêtre ; rien n'a été envoyé, la question attend toujours, l'effet est au
        // panneau.
        await windowOf(board).click({ position: { x: 4, y: 4 } });
        await expect(windowOf(board)).toBeHidden();
        await expect(ask).toBeVisible();
        await expect(board.locator('[data-in-play] [data-in-play-effect] .op-card')).toHaveCount(1);

        // Une carte de dos n'a pas de menu : la main adverse.
        await board.locator('[data-hand="top"] > .op-card').first().click({ button: 'right' });
        await expect(menuOf(board)).toHaveCount(0);
        expect(errors).toEqual([]);
    });

test('dans la fenêtre du mulligan : la fenêtre de détail passe au-dessus, puis la rend', async ({ page }) => {
    const errors = watchErrors(page);
    const id = await create(page, 3, 'mulligan');
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-op-board]');
    const first = board.locator('[data-ask] .op-side__ask[data-ask-kind="first_or_second"]');
    await expect(first).toBeVisible({ timeout: 60_000 });
    await first.locator('[data-answer="play_first"]').click();
    const look = page.locator('.op-look-veil');
    await expect(look.locator('.op-look__item .op-card')).toHaveCount(5);
    // La fenêtre posée : ses cartes venues, elle donne le focus à « Keep » (`op-look.js`).
    await expect(look.locator('[data-act="keep"]')).toBeFocused();

    const card = look.locator('.op-look__item .op-card').nth(2);
    await details(page, board, card);
    await expectWindowOf(board, await card.getAttribute('data-card'));
    // La croix de la fenêtre est la cible du pointeur : la fenêtre de détail est au-dessus du mulligan.
    const close = windowOf(board).locator('[data-card-window-close]');
    await expect(close).toBeFocused();
    await shot(page, 'op-menu-mulligan-details');
    await close.click();
    await expect(windowOf(board)).toBeHidden();
    await expect(look.locator('.op-look__item .op-card')).toHaveCount(5);
    await expect(look.locator('[data-act="keep"]')).toBeVisible();
    expect(errors).toEqual([]);
});

test('au clavier seul : Maj + F10, Entrée, puis Échap rend le focus à la carte', async ({ page }) => {
    const errors = watchErrors(page);
    const id = await create(page, ON_PLAY.seed, 'key');
    await drive(page, id, (projection) => projection.awaiting?.kind === 'main' && projection.awaiting.seat === 0
        && projection.legalActions.some((one) => one.kind === 'play_card'));
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-op-board]');
    await expect(board.locator('[data-ask] [data-ask-kind="main"]')).toBeVisible({ timeout: 60_000 });
    await page.mouse.move(2, 2);
    const card = board.locator('[data-hand="bottom"] > .op-card[tabindex="0"]').first();
    await expect(card).toHaveCount(1, { timeout: 30_000 });
    const number = await card.getAttribute('data-card');
    await card.focus();

    // `Échap` sur le menu le ferme et rend le focus.
    await page.keyboard.press('Shift+F10');
    const entry = menuOf(board).locator('[data-menu-entry="details"]');
    await expect(entry).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(menuOf(board)).toHaveCount(0);
    await expect(card).toBeFocused();

    // La touche du menu contextuel, les flèches, `Entrée`.
    await page.keyboard.press('ContextMenu');
    await expect(entry).toBeFocused();
    await page.keyboard.press('ArrowDown');
    await expect(entry).toBeFocused();
    // Le focus visible reste le halo de la couche (`.op-ink :focus-visible`) : le menu n'a plus de cadre à lui prêter.
    expect(await entry.evaluate((node) => getComputedStyle(node).outlineStyle)).toBe('solid');
    await shot(page, 'op-menu-key');
    await page.keyboard.press('Enter');
    await expectWindowOf(board, number);
    await expect(windowOf(board).locator('[data-card-window-close]')).toBeFocused();
    await shot(page, 'op-menu-key-details');

    // `Échap` ferme la fenêtre et rend le focus à la carte ; la partie attend toujours le joueur.
    await page.keyboard.press('Escape');
    await expect(windowOf(board)).toBeHidden();
    await expect(card).toBeFocused();
    await expect(board.locator('[data-ask] [data-ask-kind="main"]')).toBeVisible();
    expect(errors).toEqual([]);
});

test('la fenêtre en fiche, mesurée : 300 px de carte à trois tailles, le texte dessous sous une largeur',
    async ({ page }, info) => {
        const errors = watchErrors(page);
        const id = await create(page, 3, 'fiche');
        await page.setViewportSize({ width: 1280, height: 720 });
        await page.goto(`/sessions/${id}`);
        const board = page.locator('[data-op-board]');
        const first = board.locator('[data-ask] .op-side__ask[data-ask-kind="first_or_second"]');
        await expect(first).toBeVisible({ timeout: 60_000 });
        await first.locator('[data-answer="play_first"]').click();
        const look = page.locator('.op-look-veil');
        await expect(look.locator('.op-look__item .op-card')).toHaveCount(5);
        await expect(look.locator('[data-act="keep"]')).toBeFocused();
        const card = look.locator('.op-look__item .op-card').first();
        await details(page, board, card);
        await expectWindowOf(board, await card.getAttribute('data-card'));

        const measured = {};
        const table = () => page.locator('.op-table').evaluate((node) => node.getBoundingClientRect().width);
        const heights = () => page.locator('.op-table').evaluate((node) => ({
            table: node.getBoundingClientRect().height,
            modal: node.querySelector('.op-modal--card').getBoundingClientRect().height,
        }));
        for (const [width, height] of [[1280, 720], [1440, 900], [1920, 1080]]) {
            await page.setViewportSize({ width, height });
            const boxes = await expectFiche(board);
            measured[`${width}x${height}`] = { card: boxes.card.height, cardWidth: boxes.card.width,
                table: await table(), heights: await heights(), image: boxes.image };
            await shot(page, `op-card-window-${width}x${height}`);
        }

        // La largeur sous laquelle le texte passe sous la carte : la première, en descendant de 10 px en 10 px.
        let stacked = null;
        for (let width = 1280; width >= 640 && stacked === null; width -= 10) {
            await page.setViewportSize({ width, height: 720 });
            const below = await windowOf(board).evaluate((veil) => {
                const [card, name] = ['.op-side__card .op-card', '.op-side__name']
                    .map((selector) => veil.querySelector(selector).getBoundingClientRect());

                return name.top >= card.bottom ? card.height : null;
            });
            if (below !== null) {
                stacked = { viewport: width, table: await table(), card: below };
                await shot(page, 'op-card-window-narrow');
            }
        }
        measured.stacked = stacked;
        await info.attach('measures', { body: JSON.stringify(measured), contentType: 'application/json' });
        console.log(`MEASURES ${JSON.stringify(measured)}`);
        expect(errors).toEqual([]);
    });
