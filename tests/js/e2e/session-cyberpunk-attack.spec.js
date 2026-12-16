/*
 * ATTAQUER UNE UNIT (cyberpunk E9/5.9, la séquence B6 de `cp-anim-kit.html`). Le point de test est `attack-unit` de
 * `cyberpunk-board` (fiche 4.1) — tour 5, la demande `main_phase` posée au siège 0, Augmented Negotiators (`s0-m04`)
 * équipée de Riot Shield (Power 3), Jacked-In Voodoo Boy (`s1-m01`) du CPU dépensé (Power 2) —, et le scénario ne joue
 * QUE cette action : l'entrée servie, lue dans le menu de la cible puis choisie dans celui de l'attaquant, l'envoi de
 * l'identifiant lu dans `legalActions` par `POST /action {seq, actionId}`. Puis chaque pas servi se peint dans son
 * ordre, le lecteur de pas faisant avancer la partie seul (aucune demande n'est posée au siège 0 en route) :
 *
 *   +1 la réponse `attack` (la flèche, l'attaquant dépensé, ATTAQUE / CIBLE, la bannière « Attaque ») ;
 *   +2 `open_react_step`, la demande `react` au CPU (l'étape « Attaque › React », la barre « En attente de
 *      l'adversaire · React Step » de la 5.11) ;
 *   +3 la réponse `end_react_step` du CPU, déclarée (`next: fight`) : la barre se retire (5.11) ;
 *   +4 `fight` : le choc (Power et issue servies), Voodoo Boy vaincu au trash, la demande `main_phase` au siège 0.
 *
 * L'attaque du CPU sur une Unit du joueur : aucune partie de fixture ne la porte sans qu'une action soit envoyée (la
 * React Step du point `react` de `cyberpunk-turn` est posée au joueur) ; son geste est éprouvé au test unitaire
 * (`session-cyberpunk-attack.test.js`).
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.9-captures';
const ATTACKER = 's0-m04';
const TARGET = 's1-m01';

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page, fixture, point) {
    const id = await openPoint(page, fixture, point);
    const start = await served(page, id);
    const sent = { actions: [], advanced: [], steps: [] };
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.actions.push(request.postDataJSON());
        } else if (request.url().includes(`/api/sessions/${id}/advance`)) {
            sent.advanced.push(request.postDataJSON());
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

const boardOf = (projection, seat) => projection.board.seats.find((one) => one.seat === seat);
const bodyOf = (projection, seat, id) => boardOf(projection, seat).bodies.find((one) => one.id === id);

test('attack-unit : Augmented Negotiators attaque Voodoo Boy par le menu, le Fight servi, le vaincu au trash', async ({ page }) => {
    const { id, start, sent, board } = await open(page, 'cyberpunk-board', 'attack-unit');
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    expect(before.turn).toBe(5);
    const offer = before.legalActions.find((one) => one.kind === 'attack'
        && one.designates.includes(ATTACKER) && one.designates.includes(TARGET));
    expect(offer, 'l\'attaque de Voodoo Boy est offerte au point attack-unit').toBeTruthy();
    expect(bodyOf(before, 0, ATTACKER)).toMatchObject({ power: 3, state: 'ready', gears: ['s0-m19'] });
    expect(bodyOf(before, 1, TARGET)).toMatchObject({ power: 2, state: 'spent' });

    const attacker = board.locator(`[data-k="p1-field"] .cp-card[data-id="${ATTACKER}"]`);
    const target = board.locator(`[data-k="p2-field"] .cp-card[data-id="${TARGET}"]`);
    await expect(attacker).toBeVisible();
    await expect(target).toBeVisible();
    await expect(board.locator('[data-attack-mark]')).toHaveCount(0);
    await capture(page, FOLDER, 'attack-before');

    // La même offre est dans le menu de la cible : lue, puis le menu refermé sans rien envoyer.
    await target.click({ button: 'right' });
    const fromTarget = page.locator(`.cp-menu__item[data-act="${offer.id}"]`);
    await expect(fromTarget).toHaveCount(1);
    await expect(fromTarget.locator('.cp-menu__l')).toContainText('Augmented Negotiators');
    await page.keyboard.press('Escape');
    await expect(page.locator('.cp-menu')).toHaveCount(0);

    await attacker.click({ button: 'right' });
    const item = page.locator(`.cp-menu__item[data-act="${offer.id}"]`);
    await expect(item).toHaveCount(1);
    await expect(item.locator('.cp-menu__l')).toContainText(offer.label);
    await expect(item.locator('.cp-menu__l')).toContainText('Jacked-In Voodoo Boy');
    await capture(page, FOLDER, 'attack-menu');
    await item.click();

    // +1 — la déclaration : la flèche, la bannière « Attaque », les marques de l'attaque servie.
    await expect(page.locator('.ca-layer .ca-arrow')).toHaveCount(1, READ);
    // E9/5.17.1 : le décrochage de la bannière (`glitch()` du kit) pose deux copies `ca-glitch` en enfants le temps de
    // `--ca-t-glitch` ; la bannière lue est celle qui n'en est pas une.
    const banner = page.locator('.ca-banner--attack:not(.ca-glitch)');
    await expect(banner.locator('> b')).toHaveText('Attaque', READ);
    await expect(banner.locator('> span')).toHaveText('Augmented Negotiators → Jacked-In Voodoo Boy');
    await expect(board.locator(`[data-k="p1-field"] [data-attack-mark="attacker"]`)).toHaveText('ATTAQUE');
    await expect(board.locator(`[data-k="p2-field"] [data-attack-mark="target"]`)).toHaveText('CIBLE');
    await capture(page, FOLDER, 'attack-declared');

    // +4 — le choc : les Power servies, l'issue lue dans `losers`.
    const clash = page.locator('.ca-layer .ca-clash');
    await expect(clash).toHaveCount(1, READ);
    await expect(clash.locator('.ca-clash__side[data-seat="p1"] b')).toHaveText('3');
    await expect(clash.locator('.ca-clash__side[data-seat="p2"] b')).toHaveText('2');
    // E9/5.19 : les deux combattants sont ceux que le pas sert (`step.fought`), plus ceux de l'état du rang d'avant.
    await expect(clash.locator('.ca-clash__side[data-seat="p1"] small')).toHaveText('Augmented Negotiators');
    await expect(clash.locator('.ca-clash__side[data-seat="p2"] small')).toHaveText('Jacked-In Voodoo Boy');
    await capture(page, '5.19-captures', '11-fight-fought');
    await expect(clash.locator('.ca-clash__side[data-seat="p1"] em')).toHaveText('GAGNE', READ);
    await expect(clash.locator('.ca-clash__side[data-seat="p2"] em')).toHaveText('PERD');
    await capture(page, FOLDER, 'attack-fight');
    await expect(page.locator('.ca-stamp')).toHaveCount(1, READ);
    await capture(page, FOLDER, 'attack-defeated');

    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-refused]')).toBeHidden();
    await expect(page.locator('[data-state-error]')).toBeHidden();
    expect(sent.actions).toEqual([{ seq: start.sequence, actionId: offer.id }]);

    // Ce que le serveur sert après : le Fight au dernier rang, la demande suivante au siège 0.
    const after = (await served(page, id)).projection;
    expect(after.sequence).toBe(start.sequence + 4);
    expect(after.step).toMatchObject({ kind: 'imposed', step: 'fight', seat: 0,
        fought: { attacker: ATTACKER, target: TARGET },
        revealed: { powers: { attacker: 3, defender: 2 }, losers: [TARGET],
            defeated: [{ card: TARGET, zone: 'trash', gears: [] }] } });
    expect(after.awaiting).toMatchObject({ seat: 0, kind: 'main_phase' });
    expect(after.board.attack).toBeNull();
    expect(sent.steps).toEqual(['open_react_step', 'end_react_step', 'fight']);
    expect(sent.advanced).toHaveLength(3);
    expect(await page.evaluate(() => window.cpGestures.filter(Boolean)))
        .toEqual(['attack', 'react', 'reactEnd', 'fight']);
    // La React Step posée au CPU (E9/5.11) : la barre d'attente du kit a été peinte, le nom servi de la demande.
    expect(await page.evaluate(() => window.cpWaits)).toEqual(["En attente de l'adversaire · React Step"]);

    // Ce que l'écran peint : l'état servi, sans reste du geste.
    await expect(board).toHaveAttribute('data-sequence', String(after.sequence));
    await expect(board.locator(`[data-k="p2-field"] .cp-card[data-id="${TARGET}"]`)).toHaveCount(0);
    await expect(board.locator(`[data-k="p2-trash"] .cp-pile > .cp-card[data-id="${TARGET}"]`)).toHaveCount(1);
    await expect(board.locator('[data-k="p2-trash"] .cp-count'))
        .toHaveText(String(boardOf(after, 1).counts.trash));
    await expect(board.locator(`[data-k="p1-field"] .cp-spot:has(.cp-card[data-id="${ATTACKER}"])`))
        .toHaveClass(/is-spent/);
    await expect(board.locator('[data-attack-mark]')).toHaveCount(0);
    await expect(page.locator('.ca-layer .ca-arrow, .ca-layer .ca-clash, .ca-layer .ca-ghost, .ca-stamp'))
        .toHaveCount(0);
    await expect(board.locator('.cp-landing')).toHaveCount(0);
    await expect(board.locator('[data-ask-kind]')).toHaveAttribute('data-ask-kind', 'main_phase');
    await capture(page, FOLDER, 'attack-after');
    expect(sent.actions, 'une seule action envoyée').toHaveLength(1);
});
