/*
 * PASSER LE TOUR ET LA FIN DU TOUR (cyberpunk E9/5.12, la séquence B10 de `cp-anim-kit.html`). Deux scénarios, chacun
 * sur un point d'une partie de fixture, UN SEUL passage de tour par scénario :
 *
 * `pass` de `cyberpunk-board` (fiche E9/4.1) — tour 7, la demande `main_phase` au siège 0. Le scénario ne joue QUE
 * cette action : l'offre `pass_turn` lue dans `legalActions` (par son `kind`), portée par le bouton « Passer le tour »
 * de la Demande et envoyée par sa touche `P` (`POST /action {seq, actionId}`). Puis chaque pas servi se peint dans son
 * ordre, le lecteur de pas faisant avancer la partie seul :
 *
 *   +1 la réponse `pass_turn` du joueur (la phase END OF TURN) ;
 *   +2 → +4 `end_of_turn_effects`, `lose_lag`, `reset_turn_actions` (rien à perdre ni à retourner : servis vides) ;
 *   +5 → +15 le tour 8 du CPU : début du tour, roll in, phase principale, il passe, sa fin du tour ;
 *   +16 → +23 le tour 9 du joueur : début du tour, l'effet de début de tour de Hanako, Ready, pioche ; au rang +23 la
 *   demande `roll_in` au siège 0 : le lecteur s'arrête.
 *
 * `end-of-turn` de `cyberpunk-turn` (fiche E8/4.7) — tour 1, le siège 0 a passé, aucune demande : la page n'envoie
 * RIEN, le lecteur peint la fin du tour où quelque chose se perd et se retourne — le Lag de Corpo Security
 * (`unlagged`), Take Control vendue qui se retourne (`flipped`, nommée par sa place) —, puis le tour 2 du CPU jusqu'à
 * la demande `roll_in` du tour 3.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
/*
 * La lecture du point `end-of-turn` (E9/5.17.1) : vingt pas, la fin du tour 1 puis le tour 2 du CPU jusqu'à la
 * demande posée au siège 0, dont ≈ 12,8 s joués par construction (les gestes, deux tenues de 900 ms) et vingt
 * `/advance` servis un à un. Mesurée de `goto` à `data-painted` : 16,5 s au repos, 22 s sous la suite entière, 39 s
 * sous la suite et douze processus PHP saturés (charge médiane 37). Trente secondes ne couvraient pas la charge ;
 * 90 s, plus du double de la pire.
 */
const TURN = { timeout: 90_000 };
const FOLDER = '5.12-captures';

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

/** Ouvre le point ; consigne les actions envoyées, les pas servis par `/advance`, les gestes et ce qu'ils touchent. */
async function open(page, slug, point, reading = READ) {
    const id = await openPoint(page, slug, point);
    const start = await served(page, id);
    const sent = { actions: [], steps: [] };
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.actions.push(request.postDataJSON());
        }
    });
    page.on('response', async (response) => {
        if (response.url().includes(`/api/sessions/${id}/advance`)) {
            const step = (await response.json().catch(() => null))?.data?.projection?.step ?? null;
            sent.steps.push(step?.step ?? step?.actionId ?? null);
        }
    });
    await page.addInitScript(() => {
        window.cpGestures = [];
        window.cpTouched = [];
        document.addEventListener('DOMContentLoaded', () => {
            const el = document.querySelector('[data-cyberpunk-board]');
            new MutationObserver(() => window.cpGestures.push(el.dataset.gesture))
                .observe(el, { attributes: true, attributeFilter: ['data-gesture'] });
            // Ce que les gestes retirent ou posent : le repeint remplace des zones entières, jamais une marque.
            new MutationObserver((records) => records.forEach((record) => {
                record.removedNodes.forEach((node) => {
                    if (node.matches?.('.cp-mark--lag')) {
                        window.cpTouched.push(`lag-out:${el.dataset.gesture}`);
                    }
                });
                record.addedNodes.forEach((node) => {
                    if (node.matches?.('.cp-card') && node.parentElement?.closest('[data-k$="-eddies"]')) {
                        window.cpTouched.push(`face-in:${node.dataset.id}:${el.dataset.gesture}`);
                    }
                });
            })).observe(el, { childList: true, subtree: true });
        });
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', reading);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, start, sent, board };
}

async function menuLabels(page, locator) {
    await locator.click({ button: 'right' });
    const labels = await page.locator('.cp-menu .cp-menu__item').evaluateAll((items) => items
        .map((item) => [item.dataset.act, item.querySelector('.cp-menu__l')?.textContent ?? '']));
    await page.keyboard.press('Escape');
    await expect(page.locator('.cp-menu')).toHaveCount(0);

    return labels;
}

test('pass : le tour passé, sa fin pas à pas, le tour du CPU, le roll in du tour 9', async ({ page }) => {
    const { id, start, sent, board } = await open(page, 'cyberpunk-board', 'pass');
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'main_phase', label: 'Main Phase · à vous' });
    const pass = before.legalActions.find((one) => one.kind === 'pass_turn');
    expect(pass).toMatchObject({ id: 'pass_turn', label: 'Passer le tour', rule: '8.9', designates: [] });

    // La Demande (E9/5.25.1, ADR 0828) : UN bouton seul, « Terminer le tour », l'offre `pass_turn`, sa touche Espace.
    const ask = board.locator('[data-pass-ask]');
    await expect(ask.locator('.cp-ask__q')).toHaveCount(0);
    await expect(ask.locator('[data-action]')).toHaveCount(1);
    const button = ask.locator(`[data-action="${pass.id}"]`);
    await expect(button).toContainText('Terminer le tour');
    await expect(button.locator('kbd')).toHaveText('Espace');
    // L'offre reste aussi au menu du bandeau du tour (le contrat de la 5.4), la seule qui ne désigne rien.
    expect(await menuLabels(page, board.locator('[data-k="turnbar"]'))).toEqual([[pass.id, pass.label]]);
    await capture(page, FOLDER, 'pass-ask');

    await page.locator('body').click({ position: { x: 2, y: 2 } });
    await page.keyboard.press('Space');

    // Le tour passe au siège servi : la bannière du tour 8, « à l'adversaire » (le pas `begin_turn`, 5.3).
    const banner = page.locator('.ca-banner').first();
    await expect(banner).toContainText('Tour 8', READ);
    await expect(banner).toContainText('à l\'adversaire');
    await capture(page, FOLDER, 'pass-turn-8');

    await expect(board.locator('[data-ask-kind]')).toHaveAttribute('data-ask-kind', 'roll_in', READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-refused]')).toBeHidden();
    await expect(page.locator('[data-state-error]')).toBeHidden();
    expect(sent.actions).toEqual([{ seq: start.sequence, actionId: pass.id }]);

    // Ce que le serveur sert après : la demande suivante au siège 0, vingt-trois rangs plus loin, au tour 9.
    const after = (await served(page, id)).projection;
    expect(after.sequence).toBe(start.sequence + 23);
    expect(after).toMatchObject({ turn: 9, activeSeat: 0, phase: 'start' });
    expect(after.awaiting).toMatchObject({ seat: 0, kind: 'roll_in' });
    expect(sent.steps).toEqual(['end_of_turn_effects', 'lose_lag', 'reset_turn_actions',
        'begin_turn', 'check_seven_gigs', 'start_of_turn_effects', 'ready', 'draw', 'roll_gig:s1-d10',
        'open_main_phase', 'pass_turn', 'end_of_turn_effects', 'lose_lag', 'reset_turn_actions',
        'begin_turn', 'check_seven_gigs', 'start_of_turn_effects', 'open_effect', 'resolve_instruction',
        'finish_effect', 'ready', 'draw']);
    const gestures = await page.evaluate(() => window.cpGestures.filter(Boolean));
    expect(gestures.slice(0, 5)).toEqual(['pass', 'endEffects', 'loseLag', 'resetTurn', 'turn']);
    expect(gestures).toContain('rollIn');
    expect(gestures.filter((name) => name === 'pass')).toHaveLength(2);
    expect(gestures.filter((name) => name === 'turn')).toHaveLength(2);
    // Rien à perdre ni à retourner : aucun Lag servi, aucune vente ce tour (`unlagged`, `flipped` vides).
    expect(await page.evaluate(() => window.cpTouched)).toEqual([]);

    await expect(board).toHaveAttribute('data-sequence', String(after.sequence));
    await expect(board.locator('[data-pass-ask]')).toHaveCount(0);
    await expect(board.locator('[data-roll].ca-offer')).toHaveCount(after.legalActions.length);
    await capture(page, FOLDER, 'pass-after');
    expect(sent.actions, 'une seule action envoyée').toHaveLength(1);
});

test('end-of-turn : la fin du tour lue sans rien envoyer, le Lag perdu et la vente retournée', async ({ page }) => {
    const { id, start, sent, board } = await open(page, 'cyberpunk-turn', 'end-of-turn', TURN);
    const before = start.projection;
    expect(before).toMatchObject({ turn: 1, activeSeat: 0, phase: 'end', awaiting: null });
    const seat0 = before.board.seats.find((one) => one.seat === 0);
    expect(seat0.bodies.find((body) => body.id === 's0-m01')).toMatchObject({ lag: true });
    expect(before.state.seats[0].zones.eddies.map((card) => card.id)).toEqual(['s0-m37']);

    await expect(board.locator('[data-ask-kind]')).toHaveAttribute('data-ask-kind', 'roll_in', READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    expect(sent.actions, 'aucune action envoyée').toEqual([]);

    const after = (await served(page, id)).projection;
    expect(after.sequence).toBe(start.sequence + 20);
    expect(after).toMatchObject({ turn: 3, activeSeat: 0 });
    expect(after.awaiting).toMatchObject({ seat: 0, kind: 'roll_in' });
    expect(sent.steps.slice(0, 4)).toEqual(['end_of_turn_effects', 'lose_lag', 'reset_turn_actions', 'begin_turn']);
    const gestures = await page.evaluate(() => window.cpGestures.filter(Boolean));
    expect(gestures.slice(0, 4)).toEqual(['endEffects', 'loseLag', 'resetTurn', 'turn']);

    // Les gestes eux-mêmes : la marque LAG de Corpo Security sort, puis la face de Take Control laisse le dos ;
    // au tour 2, le Lag de Jacked-In Voodoo Boy du CPU sort à son tour.
    const touched = await page.evaluate(() => window.cpTouched);
    expect(touched).toEqual(['lag-out:loseLag', 'face-in:s0-m37:resetTurn', 'lag-out:loseLag']);

    await expect(board.locator('[data-k="p1-field"] .cp-card[data-id="s0-m01"]')).toHaveCount(1);
    await expect(board.locator('.cp-mark--lag')).toHaveCount(0);
    await expect(board.locator('[data-k="p1-eddies"] .cp-eddies__stack > .cp-spot > .cp-back')).toHaveCount(1);
    await expect(board.locator('[data-k="p1-eddies"] .cp-card')).toHaveCount(0);
    await capture(page, FOLDER, 'end-of-turn-after');
});
