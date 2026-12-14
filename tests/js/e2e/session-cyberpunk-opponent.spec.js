/*
 * LE TOUR DE L'ADVERSAIRE (cyberpunk E9/5.21, ADR 0739, 0782, 0789, 0800). Un point d'une partie de fixture, UN passage de
 * tour par scénario : `pass` de `cyberpunk-board` (fiche E9/4.1), la demande `main_phase` au siège 0 ; le joueur passe
 * (`P`), puis le lecteur de pas peint seul la fin de son tour, le tour entier du CPU et le début du sien, jusqu'à la
 * demande `roll_in` au siège 0.
 *
 * Chaque pas peint est relevé dans la page, au moment où son geste est nommé (`data-gesture`) : son rang, le siège du
 * tour servi (`state.activeSeat` relu par `/state` après coup), la barre « L'adversaire joue » dans la Demande et si
 * elle est encore masquée (`cp-landing`, le temps du geste du pas), la vitesse que la couche lit (`--ca-speed`) et
 * la tenue du kit (`--ca-t-hold`), son rang d'arrivée. Aucune assertion ne dépend du nombre de pas d'un tour ni de leur
 * nom : seulement du siège du tour servi, de la demande servie et de la présence d'un geste.
 *
 * E9/5.21.1 — AUCUNE DURÉE N'EST MESURÉE. La tenue se lit là où l'écran la décide : `cp:rest`, que le module de cadence
 * annonce sur le plateau avec sa valeur (`board-gesture-wait.js`), et le minuteur que le lecteur de pas pose aussitôt
 * pour la jouer, que le test reconnaît (le premier `setTimeout` de cette valeur dans la même tâche) et suit : tiré à son
 * terme (`fired`), annulé par `skip()` (`cut`), ou GELÉ par le test (`window.cpFreezeRest`), qui ne le laisse alors
 * jamais tirer de lui-même. Les assertions portent sur des valeurs et un ordre, jamais sur un temps écoulé.
 *
 * Trois scénarios : la barre, la vitesse (celle du joueur, ADR 0800) et la tenue jouée jusqu'au bout avant le pas
 * suivant ; le mouvement réduit, où aucune tenue n'est décidée ; le clic sur le plateau qui coupe une tenue gelée.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 60000 };
const FOLDER = '5.21-captures';

async function served(page, id, sequence = null) {
    const query = sequence === null ? '' : `?sequence=${sequence}`;
    const response = await page.request.get(`/api/sessions/${id}/state${query}`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

/**
 * Le relevé posé avant le premier script de la page : chaque pas peint (`cpPaced`), chaque tenue décidée (`cpRests`,
 * par `cp:rest`) et le minuteur qui la joue, tous rangés dans UN ordre d'arrivée (`cpOrder`). `freeze` gèle les
 * minuteurs des tenues : seul `skip()` (le clic) les termine.
 */
function recorder(freeze) {
    window.cpPaced = [];
    window.cpRests = [];
    window.cpOrder = 0;
    window.cpFreezeRest = freeze;
    const realSet = window.setTimeout.bind(window);
    const realClear = window.clearTimeout.bind(window);
    let armed = null;
    let frozen = -1;
    // Le lecteur de pas pose le minuteur de la tenue dans la MÊME tâche que `cp:rest`, avant toute micro-tâche : le
    // premier `setTimeout` de cette valeur est le sien.
    window.setTimeout = function (fn, delay, ...args) {
        if (armed === null || typeof fn !== 'function' || Number(delay) !== armed.ms) {
            return realSet(fn, delay, ...args);
        }
        const rest = armed;
        armed = null;
        rest.end = 'pending';
        if (window.cpFreezeRest) {
            rest.id = frozen;
            frozen -= 1;

            return rest.id;
        }
        rest.id = realSet(() => {
            rest.end = 'fired';
            window.cpOrder += 1;
            rest.endAt = window.cpOrder;
            fn(...args);
        }, delay);

        return rest.id;
    };
    window.clearTimeout = function (id) {
        const rest = window.cpRests.find((one) => one.id === id && one.end === 'pending');
        if (rest) {
            rest.end = 'cut';
            window.cpOrder += 1;
            rest.endAt = window.cpOrder;
        }
        if (typeof id === 'number' && id < 0) {
            return undefined;
        }

        return realClear(id);
    };
    document.addEventListener('DOMContentLoaded', () => {
        const el = document.querySelector('[data-cyberpunk-board]');
        el.addEventListener('cp:rest', (event) => {
            window.cpOrder += 1;
            const rest = { seq: Number(el.dataset.sequence), ms: event.detail.ms, at: window.cpOrder, end: null,
                endAt: null, id: null };
            window.cpRests.push(rest);
            if (rest.ms > 0) {
                armed = rest;
                queueMicrotask(() => {
                    if (armed === rest) {
                        armed = null;
                    }
                });
            }
        });
        new MutationObserver(() => {
            const bar = el.querySelector('[data-ask] .ca-wait[data-wait="opponent"]');
            window.cpOrder += 1;
            window.cpPaced.push({ seq: Number(el.dataset.sequence), gesture: el.dataset.gesture ?? '',
                speed: getComputedStyle(el).getPropertyValue('--ca-speed').trim(),
                hold: getComputedStyle(el).getPropertyValue('--ca-t-hold').trim(), bar: bar !== null,
                landing: bar?.classList.contains('cp-landing') ?? false,
                text: bar?.querySelector('.ca-wait__t')?.textContent ?? null, at: window.cpOrder });
        }).observe(el, { attributes: true, attributeFilter: ['data-gesture'] });
    });
}

/** Ouvre le point, le relevé posé avant le premier script de la page. */
async function open(page, options = {}) {
    if (options.reduced) {
        await page.emulateMedia({ reducedMotion: 'reduce' });
    }
    const id = await openPoint(page, 'cyberpunk-board', 'pass');
    const start = await served(page, id);
    await page.addInitScript(recorder, options.freeze === true);
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, start, board };
}

/** Le tour servi à un rang : son joueur, le siège à qui une demande est posée. */
async function turnAt(page, id, one) {
    const projection = (await served(page, id, one.seq)).projection;
    one.active = projection.activeSeat;
    one.asked = projection.awaiting?.seat ?? null;
}

/**
 * Passe le tour par sa touche, puis attend la demande `roll_in` au siège 0 ; rend les pas relevés et les tenues
 * décidées, chacun avec le tour servi à son rang.
 */
async function passAndRead(page, id, board, during = null) {
    await page.locator('body').click({ position: { x: 2, y: 2 } });
    await page.keyboard.press('Space');
    if (during) {
        await during();
    }
    await expect(board.locator('[data-ask-kind]')).toHaveAttribute('data-ask-kind', 'roll_in', READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    const { paced, rests } = await page.evaluate(() => ({ paced: window.cpPaced,
        rests: window.cpRests.map(({ seq, ms, at, end, endAt }) => ({ seq, ms, at, end, endAt })) }));
    for (const one of [...paced, ...rests]) {
        await turnAt(page, id, one);
    }

    return { paced, rests };
}

/** Le tour du CPU servi : le siège 1 au tour, aucune demande au siège 0. */
const theirTurn = (one) => one.active === 1 && one.asked !== 0;
const cpu = (paced) => paced.filter(theirTurn);
const mine = (paced) => paced.filter((one) => !theirTurn(one));

/** La tenue du kit à la vitesse en vigueur, en millisecondes, lue sur le plateau. */
function holdMs(one) {
    const value = one.hold.endsWith('ms') ? parseFloat(one.hold) : parseFloat(one.hold) * 1000;

    return value * Math.max(Number(one.speed || '1'), 1);
}

/** Chaque tenue décidée l'est sur un pas du tour du CPU dont aucun geste n'a été nommé. */
function expectRestsOnQuietCpuSteps(paced, rests) {
    for (const rest of rests) {
        expect(theirTurn(rest), `rang ${rest.seq} : une tenue hors du tour du CPU`).toBe(true);
        const step = paced.find((one) => one.seq === rest.seq);
        if (step) {
            expect(step.gesture, `rang ${rest.seq} : une tenue après un geste nommé`).toBe('');
        }
    }
}

test('pass : la barre « L\'adversaire joue » pendant le tour du CPU, ses gestes à la vitesse du joueur, ses pas sans geste tenus',
    async ({ page }) => {
        const { id, start, board } = await open(page);
        expect(start.projection.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
        await expect(board.locator('[data-wait="opponent"]')).toHaveCount(0);
        const text = JSON.parse(await board.getAttribute('data-texts'))['ask.opponent_turn'];
        expect(text).toBeTruthy();

        let shot = false;
        const { paced, rests } = await passAndRead(page, id, board, async () => {
            // La barre paraît pendant le tour du CPU, déroulée après la bannière de son tour.
            await expect(board.locator('[data-ask] .ca-wait[data-wait="opponent"]')).toBeVisible(READ);
            await expect(board.locator('[data-ask] .ca-wait[data-wait="opponent"]')).toHaveText(text);
            await capture(page, FOLDER, 'opponent-turn');
            shot = true;
        });
        expect(shot).toBe(true);

        const theirs = cpu(paced);
        expect(theirs.length, 'des pas du tour du CPU').toBeGreaterThan(2);
        // Pendant tout le tour du CPU : la barre, son texte du gabarit ; ses gestes à la vitesse de ceux du joueur.
        const speed = mine(paced)[0].speed;
        expect(Number(speed || '1')).toBe(1);
        for (const one of theirs) {
            expect(one, `rang ${one.seq}`).toMatchObject({ bar: true, text, speed });
        }
        // Hors de lui (la fin du tour du joueur, le début du sien) : pas de barre — sauf, au premier pas
        // qui rend le tour au joueur, la barre du pas d'avant remise le temps de se retirer (`waitFor(…, false)`).
        const leaving = paced[paced.indexOf(theirs[theirs.length - 1]) + 1];
        for (const one of mine(paced)) {
            expect(one, `rang ${one.seq}`).toMatchObject({ bar: one === leaving, speed });
        }
        // Le premier pas du tour du CPU (sa bannière) : la barre peinte, masquée le temps du geste.
        expect(theirs[0]).toMatchObject({ gesture: 'turn', landing: true });
        // Elle part quand le tour revient au joueur : le dernier état peint ne la porte plus.
        await expect(board.locator('[data-wait="opponent"]')).toHaveCount(0);

        // La tenue, DÉCIDÉE : chaque pas du CPU sans geste en reçoit une, de la tenue du kit à la vitesse en vigueur,
        // et aucun autre pas.
        const hold = holdMs(theirs[0]);
        expect(hold, 'la tenue du kit').toBeGreaterThan(0);
        expectRestsOnQuietCpuSteps(paced, rests);
        for (const one of theirs.filter((step) => step.gesture === '')) {
            expect(rests.some((rest) => rest.seq === one.seq), `rang ${one.seq} : un pas du CPU sans geste, tenu`)
                .toBe(true);
        }
        expect(rests.length, 'des pas du CPU sans geste').toBeGreaterThan(0);
        // JOUÉE jusqu'au bout : son minuteur a tiré à son terme, et le pas suivant n'est peint qu'après.
        for (const rest of rests) {
            expect(rest, `rang ${rest.seq}`).toMatchObject({ ms: hold, end: 'fired' });
            const next = paced.find((one) => one.seq > rest.seq);
            if (next) {
                expect(next.at, `rang ${next.seq} peint après la tenue du rang ${rest.seq}`)
                    .toBeGreaterThan(rest.endAt);
            }
        }
        test.info().annotations.push({ type: 'tenues (rang:ms)',
            description: rests.map((rest) => `${rest.seq}:${rest.ms}`).join(', ') });
        await capture(page, FOLDER, 'opponent-turn-over');
    });

test('pass, mouvement réduit : la barre pendant le tour du CPU, aucune tenue', async ({ page }) => {
    const { id, board } = await open(page, { reduced: true });
    const { paced, rests } = await passAndRead(page, id, board);
    const theirs = cpu(paced);
    expect(theirs.length).toBeGreaterThan(2);
    for (const one of theirs) {
        expect(one, `rang ${one.seq}`).toMatchObject({ bar: true });
    }
    // Les pas sans geste du CPU sont toujours lus par le module de cadence, et il n'y décide aucune tenue.
    expectRestsOnQuietCpuSteps(paced, rests);
    expect(rests.length, 'des pas du CPU sans geste').toBeGreaterThan(0);
    for (const rest of rests) {
        expect(rest, `rang ${rest.seq} : aucune tenue`).toMatchObject({ ms: 0, end: null });
    }
    await expect(board.locator('[data-wait="opponent"]')).toHaveCount(0);
});

test('pass : le clic sur le plateau pendant le tour du CPU coupe ses tenues', async ({ page }) => {
    // Les tenues gelées : aucune ne finit d'elle-même, le tour du CPU n'avance que si le clic les coupe.
    const { id, board } = await open(page, { freeze: true });
    const turnbar = board.locator('[data-k="turnbar"]');
    const bar = board.locator('[data-ask] .ca-wait[data-wait="opponent"]');
    const pending = () => page.evaluate(() => window.cpRests.filter((one) => one.end === 'pending').length);
    let clicks = 0;
    const { rests } = await passAndRead(page, id, board, async () => {
        await expect(bar).toHaveCount(1, READ);
        const box = await turnbar.boundingBox();
        for (;;) {
            await expect.poll(async () => (await pending()) > 0 || (await bar.count()) === 0, READ).toBe(true);
            if (await pending() === 0) {
                break;
            }
            // Une tenue en cours, gelée : le pas suivant ne viendra pas sans le clic sur le bandeau du tour.
            await page.mouse.click(box.x + 4, box.y + box.height / 2);
            clicks += 1;
            await expect.poll(pending, { ...READ, message: 'la tenue coupée par le clic' }).toBe(0);
        }
    });
    expect(rests.length).toBeGreaterThan(0);
    expect(clicks).toBe(rests.length);
    for (const rest of rests) {
        expect(rest, `rang ${rest.seq} : la tenue coupée`).toMatchObject({ end: 'cut' });
        expect(rest.ms).toBeGreaterThan(0);
    }
});
