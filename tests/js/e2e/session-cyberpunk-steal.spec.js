/*
 * ATTAQUER UN GIG : LE STEAL (cyberpunk E9/5.10, la séquence B8 de `cp-anim-kit.html`). Deux scénarios, chacun partant
 * d'un point d'une partie de fixture et n'envoyant que les actions que la fixture y joue :
 *
 * `attack-gig` de `cyberpunk-board` (fiche 4.1) — tour 7, la demande `main_phase` au siège 0, Augmented Negotiators
 * (`s0-m04`, Power 3 avec Riot Shield) prête, le field du CPU vide, ses Gigs d4 (2), d6 (4), d8 (6) et le d4 volé à
 * l'humain (3). L'entrée d'attaque du Gig area, lue dans `legalActions`, est choisie dans le menu de l'attaquant ;
 * puis chaque pas servi se peint, le lecteur de pas faisant avancer la partie seul jusqu'à la demande suivante :
 *
 *   +1 la réponse `attack` (la flèche vers le Gig area du CPU, l'attaquant dépensé, ATTAQUE ; ni CIBLE ni bannière) ;
 *   +2 `open_react_step`, la demande `react` au CPU (l'étape « Attaque › React », la barre d'attente de la 5.11) ;
 *   +3 la réponse `end_react_step` du CPU (`next: steal`) : la barre se retire (5.11) ;
 *   +4 `open_steal_step` (`steals: 1`) : l'étape « Attaque › Steal », VOL 1, la demande `steal` au siège 0 et ses
 *      quatre Gigs offerts. Le joueur choisit le d4 du CPU (`steal_gig:s1-d4`, l'offre servie) et l'envoie ;
 *   +5 sa réponse (`chosen: s1-d4`), +6 `steal` : le d4 rejoint son Gig area à la valeur servie (2), les deux Street
 *      Cred servis, l'attaque finie, la demande `main_phase` au siège 0.
 *
 * `steal` de `cyberpunk-turn` (fiche E8/4.7) — la page ouverte SUR la demande du Steal, l'attaque déjà déclarée : les
 * Gigs offerts s'entourent, Entrée en choisit un, le vol se joue. Le vol du CPU n'est porté par aucun point de fixture
 * sans qu'une action hors de la fixture soit envoyée : il est éprouvé au test unitaire (`session-cyberpunk-steal.test.js`).
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.10-captures';
const ATTACKER = 's0-m04';
const STOLEN = 's1-d4';

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page, fixture, point) {
    const id = await openPoint(page, fixture, point);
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
        document.addEventListener('DOMContentLoaded', () => {
            const el = document.querySelector('[data-cyberpunk-board]');
            new MutationObserver(() => window.cpGestures.push(el.dataset.gesture))
                .observe(el, { attributes: true, attributeFilter: ['data-gesture'] });
            // La barre d'attente de la React Step du CPU (E9/5.11) ne vit que deux rangs, mouvement réduit : on la note.
            window.cpWaits = [];
            new MutationObserver(() => {
                const text = el.querySelector('[data-ask] .ca-wait[data-wait="react"] .ca-wait__t')?.textContent ?? null;
                if (text !== null && window.cpWaits.at(-1) !== text) {
                    window.cpWaits.push(text);
                }
            }).observe(el, { childList: true, subtree: true });
        });
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, start, sent, board };
}

const seatOf = (projection, seat) => projection.board.seats.find((one) => one.seat === seat);
const gigIn = (board, side, die) => board.locator(`[data-k="${side}-gigs"] .cp-gig:has(.cp-die[data-die="${die}"])`);

/** L'écran après le vol : l'état servi, sans reste du geste. */
async function expectStolen(page, board, after) {
    await expect(board).toHaveAttribute('data-sequence', String(after.sequence));
    const landed = gigIn(board, 'p1', STOLEN);
    await expect(landed).toHaveCount(1);
    await expect(landed.locator('.cp-die__v')).toHaveText('2');
    await expect(landed).toHaveAttribute('data-owner', 'p2');
    await expect(gigIn(board, 'p2', STOLEN)).toHaveCount(0);
    await expect(board.locator('[data-k="p1-gigs"] .cp-gig')).toHaveCount(seatOf(after, 0).gigs);
    await expect(board.locator('[data-k="p2-gigs"] .cp-gig')).toHaveCount(seatOf(after, 1).gigs);
    await expect(board.locator('.cp-cred__row[data-seat="p1"] .cp-cred__v'))
        .toHaveText(`☆${seatOf(after, 0).streetCred}`);
    await expect(board.locator('.cp-cred__row[data-seat="p2"] .cp-cred__v'))
        .toHaveText(`☆${seatOf(after, 1).streetCred}`);
    await expect(board.locator('[data-attack-mark], [data-steal-mark], [data-steal]')).toHaveCount(0);
    await expect(page.locator('.ca-layer .ca-arrow, .ca-layer .ca-ghost')).toHaveCount(0);
    await expect(board.locator('.ca-offer, .ca-picked, .is-picked')).toHaveCount(0);
    await expect(board.locator('[data-ask-kind]')).toHaveAttribute('data-ask-kind', 'main_phase');
    await expect(page.locator('[data-refused]')).toBeHidden();
    await expect(page.locator('[data-state-error]')).toBeHidden();
}

test('attack-gig : le Gig area du CPU attaqué par le menu, la React Step, puis le d4 choisi et volé', async ({ page }) => {
    const { id, start, sent, board } = await open(page, 'cyberpunk-board', 'attack-gig');
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    expect(before.turn).toBe(7);
    const offer = before.legalActions.find((one) => one.kind === 'attack' && one.designates.includes(ATTACKER)
        && one.designates.includes('s1-gig'));
    expect(offer, 'l\'attaque du Gig area est offerte au point attack-gig').toBeTruthy();
    await expect(board.locator('[data-k="p2-gigs"] .cp-gig')).toHaveCount(seatOf(before, 1).gigs);
    await capture(page, FOLDER, 'steal-before');

    const attacker = board.locator(`[data-k="p1-field"] .cp-card[data-id="${ATTACKER}"]`);
    await attacker.click({ button: 'right' });
    const item = page.locator(`.cp-menu__item[data-act="${offer.id}"]`);
    await expect(item).toHaveCount(1);
    await expect(item.locator('.cp-menu__l')).toContainText(`${offer.label} · Rival Gigs`);
    await capture(page, FOLDER, 'steal-menu');
    await item.click();

    // +1 — la déclaration : la flèche vers le Gig area, « ATTAQUE · VOL 1 » dès la déclaration (E9/5.19, le nombre
    // servi par `board.attack.toSteal`) ; ni CIBLE ni bannière (B8).
    await expect(page.locator('.ca-layer .ca-arrow')).toHaveCount(1, READ);
    await expect(board.locator('[data-k="p1-field"] [data-attack-mark="attacker"]'))
        .toHaveText('ATTAQUE · VOL 1', READ);
    await expect(board.locator('[data-attack-mark="target"]')).toHaveCount(0);
    await expect(page.locator('.ca-banner--attack')).toHaveCount(0);
    await capture(page, FOLDER, 'steal-declared');

    // +4 — le Steal Step ouvert : « ATTAQUE · VOL 1 » tenu, les Gigs que l'offre désigne entourés, dans l'ordre servi.
    await expect(board.locator('[data-steal-mark]')).toHaveText('ATTAQUE · VOL 1', READ);
    await expect(board.locator('[data-steal-mark]')).toHaveCount(1);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    const asked = (await served(page, id)).projection;
    expect(asked.board.attack.toSteal).toBe(1);
    expect(asked.awaiting).toMatchObject({ seat: 0, kind: 'steal' });
    expect(asked.step).toMatchObject({ kind: 'imposed', step: 'open_steal_step', revealed: { steals: 1 } });
    const steal = asked.legalActions.find((one) => one.id === `steal_gig:${STOLEN}`);
    expect(steal, 'le vol du d4 du CPU est offert').toBeTruthy();
    const offered = board.locator('[data-steal]');
    await expect(offered).toHaveCount(asked.legalActions.length);
    // Chaque Gig porte l'identifiant de son offre (la page les entoure dans l'ordre servi ; le DOM garde l'ordre du
    // Gig area servi, où le d4 volé à l'humain est troisième).
    expect((await offered.evaluateAll((gigs) => gigs.map((gig) => gig.dataset.steal))).sort())
        .toEqual(asked.legalActions.map((one) => one.id).sort());
    await expect(board.locator('[data-ask] [data-steal-hint]')).toBeVisible();
    await expect(page.locator('.cp-phase.is-on .ca-crumb')).toContainText('Steal');
    await expect(page.locator('.ca-layer .ca-arrow')).toHaveCount(1);
    expect(sent.steps).toEqual(['open_react_step', 'end_react_step', 'open_steal_step']);
    await capture(page, FOLDER, 'steal-offered');

    // Le même vol est au menu du Gig : lu, puis le menu refermé sans rien envoyer.
    const target = gigIn(board, 'p2', STOLEN);
    await target.click({ button: 'right' });
    const fromGig = page.locator(`.cp-menu__item[data-act="${steal.id}"]`);
    await expect(fromGig).toHaveCount(1);
    await expect(fromGig.locator('.cp-menu__l')).toContainText(steal.label);
    await page.keyboard.press('Escape');
    await expect(page.locator('.cp-menu')).toHaveCount(0);

    await target.click();
    const button = board.locator(`[data-ask] [data-action="${steal.id}"]`);
    await expect(button).toHaveText(steal.label);
    await expect(target).toHaveClass(/ca-picked/);
    await expect(board.locator('[data-steal-mark]')).toHaveText('ATTAQUE · VOL 1');
    await capture(page, FOLDER, 'steal-picked');
    await button.click();

    // +6 — le vol : le d4 au Gig area du joueur, à la valeur servie.
    await expect(board).toHaveAttribute('data-sequence', String(start.sequence + 6), READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    const after = (await served(page, id)).projection;
    expect(after.sequence).toBe(start.sequence + 6);
    expect(after.step).toMatchObject({ kind: 'imposed', step: 'steal', seat: 0,
        revealed: { stolen: [{ die: STOLEN, owner: 1, value: 2 }] } });
    expect(after.board.attack).toBeNull();
    await expectStolen(page, board, after);
    await expect(board.locator(`[data-k="p1-field"] .cp-spot:has(.cp-card[data-id="${ATTACKER}"])`))
        .toHaveClass(/is-spent/);
    expect(sent.actions).toEqual([{ seq: start.sequence, actionId: offer.id },
        { seq: start.sequence + 4, actionId: steal.id }]);
    expect(sent.steps).toEqual(['open_react_step', 'end_react_step', 'open_steal_step', 'steal']);
    expect(await page.evaluate(() => window.cpGestures.filter(Boolean)))
        .toEqual(['attack', 'react', 'reactEnd', 'stealOpen', 'steal']);
    // La React Step posée au CPU (E9/5.11) : la barre d'attente du kit a été peinte, le nom servi de la demande.
    expect(await page.evaluate(() => window.cpWaits)).toEqual(["En attente de l'adversaire · React Step"]);
    await capture(page, FOLDER, 'steal-after');
});

test('steal : la page ouverte sur la demande du Steal, le Gig choisi au clavier puis volé', async ({ page }) => {
    const { id, start, sent, board } = await open(page, 'cyberpunk-turn', 'steal');
    expect(start.projection.awaiting).toMatchObject({ seat: 0, kind: 'steal' });
    const steal = start.projection.legalActions.find((one) => one.id === `steal_gig:${STOLEN}`);
    expect(steal).toBeTruthy();
    // E9/5.19 : une page ouverte sur la demande lit « VOL n » du plateau, sans le geste de l'ouverture.
    await expect(board.locator('[data-steal-mark]')).toHaveText(`ATTAQUE · VOL ${start.projection.board.attack.toSteal}`);
    const offered = board.locator('[data-steal]');
    await expect(offered).toHaveCount(start.projection.legalActions.length);

    const target = gigIn(board, 'p2', STOLEN);
    await target.focus();
    await page.keyboard.press('Enter');
    await expect(page.locator('.cp-menu')).toHaveCount(0);
    const button = board.locator(`[data-ask] [data-action="${steal.id}"]`);
    await expect(button).toBeFocused();
    await page.keyboard.press('Enter');

    await expect(board).toHaveAttribute('data-sequence', String(start.sequence + 2), READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    const after = (await served(page, id)).projection;
    expect(after.sequence).toBe(start.sequence + 2);
    expect(after.step).toMatchObject({ step: 'steal', revealed: { stolen: [{ die: STOLEN, owner: 1, value: 2 }] } });
    await expectStolen(page, board, after);
    expect(sent.actions).toEqual([{ seq: start.sequence, actionId: steal.id }]);
    expect(sent.steps).toEqual(['steal']);
});
