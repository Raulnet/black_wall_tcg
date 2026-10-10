/*
 * DÉFAUSSER UNE CARTE (423.1.a) — le geste de la tranche 7b, dans un vrai navigateur pour la
 * PREMIÈRE fois.
 *
 * <a id="personne-ne-lavait-vu"></a>
 * ## Il n'existait pas, et son absence était nommée
 *
 * La tranche 7b (2026-08-24) a livré `discard.js`, son attente et son handler — et a écrit dans le
 * même souffle qu'aucun parcours ne pouvait l'atteindre : « *aucune carte du corpus ne compile une
 * instruction de défausse, donc aucun scénario task-22 ni aucun parcours Playwright ne peut
 * atteindre cet écran. Ce qui le débloquerait est une carte, pas une ligne de code.* »
 * (`.agent/plateau.md`, `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#7b-sans-carte`).
 *
 * **La carte est arrivée avec la tranche 1 de la task-23** : `Chemtech Enforcer` (ogn-003-298) porte
 * `[Assault 2]` (807) *et* « *when you play me, discard 1* », et c'est le mot-clef qui la refusait —
 * pas son effet. Le résolveur de couches l'applique, la carte est jouable, et son Play Effect pose
 * la question. Le plateau pré-monté `defausse-attendue` la joue au **premier tour** : deux runes
 * tapées, une carte posée, quinze pas.
 *
 * <a id="ce-quon-eprouve"></a>
 * ## Ce que le navigateur seul peut dire
 *
 * La composition de l'identifiant est éprouvée sans lui (`make js-test`,
 * `session-discard.test.js`). Ce qui n'a de sens qu'ici est ce qui touche au DOM et au serveur en
 * même temps :
 *
 *  - **les candidates de la MAIN sont marquées**, et la marque vient d'`awaiting.detail` — donc
 *    d'une donnée servie, masquée par siège (108.7, 422.1.a) et jamais d'une lecture de la main ;
 *  - **la case Trash devient une cible de dépôt** (`.fx-drop`, RFT-UX-004) et le tiroir du Trash lui
 *    cède le nœud : « la question ouverte gagne le nœud », pour la troisième fois de ce dossier ;
 *  - **une carte de main promet DEUX gestes et un seul part** — `drag.js` rend saisissable toute
 *    carte de la main, `discard.js` lui retire `data-play-gesture` sur ce qu'il claime ;
 *  - **le glissé main → Trash envoie `choice:`**, et le journal le prouve : l'écran seul ne
 *    distingue pas « refusé » de « jamais parti ».
 *
 * <a id="pas-de-vrai-glisse-partout"></a>
 * Même partage que les deux glissés précédents : on **dispatche** `dragstart`/`dragover`/`dragend`
 * pour regarder les marques se poser et retomber, et on emploie un vrai `dragTo()` pour le geste qui
 * compte — c'est la seule façon d'éprouver que Chromium veut bien **démarrer** le glissé
 * (`drag.js` `#marques-differees`).
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, journalOf, projectionOf, resumeStaged, settle } from './_game.js';

/** L'état que `tests/js/e2e/scenarios/defausse-attendue.json` nomme. */
const DISCARD_STATE = 'defausse-attendue';

test('423.1.a — la MAIN servie est marquée, et la case Trash reçoit', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, DISCARD_STATE);
    const detail = await discardDetail(page, sessionId);

    // Autant de marques que de candidates, et rien d'autre du plateau ne les porte : un compte
    // global le dit mieux qu'une carte à la fois.
    await expect(page.locator('[data-discard-gesture]')).toHaveCount(detail.candidates.length);

    for (const candidate of detail.candidates) {
        const card = handCard(page, candidate.instanceId);
        await expect(card).toHaveClass(/fx-target/);
        await expect(card).toHaveAttribute('role', 'button');
        await expect(card).toHaveAttribute('title', /423\.1\.a/);
        // `#deux-gestes-une-carte` — la porte du PLAY a été retirée sur ce que la défausse claime.
        await expect(card).not.toHaveAttribute('data-play-gesture', /.*/);
    }

    // Une seule case reçoit, et c'est celle du spectateur : la 422.1 dit « *into **their** trash* ».
    const trash = page.locator('#board [data-discard-drop]');
    await expect(trash).toHaveCount(1);
    await expect(trash).toHaveClass(/fx-drop/);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('423.5 — la ligne d’attente dit QUI demande, et combien il en reste', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, DISCARD_STATE);
    const detail = await discardDetail(page, sessionId);

    const line = page.locator('[data-awaiting]');
    // Le vocabulaire du moteur est imprimé, jamais traduit (`translate.js`).
    await expect(line).toContainText('choice');
    await expect(line).toContainText('423.1.a');

    // `[data-discarding]` et non `[data-targeting]` : deux attentes, deux lignes, deux hôtes
    // (`chrome.js`) — les confondre ferait lire une désignation de cible comme une défausse.
    const asking = page.locator('[data-discarding]');
    await expect(asking).toContainText(detail.source.name);
    // 422.5 — « *Discard X* » pose X questions successives, donc le compte se DIT.
    await expect(asking).toContainText(String(detail.remaining));
});

test('423.1.a — le glissé main → Trash DÉFAUSSE, et le journal le prouve', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, DISCARD_STATE);
    const detail = await discardDetail(page, sessionId);

    // On jette la SECONDE candidate, jamais la première : `discard.js` n'a aucune notion de
    // « laquelle », donc désigner celle-là est ce qui montre que c'est le GESTE qui décide.
    const chosen = detail.candidates[1];
    const card = handCard(page, chosen.instanceId);
    const trash = page.locator('#board [data-discard-drop]');

    // Les marques d'abord, dispatchées (`#pas-de-vrai-glisse-partout`).
    const transfer = await page.evaluateHandle(() => new DataTransfer());
    await card.dispatchEvent('dragstart', { dataTransfer: transfer });
    await trash.dispatchEvent('dragover', { dataTransfer: transfer });
    await expect(trash).toHaveClass(/is-over/);
    await card.dispatchEvent('dragend', { dataTransfer: transfer });
    await expect(page.locator('#board [data-discard-drop].is-over')).toHaveCount(0);

    // Le compte AVANT, jamais une valeur en dur : un passage précédent a pu en ajouter.
    const before = await discards(page, sessionId);

    await card.dragTo(trash, { timeout: 15_000 });
    await settle(page);

    const journal = await journalOf(page, sessionId);
    const sent = journal.filter(
        (row) => row.actionId === `choice:${detail.stepIndex}:${chosen.instanceId}`,
    );
    expect(sent.length).toBeGreaterThan(0);
    expect(await discards(page, sessionId)).toBeGreaterThan(before);

    // 422.1 — « *moving it from a player's hand directly into their trash* » : la question est
    // close, l'écran ne marque plus rien, et la carte a quitté la main.
    await expect(page.locator('[data-discard-gesture]')).toHaveCount(0);
    // 422.1 — elle a quitté la MAIN. Elle est au Trash, donc l'assertion est bornée à la main :
    // le tiroir du Trash la dessine avec le même `data-instance-id`, et c'est ce qu'on veut.
    await expect(handCard(page, chosen.instanceId)).toHaveCount(0);
    expect((await projectionOf(page, sessionId)).awaiting.kind).not.toBe('choice');
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('423.1.a — le chemin sans souris : Entrée sur une candidate suffit', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, DISCARD_STATE);
    const detail = await discardDetail(page, sessionId);

    const chosen = detail.candidates[0];
    const card = handCard(page, chosen.instanceId);

    await card.focus();
    await expect(card).toBeFocused();
    // Pas d'ARMEMENT, à la différence du Move : la défausse est la seule destination (423.1), donc
    // il n'y a pas de seconde question à poser une fois la carte désignée.
    await card.press('Enter');
    await settle(page);

    const journal = await journalOf(page, sessionId);
    const sent = journal.filter(
        (row) => row.actionId === `choice:${detail.stepIndex}:${chosen.instanceId}`,
    );
    expect(sent.length).toBeGreaterThan(0);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

/**
 * <a id="deux-portes-un-geste"></a>
 * **LE GLISSÉ ET LE MENU MÈNENT AU MÊME GESTE** — précision de Raulnet du 2026-08-25 (task-32).
 *
 * C'est la borne du menu contextuel, et elle vaut d'être vérifiée plutôt que promise : le menu est
 * une **seconde porte** vers l'identifiant que le glissé compose déjà, jamais un remplacement. Rien
 * n'a été retiré à `discard.js` — la carte reste saisissable, la case Trash reste une cible, et le
 * chemin clavier du test précédent est intact.
 *
 * L'assertion qui compte est celle de l'IDENTIFIANT : les deux chemins écrivent la même ligne de
 * journal, `choice:{rang}:{instance}`. S'ils divergeaient, le journal porterait deux gestes pour un
 * seul, et une mesure qui compte les défausses les compterait deux fois sans le dire.
 *
 * Les deux moitiés sont jouées sur DEUX reprises du même plateau pré-monté, et pas l'une après
 * l'autre : une défausse close la question (423.1), donc la seconde n'aurait plus de candidate.
 */
test('423.1.a — le glissé et le MENU écrivent la même ligne de journal', async ({ page }) => {
    // Première porte : le glissé de la 7b, inchangé.
    const dragged = await resumeStaged(page, DISCARD_STATE);
    const draggedDetail = await discardDetail(page, dragged.sessionId);
    const draggedCard = draggedDetail.candidates[0];

    await handCard(page, draggedCard.instanceId).dragTo(
        page.locator('#board [data-discard-drop]'),
        { timeout: 15_000 },
    );
    await settle(page);

    const byDrag = (await journalOf(page, dragged.sessionId)).filter(
        (row) => row.actionId === `choice:${draggedDetail.stepIndex}:${draggedCard.instanceId}`,
    );
    expect(byDrag.length, 'le glissé part toujours').toBeGreaterThan(0);

    // Seconde porte : le menu, sur le MÊME état repris et la MÊME carte.
    const menued = await resumeStaged(page, DISCARD_STATE);
    const menuedDetail = await discardDetail(page, menued.sessionId);
    const menuedCard = menuedDetail.candidates[0];

    expect(menuedCard.instanceId, 'la reprise rend le même plateau').toBe(draggedCard.instanceId);

    await handCard(page, menuedCard.instanceId).click({ button: 'right' });
    await page.locator('[data-context-menu] [data-menu-kind="discard"]').click();
    await settle(page);

    const byMenu = (await journalOf(page, menued.sessionId)).filter(
        (row) => row.actionId === `choice:${menuedDetail.stepIndex}:${menuedCard.instanceId}`,
    );
    expect(byMenu.length, 'le menu part aussi').toBeGreaterThan(0);

    // **Le même identifiant, à la lettre** — c'est toute l'assertion.
    expect(byMenu[0].actionId).toBe(byDrag[0].actionId);
    expect(byMenu[0].outcome).toBe(byDrag[0].outcome);

    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

/* ---- Repères -------------------------------------------------------------- */

/**
 * La question SERVIE — `awaiting.detail`, et rien qui la devine.
 *
 * Lue et jamais codée en dur : le checkpoint du scénario affirme déjà ses valeurs à la production,
 * y compris son **absence** pour le siège d'en face, donc un moteur qui déplacerait la partie ferait
 * rougir `make db-e2e` plutôt que ce parcours.
 */
async function discardDetail(page, sessionId) {
    const { awaiting } = await projectionOf(page, sessionId);

    expect(awaiting.kind, 'l’état « defausse-attendue » doit attendre un choix').toBe('choice');
    expect(awaiting.detail, 'l’attente `choice` sert son détail au siège attendu').toBeTruthy();
    expect(awaiting.detail.candidates.length).toBeGreaterThan(1);

    return awaiting.detail;
}

/**
 * La carte d'une instance dans la MAIN du spectateur — un overlay hors du cadre (`rb-bd-hand.css`),
 * d'où la portée `[data-hand]` plutôt que `#board`.
 *
 * Elle est bornée à cet hôte pour une raison mesurée : une carte défaussée reste dessinée avec le
 * même `data-instance-id` dans le tiroir du Trash, donc une recherche globale dirait « elle est
 * encore là » alors qu'elle a bien changé de zone.
 */
function handCard(page, instanceId) {
    return page.locator(`[data-hand] [data-instance-id="${instanceId}"]`);
}

/** Combien de défausses le journal de cette partie porte. */
async function discards(page, sessionId) {
    const journal = await journalOf(page, sessionId);

    return journal.filter((row) => String(row.actionId).startsWith('choice:')).length;
}
