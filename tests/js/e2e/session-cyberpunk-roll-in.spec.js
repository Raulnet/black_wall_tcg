/*
 * LE ROLL IN (cyberpunk E9/5.3, séquence B2 de `cp-anim-kit.html`). Le point de test est `roll-in` de `cyberpunk-turn`
 * — le tour 1, la demande `roll_in` posée au siège 0 — : les dés que l'offre désigne s'entourent dans le fixer, le
 * joueur en choisit un, la boîte jaune porte le bouton de son offre (libellé et identifiant servis), l'envoi part par
 * `POST /action {seq, actionId}`, le Gig se pose avec la valeur que le serveur sert, puis la page lit les pas jusqu'à
 * la demande suivante posée au siège 0.
 *
 * Le lancer du CPU, sans choix, se lit depuis `end-of-turn` : la fin du tour 1, le début du tour 2 du siège 1 (sa
 * bannière, son contrôle de victoire, sa Ready Step, sa pioche), son roll in, puis le début du tour 3 jusqu'à la
 * demande `roll_in` du siège 0.
 *
 * Le dé choisi est le d4, celui que la partie de fixture déclare (`acts`) : le CPU répond ensuite par sa déclaration.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

test.describe.configure({ mode: 'parallel' });

const READ = { timeout: 30000 };
/*
 * La lecture du point `end-of-turn` (E9/5.17.1) : vingt pas, la fin du tour 1 puis le tour 2 du CPU jusqu'à la
 * demande posée au siège 0, dont ≈ 12,8 s joués par construction (les gestes, deux tenues de 900 ms) et vingt
 * `/advance` servis un à un. Mesurée de `goto` à `data-painted` : 16,5 s au repos, 22 s sous la suite entière, 39 s
 * sous la suite et douze processus PHP saturés (charge médiane 37). Trente secondes ne couvraient pas la charge ;
 * 90 s, plus du double de la pire.
 */
const TURN = { timeout: 90_000 };
const FOLDER = '5.3-captures';

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

/** Ouvre la page sur la copie du point, les gestes relevés dès le premier pas peint ; rend les envois de la page. */
async function open(page, point, reading = READ) {
    const id = await openPoint(page, 'cyberpunk-turn', point);
    const start = await served(page, id);
    const sent = { actions: [], advanced: [] };
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.actions.push(request.postDataJSON());
        } else if (request.url().includes(`/api/sessions/${id}/advance`)) {
            sent.advanced.push(request.postDataJSON());
        }
    });
    await page.addInitScript(() => {
        window.cpGestures = [];
        document.addEventListener('DOMContentLoaded', () => {
            const el = document.querySelector('[data-cyberpunk-board]');
            new MutationObserver(() => window.cpGestures.push(el.dataset.gesture))
                .observe(el, { attributes: true, attributeFilter: ['data-gesture'] });
        });
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', reading);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, start, sent, board };
}

/** Les dés offerts : chacun porte l'identifiant de son offre servie et l'identité du dé qu'elle désigne. */
async function expectOffered(board, projection) {
    const offered = board.locator('[data-k="p1-fixer"] [data-roll]');
    await expect(offered).toHaveCount(projection.legalActions.length);
    for (const offer of projection.legalActions) {
        const die = board.locator(`[data-k="p1-fixer"] [data-roll="${offer.id}"]`);
        await expect(die).toHaveAttribute('data-die', offer.designates[0]);
        await expect(die).toHaveClass(/ca-offer/);
        await expect(die).toHaveAttribute('role', 'button');
    }
    await expect(board.locator('[data-k="p1-fixer"] [data-d="20"]')).not.toHaveAttribute('data-roll', /.*/);
    await expect(board.locator('[data-roll-hint]')).toBeVisible();
    await expect(board.locator('[data-ask] [data-action]')).toHaveCount(0);
}

/** Le Gig du dé lancé, peint avec la valeur que l'état sert. */
async function expectGig(board, side, gig) {
    const die = board.locator(`[data-k="${side}-gigs"] .cp-die[data-die="s${gig.owner}-${gig.shape}"]`);
    await expect(die.locator('.cp-die__v')).toHaveText(String(gig.value));
    await expect(die.locator('xpath=..')).not.toHaveClass(/cp-landing/);
}

test('roll-in : le dé choisi parmi ceux que le serveur offre est envoyé, le Gig posé avec la valeur servie', async ({ page }) => {
    const { id, start, sent, board } = await open(page, 'roll-in');
    expect(start.projection.awaiting).toMatchObject({ seat: 0, kind: 'roll_in' });
    expect(sent.advanced, 'une demande au siège 0 : rien à avancer').toEqual([]);
    await expect(board.locator('[data-ask-kind]')).toHaveAttribute('data-ask-kind', 'roll_in');
    await expectOffered(board, start.projection);
    await capture(page, FOLDER, 'roll-in-offered');

    const offer = start.projection.legalActions.find((one) => one.id === 'roll_gig:s0-d4');
    await board.locator(`[data-roll="${offer.id}"]`).click();
    await expect(board.locator(`[data-roll="${offer.id}"]`)).toHaveClass(/ca-picked/);
    const button = board.locator('[data-ask] [data-action]');
    await expect(button).toHaveAttribute('data-action', offer.id);
    await expect(button).toHaveText(offer.label);
    await expect(button).toBeFocused();
    expect(sent.actions, 'choisir n\'envoie rien').toEqual([]);
    await capture(page, FOLDER, 'roll-in-picked');

    await button.click();
    await expect(board.locator('[data-ask-kind]')).toHaveAttribute('data-ask-kind', 'main_phase', READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(board).toHaveAttribute('data-reading', 'false', READ);
    expect(sent.actions).toEqual([{ seq: start.sequence, actionId: offer.id }]);

    const now = await served(page, id);
    expect(now.projection.awaiting, 'la demande suivante, au siège 0').toMatchObject({ seat: 0, kind: 'main_phase' });
    await expect(board).toHaveAttribute('data-sequence', String(now.sequence));
    const gigs = now.projection.state.seats[0].zones.gig;
    expect(gigs).toHaveLength(1);
    await expectGig(board, 'p1', gigs[0]);
    await expect(board.locator('[data-k="p1-fixer"] [data-d="4"]')).toHaveClass(/is-gone/);
    await expect(board.locator('[data-k="p1-fixer"] [data-roll]')).toHaveCount(0);
    await expect(board.locator('.cp-cred__row[data-seat="p1"] .cp-cred__v'))
        .toHaveText(`☆${now.projection.board.seats[0].streetCred}`);
    const gestures = await page.evaluate(() => window.cpGestures);
    expect(gestures).toContain('rollIn');
    await capture(page, FOLDER, 'roll-in-rolled');
});

test('roll-in au clavier : Entrée choisit le dé, Entrée sur le bouton l\'envoie', async ({ page }) => {
    const { start, sent, board } = await open(page, 'roll-in');
    const die = board.locator('[data-roll="roll_gig:s0-d4"]');
    await die.focus();
    await page.keyboard.press('Enter');
    const button = board.locator('[data-ask] [data-action="roll_gig:s0-d4"]');
    await expect(button).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(board.locator('[data-ask-kind]')).toHaveAttribute('data-ask-kind', 'main_phase', READ);
    await expect(board).toHaveAttribute('data-reading', 'false', READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    expect(sent.actions).toEqual([{ seq: start.sequence, actionId: 'roll_gig:s0-d4' }]);
});

test('end-of-turn : le début du tour du CPU et son roll in se jouent sans choix, jusqu\'au roll in du siège 0', async ({ page }) => {
    const { id, start, sent, board } = await open(page, 'end-of-turn', TURN);
    expect(start.projection.awaiting).toBeNull();
    const now = await served(page, id);
    expect(now.projection.awaiting).toMatchObject({ seat: 0, kind: 'roll_in' });
    expect(now.projection.turn).toBe(start.projection.turn + 2);
    expect(sent.actions, 'le CPU lance sans que la page envoie rien').toEqual([]);

    const gestures = await page.evaluate(() => window.cpGestures);
    for (const name of ['turn', 'count', 'draw', 'rollIn']) {
        expect(gestures, name).toContain(name);
    }
    expect(gestures.indexOf('turn')).toBeLessThan(gestures.indexOf('draw'));
    expect(gestures.indexOf('draw')).toBeLessThan(gestures.indexOf('rollIn'));

    // Le Gig que le CPU a lancé, avec la valeur servie ; puis le roll in du siège 0, ses dés entourés.
    for (const gig of now.projection.state.seats[1].zones.gig) {
        await expectGig(board, 'p2', gig);
    }
    await expectOffered(board, now.projection);
    await capture(page, FOLDER, 'cpu-roll-in-then-yours');
});
