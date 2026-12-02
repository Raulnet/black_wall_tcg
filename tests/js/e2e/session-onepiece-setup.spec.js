/*
 * LA MISE EN PLACE ET LE MULLIGAN À L'ÉCRAN (one-piece E6/4.3) — humain (siège 0) contre CPU, les deux listes de
 * démonstration. La graine 3 fait désigner le joueur par le tirage ; la graine 7 désigne le CPU (sondé le 2026-11-24).
 *
 * L'écran JOUE : il avance la partie par `POST /advance`, anime chaque pas (`projection.step`), écrit le journal
 * (`projection.journal`), pose « premier ou second » dans la Demande et le mulligan dans la fenêtre `OpLook`, et envoie
 * la réponse par `POST /action`. Il s'arrête quand la partie attend le joueur d'une question qu'il ne sait pas encore
 * poser (la phase Principale du tour 1).
 *
 * Le plateau posé après les animations est comparé au rendu direct du même rang (la page rechargée) : c'est ce qui
 * tient « une animation finie laisse le DOM égal au rendu de la 4.2 ».
 *
 * Les deux captures (`test-results/op-setup-*.png`) sont celles que la fiche dépose pour être comparées à l'épreuve
 * `op-anim-kit.html`, séquence B12.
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
const LOOK_CAPTURES = '../../docs/tasks/one-piece/E6-plateau/4.36.1-captures';
const HUMAN = `${TAG}op-setup human`;
const CPU = `${TAG}op-setup cpu`;

/** La partie de fixture de chaque scénario : son ouverture, relevée sur la partie à graine que le scénario jouait. */
const OPENINGS = { keep: 'onepiece-setup-keep', 'look 1280': 'onepiece-setup-look-1280',
    'look 1440': 'onepiece-setup-look-1440', 'look 1920': 'onepiece-setup-look-1920', redraw: 'onepiece-setup-redraw',
    keyboard: 'onepiece-setup-keyboard', stale: 'onepiece-setup-stale', 'cpu-first': 'onepiece-setup-cpu-first',
    replay: 'onepiece-setup-replay' };

/**
 * L'ouverture de la partie de fixture du scénario `label` (la mise en place à jouer), sa page ouverte ; `from` est le rang
 * d'où la partie reprend, 0 sur une copie neuve, un rang plus loin sur une copie déjà rejouée (`_fixture.js`).
 */
async function open(page, label) {
    const { id, from } = await backTo(page, OPENINGS[label], label.replace(' ', '-'));
    await page.goto(`/sessions/${id}`);

    return { id, from, board: page.locator('[data-op-board]') };
}

async function shot(page, name) {
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await page.screenshot({ path: `${SHOTS}/${name}.png` });
}

const handIds = (board) => board.locator('[data-hand="bottom"] > .op-card')
    .evaluateAll((cards) => cards.map((card) => card.dataset.id));

const logTexts = (board) => board.locator('[data-log] .op-log__what').allTextContents();

/** Le plateau tel qu'il est posé, images retirées (une image en erreur s'efface quand elle échoue, à son heure). */
const posed = (board) => board.evaluate((root) => {
    const copy = root.cloneNode(true);
    copy.querySelectorAll('img').forEach((img) => img.remove());

    return {
        board: copy.querySelector('.op-bd').innerHTML,
        log: [...copy.querySelectorAll('[data-log] > li')]
            .map((li) => ({ newturn: li.classList.contains('op-log__newturn'), html: li.innerHTML })),
        rank: root.dataset.sequence,
    };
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

/** Joue le début : les mélanges, la bannière du tirage, « premier ». */
async function untilMulligan(page, board, { keyboard = false, capture = false } = {}) {
    await expect(board.locator('[data-zone="deck"] .op-pile.op-anim-shuffle')).toHaveCount(2);
    await expect(board.locator('.op-banner')).toContainText('You win the draw');

    const ask = board.locator('[data-ask] .op-side__ask[data-ask-kind="first_or_second"]');
    await expect(ask).toBeVisible();
    await expect(ask.locator('.op-side__q')).toHaveText('Play first or second?');
    await expect(ask.locator('[data-answer]')).toHaveCount(2);
    if (capture) {
        await shot(page, 'op-setup-first-or-second');
    }
    if (keyboard) {
        await page.keyboard.press('1');
    } else {
        await ask.locator('[data-answer="play_first"]').click();
    }
    await expect(board.locator('.op-banner')).toContainText('You play first');

    const look = page.locator('.op-look-veil');
    await expect(look).toBeVisible();
    await expect(look.locator('.op-look__item .op-card')).toHaveCount(5);
    // La fenêtre n'écoute ses boutons qu'une fois ses cartes posées (`op-look.js`, qui ne s'édite pas) : elle le dit
    // en donnant le focus à « Keep ».
    await expect(look.locator('[data-act="keep"]')).toBeFocused();
    await expect(board.locator('[data-ask] .op-side__ask[data-ask-kind="mulligan"] .op-side__q'))
        .toHaveText('Keep this hand?');
    await expect.poll(() => logTexts(board)).toEqual(['Both decks are shuffled', `${HUMAN} win the draw`,
        `${HUMAN} play first`, `${HUMAN} draw 5 cards`, `${CPU} draw 5 cards`]);

    return look;
}

/** La partie arrêtée là où l'écran ne sait plus poser la question : la phase Principale du joueur. */
async function untilMain(board, turn = 1) {
    await expect(board.locator('[data-ask] [data-ask-kind="main"]')).toBeVisible({ timeout: 60_000 });
    await expect(board.locator('[data-mid] .op-turn')).toContainText(`Turn ${turn}`);
}

async function expectPosedLikeDirect(page, board) {
    const live = await posed(board);
    await page.reload();
    await expect(board).toHaveAttribute('data-sequence', live.rank);
    await expect(board.locator('[data-ask] [data-ask-kind="main"]')).toBeVisible();
    expectReloadedLike(await posed(board), live);
}

test('premier ou second, puis garder : les mélanges, la main de départ, le journal, l’état posé égal au rendu direct', async ({
    page,
}) => {
    const { board } = await open(page, 'keep');
    const look = await untilMulligan(page, board, { capture: true });
    await shot(page, 'op-setup-mulligan');
    const kept = await look.locator('.op-look__item .op-card').evaluateAll((cards) => cards.map((c) => c.dataset.id));

    await look.locator('[data-act="keep"]').click();
    await expect(look).toHaveCount(0);
    await untilMain(board);
    expect(await handIds(board)).toEqual(kept);

    // La plus récente en bas : les six dernières, du mulligan adverse au début du premier tour (E5/4.8 : la Pioche
    // sautée et la DON!! du premier tour écrivent leur ligne). Le journal garde les précédentes (E6/4.6.2).
    expect((await logTexts(board)).slice(-6)).toEqual([`${CPU} mulligan`, `${HUMAN} place 5 Life cards`,
        `${CPU} place 4 Life cards`, `${HUMAN} start turn 1`, `${HUMAN} do not draw on the first turn`,
        `${HUMAN} add 1 DON!!`]);
    await expect(board.locator('[data-log] .op-log__turn').last()).toHaveText('T1');
    await expect(board.locator('[data-log] .op-log__turn').first()).toHaveText('—');

    await expectPosedLikeDirect(page, board);
});

/*
 * La fenêtre du mulligan agrandie (E6/4.34), sa carte bornée (E6/4.36.1, ADR 0460) : aux trois tailles d'écran de la
 * fiche, les cinq cartes sur UNE rangée, centrées dans la fenêtre, la fenêtre dans la colonne du plateau, son pied
 * visible. La hauteur de la carte est celle MESURÉE à chaque taille : 211,7 px à 1 280 × 720 (la largeur de la colonne
 * la tient sous la borne), 224 px — la borne, la carte agrandie du panneau — à 1 440 × 900 et 1 920 × 1 080, contre
 * 253,7 et 362,9 avant la borne. Une capture par taille dans `4.36.1-captures/`.
 */
const MULLIGAN_CARD = { 1280: 211.7, 1440: 224, 1920: 224 };
for (const [width, height] of [[1280, 720], [1440, 900], [1920, 1080]]) {
    test(`le mulligan à ${width} × ${height} : cinq cartes lisibles sur une rangée, la fenêtre dans la colonne`, async ({
        page,
    }) => {
        await page.setViewportSize({ width, height });
        const { board } = await open(page, `look ${width}`);
        const look = await untilMulligan(page, board);
        const m = await page.evaluate(() => {
            const box = (node) => node.getBoundingClientRect();
            const cards = [...document.querySelectorAll('.op-look__item .op-card')].map(box);
            return { cards: cards.map((c) => ({ top: Math.round(c.top), height: c.height, left: c.left,
                right: c.right })),
                row: box(document.querySelector('.op-look__zone[data-zone="mulligan"] .op-look__row')),
                table: box(document.querySelector('.op-table')),
                modal: box(document.querySelector('.op-modal--look')),
                foot: box(document.querySelector('.op-modal--look .op-modal__foot')) };
        });
        expect(m.cards).toHaveLength(5);
        expect(new Set(m.cards.map((c) => c.top)).size, 'une seule rangée').toBe(1);
        m.cards.forEach((c) => expect(c.height).toBeCloseTo(MULLIGAN_CARD[width], 0));
        m.cards.forEach((c) => expect(c.height).toBeLessThanOrEqual(224.5));
        // Centrées : autant de place à gauche de la première qu'à droite de la dernière, au pixel près.
        const [first, last] = [m.cards[0], m.cards[m.cards.length - 1]];
        expect(Math.abs((first.left - m.row.left) - (m.row.right - last.right))).toBeLessThanOrEqual(1.5);
        expect(m.modal.left).toBeGreaterThanOrEqual(m.table.left);
        expect(m.modal.right).toBeLessThanOrEqual(m.table.right);
        expect(m.foot.bottom).toBeLessThanOrEqual(m.table.bottom);
        await expect(look.locator('[data-act="redraw"]')).toBeInViewport();
        await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
        await page.screenshot({ path: `${LOOK_CAPTURES}/op-mulligan-${width}x${height}.png` });
    });
}

test('repiocher : cinq cartes nouvelles, le deck à 45, puis la Vie', async ({ page }) => {
    const { board, from } = await open(page, 'redraw');
    const look = await untilMulligan(page, board);
    const before = await look.locator('.op-look__item .op-card').evaluateAll((cards) => cards.map((c) => c.dataset.id));

    await look.locator('[data-act="redraw"]').click();
    await expect(board).toHaveAttribute('data-sequence', String(from + 4));
    const deck = board.locator('[data-half="bottom"] [data-zone="deck"] .op-zone__n');
    await expect(deck).toHaveText('45');
    const after = await handIds(board);
    expect(after).toHaveLength(5);
    expect(after.filter((id) => before.includes(id)).length).toBeLessThan(5);
    await expect.poll(() => logTexts(board)).toContain(`${HUMAN} mulligan`);

    await untilMain(board);
    await expect(deck).toHaveText('40');
});

test('au clavier seul : la touche 1 pour jouer en premier, Entrée pour garder', async ({ page }) => {
    const { board } = await open(page, 'keyboard');
    const look = await untilMulligan(page, board, { keyboard: true });
    await expect(look.locator('[data-act="keep"]')).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(look).toHaveCount(0);
    await untilMain(board);
    await expect.poll(() => logTexts(board)).toContain(`${HUMAN} start turn 1`);
});

test('un refus rendu : une réponse envoyée à un rang périmé (409), le message du serveur, l’état relu', async ({
    page,
}) => {
    const { board, from } = await open(page, 'stale');
    const ask = board.locator('[data-ask] .op-side__ask[data-ask-kind="first_or_second"]');
    await expect(ask).toBeVisible();
    let rewritten = false;
    await page.route('**/action', async (route) => {
        const payload = route.request().postDataJSON();
        rewritten = true;
        await route.continue({ postData: JSON.stringify({ ...payload, seq: payload.seq - 1 }) });
    });
    await ask.locator('[data-answer="play_first"]').click();
    await expect(board.locator('.op-bulle[role="alert"]')).toHaveText(`This game is at sequence ${from + 1}, not ${from}.`);
    expect(rewritten).toBe(true);
    await page.unroute('**/action');
    await expect(board.locator('.op-bulle')).toHaveCount(0);

    // L'état relu repose la même question ; la bonne réponse passe.
    await expect(board.locator('[data-ask] .op-side__ask[data-ask-kind="first_or_second"]')).toBeVisible();
    await board.locator('[data-answer="play_first"]').click();
    await expect(page.locator('.op-look-veil')).toBeVisible();
});

test('le tirage désigne le CPU : l’adversaire décide, puis le mulligan du joueur', async ({ page }) => {
    const { board } = await open(page, 'cpu-first');
    await expect(board.locator('.op-banner')).toContainText('Your opponent wins the draw');
    await expect(board.locator('[data-ask] [data-ask-kind="opponent"]')).toBeVisible();
    await expect(board.locator('.op-banner')).toContainText('You play second');
    const look = page.locator('.op-look-veil');
    await expect(look.locator('[data-act="keep"]')).toBeFocused({ timeout: 30_000 });
    await page.keyboard.press('r');
    await expect(look).toHaveCount(0);
    await untilMain(board, 2); // le CPU, premier, a joué tout son tour 1
});

test('relire un ancien rang ne joue rien et n’envoie rien', async ({ page }) => {
    const { id, from, board } = await open(page, 'replay');
    await expect(board.locator('[data-ask] .op-side__ask[data-ask-kind="first_or_second"]')).toBeVisible();
    const sent = [];
    page.on('request', (request) => {
        if (request.method() === 'POST') {
            sent.push(request.url());
        }
    });
    await page.goto(`/sessions/${id}?sequence=${from}`);
    await expect(board).toHaveAttribute('data-sequence', String(from));
    await expect(board.locator('[data-ask] .op-side__why')).toContainText('Read-only');
    await page.waitForTimeout(1500);
    await expect(board.locator('.op-banner, .op-anim-shuffle')).toHaveCount(0);
    expect(sent).toEqual([]);
});
