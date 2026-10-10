/*
 * LA CARTE QUI ATTEND SON PAIEMENT, DANS UN VRAI NAVIGATEUR — sous-tranche 5.3 de la task-19.
 *
 * Elle referme la moitié VISIBLE de 5.1 et de 5.2. La 5.2 avait livré le geste et constaté son
 * manque, mot pour mot : « *une carte posée à pool vide disparaît de l'écran* » — elle quitte la
 * main, va sur la Chain en Pending (354.1, 354.2), et rien ne la montrait. Ce fichier est ce qui
 * l'empêche de redisparaître, et ce qui garde la seconde sortie de l'attente `pay` : la reprise de
 * la 444.2.a, que la 358.5 achève.
 *
 * <a id="une-seule-partie"></a>
 * ## Une seule partie pour les six, et l'ordre est porteur
 *
 * Chaque montage traverse un vrai Setup Process, un Mulligan et au moins un tour de moteur : six
 * parties coûteraient six fois ce prix pour éprouver six moments du MÊME écran. Le fichier est donc
 * en `serial` sur une page partagée.
 *
 * L'ordre suit l'aller-retour du geste — poser, armer sans envoyer, reprendre — et **chaque
 * parcours rend la carte à la main avant le suivant** : c'est ce qui permet de la reposer, et c'est
 * aussi ce que la 358.5 promet (« *the actions taken in this process are undone* »). Un parcours qui
 * laisserait la carte sur la Chain ferait échouer le suivant pour une raison qui n'est pas la
 * sienne.
 *
 * <a id="la-graine"></a>
 * ## La graine 1, siège humain en 0 — la même que le glisser-déposer, et pour la même raison
 *
 * Un balayage de huit graines avait mesuré à la sous-tranche 5.2 la première Main Phase de chacune
 * où une carte devient offerte : la **1** est la plus courte. Le parcours ne code pourtant aucun
 * chiffre en dur — il cherche la première carte que la projection dit offerte (`offeredCard()`) et
 * lit le reste à payer dans la même projection. Une autre graine le rendrait plus lent, pas faux.
 *
 * <a id="pool-vide"></a>
 * ## Ici, on pose SANS avoir tapé — c'est l'inverse du parcours de la 5.2, et c'est le point
 *
 * ⚖️ de 5.1 : « le joueur tape ses runes D'ABORD, pose ensuite ». Poser trop tôt reste légal depuis
 * 5.1.2 et c'est exactement l'état que 5.3 rend : le Rune Pool ne couvre pas, la carte reste
 * Pending, et le moteur attend. Le parcours de la 5.2 contournait ce moment faute d'avoir quoi que
 * ce soit à regarder ; celui-ci l'exerce.
 *
 * <a id="le-double-clic-droit"></a>
 * ## « Deux clics droits » est un ARMEMENT, pas une fenêtre de temps
 *
 * Le navigateur ne connaît pas le double clic droit (`chain.js` `#armer-puis-confirmer`), et une
 * fenêtre de N millisecondes aurait été le seul nombre choisi de ce dossier. Le parcours éprouve
 * donc les deux moitiés de la machine : **un** clic droit n'envoie rien (et le JOURNAL le prouve,
 * pas l'écran), **deux** envoient.
 *
 * `legalActions` n'est lu nulle part, ici pas plus qu'ailleurs — `git grep` le vérifie. Le parcours
 * lit `awaiting`, `chain` et le journal, qui sont trois choses que le SERVEUR sert.
 */

import { expect, test } from '@playwright/test';

import {
    ERROR_TOAST,
    journalOf,
    offeredCard,
    openAndKeep,
    projectionOf,
    resumeUntilOwnMainPhase,
    settle,
    startGame,
} from './_game.js';

test.describe.configure({ mode: 'serial' });

/** Où les captures sont déposées — le même dossier que celles des sous-tranches précédentes. */
const SHOTS = 'test-results';

test.describe('354.2 + 445.2.a — la carte Pending, et sa reprise', () => {
    /** @type {import('@playwright/test').Page} */
    let page;
    /** L'identifiant de partie, pour relire la projection SERVIE (jamais pour fabriquer un état). */
    let sessionId = null;
    /** L'exemplaire que la projection offre, trouvé une fois et reposé par chaque parcours. */
    let offered = null;

    test.beforeAll(async ({ browser }) => {
        page = await browser.newPage();

        sessionId = await startGame(page, { label: 'chain', seed: 1, controllers: ['human', 'cpu'] });
        await openAndKeep(page, sessionId);
        await resumeUntilOwnMainPhase(page);

        // On avance de Main Phase en Main Phase jusqu'à ce que la projection OFFRE une carte. La
        // borne existe pour que le parcours échoue au lieu de tourner : la graine 1 en demande une
        // seule (`#la-graine`), dix sont très au-dessus de ce qu'une pioche peut coûter.
        for (let turn = 0; turn < 10 && offered === null; turn++) {
            offered = await offeredCard(page, sessionId);
            if (offered !== null) {
                break;
            }

            await page.locator('[data-end-turn]').click();
            await expect(page.locator('[data-resume]')).toBeVisible();
            await settle(page);
            await resumeUntilOwnMainPhase(page);
        }

        expect(offered, 'aucune carte offerte en dix tours — la partie a-t-elle changé de pioche ?')
            .not.toBeNull();
    });

    test.afterAll(async () => {
        // La page se ferme, la partie reste : elle porte `e2e:` et se retrouve dans `/sessions`.
        await page?.close();
    });

    /**
     * **1. Posée à pool vide, elle est RENDUE — là où 5.2 la voyait disparaître.**
     *
     * Quatre choses en même temps, et elles se tiennent : l'attente devient `pay` (444), l'hôte
     * Chain s'ouvre sur UNE face (celle de l'exemplaire posé), le mot du thème dit « EN ATTENTE »
     * avec sa règle, et le bandeau dit ce qu'il RESTE à payer — lu dans `awaiting.detail` et jamais
     * recalculé depuis le coût imprimé.
     */
    test('posée sans avoir tapé, la carte apparaît dans l’hôte Chain avec le mot et sa règle', async () => {
        await pose(page, offered.instanceId);

        const projection = await projectionOf(page, sessionId);
        expect(projection.awaiting.kind, 'le moteur devrait attendre un paiement (444)').toBe('pay');

        // Elle a QUITTÉ la main (354.1) : elle n'est plus dans l'éventail, elle est sur la Chain.
        await expect(page.locator(`[data-hand="p1"] [data-instance-id="${offered.instanceId}"]`)).toHaveCount(0);

        await expect(chain(page)).toBeVisible();
        await expect(chain(page).locator('.rb-bd__face')).toHaveCount(1);
        await expect(chain(page).locator(`[data-instance-id="${offered.instanceId}"]`)).toHaveCount(1);

        // §17 — la forme ne porte pas seule : le MOT du thème et la puce de règle.
        await expect(chain(page).locator('.rb-chain__state')).toContainText('EN ATTENTE');
        await expect(chain(page).locator('.rb-chain__state .rb-ruleref')).toHaveText('444');

        // Le VOILE est MONTRÉ depuis la tranche 8 — il l'était `hidden` jusque-là, parce qu'à
        // `z-index: 29` sur toute l'aire il prenait les clics des runes que le joueur doit
        // précisément taper. Le correctif n'est pas un `if` mais `pointer-events: none`
        // (`rb-bd-chain.css` 4.a) : un voile est une teinte, et une teinte qui vole les clics EST
        // la modale que §12.13 refuse d'en faire. Les deux moitiés sont vérifiées ici.
        await expect(page.locator('[data-chain-veil]')).toBeVisible();
        expect(await page.locator('[data-chain-veil]').evaluate((n) => getComputedStyle(n).pointerEvents))
            .toBe('none');

        // La TÊTE écrit le sens de résolution en toutes lettres — §12.13 refuse la flèche seule.
        await expect(chain(page).locator('.rb-chain__order')).toHaveText('résout du haut');

        // C4 — le décalage joue à l'ENTRÉE. `animationName` reste posé après la fin des 260 ms :
        // c'est un style calculé, pas un état d'exécution.
        const shift = await pendingFace(page).evaluate((node) => getComputedStyle(node).animationName);
        expect(shift, 'le C4 devrait marquer l’état Pending (`rb-bd-fx.css` `#c4`)').toBe('fx-glitch-shift');

        // Ce qu'il RESTE à payer, tel que le moteur le sert — le parcours lit le même champ que
        // l'écran plutôt que d'écrire un nombre en dur (`translate.js` `#reste-a-payer`).
        const due = projection.awaiting.detail;
        expect(due.energy, 'poser à pool vide devrait laisser de l’Energy à payer').toBeGreaterThan(0);
        await expect(page.locator('[data-awaiting] [data-remaining]'))
            .toContainText(`reste à payer : ${due.energy} Energy`);

        await page.screenshot({ path: `${SHOTS}/chain-pending.png` });
    });

    /**
     * **2. UN clic droit OUVRE LE MENU et n'envoie RIEN — et c'est le journal qui le prouve.**
     *
     * <a id="larmement-est-devenu-un-menu"></a>
     * Ce test éprouvait l'ARMEMENT jusqu'au 2026-08-25 : un clic droit posait `data-unplay-armed`,
     * un second envoyait. La parade répondait à un problème réel — le double clic droit n'existe
     * pas dans le navigateur, et une reprise partie sur un clic isolé d'un pavé tactile aurait été
     * refusée pour une raison que personne n'aurait reliée à son geste.
     *
     * Le ⚖️ n°1 de la task-32 la remplace par plus simple : le clic droit ouvre un **menu**, et
     * « Reprendre la carte » y est une entrée qu'on **lit avant de cliquer**. Un pavé tactile
     * bavard ouvre alors le menu deux fois au lieu d'envoyer deux reprises — la protection est
     * devenue structurelle au lieu d'être une machine d'état.
     *
     * **Ce que le test vérifie n'a pas changé** : ouvrir n'envoie rien, et seul le journal peut le
     * dire. Un état inchangé se lit aussi bien « rien n'est parti » que « quelque chose est parti
     * et a été refusé », et un toast d'erreur survit au geste suivant (§14.2).
     */
    test('un clic droit OUVRE le menu, un clic gauche ailleurs le referme, et rien n’est parti', async () => {
        const face = pendingFace(page);

        await face.click({ button: 'right' });

        const menu = page.locator('[data-context-menu]');
        await expect(menu).toBeVisible();
        // 444.2.a — l'entrée porte son nom et sa règle, là où l'armement ne portait qu'une marque.
        await expect(menu.locator('[data-menu-kind="unplay"]')).toHaveText('Reprendre la carte');
        await expect(menu.locator('[data-menu-kind="unplay"]')).toHaveAttribute('title', 'Règle 445.2.a');

        // Un clic gauche N'IMPORTE OÙ referme — ici sur le bandeau, hors du plateau, ce qui éprouve
        // au passage que l'écoute est bien posée sur `document` et pas sur `#board`.
        await page.locator('[data-status]').click();
        await expect(menu).toHaveCount(0);

        // Rien n'est parti, et la carte est toujours là.
        await expect(chain(page)).toBeVisible();
        expect(await unplays(page, sessionId), 'ouvrir un menu ne doit RIEN envoyer').toHaveLength(0);
        // Ni refus, ni panne : un geste qui n'a pas eu lieu n'a rien à dire au joueur (UX §22).
        await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
    });

    /**
     * **3. L'entrée du menu reprend la carte — 444.2.a → 358.5.**
     *
     * L'état d'après une reprise est celui d'avant la pose : la carte est rendue à `origin` (la
     * main, ici — 419.1.a), la Chain est vide, l'attente redevient celle de la Main Phase. Le
     * journal raconte le pas, parce que c'en est un : sans cette ligne, rien ne dirait qu'une carte
     * a été posée puis reprise.
     */
    test('l’entrée « Reprendre la carte » la reprend : elle revient en main, et le journal le raconte', async () => {
        const face = pendingFace(page);

        await face.click({ button: 'right' });
        await page.locator('[data-context-menu] [data-menu-kind="unplay"]').click();
        await settle(page);

        await expect(chain(page)).toBeHidden();
        await expect(page.locator(`[data-hand="p1"] [data-instance-id="${offered.instanceId}"]`)).toHaveCount(1);

        const projection = await projectionOf(page, sessionId);
        expect(projection.awaiting.kind, 'la Main Phase devrait avoir repris (411.1)').toBe('discretionary');

        const row = (await unplays(page, sessionId)).at(-1);
        expect(row, 'aucune reprise dans le journal').toBeTruthy();
        // `kind: pay` parce que c'est une réponse de plus à la MÊME attente, et `rule: 444.2.a`
        // parce que c'est la règle du GESTE : la 444.2.a autorise à renoncer, la 444.2.c à taper.
        expect(row.kind).toBe('pay');
        expect(row.rule).toBe('445.2.a');
        // Un humain a décidé lui-même : l'absence de stratégie n'est pas une stratégie manquante.
        expect(row.decidedBy).toBeNull();
        // 5.1.4 — la zone d'où la carte était partie, et où le moteur vient de la rendre.
        expect(row.detail.origin).toBe('hand');
        expect(row.outcome).toBe('accepted');
    });

    /**
     * **4. Les runes reviennent avec la carte — l'option A du ⚖️ de 5.1.5.**
     *
     * Reviennent celles dont le produit est ENCORE dans le pool. Le parcours tape UNE rune sur les
     * quatre que la carte demande, donc le reste à payer est non nul, l'Energy ajoutée est intacte,
     * et la reprise la rend prête (`detail.returned.readied`). C'est la moitié du geste qu'aucun
     * clic ne montre : sans le journal, « elle est prête » ne dirait pas *pourquoi*.
     */
    test('une rune tapée pour rien revient PRÊTE, et le journal la nomme', async () => {
        // Au CLAVIER, et c'est un constat de la sous-tranche 5.2 plutôt qu'un raccourci d'écriture :
        // la main du spectateur est un overlay `position: fixed` qui RECOUVRE la rangée de runes du
        // siège du bas, et Chromium refuse donc le clic. `runes.js` `#le-clavier` écrit exactement
        // ce chemin-là.
        const rune = page
            .locator('[data-runes="p1"] .rb-bd__face[data-rune-gesture]:not([data-exhausted])')
            .first();
        const runeId = await rune.getAttribute('data-instance-id');

        // `toBeFocused()` AVANT la touche : un passage complet a montré un `focus()` qui n'avait pas
        // pris, et la frappe n'était jamais devenue une Command (`session-drag.spec.js`).
        await rune.focus();
        await expect(rune).toBeFocused();
        await rune.press('Enter');
        await expect(page.locator(`[data-runes="p1"] [data-instance-id="${runeId}"][data-exhausted]`))
            .toHaveCount(1);
        await settle(page);

        await pose(page, offered.instanceId);

        const due = (await projectionOf(page, sessionId)).awaiting.detail;
        expect(due.energy, 'une rune ne devrait pas suffire à payer cette carte').toBeGreaterThan(0);

        const face = pendingFace(page);
        await face.click({ button: 'right' });
        await page.locator('[data-context-menu] [data-menu-kind="unplay"]').click();
        await settle(page);

        // La rune est REDRESSÉE — aucune règle ne redresse à la demande (315.1.b le fait à l'Awaken
        // Phase) : c'est la 358.5 qui défait l'acte, et le retour des runes qui va avec.
        await expect(page.locator(`[data-runes="p1"] [data-instance-id="${runeId}"]:not([data-exhausted])`))
            .toHaveCount(1);

        const row = (await unplays(page, sessionId)).at(-1);
        expect(row.detail.returned.readied, 'la rune reprise devrait être nommée dans le journal')
            .toContain(runeId);
        await expect(page.locator(`[data-hand="p1"] [data-instance-id="${offered.instanceId}"]`)).toHaveCount(1);
    });

    /**
     * **5. Au clavier : la touche Menu contextuel ouvre le MÊME menu.**
     *
     * Ce n'est pas une lettre choisie pour sa mnémonique — le geste souris EST un clic droit, donc
     * son nom au clavier est la touche qui ouvre un menu contextuel (`src/Plugin/Riftbound/.agent/plateau.md#touches`,
     * point 3 : `Menu` garde son sens natif). Une carte de plateau est un `<div>`, donc elle ne
     * serait pas focalisable sans le `tabindex` que la marque pose.
     *
     * **Elle ouvrait un ARMEMENT jusqu'au 2026-08-25** et ouvre désormais le menu, comme le clic
     * droit : la souris et le clavier atteignent le même composant, ce qui est la seule façon de
     * garantir qu'aucun geste n'existe pour l'un et pas pour l'autre. C'est aussi ce qui a permis
     * de retirer l'idiome `ContextMenu || (shiftKey && F10)` de `runes.js` et de `chain.js`, où il
     * était recopié deux fois : il vit une seule fois, dans `context-menu.js`.
     */
    test('au clavier : la touche Menu contextuel ouvre le menu, et son entrée reprend', async () => {
        await pose(page, offered.instanceId);

        const face = pendingFace(page);
        await face.focus();
        await expect(face).toBeFocused();

        await face.press('ContextMenu');

        const menu = page.locator('[data-context-menu]');
        await expect(menu).toBeVisible();

        await menu.locator('[data-menu-kind="unplay"]').click();
        await settle(page);

        await expect(chain(page)).toBeHidden();
        await expect(page.locator(`[data-hand="p1"] [data-instance-id="${offered.instanceId}"]`)).toHaveCount(1);
    });

    /**
     * **6. `prefers-reduced-motion` retire le DÉCALAGE et laisse les SCANLINES.**
     *
     * Le test de §15.10bis décide, et il décide dans les deux sens : couper le décalage ne perd
     * rien (le mot et l'hôte portent l'état), les scanlines sont statiques et sont la moitié qui
     * INFORME — les couper retirerait la marque de l'état Pending à qui a réglé son système ainsi.
     */
    test('en mouvement réduit, le décalage ne joue pas et la marque reste', async () => {
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await pose(page, offered.instanceId);

        const face = pendingFace(page);
        expect(await face.evaluate((node) => getComputedStyle(node).animationName)).toBe('none');

        // Les scanlines, elles, sont toujours là — c'est le `::after` du C4.
        const scanlines = await face.evaluate((node) => getComputedStyle(node, '::after').backgroundImage);
        expect(scanlines, 'les scanlines portent l’état et ne dépendent d’aucun mouvement')
            .toContain('repeating-linear-gradient');

        await expect(chain(page).locator('.rb-chain__state')).toContainText('EN ATTENTE');
        await page.screenshot({ path: `${SHOTS}/chain-reduced-motion.png` });

        await page.emulateMedia({ reducedMotion: null });
    });
});

/* ---- Repères -------------------------------------------------------------- */

/** L'hôte de la surimpression de chaîne — vide et `hidden` tant qu'aucune carte n'attend. */
function chain(page) {
    return page.locator('[data-chain]');
}

/** La face Pending REPRENABLE : la marque est la seule porte du geste, comme pour une rune. */
function pendingFace(page) {
    return page.locator('[data-chain] [data-unplay]');
}

/** Les lignes de journal d'une reprise, dans l'ordre où elles ont été écrites. */
async function unplays(page, sessionId) {
    return (await journalOf(page, sessionId)).filter((row) => String(row.actionId).startsWith('unplay:'));
}

/**
 * Poser une carte de la main sur sa Base, à pool vide — `play:{instance}:base` (353 + 355.2.a).
 *
 * Les trois événements sont DISPATCHÉS avec un `DataTransfer` réel, pour la raison mesurée à la
 * sous-tranche 5.2 (`session-drag.spec.js` `#pourquoi-pas-dragto`). Ce que ça n'éprouve pas — que
 * Chromium veuille bien DÉMARRER un glissé — est gardé par le parcours du glisser-déposer, qui en
 * fait un vrai ; ici, ce qu'on veut voir est ce qui arrive APRÈS le dépôt.
 */
async function pose(page, instanceId) {
    const transfer = await page.evaluateHandle(() => new DataTransfer());
    const card = page.locator(`[data-hand="p1"] [data-instance-id="${instanceId}"]`);
    const base = page.locator('[data-base="p1"]').locator('xpath=ancestor::*[contains(@class,"rb-bd__slot")][1]');

    await card.dispatchEvent('dragstart', { dataTransfer: transfer });
    await base.dispatchEvent('dragover', { dataTransfer: transfer });
    await base.dispatchEvent('drop', { dataTransfer: transfer });

    // On attend la CONSÉQUENCE et jamais `settle()` seul : celui-ci passe immédiatement tant que la
    // vue n'a pas eu le temps de se marquer `[data-driving]`, et le geste suivant tomberait dans le
    // garde du canal — une seule Command en vol — pour être **silencieusement** abandonné.
    await expect(page.locator('[data-chain] [data-instance-id]')).toHaveCount(1);
    await settle(page);
}
