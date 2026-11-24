/*
 * LA VIE, LE DÉBUT DE PARTIE ET LE DÉBUT DE TOUR À L'ÉCRAN (one-piece E6/4.4) — humain (siège 0) contre CPU, les deux
 * listes de démonstration. La graine 3 fait jouer le joueur en premier (le Leader d'Ace a 5 Vies, celui de Luffy 4) ;
 * la graine 7 fait commencer le CPU, si bien que le joueur reçoit son premier début de tour complet au tour 2.
 *
 * Ce que l'écran joue se LIT pendant qu'il le joue : un observateur posé avant le chargement de la page note chaque
 * bannière, chaque indication posée sur un deck, chaque compte de Vie et du score qui change, chaque DON!! qui entre en
 * zone de Coût, chaque carte qui se redresse — dans l'ordre. Le mouvement réduit de la suite rend ces temps courts,
 * l'observateur les voit quand même.
 *
 * Le troisième scénario monte une partie PAR LES ROUTES — le joueur y donne une DON!! à son Leader et attaque avec lui
 * par `POST /action`, l'écran ne sachant pas encore jouer la phase Principale —, jusqu'au début de tour où cette DON!!
 * revient ; le rang d'avant est repris par `POST /rollback`, puis la page s'ouvre et joue ce début de tour elle-même.
 */

import { expect, test } from '@playwright/test';

import { TAG, deckId } from './_game.js';

const ACE = 'Démonstration — Portgas D. Ace, rouge';
const LUFFY = 'Démonstration — Monkey D. Luffy, vert et bleu';
const SHOTS = 'test-results';
const HUMAN = `${TAG}op-turn human`;
const CPU = `${TAG}op-turn cpu`;

/** L'observateur : ce que l'écran a joué, dans l'ordre (`window.__played`). */
function observe() {
    window.__played = [];
    const note = (...entry) => window.__played.push(entry);
    const half = (node) => node.closest?.('[data-half]')?.dataset.half ?? null;
    new MutationObserver((mutations) => {
        for (const m of mutations) {
            const target = m.target.nodeType === 1 ? m.target : m.target.parentElement;
            if (m.type === 'attributes') {
                const was = (m.oldValue ?? '').split(' ').includes('is-rested');
                if (was && !target.classList.contains('is-rested') && target.closest('.op-slot')) {
                    note('ready', half(target), target.dataset.id ?? null);
                }
                continue;
            }
            const counter = target?.closest?.('.op-life__n, .op-score__n');
            if (counter) {
                const kind = counter.classList.contains('op-life__n') ? 'life' : 'score';
                const where = kind === 'life' ? half(counter) : counter.closest('[data-side]')?.dataset.side;
                note(kind, where, counter.textContent.replace(/\s+/g, ''));
                continue;
            }
            m.addedNodes.forEach((node) => {
                if (node.nodeType !== 1) {
                    return;
                }
                if (node.classList.contains('op-banner')) {
                    note('banner', node.textContent);
                } else if (node.classList.contains('op-until')) {
                    note('until', half(node), node.textContent);
                } else if (node.classList.contains('op-don__card')) {
                    note('don', half(node), node.classList.contains('is-rested') ? 'rested' : 'active');
                } else if (node.classList.contains('op-card') && node.closest('[data-hand]')
                    && m.addedNodes.length === 1) {
                    // Une carte à la fois : la pose redessine la main d'un seul coup, elle n'est pas une pioche.
                    note('draw', node.closest('[data-hand]').dataset.hand,
                        node.classList.contains('is-facedown') ? 'back' : 'face');
                }
            });
            m.removedNodes.forEach((node) => {
                if (node.nodeType === 1 && node.classList.contains('op-card__don')) {
                    note('unbadge', half(target), target.closest('.op-card')?.dataset.id ?? null);
                }
            });
        }
    }).observe(document, { subtree: true, childList: true, characterData: true, attributes: true,
        attributeFilter: ['class'], attributeOldValue: true });
}

async function create(page, seed, label) {
    const decks = [await deckId(page, ACE), await deckId(page, LUFFY)];
    const created = await page.request.post('/api/sessions', {
        data: {
            seats: [{ deck: decks[0], controller: 'human', name: HUMAN },
                { deck: decks[1], controller: 'cpu', name: CPU }],
            seed,
            matchId: `${TAG}op-turn ${label}`,
        },
    });
    expect(created.status(), await created.text()).toBe(201);

    return (await created.json()).data.sessionId;
}

async function open(page, id) {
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

/** Ce que l'écran a joué, réduit aux genres demandés, depuis l'entrée qui vérifie `from`. */
function only(entries, kinds, from = () => true) {
    const start = entries.findIndex(from);

    return entries.slice(Math.max(0, start)).filter((entry) => kinds.includes(entry[0]));
}

/** Le plateau tel qu'il est posé, images retirées. */
const posed = (board) => board.evaluate((root) => {
    const copy = root.cloneNode(true);
    copy.querySelectorAll('img').forEach((img) => img.remove());

    return { board: copy.querySelector('.op-bd').innerHTML, log: copy.querySelector('[data-log]').innerHTML,
        rank: root.dataset.sequence };
});

async function untilMain(board, turn) {
    await expect(board.locator('[data-ask] [data-ask-kind="main"]')).toBeVisible({ timeout: 90_000 });
    await expect(board.locator('[data-mid] .op-turn')).toContainText(`Turn ${turn}`);
}

async function expectPosedLikeDirect(page, board) {
    const live = await posed(board);
    await page.reload();
    await expect(board).toHaveAttribute('data-sequence', live.rank);
    await expect(board.locator('[data-ask] [data-ask-kind="main"]')).toBeVisible();
    expect(await posed(board)).toEqual(live);
}

/** Répond aux deux questions de la mise en place à l'écran : premier, puis garder. */
async function firstAndKeep(page, board, { first = true } = {}) {
    if (first) {
        await board.locator('[data-answer="play_first"]').click();
    }
    const look = page.locator('.op-look-veil');
    await expect(look.locator('[data-act="keep"]')).toBeFocused({ timeout: 30_000 });
    await page.keyboard.press('Enter');
    await expect(look).toHaveCount(0);
}

const counter = (board, half, zone) => board.locator(`[data-half="${half}"] [data-zone="${zone}"] .op-zone__n`);
const donCards = (board, half) => board.locator(`[data-half="${half}"] [data-zone="cost"] .op-don__card`);

test('la Vie une carte à la fois, les deux sièges ensemble, le score, « Game start », puis le tour 1 sans pioche', async ({
    page,
}) => {
    const board = await open(page, await create(page, 3, 'life'));
    await firstAndKeep(page, board);
    await untilMain(board, 1);
    await shot(page, 'op-turn-1-main');
    const seen = await played(page);

    // La Vie : « n / Vie » monte carte par carte, les deux sièges ensemble ; 5 pour Ace, 4 pour Luffy.
    const life = only(seen, ['life']);
    expect(life.filter((entry) => entry[1] === 'bottom').map((entry) => entry[2]))
        .toEqual(['1/5', '2/5', '3/5', '4/5', '5/5']);
    expect(life.filter((entry) => entry[1] === 'top').map((entry) => entry[2])).toEqual(['1/4', '2/4', '3/4', '4/4']);
    expect(life.slice(0, 2).map((entry) => entry[1]).sort()).toEqual(['bottom', 'top'], 'la paire part ensemble');
    // Le score se pose à la fin de la Vie, avant la bannière du début de partie.
    const after = only(seen, ['life', 'score', 'banner'], (entry) => entry[0] === 'life');
    const firstScore = after.findIndex((entry) => entry[0] === 'score');
    expect(after.slice(0, firstScore).every((entry) => entry[0] === 'life')).toBe(true);
    expect(after.filter((entry) => entry[0] === 'score').map((entry) => entry.slice(1)))
        .toEqual([['me', '5/5'], ['opp', '4/4']]);
    expect(after[firstScore + 2]).toEqual(['banner', 'Game startTurn 1 · your turn']);

    // Le tour 1 du premier joueur : la Pioche sautée, dite sur son deck ; une DON!! redressée ; rien n'est pioché.
    expect(only(seen, ['until', 'don', 'draw'], (entry) => entry[0] === 'banner' && entry[1].startsWith('Game')))
        .toEqual([['until', 'bottom', 'No draw · first turn'], ['don', 'bottom', 'active']]);
    await expect(board.locator('.op-until')).toHaveCount(0);
    await expect(counter(board, 'bottom', 'deck')).toHaveText('40');
    await expect(counter(board, 'bottom', 'dond')).toHaveText('9');
    await expect(donCards(board, 'bottom')).toHaveCount(1);
    await expect(board.locator('[data-mid] .op-score__row[data-side="me"] .op-score__n')).toHaveText('5/5');
    await expect(board.locator('[data-mid] .op-score__row[data-side="opp"] .op-score__n')).toHaveText('4/4');
    await expect(board.locator('[data-half="bottom"] .op-life > li .op-card')).toHaveCount(5);
    await expect(board.locator('[data-half="top"] .op-life > li .op-card')).toHaveCount(4);
    expect((await logTexts(board)).slice(-3)).toEqual([`${HUMAN} start turn 1`,
        `${HUMAN} do not draw on the first turn`, `${HUMAN} add 1 DON!!`]);

    await expectPosedLikeDirect(page, board);
});

test('le CPU commence : sa Pioche sautée, puis au tour 2 du joueur « Your turn », une pioche de face, deux DON!!', async ({
    page,
}) => {
    const board = await open(page, await create(page, 7, 'second'));
    await firstAndKeep(page, board, { first: false });
    await untilMain(board, 2);
    await shot(page, 'op-turn-2-main');
    const seen = await played(page);

    expect(only(seen, ['until'])).toEqual([['until', 'top', 'No draw · first turn']]);
    const turn2 = only(seen, ['banner', 'draw', 'don', 'until'], (entry) => entry[0] === 'banner'
        && entry[1].startsWith('Turn 2'));
    expect(turn2).toEqual([['banner', 'Turn 2Your turn'], ['draw', 'bottom', 'face'], ['don', 'bottom', 'active'],
        ['don', 'bottom', 'active']]);
    await expect(board.locator('[data-hand="bottom"] > .op-card')).toHaveCount(6);
    await expect(counter(board, 'bottom', 'deck')).toHaveText('39');
    await expect(counter(board, 'bottom', 'dond')).toHaveText('8');
    await expect(donCards(board, 'bottom')).toHaveCount(2);
    expect((await logTexts(board)).slice(-3)).toEqual([`${HUMAN} start turn 2`, `${HUMAN} draw 1 card`,
        `${HUMAN} add 2 DON!!`]);

    await expectPosedLikeDirect(page, board);
});

/**
 * Une réponse du joueur, par les routes : à chaque phase Principale une DON!! donnée, puis une attaque (aucune au
 * premier tour d'un joueur), puis la fin de la phase ; à toute autre question, ne rien faire.
 */
function humanAnswer(actions, gave) {
    const of = (kind) => actions.find((action) => action.kind === kind);
    const order = gave
        ? ['keep_hand', 'declare_attack', 'attack_target', 'end_main_phase']
        : ['keep_hand', 'give_don', 'declare_attack', 'attack_target', 'end_main_phase'];
    const declines = ['no_block', 'no_counter', 'add_to_hand', 'decline_effect', 'decline_cost', 'decline_play',
        'choose_nothing', 'decline_replacement'];
    for (const kind of [...order, ...declines]) {
        if (of(kind)) {
            return of(kind);
        }
    }

    return actions[0];
}

const api = async (page, method, url, data) => {
    const response = await page.request[method](url, data ? { data } : undefined);
    const body = await response.json();
    expect(body.success, JSON.stringify(body.error ?? {})).toBe(true);

    return body.data;
};

/**
 * Le montage : la partie avancée par les routes jusqu'au début de tour du joueur où sa DON!! donnée revient, puis le
 * rang d'avant repris (`POST /rollback`) — la page, ouverte ensuite, joue ce début de tour par `/advance`.
 */
async function untilGivenDonReturns(page, id) {
    const base = `/api/sessions/${id}`;
    let gaveOn = null;
    for (let guard = 0; guard < 400; guard += 1) {
        const { projection } = await api(page, 'get', `${base}/state`);
        if (projection.awaiting && projection.awaiting.seat === 0) {
            const action = humanAnswer(projection.legalActions, gaveOn === projection.state.turn);
            gaveOn = action.kind === 'give_don' ? projection.state.turn : gaveOn;
            await api(page, 'post', `${base}/action`, { seq: projection.sequence, actionId: action.id });
            continue;
        }
        expect(projection.advance, 'la partie avance').toBe(true);
        const next = (await api(page, 'post', `${base}/advance`, { seq: projection.sequence })).projection;
        const moves = next.step?.moves ?? [];
        const returns = moves.some((move) => move.kind === 'don' && move.seat === 0 && move.from === 'given');
        const readies = moves.some((move) => move.kind === 'ready' && move.seat === 0);
        if (moves.some((move) => move.kind === 'turn_start' && move.seat === 0) && returns && readies) {
            await api(page, 'post', `${base}/rollback`, { seq: next.sequence, target: next.sequence - 1 });

            return next.step;
        }
    }
    throw new Error('no turn start where a given DON!! returns and a card readies');
}

test('une DON!! donnée revient épuisée, puis tout se redresse en lot : un début de tour monté par les routes', async ({
    page,
}) => {
    const id = await create(page, 7, 'refresh');
    const step = await untilGivenDonReturns(page, id);
    const ready = step.moves.find((move) => move.kind === 'ready');
    const given = step.moves.find((move) => move.kind === 'don' && move.from === 'given');
    expect(ready?.cards.length, 'une carte épuisée se redresse').toBeGreaterThan(0);

    const board = await open(page, id);
    await untilMain(board, step.moves.find((move) => move.kind === 'turn_start').turn);
    await shot(page, 'op-turn-refresh-main');
    const seen = only(await played(page), ['banner', 'unbadge', 'don', 'ready', 'draw']);

    const back = seen.findIndex((entry) => entry[0] === 'unbadge');
    expect(seen[back]).toEqual(['unbadge', 'bottom', given.card]);
    expect(seen.slice(back + 1, back + 1 + given.count))
        .toEqual(Array.from({ length: given.count }, () => ['don', 'bottom', 'rested']));
    const readied = seen.filter((entry) => entry[0] === 'ready').map((entry) => entry[2]);
    for (const card of ready.cards) {
        expect(readied).toContain(card);
    }
    expect(seen.findIndex((entry) => entry[0] === 'ready')).toBeGreaterThan(back);
    expect(seen.findIndex((entry) => entry[0] === 'draw')).toBeGreaterThan(back);
    await expect(board.locator('[data-half="bottom"] .op-card__don')).toHaveCount(0);
    await expect(board.locator('[data-half="bottom"] [data-zone="lead"] .op-card.is-rested')).toHaveCount(0);
    expect(await logTexts(board)).toContain(`${HUMAN} refresh`);

    await expectPosedLikeDirect(page, board);
});
