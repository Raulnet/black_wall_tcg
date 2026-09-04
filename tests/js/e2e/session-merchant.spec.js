/*
 * LE MARCHAND JOUE SON CYCLE (383.3.b, 453, 422.1.a) — dans un vrai navigateur, pour la PREMIÈRE
 * fois, et c'est la recette de la task-39.
 *
 * <a id="deux-fois-annonce-deux-fois-impossible"></a>
 * ## Ce parcours a été demandé DEUX fois et refusé DEUX fois
 *
 * La task-37 l'avait au cadrage et l'a écarté, en nommant son mur :
 *
 * > **⚠️ ET LE PARCOURS DEMANDÉ EST IMPOSSIBLE, mesuré avant d'écrire une ligne de spec.** […]
 * > 1. le marchand n'est plus jouable depuis une main (`role:none`) […] 2. sa capacité ne compile
 * > pas, donc même posé à la main il ne poserait aucune question.
 * > (`docs/tasks/task-39-cout-de-base-declenchee.md#marchand-impossible`)
 *
 * Les deux murs sont tombés ensemble — le rôle **niché** du déclenchement et la lecture de son
 * `cost_gated` comme le **coût de base** de la 383.3.b. Le plateau pré-monté `marchand-bouge` est
 * donc montable, et il l'est par des gestes réels : deux runes tapées, le marchand posé au tour 2,
 * la main rendue, et le marchand **prêt** au tour 4 (415.3.a — une unité entre épuisée, 46 pas).
 *
 * <a id="ce-quon-eprouve"></a>
 * ## Ce que le navigateur seul peut dire
 *
 * Le cycle est éprouvé sur le chemin HTTP par `GameSessionBaseCostTest` `#le-cycle`, pas à pas.
 * Ce qui n'a de sens qu'ici est l'enchaînement des DEUX gestes dans le même écran :
 *
 *  - **un Move ouvre une question**, ce qu'aucun Move n'avait jamais fait : le glissé de la
 *    tranche 6 se termine sur une attente `choice` de la tranche 7b, et l'écran passe de l'un à
 *    l'autre sans qu'une ligne de JS ait été écrite pour ça ;
 *  - **la question se répond par les DEUX portes** — le glissé main → Trash (7b) et le menu
 *    contextuel (task-32) —, et les deux écrivent la même ligne de journal ;
 *  - **la pioche se constate**, donc le `then` de la 383.3.b s'est exécuté après la fenêtre.
 *
 * <a id="pas-de-vrai-glisse-partout"></a>
 * Même partage que les trois glissés précédents : on **dispatche** les événements pour regarder les
 * marques, et on emploie un vrai `dragTo()` pour le geste qui compte.
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, journalOf, projectionOf, resumeStaged, settle } from './_game.js';

/** L'état que `tests/js/e2e/scenarios/marchand-bouge.json` nomme. */
const MERCHANT_STATE = 'marchand-bouge';

/** `Traveling Merchant` — « *When I move, discard 1, then draw 1* ». */
const MERCHANT = 'ogn-185-298';

/**
 * Le Battlefield **libre** (personne ne le contrôle, aucune garnison), et c'est un choix.
 *
 * Le Battlefield 0 est tenu par le siège CPU au tour 4 : y marcher appliquerait Contested (450) et
 * ouvrirait un Showdown (323.13), donc l'écran passerait en Closed State entre le Move et la
 * question. Ce parcours mesure le **coût de base**, pas le Showdown — celui-là a son propre plateau
 * (`move-et-showdown`).
 */
const FREE_BATTLEFIELD = 1;

test('453 → 383.3.b — le Move du marchand OUVRE une défausse', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, MERCHANT_STATE);
    const card = baseCard(page, `p0:${MERCHANT}:0`);

    // Le marchand est à la Base, prêt, et saisissable : la 415.3.a l'a redressé au tour 4.
    await expect(card).toHaveAttribute('draggable', 'true');
    await expect(card).toHaveAttribute('data-card-id', MERCHANT);

    // Rien n'attend personne avant le geste — c'est la Main Phase du siège tenu (410.1).
    const before = await projectionOf(page, sessionId);
    expect(before.awaiting.kind).toBe('discretionary');
    expect(before.chain.items, '383.3 — aucune capacité n’est encore partie').toHaveLength(0);
    const handBefore = before.seats[before.viewerSeat].hand.length;

    // Le vrai geste (`#pas-de-vrai-glisse-partout`).
    await card.dragTo(page.locator(`#board [data-battlefield="${FREE_BATTLEFIELD}"]`), {
        timeout: 15_000,
    });
    await settle(page);

    // 144.4.a — l'unité est arrivée…
    await expect(garrison(page, FREE_BATTLEFIELD, `p0:${MERCHANT}:0`)).toHaveCount(1);

    // …et 453 → 383.3 → 383.3.b.1 : son Move a été crié, sa capacité est partie, et son coût de
    // base attend. C'est le premier Move de ce dossier qui pose une question.
    // Le pas qui OUVRE la question est un pas du moteur (383.3.b.1), donc il arrive APRÈS le
    // `POST /action` du Move : on attend qu'il ait eu lieu plutôt que de lire trop tôt
    // (`#un-pas-de-moteur-separe`).
    await awaitTheQuestion(page, sessionId);

    const after = await projectionOf(page, sessionId);
    expect(after.awaiting.kind, '422.1.a — le coût de base demande').toBe('choice');
    expect(after.awaiting.seat).toBe(after.viewerSeat);
    expect(after.awaiting.rule).toBe('422.1.a');
    expect(after.awaiting.detail.remaining).toBe(1);
    expect(after.chain.items).toHaveLength(1);
    // 383.3.b.1 — elle n'est PAS finalisée tant que le coût n'est pas payé.
    expect(after.chain.items[0].status).toBe('pending');
    expect(after.seats[after.viewerSeat].hand.length, 'rien n’a encore été défaussé').toBe(handBefore);

    // L'écran a suivi : la main est marquée et la case Trash reçoit (7b, inchangée).
    await expect(page.locator('[data-discard-gesture]')).toHaveCount(
        after.awaiting.detail.candidates.length,
    );
    await expect(page.locator('#board [data-discard-drop]')).toHaveClass(/fx-drop/);
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('383.3.b.1 — payé par le GLISSÉ, la capacité résout et le marchand PIOCHE', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, MERCHANT_STATE);

    const handBefore = await moveTheMerchant(page, sessionId);
    const detail = (await projectionOf(page, sessionId)).awaiting.detail;
    const chosen = detail.candidates[0];

    await handCard(page, chosen.instanceId).dragTo(page.locator('#board [data-discard-drop]'), {
        timeout: 15_000,
    });
    await settle(page);
    await awaitTheResolution(page, sessionId);

    const journal = await journalOf(page, sessionId);
    expect(
        journal.filter((row) => row.actionId === `choice:${detail.stepIndex}:${chosen.instanceId}`),
        'le glissé a bien envoyé la réponse',
    ).not.toHaveLength(0);

    const after = await projectionOf(page, sessionId);

    // 340.1 / 413 — la capacité a résolu : une carte défaussée, une piochée, donc la main revient à
    // sa taille. C'est le `then` de la 383.3.b, et il ne s'exécute qu'après la fenêtre (359.3.c).
    expect(after.seats[after.viewerSeat].hand.length, '422 puis 413').toBe(handBefore);
    expect(after.chain.items, '340.2 — la Chain est vide').toHaveLength(0);
    expect(after.awaiting.kind).not.toBe('choice');
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

/**
 * <a id="deux-portes-un-geste"></a>
 * **Les deux portes de la task-32, sur la question que le Move vient d'ouvrir.**
 *
 * `session-discard.spec.js` `#deux-portes-un-geste` le vérifie déjà sur une question née d'un
 * **Play** ; ce test le vérifie sur une question née d'un **Move**, c'est-à-dire sur le second
 * producteur d'`AwaitingKind::Choice`. L'assertion qui compte est la même — le même identifiant —
 * et ce qu'elle ajoute est que le menu ne dépend pas de *ce qui* a posé la question.
 */
test('422.1.a — le MENU répond aussi, et écrit le même identifiant', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, MERCHANT_STATE);

    await moveTheMerchant(page, sessionId);
    const detail = (await projectionOf(page, sessionId)).awaiting.detail;
    const chosen = detail.candidates[0];

    await handCard(page, chosen.instanceId).click({ button: 'right' });
    await page.locator('[data-context-menu] [data-menu-kind="discard"]').click();
    await settle(page);
    await awaitTheResolution(page, sessionId);

    const journal = await journalOf(page, sessionId);
    const sent = journal.filter(
        (row) => row.actionId === `choice:${detail.stepIndex}:${chosen.instanceId}`,
    );

    expect(sent, 'le menu part aussi').not.toHaveLength(0);
    expect(sent[0].outcome).toBe('accepted');

    expect((await projectionOf(page, sessionId)).awaiting.kind).not.toBe('choice');
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

/* ---- Repères -------------------------------------------------------------- */

/**
 * Le premier geste, partagé par les deux tests de réponse — et il n'est pas un raccourci : c'est
 * le **même** glissé que le premier test affirme dans le détail. Le refaire ici passerait la
 * question sans la poser.
 *
 * @return {Promise<number>} la taille de la main AVANT la défausse, jamais une valeur en dur
 */
async function moveTheMerchant(page, sessionId) {
    const before = await projectionOf(page, sessionId);
    const handBefore = before.seats[before.viewerSeat].hand.length;

    await baseCard(page, `p0:${MERCHANT}:0`).dragTo(
        page.locator(`#board [data-battlefield="${FREE_BATTLEFIELD}"]`),
        { timeout: 15_000 },
    );
    await settle(page);
    await awaitTheQuestion(page, sessionId);

    return handBefore;
}


/**
 * <a id="un-pas-de-moteur-separe"></a>
 * **La question n'est pas ouverte par le Move, elle l'est par le PAS SUIVANT.**
 *
 * `POST /action` déplace l'unité et crie (453) ; c'est `POST /advance` qui pose l'item, lit le coût
 * de base et ouvre la question (383.3.b.1). Entre les deux, la projection dit `awaiting: none` et
 * `advance: true` — un état parfaitement légal que `settle()` ne distingue pas d'un état au repos.
 *
 * On attend donc la QUESTION et non l'accalmie. Le premier passage de ce parcours a lu trop tôt, et
 * c'est le genre de course qu'un `settle()` seul ne peut pas fermer : il regarde le bouton du tour,
 * pas le moteur.
 */
async function awaitTheQuestion(page, sessionId) {
    await expect
        .poll(async () => (await projectionOf(page, sessionId)).awaiting.kind, { timeout: 30_000 })
        .toBe('choice');

    // **Et l'ÉCRAN doit avoir suivi**, ce que la ligne ci-dessus ne dit pas : elle interroge le
    // serveur directement, donc elle est verte avant que `GET /state` de la vue n'ait repeint. Le
    // menu contextuel construit ses entrées depuis l'état RENDU (`context-menu.js`
    // `claimDiscards()`), donc un clic droit posé trop tôt ouvrirait un menu sans « Défausser ».
    await expect(page.locator('[data-discard-gesture]').first()).toBeVisible({ timeout: 30_000 });
}

/**
 * La résolution est TROIS pas après la réponse — finaliser (337.1), la fenêtre et ses deux passes
 * (359.3.c), puis résoudre (340.1) —, donc `settle()` ne suffit pas davantage ici qu'à l'ouverture.
 * On attend que la Chain se vide, ce qui est la seule chose qui dise « le `then` a eu lieu ».
 */
async function awaitTheResolution(page, sessionId) {
    await expect
        .poll(async () => (await projectionOf(page, sessionId)).chain.items.length, {
            timeout: 60_000,
        })
        .toBe(0);
}

/** La carte à la Base du spectateur — le siège tenu est en bas, quel que soit son index. */
function baseCard(page, instanceId) {
    return page.locator(`[data-base="p1"] [data-instance-id="${instanceId}"]`);
}

/** La garnison du spectateur à un Battlefield — `[data-strip]`, posé par `board.js`. */
function garrison(page, index, instanceId) {
    return page.locator(
        `#board [data-battlefield="${index}"] [data-strip="p1"] [data-instance-id="${instanceId}"]`,
    );
}

/**
 * La carte d'une instance dans la MAIN du spectateur — bornée à `[data-hand]` pour la raison que
 * `session-discard.spec.js` a mesurée : une carte défaussée reste dessinée avec le même
 * `data-instance-id` dans le tiroir du Trash.
 */
function handCard(page, instanceId) {
    return page.locator(`[data-hand] [data-instance-id="${instanceId}"]`);
}
