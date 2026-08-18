/*
 * POSER UNE CARTE DANS UN VRAI NAVIGATEUR — la sous-tranche 5.2 de la task-19, et le retour du
 * parcours qui a décidé la task-17.
 *
 * Le glisser-déposer avait été livré une première fois « validé par lecture », et le premier
 * passage en navigateur a trouvé en dix minutes qu'une `<img>` est **nativement glissable** :
 * saisir une carte démarrait le drag natif de l'illustration — fantôme sous la souris, curseur
 * d'interdiction — sans qu'aucun gestionnaire ne tourne. Le correctif vit désormais dans
 * `cards.js` (`#draggable-false`), **posé avant qu'un geste existe**, et le premier test de ce
 * fichier est ce qui l'empêche de repartir. Aucune assertion de source ne pouvait l'attraper :
 * `draggable` par défaut n'est pas une ligne de code, c'est une ligne ABSENTE.
 *
 * <a id="pourquoi-pas-dragto"></a>
 * ## Pourquoi le glissé est DISPATCHÉ et non synthétisé — mesuré, pas préféré
 *
 * `locator.dragTo()` est la voie normale et elle marche : éprouvée dans ce même conteneur sur une
 * page synthétique, elle produit bien `dragstart` / `dragover` / `drop`. **Sur la vue de partie,
 * elle ne rend jamais la main** — ni avec `sourcePosition`, ni avec `force`, ni avec un `timeout`
 * explicite, qui n'est pas honoré : le blocage est dans l'interception de glissé du protocole, pas
 * dans la boucle d'actionnabilité de Playwright. Trois passages l'avaient constaté à la task-17, et
 * rien n'a changé côté outillage.
 *
 * On dispatche donc les trois événements avec un `DataTransfer` réel et partagé. Ce que ça éprouve
 * reste l'essentiel — les gestionnaires du module, le vrai DOM, les `closest()`, le marquage des
 * cases, l'identifiant composé et la Command envoyée. Ce que ça n'éprouve pas est nommé : que
 * Chromium veuille bien DÉMARRER le glissé. Et c'est précisément la moitié que le premier test
 * garde autrement, par l'attribut `draggable` lui-même.
 *
 * <a id="une-seule-partie"></a>
 * ## Une seule partie pour les quatre, et dans cet ordre
 *
 * Chaque montage traverse un vrai Setup Process, un Mulligan et deux tours de moteur : quatre
 * parties coûteraient quatre fois ce prix pour éprouver quatre moments du MÊME écran. Le fichier
 * est donc en `serial` sur une page partagée.
 *
 * **L'ordre est porteur** : les deux REFUS viennent avant la réussite, parce qu'un `422` ne change
 * rien à l'état — la carte reste en main et sert au test suivant — là où le dépôt réussi la fait
 * partir pour de bon.
 *
 * <a id="la-graine"></a>
 * ## La graine est choisie sur une MESURE, et le parcours ne suppose rien d'elle
 *
 * Une partie ne devient intéressante qu'au moment où une carte de la main est réellement offerte,
 * et ce moment dépend de la pioche. Un balayage de huit graines par l'API (créer, mulligan, passer,
 * relire) a mesuré la première Main Phase de chacune où `unplayable === null` apparaît : la graine
 * **1** est la plus courte des huit — un seul tour passé, `Vanguard Sergeant` (4 Energy) offerte
 * sur cinq runes.
 *
 * Le parcours ne code pourtant **aucun** de ces chiffres en dur : il relance jusqu'à sa propre Main
 * Phase, cherche la première carte que la projection dit offerte, et lit son coût dans la même
 * projection pour savoir combien de runes taper. La graine ne fait que rendre l'attente courte —
 * si elle changeait, le parcours mettrait plus longtemps, il ne mentirait pas.
 *
 * <a id="pourquoi-taper-dabord"></a>
 * ## On tape les runes AVANT de poser, et c'est la séquence décidée
 *
 * ⚖️ de la sous-tranche 5.1 (Raulnet, 2026-08-17) : « le joueur tape ses runes D'ABORD, pose
 * ensuite, le moteur paie depuis le pool ou refuse ». Poser sans avoir tapé est légal aussi — la
 * carte reste alors Pending et le moteur attend les taps (5.1.2) — mais **le plateau ne la montre
 * nulle part** : la Chain n'a aucun rendu avant la tranche 8, et la carte grisée est la
 * sous-tranche 5.3. Un parcours qui poserait à pool vide n'aurait donc rien à regarder, ce qui est
 * un constat de cette tranche et pas une limite du geste.
 *
 * `unplayable === null` est lu comme **affordance servie** et jamais comme légalité recalculée :
 * c'est ce que `.agent/routing.md` en dit, et c'est ce que le front lui-même n'utilise pas.
 * `legalActions` n'est lu nulle part, ici pas plus qu'ailleurs — `git grep` le vérifie.
 */

import { expect, test } from '@playwright/test';

import { ERROR_TOAST, openAndKeep, resumeUntilOwnMainPhase, settle, startGame } from './_game.js';

test.describe.configure({ mode: 'serial' });

/** Où les captures sont déposées — le même dossier que celles de l'addendum A1. */
const SHOTS = 'test-results';

test.describe('353 + 355.2 — poser une carte par glisser-déposer', () => {
    /** @type {import('@playwright/test').Page} */
    let page;
    /** L'identifiant de partie, pour relire la projection SERVIE (jamais pour fabriquer un état). */
    let sessionId = null;
    /** L'exemplaire que la projection offre, trouvé une fois et posé par le dernier test. */
    let offered = null;
    /** La ligne de détail du premier refus — le dernier test vérifie qu'elle a SURVÉCU. */
    let refusalMeta = null;

    test.beforeAll(async ({ browser }) => {
        page = await browser.newPage();

        sessionId = await startGame(page, { label: 'drag', seed: 1, controllers: ['human', 'cpu'] });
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
     * **La non-régression du 2026-08-16.** Deux moitiés, et il faut les deux :
     *
     * - AUCUNE illustration du plateau ni des mains n'est glissable. Remettre `node.draggable`
     *   à son défaut dans la fabrique `image()` de `cards.js` fait rougir cette assertion ;
     * - aucune source de glissé n'est une `<img>`. C'est l'autre bout du même défaut : le fantôme
     *   n'apparaissait que parce que le drag natif remonte à l'ancêtre glissable le plus proche, et
     *   une illustration glissable EST cet ancêtre.
     */
    test('aucune illustration n’est jamais une source de glissé', async () => {
        const images = page.locator('#board img.rb-bd__img, [data-hand] img.rb-bd__img');
        await expect(images.first()).toBeVisible();

        const draggableImages = await images.evaluateAll(
            (nodes) => nodes.filter((node) => node.draggable).map((node) => node.alt),
        );

        expect(
            draggableImages,
            'une `<img>` est nativement glissable : celles-ci démarreraient le drag NATIF de leur '
            + 'illustration, un geste que personne n’écoute (`cards.js` `#draggable-false`)',
        ).toEqual([]);

        const sources = await page.locator('#board [draggable="true"], [data-hand] [draggable="true"]')
            .evaluateAll((nodes) => nodes.map((node) => node.tagName.toLowerCase()));

        expect(sources.filter((tag) => tag === 'img')).toEqual([]);
        expect(sources.length, 'la main du spectateur doit être saisissable').toBeGreaterThan(0);
    });

    /**
     * **TOUTE la main se saisit, et les quatre cibles s'allument à la saisie.**
     *
     * C'est le critère de recette de la sous-tranche rendu observable : le front ne filtre rien.
     * Le nombre de cartes glissables est celui de la main servie — y compris les cartes que la
     * projection dit `unplayable` —, et les quatre cases s'allument sans qu'aucune légalité soit
     * consultée (la 355.2.a « *a Battlefield the controller controls* » est au moteur).
     */
    test('toute la main est saisissable, et les quatre cibles s’allument à la SAISIE', async () => {
        const described = await handOf(page, sessionId);
        const blocked = described.filter((card) => card.unplayable !== null).length;

        expect(blocked, 'la main de ce parcours doit contenir des cartes NON offertes, sinon il ne '
            + 'prouve pas qu’elles se saisissent quand même').toBeGreaterThan(0);
        await expect(page.locator('[data-hand="p1"] [draggable="true"]')).toHaveCount(described.length);

        // Rien n'est allumé au repos : `.fx-drop` est la marque de RFT-UX-004, et elle ne se pose
        // que pendant un glissé.
        await expect(page.locator('#board .fx-drop')).toHaveCount(0);
        // Les cibles, elles, sont marquées à chaque ÉTAT et non au glissé — c'est ce qui permettra
        // au chemin clavier (5.2.x) de les énumérer sans avoir à saisir une carte.
        await expect(page.locator('#board [data-drop]')).toHaveCount(4);

        const transfer = await page.evaluateHandle(() => new DataTransfer());
        await cardOf(page, offered.instanceId).dispatchEvent('dragstart', { dataTransfer: transfer });

        // Quatre cases : la Base du spectateur, les deux Battlefields, et l'aire.
        await expect(page.locator('#board .fx-drop')).toHaveCount(4);
        await expect(baseOf(page)).toHaveClass(/fx-drop/);
        await expect(page.locator('.rb-bd__play.fx-drop')).toHaveCount(1);
        // Et la carte saisie porte la marque que le thème avait posée D'AVANCE (`rb-bd-hand.css`).
        await expect(cardOf(page, offered.instanceId)).toHaveClass(/is-dragging/);

        await page.locator('#board [data-battlefield="0"]').dispatchEvent('dragover', { dataTransfer: transfer });
        // `.is-over` dit « c'est ICI que ça tombera », et elle est SEULE : la spécificité de
        // `closest()` fait qu'une case de Battlefield l'emporte sur l'aire qui la contient.
        await expect(page.locator('#board .is-over')).toHaveCount(1);
        await expect(page.locator('#board [data-battlefield="0"]')).toHaveClass(/is-over/);

        await page.screenshot({ path: `${SHOTS}/drag-en-vol.png` });

        await cardOf(page, offered.instanceId).dispatchEvent('dragend', { dataTransfer: transfer });
        await expect(page.locator('#board .fx-drop')).toHaveCount(0);
        await expect(page.locator('#board .is-over')).toHaveCount(0);
        await expect(cardOf(page, offered.instanceId)).not.toHaveClass(/is-dragging/);
    });

    /**
     * **Une unité lâchée dans l'aire compose `play:{instance}` — et le moteur refuse.**
     *
     * C'est le cœur de la sous-tranche : le front ne sait pas si la carte est une unité ou un sort,
     * donc il compose depuis la case et laisse dire. La 355.2 exige une Location « *For Units* », et
     * l'identifiant sans destination n'est pas dans l'énumération du moteur — le refus est donc
     * l'appartenance, avec sa règle citée dans la boîte du plateau.
     */
    test('une unité lâchée dans l’AIRE part quand même, et revient en 422 lisible', async () => {
        const transfer = await page.evaluateHandle(() => new DataTransfer());
        const card = cardOf(page, offered.instanceId);
        const arena = page.locator('.rb-bd__play');

        await card.dispatchEvent('dragstart', { dataTransfer: transfer });
        await arena.dispatchEvent('dragover', { dataTransfer: transfer });
        await arena.dispatchEvent('drop', { dataTransfer: transfer });

        const toast = page.locator(ERROR_TOAST);
        await expect(toast).toBeVisible();
        // Le code fermé et la règle, tels que le moteur les a servis — le front n'en compose aucun.
        // Ils tiennent dans la même ligne de détail depuis le 2026-08-19 (§14.2, `.rb-toast__meta`),
        // là où la boîte du gabarit en faisait deux puces.
        await expect(toast.locator('.rb-toast__meta')).toHaveText(/^\[action_not_offered\] · \S+$/);
        // La phrase est celle de la table d'`api.js`, jamais le code recopié : le toast ne traduit
        // rien et n'ajoute aucun mot à ce que le serveur a dit.
        await expect(toast.locator('.rb-toast__msg')).toHaveText('Cette action n’est plus proposée.');

        // Retenue pour le test qui suit : c'est elle qui doit avoir SURVÉCU au rafraîchissement.
        refusalMeta = await toast.locator('.rb-toast__meta').textContent();

        // Le refus ne change RIEN : la carte est encore en main, et les marques sont retombées.
        await expect(card).toHaveCount(1);
        await expect(page.locator('#board .fx-drop')).toHaveCount(0);
    });

    /**
     * **Un Battlefield qu'on ne contrôle pas est une case comme les autres — pour le front.**
     *
     * 355.2.a n'ouvre un Battlefield qu'à son contrôleur ; personne n'en contrôle aucun à ce
     * moment de la partie. La case s'allume quand même et le dépôt part : c'est le contraire de
     * l'ancien module, qui n'allumait que les destinations offertes et faisait donc appliquer la
     * règle par le navigateur — le joueur ne lisait jamais pourquoi.
     */
    test('un Battlefield non contrôlé s’allume, le dépôt part, et le moteur refuse (355.2.a)', async () => {
        const transfer = await page.evaluateHandle(() => new DataTransfer());
        const card = cardOf(page, offered.instanceId);
        const field = page.locator('#board [data-battlefield="1"]');

        await card.dispatchEvent('dragstart', { dataTransfer: transfer });
        await expect(field).toHaveClass(/fx-drop/);
        await field.dispatchEvent('dragover', { dataTransfer: transfer });
        await field.dispatchEvent('drop', { dataTransfer: transfer });

        // Un second refus. S'il porte le MÊME code et donc la même phrase que celui du test
        // précédent, la pile le FUSIONNE et affiche `×2` au lieu d'une seconde ligne (§14.2) — d'où
        // un `first()` plutôt qu'un compte : ce parcours n'a pas à figer lequel des deux se produit.
        await expect(page.locator(ERROR_TOAST).first()).toBeVisible();
        await expect(card).toHaveCount(1);
    });

    /**
     * **Le dépôt réussi : on tape, on pose, l'unité entre à la Base.**
     *
     * La séquence est celle du ⚖️ de 5.1 (`#pourquoi-taper-dabord`) : les runes d'abord, la carte
     * ensuite, et le moteur paie depuis le pool — un seul pas, la carte quitte la main et apparaît
     * sur la Base (359.2.c). Le nombre de taps vient du **coût servi** dans la projection, jamais
     * d'une constante de ce fichier.
     */
    test('taper puis poser sur sa Base joue la carte, et les marques retombent', async () => {
        const cost = offered.energy ?? 0;
        expect(cost, 'la carte offerte doit avoir un coût en Energy à taper').toBeGreaterThan(0);

        // <a id="taps-au-clavier"></a>
        // **Les runes sont tapées au CLAVIER, et c'est un constat de ce parcours et non un
        // raccourci d'écriture** : à ce moment de la partie, la main du spectateur — un overlay
        // `position: fixed` posé au bas de la fenêtre (`rb-bd-hand.css`) — RECOUVRE la rangée de
        // runes du siège du bas, qui est le bord extérieur de son BoardPlayer. Chromium refuse donc
        // le clic (« *subtree intercepts pointer events* », mesuré : 562 tentatives) et la 164.2
        // devient injouable à la souris dès que la main est assez grande. `runes.js` `#le-clavier`
        // écrit exactement ce chemin-là, et le parcours des runes le garde déjà — on l'emprunte.
        //
        // **On attend aussi la CONSÉQUENCE de chaque tap**, jamais `settle()` seul : celui-ci passe
        // immédiatement tant que la vue n'a pas eu le temps de se marquer `[data-driving]`
        // (`_game.js`), donc le geste suivant tomberait dans le garde du canal — une seule Command
        // en vol — et serait **silencieusement** abandonné (`Dropped`, muet par contrat, UX §22).
        for (let tap = 0; tap < cost; tap++) {
            const rune = page
                .locator('[data-runes="p1"] .rb-bd__face[data-rune-gesture]:not([data-exhausted])')
                .first();
            const runeId = await rune.getAttribute('data-instance-id');

            // `toBeFocused()` AVANT la touche, et ce n'est pas une ceinture de plus : un passage
            // complet a montré un `focus()` qui n'avait pas pris — le journal de la partie ne
            // portait AUCUNE ligne `add:`, donc la frappe n'était jamais devenue une Command. C'est
            // l'assertion que le parcours des runes posait déjà entre les deux (`session-runes`), et
            // elle attend au lieu de supposer. `locator.press()` refocalise dans le même
            // aller-retour, ce que `page.keyboard` ne peut pas garantir.
            await rune.focus();
            await expect(rune).toBeFocused();
            await rune.press('Enter');
            await expect(page.locator(`[data-runes="p1"] [data-instance-id="${runeId}"][data-exhausted]`))
                .toHaveCount(1);
            await settle(page);
        }

        // <a id="le-toast-reste"></a>
        // **Le refus des deux tests précédents est TOUJOURS affiché**, et c'est le revirement de
        // §14.2 (2026-08-19) rendu observable. `refresh()` appelait `chrome.notice(null)` et
        // effaçait le message au coup suivant, au motif qu'« il décrivait un état qu'on vient de
        // remplacer » ; chacun des taps ci-dessus a relu l'état, donc l'ancienne boîte serait vide
        // ici. Une erreur nomme un REFUS et pas un état : rien ne l'invalide parce que le plateau a
        // bougé, et WCAG 2.1 critère 2.2.1 interdit qu'elle parte sur une minuterie qu'on ne
        // contrôle pas. Elle attend qu'on la ferme — ce que le parcours des runes exerce.
        expect(refusalMeta, 'le test du refus n’a pas relevé la ligne de détail').not.toBeNull();
        await expect(page.locator(`${ERROR_TOAST} .rb-toast__meta`).first()).toHaveText(refusalMeta);

        // <a id="la-pile-degage"></a>
        // **Et elle DÉGAGE la main**, qui est justement ce qu'on va glisser. §14.2 remonte la pile
        // au-dessus d'elle « parce qu'un toast par-dessus masquerait des cartes jouables », par une
        // variable — `--bd-hand-h`, que le thème lit avec un repli de 150 px. Elle n'était définie
        // nulle part et le repli était COURT : mesuré ici, le haut de la main est à 178 px du bas de
        // la fenêtre et la pile s'arrêtait à 174. `app.css` pose la mesure, cette assertion la garde,
        // et c'est le seul endroit du dossier où une géométrie est éprouvée plutôt que lue.
        const clearance = await page.evaluate(() => {
            const hand = document.querySelector('.rb-bd-hand--bottom').getBoundingClientRect();
            const pile = document.querySelector('[data-toasts] .rb-toast').getBoundingClientRect();

            return Math.round(hand.top - pile.bottom);
        });
        expect(clearance, `la pile empiète de ${-clearance} px sur la main`).toBeGreaterThanOrEqual(0);

        const card = cardOf(page, offered.instanceId);
        const base = baseOf(page);

        // <a id="vrai-glisse"></a>
        // **Un VRAI glissé, et pas trois événements dispatchés** — c'est la seule ligne de ce fichier
        // qui éprouve que Chromium veut bien DÉMARRER le geste, et c'est celle qui manquait le
        // 2026-08-18 : le module posait `is-dragging` (`pointer-events: none`) sur la carte source
        // pendant `dragstart`, Chromium annulait le glissé sur-le-champ (aucun fantôme, `dragend`
        // sans `dragover`), et les quatre parcours à événements dispatchés restaient verts — il n'y
        // a pas de session de glissé à annuler quand on dispatche. Raulnet l'a trouvé à la main
        // (« je maintiens le clic, la carte ne suit pas la souris ») ; `drag.js` `#marques-differees`
        // le corrige. Playwright intercepte le drag par CDP, donc `dragTo()` fait le vrai chemin —
        // et un `dragTo()` qui ne rend jamais la main est le symptôme du bug, ce que la task-17
        // avait constaté sans l'expliquer.
        await card.dragTo(base, { timeout: 15_000 });

        // La carte QUITTE la main et entre à la Base — c'est le seul état que ce test affirme, et
        // c'est celui que 359.2.c décrit pour un permanent.
        await expect(card).toHaveCount(0, { timeout: 30_000 });
        await expect(page.locator(`[data-base="p1"] [data-instance-id="${offered.instanceId}"]`)).toHaveCount(1);

        // Et les deux marques sont retombées : un `.fx-drop` qui survivrait au geste promettrait un
        // lâcher que plus rien n'accepte.
        await expect(page.locator('#board .fx-drop')).toHaveCount(0);
        await expect(page.locator('#board .is-over')).toHaveCount(0);

        await page.screenshot({ path: `${SHOTS}/drag-posee.png` });
    });
});

/* ---- Repères -------------------------------------------------------------- */

/** La carte de la main du spectateur, par son exemplaire. */
function cardOf(page, instanceId) {
    return page.locator(`[data-hand="p1"] [data-instance-id="${instanceId}"]`);
}

/**
 * La case de la Base du spectateur — le `.rb-bd__slot` qui porte son flux.
 *
 * C'est ce dernier que le thème sait allumer (`.rb-bd__slot.fx-drop`, section 30), et c'est aussi
 * lui que `drag.js` marque. Le côté est `p1` parce que ce parcours monte le siège humain en
 * position 0 ; la moitié basse est celle du siège 0 et non celle du joueur.
 */
function baseOf(page) {
    return page.locator('[data-base="p1"]').locator('xpath=ancestor::*[contains(@class,"rb-bd__slot")][1]');
}

/** La main du spectateur, telle que la projection la DÉCRIT (108.7, 128). */
async function handOf(page, sessionId) {
    const payload = await (await page.request.get(`/api/sessions/${sessionId}/state`)).json();
    const projection = payload.data.projection;

    return projection.seats.find((seat) => seat.index === projection.viewerSeat).hand ?? [];
}

/**
 * La première carte que la projection OFFRE, ou `null`.
 *
 * `unplayable === null` est l'affordance servie (`.agent/routing.md`) : le parcours lit ce que le
 * serveur a décidé, exactement comme un joueur lirait sa main. Il ne consulte pas `legalActions` —
 * ce champ n'est lu nulle part dans `public/js` ni ici, et un `git grep` le vérifie.
 */
async function offeredCard(page, sessionId) {
    return (await handOf(page, sessionId)).find((card) => card.unplayable === null) ?? null;
}
