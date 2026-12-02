/*
 * FINIR SA PHASE PRINCIPALE ET LA FIN DE TOUR À L'ÉCRAN (one-piece E6/4.5) — humain (siège 0) contre CPU, les deux
 * listes de démonstration. La graine 3 fait jouer le joueur en premier : son tour 1, le tour 2 du CPU, son tour 3.
 *
 * Ce que l'écran joue se LIT pendant qu'il le joue, comme à la 4.4 : un observateur posé avant le chargement de la
 * page note chaque bannière, chaque phase allumée, chaque bouton enfoncé, dans l'ordre.
 *
 * Le second scénario joue chaque tour jusqu'à la fin de la partie, depuis le point `long` de sa partie de fixture —
 * la demande `main` du tour 13 du joueur, quatre tours avant la victoire (task 242 ; ADR 0499 : la seule partie
 * jouée en entier est celle de `session-onepiece-board`) : à chaque tour où une attaque lui est offerte, le
 * joueur en joue une à l'écran (E6/4.10 — le premier attaquant offert, sa première cible servie, au clic, « Attack »),
 * puis passe son tour. Quand le CPU attaque, l'écran pose les demandes
 * `block` et `counter` (E6/4.8) : le scénario clique « Don't block » et « Don't counter » ; la demande `trigger`
 * (E6/4.20), « Don't activate — keep it ». Les demandes d'effet que l'écran pose (E6/4.16 : cibler, ne rien
 * choisir, oui ou non, une option) se répondent À L'ÉCRAN — le refus offert par `Échap`, sinon les cartes surlignées,
 * sinon la première option. Une question que l'écran ne sait pas encore poser (un rangement, 4.17) l'arrête,
 * imprimée telle quelle : le scénario y répond alors PAR LES ROUTES — le refus offert —, puis recharge la page, qui reprend la partie seule (écart au cadrage, fiche 4.5).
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
const HUMAN = `${TAG}op-end human`;
const CPU = `${TAG}op-end cpu`;

/** L'observateur : ce que l'écran a joué, dans l'ordre (`window.__played`). */
function observe() {
    window.__played = [];
    const note = (...entry) => window.__played.push(entry);
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            const target = m.target;
            if (m.type === 'attributes') {
                const was = (m.oldValue ?? '').split(' ');
                if (target.matches?.('.op-phase > li') && target.classList.contains('is-current')
                    && !was.includes('is-current')) {
                    note('phase', [...target.parentElement.children].indexOf(target));
                } else if (target.matches?.('[data-answer]') && target.classList.contains('op-anim-press')
                    && !was.includes('op-anim-press') && !target.dataset.noted) {
                    // `play()` retire puis pose la classe : deux mutations pour un seul enfoncement.
                    target.dataset.noted = '1';
                    note('press', target.dataset.answer);
                }
                continue;
            }
            m.addedNodes.forEach((node) => {
                if (node.nodeType === 1 && node.classList.contains('op-banner')) {
                    note('banner', node.textContent);
                }
                // La comparaison jouée (E6/4.9) : le scénario de fin de partie compte celles que l'écran a montrées.
                if (node.nodeType === 1 && node.matches('.op-clash[data-clash-result]:not([data-held])')) {
                    note('clash', node.classList.contains('is-losing'));
                }
            });
        }
    }).observe(document, { subtree: true, childList: true, attributes: true, attributeFilter: ['class'],
        attributeOldValue: true });
}

/** La page ouverte, ses erreurs de console relevées (`errors`). */
async function open(page, id, errors) {
    page.on('console', (message) => {
        // Une image de carte que le navigateur ne charge pas (la fiche de repli reste, fiche 4.2) n'est pas une
        // erreur de l'écran : la base e2e ne télécharge aucune image.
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

const played = (page) => page.evaluate(() => window.__played);
const logTexts = (board) => board.locator('[data-log] .op-log__what').allTextContents();
const endTurn = (board) => board.locator('[data-ask] [data-ask-kind="main"] [data-answer="end_main_phase"]');

/** La demande `main` du joueur posée, au tour dit, avec son bouton. */
async function untilMain(board, turn) {
    await expect(endTurn(board)).toBeVisible({ timeout: 90_000 });
    await expect(board.locator('[data-mid] .op-turn')).toContainText(`Turn ${turn}`);
}

/** Le plateau tel qu'il est posé, images retirées. */
const posed = (board) => board.evaluate((root) => {
    const copy = root.cloneNode(true);
    copy.querySelectorAll('img').forEach((img) => img.remove());

    return { board: copy.querySelector('.op-bd').innerHTML, log: [...copy.querySelectorAll('[data-log] > li')]
            .map((li) => ({ newturn: li.classList.contains('op-log__newturn'), html: li.innerHTML })),
        ask: copy.querySelector('[data-ask]').innerHTML, rank: root.dataset.sequence };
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

async function firstAndKeep(page, board) {
    await board.locator('[data-answer="play_first"]').click();
    const look = page.locator('.op-look-veil');
    await expect(look.locator('[data-act="keep"]')).toBeFocused({ timeout: 30_000 });
    await page.keyboard.press('Enter');
    await expect(look).toHaveCount(0);
}

test('« End turn » au clic au tour 1, le tour du CPU se déroule, puis la touche F au tour 3', async ({ page }) => {
    const errors = [];
    const { id } = await backTo(page, 'onepiece-end-turn-end-turn', 'end-turn');
    const board = await open(page, id, errors);
    await firstAndKeep(page, board);
    await untilMain(board, 1);
    const first = Number(await board.getAttribute('data-sequence'));

    // La demande `main` : la question, la phase, un seul bouton de réponse — aucune carte n'est une réponse. Les
    // autres boutons sont les activations que le serveur offre (E6/4.18), ni plus ni moins : au tour 1, celle du
    // Leader Ace (OP16-001, `[Activate: Main] [Once Per Turn]`, sans coût, « Up to 1 » — 6.5.4.1, 10.2.2.1, 8.4.4.1).
    // Les mêmes, ni plus ni moins, au menu contextuel de leur carte (E6/4.18.1), dans l'ordre servi.
    const ask = board.locator('[data-ask] [data-ask-kind="main"]');
    await expect(ask.locator('.op-side__q')).toHaveText('Your turn');
    await expect(ask.locator('.op-side__why')).toHaveText('Main Phase.');
    await expect(ask.locator('button:not([data-activate])')).toHaveCount(1);
    const activations = (await api(page, 'get', `/api/sessions/${id}/state`)).projection.legalActions
        .filter((one) => one.kind === 'activate_effect');
    expect(activations.length).toBeGreaterThan(0);
    await expect(ask.locator('button[data-activate]')).toHaveCount(activations.length);
    expect(await ask.locator('button[data-activate]').evaluateAll((all) => all.map((one) => one.dataset.answer)))
        .toEqual(activations.map((one) => one.id));
    const menu = board.locator('[data-card-menu]');
    for (const card of [...new Set(activations.map((one) => one.designates[0]))]) {
        await board.locator(`[data-half="bottom"] .op-card[data-id="${card}"]`).click({ button: 'right' });
        expect(await menu.locator('[data-menu-answer]').evaluateAll((all) => all.map((one) => one.dataset.menuAnswer)))
            .toEqual(activations.filter((one) => one.designates[0] === card).map((one) => one.id));
        await page.keyboard.press('Escape');
        await expect(menu).toHaveCount(0);
    }
    await expect(endTurn(board)).toHaveText('End turn F');
    await shot(page, 'op-end-main');

    await endTurn(board).click();
    // Pendant le tour du CPU, la Demande dit que l'adversaire joue.
    await expect(board.locator('[data-ask] .op-side__ask.is-theirs .op-side__q'))
        .toHaveText("Opponent's turn", { timeout: 60_000 });
    await shot(page, 'op-end-opponent-turn');
    await untilMain(board, 3);

    const seen = await played(page);
    const pressed = seen.findIndex((entry) => entry[0] === 'press' && entry[1] === 'end_main_phase');
    expect(pressed).toBeGreaterThan(-1);
    // Le bouton enfoncé, la phase de Fin s'allume, puis la bannière du tour du CPU.
    const after = seen.slice(pressed + 1);
    expect(after[0]).toEqual(['phase', 4]);
    expect(after.find((entry) => entry[0] === 'banner')).toEqual(['banner', "Turn 2Opponent's turn"]);
    expect(after.filter((entry) => entry[0] === 'banner').map((entry) => entry[1]))
        .toEqual(["Turn 2Opponent's turn", 'Turn 3Your turn']);
    const logs = await logTexts(board);
    expect(logs).toContain(`${CPU} end the turn`);
    expect(logs).toContain(`${HUMAN} start turn 3`);

    // Rechargée au même rang, la page pose le même plateau : l'état posé après animation égale le rendu direct.
    const live = await posed(board);
    await page.reload();
    await expect(board).toHaveAttribute('data-sequence', live.rank);
    await expect(endTurn(board)).toBeVisible();
    expectReloadedLike(await posed(board), live);

    // Au tour 3, la touche F.
    const rank = Number(live.rank);
    await page.keyboard.press('f');
    await expect.poll(async () => Number(await board.getAttribute('data-sequence'))).toBeGreaterThan(rank);
    await expect.poll(async () => (await logTexts(board)).includes(`${HUMAN} end the turn`), { timeout: 30_000 })
        .toBe(true);
    expect((await played(page)).filter((entry) => entry[0] === 'press'))
        .toEqual([['press', 'end_main_phase']], 'la touche F enfonce le bouton');
    expect(errors).toEqual([]);

    // Les pas servis du tour 1 au tour 3, relevés pour la fiche : rang, genre, siège, mouvements.
    for (let sequence = first + 1; sequence <= rank + 1; sequence += 1) {
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state?sequence=${sequence}`);
        const step = projection.step;
        const moves = step.moves.map((move) => move.kind + (move.phase ? ` ${move.phase}` : '')
            + (move.turn ? ` ${move.turn}` : '') + (move.cards?.length ? ` [${move.cards.join(' ')}]` : ''));
        console.log(`#${sequence} ${step.kind} seat=${step.seat}${step.partial ? ' partial' : ''} : ${moves.join(', ')}`);
    }
});

/** Le refus offert à une question que l'écran ne sait pas encore poser. */
const DECLINES = ['no_block', 'no_counter', 'decline_effect', 'add_to_hand', 'decline_cost', 'decline_play',
    'choose_nothing', 'decline_replacement'];

/** Une réponse sans action énumérée (un rangement, 4.17) : les premières candidates de l'arrangement servi. */
function arrangedOf(projection) {
    const one = projection.arrangements[0];
    const ids = one.candidates.slice(0, one.sizes[0]).join(',');

    return { kind: one.kind, id: `${one.kind}:${ids}${one.sides ? '=0' : ''}` };
}

/**
 * Une demande d'effet posée à l'écran (E6/4.16) : la modale des options, la touche `1` ; un refus offert (« Choose
 * nothing », « No », « Don't replace »), `Échap` ; sinon les candidates surlignées cliquées jusqu'à une réponse, puis
 * `Entrée` pour une désignation de plusieurs. Rend le genre de la réponse donnée.
 */
async function answerRequest(page, board) {
    if (await board.locator('.op-veil[data-request]').isVisible()) {
        await page.keyboard.press('1');

        return 'option';
    }
    const refusal = board.locator('[data-ask] [data-answer][data-key="escape"]');
    if (await refusal.count() > 0) {
        const kind = await refusal.first().getAttribute('data-answer');
        await page.keyboard.press('Escape');

        return kind;
    }
    const yes = board.locator('[data-ask] [data-ask-kind="choice"] [data-answer][data-key="enter"]');
    if (await yes.count() > 0) {
        await page.keyboard.press('Enter');

        return 'apply';
    }
    const confirm = board.locator('[data-ask] [data-request-confirm]');
    const cards = board.locator('.op-card.fx-select');
    if (await confirm.count() === 0) {
        await cards.first().click();

        return 'choose_target';
    }
    for (let i = 0; i < await cards.count() && !(await confirm.getAttribute('data-answer')); i += 1) {
        await cards.nth(i).click();
    }
    await page.keyboard.press('Enter');

    return 'choose_target_n';
}

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

test('depuis son tour 13, le joueur passe chaque tour jusqu’à la fin de la partie : l’écran s’arrête sur « Game over »', async ({
    page,
}) => {
    test.setTimeout(3_600_000);
    const started = Date.now();
    const errors = [];
    const { id, from } = await backTo(page, 'onepiece-end-turn-long', 'long');
    const board = await open(page, id, errors);
    const over = board.locator('[data-ask] [data-ask-kind="outcome"]');
    // Une question au joueur que l'écran imprime sans la poser (« Your decision: counter ») : la page s'est arrêtée.
    const stopped = board.locator('[data-ask] .op-side__ask:not(.is-theirs):not([data-ask-kind="main"])'
        + ':not([data-ask-kind="mulligan"]):not([data-ask-kind="first_or_second"]):not([data-ask-kind="block"])'
        + ':not([data-ask-kind="counter"]):not([data-ask-kind="attack"]):not([data-ask-kind="trigger"])');
    // Les deux demandes du joueur attaqué, posées par l'écran (E6/4.8), et la demande `trigger` (E6/4.20) : leur refus
    // — « Don't block », « Don't counter », « Don't activate — keep it » — se donne par `Échap` (ADR 0434, E6/4.30).
    const refuse = board.locator('[data-ask] [data-ask-kind="block"] [data-answer="no_block"],'
        + ' [data-ask] [data-ask-kind="counter"] [data-answer="no_counter"],'
        + ' [data-ask] [data-ask-kind="trigger"] [data-answer^="add_to_hand:"]');
    const answered = [];
    const clicked = [];
    let presses = 0;
    let compared = 0;
    // Les attaques du joueur (E6/4.10) : le tour, l'attaquant et sa cible ; et les tours où une attaque était offerte.
    const attacks = [];
    const offeredTurns = new Set();
    // Les demandes d'effet que l'écran pose (E6/4.16) : leur refus à l'écran, sinon leur première réponse.
    const posedRequest = board.locator('[data-ask] [data-ask-kind="target"] [data-request-by],'
        + ' [data-ask] [data-ask-kind="choice"] [data-answer], .op-veil[data-request]');
    const onScreen = [];
    for (let guard = 0; guard < 600; guard += 1) {
        await expect(over.or(endTurn(board)).or(stopped).or(refuse).first()).toBeVisible({ timeout: 180_000 });
        if (await over.isVisible()) {
            break;
        }
        if (await posedRequest.first().isVisible()) {
            const rank = Number(await board.getAttribute('data-sequence'));
            onScreen.push(await answerRequest(page, board));
            await expect.poll(async () => Number(await board.getAttribute('data-sequence')), { timeout: 60_000 })
                .toBeGreaterThan(rank);
            continue;
        }
        if (await refuse.first().isVisible()) {
            const rank = Number(await board.getAttribute('data-sequence'));
            const kind = await refuse.first().getAttribute('data-answer');
            await page.keyboard.press('Escape');
            clicked.push(kind);
            await expect.poll(async () => Number(await board.getAttribute('data-sequence')), { timeout: 60_000 })
                .toBeGreaterThan(rank);
            continue;
        }
        if (await endTurn(board).isVisible()) {
            const rank = Number(await board.getAttribute('data-sequence'));
            const { projection: now } = await api(page, 'get', `/api/sessions/${id}/state`);
            const offer = now.sequence === rank && now.awaiting?.kind === 'main'
                ? now.legalActions.find((one) => one.kind === 'declare_attack' && one.targets?.length > 0) : null;
            if (offer) {
                offeredTurns.add(now.state.turn);
            }
            if (offer && !attacks.some((one) => one.turn === now.state.turn)) {
                // Une attaque à l'écran : l'attaquant, sa première cible servie, puis « Attack ».
                const [attacker] = offer.designates;
                const [target] = offer.targets;
                attacks.push({ turn: now.state.turn, attacker, target });
                const from = board.locator(`[data-half="bottom"] .op-card[data-id="${attacker}"]`);
                const to = board.locator(`[data-half="top"] .op-card[data-id="${target}"]`);
                await expect(from).toHaveClass(/fx-select/);
                await from.click();
                await expect(to).toHaveClass(/fx-drop/);
                await to.click();
                await board.locator('[data-ask] [data-ask-kind="attack"] [data-attack="go"]').click();
                await expect.poll(async () => Number(await board.getAttribute('data-sequence')), { timeout: 60_000 })
                    .toBeGreaterThan(rank);
                continue;
            }
            await page.keyboard.press('f');
            presses += 1;
            await expect.poll(async () => Number(await board.getAttribute('data-sequence')), { timeout: 60_000 })
                .toBeGreaterThan(rank);
            continue;
        }
        // Une question que l'écran ne pose pas encore : son refus, par les routes, puis la page rechargée.
        const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
        if (projection.awaiting?.seat !== 0) {
            continue;
        }
        const action = DECLINES.map((kind) => projection.legalActions.find((one) => one.kind === kind))
            .find(Boolean) ?? projection.legalActions[0] ?? arrangedOf(projection);
        answered.push(`${projection.awaiting.kind}→${action.kind}`);
        await api(page, 'post', `/api/sessions/${id}/action`, { seq: projection.sequence, actionId: action.id });
        compared += (await played(page)).filter((entry) => entry[0] === 'clash').length;
        await page.reload();
    }
    await expect(over).toBeVisible();
    await expect(over.locator('.op-side__q')).toHaveText('Game over.');
    await shot(page, 'op-end-game-over');
    const { projection } = await api(page, 'get', `/api/sessions/${id}/state`);
    // La fin à l'écran (E6/4.22) : la bannière qui reste dit le résultat et la cause servie ; le coup final frappe le
    // Leader battu (« KO! ») et la demi-page perdante porte sa marque.
    const { result, winner, causes } = projection.outcome;
    expect(result).toBe('victory');
    const loser = 1 - winner;
    const banner = board.locator('.op-bd > .op-banner--end');
    const SENTENCES = {
        no_life: ['The opposing Leader took damage with no Life card', 'Your Leader took damage with no Life card'],
        deck_out: ['Deck out: your opponent could not draw', 'Deck out: you could not draw'],
    };
    const [wonText, lostText] = SENTENCES[causes[loser]];
    await expect(banner).toHaveText(winner === 0 ? `Victory${wonText}` : `Defeat${lostText}`);
    await expect(banner).toHaveClass(winner === 0 ? /is-victory/ : /is-defeat/);
    const losing = board.locator(`[data-half="${loser === 0 ? 'bottom' : 'top'}"]`);
    await expect(losing).toHaveClass(/is-out/);
    await expect(losing.locator('.op-bp__end small')).toHaveCount(1);
    await expect(losing.locator('[data-zone="lead"] .op-ko')).toHaveCount(causes[loser] === 'no_life' ? 1 : 0);
    compared += (await played(page)).filter((entry) => entry[0] === 'clash').length;
    // Les rangs qui ont servi une comparaison (E6/4.9), relus par les routes : l'écran a dû les jouer tous.
    const served = { clash: 0, failed: 0, life: 0, ko: 0 };
    for (let sequence = from + 1; sequence <= projection.sequence; sequence += 1) {
        const moves = (await api(page, 'get', `/api/sessions/${id}/state?sequence=${sequence}`)).projection.step?.moves
            ?? [];
        const clash = moves.find((move) => move.kind === 'clash');
        served.clash += clash ? 1 : 0;
        served.failed += clash?.won === false ? 1 : 0;
        served.life += moves.filter((move) => move.kind === 'move' && move.from?.zone === 'life').length;
        served.ko += clash ? moves.filter((move) => move.kind === 'move' && move.from?.zone === 'character'
            && move.to?.zone === 'trash').length : 0;
    }
    const seconds = Math.round((Date.now() - started) / 1000);
    console.log(`partie #${id} : tour ${projection.state.turn}, issue ${JSON.stringify(projection.outcome)}, `
        + `${presses} « End turn », ${clicked.length} refus cliqués (${clicked.filter((k) => k === 'no_block').length}`
        + ` no_block, ${clicked.filter((k) => k === 'no_counter').length} no_counter), ${answered.length} réponses par`
        + ` les routes (${answered.join(', ')}), ${onScreen.length} demandes d'effet à l'écran`
        + ` (${onScreen.join(', ')}), ${compared} comparaisons jouées à l'écran pour ${served.clash}`
        + ` servies (${served.failed} ratées, ${served.life} cartes de Vie prises, ${served.ko} K.O.), `
        + `${attacks.length} attaques du joueur sur ${offeredTurns.size} tours où elle était offerte, ${seconds} s`);
    expect(attacks.length, 'une attaque du joueur par tour où elle est offerte').toBe(offeredTurns.size);
    expect(attacks.length).toBeGreaterThan(0);
    expect(compared, 'chaque comparaison servie jouée à l’écran').toBe(served.clash);
    expect(answered.filter((one) => /^(block|counter|trigger)→/.test(one)), 'l’écran pose block, counter et trigger')
        .toEqual([]);
    // Une demande d'effet ne passe plus par les routes que si l'écran ne la pose pas (un rangement, 4.17) (E6/4.16).
    expect(answered.filter((one) => /^(target|choice)→(?!place_in_order|resolve_first)/.test(one)),
        'l’écran pose cibler, ne rien choisir, oui ou non, une option').toEqual([]);
    expect(projection.outcome).not.toBeNull();
    expect(errors).toEqual([]);
});
