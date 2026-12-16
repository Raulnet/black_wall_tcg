/*
 * LES AUTRES RÉPONSES DE LA REACT STEP (cyberpunk E9/5.29, règles 9.8, 9.10.1, 11.14.2.2 ; lignes 4.2.2, 4.2.5 à 4.2.7 ;
 * séquence B15 ; ADR 0828, 0840, 0845, 0855). Le point de test est `react` de `cyberpunk-turn` (rang 87, tour 6) —
 * Jacked-In Voodoo Boy attaque Augmented Negotiators, la demande `react` posée au siège 0 : six offres, dont trois
 * `react_call_legend` (une par Legend face cachée, 1 €$) et `react_play_program:s0-m38` (Take Control, 2 €$). C'est le
 * SEUL des 32 points où l'une des trois réponses est offerte ; `react_activate` ne l'est à aucun (son test unitaire le
 * couvre). La partie enregistrée n'a joué aucune de ces réponses : chaque scénario en joue une sur la copie de son
 * worker et lit l'état que le moteur sert ensuite, puis `openPoint` y revient au scénario suivant.
 *
 * Après la réponse, l'écran joue le geste de son équivalent en phase principale, côté défenseur (`call`, `program`),
 * puis la fenêtre revient tant que la React Step est ouverte.
 */

import { expect, test } from '@playwright/test';

import { capture, openPoint } from './_cyberpunk-fixture.js';

const READ = { timeout: 30000 };
const FOLDER = '5.29-captures';
const CALL = 'react_call_legend:s0-legends-00';
const PROGRAM = 'react_play_program:s0-m38';

async function served(page, id, sequence = null) {
    const query = sequence === null ? '' : `?sequence=${sequence}`;
    const response = await page.request.get(`/api/sessions/${id}/state${query}`);
    expect(response.status()).toBe(200);

    return (await response.json()).data;
}

/** Ouvre la page au point `react`, la fenêtre posée ; rend la session, l'état servi et les envois de la page. */
async function open(page) {
    const id = await openPoint(page, 'cyberpunk-turn', 'react');
    const start = await served(page, id);
    const sent = [];
    page.on('request', (request) => {
        if (request.url().includes(`/api/sessions/${id}/action`)) {
            sent.push(request.postDataJSON());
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
    await page.addStyleTag({ content: '.sf-toolbar, .sf-minitoolbar { display: none !important; }' });
    await expect(board).toHaveAttribute('data-modal', 'react', READ);

    return { id, start, sent, board, modal: board.locator('[data-trigger]') };
}

const actionsOf = (modal) => modal.locator('[data-trigger-entry]')
    .evaluateAll((all) => all.map((one) => one.dataset.action));

test('la fenêtre habille Call a Legend et le Program, l\'appel en réaction se joue et la fenêtre revient', async ({ page }) => {
    const { id, start, sent, modal } = await open(page);
    const before = start.projection;
    expect(before.awaiting).toMatchObject({ seat: 0, kind: 'react', rule: '9.7' });
    const offered = before.legalActions.map((one) => one.id);
    expect(offered).toEqual(['block:s0-m01', 'end_react_step', CALL, 'react_call_legend:s0-legends-01',
        'react_call_legend:s0-legends-02', PROGRAM]);
    expect(before.legalActions.find((one) => one.id === CALL)).toMatchObject({ label: 'Call a Legend', cost: 1 });
    expect(before.legalActions.find((one) => one.id === PROGRAM)).toMatchObject({ label: 'Jouer en réaction', cost: 2 });

    // L'ordre servi, « Clore le React Step » en dernier sur Entrée, seule touche de la fenêtre (ADR 0840, 0845).
    expect(await actionsOf(modal)).toEqual([...offered.filter((one) => one !== 'end_react_step'), 'end_react_step']);
    await expect(modal.locator('kbd')).toHaveCount(1);
    for (const [n, place] of ['00', '01', '02'].entries()) {
        const entry = modal.locator(`[data-action="react_call_legend:s0-legends-${place}"]`);
        await expect(entry.locator('b')).toHaveText(`Call a Legend · 1 €$ · Votre Legend face cachée, emplacement ${n + 1}`);
        await expect(entry.locator('small')).toHaveText('Votre Legends · Ready');
        await expect(entry.locator('.cp-card')).toHaveCount(0);
    }
    const program = modal.locator(`[data-action="${PROGRAM}"]`);
    await expect(program.locator('b')).toHaveText(`Jouer en réaction · 2 €$ · ${before.cards['take-control'].name}`);
    await expect(program.locator('small')).toHaveText(`Program de votre main · ${before.cards['take-control'].text.join(' ')}`);
    await expect(program.locator('.cp-card')).toHaveCount(1);
    // Rien de caché dans le DOM de la fenêtre : aucune vignette ne porte d'identité, aucune Legend cachée n'est nommée.
    await expect(modal.locator('.cp-card[data-id]:not([data-id=""])')).toHaveCount(0);
    await capture(page, FOLDER, '01-react');

    const answered = page.waitForResponse((response) => response.url().includes(`/api/sessions/${id}/action`), READ);
    await modal.locator(`[data-action="${CALL}"]`).click();
    expect((await answered).status()).toBe(200);
    expect(sent).toEqual([{ seq: start.sequence, actionId: CALL }]);

    // Le pas servi : la Legend retournée et ce qui l'a payée ; l'appel est fait pour ce tour.
    const called = (await served(page, id, start.sequence + 1)).projection;
    expect(called.step).toMatchObject({ kind: 'answer', request: 'react', actionId: CALL, paid: ['s0-eddies-00'],
        called: { card: 's0-l1', state: 'ready' } });
    expect(called.legendCall.reason).toMatchObject({ cause: 'called' });

    // Le geste de l'appel s'est joué (B4, côté défenseur), puis la fenêtre revient : la React Step reste ouverte.
    await expect.poll(() => page.evaluate(() => window.cpGestures), READ).toContain('call');
    await expect(modal.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'react', READ);
    await expect.poll(() => actionsOf(modal), READ).toEqual(['block:s0-m01', PROGRAM, 'end_react_step']);
    await expect(page.locator('[data-k="play"] .cp-card[data-id="s0-l1"]')).toHaveCount(1);
    await capture(page, FOLDER, '02-apres-l-appel');
    expect(sent).toHaveLength(1);
});

test('le Program joué en réaction : son geste, sa demande dans la fenêtre, puis la React Step revient', async ({ page }) => {
    const { id, start, sent, board, modal } = await open(page);
    const answered = page.waitForResponse((response) => response.url().includes(`/api/sessions/${id}/action`), READ);
    await modal.locator(`[data-action="${PROGRAM}"]`).click();
    expect((await answered).status()).toBe(200);
    expect(sent).toEqual([{ seq: start.sequence, actionId: PROGRAM }]);

    const played = (await served(page, id, start.sequence + 1)).projection;
    expect(played.step).toMatchObject({ kind: 'answer', request: 'react', actionId: PROGRAM,
        paid: ['s0-eddies-00', 's0-legends-00'], played: { card: 's0-m38', printed: 'take-control', zone: null },
        pending: [{ card: 's0-m38', printed: 'take-control' }] });

    // Le geste du Program (B5, côté défenseur), puis sa demande dans la fenêtre, Take Control en source.
    await expect(modal.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'choose_targets', READ);
    expect(await page.evaluate(() => window.cpGestures)).toContain('program');
    expect(await actionsOf(modal)).toEqual(['choose_targets:s1-m01']);

    // E9/5.17.2, ADR 0868 : la demande est peinte dans la fenêtre pendant que le plateau lit encore la réponse au
    // Program, et un clic reçu avant la fin de cette lecture est ignoré. Le second clic attend l'état servi peint.
    const asked = await served(page, id);
    expect(asked.projection.awaiting).toMatchObject({ seat: 0, kind: 'choose_targets' });
    await expect(board).toHaveAttribute('data-sequence', String(asked.sequence), READ);
    await expect(board).toHaveAttribute('data-painted', 'true', READ);
    await capture(page, FOLDER, '03-la-demande-du-program');

    const target = page.waitForResponse((response) => response.url().includes(`/api/sessions/${id}/action`), READ);
    await modal.locator('[data-action="choose_targets:s1-m01"]').click();
    expect((await target).status()).toBe(200);

    // L'effet fini, le Program part au trash, et la React Step revient au défenseur.
    await expect(modal.locator('[data-trigger-box]')).toHaveAttribute('data-trigger-kind', 'react', READ);
    expect(await page.evaluate(() => window.cpGestures)).toContain('programTrash');
    const back = (await served(page, id)).projection;
    expect(back.awaiting).toMatchObject({ seat: 0, kind: 'react' });
    expect(await actionsOf(modal)).toEqual(back.legalActions.map((one) => one.id)
        .sort((a, b) => (a === 'end_react_step') - (b === 'end_react_step')));
    expect(back.legalActions.map((one) => one.id)).not.toContain(PROGRAM);
    await capture(page, FOLDER, '04-la-react-step-revient');
    expect(sent).toHaveLength(2);
});
