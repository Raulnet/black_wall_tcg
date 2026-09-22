/*
 * CHOISIR UNE CIBLE — la tranche 7a de la task-19 dans un vrai navigateur.
 *
 * <a id="il-reprend"></a>
 * ## Il ne joue AUCUNE mise en place, et ici ça se voit plus qu'ailleurs
 *
 * L'état dont ce geste a besoin — un sort à cible **posé**, avec au moins deux unités visables —
 * coûte une partie entière : un Mulligan, six tours, douze runes tapées, une unité jouée puis
 * déplacée à un Battlefield que l'adversaire occupe déjà, et enfin le sort. `make db-e2e` le joue
 * **une fois pour tout le monde** (`tests/js/e2e/scenarios/cible-attendue.json`, 160 pas, mesurés à
 * ~1,3 s), et chaque test d'ici le **reprend** par `resumeStaged()`.
 *
 * Ce que ça change de discipline est ce que la tranche 6 a écrit : **rien n'est compté en dur**. Un
 * plateau pré-monté sert plusieurs passages, donc le premier laisse la partie plus loin que l'état
 * nommé et le suivant y **revient** — deux passages sans reconstruction doivent être verts tous les
 * deux. Chaque test reprend son état pour lui seul.
 *
 * <a id="ce-quon-eprouve"></a>
 * ## Ce que le navigateur seul peut dire
 *
 * La composition de l'identifiant est éprouvée sans lui (`make js-test`, `session-target.test.js`).
 * Ce qui n'a de sens qu'ici est ce qui touche au DOM et au serveur en même temps :
 *
 *  - **les candidates sont marquées, et elles seules** — la marque vient d'`awaiting.detail`, donc
 *    d'une donnée servie, et elle couvre une unité amie **comme** une unité adverse : le front ne
 *    filtre pas ce que le moteur a énuméré (355.9) ;
 *  - **la marque est CELLE DU CIBLAGE et pas celle du jeu** (`.fx-target`, section 30.4 du thème) —
 *    « marquer *on peut jouer ceci* et *on peut viser ceci* du même trait ferait lire une
 *    désignation comme un coup » (`src/Plugin/Riftbound/.agent/plateau.md#cibler-au-clic`) ;
 *  - **la candidate reste LISIBLE** alors que l'état est Closed (354.1) et que l'atténuation de la
 *    section 29 vise tout le plateau depuis que `[data-playable]` n'a plus de producteur. C'est la
 *    seule propriété que `rb-bd-target.css` surcharge, et c'est ici qu'elle se constate ;
 *  - **le clic vise**, et la ligne de journal le prouve — l'écran seul ne distingue pas « refusé »
 *    de « jamais parti », un toast d'erreur survivant au geste suivant (§14.2) ;
 *  - **la ligne d'attente dit QUI demande** : « *Falling Comet* vise — instruction 1, 2 cibles »,
 *    composée depuis le `detail` et jamais depuis le texte de la carte.
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, journalOf, projectionOf, resumeStaged, settle } from './_game.js';

/** L'état que `tests/js/e2e/scenarios/cible-attendue.json` nomme. */
const TARGET_STATE = 'cible-attendue';

/**
 * 355.10.d.2 — une attente `target` en porte toujours au moins deux, sinon rien n'est demandé.
 *
 * **Elle en porte QUATRE depuis la tranche 1 de la task-23** (elle en portait deux) : `[Assault X]`
 * et `[Shield X]` ne refusent plus une carte, donc le siège CPU du plateau pré-monté joue et déplace
 * des `Daring Poro` qu'il ne pouvait pas jouer avant. Le nombre est celui de l'état
 * `cible-attendue`, dont le checkpoint du scénario affirme déjà chaque candidate à la production —
 * un moteur qui déplacerait la partie fait donc rougir `make db-e2e` avant ce parcours.
 */
const CANDIDATES = 3; // 3 depuis la task-128 (2026-09-15) : le plateau `cible-attendue` gagne QUATRE déclinaisons (338.1.b, 347.2) que le Smart Pass ne peut plus accomplir — le siège CPU garnit donc autrement et `Faithful Manufactor` remplace `Daring Poro` et `Vanguard Sergeant` (4 depuis la task-86, 3 depuis la task-28, quatre depuis la tranche 1 de la task-23, deux avant elle)

test('355.8 — les candidates SERVIES sont marquées, et elles seules', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, TARGET_STATE);
    const detail = await targetDetail(page, sessionId);

    expect(detail.candidates.length).toBe(CANDIDATES);

    // La marque du CIBLAGE, distincte de celle du jeu — et exactement autant que de candidates :
    // rien d'autre du plateau ne la porte, ce qu'un compte global vérifie mieux qu'une carte à la
    // fois.
    await expect(page.locator('#board .fx-target')).toHaveCount(CANDIDATES);
    await expect(page.locator('#board [data-target-gesture]')).toHaveCount(CANDIDATES);

    for (const candidate of detail.candidates) {
        const card = cardFor(page, candidate.instanceId);
        await expect(card).toHaveClass(/fx-target/);
        await expect(card).toHaveAttribute('role', 'button');
        await expect(card).toHaveAttribute('title', /355\.8/);
    }

    // **Une amie ET une ennemie**, et c'est la moitié qui compte : le front ne filtre pas ce que le
    // moteur a énuméré. `first_legal_target` vise volontiers une unité amie, donc l'écran doit
    // pouvoir en désigner une (`FirstLegalTargetPolicy` `#aveu`).
    const sides = new Set(detail.candidates.map((row) => row.instanceId.slice(0, 2)));
    expect(sides).toEqual(new Set(['p0', 'p1']));

    // 354.1 — l'état est Closed, donc la section 29 du thème atténue tout le plateau (elle vise
    // `:not([data-playable])`, et plus rien ne pose cette marque). La candidate, elle, doit rester
    // lisible : c'est l'unique propriété que `rb-bd-target.css` surcharge.
    await expect(page.locator('#board')).toHaveAttribute('data-state', /closed$/);
    const opacity = await cardFor(page, detail.candidates[0].instanceId)
        .evaluate((node) => getComputedStyle(node).opacity);
    expect(Number(opacity)).toBe(1);

    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('355.8 — la ligne d’attente dit QUI demande, et pour quelle instruction', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, TARGET_STATE);
    const detail = await targetDetail(page, sessionId);

    const line = page.locator('[data-awaiting]');
    // Le vocabulaire du moteur est imprimé, jamais traduit (`translate.js`) — et la règle est une
    // puce à côté, comme partout dans ce bandeau.
    await expect(line).toContainText('target');
    await expect(line).toContainText('355.8');

    // Ce que la tranche ajoute : la SOURCE et le rang, composés depuis le détail.
    const aiming = page.locator('[data-targeting]');
    await expect(aiming).toContainText(detail.source.name);
    await expect(aiming).toContainText('instruction 1');
    await expect(aiming).toContainText(`${CANDIDATES} cibles`);
    // Rien de ce que la cible va SUBIR : l'action ne le porte pas, et la carte le dira dans la
    // surimpression de la Chain (tranche 8).
    await expect(aiming).not.toContainText('6');
});

test('355.5 — le clic VISE, et le journal le prouve', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, TARGET_STATE);
    const detail = await targetDetail(page, sessionId);

    // On vise l'unité ADVERSE, celle que `Falling Comet` a de bonnes raisons de brûler — et pas la
    // première venue : `target.js` n'a aucune notion de « laquelle », donc désigner la seconde est
    // ce qui montre que c'est le CLIC qui décide.
    const chosen = detail.candidates.find((row) => row.instanceId.startsWith('p1'));
    expect(chosen, 'l’état « cible-attendue » doit offrir une unité adverse').toBeTruthy();

    // Le compte AVANT, jamais une valeur en dur : un passage précédent a pu en ajouter
    // (`#il-reprend`).
    const before = await chosenTargets(page, sessionId);

    await cardFor(page, chosen.instanceId).click();
    await settle(page);

    const journal = await journalOf(page, sessionId);
    const chose = journal.filter((row) => row.actionId === `target:${detail.stepIndex}:${chosen.instanceId}`);
    expect(chose.length).toBeGreaterThan(0);
    expect(await chosenTargets(page, sessionId)).toBeGreaterThan(before);

    // 355.5 fait, l'attente change : le sort est payé (le pool couvre) et la fenêtre de Reactions
    // s'ouvre. L'écran ne marque donc plus rien — la question est close.
    await expect(page.locator('#board .fx-target')).toHaveCount(0);
    expect((await projectionOf(page, sessionId)).awaiting.kind).not.toBe('target');
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

/* ---- Repères -------------------------------------------------------------- */

/**
 * La question SERVIE — `awaiting.detail`, et rien qui la devine.
 *
 * Lue et jamais codée en dur : le checkpoint du scénario affirme déjà ses valeurs à la production,
 * donc un moteur qui déplacerait la partie ferait rougir `make db-e2e` plutôt que ce parcours — ce
 * qui est l'ordre dans lequel on veut l'apprendre.
 */
async function targetDetail(page, sessionId) {
    const { awaiting } = await projectionOf(page, sessionId);

    expect(awaiting.kind, 'l’état « cible-attendue » doit attendre une cible').toBe('target');
    expect(awaiting.detail, 'l’attente `target` sert toujours son détail (tranche 7a)').toBeTruthy();

    return awaiting.detail;
}

/** La carte d'une instance, où que le plateau la dessine — les deux camps sont visables. */
function cardFor(page, instanceId) {
    return page.locator(`#board [data-instance-id="${instanceId}"]`);
}

/** Combien de choix de cible le journal de cette partie porte. */
async function chosenTargets(page, sessionId) {
    const journal = await journalOf(page, sessionId);

    return journal.filter((row) => String(row.actionId).startsWith('target:')).length;
}
