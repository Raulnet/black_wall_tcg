/*
 * LA REACT STEP, SANS RÉPONSE (cyberpunk E9/5.11, la fenêtre de réaction de `cp-anim-kit.html`, B7 côté joueur). Le
 * point de test est `react` de `cyberpunk-turn` (fiche E8/4.7) — tour 6, le CPU attaque Augmented Negotiators
 * (`s0-m04`, Power 2) avec Jacked-In Voodoo Boy (`s1-m01`, Power 2), la demande `react` posée au siège 0 —, et le
 * scénario ne joue QUE cette action : l'offre `end_react_step` lue dans `legalActions`, envoyée par la dernière entrée
 * de la fenêtre des déclenchements (E9/5.26, ADR 0828, 0840 ; `POST /action {seq, actionId}`). Les autres réponses
 * servies (`block`, `react_call_legend`, `react_play_program`, palier C) y sont une entrée chacune, jamais choisies. Puis chaque pas
 * servi se peint dans son ordre, le lecteur de pas faisant avancer la partie seul :
 *
 *   +1 la réponse `end_react_step` du joueur (`next: fight`, aucun geste : le kit n'a que le bouton) ;
 *   +2 `fight` : les deux Power à 2, les deux Units perdent et vont au trash (le geste de la 5.9) ;
 *   +3 → +10 la fin du tour du CPU et le début du tour 7 ;
 *   +11 `draw`, la demande `roll_in` au siège 0 : le lecteur s'arrête.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.11-captures';
const ATTACKER = 's1-m01';
const TARGET = 's0-m04';

async function served(page, id) {
    const response = await page.request.get(`/api/sessions/${id}/state`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

async function open(page) {
    const id = await openPoint(page, 'cyberpunk-turn', 'react');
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
        });
    });
    await page.goto(`/sessions/${id}`);
    const board = page.locator('[data-cyberpunk-board]');
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-state-error]')).toBeHidden();
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });

    return { id, start, sent, board };
}

test('react : l\'attaque du CPU se lit, le joueur ne répond pas, le Fight servi et la suite jusqu\'au roll in', async ({ page }) => {
    const { id, start, sent, board } = await open(page);
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'react', label: 'React Step', rule: '9.7' });
    expect(before.state.attack).toMatchObject({ attacker: ATTACKER, target: TARGET, step: 'react' });
    expect(before.legalActions.map((one) => one.kind)).toEqual(['block', 'end_react_step', 'react_call_legend',
        'react_call_legend', 'react_call_legend', 'react_play_program']);
    const end = before.legalActions.find((one) => one.kind === 'end_react_step');

    // L'attaque servie : la flèche tracée à l'ouverture, ATTAQUE sur l'attaquant du CPU, CIBLE sur l'Unit du joueur.
    await expect(page.locator('.ca-layer .ca-arrow')).toHaveCount(1, READ);
    await expect(board.locator('[data-k="p2-field"] [data-attack-mark="attacker"]')).toHaveText('ATTAQUE');
    await expect(board.locator('[data-k="p1-field"] [data-attack-mark="target"]')).toHaveText('CIBLE');
    await expect(page.locator('.cp-phase.is-on .ca-crumb')).toContainText('React · à vous');

    // E9/5.26 (ADR 0828, 0840) : la demande se répond dans la fenêtre de B15 — la question servie, l'attaquant et sa
    // cible, une entrée par offre servie dans l'ordre servi, « Clore le React Step » en dernier et focalisé ; la boîte du
    // bas dit seulement de répondre dans la fenêtre.
    await expect(board.locator('[data-ask] [data-trigger-ask]')).toContainText('Répondez dans la fenêtre.');
    await expect(board.locator('[data-ask] [data-action]')).toHaveCount(0);
    await expect(board).toHaveAttribute('data-modal', 'react');
    const modal = board.locator('[data-trigger]');
    await expect(modal.locator('[data-trigger-q]')).toHaveText('Jacked-In Voodoo Boy attaque Augmented Negotiators. Réagir ?');
    await expect(modal.locator('[data-trigger-duel] .cp-duel__side')).toHaveCount(2);
    const entries = modal.locator('[data-trigger-entry]');
    const others = before.legalActions.filter((one) => one.kind !== 'end_react_step').map((one) => one.id);
    expect(await entries.evaluateAll((all) => all.map((one) => one.dataset.action))).toEqual([...others, end.id]);
    const button = modal.locator(`[data-action="${end.id}"]`);
    await expect(button).toContainText(end.label);
    await expect(button).toBeFocused();
    await expect(board.locator('[data-ask] .ca-wait')).toHaveCount(0);
    await capture(page, FOLDER, 'react-offered');
    // E9/5.22 (ADR 0786) : la main grise ce qui ne peut pas répondre, comme le kit (`data-hl`) ; s0-m38 reste vive.
    await expect(board).toHaveAttribute('data-ask', 'react');
    const lit = board.locator('[data-k="p1-hand"] .cp-hcard[data-hl~="react"]');
    await expect(lit).toHaveCount(1);
    await expect(lit.locator('.cp-card[data-id="s0-m38"]')).toHaveCount(1);
    await expect(lit).toHaveCSS('filter', 'none');
    const filters = await board.locator('[data-k="p1-hand"] .cp-hcard:not([data-hl~="react"])')
        .evaluateAll((all) => all.map((one) => getComputedStyle(one).filter));
    filters.forEach((filter) => expect(filter).toContain('grayscale'));
    await capture(page, '5.22-captures', '04-react-grey');
    await capture(page, FOLDER, 'react-ask');

    await button.click();

    // +2 — le Fight servi : deux Power à 2, deux PERD lus dans `losers`.
    const clash = page.locator('.ca-layer .ca-clash');
    await expect(clash).toHaveCount(1, READ);
    await expect(clash.locator('.ca-clash__side em')).toHaveText(['PERD', 'PERD'], READ);
    await capture(page, FOLDER, 'react-fight');

    await expect(board.locator('[data-ask-kind]')).toHaveAttribute('data-ask-kind', 'roll_in', READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await expect(page.locator('[data-refused]')).toBeHidden();
    await expect(page.locator('[data-state-error]')).toBeHidden();
    expect(sent.actions).toEqual([{ seq: start.sequence, actionId: end.id }]);

    // Ce que le serveur sert après : la demande suivante au siège 0, onze rangs plus loin.
    const after = (await served(page, id)).projection;
    expect(after.sequence).toBe(start.sequence + 11);
    expect(after.awaiting).toMatchObject({ seat: 0, kind: 'roll_in' });
    expect(after.turn).toBe(7);
    expect(sent.steps).toEqual(['fight', 'pass_turn', 'end_of_turn_effects', 'lose_lag', 'reset_turn_actions',
        'begin_turn', 'check_seven_gigs', 'start_of_turn_effects', 'ready', 'draw']);
    const gestures = await page.evaluate(() => window.cpGestures.filter(Boolean));
    expect(gestures.slice(0, 2)).toEqual(['reactEnd', 'fight']);

    // Ce que l'écran peint : l'état servi, sans reste de l'attaque.
    await expect(board).toHaveAttribute('data-sequence', String(after.sequence));
    await expect(board.locator(`[data-k="p2-field"] .cp-card[data-id="${ATTACKER}"]`)).toHaveCount(0);
    await expect(board.locator(`[data-k="p1-field"] .cp-card[data-id="${TARGET}"]`)).toHaveCount(0);
    await expect(board.locator('[data-attack-mark], [data-react-ask], [data-trigger-ask]')).toHaveCount(0);
    await expect(board).toHaveAttribute('data-modal', '');
    await expect(board).not.toHaveAttribute('data-ask', 'react');
    await expect(board.locator('[data-k="p1-hand"] [data-hl]')).toHaveCount(0);
    // Seuls les dés de la demande `roll_in` restent entourés (5.3) ; plus rien de ce qui pouvait répondre.
    await expect(board.locator('.ca-offer:not([data-roll])')).toHaveCount(0);
    await expect(board.locator('[data-roll].ca-offer')).toHaveCount(after.legalActions.length);
    await expect(page.locator('.ca-layer .ca-arrow, .ca-layer .ca-clash, .ca-stamp')).toHaveCount(0);
    await capture(page, FOLDER, 'react-after');
    expect(sent.actions, 'une seule action envoyée').toHaveLength(1);
});
