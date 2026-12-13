/*
 * LE TOUR DE L'ADVERSAIRE (cyberpunk E9/5.21, ADR 0739, 0782, 0789). Un point d'une partie de fixture, UN passage de
 * tour par scénario : `pass` de `cyberpunk-board` (fiche E9/4.1), la demande `main_phase` au siège 0 ; le joueur passe
 * (`P`), puis le lecteur de pas peint seul la fin de son tour, le tour entier du CPU et le début du sien, jusqu'à la
 * demande `roll_in` au siège 0.
 *
 * Chaque pas peint est relevé dans la page, au moment où son geste est nommé (`data-gesture`) : son rang, le siège du
 * tour servi (`state.activeSeat` relu par `/state` après coup), la barre « L'adversaire joue » dans la Demande et si
 * elle est encore masquée (`cp-landing`, le temps du geste du pas), `data-pace` et la vitesse que la couche lit
 * (`--ca-speed`), l'instant. Aucune assertion ne dépend du nombre de pas d'un tour ni de leur nom : seulement du siège
 * du tour servi, de la demande servie et de la présence d'un geste.
 *
 * Trois scénarios : la barre et la vitesse en vrai, la tenue mesurée (borne basse : la tenue du kit à la vitesse posée) ;
 * le mouvement réduit, où rien ne tient ; le clic sur le plateau qui coupe les tenues.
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

/** Ouvre le point, le relevé de chaque pas peint posé avant le premier script de la page. */
async function open(page, options = {}) {
    if (options.reduced) {
        await page.emulateMedia({ reducedMotion: 'reduce' });
    }
    const id = await openPoint(page, 'cyberpunk-board', 'pass');
    const start = await served(page, id);
    await page.addInitScript(() => {
        window.cpPaced = [];
        document.addEventListener('DOMContentLoaded', () => {
            const el = document.querySelector('[data-cyberpunk-board]');
            new MutationObserver(() => {
                const bar = el.querySelector('[data-ask] .ca-wait[data-wait="opponent"]');
                window.cpPaced.push({ seq: Number(el.dataset.sequence), gesture: el.dataset.gesture ?? '',
                    pace: el.dataset.pace ?? null, speed: getComputedStyle(el).getPropertyValue('--ca-speed').trim(),
                    hold: getComputedStyle(el).getPropertyValue('--ca-t-hold').trim(), bar: bar !== null,
                    landing: bar?.classList.contains('cp-landing') ?? false,
                    text: bar?.querySelector('.ca-wait__t')?.textContent ?? null, t: performance.now() });
            }).observe(el, { attributes: true, attributeFilter: ['data-gesture'] });
        });
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, start, board };
}

/** Passe le tour par sa touche, puis attend la demande `roll_in` au siège 0 ; rend les pas relevés, le tour servi lu. */
async function passAndRead(page, id, board, during = null) {
    await page.locator('body').click({ position: { x: 2, y: 2 } });
    await page.keyboard.press('p');
    if (during) {
        await during();
    }
    await expect(board.locator('[data-ask-kind]')).toHaveAttribute('data-ask-kind', 'roll_in', READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    const paced = await page.evaluate(() => window.cpPaced);
    for (const one of paced) {
        const projection = (await served(page, id, one.seq)).projection;
        one.active = projection.activeSeat;
        one.asked = projection.awaiting?.seat ?? null;
    }

    return paced;
}

/** Les pas peints du tour du CPU (le siège 1 au tour servi, aucune demande au siège 0), et les autres. */
const cpu = (paced) => paced.filter((one) => one.active === 1 && one.asked !== 0);
const mine = (paced) => paced.filter((one) => !(one.active === 1 && one.asked !== 0));

/** L'écart entre un pas du CPU sans geste et le pas peint après lui : la tenue, la requête et le repeint. */
function restsOf(paced) {
    return paced.slice(0, -1).filter((one) => one.active === 1 && one.asked !== 0 && one.gesture === '')
        .map((one) => paced[paced.indexOf(one) + 1].t - one.t);
}

test('pass : la barre « L\'adversaire joue » pendant le tour du CPU, ses gestes à 1,5, ses pas sans geste tenus',
    async ({ page }) => {
        const { id, start, board } = await open(page);
        expect(start.projection.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
        await expect(board.locator('[data-wait="opponent"]')).toHaveCount(0);
        const text = JSON.parse(await board.getAttribute('data-texts'))['ask.opponent_turn'];
        expect(text).toBeTruthy();

        let shot = false;
        const paced = await passAndRead(page, id, board, async () => {
            // La barre paraît pendant le tour du CPU, déroulée après la bannière de son tour.
            await expect(board.locator('[data-ask] .ca-wait[data-wait="opponent"]')).toBeVisible(READ);
            await expect(board.locator('[data-ask] .ca-wait[data-wait="opponent"]')).toHaveText(text);
            await capture(page, FOLDER, 'opponent-turn');
            shot = true;
        });
        expect(shot).toBe(true);

        const theirs = cpu(paced);
        expect(theirs.length, 'des pas du tour du CPU').toBeGreaterThan(2);
        // Pendant tout le tour du CPU : la barre, son texte du gabarit, la vitesse « geste adverse rejoué ».
        for (const one of theirs) {
            expect(one, `rang ${one.seq}`).toMatchObject({ bar: true, text, pace: 'opponent', speed: '1.5' });
        }
        // Hors de lui (la fin du tour du joueur, le début du sien) : ni barre ni vitesse posée — sauf, au premier pas
        // qui rend le tour au joueur, la barre du pas d'avant remise le temps de se retirer (`waitFor(…, false)`).
        const leaving = paced[paced.indexOf(theirs[theirs.length - 1]) + 1];
        for (const one of mine(paced)) {
            expect(one, `rang ${one.seq}`).toMatchObject({ bar: one === leaving, pace: null });
            expect(Number(one.speed), `rang ${one.seq}`).toBe(1);
        }
        // Le premier pas du tour du CPU (sa bannière) : la barre peinte, masquée le temps du geste.
        expect(theirs[0]).toMatchObject({ gesture: 'turn', landing: true });
        // Elle part quand le tour revient au joueur : le dernier état peint ne la porte plus.
        await expect(board.locator('[data-wait="opponent"]')).toHaveCount(0);
        await expect(board).not.toHaveAttribute('data-pace', /./);

        // La tenue, mesurée : la tenue du kit (`--ca-t-hold`) à la vitesse posée, borne basse.
        const hold = parseFloat(theirs[0].hold) * 1.5;
        const rests = restsOf(paced);
        expect(rests.length, 'des pas du CPU sans geste').toBeGreaterThan(0);
        for (const ms of rests) {
            expect(ms).toBeGreaterThanOrEqual(hold - 20);
        }
        test.info().annotations.push({ type: 'tenues (ms)', description: rests.map(Math.round).join(', ') });
        await capture(page, FOLDER, 'opponent-turn-over');
    });

test('pass, mouvement réduit : la barre pendant le tour du CPU, aucune tenue', async ({ page }) => {
    const { id, board } = await open(page, { reduced: true });
    const paced = await passAndRead(page, id, board);
    const theirs = cpu(paced);
    expect(theirs.length).toBeGreaterThan(2);
    for (const one of theirs) {
        expect(one, `rang ${one.seq}`).toMatchObject({ bar: true, pace: 'opponent' });
    }
    const rests = restsOf(paced);
    expect(rests.length).toBeGreaterThan(0);
    const hold = parseFloat(theirs[0].hold) * 1.5;
    for (const ms of rests) {
        expect(ms, 'aucune tenue').toBeLessThan(hold / 2);
    }
    await expect(board.locator('[data-wait="opponent"]')).toHaveCount(0);
});

test('pass : le clic sur le plateau pendant le tour du CPU coupe ses tenues', async ({ page }) => {
    const { id, board } = await open(page);
    const turnbar = board.locator('[data-k="turnbar"]');
    let clicking = true;
    const paced = await passAndRead(page, id, board, async () => {
        await expect(board.locator('[data-ask] .ca-wait[data-wait="opponent"]')).toHaveCount(1, READ);
        const box = await turnbar.boundingBox();
        // Un clic toutes les 100 ms sur le bandeau du tour, tant que le CPU joue : chaque tenue en cours est coupée.
        while (clicking && await board.locator('[data-ask] .ca-wait[data-wait="opponent"]').count() > 0) {
            await page.mouse.click(box.x + 4, box.y + box.height / 2);
            await page.waitForTimeout(100);
        }
        clicking = false;
    });
    const hold = parseFloat(cpu(paced)[0].hold) * 1.5;
    const rests = restsOf(paced);
    expect(rests.length).toBeGreaterThan(0);
    for (const ms of rests) {
        expect(ms, 'la tenue coupée').toBeLessThan(hold);
    }
});
