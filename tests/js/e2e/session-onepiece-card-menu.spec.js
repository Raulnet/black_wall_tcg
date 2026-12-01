/*
 * LE MENU CONTEXTUEL D'UNE CARTE, ET SON DÉTAIL EN FENÊTRE (one-piece E6/4.37, ADR 0461) — humain (siège 0, liste
 * Ace) contre CPU (liste Luffy).
 *
 * Quatre scénarios, une capture par geste dans `4.37.5-captures/` (celles de la 4.37 à la 4.37.4 restent dans leurs
 * dossiers, la forme d'avant) :
 *   - le clic droit sur une carte de la main, puis « Details » : la fenêtre au centre montre la carte en grand, son
 *     nom, son numéro, son texte — ceux du catalogue servi ; puis sur un Personnage adverse, pendant que l'effet de
 *     Haruta attend sa cible (la partie de la 4.12.1) : la question garde ses gestes, l'effet reste au panneau ; une
 *     carte de dos n'a pas de menu ;
 *   - dans la fenêtre du mulligan : la fenêtre de détail passe au-dessus d'elle, et la rend telle quelle ;
 *   - au clavier seul : `Maj` + `F10` sur la carte qui a le focus, `Entrée`, puis `Échap` rend le focus à la carte ;
 *     `Échap` sur le menu le ferme et rend aussi le focus ;
 *   - la fenêtre disposée en fiche (E6/4.37.1, ADR 0465 ; E6/4.37.2, ADR 0470), mesurée à quatre tailles d'écran, 4K
 *     comprise : la carte à gauche, 30 % de la hauteur de l'écran, le texte à sa droite ; puis, de 10 px en 10 px, des
 *     colonnes de plateau de plus en plus étroites, où le texte reste à droite et se resserre ; le corps du texte suit
 *     la hauteur (E6/4.37.3, ADR 0471 point 3), amorti de moitié (E6/4.37.4, ADR 0474 point 1) : celui du thème à
 *     720, × (1 + (hauteur / 720 − 1) / 2) au-delà, l'en-tête de la feuille compris (ADR 0474 point 2), et autant de
 *     caractères par ligne aux quatre tailles ; ses espacements (le cadre, les écarts, la part fixe de sa largeur)
 *     suivent la même unité (E6/4.37.5, ADR 0482) et elle tient dans l'écran. Le menu n'a qu'un trait,
 *     le trait fin (ADR 0464 point 2, ADR 0470 point 1) : chaque scénario qui l'ouvre le vérifie.
 *
 * Ce qui précède le geste se joue PAR LES ROUTES, la politique fixe de `session-onepiece-detail.spec.js`.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.37.5-captures';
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

/**
 * Le menu ouvert n'a qu'UN trait (E6/4.37.1, ADR 0464 point 2) : pas de double trait, une entrée sans cadre. Ce trait
 * est le trait FIN (E6/4.37.2, ADR 0470 point 1) : le jeton `--op-stroke-sm` du thème, qui vaut 1,5 px, et la
 * bordure du menu a la largeur calculée d'une bordure posée sur ce jeton — Chromium arrondit une bordure au pixel
 * de l'écran (1 px à une densité de 1, 1,5 px à une densité de 2), d'où la comparaison à la sonde et non à 1,5.
 */
async function expectOneStroke(board) {
    const menu = menuOf(board);
    await expect(menu).not.toHaveClass(/op-modal/);
    const look = await menu.evaluate((node) => {
        const entry = node.querySelector('[data-menu-entry]');
        const [own, item] = [getComputedStyle(node), getComputedStyle(entry)];
        const probe = document.createElement('div');
        probe.style.border = 'var(--op-stroke-sm) solid';
        node.parentElement.append(probe);
        const thin = getComputedStyle(probe).borderTopWidth;
        probe.remove();

        return { outline: own.outlineStyle, border: own.borderTopStyle, entry: item.borderTopColor,
            height: entry.getBoundingClientRect().height, width: own.borderTopWidth, thin,
            token: getComputedStyle(node).getPropertyValue('--op-stroke-sm').trim() };
    });
    expect(look.outline).toBe('none');
    expect(look.border).toBe('solid');
    expect(look.token).toBe('1.5px');
    expect(look.width).toBe(look.thin);
    expect(look.entry).toBe('rgba(0, 0, 0, 0)');
    expect(look.height).toBeGreaterThanOrEqual(40);

    return look;
}

/**
 * Les corps du thème au panneau (`theme-ink-panel.css`), ceux de la fenêtre à 720 de haut et au-dessous : le nom, le
 * numéro, les caractéristiques, le texte (E6/4.37.3) ; et ceux de l'en-tête d'une feuille d'outil (`.op-modal--tool`) :
 * le titre et la croix (E6/4.37.4).
 */
const BODY = { name: 20, number: 11, calc: 12, text: 13, title: 15, close: 20 };

/** La croix d'une feuille d'outil du thème : 44 px de côté, la cible de clic que la fenêtre ne réduit jamais. */
const CLOSE = 44;

/**
 * Le pixel de la fenêtre (ADR 0474 point 1) : 1 jusqu'à 720 de haut, puis la moitié de l'écart de la hauteur à 720 —
 * 1,25 à 1 080, 2 à 2 160.
 */
const windowUnit = (height) => 1 + Math.max(0, height / 720 - 1) / 2;

/**
 * Les espacements de la feuille à 720 de haut, lus sur ses BOÎTES (E6/4.37.5, ADR 0482) : du bord de la feuille au
 * contenu à gauche (3 px de trait + 20 px de marge) et en haut (3 + 18), l'écart sous l'en-tête (12), entre la carte et
 * le texte (24), la part de la largeur qui n'est ni la carte ni le texte (70 = 2 × 23 + 24) ; et, calculés, le trait
 * (3) et l'écart entre le titre et la croix (14, un minimum : la croix est poussée à droite). Au-delà de 720, chacun vaut
 * `SPACING × windowUnit(hauteur)` à ±1 px, la part fixe de la largeur à ±2 px : Chromium arrondit le trait au pixel
 * inférieur (3,75 → 3 à 1 080, 4,5 → 4 à 1 440), et la largeur en porte deux.
 */
const SPACING = { left: 23, top: 21, under: 12, between: 24, fixed: 70, stroke: 3, headGap: 14 };

/** Les boîtes de la feuille ouverte et ses espacements, mesurés sur l'état posé. */
const frameOf = (board) => windowOf(board).evaluate((veil) => {
    const rect = (selector) => veil.querySelector(selector)?.getBoundingClientRect().toJSON() ?? null;
    const modal = veil.querySelector('.op-modal--card');
    const style = getComputedStyle(modal);
    const head = rect('.op-modal__head');
    const body = rect('.op-card-window');
    const card = rect('.op-side__card');
    const name = rect('.op-side__name');
    const text = rect('.op-side__text');
    const sheet = modal.getBoundingClientRect().toJSON();
    const table = modal.closest('.op-table').getBoundingClientRect().toJSON();

    return {
        boxes: { sheet, head, title: rect('.op-modal__title'), close: rect('.op-modal__close'), body, card, name, text },
        spacing: { left: head.left - sheet.left, top: head.top - sheet.top, under: body.top - head.bottom,
            between: name.left - card.right, fixed: sheet.width - card.width - text.width,
            stroke: parseFloat(style.borderTopWidth),
            headGap: parseFloat(getComputedStyle(veil.querySelector('.op-modal__head')).columnGap) },
        fits: sheet.left >= table.left - 0.5 && sheet.right <= table.right + 0.5 && sheet.top >= table.top - 0.5
            && sheet.bottom <= table.bottom + 0.5 && sheet.bottom <= window.innerHeight
            && sheet.right <= window.innerWidth,
    };
});

/**
 * La fenêtre disposée en fiche (E6/4.37.1, ADR 0465) : la carte à gauche, 30 % de la hauteur de l'écran à ±1 px
 * (E6/4.37.2, ADR 0470), le nom et le texte à sa droite, jamais dessous ; les corps du texte et de l'en-tête suivent
 * la hauteur (E6/4.37.3, ADR 0471 point 3 ; E6/4.37.4, ADR 0474), chacun `BODY × windowUnit(hauteur)` à ±0,5 px, la
 * croix `CLOSE × windowUnit(hauteur)` de côté. Rend les boîtes, les corps, les caractères par ligne du texte de règle
 * (un rang par ligne rendue, compté caractère par caractère, et la largeur moyenne d'un caractère) et ce que sa
 * colonne contient de lignes avant de défiler, pour les mesures.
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
        const size = (selector) => {
            const node = veil.querySelector(selector);

            return node ? parseFloat(getComputedStyle(node).fontSize) : null;
        };
        const perLine = () => {
            const node = veil.querySelector('.op-side__text [data-card-text]');
            const counts = [];
            let top = null;
            let advance = 0;
            for (let text = node?.firstChild; text; text = text.nextSibling) {
                for (let at = 0; text.nodeType === Node.TEXT_NODE && at < text.length; at += 1) {
                    const range = document.createRange();
                    range.setStart(text, at);
                    range.setEnd(text, at + 1);
                    const rect = range.getClientRects()[0];
                    if (!rect || /\s/.test(text.data[at])) {
                        continue;
                    }
                    if (top === null || Math.abs(rect.top - top) > rect.height / 2) {
                        counts.push(0);
                        top = rect.top;
                    }
                    counts[counts.length - 1] += 1;
                    advance += rect.width;
                }
            }
            const glyphs = counts.reduce((sum, count) => sum + count, 0);

            // Les lignes rendues, et la largeur moyenne d'un caractère : le texte de la colonne divisé par elle est
            // la capacité d'une ligne, qu'une coupure de mot ne fait pas sauter d'un mot entier.
            return { lines: counts, glyph: glyphs ? advance / glyphs : null };
        };

        // La colonne du texte défile seule (`height: 0`, `min-height: 100%`) : sa hauteur sur l'interligne est le
        // nombre de lignes qu'elle montre avant de défiler.
        const column = () => {
            const node = veil.querySelector('.op-side__text');
            if (!node) {
                return null;
            }
            const line = parseFloat(getComputedStyle(node).lineHeight);

            return { height: node.clientHeight, content: node.scrollHeight, line,
                lines: Math.floor(node.clientHeight / line), scrolls: node.scrollHeight > node.clientHeight };
        };

        return { card: box('.op-side__card .op-card'), name: box('.op-side__name'), text: box('.op-side__text'),
            title: box('.op-modal__title'), close: box('.op-modal__close'),
            image: image ? { natural: image.naturalHeight, width: image.naturalWidth } : null,
            viewport: window.innerHeight,
            fonts: { name: size('.op-side__name strong'), number: size('.op-side__name span'),
                calc: size('.op-side__calc'), text: size('.op-side__text'),
                title: size('.op-modal__title'), close: size('.op-modal__close') },
            perLine: perLine(), column: column() };
    });
    const unit = windowUnit(boxes.viewport);
    for (const [block, body] of Object.entries(BODY)) {
        if (boxes.fonts[block] !== null) {
            expect(Math.abs(boxes.fonts[block] - body * unit), block).toBeLessThanOrEqual(0.5);
        }
    }
    // La croix grandit avec l'en-tête, et sa cible de clic n'est jamais plus petite que celle du thème.
    for (const side of [boxes.close.width, boxes.close.height]) {
        expect(Math.abs(side - CLOSE * unit), 'close').toBeLessThanOrEqual(0.5);
        expect(side).toBeGreaterThanOrEqual(CLOSE - 0.5);
    }
    expect(Math.abs(boxes.card.height - boxes.viewport * 0.3)).toBeLessThanOrEqual(1);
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
        // Le texte servi est balisé (E6/4.12.2) : la fenêtre le pose tel quel, l'écran en lit les mots sans crochets.
        const read = await board.page().evaluate((markup) => {
            const node = document.createElement('div');
            node.innerHTML = markup;

            return node.textContent;
        }, printed.text);
        await expect(veil.locator('.op-side__text [data-card-text]')).toHaveText(read);
        await expect(veil.locator('.op-side__text [data-card-text] .op-kw'))
            .toHaveCount((printed.text.match(/<span class="op-kw[ "]/g) ?? []).length);
    }
}

/** Le clic droit sur une carte, puis « Details ». */
async function details(page, board, card) {
    await card.click({ button: 'right' });
    const menu = menuOf(board);
    await expect(menu).toBeVisible();
    await expect(menu.locator('[data-menu-entry]')).toHaveText(['Details']);
    const look = await expectOneStroke(board);
    await menu.locator('[data-menu-entry="details"]').click();
    await expect(menu).toHaveCount(0);

    return look;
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
        // La demande est posée à l'écran (E6/4.16) : ses cibles du terrain abaissent les mains, Espace les remonte.
        await expect(board).toHaveAttribute('data-hands', 'lowered');
        await page.keyboard.press('Space');
        await expect(board).toHaveAttribute('data-hands', 'shown');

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

test('la fenêtre en fiche, mesurée : la carte et le texte suivent la hauteur à trois tailles, le texte à droite',
    async ({ browser, page }, info) => {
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
        const measured = { menu: await details(page, board, card) };
        await expectWindowOf(board, await card.getAttribute('data-card'));

        const table = () => page.locator('.op-table').evaluate((node) => ({
            width: node.getBoundingClientRect().width,
            height: node.getBoundingClientRect().height,
            modal: node.querySelector('.op-modal--card').getBoundingClientRect().toJSON(),
            scrolls: node.querySelector('.op-modal--card').scrollHeight
                > node.querySelector('.op-modal--card').clientHeight,
        }));
        const round = (box) => box && { left: box.left, width: box.width, height: box.height };
        const frames = {};
        for (const [width, height] of [[1280, 720], [1920, 1080], [2560, 1440], [3840, 2160]]) {
            await page.setViewportSize({ width, height });
            const boxes = await expectFiche(board);
            const sheet = await table();
            frames[height] = await frameOf(board);
            // La fenêtre ne défile à aucune des trois tailles (E6/4.37.3, livrable 3 ; E6/4.37.4) : seul le texte
            // défile, et `column` dit s'il le fait et à partir de combien de lignes.
            expect(sheet.scrolls).toBe(false);
            measured[`${width}x${height}`] = { card: round(boxes.card), text: round(boxes.text),
                table: sheet, image: boxes.image, fonts: boxes.fonts, perLine: boxes.perLine,
                title: round(boxes.title), close: round(boxes.close), column: boxes.column,
                capacity: boxes.text.width / boxes.perLine.glyph };
            await shot(page, `op-card-window-${width}x${height}`);
        }
        // Le texte garde à 4K la ligne qu'il a à 1 080 (livrable 2) : la capacité d'une ligne, en caractères moyens,
        // à un caractère près.
        expect(Math.abs(measured['3840x2160'].capacity - measured['1920x1080'].capacity)).toBeLessThanOrEqual(1);

        // Des colonnes de plus en plus étroites, de 10 px en 10 px : le texte reste à droite de la carte (ADR 0470,
        // point 3), il se resserre. La capture est celle de l'écran de 950 px, où la 4.37.1 le passait dessous.
        const narrow = [];
        for (let width = 1270; width >= 640; width -= 10) {
            await page.setViewportSize({ width, height: 720 });
            const boxes = await expectFiche(board);
            narrow.push({ viewport: width, table: (await table()).width, text: boxes.text?.width ?? null });
            if (width === 950) {
                measured.narrow = { viewport: width, card: round(boxes.card), text: round(boxes.text),
                    table: await table() };
                await shot(page, 'op-card-window-narrow');
            }
        }
        measured.narrowest = narrow.at(-1);

        // Le trait fin à une densité de 2 : la même partie, rouverte dans un contexte à `deviceScaleFactor: 2`. Mesuré :
        // Chromium y calcule encore 1 px (il arrondit une bordure au pixel CSS entier par défaut), comme la bordure
        // d'une carte posée sur le même jeton — `expectOneStroke` compare le menu à elle, et la mesure se consigne.
        const dense = await browser.newContext({ deviceScaleFactor: 2, baseURL: info.project.use.baseURL,
            viewport: { width: 1280, height: 720 } });
        const again = await dense.newPage();
        await again.goto(`/sessions/${id}`);
        const twice = again.locator('[data-op-board]');
        const item = again.locator('.op-look-veil .op-look__item .op-card').first();
        await expect(item).toBeVisible({ timeout: 60_000 });
        await item.click({ button: 'right' });
        await expect(menuOf(twice)).toBeVisible();
        measured.menuDense = await expectOneStroke(twice);
        await again.screenshot({ path: `${CAPTURES}/op-menu-dense.png` });
        await dense.close();
        await info.attach('measures', { body: JSON.stringify({ ...measured, narrow, frames }),
            contentType: 'application/json' });
        console.log(`MEASURES ${JSON.stringify(measured)}`);
        console.log(`NARROW ${JSON.stringify(narrow.filter((one) => one.viewport % 50 === 0))}`);
        console.log(`FRAMES ${JSON.stringify(frames)}`);

        // Les espacements suivent l'unité de la fenêtre (E6/4.37.5, ADR 0482) : à 720, ceux du thème au pixel près ;
        // au-delà, le même rapport à l'unité à chaque taille ; et la feuille tient dans l'écran à chacune.
        for (const [height, frame] of Object.entries(frames)) {
            const unit = windowUnit(Number(height));
            for (const [gap, base] of Object.entries(SPACING)) {
                const tolerance = Number(height) === 720 ? 0.01 : (gap === 'fixed' ? 2 : 1);
                expect(Math.abs(frame.spacing[gap] - base * unit), `${gap} à ${height}`)
                    .toBeLessThanOrEqual(tolerance);
            }
            expect(frame.fits, `la feuille tient dans l'écran à ${height}`).toBe(true);
        }
        expect(errors).toEqual([]);
    });
