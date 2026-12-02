/*
 * LE DÉTAIL D'UNE CARTE AU PANNEAU « EN JEU » (one-piece E6/4.33, ligne 8.1 de l'épreuve, démo D) — humain (siège 0,
 * liste Ace) contre CPU (liste Luffy).
 *
 * Quatre scénarios, une capture chacun dans `4.33-captures/` (un cinquième, de la E6/4.12.3, dans `4.12.3-captures/`) :
 *   - survoler une carte de la main, puis un Personnage adverse : le panneau montre la carte, son nom, son numéro, ses
 *     caractéristiques et son texte — ceux du catalogue servi (`data-cards`), rien de plus ;
 *   - `I` au clavier sur la carte qui a le focus (une carte jouable de la main, phase Principale) : le détail s'ouvre,
 *     `I` le referme ;
 *   - le mulligan : survoler une carte de la fenêtre `OpLook` montre son détail ;
 *   - un effet en cours au panneau (le `[Jouée]` de Haruta qui demande sa cible, la partie de la 4.12.1) n'est pas
 *     effacé : le survol fini, le panneau le porte de nouveau, texte compris ;
 *   - (E6/4.12.3, ADR 0489 point 3) le seuil de DON!! d'une carte de la main au détail : « DON!! » puis « ×1 » entier
 *     dans `.op-kw__x`, comme l'épreuve — le joueur prend la liste Luffy, la seule des deux qui imprime ce seuil.
 *
 * Ce qui précède le geste de l'effet se joue PAR LES ROUTES, la politique fixe de `session-onepiece-effect-text.spec.js`.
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
const CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.33-captures';
const THRESHOLD_CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.12.3-captures';
const CPU = `${TAG}op-detail cpu`;
const ON_PLAY = { seed: 4, card: 'OP17-009' };
// Les deux numéros des listes de l'e2e qui impriment un seuil `[DON!! x1]` (E6/4.12.3), tous deux de la liste Luffy.
const THRESHOLD = ['OP16-027', 'OP16-034'];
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

/** Le point de la partie de fixture, servi : la position que la conduite par les routes cherchait (`until`). */
async function reached(page, id, until = () => true) {
    const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
    expect(until(projection), `le point de la session ${id} n’est plus la position cherchée`).toBe(true);

    return projection;
}

async function shot(page, name, captures = CAPTURES) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
    await page.screenshot({ path: `${captures}/${name}.png` });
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
    const { id } = await backTo(page, 'onepiece-detail-mulligan', label);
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
    const { id } = await backTo(page, 'onepiece-detail-key', 'key');
    await reached(page, id, (projection) => projection.awaiting?.kind === 'main' && projection.awaiting.seat === 0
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
        const { id } = await backTo(page, 'onepiece-detail-effect', 'effect');
        await reached(page, id, (projection) => projection.awaiting?.kind === 'target'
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

test('le seuil de DON!! d’une carte de la main s’écrit « DON!! ×1 » au détail (E6/4.12.3)', async ({ page }) => {
    const errors = watchErrors(page);
    // Le joueur prend la liste Luffy : la première phase Principale où sa main porte un numéro à seuil.
    const { id } = await backTo(page, 'onepiece-detail-threshold', 'threshold');
    const point = await reached(page, id, (projection) => projection.awaiting?.kind === 'main'
        && projection.awaiting.seat === 0
        && projection.state.seats[0].zones.hand.some((one) => THRESHOLD.includes(one.card)));
    const number = point.state.seats[0].zones.hand.find((one) => THRESHOLD.includes(one.card)).card;
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-op-board]');
    await expect(board.locator('[data-ask] [data-ask-kind="main"]')).toBeVisible({ timeout: 60_000 });
    // Le catalogue servi : le seuil balisé par le serveur, le « x » imprimé réécrit en « × » dans `.op-kw__x`.
    const served = JSON.parse(await board.getAttribute('data-cards'))[number].text;
    expect(served).toContain('<span class="op-kw">DON!! <span class="op-kw__x">×1</span></span>');
    expect(served).not.toContain('DON!! x');

    await board.locator(`[data-hand="bottom"] > .op-card[data-card="${number}"]`).first().hover();
    await expectDetailOf(board, number);
    const text = board.locator('.op-side__sec .op-side__text[data-card-detail] [data-card-text]');
    const threshold = text.locator('.op-kw').filter({ has: page.locator('.op-kw__x') });
    await expect(threshold).toHaveCount(1);
    await expect(threshold).toHaveText('DON!! ×1');
    await expect(threshold.locator('.op-kw__x')).toHaveText('×1');
    await shot(page, 'op-detail-don-threshold', THRESHOLD_CAPTURES);
    expect(errors).toEqual([]);
});
