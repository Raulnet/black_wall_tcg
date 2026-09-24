/*
 * UNE CAPACITÉ DÉCLENCHÉE QUI CIBLE — la tranche 3 de la task-40 dans un vrai navigateur.
 *
 * <a id="la-meme-attente-une-seconde-source"></a>
 * ## Rien n'a été écrit côté navigateur, et c'est le résultat
 *
 * `session-target.spec.js` éprouve la MÊME attente (355.8) posée par un **sort** : la carte est sur
 * la Chain, son contrôleur désigne, le clic envoie `target:{rang}:{instance}`. Ce parcours-ci pose
 * la même question depuis une **capacité déclenchée** (355.5.b) — donc depuis un item que personne
 * n'a joué, dont la source ne bouge pas (377.3.a.1) et qui est encore **Pending** (329).
 *
 * Le client n'a **rien à distinguer** : même `kind`, même `rule`, même forme de `detail`, même
 * identifiant composé. `target.js` y répond tel quel, sans une ligne de plus — exactement ce que la
 * seconde source de `choice` (422.1.a) avait donné à la task-39. C'est la propriété que ce fichier
 * existe pour constater, et un parcours est le seul endroit qui puisse la constater : un test de
 * moteur ne dit rien de ce qu'un écran a eu à réécrire.
 *
 * <a id="il-reprend"></a>
 * ## Il ne joue AUCUNE mise en place
 *
 * L'état dont ce geste a besoin coûte une partie de vingt tours : un Mulligan, un `Crackshot
 * Corsair` posé puis mené à un Battlefield que l'adversaire occupe avec DEUX unités, un Showdown
 * qui devient un Combat (323.14), et le Cleanup qui désigne l'Attacker (464.2.c.3). `make db-e2e`
 * le joue **une fois pour tout le monde** (`tests/js/e2e/scenarios/attaque-cible.json`, 371 pas), et
 * chaque test d'ici le **reprend** par `resumeStaged()`.
 *
 * **Le scénario a été RE-DÉRIVÉ deux fois, et la seconde le dit mieux que la première.** La
 * recette ne change pas — celle de la task-40 mot pour mot : trente parties CPU vs CPU,
 * `session_decisions` interrogée pour le seul choix de cible d'une **capacité** du siège 0, et la
 * graine retenue est la plus courte des cinq qui la posent. Ce qui change est ce qui l'a périmé :
 *
 * | Date | Ce qui l'a périmé | Graine |
 * |---|---|---|
 * | 2026-09-02 (task-56) | les deux listes gagnent une entrante des `determiner` | 14 → **15** |
 * | 2026-09-06 (task-80) | `Lux Proving Grounds` joue TROIS `Ravenbloom Student`, que le SUJET d'un déclenchement rend exécutables — le siège CPU joue donc une autre partie dès le troisième tour, et n'amène plus aucune unité au Battlefield du Corsair | 15 → **4** |
 * | 2026-09-06 (task-85) | `Vanguard Attendant` entre PRÊTE dans les DEUX listes (359.2.c remplacée), donc le siège CPU garnit autrement : la capacité du Corsair DEMANDE sa cible dès son premier Move — la 355.10.d.2 ne tranche plus —, et le Battlefield final porte DEUX candidates au lieu de trois. **La graine ne bouge pas** : le scénario gagne le geste que le moteur réclame, il n'est pas re-dérivé | 4 → **4** |
 * | 2026-09-15 (task-128) | `Recruit the Vanguard` devient jouable en Showdown (347.1), donc le **Smart Pass** ne referme plus les fenêtres de la 347 : le siège tenu y est interrogé SIX fois et le script gagne autant de `showdown:pass_focus`. Le `target:` que la task-85 avait inséré est **retiré** — au rang où il vivait, l'attente vaut `discretionary` — et le Battlefield final porte **CINQ** candidates. **La graine ne bouge pas** | 4 → **4** |
 *
 * **Un scénario est un REJEU de gestes, donc un moteur qui change ce que le CPU fait le périme** —
 * c'est la contrepartie de `StagedScenario` `#rien-nest-fabrique`, et elle se paie en re-dérivant
 * plutôt qu'en fabriquant un plateau. Les sept autres scénarios du dossier ont passé la task-80
 * sans bouger : seul celui-ci dépend de ce que l'adversaire garnit.
 *
 * **DIX-NEUF décisions du relevé CPU n'étaient PAS rejouables par un humain** et avaient été
 * retirées (huit à la dérivation précédente) : ce sont des `chain:pass_priority` et des
 * `showdown:pass_focus` que le Smart Pass (338.1 / 347.2) accomplissait pour un siège humain sans
 * rien lui demander. **SIX sont revenues le 2026-09-15** : le Smart Pass ne tire que si l'offre du
 * siège ne porte QUE la passe, et ce n'est plus le cas ici — le script les joue donc lui-même.
 *
 * Comme partout dans ce dossier, **rien n'est compté en dur** : un plateau pré-monté sert plusieurs
 * passages, donc chaque test relit la question servie plutôt que de la supposer.
 *
 * <a id="ce-quon-eprouve"></a>
 * ## Ce que le navigateur seul peut dire
 *
 *  - **la question est posée PENDANT un Combat** — `data-state` finit par `closed` et commence par
 *    `showdown`, ce qu'aucune attente `target` de sort n'avait jamais montré : celle de la 7a naît
 *    d'une carte jouée en Main Phase ;
 *  - **la source est une CAPACITÉ**, donc la surimpression de la Chain la nomme par la carte qui la
 *    porte (`chain.items[].source`, 2026-08-25) et non par un item-carte ;
 *  - **« *here* » borne les candidates à la Location de la source** (359.3.f.1, 141.1.a.1) : les
 *    deux marquées sont au Battlefield du Corsair, et une unité adverse ailleurs ne l'est pas ;
 *  - **le clic vise**, et le journal le prouve — l'écran seul ne distingue pas « refusé » de
 *    « jamais parti » (§14.2).
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, journalOf, projectionOf, resumeStaged, settle } from './_game.js';

/** L'état que `tests/js/e2e/scenarios/attaque-cible.json` nomme. */
const ATTACK_STATE = 'attaque-cible';

/** La carte qui attaque — `Crackshot Corsair`, « *When I attack, deal 1 to an enemy unit here* ». */
const CORSAIR = 'ogn-130-298';

test('355.5.b — la question vient d’une CAPACITÉ, et elle est posée pendant un Combat', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, ATTACK_STATE);
    const projection = await projectionOf(page, sessionId);
    const detail = await targetDetail(page, sessionId);

    // La source est la carte qui PORTE la capacité (400), pas un carton sur la Chain.
    expect(detail.source.cardId).toBe(CORSAIR);

    // Un item Pending de sorte `ability` attend sa cible — c'est ce que la 355.8 exige pour le
    // poser sur la Chain, et c'est ce qui distingue ce producteur de celui de la 7a.
    const pending = projection.chain.items.filter((item) => item.card === null);
    expect(pending.length, 'la Chain doit porter l’item de capacité').toBeGreaterThan(0);
    expect(pending.some((item) => item.source && item.source.cardId === CORSAIR)).toBe(true);

    // 343.1 — un Combat est en cours, donc l'état est Showdown ET Closed (310.4). Aucune attente
    // `target` de ce dossier n'avait jamais été posée là.
    await expect(page.locator('#board')).toHaveAttribute('data-state', 'showdown closed');
    expect(projection.state.showdown).toBe(true);
    expect(projection.state.closed).toBe(true);

    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

test('359.3.f.1 — « here » borne les candidates à la Location de la SOURCE', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, ATTACK_STATE);
    const projection = await projectionOf(page, sessionId);
    const detail = await targetDetail(page, sessionId);

    // Où le Corsair se trouve, lu du plateau servi et jamais supposé.
    const location = locationOf(projection, detail.source.instanceId);
    expect(location, 'la source doit être à une Location du Board').toBeTruthy();

    // Toutes les candidates y sont, et toutes sont ADVERSES (355.9.b, `controller: enemy`).
    for (const candidate of detail.candidates) {
        expect(candidate.location).toBe(location);
        expect(candidate.instanceId.startsWith('p1')).toBe(true);
    }

    // Et la borne se voit par ce qu'elle EXCLUT : les unités adverses des autres Locations ne sont
    // pas marquées. C'est la moitié qu'un compte global vérifie mieux qu'une carte à la fois.
    const marked = detail.candidates.length;
    await expect(page.locator('#board .fx-target')).toHaveCount(marked);
    await expect(page.locator('#board [data-target-gesture]')).toHaveCount(marked);

    const enemiesElsewhere = enemyUnits(projection).filter((unit) => unit.location !== location);
    for (const unit of enemiesElsewhere) {
        await expect(cardFor(page, unit.instanceId)).not.toHaveClass(/fx-target/);
    }

    for (const candidate of detail.candidates) {
        const card = cardFor(page, candidate.instanceId);
        await expect(card).toHaveClass(/fx-target/);
        await expect(card).toHaveAttribute('title', /355\.8/);
    }
});

test('355.8 — le clic VISE la capacité, et le journal le prouve', async ({ page }) => {
    const { sessionId } = await resumeStaged(page, ATTACK_STATE);
    const detail = await targetDetail(page, sessionId);

    // La SECONDE candidate, jamais la première : `target.js` n'a aucune notion de « laquelle »,
    // donc désigner celle qu'un ordre de liste n'aurait pas prise est ce qui montre que c'est le
    // clic qui décide.
    const chosen = detail.candidates[detail.candidates.length - 1];
    const before = await chosenTargets(page, sessionId);

    await cardFor(page, chosen.instanceId).click();
    await settle(page);

    const journal = await journalOf(page, sessionId);
    const chose = journal.filter((row) => row.actionId === `target:${detail.stepIndex}:${chosen.instanceId}`);
    expect(chose.length).toBeGreaterThan(0);
    expect(await chosenTargets(page, sessionId)).toBeGreaterThan(before);

    // La question est close : la capacité est finalisée (383.3.b.1 n'a rien à payer ici), donc plus
    // rien n'est marqué et l'attente a changé de genre.
    await expect(page.locator('#board .fx-target')).toHaveCount(0);
    expect((await projectionOf(page, sessionId)).awaiting.kind).not.toBe('target');
    await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
});

/* ---- Repères -------------------------------------------------------------- */

/**
 * La question SERVIE — `awaiting.detail`, et rien qui la devine.
 *
 * Le checkpoint du scénario affirme déjà chaque valeur à la production, donc un moteur qui
 * déplacerait la partie fait rougir `make db-e2e` avant ce parcours.
 */
async function targetDetail(page, sessionId) {
    const { awaiting } = await projectionOf(page, sessionId);

    expect(awaiting.kind, 'l’état « attaque-cible » doit attendre une cible').toBe('target');
    expect(awaiting.detail, 'l’attente `target` sert toujours son détail (tranche 7a)').toBeTruthy();
    expect(awaiting.detail.candidates.length, '355.10.d.2 — une seule cible ne demande rien')
        .toBeGreaterThan(1);

    return awaiting.detail;
}

/** La carte d'une instance, où que le plateau la dessine. */
function cardFor(page, instanceId) {
    return page.locator(`#board [data-instance-id="${instanceId}"]`);
}

/** Toutes les unités du siège 1 sur le Board, avec la Location où la projection les range. */
function enemyUnits(projection) {
    return projection.battlefields.flatMap((field) => field.units
        .filter((unit) => unit.controller === 1)
        .map((unit) => ({ instanceId: unit.instanceId, location: `battlefield:${field.index}` })));
}

/** Où la projection range cette instance — `battlefield:{n}`, ou `null` si elle n'y est pas. */
function locationOf(projection, instanceId) {
    for (const field of projection.battlefields) {
        if (field.units.some((unit) => unit.instanceId === instanceId)) {
            return `battlefield:${field.index}`;
        }
    }

    return null;
}

/** Combien de choix de cible le journal de cette partie porte. */
async function chosenTargets(page, sessionId) {
    const journal = await journalOf(page, sessionId);

    return journal.filter((row) => String(row.actionId).startsWith('target:')).length;
}
