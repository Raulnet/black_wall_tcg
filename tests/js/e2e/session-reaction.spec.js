/*
 * LA FENÊTRE DE RÉACTIONS DANS UN VRAI NAVIGATEUR — sous-tranche 5.4 de la task-19.
 *
 * Elle referme la dernière fenêtre du moteur que cet écran ne rendait pas. Depuis la task-04 un
 * sort finalisé *lingers* sur la Chain et la 359.3.c ouvre la fenêtre ; depuis la task-12 elle offre
 * les **deux** gestes de la 338.1, et le Smart Pass fait qu'un humain **sans** Reaction payable ne
 * la voit jamais — le moteur passe pour lui. Quand il la voit, c'est donc qu'il a une réponse ; or
 * l'écran n'avait ni bandeau, ni bouton, ni le sort visé : le joueur lisait « attend {lui} —
 * reaction § 309.1.a » et rien d'autre.
 *
 * <a id="une-seule-partie"></a>
 * ## Une seule partie pour les trois, et l'ordre est porteur
 *
 * Chaque montage traverse un vrai Setup Process, un Mulligan, plusieurs tours de moteur et un sort
 * payé à la main : trois parties coûteraient trois fois ce prix pour éprouver trois moments de la
 * MÊME fenêtre. Le fichier est donc en `serial` sur une page partagée.
 *
 * L'ordre suit la fenêtre elle-même : elle s'ouvre (on la lit), on y **joue** une Reaction puis on
 * la **reprend** (ce qui rouvre la fenêtre inchangée — 444.2.a → 358.5), on **passe** (ce qui la
 * ferme). Le dernier parcours est le seul qui la consomme, et c'est pour ça qu'il est dernier.
 *
 * <a id="le-montage"></a>
 * ## Le montage — c'est le JOUEUR qui ouvre la fenêtre, et c'est le chemin le plus court
 *
 * Balayage mesuré (voir le rapport de livraison de la 5.4) : en laissant le siège humain se
 * contenter de finir ses tours, la fenêtre ne s'ouvre qu'au **tour 23** de la partie la plus
 * rapide — le sort qui la déclenche est un `Final Spark` (8 Energy) que la machine ne peut pas
 * payer plus tôt. Un parcours de plus de deux cents pas de moteur pour voir un bandeau serait un
 * parcours dont la moitié du temps ne prouve rien.
 *
 * Le chemin court est celui-ci : **le joueur joue lui-même un sort**. `Consult the Past`
 * (ogn-083-298) coûte 4 Energy, porte `[Reaction]` (813.1.c.1) et fait partie des douze cartes que
 * le moteur sait exécuter. On tape quatre runes, on le pose — il finalise (359.3), donc son
 * contrôleur reçoit Priority (337.4) — et il reste au joueur une seconde Reaction payable sur les
 * runes encore prêtes, donc le Smart Pass ne s'applique pas et la fenêtre s'ouvre **sur lui**.
 *
 * Aucun état n'est fabriqué : tout passe par l'écran (le clavier pour les runes, un glissé pour la
 * carte) ou par les routes que le projet possède déjà. La partie est jouée, pas montée.
 *
 * <a id="zero-ligne"></a>
 * ## Jouer une Reaction dans la fenêtre n'a coûté AUCUNE ligne, et c'est le critère
 *
 * La 338.1.a.4 dit « *following the steps of playing a card* » : c'est le même `play:`, donc le
 * glisser-déposer de la sous-tranche 5.2, et le paiement de 5.1 vaut tel quel — la 444 pose la
 * même attente, 5.3 rend la même carte Pending, la même reprise s'offre. Le parcours le
 * **constate**, il ne l'implémente pas.
 *
 * `legalActions` n'est lu nulle part, ici pas plus qu'ailleurs — `git grep` le vérifie. Le parcours
 * lit `awaiting`, `chain`, la main servie et le journal, qui sont quatre choses que le SERVEUR sert.
 */

import { expect, test } from '@playwright/test';

import {
    ERROR_TOAST,
    SLOW_DECK,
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

/**
 * `Consult the Past` — 4 Energy, `[Reaction]`, exécutable (« Draw 2 »).
 *
 * L'identifiant de corpus et non le nom : `{jeu}:cards:import` ne renomme rien, et c'est le champ
 * que la projection sert. Avec `Premonition` (2 Energy + 3 Power), ce sont les **deux** sorts
 * `[Reaction]` que ce moteur sait exécuter — le second demande trois Power d'un domaine, donc trois
 * recyclages, ce qui allongerait le montage sans rien prouver de plus.
 */
const CONSULT = 'ogn-083-298';

/**
 * Les deux fenêtres qu'un siège referme d'une **déclinaison**, par le bouton unique (UX §41).
 *
 * `reaction` rend Priority (339), `showdown` rend le Focus (347.2) : ce sont deux gestes distincts
 * et les confondre serait une faute de règle — `turn.js` compose l'identifiant, jamais ce parcours.
 */
const WINDOW_KINDS = ['reaction', 'showdown'];

/** Ce que `Consult the Past` coûte, donc le nombre de runes à taper avant de le poser (444). */
const CONSULT_ENERGY = 4;

test.describe('359.3.c — la fenêtre de Réactions, et la passe de Priority (338.1.b, 339)', () => {
    /** @type {import('@playwright/test').Page} */
    let page;
    /** L'identifiant de partie, pour relire la projection SERVIE (jamais pour fabriquer un état). */
    let sessionId = null;
    /** L'exemplaire du sort qui a finalisé — celui qu'on regarde depuis l'hôte Chain. */
    let spell = null;
    /** La Reaction que le moteur OFFRE dans la fenêtre, lue au moment de s'en servir. */
    let reaction = null;

    test.beforeAll(async ({ browser }) => {
        page = await browser.newPage();

        // `Orn Power Nexus 9 Seals` porte cinq sorts `[Reaction]` exécutables (3 `Consult the Past`,
        // 2 `Premonition`) — le plus riche du corpus, donc le montage le plus court. En face,
        // `Zed Champion Deck` ne joue AUCUNE carte (`.agent/mesures.md#duree-cpu`) : ses tours sont
        // du moteur pur, ce qui rend le parcours plus rapide ET l'ouverture de la fenêtre imputable
        // au seul geste du joueur.
        sessionId = await startGame(page, {
            label: 'reaction',
            seed: 2,
            controllers: ['human', 'cpu'],
            decks: ['Orn Power Nexus 9 Seals', SLOW_DECK],
        });
        await openAndKeep(page, sessionId);
        await resumeUntilOwnMainPhase(page);

        spell = await openWindow(page, sessionId);
    });

    test.afterAll(async () => {
        // La page se ferme, la partie reste : elle porte `e2e:` et se retrouve dans `/sessions`.
        await page?.close();
    });

    /**
     * **1. La fenêtre s'ouvre : le bandeau, le bouton, et le sort qu'on peut viser.**
     *
     * Les trois manquaient ensemble, et ils reviennent ensemble — un bandeau « vous pouvez réagir »
     * sans montrer à quoi serait une question sans objet (⚖️ Raulnet du 2026-08-20), et un bouton
     * sans bandeau serait un geste sans moment.
     */
    test('elle s’annonce : le bandeau, le bouton « Passer », et le sort FINALISÉ', async () => {
        const projection = await projectionOf(page, sessionId);
        expect(projection.awaiting.kind, 'le moteur devrait ouvrir la fenêtre (309.1.a)').toBe('reaction');
        expect(projection.awaiting.seat).toBe(projection.viewerSeat);

        // UX §39 / RFT-UX-008 — « impossible à rater ». C'est la PREMIÈRE apparition à l'écran de
        // `.rb-bd-turn__alert`, écrit par la task-12 et resté sans producteur depuis la suppression
        // du JS du plateau.
        const alert = page.locator('[data-turn-actions] .rb-bd-turn__alert');
        await expect(alert).toBeVisible();
        await expect(alert).toContainText('Vous pouvez réagir');
        // La puce porte la règle SERVIE et non un numéro composé par l'écran.
        await expect(alert.locator('.rb-ruleref')).toHaveText(projection.awaiting.rule);

        // UX §41 — le MÊME bouton que la 305, dont le verbe suit l'attente. Il n'y en a pas deux.
        const button = page.locator('[data-end-turn]');
        await expect(button).toHaveCount(1);
        await expect(button).toBeEnabled();
        await expect(button).toHaveText('Passer');
        // Sa règle est celle du GESTE (339) et pas celle de l'attente (309.1.a, que le bandeau
        // porte) : passer rend la parole, la fenêtre dit pourquoi on la lui donne.
        expect(await button.getAttribute('title')).toContain('339');
        // Le bouton ne porte pas de puce — décision de la tranche 3, inchangée.
        await expect(button.locator('.rb-ruleref')).toHaveCount(0);

        // Le sort est DANS l'hôte, avec le mot de son statut (§17 : la forme ne porte pas seule).
        await expect(chain(page)).toBeVisible();
        await expect(chain(page).locator(`[data-instance-id="${spell}"]`)).toHaveCount(1);
        await expect(chain(page).locator('.rb-chain__state')).toContainText('FINALISÉ');
        await expect(chain(page).locator('.rb-chain__state .rb-ruleref')).toHaveText('359.3');

        // AUCUNE marque de reprise sur un Finalized, même pour son contrôleur : il n'y a plus rien à
        // défaire (358.5), et le moteur répondrait `nothing_to_withdraw`.
        await expect(chain(page).locator('[data-unplay]')).toHaveCount(0);

        // Le VOILE est MONTRÉ depuis la tranche 8, et il ne prend aucun clic — voir
        // `rb-bd-chain.css` 4.a et le parcours de la carte Pending, qui tient les deux moitiés.
        await expect(page.locator('[data-chain-veil]')).toBeVisible();

        await page.screenshot({ path: `${SHOTS}/reaction-window.png` });
    });

    /**
     * **2. On y joue une Reaction — et l'hôte porte DEUX cartes.**
     *
     * C'est le glisser-déposer de la sous-tranche 5.2, sans une ligne de plus (`#zero-ligne`), et
     * c'est le premier moment de cet écran où la Chain porte plus d'un item : le sort finalisé, et
     * la Reaction Pending posée par-dessus (338.1.a.4). Les deux statuts se lisent côte à côte, ce
     * que 5.3 n'a jamais pu montrer.
     *
     * La reprise à la fin n'est pas un rangement : elle rend la fenêtre au parcours suivant, et elle
     * éprouve au passage que 444.2.a → 358.5 vaut **dans** la fenêtre comme en Main Phase.
     */
    test('on y glisse une Reaction : deux cartes empilées, et le second statut se lit', async () => {
        // La carte est celle que le SERVEUR offre — `unplayable === null`, l'affordance servie
        // (`.agent/routing.md`). Dans une fenêtre, l'offre est déjà filtrée par `[Reaction]`
        // (`RiftboundSeatOffer` `#hors-phase`), donc le parcours n'a aucun mot-clef à lire.
        const offered = await offeredCard(page, sessionId);
        expect(offered, 'la fenêtre devrait offrir une Reaction — sinon le Smart Pass l’aurait fermée')
            .not.toBeNull();
        reaction = offered.instanceId;

        await pose(page, reaction);

        // Le paiement est celui de 5.1, mot pour mot : le pool a été vidé par le premier sort, donc
        // la carte reste Pending et le moteur attend (444). Rien n'a été écrit pour ce cas.
        const projection = await projectionOf(page, sessionId);
        expect(projection.awaiting.kind, 'la 444 devrait attendre le paiement de la Reaction').toBe('pay');

        // DEUX faces dans l'hôte. **L'ORDRE D'AFFICHAGE EST INVERSÉ DEPUIS LA TRANCHE 8** : il
        // était « le plus ancien en haut », il est maintenant « le plus RÉCENT en haut », parce que
        // la 340.1 résout de là et que la tête l'écrit (« résout du haut »). C'est le seul
        // changement de lecture de la tranche, et il est daté ici plutôt qu'ajusté en silence.
        await expect(chain(page).locator('.rb-bd__face')).toHaveCount(2);
        // Le MOT suit le STATUT et pas la sorte — les deux items sont des sorts, et ils ne disent
        // pas la même chose. La puce suit avec lui : 359.3 retient le premier le temps de la
        // fenêtre, 444 retient le second sur son paiement.
        const words = await chain(page).locator('.rb-chain__state').allTextContents();
        expect(words).toHaveLength(2);
        // `startsWith` et non un `\b` : `\w` de JavaScript est l'ASCII, donc `É\b` ne borne rien.
        expect(words[0].trim().startsWith('EN ATTENTE'), words[0]).toBe(true);
        expect(words[1].trim().startsWith('FINALISÉ'), words[1]).toBe(true);
        expect(await chain(page).locator('.rb-chain__state .rb-ruleref').allTextContents())
            .toEqual(['444', '359.3']);
        // L'ORDINAL, lui, reste celui de l'ordre SERVI : le sommet affiché porte « 2 », parce que
        // c'est le second item DE LA CHAIN. Le numéro dit où l'item est sur la Chain, pas où il est
        // à l'écran (`chain.js displayOrder()`).
        expect(await chain(page).locator('.rb-chain__ord').allTextContents()).toEqual(['2', '1']);

        // La marque de reprise est sur la SEULE carte Pending — pas sur le sort finalisé.
        const marked = chain(page).locator('[data-unplay]');
        await expect(marked).toHaveCount(1);
        await expect(marked).toHaveAttribute('data-instance-id', reaction);

        await page.screenshot({ path: `${SHOTS}/reaction-two-items.png` });

        // Le journal dit que le geste a EU LIEU, ce que l'écran seul ne dirait pas.
        const played = (await journalOf(page, sessionId)).filter((row) => row.actionId === `play:${reaction}`);
        expect(played, 'la Reaction n’est pas partie').toHaveLength(1);

        /* ---- et on la reprend, ce qui rouvre la fenêtre telle qu'elle était ------------------- */

        // Le clic droit ouvre le menu, et « Reprendre la carte » y est l'entrée de la 444.2.a —
        // l'armement a été remplacé par un composant qu'on lit (task-32, ⚖️ n°1).
        await marked.click({ button: 'right' });
        await page.locator('[data-context-menu] [data-menu-kind="unplay"]').click();
        await settle(page);

        await expect(chain(page).locator('.rb-bd__face')).toHaveCount(1);
        await expect(page.locator(`[data-hand="p1"] [data-instance-id="${reaction}"]`)).toHaveCount(1);
        expect((await projectionOf(page, sessionId)).awaiting.kind, 'la fenêtre devrait avoir repris')
            .toBe('reaction');
        await expect(page.locator('[data-turn-actions] .rb-bd-turn__alert')).toBeVisible();
    });

    /**
     * **3. La passe part — et c'est la 339, jamais la 305.**
     *
     * `chain:pass_priority` et pas `pass` : la première rend la parole sur la Chain, la seconde
     * finirait la phase. Le journal est le seul endroit qui distingue les deux après coup, et c'est
     * exactement ce que le défaut construit du cadrage aurait confondu.
     *
     * Derrière, le siège CPU passe à son tour (`pass_always`) et la Chain résout (339.1, 340) : la
     * fenêtre se referme, l'hôte se masque, le bandeau tombe.
     */
    test('la passe part, la Chain résout, et l’écran redevient celui d’avant', async () => {
        // Les 305 déjà consignées viennent du MONTAGE, qui a fini des tours pour arriver ici : ce
        // qu'on éprouve est qu'il ne s'en ajoute pas une de plus.
        const ended = await endTurns(page, sessionId);
        // **Les 339 aussi viennent du montage, et c'est nouveau** (task-133) : les fenêtres qui
        // s'ouvrent sur le siège tenu pendant les tours d'en face se referment par la même
        // déclinaison (`#une-fenetre-pendant-le-tour-den-face`). On compte donc un ÉCART, comme
        // pour la 305 juste au-dessus, plutôt qu'un total — un total affirmerait que le montage
        // n'a jamais passé Priority, ce que la partie dément.
        const passed = await priorityPasses(page, sessionId);

        await page.locator('[data-end-turn]').click();
        await settle(page);

        const passes = await priorityPasses(page, sessionId);
        expect(passes.length - passed.length, 'la passe de Priority n’est pas partie').toBe(1);
        // Un humain a décidé lui-même : l'absence de stratégie n'est pas une stratégie manquante.
        expect(passes[passes.length - 1].decidedBy).toBeNull();
        expect(passes[passes.length - 1].outcome).toBe('accepted');

        // AUCUNE 305 en chemin : le second verbe ne doit pas finir le tour de qui réagit. C'est le
        // défaut construit du cadrage, vu depuis la partie plutôt que depuis le test unitaire.
        expect(await endTurns(page, sessionId), 'une passe de Priority est partie comme une fin de tour')
            .toBe(ended);

        // La Chain a résolu : l'hôte se masque, et le bandeau d'alerte tombe avec la fenêtre.
        await expect(chain(page)).toBeHidden();
        await expect(page.locator('[data-turn-actions] .rb-bd-turn__alert')).toHaveCount(0);
        expect((await projectionOf(page, sessionId)).chain.items).toEqual([]);

        // Ni refus, ni panne en chemin.
        await expect(page.locator(ERROR_TOAST)).toHaveCount(0);
    });
});

/* ---- Repères -------------------------------------------------------------- */

/** L'hôte de la surimpression de chaîne — vide et `hidden` tant qu'aucune carte n'y est. */
function chain(page) {
    return page.locator('[data-chain]');
}

/** Combien de 305 le siège du spectateur a consignées — le journal, seul à compter les gestes. */
async function endTurns(page, sessionId) {
    return (await journalOf(page, sessionId))
        .filter((row) => row.seat === 0 && row.actionId === 'pass')
        .length;
}

/** Les 339 que le siège du spectateur a consignées — le journal, seul à distinguer les trois passes. */
async function priorityPasses(page, sessionId) {
    return (await journalOf(page, sessionId))
        .filter((row) => row.seat === 0 && row.actionId === 'chain:pass_priority');
}

/**
 * Amène la partie jusqu'à la fenêtre : finir ses tours jusqu'à tenir un `Consult the Past` offert
 * et huit runes prêtes, puis en taper quatre et le poser.
 *
 * **Huit runes et pas quatre**, et c'est la seule quantité du montage : les quatre premières paient
 * le sort qu'on pose, les quatre suivantes sont ce qui laisse une **autre** Reaction payable — donc
 * ce qui empêche le Smart Pass de refermer la fenêtre avant qu'elle ne s'ouvre
 * (`RiftboundSeatOffer` `#smart-pass`). Laquelle, le parcours ne le décide pas : il constate
 * `awaiting.kind` après la pose, et recommence au tour suivant si le moteur a passé pour lui.
 *
 * Rien n'est codé en dur du plateau : les exemplaires viennent de la main SERVIE et les runes du
 * DOM que le plateau vient de dessiner. Une autre graine rendrait ce montage plus lent, pas faux.
 *
 * @returns {Promise<string>} l'exemplaire du sort qui a finalisé
 */
async function openWindow(page, sessionId) {
    for (let turn = 0; turn < 20; turn++) {
        const seat = await mySeat(page, sessionId);
        const consults = (seat.hand ?? []).filter((card) => card.cardId === CONSULT && card.unplayable === null);
        const ready = page.locator('[data-runes="p1"] .rb-bd__face[data-rune-gesture]:not([data-exhausted])');

        if (consults.length >= 1 && await ready.count() >= CONSULT_ENERGY * 2) {
            for (let tap = 0; tap < CONSULT_ENERGY; tap++) {
                await exhaust(page, ready.first());
            }

            await pose(page, consults[0].instanceId);
            await settle(page);

            // **On attend l'attente NOMMÉE et jamais `settle()` seul** — la leçon de
            // `session-equip.spec.js` `#un-pas-de-moteur-separe` : entre la pose et l'ouverture de
            // la fenêtre il y a des pas de moteur que la projection traverse en disant
            // `awaiting: none`, donc une lecture unique voit « pas de fenêtre » sur une fenêtre qui
            // s'ouvre. Sans ça le montage finissait le tour par-dessus une fenêtre ouverte, et la
            // 339 qu'il envoyait alors se comptait comme celle du parcours qui l'éprouve.
            await expect
                .poll(async () => (await projectionOf(page, sessionId)).awaiting?.kind, { timeout: 30_000 })
                .not.toBe('none');

            if ((await projectionOf(page, sessionId)).awaiting?.kind === 'reaction') {
                return consults[0].instanceId;
            }
        }

        await endTurnAndResume(page, sessionId);
    }

    throw new Error('vingt tours sans fenêtre de Réactions — la partie a-t-elle changé de pioche ?');
}

/**
 * Finit le tour du siège tenu, puis rend la main à la boucle de pas — en refermant au passage
 * **toute fenêtre qui s'ouvre sur lui pendant le tour d'en face**.
 *
 * <a id="une-fenetre-pendant-le-tour-den-face"></a>
 * ## Pourquoi `[data-resume]` ne suffit plus — MESURÉ (task-133)
 *
 * Ces quatre lignes étaient `click` puis `await expect([data-resume]).toBeVisible()`, et elles ont
 * tenu tant que le tour d'en face n'était que du moteur. Elles ne tiennent plus : au **tour 4** de
 * cette partie (graine 2), pendant le tour du siège CPU, un Showdown s'ouvre et c'est le siège
 * **tenu** qui détient le Focus — `awaiting {kind: showdown, seat: 0, rule: 308.1.a}`. Le bouton
 * unique porte alors « Passer le Focus » (347.2) au lieu de « Tour suivant », et il n'y a pas de
 * `[data-resume]` **parce que le moteur n'a plus de pas à faire seul** : il attend une réponse.
 *
 * La réponse est une **déclinaison** et ne décide de rien — `showdown:pass_focus` rend le Focus
 * sans rien jouer, exactement ce que la boucle faisait déjà dire au moteur par le Smart Pass quand
 * ce siège n'avait rien à répondre (`src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#le-smart-pass`). Le montage garde donc sa
 * graine, ses listes et son geste ; il gagne la branche qui referme l'attente.
 *
 * **La borne est une ÉCHÉANCE et pas un compte de tours**, et ce n'est pas un détail d'écriture :
 * `settle()` passe immédiatement tant que la vue n'a pas eu le temps de se marquer
 * `[data-driving]`, donc sortir sur un compte court ferait échouer le parcours pendant que la
 * boucle de pas déroule le tour d'en face. C'est la patience que le `toBeVisible()` d'avant portait
 * dans son délai, rendue explicite.
 */
async function endTurnAndResume(page, sessionId) {
    const button = page.locator('[data-end-turn]');
    const resume = page.locator('[data-resume]');
    const deadline = Date.now() + 120_000;

    await button.click();
    await settle(page);

    while (Date.now() < deadline) {
        if (await resume.count() > 0) {
            await settle(page);
            await resumeUntilOwnMainPhase(page);

            return;
        }

        const projection = await projectionOf(page, sessionId);
        const awaiting = projection.awaiting ?? {};

        // Le tour est déjà revenu — la boucle de pas n'a pas eu de frontière à marquer.
        if (awaiting.seat === projection.viewerSeat && awaiting.kind === 'discretionary') {
            return;
        }

        // Une fenêtre attend le siège tenu : on la referme par le MÊME bouton, dont le verbe suit
        // l'attente (`turn.js` `#trois-passes`). Le parcours ne compose aucun identifiant.
        if (awaiting.seat === projection.viewerSeat && WINDOW_KINDS.includes(awaiting.kind)) {
            await expect(button).toBeEnabled();
            await button.click();
            await settle(page);

            continue;
        }

        await page.waitForTimeout(500);
    }

    throw new Error('fin de tour sans reprise ni fenêtre refermable — le moteur attend-il quelqu’un d’autre ?');
}

/** Le siège du spectateur, tel que la projection le DÉCRIT (108.7, 128). */
async function mySeat(page, sessionId) {
    const projection = await projectionOf(page, sessionId);

    return projection.seats.find((seat) => seat.index === projection.viewerSeat) ?? {};
}

/**
 * Épuise une rune prête — 164.2.a, au CLAVIER.
 *
 * C'est un constat de la sous-tranche 5.2 plutôt qu'un raccourci d'écriture : la main du spectateur
 * est un overlay `position: fixed` qui RECOUVRE la rangée de runes du siège du bas, et Chromium
 * refuse donc le clic. `runes.js` `#le-clavier` écrit exactement ce chemin-là.
 *
 * `toBeFocused()` AVANT la touche : un passage complet a montré un `focus()` qui n'avait pas pris,
 * et la frappe n'était jamais devenue une Command (`session-drag.spec.js`).
 */
async function exhaust(page, rune) {
    const instanceId = await rune.getAttribute('data-instance-id');

    await rune.focus();
    await expect(rune).toBeFocused();
    await rune.press('Enter');
    await expect(page.locator(`[data-runes="p1"] [data-instance-id="${instanceId}"][data-exhausted]`))
        .toHaveCount(1);
    await settle(page);
}

/**
 * Pose un SORT depuis la main — `play:{instance}` (353), en le lâchant sur l'aire de jeu.
 *
 * L'aire et non une Base : la 355.2 dit « *For Units* », donc un sort n'a pas de Location à
 * choisir et `drag.js` compose l'identifiant sans destination (`#la-case-compose`).
 *
 * Les trois événements sont DISPATCHÉS avec un `DataTransfer` réel, pour la raison mesurée à la
 * sous-tranche 5.2 (`session-drag.spec.js` `#pourquoi-pas-dragto`). Ce que ça n'éprouve pas — que
 * Chromium veuille bien DÉMARRER un glissé — est gardé par le parcours du glisser-déposer, qui en
 * fait un vrai ; ici, ce qu'on veut voir est ce qui arrive APRÈS le dépôt.
 */
async function pose(page, instanceId) {
    const before = await page.locator('[data-chain] .rb-bd__face').count();
    const transfer = await page.evaluateHandle(() => new DataTransfer());
    const card = page.locator(`[data-hand="p1"] [data-instance-id="${instanceId}"]`);
    const arena = page.locator('.rb-bd__play');

    await card.dispatchEvent('dragstart', { dataTransfer: transfer });
    await arena.dispatchEvent('dragover', { dataTransfer: transfer });
    await arena.dispatchEvent('drop', { dataTransfer: transfer });

    // On attend la CONSÉQUENCE et jamais `settle()` seul : celui-ci passe immédiatement tant que la
    // vue n'a pas eu le temps de se marquer `[data-driving]`, et le geste suivant tomberait dans le
    // garde du canal — une seule Command en vol — pour être **silencieusement** abandonné.
    await expect(page.locator('[data-chain] .rb-bd__face')).toHaveCount(before + 1);
    await settle(page);
}
